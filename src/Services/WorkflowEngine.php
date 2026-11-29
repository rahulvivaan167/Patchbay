<?php

declare(strict_types=1);

namespace Patchbay\Services;

use Patchbay\Domain\WorkflowDefinition;
use Patchbay\Repositories\ExecutionRepository;
use Patchbay\Repositories\SecretRepository;
use Patchbay\Security\UrlGuard;
use RuntimeException;
use Throwable;

final class WorkflowEngine
{
    private ExecutionRepository $executions;
    private ConditionEvaluator $conditions;
    private PayloadTransformer $transformer;
    private TemplateRenderer $templates;
    private HttpClient $http;

    public function __construct()
    {
        $this->executions = new ExecutionRepository();
        $this->conditions = new ConditionEvaluator();
        $this->transformer = new PayloadTransformer();
        $this->templates = new TemplateRenderer();
        $this->http = new HttpClient();
    }

    public function process(int $executionId): void
    {
        if (!$this->executions->claim($executionId)) return;
        $contextRow = $this->executions->context($executionId);
        if (!$contextRow) return;
        $definition = WorkflowDefinition::fromJson((string) $contextRow['definition_json']);
        $payload = json_decode_array($contextRow['payload_state_json'] ?: $contextRow['payload_json'], []);
        $headers = json_decode_array($contextRow['headers_json'], []);
        $query = json_decode_array($contextRow['query_json'], []);
        $start = max(0, (int) $contextRow['current_step']);

        for ($i = $start; $i < count($definition->steps); $i++) {
            $step = $definition->steps[$i];
            $type = (string) $step['type'];
            $stepStarted = microtime(true);
            $input = $payload;
            try {
                if ($type === 'filter') {
                    $passed = $this->conditions->evaluate($payload, $step);
                    $this->executions->addLog($executionId, $i, $type, $passed ? 'success' : 'skipped', $input, ['passed' => $passed], null, $this->ms($stepStarted));
                    if (!$passed) {
                        $this->executions->markSkipped($executionId, $i + 1, 'Filter condition did not match.');
                        return;
                    }
                    $this->executions->saveProgress($executionId, $i + 1, $payload);
                } elseif ($type === 'transform') {
                    $payload = $this->transformer->transform($payload, $step);
                    $this->executions->addLog($executionId, $i, $type, 'success', $input, $payload, null, $this->ms($stepStarted));
                    $this->executions->saveProgress($executionId, $i + 1, $payload);
                } elseif ($type === 'http') {
                    $result = $this->runHttpStep($step, $payload, $headers, $query, $contextRow);
                    $ok = $result['status'] >= 200 && $result['status'] < 300;
                    $this->executions->addLog($executionId, $i, $type, $ok ? 'success' : 'failed', $input, ['response' => $result['body']], $result['status'], $result['duration_ms'], $ok ? null : 'Non-success HTTP response');
                    if (!$ok) {
                        $this->retryOrFail($executionId, $i, $step, $payload, 'Destination returned HTTP ' . $result['status']);
                        return;
                    }
                    $this->executions->saveProgress($executionId, $i + 1, $payload);
                } elseif ($type === 'delay') {
                    $seconds = max(1, min(86400, (int) ($step['seconds'] ?? 1)));
                    $this->executions->addLog($executionId, $i, $type, 'queued', $input, ['delay_seconds' => $seconds], null, $this->ms($stepStarted));
                    $this->executions->reschedule($executionId, $i + 1, $seconds, 'Waiting for delay step.', $payload);
                    return;
                } elseif ($type === 'log') {
                    $message = $this->templates->renderString((string) ($step['message'] ?? 'Workflow log'), $this->templateContext($payload, $headers, $query, $contextRow));
                    $this->executions->addLog($executionId, $i, $type, 'success', $input, ['message' => $message], null, $this->ms($stepStarted));
                    $this->executions->saveProgress($executionId, $i + 1, $payload);
                }
            } catch (Throwable $e) {
                $this->executions->addLog($executionId, $i, $type, 'failed', $input, [], null, $this->ms($stepStarted), $e->getMessage());
                if ($type === 'http') {
                    $this->retryOrFail($executionId, $i, $step, $payload, $e->getMessage());
                } else {
                    $this->executions->markFailed($executionId, $i, $e->getMessage());
                }
                return;
            }
        }
        $this->executions->markSuccess($executionId, count($definition->steps));
    }

    private function runHttpStep(array $step, array $payload, array $headers, array $query, array $row): array
    {
        $ctx = $this->templateContext($payload, $headers, $query, $row);
        $url = $this->templates->renderString((string) ($step['url'] ?? ''), $ctx);
        if (!(new UrlGuard())->isSafeHttpUrl($url)) throw new RuntimeException('Destination URL must be a valid public HTTP or HTTPS URL.');
        $method = strtoupper((string) ($step['method'] ?? 'POST'));
        if (!in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) $method = 'POST';
        $stepHeaders = $this->templates->renderArray(is_array($step['headers'] ?? null) ? $step['headers'] : [], $ctx);
        $bodyMode = (string) ($step['body_mode'] ?? 'current');
        $body = $bodyMode === 'custom'
            ? $this->templates->renderArray(is_array($step['body'] ?? null) ? $step['body'] : [], $ctx)
            : $payload;
        return $this->http->send($method, $url, $stepHeaders, $body, min(60, max(1, (int) ($step['timeout'] ?? config('app.http_timeout', 15)))));
    }

    private function retryOrFail(int $executionId, int $stepIndex, array $step, array $payload, string $error): void
    {
        $max = max(1, min(10, (int) (($step['retry']['max_attempts'] ?? 3))));
        $delay = max(1, min(3600, (int) (($step['retry']['delay_seconds'] ?? 30))));
        $attempts = $this->executions->failedAttemptsForStep($executionId, $stepIndex);
        if ($attempts < $max) {
            $this->executions->reschedule($executionId, $stepIndex, $delay, $error, $payload);
        } else {
            $this->executions->markFailed($executionId, $stepIndex, $error);
        }
    }

    private function templateContext(array $payload, array $headers, array $query, array $row): array
    {
        return [
            'payload' => $payload,
            'headers' => $headers,
            'query' => $query,
            'event' => ['request_id' => $row['request_id'] ?? '', 'raw_body' => $row['raw_body'] ?? ''],
            'workflow' => ['name' => $row['workflow_name'] ?? ''],
            'secret' => (new SecretRepository())->values(),
        ];
    }

    private function ms(float $started): int
    {
        return (int) round((microtime(true) - $started) * 1000);
    }
}

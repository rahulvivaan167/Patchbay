<?php

declare(strict_types=1);

namespace Patchbay\Services;

use Patchbay\Domain\WorkflowDefinition;
use Throwable;

final class WorkflowValidator
{
    public function validate(string $name, string $definitionJson): array
    {
        $errors = [];
        if (trim($name) === '') $errors[] = 'Workflow name is required.';
        if ((function_exists('mb_strlen') ? mb_strlen($name) : strlen($name)) > 160) $errors[] = 'Workflow name must be 160 characters or fewer.';
        try {
            $definition = WorkflowDefinition::fromJson($definitionJson);
        } catch (Throwable $e) {
            return array_merge($errors, [$e->getMessage()]);
        }
        if (count($definition->steps) === 0) $errors[] = 'Add at least one workflow step.';
        foreach ($definition->steps as $index => $step) {
            $n = $index + 1;
            $type = (string) ($step['type'] ?? '');
            if ($type === 'filter' && trim((string) ($step['field'] ?? '')) === '') $errors[] = "Step {$n}: filter field is required.";
            if ($type === 'http') {
                $url = trim((string) ($step['url'] ?? ''));
                if ($url === '') $errors[] = "Step {$n}: destination URL is required.";
                elseif (!str_contains($url, '{{') && !filter_var($url, FILTER_VALIDATE_URL)) $errors[] = "Step {$n}: destination URL is invalid.";
            }
            if ($type === 'delay') {
                $seconds = (int) ($step['seconds'] ?? 0);
                if ($seconds < 1 || $seconds > 86400) $errors[] = "Step {$n}: delay must be between 1 and 86400 seconds.";
            }
        }
        return $errors;
    }
}

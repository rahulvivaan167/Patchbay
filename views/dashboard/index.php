<?php $s = $metrics['statuses']; ?>
<div class="metric-grid">
    <div class="metric-card"><div class="metric-label">Workflows</div><strong><?= e($metrics['workflowCount']) ?></strong><span><?= e($metrics['activeCount']) ?> active</span></div>
    <div class="metric-card"><div class="metric-label">Events · 24h</div><strong><?= e($metrics['events24']) ?></strong><span>accepted requests</span></div>
    <div class="metric-card"><div class="metric-label">Successful</div><strong><?= e($s['success']) ?></strong><span>completed executions</span></div>
    <div class="metric-card"><div class="metric-label">Needs attention</div><strong><?= e($s['failed']) ?></strong><span><?= e($s['queued']) ?> currently queued</span></div>
</div>
<div class="grid-2 dashboard-grid">
    <section class="card">
        <div class="card-head"><div><div class="eyebrow">Activity</div><h2>Recent executions</h2></div><a href="/executions" class="text-link">View all</a></div>
        <?php if (!$metrics['recent']): ?>
            <div class="empty compact"><div class="empty-icon">↗</div><h3>No executions yet</h3><p>Send an event to a workflow endpoint and it will appear here.</p></div>
        <?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>Workflow</th><th>Status</th><th>Attempts</th><th>Created</th></tr></thead><tbody>
            <?php foreach ($metrics['recent'] as $x): ?><tr>
                <td><a class="row-title" href="/executions/<?= e($x['id']) ?>"><?= e($x['workflow_name']) ?></a><small><?= e($x['request_id']) ?></small></td>
                <td><span class="badge badge-<?= e($x['status']) ?>"><?= e($x['status']) ?></span></td><td><?= e($x['attempts']) ?></td><td><?= e($x['created_at']) ?></td>
            </tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </section>
    <aside class="card quickstart">
        <div class="eyebrow">Quick start</div><h2>From event to action</h2>
        <div class="quick-step"><span>1</span><div><strong>Create a workflow</strong><p>Add filters, transforms, HTTP calls, delays, or log steps.</p></div></div>
        <div class="quick-step"><span>2</span><div><strong>Send an event</strong><p>POST JSON to the unique endpoint generated for the workflow.</p></div></div>
        <div class="quick-step"><span>3</span><div><strong>Run the worker</strong><p><code>php cli/worker.php</code> processes queued and delayed executions.</p></div></div>
        <a class="btn btn-secondary btn-full" href="/workflows/create">Build a workflow</a>
    </aside>
</div>

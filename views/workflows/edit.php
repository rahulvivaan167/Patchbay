<div class="page-actions"><p class="page-lead">Changes apply to newly processed executions.</p><a class="btn btn-ghost" href="/workflows/<?= e($workflow['id']) ?>">Cancel</a></div>
<?php $formAction='/workflows/' . $workflow['id']; $submitLabel='Save changes'; require base_path('views/workflows/form.php'); ?>

<?php
$old = $_SESSION['_old_workflow'] ?? [];
unset($_SESSION['_old_workflow']);
?>
<div class="page-actions"><p class="page-lead">Build an event pipeline. Steps execute from top to bottom.</p><a class="btn btn-ghost" href="/workflows">Cancel</a></div>
<?php $formAction='/workflows'; $submitLabel='Create workflow'; $workflow=null; require base_path('views/workflows/form.php'); ?>

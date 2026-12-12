<?php /** One-time message. Vars: $message, $type ('success' or 'error'). */ ?>
<div class="container flash-wrap">
    <div class="alert<?= ($type ?? '') === 'error' ? ' alert-error' : '' ?>"><?= e($message ?? '') ?></div>
</div>

<form method="post" action="<?= e(url("/admin/personnel/{$id}/delete")) ?>" class="inline-flex" data-confirm="Delete the entry of <?= e($who) ?>?" data-confirm-text="Team leader: <?= e($lead) ?>. The person's details, scores and remarks entered by this team leader will be deleted. This cannot be undone.">
    <?= csrf_field() ?><input type="hidden" name="from" value="<?= e($from) ?>">
    <?php if ($small): ?><button class="<?= e($small) ?>" title="Delete entry" aria-label="Delete the entry of <?= e($who) ?> by <?= e($lead) ?>"><?= icon('trash', 'h-3.5 w-3.5') ?></button>
    <?php else: ?><button class="btn btn-danger"><?= icon('trash') ?>Delete entry</button><?php endif ?>
</form>

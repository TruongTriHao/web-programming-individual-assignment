<div class="card h-100">
    <img src="<?= e($service['image']); ?>" class="card-img-top" alt="<?= e($service['name']); ?>">
    <div class="card-body d-flex flex-column">
        <h5 class="card-title"><?= e($service['name']); ?></h5>
        <p class="text-muted small">Category:
            <?= e($service['category']); ?>
        </p>
        <p class="card-text"><?= e($service['description']); ?></p>
        <p class="small text-muted">Trainer: <?= e($service['trainer_name'] ?? 'Not assigned') ?></p>
        <p class="fw-bold mt-auto">$<?= e($service['price']); ?></p>
        <a href="<?= e(url('pages/item_details.php?id=' . $service['id'])) ?>"
            class="btn btn-primary align-self-start">View
            Details</a>
    </div>
</div>
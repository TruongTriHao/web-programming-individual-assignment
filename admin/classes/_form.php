<?php
$class ??= [];
$formAction ??= '';
$submitLabel ??= 'Save class';
?>
<form method="post" action="<?= e($formAction) ?>" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="mb-3">
        <label class="form-label" for="name">Class name</label>
        <input class="form-control" id="name" name="name" required maxlength="150"
            value="<?= e($class['name'] ?? '') ?>">
    </div>
    <div class="mb-3">
        <label class="form-label" for="category_id">Category</label>
        <select class="form-select" id="category_id" name="category_id" required>
            <option value="">Select a category</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= e($category['id']) ?>" <?= (string) ($class['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>>
                    <?= e($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label" for="description">Description</label>
        <textarea class="form-control" id="description" name="description"
            rows="4"><?= e($class['description'] ?? '') ?></textarea>
    </div>
    <div class="mb-3">
        <label class="form-label" for="trainer_id">Trainer</label>
        <select class="form-select" id="trainer_id" name="trainer_id">
            <option value="">Not assigned</option>
            <?php foreach ($trainers as $trainer): ?>
                <option value="<?= e($trainer['id']) ?>" <?= (string) ($class['trainer_id'] ?? '') === (string) $trainer['id'] ? 'selected' : '' ?>>
                    <?= e($trainer['full_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="row">
        <div class="col-md-4 mb-3">
            <label class="form-label" for="duration_minutes">Duration (minutes)</label>
            <input class="form-control" id="duration_minutes" name="duration_minutes" type="number" min="1" required
                value="<?= e($class['duration_minutes'] ?? 60) ?>">
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label" for="capacity">Capacity</label>
            <input class="form-control" id="capacity" name="capacity" type="number" min="1" required
                value="<?= e($class['capacity'] ?? 1) ?>">
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label" for="price">Price</label>
            <input class="form-control" id="price" name="price" type="number" min="0" step="0.01" required
                value="<?= e($class['price'] ?? '0.00') ?>">
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="image">Class photo</label>
        <?php if (!empty($class['image_path'])): ?>
            <img class="upload-preview mb-2" src="<?= e(public_asset_url($class['image_path'])) ?>"
                alt="Current class photo">
        <?php endif; ?>
        <input class="form-control" id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp">
        <div class="form-text">JPG, PNG, or WebP. Maximum 5 MB. Leave empty to keep the current photo.</div>
    </div>
    <?php if (array_key_exists('status', $class)): ?>
        <div class="mb-3">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status" required>
                <?php foreach (['active', 'inactive'] as $status): ?>
                    <option value="<?= $status ?>" <?= ($class['status'] ?? '') === $status ? 'selected' : '' ?>>
                        <?= ucfirst($status) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
    <button class="btn btn-primary" type="submit"><?= e($submitLabel) ?></button>
    <a class="btn btn-secondary" href="<?= e(url('admin/classes/index.php')) ?>">Cancel</a>
</form>
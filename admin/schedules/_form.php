<?php
$schedule ??= [];
$formAction ??= '';
$submitLabel ??= 'Save schedule';
?>
<form method="post" action="<?= e($formAction) ?>">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="mb-3">
        <label class="form-label" for="fitness_class_id">Fitness class</label>
        <select class="form-select" id="fitness_class_id" name="fitness_class_id" required>
            <option value="">Select a class</option>
            <?php foreach ($classes as $classOption): ?>
                <option value="<?= e($classOption['id']) ?>" <?= (string) ($schedule['fitness_class_id'] ?? '') === (string) $classOption['id'] ? 'selected' : '' ?>>
                    <?= e($classOption['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="row">
        <div class="col-md-4 mb-3">
            <label class="form-label" for="schedule_date">Date</label>
            <input class="form-control" id="schedule_date" name="schedule_date" type="date" required
                value="<?= e($schedule['schedule_date'] ?? '') ?>">
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label" for="start_time">Start time</label>
            <input class="form-control" id="start_time" name="start_time" type="time" required
                value="<?= e(substr($schedule['start_time'] ?? '', 0, 5)) ?>">
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label" for="end_time">End time</label>
            <input class="form-control" id="end_time" name="end_time" type="time" required
                value="<?= e(substr($schedule['end_time'] ?? '', 0, 5)) ?>">
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="room">Room</label>
        <input class="form-control" id="room" name="room" required maxlength="100"
            value="<?= e($schedule['room'] ?? 'Main Studio') ?>">
    </div>
    <?php if (array_key_exists('status', $schedule)): ?>
        <div class="mb-3">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status" required>
                <?php foreach (['active', 'cancelled'] as $status): ?>
                    <option value="<?= $status ?>" <?= ($schedule['status'] ?? '') === $status ? 'selected' : '' ?>>
                        <?= ucfirst($status) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
    <button class="btn btn-primary" type="submit"><?= e($submitLabel) ?></button>
    <a class="btn btn-secondary" href="<?= e(url('admin/schedules/index.php')) ?>">Cancel</a>
</form>
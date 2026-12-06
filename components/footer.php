<footer class="bg-dark text-white text-center py-4">
    <div class="container">
        <p class="mb-1">Fitness Center</p>
        <p class="mb-0">&copy; 2026 Fitness Center. All rights reserved.</p>
        <p class="mb-0">Email: contact@fitnesscenter.com</p>
        <p class="mb-0">Phone: 0123 456 789</p>
    </div>
</footer>
<dialog class="confirmation-dialog" id="confirmationDialog" aria-labelledby="confirmationTitle"
    aria-describedby="confirmationMessage">
    <div class="confirmation-dialog__content">
        <h2 class="h5" id="confirmationTitle">Confirm action</h2>
        <p id="confirmationMessage"></p>
        <div class="d-flex justify-content-end gap-2">
            <button class="btn btn-outline-secondary" type="button" data-confirm-cancel>Keep</button>
            <button class="btn btn-danger" type="button" data-confirm-accept>Confirm</button>
        </div>
    </div>
</dialog>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('public/js/script.js')) ?>"></script>
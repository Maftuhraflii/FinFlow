<script>
document.addEventListener('click', function (e) {
    const goalBtn = e.target.closest('[data-goal-modal]');
    if (goalBtn) {
        const form = document.getElementById('goalModalForm');
        const method = document.getElementById('goalModalMethod');
        const title = document.getElementById('goalModalTitle');
        const initialGroup = document.getElementById('goalInitialGroup');
        const statusGroup = document.getElementById('goalStatusGroup');

        if (goalBtn.getAttribute('data-goal-modal') === 'create') {
            title.textContent = 'Tambah Target Tabungan';
            form.action = goalBtn.getAttribute('data-store-url');
            method.value = 'POST';
            form.reset();
            initialGroup.classList.remove('d-none');
            statusGroup.classList.add('d-none');
            document.getElementById('goalStartDate').value = new Date().toISOString().split('T')[0];
            document.getElementById('goalColor').value = '#1e3a8a';
        } else {
            title.textContent = 'Edit Target Tabungan';
            form.action = goalBtn.getAttribute('data-update-url');
            method.value = 'PUT';
            initialGroup.classList.add('d-none');
            statusGroup.classList.remove('d-none');
            document.getElementById('goalName').value = goalBtn.getAttribute('data-name') || '';
            document.getElementById('goalTargetAmount').value = goalBtn.getAttribute('data-target-amount') || '';
            document.getElementById('goalStartDate').value = goalBtn.getAttribute('data-start-date') || '';
            document.getElementById('goalTargetDate').value = goalBtn.getAttribute('data-target-date') || '';
            document.getElementById('goalAccount').value = goalBtn.getAttribute('data-account-id') || '';
            document.getElementById('goalStatus').value = goalBtn.getAttribute('data-status') || 'active';
            document.getElementById('goalColor').value = goalBtn.getAttribute('data-color') || '#1e3a8a';
            document.getElementById('goalIcon').value = goalBtn.getAttribute('data-icon') || 'target';
            document.getElementById('goalDescription').value = goalBtn.getAttribute('data-description') || '';
        }
    }

    const contribBtn = e.target.closest('[data-contrib-url]');
    if (contribBtn) {
        const form = document.getElementById('contribModalForm');
        form.action = contribBtn.getAttribute('data-contrib-url');
        form.reset();
        document.getElementById('contribGoalTitle').textContent = contribBtn.getAttribute('data-goal-name') || '';
        document.getElementById('contribDate').value = new Date().toISOString().split('T')[0];
        const hasAcc = contribBtn.getAttribute('data-has-goal-account') === '1';
        document.getElementById('contribTransferGroup').classList.toggle('d-none', !hasAcc);
    }
});
</script>

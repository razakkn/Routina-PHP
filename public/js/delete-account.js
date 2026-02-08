(function () {
    function initDeleteAccount() {
        var form = document.getElementById('delete-account-form');
        var confirmInput = document.getElementById('confirm_text');
        var deleteBtn = document.getElementById('delete-btn');
        var expectedText = 'DELETE MY ACCOUNT';

        if (!form || !confirmInput || !deleteBtn) {
            return;
        }

        function updateButtonState() {
            var inputValue = (confirmInput.value || '').trim().toUpperCase();
            var matches = inputValue === expectedText;
            deleteBtn.disabled = !matches;
            if (matches) {
                deleteBtn.classList.remove('btn-secondary');
                deleteBtn.classList.add('btn-danger');
            }
        }

        confirmInput.addEventListener('input', updateButtonState);
        confirmInput.addEventListener('keyup', updateButtonState);
        confirmInput.addEventListener('change', updateButtonState);
        confirmInput.addEventListener('paste', function () {
            setTimeout(updateButtonState, 10);
        });

        updateButtonState();

        form.addEventListener('submit', function (e) {
            if ((confirmInput.value || '').trim().toUpperCase() !== expectedText) {
                e.preventDefault();
                alert('Please type "DELETE MY ACCOUNT" exactly to confirm.');
                return false;
            }

            var confirmed = confirm(
                'Are you absolutely sure you want to delete your account?\n\n' +
                'This action is PERMANENT and cannot be undone.\n' +
                'All your data will be permanently erased.'
            );

            if (!confirmed) {
                e.preventDefault();
                return false;
            }

            deleteBtn.disabled = true;
            deleteBtn.innerHTML = 'Deleting...';
            return true;
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDeleteAccount);
    } else {
        initDeleteAccount();
    }
})();

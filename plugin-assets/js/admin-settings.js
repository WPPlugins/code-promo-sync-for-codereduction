// JS for handling admin settings interactions
document.addEventListener('DOMContentLoaded', function () {
    const saveButton = document.getElementById('cps-save-settings');
    if (saveButton) {
        saveButton.addEventListener('click', function () {
            alert('Settings saved successfully!');
        });
    }
});
document.addEventListener('DOMContentLoaded', () => {
    const previewContainer = document.querySelector('#cps-preview-container');

    const updatePreview = () => {
        previewContainer.style.setProperty('--cps-active-bg-color', document.querySelector('#cpsfc_active_bg_color').value);
        previewContainer.style.setProperty('--cps-active-border-color', document.querySelector('#cpsfc_active_border_color').value);
        previewContainer.style.setProperty('--cps-active-ico-bg-color', document.querySelector('#cpsfc_active_ico_bg_color').value);
        previewContainer.style.setProperty('--cps-active-ico-text-color', document.querySelector('#cpsfc_active_ico_text_color').value);
        previewContainer.style.setProperty('--cps-active-title-color', document.querySelector('#cpsfc_active_title_color').value);
        previewContainer.style.setProperty('--cps-active-text-color', document.querySelector('#cpsfc_active_text_color').value);
        previewContainer.style.setProperty('--cps-active-text-expire-color', document.querySelector('#cpsfc_active_text_expire_color').value);
        previewContainer.style.setProperty('--cps-active-button-bg-color', document.querySelector('#cpsfc_active_button_bg_color').value);
        previewContainer.style.setProperty('--cps-active-button-text-color', document.querySelector('#cpsfc_active_button_text_color').value);
        previewContainer.style.setProperty('--cps-active-button-bg-color-hover', document.querySelector('#cpsfc_active_button_bg_color_hover').value);
        previewContainer.style.setProperty('--cps-active-button-text-color-hover', document.querySelector('#cpsfc_active_button_text_color_hover').value);
        
        previewContainer.style.setProperty('--cps-inactive-bg-color', document.querySelector('#cpsfc_inactive_bg_color').value);
        previewContainer.style.setProperty('--cps-inactive-border-color', document.querySelector('#cpsfc_inactive_border_color').value);
        previewContainer.style.setProperty('--cps-inactive-ico-bg-color', document.querySelector('#cpsfc_inactive_ico_bg_color').value);
        previewContainer.style.setProperty('--cps-inactive-ico-text-color', document.querySelector('#cpsfc_inactive_ico_text_color').value);
        previewContainer.style.setProperty('--cps-inactive-title-color', document.querySelector('#cpsfc_inactive_title_color').value);
        previewContainer.style.setProperty('--cps-inactive-text-color', document.querySelector('#cpsfc_inactive_text_color').value);
        previewContainer.style.setProperty('--cps-inactive-text-expire-color', document.querySelector('#cpsfc_inactive_text_expire_color').value);
        previewContainer.style.setProperty('--cps-inactive-button-bg-color', document.querySelector('#cpsfc_inactive_button_bg_color').value);
        previewContainer.style.setProperty('--cps-inactive-button-text-color', document.querySelector('#cpsfc_inactive_button_text_color').value);
        previewContainer.style.setProperty('--cps-inactive-button-bg-color-hover', document.querySelector('#cpsfc_inactive_button_bg_color_hover').value);
        previewContainer.style.setProperty('--cps-inactive-button-text-color-hover', document.querySelector('#cpsfc_inactive_button_text_color_hover').value);
        
        previewContainer.style.setProperty('--cps-categorie-bg-color', document.querySelector('#cpsfc_categorie_bg_color').value);
        previewContainer.style.setProperty('--cps-categorie-text-color', document.querySelector('#cpsfc_categorie_text_color').value);
        previewContainer.style.setProperty('--cps-categorie-bg-color-hover', document.querySelector('#cpsfc_categorie_bg_color_hover').value);
        previewContainer.style.setProperty('--cps-categorie-text-color-hover', document.querySelector('#cpsfc_categorie_text_color_hover').value);
    };
    

    document.querySelectorAll('input[type="color"]').forEach(input => {
        input.addEventListener('input', updatePreview);
    });

    updatePreview(); // Initialiser l'aperçu
});

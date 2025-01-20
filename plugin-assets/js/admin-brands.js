jQuery(document).ready(function ($) {
    const modal = $('#edit-brand-modal');
    const backdrop = $('#edit-brand-modal-backdrop');
    const form = $('#edit-brand-form');

    // Fonction pour initialiser TinyMCE
    function initializeTinyMCE(callback) {
        if (!tinymce.get('brand_description')) {
            tinymce.init({
                selector: '#brand_description',
                menubar: false,
                plugins: [
                    'lists link image charmap',
                    // 'searchreplace visualblocks code fullscreen',
                    // 'insertdatetime media table paste code help wordcount'
                ],
                toolbar: `undo redo | formatselect | bold italic underline | 
                          alignleft aligncenter alignright alignjustify | 
                          bullist numlist outdent indent | link image media | 
                          code fullscreen`,
                height: 400,
                style_formats: [
                    { title: 'Titre 1', block: 'h1' },
                    { title: 'Titre 2', block: 'h2' },
                    { title: 'Titre 3', block: 'h3' },
                    { title: 'Paragraphe', block: 'p' },
                    { title: 'Texte souligné', inline: 'u' },
                    { title: 'Bouton', selector: 'a', classes: 'btn btn-primary' }
                ],
                setup: function (editor) {
                    editor.on('init', function () {
                        if (typeof callback === 'function') {
                            callback();
                        }
                    });
                },
            });
        } else if (typeof callback === 'function') {
            callback();
        }
    }

    // Ouvrir la modale
    $('.edit-brand-btn').on('click', function () {
        const button = $(this);

        // Remplir les champs avec les données du bouton
        $('#brand_id').val(button.data('brandId'));
        $('#brand_name').val(button.data('brandName'));
        $('#brand_slug').val(button.data('brandSlug'));
        $('#brand_status').val(button.data('brandStatus') === 'Publié' ? 'publish' : 'draft');

        // Récupérer la description via AJAX si nécessaire (exemple simplifié)
        $.get(ajaxurl, {
            action: 'cpsfc_get_brand_description',
            brand_id: button.data('brandId'),
            nonce: CPSAjax.nonce
        }, function (response) {
            if (response.success) {
                initializeTinyMCE(function () {
                    tinymce.get('brand_description').setContent(response.data.description || '');
                });
            }
        });
        
        // Afficher la modale et le backdrop
        modal.show();
        backdrop.show();
    });

    // Fermer la modale
    $('#close-modal, #edit-brand-modal-backdrop').on('click', function () {
        modal.hide();
        backdrop.hide();
        // Détruire TinyMCE pour éviter les conflits
        if (tinymce.get('brand_description')) {
            tinymce.get('brand_description').remove();
        }
    });

    // Soumettre le formulaire
    form.on('submit', function (e) {
        e.preventDefault();

        const formData = form.serializeArray();
        formData.push({ name: 'action', value: 'cpsfc_update_brand' }); // Ajout de l'action
        formData.push({ name: 'brand_description', value: tinymce.get('brand_description').getContent() });


        $.post(ajaxurl, formData, function (response) {
            if (response.success) {
                alert('Marque mise à jour avec succès ! Cliquez sur Ok pour recharger la page');
                location.reload();
            } else {
                alert('Erreur : ' + response.message);
            }
        });
    });
});

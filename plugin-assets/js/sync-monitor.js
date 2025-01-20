jQuery(document).ready(function ($) {
    let syncInProgress = false; // Variable pour suivre l'état de la synchronisation
    let syncInterval;

    $('#cps-sync-manual').on('click', function () {
        const progressBar = $('#cps-sync-progress');
        const progressContainer = $('#cps-sync-progress-container');
        const statusText = $('#cps-sync-status');
        const summary = $('#cps-sync-summary');
        const brandsCount = $('#cps-sync-brands-count');
        const couponsCount = $('#cps-sync-coupons-count');
        const stopSyncButton = $('#cps-sync-stop');
        const startSyncButton = $('#cps-sync-manual');


         // Réinitialiser le transient avant de lancer la synchronisation
         $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'cpsfc_reset_sync',
            },
            success: function (response) {
                if (response.success) {
                    // Réinitialisation effectuée, démarrer la synchronisation

                    progressContainer.show();
                    progressBar.val(0);
                    statusText.text('0% complété');
                    brandsCount.text('0');
                    couponsCount.text('0');
                    summary.hide();
                    stopSyncButton.show(); // Afficher le bouton d'arrêt
                    startSyncButton.hide(); // Cacher le bouton de démarrage
                    syncInProgress = true;

                    function syncNextBrand() {
                        if (!syncInProgress) {
                            return; // Arrêter la synchronisation si demandé
                        }

                        $.ajax({
                            url: ajaxurl,
                            method: 'POST',
                            data: {
                                action: 'cpsfc_manual_sync',
                            },
                            success: function (response) {
                                if (response.status === 'progress') {
                                    progressBar.val(response.progress);
                                    statusText.text(response.progress + '% complété');
                                    brandsCount.text(response.brands_count);
                                    couponsCount.text(response.coupons_count);
                                    syncNextBrand(); // Appel récursif pour continuer
                                } else if (response.status === 'complete') {
                                    progressBar.val(100);
                                    statusText.text('100% complété');
                                    brandsCount.text(response.brands_count);
                                    couponsCount.text(response.coupons_count);
                                    summary.show();
                                    stopSyncButton.hide(); // Cacher le bouton d'arrêt
                                    startSyncButton.show(); // Afficher le bouton de démarrage
                                    syncInProgress = false;
                                }
                            },
                            error: function (xhr, status, error) {
                                console.error('Erreur AJAX', xhr.responseText, status, error);
                                alert('Erreur lors de la synchronisation.');
                                stopSyncButton.hide(); // Cacher le bouton d'arrêt
                                startSyncButton.show(); // Afficher le bouton de démarrage
                                syncInProgress = false;
                            },
                        });
                    }

                    syncNextBrand(); // Démarrer la synchronisation
                } else {
                    alert('Erreur lors de la réinitialisation du transient.');
                }
            },
            error: function () {
                alert('Erreur lors de la réinitialisation du transient.');
            },
        });
    });


    // Gérer l'arrêt de la synchronisation
    $('#cps-sync-stop').on('click', function () {
        syncInProgress = false; // Interrompre les appels AJAX
        $('#cps-sync-status').text('Synchronisation arrêtée.');
        $('#cps-sync-stop').hide(); // Cacher le bouton d'arrêt
        $('#cps-sync-manual').show(); // Afficher le bouton de démarrage
    });
});

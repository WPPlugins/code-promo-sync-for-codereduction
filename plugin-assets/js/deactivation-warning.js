jQuery(document).ready(function ($) {
    $('tr[data-slug="code-promo-sync-for-codereduction"] .deactivate a').on('click', function (e) {
        if (!confirm('Attention : Toutes les données liées aux marques et aux coupons seront supprimées. Voulez-vous vraiment désactiver ce plugin ?')) {
            e.preventDefault();
        }
    });
});

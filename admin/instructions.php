<?php
// Bloquer l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

function cpsfc_render_instructions_page() {
    ?>
    <div class="wrap">
        <h1><?php _e('Mode d\'emploi', 'code-promo-sync-for-codereduction'); ?></h1>
        <h2><?php _e('1- Accès API', 'code-promo-sync-for-codereduction'); ?></h2>
        <p><?php _e('Créez un login et mot de passe API sur ce', 'code-promo-sync-for-codereduction'); ?> <a target="_blank" href="https://www.codereduction.promo/code-promo/registration"><?php _e('lien', 'code-promo-sync-for-codereduction'); ?></a>.</p>
        <h2><?php _e('2- Configuration', 'code-promo-sync-for-codereduction'); ?></h2>
        <h3><?php _e('Paramètres API', 'code-promo-sync-for-codereduction'); ?></h3>
        <p><?php _e('Renseignez votre utilisateur et mot de passe API.', 'code-promo-sync-for-codereduction'); ?></p>
        <h3><?php _e('Page Marque', 'code-promo-sync-for-codereduction'); ?></h3>
        <p><?php _e('- Sélectionnez dans la liste déroulante votre modèle de page qui servira pour les marques.', 'code-promo-sync-for-codereduction'); ?></p>
        <p><?php _e('- renseignez le modèle de Meta Title et Meta description.', 'code-promo-sync-for-codereduction'); ?></p>
        <p><?php _e('Vous pouvez inclure les variables', 'code-promo-sync-for-codereduction'); ?> <code><?php _e('{marque}', 'code-promo-sync-for-codereduction'); ?></code> <?php _e('pour le nom de la marque, et', 'code-promo-sync-for-codereduction'); ?> <code><?php _e('{nb}', 'code-promo-sync-for-codereduction'); ?></code> <?php _e('pour le nombre de codes promo de cette marque.', 'code-promo-sync-for-codereduction'); ?></p>
        <p><?php _e('- renseignez le slug des pages marques.', 'code-promo-sync-for-codereduction'); ?></p>
        <h3><?php _e('Page Catégorie', 'code-promo-sync-for-codereduction'); ?></h3>
        <p><?php _e('Il s\'agit d\'une taxonomie personnalisée correspondant aux catégories de marques.', 'code-promo-sync-for-codereduction'); ?></p>
        <p><?php _e('- renseignez le modèle de Meta Title et Meta description.', 'code-promo-sync-for-codereduction'); ?></p>
        <p><?php _e('Vous pouvez inclure la variable', 'code-promo-sync-for-codereduction'); ?> <code><?php _e('{categorie}', 'code-promo-sync-for-codereduction'); ?></code> <?php _e('pour le nom de la catégorie.', 'code-promo-sync-for-codereduction'); ?></p>
        <p><?php _e('- renseignez le slug des pages catégories.', 'code-promo-sync-for-codereduction'); ?></p>
        <h3><?php _e('Personnalisation', 'code-promo-sync-for-codereduction'); ?></h3>
        <p><?php _e('Définissez ici les styles pour les codes promo actifs, inactifs et boutons catégories.', 'code-promo-sync-for-codereduction'); ?></p>
        <h2><?php _e('3- Intégration', 'code-promo-sync-for-codereduction'); ?></h2>
        <h3><?php _e('Page marque', 'code-promo-sync-for-codereduction'); ?></h3>
        <p><?php _e('Sur la page que vous avez sélectionné comme modèle de marque lors de la configuration, vous pouvez intégrer les shorts codes suivants :', 'code-promo-sync-for-codereduction'); ?></p>
        <p><code>[codes_promo]</code> : <?php _e('affiche la liste des codes promo de la marque.', 'code-promo-sync-for-codereduction'); ?></p>
        <p><code>[categories_marque]</code> : <?php _e('affiche les liens vers les catégories de la marques.', 'code-promo-sync-for-codereduction'); ?></p>
        <p><code>[logo_marque]</code> : <?php _e('affiche le logo de la marques (width 200px).', 'code-promo-sync-for-codereduction'); ?></p>
        <p><code>[description_marque]</code> : <?php _e('affiche la description de la marque (si vous en avez renseigné une depuis la page "Liste des Marques").', 'code-promo-sync-for-codereduction'); ?></p>
        <p><code>[liste_categories_marque]</code> : <?php _e('affiche une liste déroulante des catégories de codes promo").', 'code-promo-sync-for-codereduction'); ?></p>
        <p><?php _e('La variable', 'code-promo-sync-for-codereduction'); ?> <code><?php _e('{marque}', 'code-promo-sync-for-codereduction'); ?></code> <?php _e('sera automatiquement remplacée par le nom de la marque dans le corps de la page ainsi que le', 'code-promo-sync-for-codereduction'); ?> <code><?php _e('titre', 'code-promo-sync-for-codereduction'); ?> &lt;h1&gt;</code> <?php _e('de la page.', 'code-promo-sync-for-codereduction'); ?></p>
        <h3><?php _e('Recherche', 'code-promo-sync-for-codereduction'); ?></h3>
        <p><?php _e('A l\'endroit que vous désirez (header, page, ...) vous pouvez insérer le short code suivant :', 'code-promo-sync-for-codereduction'); ?></p>
        <p><code>[search_marque]</code> : <?php _e('affiche un champ de recherche pour les marques.', 'code-promo-sync-for-codereduction'); ?></p>
        <h2><?php _e('4- Suivi des synchronisations', 'code-promo-sync-for-codereduction'); ?></h2>
        <p><?php _e('Dans le menu "Suivi des synchronisations" vous pourrez voir le nombre de marques synchronisées et lancer une synchronisation manuelle.', 'code-promo-sync-for-codereduction'); ?></p>
        <p><?php _e('nb :', 'code-promo-sync-for-codereduction'); ?></p>
        <p>- <?php _e('lors de la synchronisation manuelle, vous devez laissez la page ouverte ou le process de synchronisation se stoppera.', 'code-promo-sync-for-codereduction'); ?></p>
        <p>- <?php _e('les synchronisations automatiques se feront chaque jour à 2h du matin (une synchronisation complète peut prendre plusieurs heures).', 'code-promo-sync-for-codereduction'); ?></p>
        <h2><?php _e('5- Liste des marques', 'code-promo-sync-for-codereduction'); ?></h2>
        <p><?php _e('Vous pourrez ici visualiser la liste des marques synchronisées, changer leurs nom, leurs slug, ajouter une description, et les publier/dépublier (par défaut les nouvelles marques synchronisées seront automatiquement publiées).', 'code-promo-sync-for-codereduction'); ?></p>
        <h2><?php _e('Des questions ?', 'code-promo-sync-for-codereduction'); ?></h2>
        <p><?php _e('Envoyez-nous un email à', 'code-promo-sync-for-codereduction'); ?> <a href="mailto:contact@lespinsdessables.com?subject=plugin code promo sync">contact@lespinsdessables.com</a> <?php _e('en nous précisant l\'objet de votre demande et un maximum de détails, nous nous efforcerons de répondre dans les plus brefs délais.', 'code-promo-sync-for-codereduction'); ?></p>
        <h2><?php _e('Disclaimer', 'code-promo-sync-for-codereduction'); ?></h2>
        <p><?php _e('Les marques et logos utilisés dans ce plugin sont la propriété exclusive de leurs détenteurs respectifs. Le plugin est destiné à fournir des informations pratiques pour les utilisateurs, mais en aucun cas il n’implique une affiliation, une autorisation ou un partenariat officiel avec les marques mentionnées.', 'code-promo-sync-for-codereduction'); ?></p>
        <p><?php _e('L\'utilisation de ces marques et logos ne donne en aucun cas droit à leur reproduction ou à leur utilisation commerciale sans l\'accord préalable des détenteurs des droits. Nous déclinons toute responsabilité quant à l\'exactitude des informations fournies, notamment en ce qui concerne les codes promotionnels ou les conditions d\'utilisation. Les utilisateurs sont invités à vérifier directement auprès des marques pour toute question relative à l’utilisation des codes promo ou des conditions spécifiques.', 'code-promo-sync-for-codereduction'); ?></p>
    </div>
    <?php
}

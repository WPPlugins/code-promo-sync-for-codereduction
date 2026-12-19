<?php
/**
 * Page « Mode d'emploi ».
 */

if (!defined('ABSPATH')) {
    exit;
}

function cpsfc_page_mode_emploi() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $reglages = cpsfc_adresse_page('cpsfc_configuration');
    $elements = [
        [__('Codes promo d\'une marque', 'code-promo-sync-for-codereduction'), '[codes_promo]', __('les offres de la marque, avec le bouton « Voir le code » et le lien vers ses autres réductions. Options : marque="nike" pour afficher une marque précise n\'importe où, disposition="liste" ou "grille".', 'code-promo-sync-for-codereduction')],
        [__('Logo de la marque', 'code-promo-sync-for-codereduction'), '[logo_marque]', __('le logo de la marque. Options : largeur="200" (en pixels), marque="nike".', 'code-promo-sync-for-codereduction')],
        [__('Description de la marque', 'code-promo-sync-for-codereduction'), '[description_marque]', __('votre texte sur la marque, si vous en avez saisi un dans « Liste des marques ».', 'code-promo-sync-for-codereduction')],
        [__('Catégories de la marque', 'code-promo-sync-for-codereduction'), '[categories_marque]', __('les liens vers les catégories de la marque.', 'code-promo-sync-for-codereduction')],
        [__('Recherche de marque', 'code-promo-sync-for-codereduction'), '[search_marque]', __('un champ pour trouver la page d\'une marque. Option : placeholder="Votre marque préférée...".', 'code-promo-sync-for-codereduction')],
        [__('Grille de marques', 'code-promo-sync-for-codereduction'), '[liste_marques]', __('les marques qui ont le plus d\'offres, avec leur logo. Options : nombre="24" (60 au plus), categorie="mode" pour les marques d\'une catégorie.', 'code-promo-sync-for-codereduction')],
        [__('Toutes les catégories', 'code-promo-sync-for-codereduction'), '[liste_categories_marque]', __('la liste de toutes les catégories, qui se déplie au clic.', 'code-promo-sync-for-codereduction')],
    ];
    ?>
    <div class="wrap cpsfc-admin">
        <h1><?php esc_html_e('Mode d\'emploi', 'code-promo-sync-for-codereduction'); ?></h1>

        <h2><?php esc_html_e('1. Connecter le site', 'code-promo-sync-for-codereduction'); ?></h2>
        <p>
            <?php esc_html_e('Dans « Configuration », cochez la case d\'accord puis cliquez sur « Connecter mon site ». Il n\'y a ni compte à créer ni mot de passe. Le site doit être en ligne et en https.', 'code-promo-sync-for-codereduction'); ?>
            <a href="<?php echo esc_url($reglages); ?>"><?php esc_html_e('Ouvrir la configuration', 'code-promo-sync-for-codereduction'); ?></a>
        </p>
        <p><?php esc_html_e('C\'est tout : la page des marques est créée pour vous, et chaque marque a aussitôt sa page à l\'adresse /code-promo/nom-de-la-marque/. Les étapes suivantes ne servent qu\'à personnaliser.', 'code-promo-sync-for-codereduction'); ?></p>

        <h2><?php esc_html_e('2. Personnaliser la page des marques', 'code-promo-sync-for-codereduction'); ?></h2>
        <p><?php esc_html_e('La page des marques est une page WordPress ordinaire, qui sert de modèle à toutes les marques. Ouvrez-la depuis « Configuration » (bouton « Modifier cette page ») : déplacez, retirez ou ajoutez ses éléments, et écrivez votre propre texte autour.', 'code-promo-sync-for-codereduction'); ?></p>
        <p><?php esc_html_e('Dans son titre et son texte, {marque} est remplacé par le nom de la marque et {nb} par le nombre d\'offres affichées. Exemple : « Code promo {marque} ».', 'code-promo-sync-for-codereduction'); ?></p>
        <p><?php esc_html_e('Chaque élément existe sous deux formes, au choix : un bloc de l\'éditeur WordPress (cherchez « code promo » dans la liste des blocs) et un code court, à coller dans n\'importe quel éditeur.', 'code-promo-sync-for-codereduction'); ?></p>
        <table class="widefat striped cpsfc-elements">
            <thead>
                <tr>
                    <th><?php esc_html_e('Bloc', 'code-promo-sync-for-codereduction'); ?></th>
                    <th><?php esc_html_e('Code court', 'code-promo-sync-for-codereduction'); ?></th>
                    <th><?php esc_html_e('Ce qu\'il affiche', 'code-promo-sync-for-codereduction'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($elements as $element) : ?>
                    <tr>
                        <td><?php echo esc_html($element[0]); ?></td>
                        <td><code><?php echo esc_html($element[1]); ?></code></td>
                        <td><?php echo esc_html($element[2]); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p><?php esc_html_e('Avec Elementor, Divi, WPBakery ou un autre constructeur de pages, utilisez son élément « Code court » (Shortcode) et collez-y le code court voulu.', 'code-promo-sync-for-codereduction'); ?></p>

        <h2><?php esc_html_e('3. Afficher des codes promo ailleurs sur le site', 'code-promo-sync-for-codereduction'); ?></h2>
        <ul class="ul-disc">
            <li><?php esc_html_e('Dans un article sur une marque :', 'code-promo-sync-for-codereduction'); ?> <code>[codes_promo marque="nike"]</code>. <?php esc_html_e('Le nom à saisir est la fin de l\'adresse de la page de la marque.', 'code-promo-sync-for-codereduction'); ?></li>
            <li><?php esc_html_e('Sur la page d\'accueil, pour faire découvrir les marques :', 'code-promo-sync-for-codereduction'); ?> <code>[liste_marques nombre="12"]</code></li>
            <li><?php esc_html_e('Dans l\'en-tête, une colonne latérale ou le pied de page :', 'code-promo-sync-for-codereduction'); ?> <code>[search_marque]</code>. <?php esc_html_e('Quand votre site n\'a pas la marque cherchée, la recherche propose de la chercher sur codereduction.promo.', 'code-promo-sync-for-codereduction'); ?></li>
        </ul>

        <h2><?php esc_html_e('4. Régler l\'apparence', 'code-promo-sync-for-codereduction'); ?></h2>
        <p><?php esc_html_e('Par défaut, les offres suivent votre thème : même police, mêmes couleurs, mêmes boutons que le reste du site. Dans « Configuration », vous pouvez préférer vos propres couleurs (une couleur principale suffit), choisir entre liste et grille, arrondir plus ou moins les angles et changer le texte du bouton. L\'aperçu montre le résultat avant d\'enregistrer.', 'code-promo-sync-for-codereduction'); ?></p>

        <h2><?php esc_html_e('5. Ce qui se passe ensuite', 'code-promo-sync-for-codereduction'); ?></h2>
        <ul class="ul-disc">
            <li><?php esc_html_e('Les offres se mettent à jour toutes seules une fois par jour. Seules les offres valables sont gardées ; chaque marque en affiche cinq au plus, suivies du lien vers toutes ses offres.', 'code-promo-sync-for-codereduction'); ?></li>
            <li><?php esc_html_e('« Voir le code » ouvre l\'offre sur codereduction.promo dans un nouvel onglet : le code promo s\'y affiche, et le visiteur va chez le marchand depuis cette page.', 'code-promo-sync-for-codereduction'); ?></li>
            <li><?php esc_html_e('Une marque qui n\'a plus d\'offre garde sa page et son adresse : la page propose alors de chercher ses offres sur codereduction.promo.', 'code-promo-sync-for-codereduction'); ?></li>
            <li><?php esc_html_e('Dans « Liste des marques », vous pouvez renommer une marque, changer son adresse, la dépublier et lui écrire une description. La synchronisation ne revient jamais sur ces choix.', 'code-promo-sync-for-codereduction'); ?></li>
            <li><?php esc_html_e('Désactiver l\'extension n\'efface rien. La supprimer efface ses marques, ses offres et ses réglages.', 'code-promo-sync-for-codereduction'); ?></li>
        </ul>

        <h2><?php esc_html_e('Des questions ?', 'code-promo-sync-for-codereduction'); ?></h2>
        <p>
            <?php esc_html_e('Écrivez-nous à', 'code-promo-sync-for-codereduction'); ?>
            <a href="mailto:contact@lespinsdessables.com?subject=Code%20Promo%20Sync">contact@lespinsdessables.com</a>.
        </p>

        <h2><?php esc_html_e('Marques et logos', 'code-promo-sync-for-codereduction'); ?></h2>
        <p><?php esc_html_e('Les marques et logos affichés appartiennent à leurs titulaires. Leur présence n\'implique ni affiliation, ni autorisation, ni partenariat officiel avec ces marques. Les offres sont données à titre indicatif : les conditions qui font foi sont celles du marchand.', 'code-promo-sync-for-codereduction'); ?></p>
    </div>
    <?php
}

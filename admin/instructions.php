<?php
// Bloquer l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

function cpsfc_render_instructions_page() {
    ?>
    <div class="wrap">
        <h1>Mode d'emploi</h1>
        <h2>1- Accès API</h2>
        <p>Créez un login et mot de passe API sur ce <a target="_blank" href="https://www.codereduction.promo/code-promo/registration">lien</a>.</p>
        <h2>2- Configuration</h2>
        <h3>Paramètres API</h3>
        <p>Renseignez votre utilisateur et mot de passe API.</p>
        <h3>Page Marque</h3>
        <p>- Sélectionnez dans la liste déroulante votre modèle de page qui servira pour les marques.</p>
        <p>- renseignez le modèle de Meta Title et Meta description.</p>
        <p>Vous pouvez inclure les variables <code>{marque}</code> pour le nom de la marque, et <code>{nb}</code> pour le nombre de codes promo de cette marque.</p>
        <p>- renseignez le slug des pages marques.</p>
        <h3>Page Catégorie</h3>
        <p>Il s'agit d'une taxonomie personnalisée correspondant aux catégories de marques.</p>
        <p>- renseignez le modèle de Meta Title et Meta description.</p>
        <p>Vous pouvez inclure la variable <code>{categorie}</code> pour le nom de la catégorie.</p>
        <p>- renseignez le slug des pages catégories.</p>
        <h3>Personnalisation</h3>
        <p>Définissez ici les styles pour les codes promo actifs, inactifs et boutons catégories.</p>
        <h2>3- Intégration</h2>
        <h3>Page marque</h3>
        <p>Sur la page que vous avez sélectionné comme modèle de marque lors de la configuration, vous pouvez intégrer les shorts codes suivants :</p>
        <p><code>[codes_promo]</code> : affiche la liste des codes promo de la marque.</p>
        <p><code>[categories_marque]</code> : affiche les liens vers les catégories de la marques.</p>
        <p><code>[logo_marque]</code> : affiche le logo de la marques (width 200px).</p>
        <p><code>[description_marque]</code> : affiche la description de la marque (si vous en avez renseigné une depuis la page "Liste des Marques").</p>
        <p>La variable <code>{marque}</code> sera automatiquement remplacée par le nom de la marque dans le corps de la page ainsi que le <code>titre &lt;h1&gt;</code> de la page.</p>
        <h3>Recherche</h3>
        <p>A l'endroit que vous désirez (header, page, ...) vous pouvez insérer le short code suivant :</p>
        <p><code>[search_marque]</code> : affiche un champ de recherche pour les marques.</p>
        <h2>4- Suivi des synchronisations</h2>
        <p>Dans le menu "Suivi des synchronisations" vous pourrez voir le nombre de marques synchronisées et lancer une synchronisation manuelle.</p>
        <p>nb :</p>
        <p>- lors de la synchronisation manuelle, vous devez laissez la page ouverte ou le process de synchronisation se stoppera.</p>
        <p>- les synchronisations automatiques se feront chaque jour à 2h du matin (une synchronisation complète peut prendre plusieurs heures).</p>
        <h2>5- Liste des marques</h2>
        <p>Vous pourrez ici visualiser la liste des marques synchronisées, changer leurs nom, leurs slug, ajouter une description, et les publier/dépublier (par défaut les nouvelles marques synchronisées seront automatiquement publiées).</p>
        <h2>Des questions ?</h2>
        <p>Envoyez-nous un email à <a href="mailto:contact@lespinsdessables.com?subject=plugin code promo sync">contact@lespinsdessables.com</a> en nous précisant l'objet de votre demande et un maximum de détails, nous nous efforcerons de répondre dans les plus brefs délais.</p>
        <h2>Disclamer</h2>
        <p>Les marques et logos utilisés dans ce plugin sont la propriété exclusive de leurs détenteurs respectifs. Le plugin est destiné à fournir des informations pratiques pour les utilisateurs, mais en aucun cas il n’implique une affiliation, une autorisation ou un partenariat officiel avec les marques mentionnées.</p>
        <p>L'utilisation de ces marques et logos ne donne en aucun cas droit à leur reproduction ou à leur utilisation commerciale sans l'accord préalable des détenteurs des droits. Nous déclinons toute responsabilité quant à l'exactitude des informations fournies, notamment en ce qui concerne les codes promotionnels ou les conditions d'utilisation. Les utilisateurs sont invités à vérifier directement auprès des marques pour toute question relative à l’utilisation des codes promo ou des conditions spécifiques.</p>
    </div>
    <?php
}
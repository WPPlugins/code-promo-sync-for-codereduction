/*
 * Blocs de Code Promo Sync dans l'éditeur WordPress. Chaque bloc montre son rendu réel (calculé par le site) et, dans
 * la colonne de droite, ses quelques réglages. Titre, description, icône et attributs sont déclarés côté serveur.
 */
(function (wp) {
    if (!wp || !wp.blocks || !window.cpsfcBlocs) {
        return;
    }
    var el = wp.element.createElement;
    var Rendu = wp.serverSideRender;
    var editeur = wp.blockEditor;
    var composants = wp.components;

    function champ(reglage, props) {
        var commun = {
            key: reglage.nom,
            label: reglage.titre,
            help: reglage.aide || undefined,
            value: props.attributes[reglage.nom],
            __nextHasNoMarginBottom: true,
            __next40pxDefaultSize: true,
            onChange: function (valeur) {
                var modification = {};
                modification[reglage.nom] = reglage.nombre ? (parseInt(valeur, 10) || reglage.defaut) : valeur;
                props.setAttributes(modification);
            }
        };
        if (reglage.choix) {
            commun.options = reglage.choix;
            return el(composants.SelectControl, commun);
        }
        if (reglage.nombre) {
            commun.min = reglage.min;
            commun.max = reglage.max;
            return el(composants.RangeControl, commun);
        }
        return el(composants.TextControl, commun);
    }

    window.cpsfcBlocs.blocs.forEach(function (bloc) {
        wp.blocks.registerBlockType(bloc.nom, {
            edit: function (props) {
                var champs = bloc.champs.map(function (reglage) {
                    return champ(reglage, props);
                });
                return el(
                    wp.element.Fragment,
                    null,
                    champs.length
                        ? el(editeur.InspectorControls, null, el(composants.PanelBody, { title: window.cpsfcBlocs.reglages }, champs))
                        : null,
                    el(
                        'div',
                        editeur.useBlockProps(),
                        el(composants.Disabled, null, el(Rendu, { block: bloc.nom, attributes: props.attributes }))
                    )
                );
            },
            save: function () {
                return null;
            }
        });
    });
})(window.wp);

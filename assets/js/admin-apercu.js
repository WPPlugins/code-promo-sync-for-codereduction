/*
 * Réglages d'apparence : l'aperçu suit chaque choix (style, couleurs, disposition, arrondi, texte du bouton), et la
 * couleur principale recalcule toute la palette.
 */
document.addEventListener('DOMContentLoaded', function () {
    var apercu = document.getElementById('cpsfc-apercu');
    if (!apercu) {
        return;
    }
    var formulaire = apercu.closest('form');
    var couleurs = formulaire.querySelectorAll('input[type="color"][data-variable]');
    var accent = document.getElementById('cpsfc_accent');
    var rayon = document.getElementById('cpsfc_rayon');
    var texte = document.getElementById('cpsfc_texte_bouton');

    function choix(nom) {
        var coche = formulaire.querySelector('input[name="' + nom + '"]:checked');
        return coche ? coche.value : '';
    }
    function rvb(hex) {
        var n = parseInt(hex.slice(1), 16);
        return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
    }
    function hex(c) {
        return '#' + c.map(function (v) {
            return ('0' + Math.max(0, Math.min(255, Math.round(v))).toString(16)).slice(-2);
        }).join('');
    }
    /* part de la couleur a, le reste de la couleur b */
    function melange(a, b, part) {
        var ca = rvb(a);
        var cb = rvb(b);
        return hex(ca.map(function (v, i) {
            return v * part + cb[i] * (1 - part);
        }));
    }
    /* luminance relative (WCAG) */
    function luminance(couleur) {
        var c = rvb(couleur).map(function (v) {
            v /= 255;
            return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
    }
    /* texte lisible sur un fond : foncé sur un fond clair, blanc sur un fond foncé */
    function lisible(fond) {
        return luminance(fond) > 0.4 ? '#1e1e1e' : '#ffffff';
    }
    function palette(principale, sombre) {
        var fond = sombre ? '#1f2329' : '#ffffff';
        var trait = sombre ? '#3a4048' : '#e2e4e7';
        var doux = melange(principale, fond, sombre ? 0.28 : 0.16);
        var surDoux = sombre ? melange(principale, '#ffffff', 0.35) : melange(principale, '#000000', 0.5);
        var survol = sombre ? melange(principale, '#ffffff', 0.85) : melange(principale, '#000000', 0.85);
        return {
            cpsfc_active_bg_color: fond,
            cpsfc_active_border_color: trait,
            cpsfc_active_ico_bg_color: doux,
            cpsfc_active_ico_text_color: surDoux,
            cpsfc_active_title_color: sombre ? '#f0f0f1' : '#1e1e1e',
            cpsfc_active_text_color: sombre ? '#c3c4c7' : '#50575e',
            cpsfc_active_text_expire_color: sombre ? '#a7aaad' : '#787c82',
            cpsfc_active_button_bg_color: principale,
            cpsfc_active_button_text_color: lisible(principale),
            cpsfc_active_button_bg_color_hover: survol,
            cpsfc_active_button_text_color_hover: lisible(survol),
            cpsfc_categorie_bg_color: doux,
            cpsfc_categorie_text_color: surDoux,
            cpsfc_categorie_bg_color_hover: principale,
            cpsfc_categorie_text_color_hover: lisible(principale),
            cpsfc_search_bg_color: fond,
            cpsfc_search_text_color: sombre ? '#f0f0f1' : '#1e1e1e',
            cpsfc_search_border_color: trait,
            cpsfc_search_accent_color: principale,
            cpsfc_search_hover_bg_color: melange(principale, fond, sombre ? 0.22 : 0.1)
        };
    }
    function recalculer() {
        var valeurs = palette(accent.value, choix('cpsfc_palette') === 'sombre');
        couleurs.forEach(function (champ) {
            if (valeurs[champ.name]) {
                champ.value = valeurs[champ.name];
            }
        });
        appliquer();
    }
    function appliquer() {
        var style = choix('cpsfc_style') === 'couleurs' ? 'couleurs' : 'theme';
        formulaire.querySelectorAll('.cpsfc-si-couleurs').forEach(function (bloc) {
            bloc.classList.toggle('cpsfc-masque', style !== 'couleurs');
        });
        formulaire.querySelectorAll('.cpsfc-si-theme').forEach(function (bloc) {
            bloc.classList.toggle('cpsfc-masque', style !== 'theme');
        });
        apercu.querySelectorAll('.cpsfc').forEach(function (bloc) {
            bloc.classList.toggle('cpsfc--couleurs', style === 'couleurs');
            bloc.classList.toggle('cpsfc--theme', style === 'theme');
        });
        var fond = '';
        couleurs.forEach(function (champ) {
            if (style === 'couleurs') {
                apercu.style.setProperty(champ.dataset.variable, champ.value);
            } else {
                apercu.style.removeProperty(champ.dataset.variable);
            }
            if (champ.name === 'cpsfc_active_bg_color') {
                fond = champ.value;
            }
        });
        // l'aperçu se pose sur un fond sombre quand les offres sont sombres, comme elles le seraient sur le site
        apercu.classList.toggle('cpsfc-apercu-sombre', style === 'couleurs' && fond !== '' && luminance(fond) < 0.2);
        var offres = apercu.querySelector('[data-cpsfc-offres]');
        offres.classList.toggle('cpsfc--grille', choix('cpsfc_disposition') === 'grille');
        offres.classList.toggle('cpsfc--liste', choix('cpsfc_disposition') !== 'grille');
        apercu.style.setProperty('--cpsfc-rayon', rayon.value + 'px');
        document.getElementById('cpsfc-rayon-valeur').textContent = rayon.value + ' px';
        apercu.querySelectorAll('[data-cpsfc-bouton]').forEach(function (bouton) {
            bouton.textContent = texte.value.trim() || texte.placeholder;
        });
    }

    formulaire.addEventListener('input', function (evenement) {
        var champ = evenement.target;
        if (champ === accent || champ.name === 'cpsfc_palette') {
            recalculer();
        } else {
            appliquer();
        }
    });
    formulaire.addEventListener('change', function (evenement) {
        if (evenement.target.name === 'cpsfc_palette') {
            recalculer();
        } else {
            appliquer();
        }
    });
    appliquer();
});

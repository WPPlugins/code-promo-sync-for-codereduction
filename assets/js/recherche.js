/* Recherche d'une marque ([search_marque]) : interroge le site lui-même, puis propose codereduction.promo s'il n'a rien. */
document.addEventListener('DOMContentLoaded', function () {
    if (typeof cpsfcRecherche === 'undefined') {
        return;
    }
    document.querySelectorAll('.cps-search-container').forEach(function (bloc) {
        var champ = bloc.querySelector('.cps-search-input');
        var liste = bloc.querySelector('.cps-search-results');
        var attente = null;
        var numero = 0;
        var actif = -1;
        if (!champ || !liste || champ.readOnly) {
            return;
        }

        function ouvrir(ouvert) {
            liste.hidden = !ouvert;
            champ.setAttribute('aria-expanded', ouvert && liste.children.length ? 'true' : 'false');
            if (!ouvert) {
                activer(-1);
            }
        }

        function vider() {
            liste.textContent = '';
            actif = -1;
            champ.removeAttribute('aria-activedescendant');
            champ.setAttribute('aria-expanded', 'false');
        }

        function liens() {
            return liste.querySelectorAll('li > a');
        }

        function activer(rang) {
            var tous = liens();
            tous.forEach(function (lien) {
                lien.parentNode.classList.remove('cps-search-actif');
                lien.parentNode.setAttribute('aria-selected', 'false');
            });
            actif = rang;
            if (rang < 0 || rang >= tous.length) {
                actif = -1;
                champ.removeAttribute('aria-activedescendant');
                return;
            }
            tous[rang].parentNode.classList.add('cps-search-actif');
            tous[rang].parentNode.setAttribute('aria-selected', 'true');
            champ.setAttribute('aria-activedescendant', tous[rang].parentNode.id);
            tous[rang].parentNode.scrollIntoView({ block: 'nearest' });
        }

        /* Le nom de la marque, avec les lettres cherchées mises en valeur. */
        function nom(texte, mots) {
            var span = document.createElement('span');
            var debut = texte.toLowerCase().indexOf(mots.toLowerCase());
            span.className = 'cps-search-name';
            if (debut === -1) {
                span.textContent = texte;
                return span;
            }
            var marque = document.createElement('mark');
            marque.textContent = texte.substr(debut, mots.length);
            span.appendChild(document.createTextNode(texte.substr(0, debut)));
            span.appendChild(marque);
            span.appendChild(document.createTextNode(texte.substr(debut + mots.length)));
            return span;
        }

        function ligne(marque, mots) {
            var li = document.createElement('li');
            var lien = document.createElement('a');
            li.id = liste.id + '-' + liste.children.length;
            li.setAttribute('role', 'option');
            lien.href = marque.url;
            if (marque.logo) {
                var logo = document.createElement('img');
                logo.className = 'cps-search-logo';
                logo.src = marque.logo;
                logo.alt = '';
                logo.loading = 'lazy';
                logo.width = 40;
                logo.height = 40;
                logo.onerror = function () { logo.style.visibility = 'hidden'; };
                lien.appendChild(logo);
            }
            lien.appendChild(nom(marque.name, mots));
            if (marque.nb > 0) {
                var nombre = document.createElement('span');
                nombre.className = 'cps-search-count';
                nombre.textContent = (marque.nb > 1 ? cpsfcRecherche.offres : cpsfcRecherche.offre).replace('%d', marque.nb);
                lien.appendChild(nombre);
            }
            li.appendChild(lien);
            liste.appendChild(li);
        }

        function ailleurs(mots, adresse) {
            var li = document.createElement('li');
            var lien = document.createElement('a');
            li.id = liste.id + '-' + liste.children.length;
            li.className = 'cps-search-ailleurs';
            li.setAttribute('role', 'option');
            lien.href = adresse;
            lien.target = '_blank';
            lien.rel = 'noopener';
            lien.textContent = cpsfcRecherche.ailleurs.replace('%s', mots);
            li.appendChild(lien);
            liste.appendChild(li);
        }

        function chercher() {
            var mots = champ.value.trim();
            clearTimeout(attente);
            if (mots.length < 3) {
                numero++;
                bloc.classList.remove('cps-search-attente');
                vider();
                return;
            }
            attente = setTimeout(function () {
                var moi = ++numero;
                var separateur = cpsfcRecherche.adresse.indexOf('?') === -1 ? '?' : '&';
                bloc.classList.add('cps-search-attente');
                fetch(cpsfcRecherche.adresse + separateur + 'query=' + encodeURIComponent(mots))
                    .then(function (reponse) { return reponse.json(); })
                    .then(function (donnees) {
                        if (moi !== numero) {
                            return;
                        }
                        bloc.classList.remove('cps-search-attente');
                        vider();
                        (donnees.resultats || []).forEach(function (marque) {
                            ligne(marque, mots);
                        });
                        if (!liste.children.length) {
                            var rien = document.createElement('li');
                            rien.className = 'cps-search-vide';
                            rien.textContent = cpsfcRecherche.vide;
                            liste.appendChild(rien);
                        }
                        if (donnees.ailleurs) {
                            ailleurs(mots, donnees.ailleurs);
                        }
                        ouvrir(true);
                    })
                    .catch(function () {
                        if (moi === numero) {
                            bloc.classList.remove('cps-search-attente');
                            vider();
                        }
                    });
            }, 250);
        }

        champ.addEventListener('input', chercher);
        champ.addEventListener('focus', function () {
            if (liste.children.length) {
                ouvrir(true);
            }
        });
        champ.addEventListener('keydown', function (evenement) {
            var tous = liens();
            if (evenement.key === 'Escape') {
                ouvrir(false);
                return;
            }
            if (liste.hidden || !tous.length) {
                return;
            }
            if (evenement.key === 'ArrowDown') {
                evenement.preventDefault();
                activer(actif + 1 >= tous.length ? 0 : actif + 1);
            } else if (evenement.key === 'ArrowUp') {
                evenement.preventDefault();
                activer(actif <= 0 ? tous.length - 1 : actif - 1);
            } else if (evenement.key === 'Enter' && actif >= 0) {
                evenement.preventDefault();
                tous[actif].click();
            }
        });
        document.addEventListener('click', function (evenement) {
            if (!bloc.contains(evenement.target)) {
                ouvrir(false);
            }
        });
    });
});

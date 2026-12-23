// Daral bi : le site fonctionne sans JavaScript ; ce fichier ne fait qu'ajouter du confort.
document.documentElement.classList.add('js');

document.addEventListener('DOMContentLoaded', () => {
  // Menu repliable sur mobile
  const bouton = document.querySelector('.entete__menu');
  const nav = document.getElementById('navigation');
  if (bouton && nav) {
    bouton.addEventListener('click', () => {
      const ouvert = nav.classList.toggle('est-ouverte');
      bouton.setAttribute('aria-expanded', String(ouvert));
    });
  }

  // En-tête : une ombre apparaît dès que la page défile
  const entete = document.querySelector('.entete');
  if (entete) {
    const majEntete = () => entete.classList.toggle('est-defile', window.scrollY > 8);
    majEntete();
    window.addEventListener('scroll', majEntete, { passive: true });
  }

  const animations = !window.matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window;

  // Apparition progressive des cartes et blocs au défilement
  if (animations) {
    const cibles = document.querySelectorAll(
      '.grille-annonces .carte, .especes .espece, .etapes li, .indicateurs li, .commande, .grille-admin .panneau, .panier-ligne, .appel-vendeur__grille'
    );
    const observateur = new IntersectionObserver((entrees) => {
      entrees.forEach((entree) => {
        if (entree.isIntersecting) {
          entree.target.classList.add('est-visible');
          observateur.unobserve(entree.target);
        }
      });
    }, { rootMargin: '0px 0px -40px 0px', threshold: 0.08 });
    cibles.forEach((el) => {
      // Décalage en cascade entre éléments voisins d'une même grille
      const rang = Array.prototype.indexOf.call(el.parentElement.children, el);
      el.style.setProperty('--delai', (rang % 4) * 70 + 'ms');
      el.classList.add('a-reveler');
      observateur.observe(el);
    });
  }

  // Les chiffres clés défilent jusqu'à leur valeur
  if (animations) {
    const espace = '\u202F';
    document.querySelectorAll('.chiffres-cles strong, .indicateurs strong').forEach((el) => {
      const texte = el.textContent.trim();
      const m = texte.match(/^(\d[\d\u202F\u00A0 ]*\d|\d)([\s\u202F\u00A0]*\D*)$/);
      if (!m) return;
      const cible = parseInt(m[1].replace(/\D/g, ''), 10);
      const suffixe = m[2];
      if (!cible) return;
      const formater = (n) => String(n).replace(/\B(?=(\d{3})+(?!\d))/g, espace) + suffixe;
      const duree = 900;
      let debut = null;
      el.textContent = formater(0);
      const pas = (t) => {
        if (debut === null) debut = t;
        const p = Math.min(1, (t - debut) / duree);
        const adouci = 1 - Math.pow(1 - p, 3);
        el.textContent = formater(Math.round(cible * adouci));
        if (p < 1) requestAnimationFrame(pas);
      };
      const obs = new IntersectionObserver(([e]) => {
        if (e.isIntersecting) {
          obs.disconnect();
          requestAnimationFrame(pas);
        }
      });
      obs.observe(el);
    });
  }

  // Sur téléphone, les filtres sont repliés pour montrer d'abord les résultats
  if (window.matchMedia('(max-width: 900px)').matches) {
    document.querySelectorAll('details[data-replier-mobile]').forEach((d) => d.removeAttribute('open'));
  }

  // Confirmation avant une action irréversible
  document.querySelectorAll('form[data-confirmer]').forEach((form) => {
    form.addEventListener('submit', (evenement) => {
      if (!window.confirm(form.dataset.confirmer)) {
        evenement.preventDefault();
      }
    });
  });

  // Aperçu de la photo choisie
  document.querySelectorAll('input[type="file"][data-apercu]').forEach((champ) => {
    const image = document.getElementById(champ.dataset.apercu);
    champ.addEventListener('change', () => {
      const fichier = champ.files && champ.files[0];
      if (!image || !fichier || !fichier.type.startsWith('image/')) {
        return;
      }
      image.src = URL.createObjectURL(fichier);
      image.hidden = false;
    });
  });

  // Les listes de tri et de filtre s'appliquent dès qu'on les change
  document.querySelectorAll('select[data-envoi-auto]').forEach((liste) => {
    liste.addEventListener('change', () => liste.form && liste.form.submit());
  });
});

// Tests de bout en bout de Daral bi, par requêtes HTTP.
//
// Ils partent d'une base de démonstration neuve et d'un serveur lancé :
//   DARAL_ADMIN_PASSWORD=… php database/install.php --reset --demo
//   php -S 127.0.0.1:8080 -t public router.php
//   DARAL_ADMIN_PASSWORD=… node tests/parcours.test.js
//
// Node 18 ou plus récent (fetch et FormData intégrés), sans dépendance.
const fs = require('fs');
const path = require('path');
const B = process.env.DARAL_URL || 'http://127.0.0.1:8080';
const MDP_ADMIN = process.env.DARAL_ADMIN_PASSWORD;
const PNG = path.join(__dirname, 'fixtures', 'photo.png');
if (!MDP_ADMIN) {
  console.error('Indiquez le mot de passe administrateur dans DARAL_ADMIN_PASSWORD.');
  process.exit(2);
}
const DEMO = 'demo-daral-2026';
let ok = 0, ko = 0;
const verifier = (cond, nom, info = '') => { cond ? ok++ : ko++; console.log((cond ? 'OK  ' : 'ÉCHEC ') + nom + (cond ? '' : '  ' + info)); };

class Client {
  constructor() { this.cookie = ''; }
  async req(path, { method = 'GET', body } = {}) {
    const r = await fetch(B + path, { method, body, redirect: 'manual', headers: this.cookie ? { cookie: this.cookie } : {} });
    const sc = r.headers.get('set-cookie');
    if (sc) {
      const m = sc.match(/daralbi=([^;]*)/g);
      if (m) { const last = m[m.length - 1]; this.cookie = last.endsWith('=deleted') ? '' : last; }
    }
    const texte = await r.text();
    return { status: r.status, loc: r.headers.get('location') || '', texte };
  }
  async jeton(path) {
    const r = await this.req(path);
    const m = r.texte.match(/name="csrf" value="([a-f0-9]+)"/);
    return m ? m[1] : null;
  }
  async post(path, champs, page = path) {
    const csrf = await this.jeton(page);
    const f = new FormData();
    f.set('csrf', csrf);
    for (const [k, v] of Object.entries(champs)) f.set(k, v);
    return this.req(path, { method: 'POST', body: f });
  }
  async suivre(r) { return r.loc ? this.req(r.loc.replace(B, '').replace(/^(?!\/)/, '/')) : r; }
  async connexion(email, mdp) { return this.post('/connexion.php', { email, mot_de_passe: mdp }); }
}

const statutAnnonce = async (id) => {
  const r = await new Client().req('/annonce.php?id=' + id);
  if (r.texte.includes('etiquette--reservee')) return 'reservee';
  if (r.texte.includes('etiquette--vendue')) return 'vendue';
  return 'disponible';
};

(async () => {
  // ---- Visiteur ----
  const v = new Client();
  let r = await v.req('/admin/index.php');
  verifier(r.status === 302 && r.loc.includes('admin/connexion.php'), 'admin refusé au visiteur');
  r = await v.req('/vendeur/annonce.php');
  verifier(r.status === 302 && r.loc.includes('connexion.php'), 'espace vendeur refusé au visiteur');
  r = await v.req('/annonce.php?id=1');
  verifier(!r.texte.includes('77 000 00 01'), 'numéro du vendeur caché au visiteur');

  // POST sans jeton CSRF
  const f = new FormData(); f.set('action', 'ajouter'); f.set('annonce', '1');
  r = await v.req('/panier.php', { method: 'POST', body: f });
  verifier(r.status === 400, 'POST sans jeton CSRF refusé', r.status);
  const f2 = new FormData(); f2.set('csrf', 'faux'); f2.set('email', 'client@demo.example'); f2.set('mot_de_passe', DEMO);
  r = await v.req('/connexion.php', { method: 'POST', body: f2 });
  verifier(r.status === 400, 'POST avec faux jeton refusé', r.status);
  r = await v.req('/deconnexion.php');
  verifier(r.status === 405, 'déconnexion par GET refusée', r.status);

  // Fichiers sensibles
  for (const p of ['/install.php', '/config.local.php', '/src/bootstrap.php', '/database/schema.sql', '/router.php', '/.git/config', '/uploads/.htaccess']) {
    r = await v.req(p);
    verifier(r.status === 404, 'inaccessible : ' + p, r.status);
  }

  // Limitation des tentatives
  const brute = new Client();
  for (let i = 0; i < 5; i++) await brute.connexion('eleveur@demo.example', 'mauvais' + i);
  r = await brute.connexion('eleveur@demo.example', DEMO);
  verifier(r.status === 200 && r.texte.includes('Trop de tentatives'), 'connexion bloquée après 5 échecs, même avec le bon mot de passe');

  // Redirection ouverte
  const c = new Client();
  r = await c.post('/connexion.php?retour=https://exemple.invalid/', { email: 'client@demo.example', mot_de_passe: DEMO, retour: '//exemple.invalid/' });
  verifier(r.status === 302 && !r.loc.includes('exemple.invalid'), 'retour vers un autre site ignoré', r.loc);

  // ---- Achat ----
  r = await c.req('/annonce.php?id=1');
  verifier(r.texte.includes('77 000 00 01'), 'numéro du vendeur visible une fois connecté');
  r = await c.post('/panier.php', { action: 'ajouter', annonce: '1' }, '/annonce.php?id=1');
  verifier(r.status === 302, 'ajout au panier');
  r = await c.post('/commande.php', { telephone: '77 111 22 33', adresse: 'Point E, Dakar', mode_paiement: 'carte' });
  verifier(r.status === 200 && r.texte.includes('Choisissez un mode de paiement'), 'mode de paiement inconnu refusé');
  r = await c.post('/commande.php', { telephone: '77 111 22 33', adresse: 'Point E, Dakar', mode_paiement: 'wave' });
  verifier(r.status === 302 && r.loc.includes('mes-commandes'), 'commande passée', r.status + ' ' + r.loc);
  r = await c.suivre(r);
  verifier(r.texte.includes('simulé'), 'message de paiement simulé');
  verifier(await statutAnnonce(1) === 'reservee', 'annonce réservée après commande');
  const idCommande = (r.texte.match(/name="commande" value="(\d+)"/) || [])[1];

  // Un autre acheteur ne peut pas commander la même bête
  const c2 = new Client();
  await c2.connexion('client2@demo.example', DEMO);
  r = await c2.post('/panier.php', { action: 'ajouter', annonce: '1' }, '/panier.php');
  r = await c2.suivre(r);
  verifier(r.texte.includes('plus disponible'), 'bête réservée impossible à remettre au panier');

  // Un client n'accède pas à l'espace vendeur
  r = await c.req('/vendeur/index.php');
  verifier(r.status === 302 && r.loc.includes('devenir-vendeur'), "client renvoyé vers « Devenir vendeur »");

  // ---- Vendeur : propriété des annonces ----
  const ve = new Client();
  await ve.connexion('ferme@demo.example', DEMO);
  r = await ve.req('/vendeur/annonce.php?id=1');
  verifier(r.status === 302, "un vendeur ne peut pas ouvrir l'annonce d'un autre", r.status);
  r = await ve.post('/vendeur/annonce.php', { id: '1', titre: 'Piratée', description: 'x'.repeat(30), prix: '1000', categorie_id: '1', region_id: '1' }, '/vendeur/annonce.php');
  verifier(r.status === 302 && (await statutAnnonce(1)) && !(await new Client().req('/annonce.php?id=1')).texte.includes('Piratée'), "modification de l'annonce d'un autre refusée");
  r = await ve.post('/vendeur/supprimer.php', { annonce: '2' }, '/vendeur/index.php');
  verifier((await new Client().req('/annonce.php?id=2')).status === 200, "suppression de l'annonce d'un autre refusée");
  r = await ve.post('/vendeur/index.php', { commande: idCommande, statut: 'confirmee' }, '/vendeur/index.php');
  r = await ve.suivre(r);
  verifier(r.texte.includes("pas possible"), "un vendeur ne peut pas traiter la commande d'un autre");

  // ---- Envoi de photos ----
  const envoyer = async (nom, contenu, type) => {
    const csrf = await ve.jeton('/vendeur/annonce.php');
    const fd = new FormData();
    Object.entries({ csrf, titre: 'Test photo ' + nom, description: 'Description de test suffisamment longue.', prix: '50000', categorie_id: '2', region_id: '2' })
      .forEach(([k, val]) => fd.set(k, val));
    fd.set('photo', new Blob([contenu], { type }), nom);
    return ve.req('/vendeur/annonce.php', { method: 'POST', body: fd });
  };
  r = await envoyer('photo.jpg', '<?php echo "pirate"; ?>', 'image/jpeg');
  verifier(r.status === 200 && r.texte.includes('JPEG, PNG ou WebP'), 'script PHP déguisé en .jpg refusé');
  r = await envoyer('shell.php', '<?php system($_GET["c"]); ?>', 'image/png');
  verifier(r.status === 200 && r.texte.includes('JPEG, PNG ou WebP'), 'fichier .php refusé');
  const png = fs.readFileSync(PNG);
  r = await envoyer('vraie.png', Buffer.concat([png, Buffer.from('<?php echo "pirate"; ?>')]), 'image/png');
  verifier(r.status === 302, 'image valide acceptée (même avec du PHP collé à la fin)', r.status);
  const fiche = await ve.suivre(r);
  const src = (fiche.texte.match(/src="(uploads\/annonces\/[a-f0-9]{32}\.png)"/) || [])[1];
  verifier(!!src, 'photo renommée au hasard avec extension .png', fiche.texte.slice(0, 0));
  if (src) {
    const img = await fetch(B + '/' + src);
    verifier(img.status === 200 && img.headers.get('content-type').startsWith('image/png'), 'photo servie comme image');
    verifier((await new Client().req('/' + src.replace('.png', '.php'))).status === 404, 'aucun .php servi depuis uploads/');
  }

  // ---- Suivi de commande par le vendeur concerné ----
  const vb = new Client();
  await vb.connexion('bergerie@demo.example', DEMO);
  r = await vb.post('/vendeur/index.php', { commande: idCommande, statut: 'livree' }, '/vendeur/index.php');
  r = await vb.suivre(r);
  verifier(r.texte.includes('pas possible'), 'saut d’étape interdit (en attente → livrée)');
  for (const s of ['confirmee', 'en_livraison', 'livree']) {
    r = await vb.post('/vendeur/index.php', { commande: idCommande, statut: s }, '/vendeur/index.php');
  }
  verifier(await statutAnnonce(1) === 'vendue', 'annonce vendue après livraison');
  r = await c.post('/mes-commandes.php', { commande: idCommande });
  r = await c.suivre(r);
  verifier(r.texte.includes('plus être annulée'), 'annulation impossible après confirmation');

  // ---- Annulation par l'acheteur ----
  await c.post('/panier.php', { action: 'ajouter', annonce: '3' }, '/annonce.php?id=3');
  r = await c.post('/commande.php', { telephone: '77 111 22 33', adresse: 'Point E, Dakar', mode_paiement: 'livraison' });
  r = await c.suivre(r);
  const idDeux = (r.texte.match(/name="commande" value="(\d+)"/) || [])[1];
  verifier(await statutAnnonce(3) === 'reservee', 'deuxième commande : annonce réservée');
  r = await c2.post('/mes-commandes.php', { commande: idDeux });
  verifier(await statutAnnonce(3) === 'reservee', "un autre acheteur ne peut pas annuler la commande");
  r = await c.post('/mes-commandes.php', { commande: idDeux });
  verifier(await statutAnnonce(3) === 'disponible', 'annulation : annonce remise en vente');

  // ---- Administration ----
  const ad = new Client();
  r = await ad.post('/admin/connexion.php', { identifiant: 'admin', mot_de_passe: 'mauvais-mot-de-passe' });
  verifier(r.status === 200 && r.texte.includes('incorrect'), 'admin : mauvais mot de passe refusé');
  r = await ad.post('/admin/connexion.php', { identifiant: 'admin', mot_de_passe: MDP_ADMIN });
  verifier(r.status === 302 && r.loc.includes('index.php'), 'admin : connexion');
  r = await ad.req('/admin/index.php?vue=utilisateurs');
  verifier(r.status === 200 && r.texte.includes('Marquer vérifié'), 'admin : liste des utilisateurs');
  r = await ad.req('/admin/index.php');
  verifier(r.status === 200 && r.texte.includes('Annonces en vente par espèce'), 'admin : statistiques');
  r = await c.req('/admin/index.php');
  verifier(r.status === 302, "un client connecté n'entre pas dans l'administration");

  // ---- Mot de passe oublié (mode démo) ----
  const o = new Client();
  r = await o.post('/mot-de-passe-oublie.php', { email: 'client2@demo.example' });
  const lienReinit = (r.texte.match(/href="(reinitialiser\.php\?jeton=[a-f0-9]{64})"/) || [])[1];
  verifier(!!lienReinit, 'lien de réinitialisation affiché en mode démo');
  r = await o.post('/' + lienReinit, { mot_de_passe: 'nouveau-mdp-2026', confirmation: 'nouveau-mdp-2026', jeton: lienReinit.split('=')[1] }, '/' + lienReinit);
  verifier(r.status === 302, 'nouveau mot de passe enregistré');
  r = await o.req('/' + lienReinit);
  verifier(r.texte.includes('plus valable'), 'lien de réinitialisation à usage unique');
  r = await new Client().connexion('client2@demo.example', 'nouveau-mdp-2026');
  verifier(r.status === 302, 'connexion avec le nouveau mot de passe');

  console.log(`\n${ok} réussis, ${ko} échoués`);
  process.exit(ko ? 1 : 0);
})();

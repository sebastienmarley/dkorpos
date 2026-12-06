# Plan de test manuel — DKOR

Ce plan vérifie, écran par écran, que chaque geste d'un usager produit **tout** ce qu'il doit produire : le
document lui-même, l'inventaire, la commande fournisseur, le grand livre, les avis et les autres écrans touchés.
Il suit les règles des ADR (`docs/adr`) et le code au 29 novembre 2026.

## Comment l'utiliser

- Chaque test se lit : **geste** → résultat attendu, puis ses **ramifications** à vérifier ailleurs.
- Cochez `[x]` ce qui passe. Ce qui échoue : notez le numéro du test, ce que vous avez vu, et ouvrez une Issue.
- Les sections 2 et 3 sont les **scénarios de bout en bout** : faites-les en premier, ils traversent l'application.
  Les sections suivantes vérifient chaque module en détail, avec ses cas limites.
- Les montants supposent un magasin au **Québec** (TPS 5 %, TVQ 9,975 %) et le dépôt par défaut de **30 %**
  (`config/sales.php`) ; un article sur mesure demande le dépôt du magasin (50 % par défaut).

### Où regarder les ramifications

| Quoi | Où |
|---|---|
| Inventaire par magasin | Fiche produit › onglet **Inventaire** |
| Chaque mouvement d'inventaire | **Journal d'inventaire** (filtre produit, magasin, état, type) |
| Écritures d'un document | Encadré **Écritures au grand livre** de la commande client, de la réception ou de la facture |
| Soldes des comptes | Comptabilité › **États comptables** (balance de vérification, grand livre d'un compte, taxes) |
| Avis | La **cloche** de l'usager visé (vendeur, livreur, commis d'entrepôt, directeur) |
| Cohérence globale | `php artisan ledger:check` : doit réussir après chaque section |

### Préparation

- [ ] Base fraîche : `php artisan migrate:fresh --seed`, puis `php artisan db:seed --class=DemoDataSeeder`.
- [ ] `php artisan ledger:check` réussit sur la base fraîche.
- [ ] Un compte par rôle est prêt (comptes du `DemoDataSeeder`) : administrateur, directeur, vendeur, livreur,
      commis d'entrepôt, comptable. Utilisez une fenêtre privée par usager pour changer de rôle sans vous
      déconnecter.
- [ ] Notez trois magasins : **Rimouski** (magasin et entrepôt), **Mont-Joli** (servi par l'entrepôt de Rimouski)
      et **Rivière-du-Loup** (son propre stock).

---

## 1. Contrôles à refaire après chaque section

- [ ] **1.1** `php artisan ledger:check` réussit (invariants I11 à I16 de l'ADR 0016).
- [ ] **1.2** Balance de vérification : total des débits = total des crédits, pour l'ensemble et pour chaque
      magasin.
- [ ] **1.3** Compte **Stock** (balance) = valeur de l'inventaire valorisé (I11).
- [ ] **1.4** Compte **Achats non facturés** = réceptions pas encore facturées (I12).
- [ ] **1.5** **Dépôts de clients − Comptes clients** = payé − ventes comptabilisées, sur toutes les commandes (I13).
- [ ] **1.6** **Crédits de clients** = somme des crédits au compte des clients (I16).
- [ ] **1.7** Aucune erreur dans `storage/logs/laravel.log`, ni dans la console du navigateur.

---

## 2. Scénario bout en bout : vente d'un produit en partie en stock

Préparez un produit à **500 $ de coût**, d'un fournisseur en CAD au multiplicateur 2 (prix de vente **1 000 $**),
avec **1 article en stock** à Rimouski et aucun brouillon de commande chez ce fournisseur pour Rimouski.

### 2.1 Création de la commande et réservation

- [ ] **2.1.1** Vendeur de Rimouski : nouvelle commande client, choisir un client existant.
      → La commande est créée **dans le magasin du vendeur**, statut Nouvelle, le vendeur y est ajouté.
- [ ] **2.1.2** Ajouter le produit, **quantité 2**.
      → Une ligne de 2 : **1 réservé** (« En stock ») et **1 en commande** (« En commande »). Sous-total 2 000 $,
      TPS 100 $, TVQ 199,50 $, total **2 299,50 $**.
      *Ramifications :*
  - [ ] Inventaire Rimouski : En stock 1 → 0, Réservé client 0 → 1. Journal : mouvement « Réservation client »
        qui référence la commande.
  - [ ] Commandes fournisseurs : un **brouillon** est créé pour ce fournisseur, destiné à **Rimouski**, avec une
        ligne de 1 au coût de 500 $, liée à la commande client.
  - [ ] Grand livre : **aucune écriture** (une réservation ne passe rien).

### 2.2 Un deuxième client s'ajoute au même brouillon

- [ ] **2.2.1** Autre commande client à Rimouski : même produit, quantité 1.
      → Ligne « En commande », car il n'y a plus de stock.
      *Ramifications :*
  - [ ] Le **même brouillon** reçoit une deuxième ligne (pas de nouveau brouillon).
- [ ] **2.2.2** Même chose depuis **Rivière-du-Loup**.
      → Un **brouillon distinct**, destiné à Rivière-du-Loup (un brouillon par fournisseur **et par magasin**).
- [ ] **2.2.3** Même chose depuis **Mont-Joli**.
      → La réservation et la commande se font sur le stock et le brouillon de **Rimouski**, son entrepôt.
- [ ] **2.2.4** Mettre le brouillon de Rimouski **en attente**, puis ajouter le produit à une troisième commande
      client.
      → Un **nouveau brouillon** est créé ; la commande en attente ne change pas.

### 2.3 Modifier avant l'envoi au fournisseur

- [ ] **2.3.1** Sur la première commande, passer la quantité de 2 à 3.
      → 1 réservé, 2 en commande. La ligne du brouillon passe à 2.
- [ ] **2.3.2** Revenir à 2.
      → La ligne du brouillon revient à 1. La réservation ne bouge pas.
- [ ] **2.3.3** Retirer puis remettre la ligne.
      → La ligne fournisseur est supprimée, puis recréée ; l'article réservé revient en stock, puis est réservé
      de nouveau (deux mouvements au journal).

### 2.4 Paiement du dépôt

- [ ] **2.4.1** Encaisser le dépôt de 30 % (≈ 689,85 $) par carte de débit.
      → Payé 689,85 $, solde 1 609,65 $.
      *Ramifications :* écriture **Compte du mode de paiement (débit) / Dépôts de clients (crédit)** de 689,85 $,
      à la date du paiement, au magasin de la commande.
- [ ] **2.4.2** Payer **comptant** un montant qui n'est pas un multiple de 0,05 $.
      → Le montant est arrondi au 0,05 $ ; l'écart va au compte **Arrondis au comptant**, et la monnaie à rendre
      s'affiche.

### 2.5 Envoi de la commande fournisseur

- [ ] **2.5.1** Directeur : ouvrir le brouillon de Rimouski et choisir le transport (prépayé si le minimum du
      fournisseur est atteint ; sinon, collect avec un fournisseur d'expédition).
- [ ] **2.5.2** Envoyer la commande.
      → Statut Envoyée, numéro attribué, courriel au fournisseur (ou message d'erreur s'il n'a pas de courriel).
      *Ramifications :*
  - [ ] Inventaire : « En commande » + quantité de la commande (mouvement « Commande passée »).
  - [ ] Lignes clients liées : « En commande » → **« Commandé »**.
  - [ ] Sur la commande client, la quantité commandée **ne se modifie plus** : le message renvoie à la commande
        fournisseur déjà envoyée.

### 2.6 Réception

- [ ] **2.6.1** Commis d'entrepôt de Rimouski : nouvelle réception, cocher la ligne, recevoir la quantité (ou
      scanner l'UPC), terminer.
      *Ramifications :*
  - [ ] Inventaire : En commande −1 ; la marchandise d'un client entre **directement en Réservé client**.
  - [ ] Ligne client : « Commandé » → **« Reçu »**, prête à ramasser.
  - [ ] Avis aux vendeurs de la commande (et aux livreurs si une livraison est déjà planifiée).
  - [ ] Grand livre : **Stock (débit) / Achats non facturés (crédit)** au coût de la commande, en CAD.
  - [ ] Commande fournisseur : Reçue (ou Partiellement reçue).

### 2.7 Ramassage complet

- [ ] **2.7.1** Vendeur : Ramasser les 2 articles.
      → Montant exigé = 100 % des articles remis − déjà payé (1 609,65 $).
- [ ] **2.7.2** Essayer de confirmer en payant moins.
      → Refusé tant que le montant exigé n'est pas couvert.
- [ ] **2.7.3** Payer le solde et confirmer.
      → Lignes « Ramassé », commande « Ramassée », solde 0 $.
      *Ramifications :*
  - [ ] Inventaire : Réservé client −2 ; les unités sortent en **FIFO** (mouvement « Remise au client »).
  - [ ] Grand livre (vente) : **Dépôts de clients (débit) 2 299,50 $ / Ventes de marchandises 2 000 $, TPS à payer
        100 $, TVQ à payer 199,50 $ (crédit)**.
  - [ ] Grand livre (coût) : **Coût des marchandises vendues (débit) / Stock (crédit)**, à la valeur FIFO des
        unités sorties.
  - [ ] Statistiques de l'accueil : « Mes ventes » et « Ventes du magasin » augmentent de 2 000 $.
  - [ ] Commissions : la vente est partagée entre les vendeurs de la commande selon leurs parts.

### 2.8 Ramassage partiel

- [ ] **2.8.1** Refaire le scénario, mais ramasser seulement l'article en stock **avant** la réception.
      → Montant exigé = 100 % de l'article remis + 30 % du reste − payé.
      *Ramifications :* la vente ne porte que sur l'article remis ; la ligne est séparée en une partie
      « Ramassé » et une partie restante.

### 2.9 Facture du fournisseur et paiement

- [ ] **2.9.1** Comptable : facturer la réception avec le **même coût**.
      → **Achats non facturés (débit) / Comptes fournisseurs (crédit)**, plus une taxe à recevoir par taxe.
- [ ] **2.9.2** Facturer une autre réception à un coût **plus élevé de 10 $**, avec 25 $ de transport.
      → L'écart et le transport vont au **Stock** pour les unités encore en main, et au **Coût des marchandises
      vendues** pour celles déjà vendues. Le coût de la ligne de commande ne change pas.
- [ ] **2.9.3** Payer la facture (Comptes à payer).
      → **Comptes fournisseurs (débit) / Encaisse (crédit)**. La facture est payée et la commande fournisseur
      passe « Facturée ».
- [ ] **2.9.4** Contrôles de la section 1.

---

## 3. Autres scénarios de bout en bout

### 3.1 Livraison par nos camions

- [ ] **3.1.1** Commande avec un article reçu et un article encore commandé. Planifier une livraison des deux.
      → Étapes : adresse vérifiée (copiée du client), articles, solde exigé, puis demi-journée (AM ou PM).
      → Le paiement exigé est celui du ramassage pour les articles livrés. Sans paiement, seul un directeur
      (`customer_orders.deliver_unpaid`) peut choisir « paiement à la livraison ».
      *Ramifications :* aucune ligne ne change de statut ; les livreurs du magasin reçoivent un avis ; la grille
      Livraisons montre la place prise.
- [ ] **3.1.2** Corriger l'adresse du client après la planification.
      → La livraison garde l'adresse vérifiée.
- [ ] **3.1.3** Réduire la quantité d'une ligne prévue, puis annuler une autre ligne.
      → La livraison est réduite (« Livraison modifiée ») ; sans articles, elle est annulée et sa place se libère.
- [ ] **3.1.4** Reporter la livraison.
      → L'ancienne livraison est annulée et une nouvelle est créée (avec le lien de report), en gardant l'adresse
      et le paiement à la livraison.
- [ ] **3.1.5** Livreur, **Mes livraisons** : changer l'ordre de la route, charger.
      → L'article encore en commande est marqué « En attente d'articles » et ne se charge pas. Les lignes
      chargées passent « En livraison », et la livraison part « En route ».
- [ ] **3.1.6** Au client : paiement à la livraison (s'il y a lieu), le client coche les articles acceptés, en
      refuse un avec une raison, signe, « Terminé ».
      *Ramifications :*
  - [ ] Accepté : « Livré », sortie FIFO, écritures de vente et de coût (comme 2.7.3).
  - [ ] Refusé : revient en stock client avec son statut d'avant ; les vendeurs sont avisés.
  - [ ] La signature, le nom et les articles acceptés et refusés s'affichent sur la commande client.
- [ ] **3.1.7** « Terminé » sans signature, ou sans aucun article accepté.
      → Refusé.
- [ ] **3.1.8** Livraison **non livrée** (client absent).
      → Tout revient en stock client, la raison est notée et les vendeurs sont avisés.
- [ ] **3.1.9** Capacité : planifier plus de livraisons qu'il n'y a de camions **et** de livreurs avec un quart
      publié dans la demi-journée.
      → La demi-journée est pleine. Retirer le quart du livreur dans l'horaire réduit la capacité.

### 3.2 Expédition

- [ ] **3.2.1** Demander l'expédition d'un article payé en partie.
      → L'article expédié et les **frais d'expédition** doivent être payés à **100 %** ; aucun paiement à la
      livraison n'est offert.
- [ ] **3.2.2** Article plus grand ou plus lourd que la limite du magasin (onglet Expédition), ou sans dimensions.
      → Un avertissement s'affiche, sans bloquer la demande.
- [ ] **3.2.3** Article encore commandé : à la réception, la ligne fournisseur indique qu'elle est attendue pour
      une expédition. Au dernier article reçu, un seul avis « Nouvelle expédition à faire » va aux commis et aux
      directeurs.
- [ ] **3.2.4** Page Expéditions : choisir le transporteur et le coût de sa soumission, puis expédier avec un
      numéro de suivi.
      → Lignes « Expédié », sortie FIFO, écritures de vente ; la commande passe « Livrée » si tout est remis.
- [ ] **3.2.5** Envoi partiel : le reste devient une nouvelle expédition à faire, **sans nouveaux frais**.
- [ ] **3.2.6** Facture du transporteur : cocher les envois. Le montant reprend la somme des coûts soumis, et
      l'écart s'affiche. Un envoi ne se facture qu'une fois.
      *Ramifications :* **Frais d'expédition et transport + taxes à recevoir (débit) / Comptes fournisseurs
      (crédit)**.

### 3.3 Commande d'un magasin servi par un entrepôt (Mont-Joli)

- [ ] **3.3.1** Employé de **Mont-Joli** : créer la commande, payer, planifier une livraison.
      → Permis. Le ramassage n'offre **aucun article** (le stock est à Rimouski).
- [ ] **3.3.2** Employé de **Rimouski** : trouver et ouvrir la commande de Mont-Joli.
      → Visible, avec un badge « Mont-Joli ». Le ramassage est permis à Rimouski.
- [ ] **3.3.3** Employé de Mont-Joli : chercher une commande de Rimouski.
      → Introuvable (l'inverse n'est pas vrai).

### 3.4 Transfert entre magasins pour un client

- [ ] **3.4.1** Rivière-du-Loup demande un article en stock à Rimouski pour une ligne client.
      → La quantité est séparée en une ligne « Transfert de Rimouski » qui ne se modifie plus.
- [ ] **3.4.2** Rimouski accepte, expédie ; Rivière-du-Loup reçoit.
      → Client en transfert → Client en transit → Réservé client à Rivière-du-Loup. La ligne passe « Transfert
      reçu » et se ramasse comme « Reçu ». Les unités FIFO changent de magasin à leur coût.
- [ ] **3.4.3** Refuser (ou annuler) un autre transfert pour un client.
      → La ligne est commandée au fournisseur et les vendeurs sont avisés du délai.
- [ ] **3.4.4** Transférer une ligne dont la commande fournisseur est déjà envoyée.
      → Refusé.
- [ ] **3.4.5** Transfert de stock (sans client) : En stock → En transfert → En transit → En stock chez celui qui
      reçoit. Le demandeur peut annuler tant que ce n'est pas en transit.

---

## 4. Accès et sécurité

### 4.1 Connexion, 2FA et NIP

- [ ] **4.1.1** Connexion avec un mauvais mot de passe.
      → Refusée, sans dire lequel des deux champs est faux.
- [ ] **4.1.2** Première connexion d'un usager sans 2FA.
      → La 2FA obligatoire est activée d'abord (code QR), puis la création du **NIP** est exigée.
- [ ] **4.1.3** Changer son NIP dans Paramètres › NIP.
      → Le mot de passe actuel est exigé ; 5 essais par minute au plus.

### 4.2 Verrouillage de session

- [ ] **4.2.1** Rester inactif 5 minutes.
      → L'écran de verrouillage apparaît, par-dessus les modals ouverts.
- [ ] **4.2.2** Déverrouiller avec le bon NIP.
      → Retour à la page demandée.
- [ ] **4.2.3** Travailler dans un onglet pendant que l'autre est ouvert.
      → L'autre onglet ne se verrouille pas. Verrouiller (menu de l'usager) un onglet verrouille les autres, et
      déverrouiller en déverrouille les autres.
- [ ] **4.2.4** Une page avec rafraîchissement automatique (`wire:poll`) laissée ouverte.
      → Elle ne garde pas la session ouverte : elle se verrouille quand même.
- [ ] **4.2.5** Revenir avec le bouton Précédent (Safari et Chrome) après un verrouillage.
      → L'écran de verrouillage s'affiche, sans boucle de rechargement.
- [ ] **4.2.6** Cinq NIP erronés, même espacés dans le temps.
      → Déconnexion ; il faut le mot de passe et la 2FA.
- [ ] **4.2.7** « Changer d'utilisateur ».
      → Déconnexion et page de connexion.

### 4.3 Permissions et portée par magasin

- [ ] **4.3.1** Usager sans permission : ouvrir chaque page par son URL.
      → 403. Le menu ne montre que les pages permises.
- [ ] **4.3.2** Vendeur (sans « Tous les magasins ») : listes des commandes clients, fournisseurs, réceptions,
      mouvements, livraisons et usagers.
      → Seul son magasin, sans sélecteur de magasin.
- [ ] **4.3.3** Vendeur : modifier l'identifiant d'une commande d'un autre magasin dans l'URL.
      → 403 ou retour à son magasin ; jamais les données de l'autre magasin.
- [ ] **4.3.4** Directeur avec « Tous les magasins » : chaque page a un sélecteur ou un filtre de magasin, et son
      magasin est choisi par défaut.
- [ ] **4.3.5** Nouvelle commande client avec « Tous les magasins ».
      → Le bureau chef (magasin virtuel sans entrepôt) n'est pas offert.

### 4.4 Usagers, rôles et permissions

- [ ] **4.4.1** Créer un usager sans magasin.
      → Refusé : le magasin d'appartenance est obligatoire.
- [ ] **4.4.2** Directeur sans « Tous les magasins » : embaucher dans un autre magasin, ou changer le magasin d'un
      employé.
      → Impossible.
- [ ] **4.4.3** Changer le rôle d'un usager.
      → Ses permissions suivent le rôle ; une permission ajoutée à la main reste visible.
- [ ] **4.4.4** Réinitialiser le mot de passe, puis la 2FA, d'un usager.
      → À sa prochaine connexion, la 2FA est demandée de nouveau.
- [ ] **4.4.5** Désactiver un usager.
      → Il ne peut plus se connecter et n'est plus offert dans les horaires ni les rendez-vous.
- [ ] **4.4.6** Rôles et permissions (Admin) : une permission retirée d'un rôle s'applique aux usagers de ce rôle.

---

## 5. Commandes clients : cas particuliers

### 5.1 Lignes

- [ ] **5.1.1** Produit **non commandable**, ou fournisseur inactif, sans stock.
      → Refusé : « il faut le prendre en stock ».
- [ ] **5.1.2** Produit en stock seulement dans un **autre magasin**.
      → Il est commandé au fournisseur ; le stock de l'autre magasin n'est pas utilisé (proposer un transfert).
- [ ] **5.1.3** Produit **sur mesure**.
      → Une ligne distincte, commandée avec ses spécifications. Le dépôt exigé est celui du magasin (50 %).
- [ ] **5.1.4** **Pièce**.
      → Ajoutée au brouillon de **produits** de son fournisseur, avec la pièce et le numéro du client dans la
      description.
- [ ] **5.1.5** **Service externe**.
      → Ajouté au brouillon de **services** du fournisseur choisi, à son coût. « Compléter » le service le
      comptabilise en Ventes de services.
- [ ] **5.1.6** Ligne **sans frais**.
      → Total nul ; seule la sortie des unités passe au grand livre à la remise.
- [ ] **5.1.7** Ajouter depuis une **liste de prix**.
      → Le produit est créé à partir de l'article de la liste, puis ajouté.
- [ ] **5.1.8** Scanner un UPC inconnu.
      → On peut le lier au produit choisi.
- [ ] **5.1.9** Changer le prix d'une ligne à la main.
      → La ligne quitte une promotion, mais reste un démonstrateur ou une liquidation.

### 5.2 Promotions (au ramassage)

- [ ] **5.2.1** Promotion en pourcentage en vigueur sur la catégorie du produit.
      → Le bouton « Promotion » est actif au paiement du ramassage ; le prix est réduit et le montant à encaisser
      est recalculé.
- [ ] **5.2.2** Une deuxième promotion sur la même commande.
      → Impossible : une seule promotion par commande.
- [ ] **5.2.3** Ligne déjà sous le prix de vente (baisse manuelle).
      → Exclue de la promotion.
- [ ] **5.2.4** Montant fixe avec quantité minimale.
      → Offert seulement si le minimum est atteint ; le rabais ne dépasse jamais le total des lignes.
- [ ] **5.2.5** « Nous payons les taxes » sur 114,98 $.
      → Le prix devient 86,97 $ (total taxes incluses : 100 $). Les taxes perçues restent exactes.
- [ ] **5.2.6** Retirer la promotion après avoir remis un article escompté.
      → Refusé.
- [ ] **5.2.7** Promotion à venir, terminée ou désactivée.
      → Non offerte.

### 5.3 Démonstrateurs et liquidations (ADR 0018)

- [ ] **5.3.1** Fiche produit › Inventaire : « Créer un démonstrateur » (quantité 1).
      → En stock −1, En démo +1. Le tableau de stock se met à jour.
      *Ramifications :* journal (transfert manuel) ; une demande d'étiquette « Nouveau démonstrateur » s'ajoute
      à la file.
- [ ] **5.3.2** Créer plus de démonstrateurs qu'il n'y a de stock, ou pendant une prise d'inventaire gelée.
      → Refusé.
- [ ] **5.3.3** « Créer une vente démonstrateur » (prix, note, tel quel). Essayer d'en créer plus que d'articles en
      démo.
      → Refusé au-delà.
- [ ] **5.3.4** Ajouter le démonstrateur à une commande.
      → Ligne d'un article au prix de la fiche, avec badge « Démonstrateur » et prix régulier barré. En démo →
      Réservé client. Aucune ligne fournisseur. La quantité ne se modifie pas.
- [ ] **5.3.5** Retirer cette ligne.
      → L'article revient **en démo** (pas en stock), et la fiche redevient libre.
- [ ] **5.3.6** Retirer une fiche vendue ou réservée.
      → Refusé.
- [ ] **5.3.7** Retourner un démonstrateur « tel quel ».
      → Retour refusé ; le dossier défectueux reste permis.
- [ ] **5.3.8** Mettre un produit en **liquidation** à Rimouski (stock 2), puis en ajouter 3 à une commande.
      → 2 sur une ligne de liquidation au prix de liquidation, 1 sur une ligne ordinaire au prix de vente,
      commandée au fournisseur.
- [ ] **5.3.9** La même commande créée à Rivière-du-Loup.
      → Prix de vente : la liquidation est propre au magasin.
- [ ] **5.3.10** Aucune promotion ne s'applique à une ligne de démonstrateur ou de liquidation.
- [ ] **5.3.11** Imprimer l'étiquette de liquidation.
      → Elle porte « Liquidation » et le prix de liquidation.

### 5.4 Annulations, retours et remboursements

- [ ] **5.4.1** Annuler une ligne commandée avec frais (% du magasin).
      → Frais = quantité × prix × % ; la ligne passe « Annulé ».
      *Ramifications :* **Dépôts de clients (ou Comptes clients) / Frais d'annulation + taxes** ; la livraison
      prévue est réduite.
- [ ] **5.4.2** Annuler une ligne déjà commandée au fournisseur.
      → Une **demande d'annulation** part au fournisseur. Sa confirmation annule la ligne ; son refus remet la
      ligne comme avant.
- [ ] **5.4.3** Retourner un article ramassé.
      → Il revient en stock ; les unités FIFO **de cette commande** sont rouvertes à leur coût.
      *Ramifications :* les écritures de vente et de coût sont inversées pour la quantité retournée.
- [ ] **5.4.4** Rembourser sur un mode qui n'a pas payé la commande, ou plus que ce que ce mode a payé.
      → Refusé. Le menu n'offre que les modes avec un montant remboursable, chacun avec son maximum.
- [ ] **5.4.5** Rembourser au **crédit au compte du client**.
      → Le crédit du client augmente. **Dépôts de clients / Crédits de clients**.
- [ ] **5.4.6** Utiliser ce crédit au ramassage d'une autre commande.
      → **Crédits de clients / Dépôts de clients** ; le crédit du client diminue.
- [ ] **5.4.7** Mode de paiement désactivé après le paiement.
      → Il sert encore à rembourser, mais n'est plus offert pour un nouveau paiement.
- [ ] **5.4.8** Article **défectueux** retourné.
      → Il entre en « Défectueux (stock) », avec remplacement, remboursement ou crédit selon le choix. Un
      remplacement est ajouté à prix imposé sur une ligne distincte.

### 5.5 Documents

- [ ] **5.5.1** Imprimer la commande et l'envoyer par courriel.
      → Démonstrateur, note, « Vendu tel quel — non retournable », liquidation et prix régulier apparaissent.
- [ ] **5.5.2** Client sans courriel.
      → Message clair, sans erreur.

---

## 6. Commandes fournisseurs

- [ ] **6.1** Créer une commande à la main, pour un fournisseur qui a déjà un brouillon dans ce magasin.
      → Refusé : un brouillon par fournisseur et par magasin.
- [ ] **6.2** Ajouter, modifier et retirer une ligne dans un brouillon. Supprimer une commande vide.
      → Permis. Une commande avec des lignes ne se supprime pas.
- [ ] **6.3** Montant sous le minimum prépayé du fournisseur.
      → Le manque s'affiche. Une commande collect exige un fournisseur d'expédition actif. Un fournisseur
      « collect » impose le collect.
- [ ] **6.4** Livraison directe chez le client (drop ship).
      → L'adresse s'imprime sur le bon de commande.
- [ ] **6.5** Envoyer une commande sans ligne.
      → Refusé.
- [ ] **6.6** **Substituer** un produit sur une ligne envoyée.
      → La ligne client suit le nouveau produit et sort de la livraison prévue (à replanifier).
- [ ] **6.7** Annuler une commande envoyée.
      → L'inventaire « En commande » est retiré, et les lignes clients liées sont traitées (avis au vendeur).
- [ ] **6.8** Bon de commande : imprimer et renvoyer le courriel.
- [ ] **6.9** Fournisseur en **USD** : le coût est en USD sur la commande ; la réception est convertie au taux du
      jour.

---

## 7. Réceptions

- [ ] **7.1** Recevoir moins que commandé.
      → Ligne courte : un avis d'écart est envoyé et le reste reste en commande.
- [ ] **7.2** Recevoir **endommagé**.
      → Unités en « Défectueux (stock) » ; l'article d'un client est **recommandé** sur une nouvelle ligne, et la
      quantité prévue en livraison y est reportée.
- [ ] **7.3** Recevoir **en trop** (article ajouté hors commande).
      → Une ligne de surplus est ajoutée à la commande.
- [ ] **7.4** Scanner un UPC à la réception.
      → La bonne ligne est trouvée.
- [ ] **7.5** Abandonner une réception en cours.
      → Rien n'est passé (inventaire, grand livre).
- [ ] **7.6** Employé sans « Tous les magasins ».
      → Seules les commandes destinées à son magasin sont offertes. Avec « Tous les magasins », recevoir une
      commande d'un autre magasin demande une confirmation.
- [ ] **7.7** **Renverser** une réception non facturée.
      → Stock → En commande ; **Achats non facturés / Stock**.
- [ ] **7.8** Renverser une réception déjà facturée.
      → Refusé.
- [ ] **7.9** Recevoir l'article d'une livraison prévue avant sa date.
      → Les livreurs du magasin sont avisés.

---

## 8. Comptabilité

### 8.1 Factures fournisseurs

- [ ] **8.1.1** Facture de réception avec un crédit demandé.
      → **Crédits à recevoir des fournisseurs** au débit ; la note de crédit reçue le solde.
- [ ] **8.1.2** Facture d'une commande de **services**.
      → **Coût des services vendus + taxes / Comptes fournisseurs**.
- [ ] **8.1.3** Facture **sans réception**.
      → Le compte de charge choisi + les taxes à recevoir / Comptes fournisseurs.
- [ ] **8.1.4** Facture en USD.
      → Le taux est figé sur la facture ; changer le taux de la devise ensuite ne la change pas.

### 8.2 Paiements aux fournisseurs

- [ ] **8.2.1** Paiement avec escompte avant l'échéance.
      → L'escompte va à **Escomptes sur achats**.
- [ ] **8.2.2** Facture en USD payée par chèque USD à un autre taux.
      → L'écart va à **Gain/perte de change**. Le mode proposé par défaut est un mode de l'encaisse USD.
- [ ] **8.2.3** Annuler un paiement.
      → Écriture inverse ; la facture redevient à payer.
- [ ] **8.2.4** Mode de paiement désactivé.
      → N'est plus offert, mais ses paiements s'affichent et s'annulent.

### 8.3 Journal général, clôture et états

- [ ] **8.3.1** Écriture manuelle déséquilibrée.
      → Refusée.
- [ ] **8.3.2** Écriture équilibrée, puis la renverser.
      → Le renversement est permis **une seule fois**.
- [ ] **8.3.3** Clôturer un mois, puis passer un document daté dans ce mois.
      → L'écriture est reportée au premier jour de la période ouverte ; sa description garde la date du document.
- [ ] **8.3.4** Rouvrir la période.
      → La clôture recule à la veille de la date rouverte.
- [ ] **8.3.5** États comptables, Comptes clients, Encaissements et Comptes à payer : filtre par magasin, puis
      export CSV.
      → Le CSV s'ouvre dans Excel avec les accents, le point-virgule et la virgule décimale, avec les filtres
      appliqués.
- [ ] **8.3.6** Encaissements d'une journée.
      → Le net par mode, arrondi au comptant compris, égale le mouvement du compte du mode.
- [ ] **8.3.7** Comptes clients.
      → Les totaux égalent le solde de chaque compte (Comptes clients, Dépôts, Crédits).

---

## 9. Inventaire

- [ ] **9.1** Mouvement manuel entre deux états physiques (en stock, en démo, défectueux, perdu).
      → Permis, sans écriture au grand livre. Vers « Réservé client » ou « En commande » : non offert.
- [ ] **9.2** Déplacer plus que la quantité disponible.
      → « Quantité insuffisante ».
- [ ] **9.3** **Ajustement** de sortie (note obligatoire).
      → Unités fermées en FIFO ; écriture de la valeur sortie.
- [ ] **9.4** Ajustement d'entrée.
      → Unités créées au coût du produit.
- [ ] **9.5** **Prise d'inventaire** : démarrer et geler.
      → Les mouvements du magasin compté sont bloqués ; les autres magasins ne le sont pas.
- [ ] **9.6** Démarrer une deuxième prise dans le même magasin.
      → Refusé.
- [ ] **9.7** Prise d'inventaire : zones, feuilles de compte, attribution, saisie (Mes comptes), recompte,
      réconciliation, finalisation.
      → Les écarts deviennent des ajustements du magasin, à la date du comptage.
- [ ] **9.8** Page des prises.
      → Un magasin sans prise finalisée cette année fiscale (1er février au 31 janvier) est signalé.
- [ ] **9.9** Journal d'inventaire : archives de plus de 90 jours.
      → Un critère précis est exigé.

### 9.10 Étiquettes de prix

- [ ] **9.10.1** Changer le coût d'un produit qui a un démonstrateur.
      → Une demande « Changement de prix » est ajoutée à la file.
- [ ] **9.10.2** Revenir au prix affiché.
      → La demande automatique est retirée.
- [ ] **9.10.3** Changer le multiplicateur du fournisseur, ou le taux de sa devise.
      → Ses produits en démo sont détectés.
- [ ] **9.10.4** Imprimer, puis répondre « non » à « Tout s'est bien imprimé ? ».
      → La file reste intacte. « Oui » vide la file et retient le prix imprimé.
- [ ] **9.10.5** La cloche rappelle les étiquettes en attente aux usagers qui les impriment.

---

## 10. Catalogue

- [ ] **10.1** Créer un produit avec un modèle qui existe déjà chez ce fournisseur (même avec des espaces ou des
      tirets différents).
      → Refusé.
- [ ] **10.2** Prix de vente.
      → Coût × multiplicateur du fournisseur (qui inclut le taux de sa devise).
- [ ] **10.3** Importer une liste de prix CSV (dossier `database/seeders/price-lists`).
      → Les articles sont lus, et ceux déjà au catalogue sont reconnus.
- [ ] **10.4** Appliquer une liste de prix.
      → Les coûts des produits changent, et des étiquettes sont demandées pour ceux en démo.
- [ ] **10.5** Le modèle fournisseur d'un produit d'une liste de prix est verrouillé.
- [ ] **10.6** Classification (départements, catégories, couleurs, styles) : créer, renommer, désactiver ; le
      filtre de la liste des produits suit.
- [ ] **10.7** Services : le service système « Frais d'expédition » ne passe pas externe et ne s'archive pas ; son
      prix se change.
- [ ] **10.8** Pièces : créer, commander pour un client, recevoir.

---

## 11. Horaires et rendez-vous

### 11.1 Gabarits et gestion des horaires

- [ ] **11.1.1** Créer des gabarits de quart et un gabarit de semaine.
- [ ] **11.1.2** Gestion des horaires : remplir une cellule avec un gabarit, copier la semaine précédente,
      appliquer un gabarit de semaine.
      → Les quarts sont en **brouillon**.
- [ ] **11.1.3** Un employé ouvre **Mon horaire** et l'**accueil**.
      → Les brouillons ne s'affichent pas.
- [ ] **11.1.4** **Publier** la semaine.
      → Les quarts apparaissent dans Mon horaire et dans « Mon horaire de la semaine » de l'accueil (aujourd'hui
      encadré, durée pause déduite, notes). La capacité de livraison et les rendez-vous en tiennent compte.
- [ ] **11.1.5** Dépublier.
      → Les quarts disparaissent de nouveau.
- [ ] **11.1.6** Deux directeurs modifient la même semaine en même temps.
      → Le second est averti des changements, sans écraser le travail du premier.
- [ ] **11.1.7** Réassigner un quart.
      → Les rendez-vous à couvrir sont signalés.
- [ ] **11.1.8** Absence : vacances, maladie, absent ou formation.
      → Le badge s'affiche ; une journée de vacances change le **solde de vacances** de l'employé.
- [ ] **11.1.9** Directeur sans « Tous les magasins ».
      → Seuls les employés actifs de son magasin.

### 11.2 Jours fériés

- [ ] **11.2.1** Générer les fériés du Québec pour l'année.
      → Ils s'affichent dans Mon horaire et sur l'accueil.
- [ ] **11.2.2** Un férié **fermé**.
      → Aucun livreur n'est disponible ce jour-là.

### 11.3 Rendez-vous

- [ ] **11.3.1** Créer un rendez-vous (client existant ou nouveau).
- [ ] **11.3.2** Glisser le rendez-vous pour le déplacer, puis l'allonger.
- [ ] **11.3.3** Rendez-vous un jour passé, ou un jour où l'employé ne travaille pas.
      → Bloqué.
- [ ] **11.3.4** Sélecteur d'employés.
      → Seuls les employés actifs du magasin (avec un sélecteur de magasin pour « Tous les magasins »).

### 11.4 Paie

- [ ] **11.4.1** Verrouiller une période de paie.
      → Les quarts de la période ne se modifient plus.
- [ ] **11.4.2** Déverrouiller la période, puis exporter en CSV.

---

## 12. Accueil, statistiques et avis

- [ ] **12.1** Accueil d'un vendeur.
      → « Mes ventes » (aujourd'hui, semaine du dimanche, mois), puis son horaire de la semaine.
- [ ] **12.2** Accueil d'un directeur.
      → « Ventes du magasin » ; avec « Tous les magasins », un sélecteur.
- [ ] **12.3** Accueil d'un usager sans « Mon horaire ».
      → Pas de section d'horaire.
- [ ] **12.4** Les ventes ne comptent que ce qui est **remis** (ramassé, livré, expédié, complété), avant taxes,
      moins les retours.
      → Une commande payée mais non remise ne compte pas.
- [ ] **12.5** Page Statistiques : mêmes montants que l'accueil pour la même période.
- [ ] **12.6** Cloche : chaque avis mène à la bonne page ; « tout lire » vide le compteur.

---

## 13. Interface et appareils

- [ ] **13.1** Parcourir les écrans principaux sur une tablette de 9 à 11 po (Safari, mode iPad) et sur un
      téléphone.
      → Menus utilisables, tableaux lisibles ou défilants.
- [ ] **13.2** Mode sombre : texte lisible partout, y compris dans les badges et les tuiles de l'accueil.
- [ ] **13.3** Mes livraisons sur un téléphone : l'adresse ouvre l'itinéraire, et la signature se fait au doigt.
- [ ] **13.4** Impression : bon de commande, commande client et étiquettes (marges de la feuille d'étiquettes).

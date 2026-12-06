---
title: "Itération 1 - semaine 2"
date: 2026-09-27
draft: false
description: "Retour sur la deuxième semaine de démarrage du projet, les blocages rencontrés et les constats de l'utilisation de l'IA."
categories:
  - "Projet"
tags:
  - "GitHub"
  - "Hugo"
  - "IA"
  - "Laravel"
---

## Résumé de la semaine
Deuxième semaine de travail sur le projet, déjà des modules prennent forme, je prends un peu plus confiance et je maitrise un peu mieux mes outils. Début des films via OBS Studio, j'ai inséré quelques courtes vidéos d'ailleurs dans mes résumés. Formule à peaufiner, mais j'espère pouvoir présenter des sessions de travail avec plus d'exactitude lorsque je retournerai à mon autre poste de travail. 

## Leçons de la semaine
Je dois ralentir, prendre le temps de planifier ce que je fais, cela évite des va-et-vient et c'est plus encourageant. Le backend avant le frontend, les fonctions et les variables avant les vues. Un bon Model contribue à réduire mes interactions avec l'IA. Une requête détaillée pour réaliser 1 étape ou comprendre 1 comportement, c'est 100x mieux qu'un paragraphe pour faire plein de choses. Je constate que plus je suis dans le détail, sur une partie minuscule du projet, et mieux j'arrive à suivre ce qui se passe et corriger les moments d'errance.

## Les blocages rencontrés
Les tests CI, les tests CI, les tests CI. J'ai dû réviser ceux-ci bien plus souvent que le code lui-même, mais ce qui me fait le plus peur, c'est qu'au final, ce n'est pas parce que ceux-ci sont bons que le code est bon. C'est seulement que les assertions sur le code sont exactes. Je vais devoir réviser le code cette semaine pour m'assurer que la base fonctionne bien, même si je le fais à chaque nouvelle fonction.  
Autre point d'arrêt : la conceptualisation, j'ai l'impression de concevoir trop simple et ensuite d'avoir à ajouter trop de couches de complexité, cela laisse du vieux code inutilisé et c'est plus difficile de relire le code. Je vais devoir prendre le temps de nettoyer avant d'aller trop loin.  
Ensuite, j'ai eu de la difficulté pour établir une bonne première migration de BD, on dirait qu'à chaque fois que j'ajoute et j'enlève des champs, la structure des colonnes n'est pas optimale et je dois comprendre comment et si je peux la manipuler pour mettre plus d'ordre dans mes idées.
Ai-je parlé des tests CI ? Blague à part, ils m'ont quand même fait réaliser certaines erreurs de conception et même si je sais qu'ils sont faillibles, j'apprécie leur usage.

## Les progrès concrets
- Horaire de base
- Gestion des horaires
- Gestion des clients (en partie sous forme de service)
- Gestion des rendez-vous
- Jeter les bases du "Layout", à retravailler, couleur, logo, etc.
- Gestion de produits
- Gestion de fournisseurs
- Inventaire unitaire
- BD d'interrogation de produit
- Instauration de contraintes de champs avec un modèle uniforme pour l'app. dans téléphone, adresse et coût (qui sera réutilisé ailleurs dans le module de vente)
- Modification du passwordReset pour le rendre plus sécuritaire

## La semaine à venir
- Dépôt au client de la maquette (remise jalon 1)
- Peaufinage de ce qui est en place, ajout de fonctionnalités et de concepts
- Ventes et devis ?
- Interrogation d'inventaire
- Autres tâches selon le temps disponible.

[Voir les YouTube de la semaine partie 1](https://youtu.be/0DDYDBwxzHs)

[Voir les YouTube de la semaine partie 2](https://youtu.be/ShuotaBMCm8)


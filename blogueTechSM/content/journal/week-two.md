---
title: "Réflexion semaine 2"
date: 2026-09-23
draft: false
description: "Journal de la semaine 2 : création du projet Laravel, premiers tests CI, horaires et premières vidéos de travail."
categories:
  - "Projet"
tags:
  - "journal"
  - "projet"
  - "réflexion"
---

Ce journal se veut une réflexion sur ma journée de travail, l'IA, les bons et moins bons coups.

## Jour 2

Début de ma semaine deux; aujourd'hui, c'est Kanban, cette première entrée de journal et l'élaboration de certains de mes choix techniques.
Si l'IA m'a impressionné à plusieurs égards lors de la semaine un, hier, pendant mon énième tentative d'aligner Pages et Hugo et que mon texte a été charcuté, dépersonnalisé et simplifié pour la seconde fois, j'ai vraiment réalisé l'importance de la "query", l'écriture de notre conversation avec l'IA, qui dicte la précision du résultat. Discussion avec mon collègue à nouveau, encore plein d'apprentissages sur une structure solide pour Laravel, je vais tenter de mettre en pratique ses conseils.

### Résultats du jour
- Création du projet via la fonction Laravel new. 
- Épuration de certains templates de base qui accompagne un nouveau projet Laravel.
- Création des tests CI de base et du workflow GitHub pour ceux-ci.
- Nouveau rendu d'une page d'authentification de base.
- Début de la page d'accueil une fois connecté à l'app. 
- Travail sur la sidenav et le header.

### Réflexion du jour
J'ai installé Ollama plutôt que de bruler des tokens avec mes 10 000 tests. J'ai apprécié mon expérience, beaucoup moins éparpillé, je trouve les explications plus claires et j'ai moins l'impression que l'outil fait tout pour moi partout. Soit c'est moi qui m'adapte en vitesse grand V, soit le modèle Gwen3.6 est mieux que celui proposé par VSCode de base, je ne sais pas. J'ai aussi eu droit à un beau casse-tête avec la construction du projet, mais j'espère avoir résolu mes problèmes sans me faire de conflit.

## Jour 3
Courte journée de travail, début de la construction de la structure de user dans Models/User. Entrée de journal et lecture de documentation Laravel.

## Jour 4
- Kanban, préparation pour le weekend
- Approfondissement de user 
  - ajout de la modal de création
  - modification du login
  - règle de création unicité username/email
  - index de la view/users avec une vue en table, à retravailler
- Finir de transcrire le vieux Kanban réalisé en semaine 1.

### Réflexion du jour
Beaucoup plus dans le détail aujourd'hui, j'ai réfléchi à certaines structures, influencé en partie par mes lectures du module 3. J'essaie quand même de ne pas trop tout prévoir, car je ne sais pas encore jusqu'où je développerai le projet.  
Je tente tout de même d'avoir un produit intéressant à présenter, et même si l'IA me suggère beaucoup de code, j'ai remarqué que je devais toujours peaufiner chaque petit détail. Exemple du jour, lors de la conception de l'index de user, tout était aligné à droite pour ressembler au fait que la sidenav est à droite, avec en plus une inversion des éléments, ainsi le nom de l'usager se retrouvait à droite complètement. Finalement, après un long échange avec l'IA qui m'obstinait dur comme fer que je devais seulement faire un clear de mes caches et de ma vue, j'avais raison, le vrai problème était dans le code, une fonctionnalité de Flux dir="rtl" gâchait l'ordre parce qu'elle ordonnait tout par la droite. Elle avait été activée dans le tout début lorsque j'avais demandé d'avoir ma nav à droite; c'est ce qui m'avait été suggéré.

## Jour 5
Très grosse journée, j'ai touché à de nombreux modules, mais principalement travaillé avec l'horaire, dans sa branche que j'ai fusionnée en fin de journée, mais qui m'a causé un souci : j'ai oublié de faire un pull après le merge. C'est ma leçon du jour. J'ai filmé mes premières vidéos d'interactions, j'ai apprécié mon moment et je vais en faire plus demain; aujourd'hui, j'avais une contrainte sonore. 

Accomplissement :
- Horaire des employés
- Horaire de l'employé connecté (index)
- Horaire des rendez-vous
- J'ai mis des contraintes de présence, d'existence et de temps. 
- Modal de création de client isolé pour permettre de l'utiliser dans de nombreux modules (RDV, Livraison, Commande client, Devis, etc.)  
- Tests CI reliés
- Nombreuses corrections pour les tests CI. Je dois challenger l'IA souvent là-dessus, les assertions sont souvent erronées ou incomplètes.
- Rempli certaines portions du blogue.

## Jour 6
[Tout d'abord, voici un survol de l'appli en date de ce matin](https://youtu.be/rRz5qpiWqq8).  
- J'ai travaillé sur les horaires pour régler le problème rencontré en tournant la vidéo ci-dessus.  
- J'ai modifié la présentation des tables dans chacun des modules, réduit la quantité d'infos affichées, limité les lignes affichées au render, etc.
- J'ai commencé la branche fournisseurs, table, migration, interface de base.
- [J'ai fait l'enum pour les rôles](https://youtu.be/bIzNUd7DDxM). Mais je vais surement passer en Eloquent après avoir travaillé sur d'autres tables.   
- Tentative de modification de l'interface utilisateur, en mode mobile, mais c'est un échec pour l'instant.

J'ai commencé le chantier pour les produits, j'aurais dû me faire une branche. 
Immense revamp pour les adresses, je veux faire comme pour les # de téléphone et forcer un model spécifique pour réduire les erreurs et les oublis.  
Implémenté des règles pour les coûtants et une structure pour vérifier l'unicité des modèles des fournisseurs. C'est très important, surtout lorsque j'implémenterai la mise à jour par liste de prix, un même produit ne doit pas exister deux fois.
J'ai d'autres vidéos à importer sur YouTube, mais ça ira à demain.
### Exemple d'usage
[Voici une courte vidéo où je débogue avec l'aide de l'IA](https://youtu.be/D4qVovh7RbM).  
[Exemple de ma session de travail](https://youtu.be/YJYRgHd2nkM).  

## Jour 7
Soirée de travail basée sur la refactorisation. J'ai vraiment complètement chamboulé les plans, les points faibles de la veille m'ont fait réfléchir et ce soir j'ai reconstruit. [Explications ici](https://youtu.be/FVyH_bwiHvg).  
En veille de dépôt, je peaufine ce qui a été élaboré durant les derniers jours, j'apprécie plus l'interface et les interactions possibles sur cette mouture. J'ai retravaillé certains outils d'horaires, ajouté les fériés, permis de mettre des quarts en maladie, férié, etc. La notion d'absence est introduite, en prévision de la notification des rendez-vous impossibles ou à replanifier.  
Déposé mes vidéos sur YouTube, ajouté les liens dans le blogue et complété mon journal. J'ai aussi fermé des cartes du GitHub Project. Demain, je présente cette proposition.  

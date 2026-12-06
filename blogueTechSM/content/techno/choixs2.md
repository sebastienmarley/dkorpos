---
title: "Choix et décisions semaine 2"
date: 2026-09-26
draft: false
description: "Choix et décisions techniques : base de données, interface, horaire, rôles et permissions, Laravel et Livewire, cast de l'argent et mouvements d'inventaire."
categories:
  - "techno"
tags:
  - "décision technique"
  - "projet"
  - "réflexion"
---

Certains choix et décisions pris en cours de semaine.

## BD
Peu de décisions de base de données cette semaine. Toujours en SQLite pour l'instant, je me prépare à migrer vers MySQL la semaine prochaine, ça va me permettre d'utiliser TablePlus pour consulter et/ou modifier la BD, ça va m'aider pour constater certains comportements, principalement les mouvements d'inventaire, les écritures d'inventaire unitaire et éventuellement l'aspect comptabilité qui est plus sensible si je développe ce côté.

## Interface
Comme vous avez pu le constater dans mes courtes vidéos YouTube, je m'interroge régulièrement sur le rendu, l'interface et l'expérience utilisateur à travers l'application. Pour l'instant, je suis concentré sur l'aspect "desktop", mais je vais devoir retravailler le côté mobile. Si certains menus se prêtent mal à un usage mobile, l'interrogation d'inventaire et la consultation d'horaire doivent assurément être optimisées pour celui-ci, il en ira de même avec le module de vente d'après moi. Je n'ai pas fini de travailler l'UI, mais j'ai choisi d'aligner la navigation en barre latérale à droite justement en pensant à un usage mobile. 

## Méthode horaire
J'ai longuement réfléchi à comment faire l'horaire et prendre les rendez-vous. Je ne crois pas que le modèle actuel soit satisfaisant. J'aimerais quelque chose de plus dynamique, de plus, je dois penser aux validations et aux interactions, qu'arrive-t-il si 2 personnes modifient l'horaire en même temps, si 2 personnes veulent prendre un rendez-vous en simultané et qu'au final il y a chevauchement ? 

## Sécurisation via les rôles
En faisant l'enum des rôles, je me suis demandé comment je voulais légiférer les accès. Je crois que la simplicité serait d'y aller par rôle, cependant mon expérience en entreprise m'a démontré qu'un employé a rarement un seul chapeau. Donner plusieurs rôles pourrait engendrer d'autres problèmes, comme des accès non désirés. Le concept de Gate de Laravel est intéressant, mais celui de permission me semble plus sûr, surtout plus facile à manipuler pour rendre les accès vraiment spécifiques à chaque employé. Donc, en mettant un "template" de base selon le rôle, on pourrait ensuite ajouter des permissions individuelles dans la gestion de l'usager. 

## Pourquoi Laravel et Livewire
D'abord et avant tout pour la simplicité. J'ai considéré React et Vue, mais même si je n'ai jamais vraiment écrit de code pour le web, j'ai eu à lire et travailler avec cet environnement; mon choix en est un d'accessibilité. En plus, avec Livewire, j'évite des requêtes au serveur et j'obtiens une fluidité visuelle qui m'est familière. Je vais devoir ajouter des couches de sécurité pour éviter de l'injection de code, empêcher la fabrication de données (forge data) et aligner la vue avec le serveur; je vais surement avoir des casse-têtes avec les mises à jour simultanées, mais j'ai confiance d'y arriver.  
L'autre aspect, c'est de pouvoir faire mes validations en frontend et en backend, les autorisations, etc. Je sais que je pourrais même écrire front et back dans le même fichier, mais pour éviter de me perdre je préfère séparer les deux.

## Pourquoi Laravel (suite)
Une autre raison est Laravel Cloud, qui me permettra de déployer l'application et de la faire vivre dans un environnement infonuagique vraiment performant, une mise à l'échelle de qualité et le tout pour un coût à l'usage très avantageux, combiné avec la disparition de la maintenance des serveurs, plus besoin de se soucier des migrations de version Linux, etc.; pas de temps mort, le serveur et les "workers" se réveillent au moment où l'usager en a besoin, cela allonge de quelques secondes le premier "boot" mais cela évite aussi d'avoir un serveur qui attend.  Une autre option dans le même genre est AWS, sinon dans le classique c'aurait pu être un serveur Forge.  

## Cast
date : 2026-10-11

J'ai commencé le projet un peu naïvement en mettant des float un peu partout, en arrondissant les calculs de $, et en ne me souciant pas vraiment de l'exactitude de ce qui se passait. En début de 2e itération, pendant que je construisais les ventes, je me suis rendu compte que les calculs de taxes étaient inexacts ou que les frais de dépôt débalançaient, souvent juste d'un sou. Mais je me suis dit : un sou multiplié des milliers de fois, ça donne des écarts considérables à la fin de l'année. En consultant mon collègue, il m'a parlé de Laravel CAST : révélation ! Alors j'ai lancé un gros chantier accolé à l'ADR-0008 pour expliquer la décision. Transformation complète des float en int à travers tout le code. C'est officiellement la branche qui me fait le plus peur. Mais c'était nécessaire et avoir pris le temps de réfléchir, j'aurais choisi de le faire dès le départ. C'est le genre de changement de conception qui peut vraiment faire dérailler du code qui fonctionne. Mais je me dis que le projet n'est pas rendu à la livraison, donc c'est mieux de le faire maintenant qu'une fois "live".

## Mouvement Inventaire
date : 2026-10-18

Je savais que les mouvements d'inventaire, le FIFO, les GL et l'état de la valeur de l'inventaire allaient poser un défi à un moment ou un autre. Un peu à la manière du choix pour le money cast, je devais trancher sur cette gestion. Les ADR précédents m'ont montré qu'il était préférable de commencer par établir celui-ci et ensuite travailler sur le code. En l'assemblant, l'agent IA a rapidement trouvé des trous dans le code et, avec aide, j'ai colmaté les brèches et les "loopholes". J'avais pour objectif d'avoir un système de gestion de l'inventaire aussi propre que possible, avec des états et des mouvements suivis par un journal, des unités FIFO et une valeur d'inventaire qui suit. Les décisions prises aujourd'hui vont se répercuter dans la prise d'inventaire annuelle, mais aussi dans les grands livres, donc les écritures comptables. Cette méthodologie permet aussi de conserver la valeur d'inventaire d'un item qui sort, donc si le client le rapporte, il reprend sa valeur d'inventaire d'origine et retourne dans la file FIFO. 



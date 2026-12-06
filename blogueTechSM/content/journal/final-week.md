---
title: "Réflexion semaine 11"
date: 2026-11-30
draft: false
description: "Journal de la semaine 11 : logo, refonte de la comptabilité, plan de test manuel et préparation du jalon 4."
categories:
  - "Projet"
tags:
  - "journal"
  - "projet"
  - "réflexion"
---

## Jour 5
Semaine plus intense au boulot, alors j'ai dû prendre une pause du projet pour ne pas me surmener. Ce matin, je me concentre sur mon logo, j'ai mandaté ma firme d'art préférée sur ce projet, la coloration harmonisée et les dernières retouches visuelles. En même temps, je vais faire un dernier passage de contrôle de qualité et m'assurer que toutes les fonctions font ce qu'elles doivent faire. Ensuite, je complète mon blogue de difficultés en l'enrichissant avec des infos et commentaires et je me penche sur les derniers éléments pour le jalon 4.  
### Comptabilité, cette oubliée
J'avais complètement omis la comptabilité de ma refonte visuelle des deux dernières semaines. Un bête oubli ou mon inconscient qui n'avait pas envie d'ouvrir cette boite de Pandore ? Toujours est-il que je me suis lancé, à contrecoeur, dans cette nouvelle mésaventure. Bon, au final, avec l'ADR-0016 et l'ADR-0019, la majorité des décisions avaient été prises. Il manquait du travail, c'est vrai, mais le gros a été une refonte visuelle conformément à l'Issue #154 en me basant sur les sub-Issues #161 à #165. Cela a mené à un remaniement des menus dans la nav., des ajouts, des fusions et des disparitions de pages pour faire place à une navigation beaucoup plus serrée. Adaptée en majeure partie à l'interface de taille -xs et surtout avec une optimisation des temps de chargement et de rendu. L'ajout d'un gabarit d'export CSV est un petit plus, mais le gros de cette mise à jour est l'inclusion des comptes client. La [transcription](https://gist.github.com/sebastienmarley/1c755bfba733718851c76ea275f3fd34) pour ce module. 

## Jour 6
Je n'ai pas été en mesure de consacrer mon dimanche au projet comme j'ai eu l'habitude de le faire durant la session. Cela veut dire repousser mon dépôt de jalon 4 d'un ou deux jours et mettre plus d'effort les soirs cette semaine, mais bon, j'aime mieux prendre le temps de cerner mon projet complètement, corriger ce qui m'énerve, comme j'ai fait aujourd'hui en ajoutant l'horaire directement à ma page d'accueil. Il me reste à tester en profondeur les modifications d'hier, m'assurer que les stats sont bonnes et que les GL ont du sens. Je crois que je vais me faire un plan de test avec Claude pour ne rien oublier et passer au crible mon application. Je suis quand même confiant et, effectivement, en moins de dix minutes, `docs/plan-test-de-manuel.md` était créé avec, je crois, l'ensemble de ce que je veux vérifier. 

## Jour 11 
Je remets demain, finalement; c'est la folie avec le lancement de l'application chez mon employeur, la migration se passe dans deux jours, j'ai dû mettre du temps supplémentaire et je n'ai pas eu la tête à mon projet du tout. Heureusement, aujourd'hui, je consacre ma journée aux tests et aux dernières entrées de journal. J'ai fait une copie adaptée du DemoDataSeeder pour l'environnement de production, adapté aux contraintes actuelles. Cela permettra à l'évaluateur de naviguer au travers de l'application et d'avoir accès à des données pour provoquer les fonctions de l'application. J'ai terminé la rédaction de mes réflexions.

## Jour 12
Aujourd'hui c'était correction des fautes d'orthographes, d'usages, anglicismes, grammaires, accords, syntaxes et ponctuations. Page par page, un paragraphe à la fois, sans aucune réécriture, pour obtenir mon texte, mais dans un français plus propre, sans être plus soigné ou léché. J'aime que ce soit ma pensée directe sans filtre, mais j'apprécie que ce soit écrit pour être lisible sans les petites coquilles qui accrochent l'oeil averti. Une [transcription](https://gist.github.com/sebastienmarley/beffe72d4ea44e00de6dd3c55898b3c0) de la procédure est disponible, j'avais débuté avec Antidote, mais il me soulignait tellement de termes anglais que j'ai changé d'approche. Ajout boni, les Issues pointent maintenant vers le GitHub Issue correspondant, pour le plaisir de la chose. Le genre de détail que j'aurais dû introduire dès le départ, mais ma méconnaissance de Hugo et GitHub m'ont assurément ralenti. C'est un peu étrange, mais j'aimerais refaire un cours avec le principe de celui-ci juste pour repartir de zéro avec tout ce que j'ai appris et compris dans les 12 dernières semaines. 
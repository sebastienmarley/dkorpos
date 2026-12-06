---
title: "Réflexion semaine 3"
date: 2026-09-29
draft: false
description: "Journal de la semaine 3 : permissions, fournisseurs, commandes fournisseurs, réception, facturation et listes de prix."
categories:
  - "Projet"
tags:
  - "journal"
  - "projet"
  - "réflexion"
---

Ce journal se veut une réflexion sur ma journée de travail, l'IA, les bons et moins bons coups. 

## Jour 1
Aujourd'hui, je recadre, je replace, j'établis mon plan de la semaine. J'ai mis à jour GitHub Projects. Ajouté quelques pistes pour certains Issues. Je prends une heure pour peaufiner le module des usagers. [Voici un peu d'où je pars et ce que je désire](https://youtu.be/LziK_SDDkoE). Je deviens aussi beaucoup plus à l'aise avec la caméra, j'apprécie vraiment le médium.  
[Ça commence à prendre forme](https://youtu.be/LziK_SDDkoE).  L'IA a pris une tangente, mais, de plus en plus, j'arrive à avoir une certaine uniformité, le "Layout" n'est pas à mon goût, les couleurs non plus, mais pour moi, ça, c'est après la maquette, je trouve même que je commence à être un peu loin dans mes démarches pour un canvas non approuvé, mais bon, j'apprécie le moment de toute manière.  

## Jour 2
Court moment, j'ai fait les transcriptions des traces du dernier weekend et déposées sur gist.github   
Discussion intéressante avec mon collègue de bureau sur son expérience avec les dérapages de l'IA qui parfois réécrit ses règles ou se donne des droits d'accès en SSH parce que la clé est dans le code et va ainsi modifier directement le code du "live". Son expérience m'est vraiment précieuse et chaque jour j'apprends des CLI, des raccourcis et des paramètres à passer pour maximiser ce que j'utilise. Aujourd'hui, Pint auquel je peux mettre --parallel pour faire les vérifications sur 4 coeurs au lieu d'un. C'est un exemple, mais, honnêtement, ce sont ces petites choses qui me font avancer dans mes apprentissages. Le revers du jour appartient à l'ENA; c'est hors sujet, mais je vais devoir modifier un fichier pour le rendre compatible et lisible.

## Jour 3
[Transcriptions des discussions avec l'IA](https://gist.github.com/sebastienmarley/b5ac0c498d024798d977a65269b67f26).
Grosse soirée, [d'abord j'ai attaqué le système de permissions de Spatie](https://youtu.be/S28BoXCs_LM).  
Pour permettre de gérer les accès, j'ai commencé à expliquer mes choix, mais j'irai plus en détail ce weekend. Ensuite, je me suis attaqué à raffiner les fournisseurs, car je pense que ma prochaine étape serait de faire le module des commandes. Donc, pour ce faire [j'ai modifié une partie](https://youtu.be/D4jM_Jid9Cc) des fournisseurs, ajouté le concept de devise afin de calculer le multiplicateur de vendant correctement. J'ai un souci à ce sujet : normalement, c'est un pourcentage, exemple 35 % de taux de change, 22 % de frais de douanes, 8 % transport, je peux l'écrire manuellement, mais j'aimerais que ce soit simple pour l'utilisateur, je dois réfléchir à la meilleure pratique, une conversion en mécanique arrière ou demander à l'usager de faire ses maths et inscrire 0.08. Encore une fois, je dois réfléchir aux champs obligatoires, tôt ou tard ça va me rattraper. 

## Jour 4
Début de la branche commande fournisseur, il y a eu d'énormes progrès dans cette branche. J'ai pensé à 3 types de commande; en fait, la 3e est plus une méthodologie pour générer des commandes. Il y a des commandes de fournisseurs de produits, des commandes de fournisseurs de services, c'est à ces 2-là que je me suis attaqué, car la base est la même, la différence est plus sur l'inventaire, puisque les services ne sont pas inventoriés de la même façon. Je vais devoir réfléchir sur comment je peux gérer cela. Ce qui me fait penser que je dois ajouter le concept de "commandable" à un fournisseur de service, car Hydro-Québec entrerait dans cette catégorie, pour pouvoir payer la facture, mais on ne commande rien chez Hydro. Le 3e type c'est pour commander selon les stats de vente, j'ai documenté l'idée dans mon GitHub Issue #28.  
En ce moment, seulement la version pour les produits est avancée, je dois trouver un outil pour soumettre des courriels. Voir GitHub Issue #29.  
L'interface des commandes fournisseurs m'apparait très basique en ce moment, je dois réviser si tout fonctionne pour commencer, ensuite je passerai en peaufinage sur une prochaine itération, l'idée était de préparer le nécessaire pour l'intégration du module de vente.
Il faut que je termine le module de réception, le journal des mouvements et que j'ajuste des détails par rapport à l'inventaire FIFO, je dois intégrer la correction de réception aussi, en prévision de la facturation. Demain, je dois m'attaquer aussi au test en situation d'utilisation.

## Jour 5
Journée bien remplie.  
- Gestion des commandes fournisseurs
- Réception des commandes fournisseurs
- Facturation des commandes fournisseurs
- Modification des permissions
- [Gestion des magasins](https://youtu.be/rTA42DkVWno).  

Que d'écueils aujourd'hui, 2 branches complétées et fusionnées, mais non sans embûches. En modifiant les accès et les permissions, je me suis rendu compte que les tests CI sont erronés à plusieurs endroits. Le UserFactory utilise salesman comme rôle par défaut, or ce dernier a vu ses permissions fondre dans ma refonte, cela a causé des centaines de tests à échouer. Tout comme une permission que j'ai ajoutée, mais oublié d'intégrer au seeder, alors le test de Factory cherchait quelque chose qu'il ne créait pas. J'ai déjà 1 644 assertions dans 568 tests et j'ai l'impression que plusieurs sont inutiles ou désuets. Je vais devoir penser à corriger ces tests d'ici le nouveau sprint qui débute dans 3 jours, question d'avoir quelque chose de propre pour débuter la phase d'épuration et d'amélioration. On dirait qu'à chaque session, je ne fais que grossir un monstre et même si l'application prend forme, j'ai peur de n'avoir qu'effleuré ce que je dois implémenter pour que tout fonctionne adéquatement. [Néanmoins, quelques concepts](https://youtu.be/hbgUB4C2Wqw) sont abordés ici, l'importance de l'enum, les fonctions comme service, etc.  
[Les commandes fournisseurs prennent forme](https://youtu.be/rTA42DkVWno), j'adore le module de [facturation](https://youtu.be/MyPFLtbz4BY), c'est simple, épuré et très proche de la forme finale que j'envisage. Par contre, les commandes, elles, ouf ! J'ai du travail de raffinement visuel, mais aussi structurel, la recherche n'est pas au point, l'ajout de produit ne me satisfait pas, j'aimerais peut-être inclure le service de création de produit. L'interface est difficile de lecture. Je n'aime pas non plus l'index des commandes, je crois que je vais devoir séparer les "vues" par le statut des commandes; aussi, je dois changer le libellé de brouillon à ouverte.  
Le système de réception des commandes est une horreur sans bon sens. Ce n'est pas du tout fonctionnel, je dois le simplifier, penser à la réception à l'aveugle ? Cependant, c'est plus pratique à la "facture", une réception contient plusieurs bons de commande différents d'un même fournisseur et la facture comprendra l'ensemble des bons de commande expédiés. Si on y va à l'aveugle, ce sera un bon de commande à la fois, et ça implique de balayer des codes-barres (UPC, EAN, etc.), mais ce n'est pas tous les produits qui en ont un, donc on a aussi une impasse. Est-ce que j'ajoute de pouvoir balayer les UPC pour faire la réception ? Si oui, par incrément de 1 ou c'est balayer puis indiquer une quantité ? Il faut aussi que je pense aux interactions avec le module des ventes, les clients à mettre de côté, les expéditions, les livraisons à déclencher. Bref, une refonte il faudra, mais avant toute chose un système de vente.  
En faisant [mes modifications de permissions](https://youtu.be/GDNw2B7RyhU), j'ai brisé les tests CI, cela m'a fait réaliser que tous les tests CI depuis l'introduction des permissions fonctionnaient, mais "faussement" puisque l'utilisateur salesman avait accès à tout. Je vais devoir terminer l'attribution des permissions et réécrire les tests qui impliquent celles-ci. 

## Jour 6
Dernier jour de travaux pour moi cette semaine. Demain, je vais surtout me concentrer sur le blogue. J'ai eu beaucoup de plaisir dans les quelques dernières heures à développer tout le [système de liste de prix](https://youtu.be/wbrh9djcSLM). Mais aussi celui de [création via la liste de prix](https://youtu.be/u7EdOcGGcNk), au risque de me répéter, le processus avec mon employeur avait été largement plus éreintant. On parle de semaines de développement (à temps perdu) et de tests, de bugs et de refacto et en plus on partait d'un concept déjà bâti. Mais bon, j'ai constaté que ce labeur m'a été fort utile dans ce projet puisque j'ai rapidement remis en pratique les forces de notre concept. J'ai évidemment adapté le tout à la situation problème actuelle, qui diffère largement et qui intègre moins les modaux et plus les "show". J'aime mieux cela, la volatilité d'un modal et la difficulté de conserver un "Layout" uniforme pour ceux-ci m'a poussé à opter pour le show. C'est peut-être plus taxant pour le serveur, je ne sais pas, j'optimiserai cet aspect dans une autre itération.  
Pour en revenir à mon point initial, je suis très content du résultat de la journée. Trois points importants ont été travaillés, bon, les [listes de prix](https://youtu.be/K6pqHXefjpE) et la création de produit via celle-ci, mais aussi une grosse portion sur l'utilisateur et la gestion de la paie. J'ai une courte vidéo de démo sur la paie, mais j'ai dépassé ma limite sur YT alors ça ira à demain. J'ai trop pris de [vidéos](https://youtu.be/-Rkt5j53IXU) sur les listes de prix.  
J'ai énormément progressé ce weekend, ça me fait un peu peur d'aller aussi vite, j'ai dit la même chose la semaine dernière, mais j'ai tellement hâte de développer le système de vente que je pense que je m'attaque trop rapidement aux composantes qui gravitent autour. Je me questionne à savoir si j'ai fait le bon choix d'ordre de développement. Aurait-ce été plus simple de commencer par les ventes et bâtir les modules au fur et à mesure que ventes en a besoin ? Ou bien ma méthode de bâtir les composantes dont je crois avoir besoin avant de faire les ventes va me permettre de construire les ventes sur une base plus solide ? Vais-je me retrouver avec du code mort sans le savoir ? Comme mon user Form de départ. Ai-je fabriqué des assets qui ne seront pas utilisés au final ?  
Les commandes fournisseurs d'hier m'ont fait réaliser que je vais avoir besoin d'un système d'impression. Je me demande si PrintNodeJS pourrait fonctionner et permettre d'imprimer sur n'importe quelle imprimante du réseau local même si on se trouve à l'extérieur, et comme c'est une application dans un navigateur web, les imprimantes par défaut de l'appareil sont aussi disponibles.  
La semaine prochaine, je me lance dans les ventes !

## Jour 7
Blogue, ajout d'un dossier doc/adr en prévision du jalon 2.
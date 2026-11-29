---
title: "Réflexion technique Framework"
date: 2026-09-23
draft: false
description: "."
categories:
  - "techno"
tags:
  - "technical research"
  - "projet"
  - "réflexion"
---

Mes réflexions sur mes choix techniques.

## Framework

J'ai choisi d'utiliser Laravel, combiné à Livewire et Flux, AlpineJS, Herd et l'hébergement dans le nuage via Laravel Cloud, je pense avoir à la fois un framework puissant, capable d'offrir au client une solution robuste et sécuritaire tout en ayant une intégration dans le nuage au fort potentiel. Mais j'y reviendrai dans mon post sur le sujet. Laravel offre aussi une documentation exhaustive et facile à consulter, évite d'avoir besoin d'aller chercher et configurer de multiple outils et combine les avantages de plusieurs langages orientés web.  
Ce choix n'est pas un hasard, je cherchais un langage et un environnement dans lequel j'étais confortable d'évoluer. Je trouve le code lisible et j'apprécie la possibilité de déployer sur le web et d'y avoir accès en tout temps et partout, spécialement avec l'usage de l'infonuagique. Cela ouvre la porte à une intégration complète de la boucle dans un seul et même endroit. Que ce soit pour le livreur qui veut enregistrer preuve et signature ou le vendeur qui a besoin de son horaire ou consulter ses stats de vente. Tout se trouve à un endroit, l'information est colligée en base donnée et accessible.
Les commandes intégrés dans Laravel tel que php artisan migrate ou php artisan make controller abcde voir même littéralement laravel new abcde contribue à établir une base solide pour généré une application prête à l'emploi. Grâce à Laravel Boost l'agent IA réutilise les mêmes commande pour fabriquer les vues et les models, Flux fourni des gabarits pour toute sorte de composante et évite d'avoir à concevoir du code maison pour gérer tout ça, exemple Flux:modal ou Flux:toast pour un message de succès. Même la localisation peut se gérer aisément soit avec des variables de langues ou un JSON prévue à cet effet. Chacun à ses pour et ses contre, je ne sais pas quel méthode je vais privilégier si je décide de faire une localisation.
## Bibliothèque embaquées ou ajoutées

Utiliser Laravel c'est aussi intégrer de nombreux outils pré-installés tel que Pint, Pest, Vite, Alpine, Livewire, Tailwind, Eloquent, etc. Si au départ je n'avais aucune idée de tout ce qui était nécessaire au fonctionnement de mon application. La fameuse sainte trinité CSS, PHP et Javascript, rendu par Livewire, Alpine, Tailwind et Flux pour permettre aux gabarits Blade de s'afficher et d'exécuter le code contenu à l'intérieur. Eloquent est l'ORM de Laravel, faisant le lien avec la BD PostgreSQL. Si je n'ai pas eu à choisir tout cela c'est en grande partie du à l'environnement de Laravel, il est vrai que j'ai sélectionné Livewire et décidé de faire ma BD en PostgreSQL une fois déployé, mais pour le reste la quasi totalité des outils étaient présent au moment d'exécuter la commande php artisan laravel new ....  
J'ai également préféré le contenu de Flux a une bibliothèque open source, mais honnêtement je ne crois pas que j'aurais trouvé aussi simple et complet. Ensuite, Fortify et Spatie m'ont permis de ne pas me casser la tête avec la sécurité et au final j'ai tout fait pour limiter les dépendances afin de réduire les risques de défaillances ou autres problèmes de sécurité. Considérant qu'il s'agit d'un ERP je crois que c'était la meilleure approche sans avoir à tout faire maison. 

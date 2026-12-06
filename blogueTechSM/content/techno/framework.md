---
title: "Réflexion technique Framework"
date: 2026-09-23
draft: false
description: "Pourquoi Laravel, Livewire, Flux et Laravel Cloud, et les bibliothèques intégrées ou ajoutées au projet."
categories:
  - "techno"
tags:
  - "technical research"
  - "projet"
  - "réflexion"
---

Mes réflexions sur mes choix techniques.

## Framework

J'ai choisi d'utiliser Laravel, combiné à Livewire et Flux, AlpineJS, Herd et l'hébergement dans le nuage via Laravel Cloud; je pense avoir à la fois un framework puissant, capable d'offrir au client une solution robuste et sécuritaire tout en ayant une intégration dans le nuage au fort potentiel. Mais j'y reviendrai dans mon post sur le sujet. Laravel offre aussi une documentation exhaustive et facile à consulter, évite d'avoir besoin d'aller chercher et configurer de multiples outils et combine les avantages de plusieurs langages orientés web.  
Ce choix n'est pas un hasard : je cherchais un langage et un environnement dans lequel j'étais confortable d'évoluer. Je trouve le code lisible et j'apprécie la possibilité de déployer sur le web et d'y avoir accès en tout temps et partout, spécialement avec l'usage de l'infonuagique. Cela ouvre la porte à une intégration complète de la boucle dans un seul et même endroit. Que ce soit pour le livreur qui veut enregistrer preuve et signature ou le vendeur qui a besoin de son horaire ou consulter ses stats de vente. Tout se trouve à un endroit, l'information est colligée en base de données et accessible.
Les commandes intégrées dans Laravel, telles que php artisan migrate ou php artisan make:controller abcde, voire même littéralement laravel new abcde, contribuent à établir une base solide pour générer une application prête à l'emploi. Grâce à Laravel Boost, l'agent IA réutilise les mêmes commandes pour fabriquer les vues et les models, Flux fournit des gabarits pour toutes sortes de composantes et évite d'avoir à concevoir du code maison pour gérer tout ça; exemple : Flux:modal ou Flux:toast pour un message de succès. Même la localisation peut se gérer aisément soit avec des variables de langues ou un JSON prévu à cet effet. Chacun a ses pour et ses contre, je ne sais pas quelle méthode je vais privilégier si je décide de faire une localisation.
## Bibliothèques embarquées ou ajoutées

Utiliser Laravel, c'est aussi intégrer de nombreux outils préinstallés tels que Pint, Pest, Vite, Alpine, Livewire, Tailwind, Eloquent, etc. Au départ, je n'avais aucune idée de tout ce qui était nécessaire au fonctionnement de mon application. La fameuse sainte trinité CSS, PHP et JavaScript, rendue par Livewire, Alpine, Tailwind et Flux pour permettre aux gabarits Blade de s'afficher et d'exécuter le code contenu à l'intérieur. Eloquent est l'ORM de Laravel, faisant le lien avec la BD PostgreSQL. Si je n'ai pas eu à choisir tout cela, c'est en grande partie dû à l'environnement de Laravel, il est vrai que j'ai sélectionné Livewire et décidé de faire ma BD en PostgreSQL une fois déployée, mais, pour le reste, la quasi-totalité des outils étaient présents au moment d'exécuter la commande laravel new ....  
J'ai également préféré le contenu de Flux à une bibliothèque open source, mais, honnêtement, je ne crois pas que j'aurais trouvé aussi simple et complet. Ensuite, Fortify et Spatie m'ont permis de ne pas me casser la tête avec la sécurité et, au final, j'ai tout fait pour limiter les dépendances afin de réduire les risques de défaillances ou autres problèmes de sécurité. Considérant qu'il s'agit d'un ERP, je crois que c'était la meilleure approche sans avoir à tout faire maison. 

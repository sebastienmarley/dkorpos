---
title: "Outils et bibliothèques"
date: 2026-11-28
draft: false
description: "Inventaire des outils open source et des bibliothèques employés dans l'application DKOR."
categories:
  - "techno"
tags:
  - "projet"
  - "technical research"
---

Voici l'inventaire des outils et des bibliothèques sur lesquels repose DKOR. Les versions sont celles installées au 28 novembre 2026 (`composer.lock` et `package-lock.json`). Sauf mention contraire, tout est sous licence MIT. Pour le pourquoi de ces choix, voir [Réflexion technique Framework]({{< relref "techno/framework.md" >}}).

## Langage et base de données

| Outil | Version | Rôle | Licence |
|---|---|---|---|
| [PHP](https://www.php.net/) | 8.5 | Langage du serveur | PHP License |
| [PostgreSQL](https://www.postgresql.org/) | 18 | Base de données en production et dans la CI | PostgreSQL License |
| [SQLite](https://sqlite.org/) | — | Base de données locale de développement | Domaine public |
| [Node.js](https://nodejs.org/) | 22 | Compilation des actifs front-end | MIT |

L'un de mes premiers choix, soit de faire une application web basée sur PHP et JavaScript, repose sur le fait que je relis et débogue une application de ce genre depuis plus de 2 ans et l'ironie du sort veut que cette dernière soit lancée en live au même moment où je remettrai le dernier jalon de mon projet. J'ai fait ce choix parce que je comprends bien la nomenclature, donc je suis en mesure de relire et/ou de produire du code avec une certaine aisance. Je considérais que j'avais suffisamment d'apprentissages sur les outils, les fonctionnements et l'élaboration du projet en soi; je ne voulais pas en plus apprendre un nouveau langage et ma connaissance de Python ou de C++ remontait à trop loin pour me sentir apte à faire de la révision de code. Ensuite, j'ai choisi PostgreSQL pour la scalabilité, après consultation et recherche, mais, sur un projet réel déployé dans Laravel Cloud, j'aurais reculé et choisi MySQL pour respecter certains aspects de la Loi 25, dont l'évaluation des facteurs relatifs à la vie privée. 

## Framework et interface (dépendances Composer)

| Paquet | Version | Rôle |
|---|---|---|
| [laravel/framework](https://laravel.com/) | 13.33 | Le framework : routes, files d'attente, cache, courriel |
| [Eloquent](https://laravel.com/docs/eloquent) (`illuminate/database`) | 13.33 (inclus dans Laravel) | L'ORM : modèles, relations, casts, scopes, Query Builder et migrations. Il repose sur PDO, l'extension d'accès aux bases de données de PHP (`pdo_pgsql`, `pdo_sqlite`), qui ne fournit que la connexion et les requêtes SQL brutes |
| [livewire/livewire](https://livewire.laravel.com/) | 4.4.6 | Composants réactifs écrits en PHP, sans framework JS |
| [Alpine.js](https://alpinejs.dev/) | 3 (inclus dans Livewire) | Petites interactions côté client (`x-data`, verrou NIP, menus) |
| `livewire.js` (dans `livewire/livewire`) | 4.4.6 | Le moteur JavaScript de Livewire, injecté automatiquement dans chaque page. Il gère `wire:model`, `wire:click`, `wire:poll` et `wire:navigate`, les échanges avec le serveur et la mise à jour du DOM. Il embarque Alpine |
| [livewire/blaze](https://github.com/livewire/blaze) | 1.0 | Pré-compilation des composants Blade pour accélérer le rendu |
| [laravel/fortify](https://github.com/laravel/fortify) | 1.40 | Authentification sans interface : connexion, mot de passe, 2FA |
| [spatie/laravel-permission](https://spatie.be/docs/laravel-permission) | 8.3 | Rôles et permissions des employés |
| [laravel/tinker](https://github.com/laravel/tinker) | 3.0 | Console interactive (REPL) pour l'application |
| [laravel/chisel](https://github.com/laravel/chisel) | 0.1 | Outil du gabarit de départ pour retirer le code inutilisé |

> **Une exception :** [livewire/flux](https://fluxui.dev/) 2.20, la bibliothèque de composants d'interface (`flux:modal`, `flux:table`, `flux:toast`…), n'est **pas** open source. J'utilise la version gratuite, mais sa licence est propriétaire. Encore une fois, pour la même raison que j'ai choisi la sainte trinité PHP, CSS, JS, j'ai fait le choix de Laravel et Livewire parce que c'est ce que je connaissais. Je connais les commandes php artisan... les plus pratiques sans même réfléchir, je sais que Fortify et Spatie m'offrent une sécurité adéquate et je comprends ce que font les requêtes Eloquent, alors j'ai opté pour la "facilité" même si au final j'ai dû lire des heures et des heures de doc les 3 premières semaines afin de mieux comprendre dans quoi je m'embarquais. Laravel me permettait aussi d'avoir un environnement de travail familier avec Herd et je pouvais facilement ramener mon VSCode comme au travail et me retrouver. La beauté, c'est aussi l'intégration complète dans le framework de tous les outils et librairies, la plupart de ce dont j'ai eu besoin venait à la base avec Laravel, donc je n'ai pas eu à fouiller pour ajouter des dépendances. 

### Bibliothèques entraînées par le framework

Je ne les ai pas installées moi-même, mais l'application s'en sert directement :

| Paquet | Rôle dans DKOR | Licence |
|---|---|---|
| [nesbot/carbon](https://carbon.nesbot.com/) | Toutes les dates : horaires, rendez-vous, échéances de commande | MIT |
| [pragmarx/google2fa](https://github.com/antonioribeiro/google2fa) | Codes à usage unique de la double authentification | MIT |
| [bacon/bacon-qr-code](https://github.com/Bacon/BaconQrCode) | Code QR à numériser pour activer la 2FA | BSD-2-Clause |
| [symfony/mailer](https://symfony.com/doc/current/mailer.html) | Envoi des courriels | MIT |
| [league/commonmark](https://commonmark.thephpleague.com/) | Rendu Markdown (`Str::markdown`) | BSD-3-Clause |
| [monolog/monolog](https://github.com/Seldaek/monolog) | Journaux de l'application | MIT |
| [ramsey/uuid](https://uuid.ramsey.dev/) | Identifiants uniques | MIT |
| [guzzlehttp/guzzle](https://docs.guzzlephp.org/) | Client HTTP de Laravel | MIT |

## Front-end (dépendances npm)

| Paquet | Version | Rôle |
|---|---|---|
| [Tailwind CSS](https://tailwindcss.com/) | 4.3 | Styles utilitaires, aussi utilisés par Flux |
| [@tailwindcss/vite](https://tailwindcss.com/docs/installation/using-vite) | 4 | Intégration de Tailwind dans Vite |
| [Vite+](https://viteplus.dev/) (`vite-plus`) | 1.4 | Chaîne de compilation des actifs, basée sur Vite |
| [laravel-vite-plugin](https://github.com/laravel/vite-plugin) | 3.2 | Lien entre Vite et les vues Blade (`@vite`) |
| [Lightning CSS](https://lightningcss.dev/) | 1.32 | Transformation et minification du CSS |
| [concurrently](https://github.com/open-cli-tools/concurrently) | 10.0 | Lancement de plusieurs processus en parallèle |
| [@laravel/multiplex](https://www.npmjs.com/package/@laravel/multiplex) | 0.4 | Regroupe serveur, file d'attente, journaux et Vite derrière `composer run dev` |

### Et le JavaScript ?

Aucune bibliothèque JavaScript n'est installée par npm pour le navigateur. Les paquets npm ci-dessus servent seulement à compiler les fichiers. Le JavaScript exécuté dans le navigateur vient de quatre sources :

1. **Livewire** (`livewire.js`), livré dans le paquet Composer et injecté tout seul ;
2. **Alpine.js**, inclus dans Livewire ;
3. **Flux** (`@fluxScripts`), pour les modales, les menus déroulants et les toasts ;
4. **le code maison** : `resources/js/app.js` (le verrouillage de session après inactivité de l'ADR 0015, partagé entre les onglets par le localStorage), compilé par Vite et chargé avec `@vite`, et quelques `<script>` en ligne, pour l'impression des étiquettes et les rendez-vous.

## Qualité et tests (dépendances de développement)

| Paquet | Version | Rôle |
|---|---|---|
| [Pest](https://pestphp.com/) | 5.2 | Cadre de tests (tests de fonctionnalité et unitaires) |
| [pest-plugin-laravel](https://pestphp.com/docs/plugins#laravel) | 5.0 | Assistants Laravel pour Pest |
| [PHPUnit](https://phpunit.de/) | 13 | Moteur sous Pest (BSD-3-Clause) |
| [Larastan](https://github.com/larastan/larastan) / [PHPStan](https://phpstan.org/) | 3.12 / 2.2 | Analyse statique des types (`composer types:check`) |
| [Laravel Pint](https://laravel.com/docs/pint) | 1.32 | Formatage automatique du code PHP |
| [Faker](https://fakerphp.org/) | 1.24 | Données factices pour les factories et les seeders |
| [Mockery](https://github.com/mockery/mockery) | 1.6 | Doublures dans les tests (BSD-3-Clause) |
| [Collision](https://github.com/nunomaduro/collision) | 8.9 | Affichage lisible des erreurs en console |
| [Laravel Pail](https://github.com/laravel/pail) | 1.2 | Lecture des journaux en direct dans le terminal |
| [Laravel Sail](https://laravel.com/docs/sail) | 1.68 | Environnement Docker (installé, mais je travaille avec Herd) |
| [laravel/pao](https://github.com/laravel/pao) | 1.1 | Sortie de tests condensée pour les agents IA |
| [Laravel Boost](https://github.com/laravel/boost) | 2.10 | Serveur MCP qui donne à l'agent IA le contexte de l'application |

## Intégration continue et blogue

| Outil | Rôle | Licence |
|---|---|---|
| [GitHub Actions](https://github.com/features/actions) : `actions/checkout`, `setup-node`, `cache`, `configure-pages`, `upload-pages-artifact`, `deploy-pages` | Tests à chaque PR et déploiement du blogue | MIT |
| [shivammathur/setup-php](https://github.com/shivammathur/setup-php) | PHP 8.5 dans la CI | MIT |
| [Dependabot](https://docs.github.com/code-security/dependabot) | Mises à jour des actions GitHub | Service GitHub |
| [Hugo](https://gohugo.io/) (extended 0.166) | Générateur de ce blogue | Apache 2.0 |
| [Go](https://go.dev/) 1.27 | Requis par Hugo dans le déploiement | BSD-3-Clause |
| [Git](https://git-scm.com/) | Gestion des versions | GPL-2.0 |

## Ce qui n'est pas open source

Pour être complet, quelques outils du projet sont gratuits ou payants, mais pas libres : **Flux** (composants d'interface), **Laravel Herd** (serveur local), **Laravel Cloud** (hébergement) et **GitHub** lui-même.

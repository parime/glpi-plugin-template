# glpi-plugin-template

[![Licence: GPLv3](https://img.shields.io/badge/licence-GPLv3-blue)](LICENSE) [![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777bb4)](setup.php) [![GLPI 11 | 12](https://img.shields.io/badge/GLPI-11%20%7C%2012-green)](setup.php) [![CI](https://img.shields.io/github/actions/workflow/status/parime/glpi-plugin-template/ci.yml?branch=main&label=CI)](https://github.com/parime/glpi-plugin-template/actions/workflows/ci.yml) [![PHPStan : niveau 6](https://img.shields.io/badge/PHPStan-niveau%206-blue)](phpstan.neon) [![Barrière qualité](https://sonarcloud.io/api/project_badges/measure?project=parime_glpi-plugin-template&metric=alert_status)](https://sonarcloud.io/summary/new_code?id=parime_glpi-plugin-template) [![Couverture](https://sonarcloud.io/api/project_badges/measure?project=parime_glpi-plugin-template&metric=coverage)](https://sonarcloud.io/summary/new_code?id=parime_glpi-plugin-template) [![Sécurité](https://sonarcloud.io/api/project_badges/measure?project=parime_glpi-plugin-template&metric=security_rating)](https://sonarcloud.io/summary/new_code?id=parime_glpi-plugin-template) [![Fiabilité](https://sonarcloud.io/api/project_badges/measure?project=parime_glpi-plugin-template&metric=reliability_rating)](https://sonarcloud.io/summary/new_code?id=parime_glpi-plugin-template) [![Maintenabilité](https://sonarcloud.io/api/project_badges/measure?project=parime_glpi-plugin-template&metric=sqale_rating)](https://sonarcloud.io/summary/new_code?id=parime_glpi-plugin-template) [![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/parime/glpi-plugin-template/badge)](https://scorecard.dev/viewer/?uri=github.com/parime/glpi-plugin-template)

Modèle de plugin GLPI (11 et 12) de parime, conforme dès le départ à la
**[charte commune des plugins](CHARTE.md)** (licence, traductions, sécurité, structure, logique,
visuel, menus, documentation, publication) et avec les contrôles de sécurité communs déjà branchés
([parime/glpi-plugin-security](https://github.com/parime/glpi-plugin-security)).

> **CHARTE.md est la référence unique de tous les plugins.** Contributeurs et assistants de code la
> lisent avant toute modification d'un plugin.

## Ce que contient le modèle

| Élément | Fichiers |
|---|---|
| Déclaration, une seule entrée de menu d'usage (Outils), page de configuration | `setup.php`, `src/Menu.php`, `front/menu.php`, `front/config.php`, `src/Config.php` |
| Droits attribuables depuis les profils ; tous accordés au Super-Admin et à l'installateur à la première installation | `src/Profile.php`, `templates/profile_rights.html.twig`, `src/Install/InitialRights.php` |
| Installation, désinstallation sans reste | `hook.php` |
| Sauvegarde des données avant désinstallation et avant migration, restauration et retour arrière en console (#37) | `src/Install/Backup.php`, `BackupFile.php`, `BackupRestore.php`, `CronTasks.php`, `src/Console/Backup*Command.php`, `hook.php`, `tests/Unit/Backup*Test.php`, `tests/Integration/BackupTest.php` (charte section 9 ter) |
| Assistant de première configuration : étapes déclarées par le plugin, état Fait / À faire / Facultatif, « Passer », « Terminer », retour depuis la configuration (#37) | `src/SetupWizard.php`, `front/setup.php`, `templates/setup.html.twig`, `tests/Unit/SetupWizardTest.php`, `tests/Integration/SetupWizardTest.php` (charte section 9 quater) |
| Visuel commun : encadré d'aide, badges, onglets de rubrique, configuration en onglets | `templates/_page_help.html.twig`, `_badge.html.twig`, `_section_nav.html.twig`, `menu.html.twig`, `config.html.twig` |
| Encadré « Version du plugin » (onglet Général de la configuration) : version installée, dernière release GitHub, badge, cache 12 h, ETag, option pour désactiver | `src/PluginVersion.php`, `src/Compat/Http.php`, `templates/_plugin_version.html.twig`, `tests/Unit/PluginVersionTest.php` (charte section 9 bis) |
| Classes `bg-X-subtle` / `text-X-emphasis` des couleurs nommées de Tabler (badges, clair et sombre) | `public/css/monplugin.css` (hook `ADD_CSS`), `tests/Unit/SubtleColorClassesTest.php` |
| 18 langues, msgid en anglais, `.pot`, variantes régionales | `locales/`, `.github/scripts/sync-locale-variants.sh` |
| Licence et attribution | `LICENSE`, `NOTICE`, `CITATION.cff`, `AGENTS.md`, `tools/HEADER` |
| Documentation | `README.md`, `README.en.md`, `CHANGELOG.md`, `SECURITY.md` |
| CI | `.github/workflows/ci.yml` (syntaxe PHP 8.2 à 8.5, PHPUnit unitaire, PHPUnit d'intégration dans un vrai GLPI avec couverture : `tests/Integration`, `phpunit-integration.xml.dist`, traductions, analyse SonarQube Cloud), `security.yml` (contrôles communs) |

## Démarrer un plugin

1. **Use this template** sur GitHub, puis cloner le nouveau dépôt.
2. Remplacer `monplugin` / `Monplugin` / `MONPLUGIN` / « Mon plugin » / « My plugin » par la clé et
   le nom du plugin, dans les noms de fichiers comme dans le code, les Twig, les `.po` et
   `.github/workflows/security.yml`, et le dépôt GitHub passé à `PluginVersion` dans
   `front/config.php`. Adapter `NOTICE`, `CITATION.cff`, `tools/HEADER` (et l'en-tête
   des fichiers), `AGENTS.md` et les README.
3. **Supprimer `CHARTE.md`** du nouveau dépôt : la seule référence est celle de ce modèle, vers
   laquelle pointent déjà `AGENTS.md` et les README.
4. Protéger `main` (et `dev` si le plugin en a une) contre la suppression et le force push :
   `scripts/protect-branches.sh parime/<dépôt>` du dépôt
   [glpi-plugin-security](https://github.com/parime/glpi-plugin-security) (droits d'administration
   du dépôt). Puis, dans **Settings > Branches**, rendre obligatoires les jobs « security / ... » et
   « CI ». Sans protection, la fusion d'une PR `main` vers `dev` supprime `main` (suppression
   automatique des branches fusionnées) et bloque toute publication ; l'audit hebdomadaire de
   glpi-plugin-security le signale.
5. Ajouter les workflows de publication (`auto-tag.yml`, `release.yml`) et le catalogue `<clé>.xml`
   en les copiant depuis le plugin le plus récent (charte section 11), ainsi que les jobs de CI
   complets (charte section 7).

## Sauvegarde des données (composant commun)

Le plugin déclare ce qu'il possède dans `src/Install/Backup.php` (`TABLES`, `CONFIG_CONTEXTS`,
`RIGHTS`, et `NOT_SECRET_COLUMNS` pour une colonne dont le nom évoque un secret sans en contenir)
et ses tâches automatiques dans `src/Install/CronTasks.php` ; le composant fait le reste (charte
section 9 ter) :

- avant la **désinstallation**, export complet sous `files/_plugins/monplugin/backups/` ; si
  l'export échoue, rien n'est supprimé et le plugin reste installé, ses tâches automatiques
  réenregistrées (le cœur les retire avant d'appeler le plugin) ;
- avant chaque **migration** (mise à jour), une copie `pre-update-<version cible>.jsonl.gz`,
  jamais écrasée : après une migration en échec, elle garde l'état d'avant la première tentative.
  Elle porte la **version des données** (celle installée avant la mise à jour) et, à part, la
  version cible : la liste affiche par exemple « Version des données 0.22.2 », « Avant la mise à
  jour vers 0.23.0 ». Le cœur inscrivant la nouvelle version dans `glpi_plugins` avant la
  migration, le composant garde lui-même la version des données (réglage `data_version` du
  contexte `plugin:monplugin:backup`, écrit à la fin de l'installation et après une restauration) ;
- **restauration** en console, toujours simulée d'abord :

```sh
php bin/console plugins:monplugin:backup:list
php bin/console plugins:monplugin:backup:create
php bin/console plugins:monplugin:backup:restore <fichier>            # simulation
php bin/console plugins:monplugin:backup:restore <fichier> --apply    # restauration
php bin/console plugins:monplugin:backup:rollback [--apply]           # copie d'avant la dernière migration
```

Une restauration sauvegarde d'abord l'état qu'elle remplace (`pre-restore-…`). Des données plus
anciennes que le code installé repassent le plugin « à mettre à jour » : sa mise à jour rejoue la
migration. Après une désinstallation, réinstaller le plugin avant de restaurer. Les fichiers sont
signés avec la clé de chiffrement de GLPI (`glpicrypt.key`) : un fichier modifié, tronqué ou venu
d'une autre instance est refusé. Les secrets chiffrés par cette clé restent chiffrés ; un secret
non déclaré chiffré (`secured_fields`, `secured_configs`) n'est pas sauvegardé, sauf une colonne
déclarée dans `NOT_SECRET_COLUMNS` (nom d'un secret, nombre de jetons...). Les fichiers ne
sont jamais supprimés automatiquement : les retirer à la main quand ils ne servent plus.

## Assistant de première configuration (composant commun)

Le plugin déclare ses étapes dans `SetupWizard::forPlugin()` (`src/SetupWizard.php`) : titre,
explication, calcul de l'état (Fait, À faire, Facultatif), lien vers l'écran du réglage et chemin
complet du menu. Le composant affiche l'assistant (Configuration > Plugins > Mon plugin, bouton
« Ouvrir l'assistant de configuration » sous l'encadré de version), gère « Passer » et
« Terminer », et le retour depuis la page de configuration (`wizard=1`). Il ne modifie aucun
réglage ; seul le droit de configuration de GLPI y donne accès (charte section 9 quater).

## Règles de sécurité à garder en tête

Elles sont vérifiées à chaque push par le contrôle commun (détail dans son README) :

- un droit global (`Session::haveRight`) ne dit rien de l'entité d'un enregistrement : utiliser
  `$item->can($id, READ|UPDATE)` ;
- le contenu d'un onglet (`displayTabContentForItem()`) contrôle lui-même le droit :
  `ajax/common.tabs.php` ne consulte pas `getTabNameForItem()` ;
- un document généré (rapport PDF) est créé non récursif, dans l'entité de son objet source, et
  n'est lié qu'à lui ;
- une cible de notification propre au plugin a un identifiant ≥ 1000 ;
- la désinstallation retire tout ce que le plugin a écrit dans les tables du cœur ;
- toute saisie affichée est échappée (`htmlescape()`, Twig sans `|raw`).

Un faux positif se déclare dans `.glpi-security-exceptions`, avec sa justification.

## Réutilisation et citation

Ce modèle et le code qu'il produit sont sous GPL-3.0-or-later : conserver l'en-tête de chaque
fichier et `NOTICE`, et citer le projet d'origine (voir `CITATION.cff`).

## Licence

GPL-3.0-or-later, voir [LICENSE](LICENSE).

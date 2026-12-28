# glpi-plugin-template

[![License: GPLv3](https://img.shields.io/badge/license-GPLv3-blue)](LICENSE) [![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777bb4)](setup.php) [![GLPI 11 | 12](https://img.shields.io/badge/GLPI-11%20%7C%2012-green)](setup.php) [![CI](https://img.shields.io/github/actions/workflow/status/parime/glpi-plugin-template/ci.yml?branch=main&label=CI)](https://github.com/parime/glpi-plugin-template/actions/workflows/ci.yml) [![PHPStan: level 6](https://img.shields.io/badge/PHPStan-level%206-blue)](phpstan.neon) [![Quality Gate](https://sonarcloud.io/api/project_badges/measure?project=parime_glpi-plugin-template&metric=alert_status)](https://sonarcloud.io/summary/new_code?id=parime_glpi-plugin-template) [![Coverage](https://sonarcloud.io/api/project_badges/measure?project=parime_glpi-plugin-template&metric=coverage)](https://sonarcloud.io/summary/new_code?id=parime_glpi-plugin-template) [![Security](https://sonarcloud.io/api/project_badges/measure?project=parime_glpi-plugin-template&metric=security_rating)](https://sonarcloud.io/summary/new_code?id=parime_glpi-plugin-template) [![Reliability](https://sonarcloud.io/api/project_badges/measure?project=parime_glpi-plugin-template&metric=reliability_rating)](https://sonarcloud.io/summary/new_code?id=parime_glpi-plugin-template) [![Maintainability](https://sonarcloud.io/api/project_badges/measure?project=parime_glpi-plugin-template&metric=sqale_rating)](https://sonarcloud.io/summary/new_code?id=parime_glpi-plugin-template) [![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/parime/glpi-plugin-template/badge)](https://scorecard.dev/viewer/?uri=github.com/parime/glpi-plugin-template)

GLPI (11 and 12) plugin template by parime. A new plugin starts compliant with the
[common plugin charter](CHARTE.md) (in French: licence, translations, security, structure, logic,
visual rules, menus, documentation, release) and with the common security checks
([parime/glpi-plugin-security](https://github.com/parime/glpi-plugin-security)).

## Getting started

1. **Use this template** on GitHub, then clone the new repository.
2. Replace `monplugin` / `Monplugin` / `MONPLUGIN` / "Mon plugin" / "My plugin" with the plugin key
   and name everywhere (file names, code, Twig, `.po`, `.github/workflows/security.yml`), and adapt
   `NOTICE`, `CITATION.cff`, `tools/HEADER`, `AGENTS.md` and both READMEs. Set the GitHub
   repository given to `PluginVersion` in `front/config.php` ("Plugin version" box, charter section 9 bis).
3. Delete `CHARTE.md` from the new repository: the single reference is the template's one.
4. Protect `main` (and `dev` if the plugin has one) against deletion and force push with
   `scripts/protect-branches.sh parime/<repository>` from
   [glpi-plugin-security](https://github.com/parime/glpi-plugin-security) (repository admin rights),
   then require the "security" and "CI" jobs. Without protection, merging a `main` to `dev` PR
   deletes `main` (merged branches are deleted automatically) and blocks every release; the weekly
   audit of glpi-plugin-security reports it.

## Data backup (common component)

The plugin declares what it owns in `src/Install/Backup.php` (`TABLES`, `CONFIG_CONTEXTS`,
`RIGHTS`, and `NOT_SECRET_COLUMNS` for a column named like a secret that holds none) and its
automatic actions in `src/Install/CronTasks.php`; the component does the rest (charter section
9 ter): full export under `files/_plugins/monplugin/backups/` before **uninstalling** (nothing is
deleted if it fails, and the automatic actions removed by GLPI before calling the plugin are
registered again), a `pre-update-<target version>.jsonl.gz` copy before each **migration** (never
overwritten, so a failed migration keeps the state before the first attempt) that records the
**data version** (installed before the update, kept by the component in the `data_version`
setting of the `plugin:monplugin:backup` context, as GLPI writes the new version in
`glpi_plugins` before the migration) and the target version apart, and console commands, always
simulated first:

```sh
php bin/console plugins:monplugin:backup:list
php bin/console plugins:monplugin:backup:create
php bin/console plugins:monplugin:backup:restore <file> [--apply]
php bin/console plugins:monplugin:backup:rollback [--apply]   # copy taken before the last migration
```

A restore first saves the data it replaces (`pre-restore-…`). Data older than the installed code
marks the plugin as to be updated, so its update replays the migration. After an uninstall,
install the plugin again before restoring. Files are signed with the GLPI encryption key: a
modified, truncated or foreign file is refused. Secrets encrypted with that key stay encrypted; a
secret not declared as encrypted (`secured_fields`, `secured_configs`) is not saved, except a
column declared in `NOT_SECRET_COLUMNS`. Files are
never deleted automatically.

## First configuration assistant (common component)

The plugin declares its steps in `SetupWizard::forPlugin()` (`src/SetupWizard.php`): title,
explanation, computed state (done, to do, optional), link to the setting and full menu path. The
component shows the assistant (Setup > Plugins > My plugin, "Open the setup assistant" button under
the version box), handles "Skip" and "Finish", and the way back from the configuration page
(`wizard=1`). It never changes a setting; only the GLPI configuration right opens it (charter
section 9 quater).

## Reuse and citation

GPL-3.0-or-later: keep each file header and `NOTICE`, and cite the original project (see
`CITATION.cff`).

## Licence

GPL-3.0-or-later, see [LICENSE](LICENSE).

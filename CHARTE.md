# Charte commune des plugins GLPI de parime

Référence unique pour tous les plugins, existants et à venir : GRC Manager (`grcmanager`), AssetSign
(`assetsign`), Configuration GLPI Auto (`configurationglpiauto`), Inventaire Docker
(`dockerinventory`) et tout plugin créé depuis ce modèle. Contributeurs et assistants de code la
lisent avant toute modification ; chaque `AGENTS.md` et chaque `README.md` y renvoie.

Principe directeur : **un plugin simplifie GLPI, il ne le complique pas.** Il s'installe dans GLPI
sans en changer les habitudes, se règle depuis sa propre page et n'ajoute qu'une seule entrée de menu.

Chaque règle donne **la règle**, **la raison** et **le contrôle** : *auto* (nom du contrôle
automatique, presque toujours dans [glpi-plugin-security](https://github.com/parime/glpi-plugin-security),
appelé par le workflow `security.yml` de chaque plugin) ou *revue* (relecture de PR). Les contrôles
« charte » et le contrôle des menus sont **bloquants** depuis glpi-plugin-security v1.9.0 (avertissement
de v1.7.0 à v1.8.x, le temps de corriger les écarts des plugins existants).

## 1. Licence et attribution

| Règle | Raison | Contrôle |
|---|---|---|
| Licence **GPL-3.0-or-later** partout : `LICENSE` (texte de la GPL v3), `'license' => 'GPL-3.0-or-later'` dans `setup.php`, `composer.json` et `CITATION.cff`. Pas de `GPLv3` ni `GPL-3.0-only`. | Un identifiant SPDX unique et exact : la marketplace, Composer et les outils de conformité le lisent tels quels. | auto : charte |
| En-tête de licence en tête de chaque fichier PHP et Twig : le bloc de `tools/HEADER` (commentaire `/** */` en PHP, `{# #}` en Twig). Les fichiers d'outillage (`.github/`, fichiers cachés, `tests/`) en sont dispensés. | La GPL demande que chaque fichier copié garde son titulaire et sa licence ; c'est la seule trace qui suit un fichier isolé. | auto : charte |
| `NOTICE` (titulaire, adresse du dépôt), `CITATION.cff`, `AGENTS.md` (consignes d'attribution pour les assistants, en anglais) et une section « Réutilisation et citation » dans `README.md` / « Reuse and citation » dans `README.en.md`. | Rendre la réutilisation conforme facile, y compris par un assistant de code. | auto : charte |
| Dépendance tierce : licence compatible GPL v3, citée dans `NOTICE` si son code est inclus. | Distribuer l'archive sans risque. | revue |

## 2. Traductions

| Règle | Raison | Contrôle |
|---|---|---|
| **18 langues** : `de_DE en_GB en_US es_419 es_AR es_CL es_CO es_EC es_ES es_MX es_VE fr_BE fr_CA fr_FR it_IT pl_PL pt_BR pt_PT`. Langues de base traduites : fr_FR, en_GB, de_DE, es_ES, it_IT, pl_PL, pt_BR ; les variantes sont des copies générées par `sync-locale-variants.sh`. | GLPI ne se replie pas d'une variante (es_MX) vers sa langue de base (es_ES) : sans copie, l'utilisateur voit la langue de l'instance. | auto : charte (fichiers présents) ; CI du plugin : `sync-locale-variants.sh --check` |
| Chaque langue de base traduit **chaque** chaîne ; le `.pot` est versionné et régénéré par `vendor/bin/extract-locales` (glpi-project/tools). | Une chaîne non traduite s'affiche dans la langue du code source. | CI du plugin : job « Traductions complètes » |
| Toute chaîne affichée passe par `__()`, `_n()`, `_x()` avec le domaine du plugin ; jamais de concaténation de phrases, `sprintf()` avec `%s`. | Les traducteurs voient la phrase entière ; l'ordre des mots change selon la langue. | revue |
| Une traduction n'ajoute rien d'actif (balise, URL, JavaScript, `##…##`). | Les chaînes traduites sont souvent affichées sans échappement. | auto : traductions |
| **Langue des msgid : anglais pour tout nouveau plugin** (voir ci-dessous). Un plugin n'en mélange jamais deux. | Convention du cœur GLPI et des plugins de la marketplace. | revue |

**Décision sur la langue des msgid.** Le cœur de GLPI, ses plugins officiels et les plateformes de
traduction travaillent depuis des chaînes sources en anglais : les traducteurs allemands, italiens
ou polonais lisent l'anglais plus souvent que le français, une chaîne du cœur (`__('Save')`) se
réutilise telle quelle, et une chaîne non encore traduite s'affiche en anglais, compris de tous.
GRC Manager suit déjà cette convention. AssetSign (~1 500 chaînes), Configuration GLPI Auto (~1 200)
et Inventaire Docker (~400) ont des msgid en français : **aucune migration imposée**. Leurs 18
langues sont complètes et vérifiées par la CI, donc l'utilisateur ne voit aucune différence ; le
seul gain viendrait des traducteurs extérieurs. Une migration coûterait la réécriture de toutes les
chaînes, de toutes les traductions et des tests qui comparent des libellés. L'ouverture à Weblate
(section 2 bis) ne l'impose pas non plus : Weblate accepte une langue source française, et chaque
traducteur peut y afficher la traduction anglaise en « langue secondaire » à côté de la source.
Si les retours des traducteurs montrent que la source française les gêne, la migration est engagée
plugin par plugin, en commençant par Inventaire Docker (plugin jeune, ~400 chaînes), idéalement
avant sa version 1.0.0. Le plan (script de correspondance msgid français vers anglais appliqué au
code, aux Twig et aux `.po`) est décrit dans l'issue « langue des msgid » de chaque plugin concerné.

## 2 bis. Traductions collaboratives (Weblate)

Les plugins seront ouverts aux traducteurs sur **Hosted Weblate**, offre « Libre » (gratuite pour
les projets libres), dès que le compte du projet est créé. Règles, applicables dès maintenant :

| Règle | Raison | Contrôle |
|---|---|---|
| **Source unique : le `.pot`**, régénéré en CI depuis le code (`vendor/bin/extract-locales`) et versionné ; le job « Traductions complètes » échoue si le `.pot` versionné n'est pas à jour. Weblate lit le `.pot` et les `.po` du dépôt, jamais une copie. | Les traducteurs travaillent sur les chaînes réellement affichées, sans dérive. | CI du plugin |
| **Weblate propose, la CI dispose** : Weblate pousse sur une branche et ouvre une **PR** (jamais d'écriture directe sur la branche principale) ; la PR passe la CI comme toute autre, avec son fragment de CHANGELOG. | Une traduction est une contribution comme une autre : relue et contrôlée. | protection de branche |
| Le **contrôle de complétude** reste (chaque langue de base traduit chaque chaîne), ainsi que le contrôle « traductions sans contenu actif » et `sync-locale-variants.sh` : Weblate ne gère que les langues de base, les variantes restent des copies générées. | Une contribution partielle ou piégée ne passe pas. | CI du plugin ; auto : traductions |
| Les traductions générées par IA sont la **base de départ** : publiées complètes, puis corrigées par les contributeurs dans Weblate (une chaîne corrigée y est marquée relue). | Toutes les langues utilisables dès la première version, qualité améliorée par ceux qui la parlent. | revue |
| Chaque chaîne nouvelle arrive traduite dans la PR qui l'ajoute ; Weblate sert à corriger et à ajouter des langues, pas à combler un manque. | Pas de version publiée avec des trous. | CI du plugin |

Une fois le projet Weblate créé, chaque README reçoit une ligne, dans sa section Documentation ou
Contribuer : « Contributions de traduction bienvenues sur Hosted Weblate : <adresse du projet> »
(README.en.md : « Translation contributions are welcome on Hosted Weblate: <project URL> »).
L'adresse n'est ajoutée qu'une fois le projet réellement créé.

## 3. Sécurité

| Règle | Raison | Contrôle |
|---|---|---|
| Workflow commun `security.yml` à la **dernière étiquette** de glpi-plugin-security, job obligatoire dans la protection de branche. | Les mêmes contrôles partout, mis à jour ensemble. | auto : audit hebdomadaire de glpi-plugin-security |
| Droit vérifié dans chaque point d'entrée (`front/`, `ajax/`) : `Session::checkRight()`, `->check($id, READ)` ; droit sur l'**enregistrement** (`$item->can()`), jamais le seul droit global ; entité lue dans la requête validée par `Session::haveAccessToEntity()`. | Un utilisateur d'une entité ne lit ni ne modifie celles des autres. | auto : Semgrep communes ; `check-entrypoints-auth.sh` (security.yml, v1.8.0) |
| **Matrice d'accès** de bout en bout (`tests/security/access-matrix.sh`) : chaque page exercée par un profil délégué, ou justifiée dans `not-covered.txt`. | Un écran ajouté sans test d'accès fait échouer la CI. | auto : `check-security-matrix-coverage.sh` (security.yml, v1.8.0) |
| Contenu d'un onglet : `displayTabContentForItem()` contrôle lui-même le droit. Chaque droit du plugin s'attribue depuis l'onglet du plugin sur les profils. | `ajax/common.tabs.php` ne consulte pas `getTabNameForItem()`. | auto : contrôles dans un vrai GLPI |
| Affichage par **Twig uniquement**, sans `\|raw` sur une donnée non purifiée ; test XSS (`tests/security/xss-check.sh`). | Échappement automatique. | auto : Semgrep `glpi-twig-raw-output` ; CI du plugin : marketplace (cliquet HTML en PHP), xss-check |
| **Pas de SQL brut** hors installation et migrations : `$DB->request()`, `insert()`, `update()`, `delete()`. | Requêtes préparées ; exigence de la marketplace. | auto : `check-marketplace-readiness.php` (security.yml, v1.8.0) |
| Formulaires en POST (jeton CSRF de GLPI 11 envoyé par les formulaires du cœur) ; aucune action qui modifie en GET. | Protection CSRF du cœur, centrale : jeton sous GLPI 11, en-têtes `Origin` et `Sec-Fetch-Site` sous GLPI 12. Le hook `csrf_compliant`, ignoré depuis GLPI 11.0, ne se déclare plus. | revue |
| Fichier déposé : taille, type MIME réel et extension vérifiés, stocké par `Document` du cœur ; test `upload-check.sh` dès qu'un plugin accepte un dépôt. | Pas de fichier exécutable ni d'image piégée. | revue ; CI du plugin |
| **Appels HTTP sortants** par le client de GLPI seulement (`src/Compat/Http.php` : `Toolbox::getGuzzleClient()` en GLPI 11, `Glpi\Toolbox\HttpClient` en GLPI 12), avec un **contexte** (classe du plugin) qu'un administrateur peut ajouter à `GLPI_SERVERSIDE_URL_ALLOWED_PRIVATE_NETWORKS_CONTEXTS`, sans suivre les redirections. Jamais `curl_*` ni `file_get_contents()` sur une URL. | Proxy de GLPI respecté, réseaux privés fermés par défaut (SSRF), clé d'API jamais renvoyée vers un autre serveur. | revue |
| Secrets (clés d'API, mots de passe) chiffrés par `GLPIKey`, jamais affichés en clair après saisie. | Une sauvegarde de base ne livre pas les accès. | revue |
| Cible de notification du plugin ≥ 1000 ; document généré non récursif ; désinstallation sans reste dans les tables du cœur. | Défauts relevés par les revues de la marketplace. | auto : contrôles dans un vrai GLPI |

## 4. Structure

```
setup.php  hook.php            déclaration et hooks ; installation, mises à jour, désinstallation
src/                           classes PSR-4, espace de noms GlpiPlugin\<Clé>\ (dossier plat)
src/Compat/                    différences GLPI 11 / 12 (Http.php...), un seul endroit
src/PluginVersion.php          composant commun « Version du plugin » (section 9 bis)
src/Install/                   installateur, migrations versionnées, sauvegarde des données (section 9 ter)
src/Console/                   commandes console plugins:<clé>:* (sauvegarde, restauration)
front/  ajax/                  points d'entrée minces : droit, lecture de la requête, rendu Twig
templates/                     Twig ; partiels préfixés « _ » (_page_help, _badge, _section_nav)
public/css/<clé>.css           classes bg-X-subtle / text-X-emphasis des couleurs nommées (section 8)
locales/                       <clé>.pot et les 18 .po (+ .mo générés)
tests/Unit  tests/Integration  tests/security
tools/HEADER                   en-tête de licence
.github/workflows  .github/scripts
```

- Nouveau code dans `src/` (pas de `inc/*.class.php` ni de `src/GlpiPlugin/<Clé>/`) : c'est
  l'autochargement natif de GLPI 11 pour `GlpiPlugin\<Clé>\`. Les plugins existants migrent
  `inc/` au fil des modifications. *revue*
- Toute table est créée et migrée par l'installateur avec `Migration`, et supprimée par la
  désinstallation, avec tout ce que le plugin a écrit dans le cœur (droits, configuration,
  notifications, liens). *auto : désinstallation*
- À la première installation, le profil Super-Admin et le profil actif de la personne qui installe
  reçoivent tous les droits du plugin (`src/Install/InitialRights.php`) : le menu est visible dès
  l'activation, sans passer par Administration > Profils. Les autres profils restent sans droit ;
  une mise à jour ne modifie jamais un droit déjà réglé. *revue*
- `vendor/` n'est pas versionné : l'archive de release l'installe (`composer install --no-dev`).
  L'archive ne contient aucun fichier de développement. *auto : archive*

## 5. Logique et principes

- **Lecture seule vers les systèmes extérieurs** (Portainer, WUD, Harbor, Jira, NVD, HIBP...) :
  le plugin lit, il ne redéploie, ne supprime, ne ferme rien chez eux. Comptes aux droits minimaux.
- **Rien ne change tout seul dans GLPI** : jamais de changement automatique de statut, de priorité,
  d'affectation ou de droit. Le plugin **propose** (ticket proposé, alerte, action suggérée) et un
  humain valide. Un objet disparu de la source est marqué « retiré », pas supprimé.
- **Imports idempotents avec aperçu** : relancer un import ne crée pas de doublon (clé de la source
  conservée) ; un aperçu montre ce qui sera créé ou modifié avant d'écrire ; un journal garde le
  résultat.
- **Entités respectées** : tout objet est créé dans l'entité de sa source ou celle choisie ;
  visibilité par `can()`.
- **Aucun appel sortant sans réglage explicite** d'un administrateur. Seule exception : la lecture
  de la dernière version publiée sur GitHub (section 9 bis), activée par défaut et désactivable.

*Contrôle : revue (et principes rappelés dans la section « Principes » du README).*

## 6. Langage et compatibilité

- **GLPI 11 et 12** (`min 11.0.0`, `max 12.99.99`) ; **PHP 8.2 à 8.5** pour GLPI 11, 8.3 à 8.5
  pour GLPI 12 ; `declare(strict_types=1);` dans les nouveaux fichiers. *CI du plugin : job
  « php-compat » (chargement des classes sur chaque PHP) et installation réelle sur GLPI 12.*
- Différence entre versions de GLPI : un seul point, `src/Compat/`, testé sur les deux. *revue*
- Code, noms de classes et commentaires techniques en anglais ou en français, mais homogènes dans un
  fichier ; textes d'interface traduits (section 2).

## 7. Qualité et CI

Jobs attendus dans la CI de chaque plugin (en plus de `security.yml`) : CI officielle GLPI
(matrice), installation réelle GLPI 12, php-compat, **PHPStan niveau 6** (configurations GLPI 11 et
12), style (**PHP-CS-Fixer** avec `@PSR12`, lignes de 120 caractères au plus), **PHPUnit** unitaire
et intégration, traductions complètes, et une entrée de CHANGELOG (fragment `changes/unreleased/`) dans chaque PR. Les points d'entrée, la
matrice d'accès et les exigences marketplace (SQL brut, Twig) sont vérifiés par `security.yml`. PHPCS reste admis là où il est déjà en place. Un niveau PHPStan ne baisse
jamais : un faux positif s'ignore ligne par ligne avec sa raison. **Analyse SonarQube Cloud** : job `sonar` de `ci.yml` qui
appelle le workflow commun de glpi-plugin-security (épinglé par SHA ou étiquette) après les tests
d'intégration (`needs:`) : tests unitaires avec pcov lancés par le workflow commun, et rapports
clover des tests d'intégration lancés dans le conteneur GLPI avec pcov (`pecl install pcov`,
`--coverage-clover`, `docker cp`, artefact `coverage-integration-*`, entrées `coverage-artifacts`
et `coverage-source-root`), comme le job `integration` du modèle. Sans ces rapports, tout le code
qui a besoin de GLPI compte comme non couvert. `sonar-project.properties` à la racine
(clé `parime_<dépôt>`, organisation, sources `src`, exclusions, tests, version de PHP), secret
`SONAR_TOKEN` du dépôt transmis par l'appel, analyse automatique désactivée dans le projet
SonarQube Cloud, et badges (barrière qualité, couverture, fiabilité, sécurité, maintenabilité) en
tête du README. Sans jeton, le job passe sans analyse. *auto : CI du plugin*

**Indicateurs de qualité** (parime/glpi-plugin-security#62) :

- **Cliquet de couverture** : `.github/coverage-baseline.txt` contient la couverture globale des
  lignes (tests unitaires et d'intégration fusionnés), en %. Le job `sonar` échoue si une PR la fait
  passer plus de 0,5 point sous ce seuil. Le seuil ne fait que monter : on le relève à la valeur
  proposée par l'avis « Cliquet de couverture » dès que la couverture le dépasse d'un point, et une
  PR ne peut pas l'abaisser. Valeur initiale : celle que donne le premier passage du job.
- **OpenSSF Scorecard** : `.github/workflows/scorecard.yml`, copie telle quelle de celui de
  glpi-plugin-security (le score et le badge exigent que le workflow soit dans le dépôt noté).
- **Rapport qualité des versions** : `release.yml` appelle le workflow commun `quality-report.yml`
  après la création de la release (voir section 11).

*auto : avertissements de `check-quality-setup.py` et audit hebdomadaire (glpi-plugin-security)*

## 8. Interface et visuel

- Composants de GLPI (Tabler/Bootstrap) ; icônes **Tabler** (`ti ti-*`) uniquement, pas de Font
  Awesome ; aucune couleur ni style en ligne quand une classe existe.
- **Badges** de statut avec icône et couleur constantes d'un plugin à l'autre (partiel
  `_badge.html.twig`) :

  | Sens | Classe | Exemple |
  |---|---|---|
  | conforme, terminé, à jour | `bg-green-lt` | `ti-circle-check` |
  | à surveiller, bientôt échu | `bg-orange-lt` | `ti-alert-triangle` |
  | en retard, critique, refusé | `bg-red-lt` | `ti-alert-octagon` |
  | en cours, information | `bg-info-subtle text-info-emphasis` | `ti-loader` |
  | neutre, retiré, sans objet | `bg-secondary-subtle text-secondary-emphasis` | `ti-circle-dashed` |

  `bg-blue-lt` et `bg-secondary-lt` n'atteignent pas le contraste WCAG AA (axe-core, parcours
  commun des pages) : bleu et gris passent par les classes de thème `-subtle`/`-emphasis`.

- **Classes `*-subtle` et `*-emphasis` des couleurs nommées** : GLPI et Tabler ne définissent
  `bg-X-subtle`, `text-X-emphasis` et `border-X-subtle` que pour les couleurs de thème (`primary`,
  `secondary`, `success`, `info`, `warning`, `danger`, `light`, `dark`). Pour les couleurs nommées
  de Tabler (`blue`, `azure`, `indigo`, `purple`, `pink`, `red`, `orange`, `yellow`, `lime`,
  `green`, `teal`, `cyan`), elles n'existent pas et le badge s'affiche **sans fond**. Chaque plugin
  embarque donc la feuille commune `public/css/<clé>.css` (copie de celle du modèle, mêmes teintes
  partout, variante sombre sous `[data-bs-theme="dark"]`, repli sur `--tblr-X-*` si Tabler les
  fournit un jour), chargée sur toutes les pages par
  `$PLUGIN_HOOKS[Hooks::ADD_CSS]['<clé>'] = ['css/<clé>.css'];` dans `setup.php`, et le test
  `tests/Unit/SubtleColorClassesTest.php`. Ce test échoue si le code (Twig, PHP, JS) utilise une
  classe de ce type que ni Tabler ni la feuille ne définissent, écrite en clair
  (`bg-orange-subtle`) ou construite depuis un nom de couleur (`bg-{{ color }}-subtle` avec
  `'color' => 'orange'` côté PHP). Le plugin qui n'utilise encore aucune couleur nommée garde le
  test, qui protège l'avenir. Les classes `bg-X-lt` du tableau ci-dessus existent pour toutes les
  couleurs et ne demandent rien. *auto : PHPUnit du plugin*
- **Encadré d'aide** en tête de chaque page d'usage (partiel `_page_help.html.twig`) : « À quoi
  sert cette page ? », ce qui est attendu de l'utilisateur, référence éventuelle ; repliable,
  choix mémorisé.
- Page d'usage : titre, encadré d'aide, onglets de rubrique (`_section_nav.html.twig`) si la page
  regroupe plusieurs écrans, puis le contenu ; état vide qui dit quoi faire ensuite.
- Formulaires par les macros du cœur (`components/form/fields_macros.html.twig`), aide visible
  sous le champ (`form-hint`) plutôt que cachée derrière un « ? ».
- Testé dans le navigateur comme un utilisateur non technique : libellés, liens, guidage.

*Contrôle : revue (captures dans la PR pour tout écran nouveau ou modifié).* Exemple complet dans
`templates/` de ce modèle.

## 9. Menus et réglages

- **Tous les réglages dans la page de configuration du plugin** (`Hooks::CONFIG_PAGE`, ouverte
  depuis Configuration > Plugins), organisée en **onglets**. Pas de réglage ailleurs. Accès :
  droit `config` de GLPI (ou droit de configuration propre au plugin).
- **L'encadré « Version du plugin » est le premier bloc affiché** de la page de configuration, tout
  en haut de son premier onglet : seuls l'encadré « À quoi sert cette page ? » et la barre
  d'onglets le précèdent (détail en section 9 bis).
- **Liste de démarrage** (composant commun « Assistant de première configuration », section 9 quater) :
  chaque étape d'une liste de démarrage (ou de mise en service) a un
  **bouton direct vers son écran** et indique le **chemin complet du menu** pour y revenir
  (par exemple « Configuration > Plugins > Mon plugin > Connexions »), jamais seulement « dans le
  menu du plugin ».
- **Une seule entrée de menu d'usage au plus** (`Hooks::MENU_TOADD`), dans le secteur natif qui
  convient (Parc, Assistance, Outils...), avec onglets ou sous-pages pour ses écrans. Pas d'entrée
  dans Configuration ou Administration pour des réglages, ni de secteur de menu propre. Exception :
  un plugin dont l'usage même est de configurer GLPI (Configuration GLPI Auto) a sa seule entrée
  dans Configuration, et elle mène à sa page de configuration.
- **Exception « outil métier complet »** : un plugin qui est une application métier à part entière
  (plusieurs modules d'usage pour des publics différents, comme GRC Manager) peut avoir **son propre
  secteur de menu**, qui regroupe ses écrans d'usage. Ses réglages restent dans sa page de
  configuration, et il n'ajoute pas d'autre entrée dans les secteurs natifs sans justification. Il
  le déclare dans le fichier d'exceptions des contrôles de sécurité par la ligne
  `menus-secteur-metier : <justification>` ; le contrôle « menus » compte alors ce secteur comme
  une seule entrée.
- Les objets natifs de GLPI (ordinateurs, applications, tickets) reçoivent des **onglets**, pas de
  nouveau menu.
- Toute adresse retirée redirige vers la nouvelle (favoris des utilisateurs).

*Contrôle : auto, contrôle « menus » des contrôles dans un vrai GLPI (bloquant au-delà d'une entrée) ;
revue pour les réglages.*

## 9 bis. Version du plugin (obligatoire)

Chaque plugin affiche, comme **premier bloc** de sa page de configuration, tout en haut de son
premier onglet (en général **Général**), l'encadré
« Version du plugin » : version installée, dernière release publiée sur GitHub et un badge parmi
trois, pour voir d'un coup d'œil si une mise à jour existe. Composant commun du modèle, repris tel
quel (seuls la clé du plugin et le dépôt changent) :

| Règle | Raison | Contrôle |
|---|---|---|
| Encadré `templates/_plugin_version.html.twig`, **premier bloc** du premier onglet de la page de configuration (seuls l'aide de page et la barre d'onglets le précèdent ; ni titre, ni champ, ni alerte, ni liste de démarrage avant lui), alimenté par `(new PluginVersion('<clé>', 'parime/<dépôt>', PLUGIN_<CLÉ>_VERSION))->status($activée)` (`src/PluginVersion.php`). Jamais dans un menu d'exploitation ni sur une autre page. | Une information de réglage, vue en premier et au même endroit dans tous les plugins. | auto : écarts `config-version` (présence) et `config-version-premier` (position) du contrôle d'ergonomie de glpi-plugin-security (v1.11.3) |
| Trois badges : **« À jour »** (vert, `ti-circle-check`), **« Mise à jour disponible : vX.Y.Z »** (orange, `ti-alert-triangle`, liens vers les notes de version et l'archive), **« Dernière version inconnue »** (gris, `ti-circle-dashed`) **avec la raison** (vérification désactivée, pas d'accès à GitHub, limite atteinte, délai dépassé, aucune release, réponse illisible) et la date de la dernière vérification réussie. Une version installée plus récente que la release (version de développement) est « À jour ». | L'utilisateur sait toujours s'il est à jour, ou pourquoi on ne peut pas le lui dire. | auto : `tests/Unit/PluginVersionTest.php` |
| Lecture **côté serveur** de `https://api.github.com/repos/parime/<dépôt>/releases/latest` (hors pre-release), par le client HTTP de GLPI (`src/Compat/Http.php`, proxy respecté), délai total de **3 s**, sans redirection. | Le navigateur de l'utilisateur ne contacte pas GitHub ; la page n'est jamais bloquée. | revue ; auto : PHPUnit (délai) |
| **Cache de 12 h** dans `$GLPI_CACHE` (aucune écriture en base, donc aucune ligne d'historique de configuration), en-tête **`If-None-Match`** (ETag : une réponse 304 ne consomme pas la limite de 60 requêtes par heure de l'API sans authentification), nouvel essai **une heure** après un échec, **dernier résultat réussi réutilisé** pendant 7 jours en cas d'échec. | Ne pas épuiser la limite de GitHub, ne pas faire attendre chaque affichage. | auto : PHPUnit (cache, ETag, échecs) |
| **Aucune donnée envoyée** hormis la requête elle-même : ni identifiant d'instance, ni jeton, ni version de GLPI. Liens affichés seulement s'ils pointent vers `https://github.com/`. | Vie privée de l'instance ; pas de lien piégé si la réponse est altérée. | auto : PHPUnit |
| Réglage **« Vérifier les nouvelles versions sur GitHub »** (activé par défaut, `version_check`) dans l'onglet Général, pour les instances sans accès à Internet ; désactivé, aucun appel n'est fait. L'entrée de cache est retirée à la désinstallation (`PluginVersion::uninstall('<clé>')`). | Seule lecture sortante activée par défaut, explicitement désactivable (section 5). | auto : PHPUnit (aucun appel désactivé) ; revue |

Un plugin qui a déjà son propre encadré (GRC, AssetSign, Configuration GLPI Auto) le remplace par
ce composant ; un plugin dont la configuration n'est pas un `Config` du cœur passe simplement
l'état de son réglage à `status()`.

## 9 ter. Sauvegarde des données (composant commun)

Tout plugin qui possède des données (tables, réglages, droits) les sauvegarde avant de les
modifier ou de les supprimer : une désinstallation par erreur ou une migration ratée ne doit
jamais coûter les données d'une instance. Composant commun du modèle (#37), repris tel quel : le
plugin ne déclare que ce qu'il possède.

| Règle | Raison | Contrôle |
|---|---|---|
| Composant `src/Install/Backup.php` (avec `BackupFile.php`, `BackupRestore.php`, `BackupException.php`) et commandes `src/Console/Backup*Command.php` ; le plugin déclare ses tables (`TABLES`), ses contextes de configuration (`CONFIG_CONTEXTS`), ses droits (`RIGHTS`) et ses tâches automatiques (`src/Install/CronTasks.php`, `TASKS`). Le composant refuse une table, un contexte, une colonne ou une tâche qui n'appartient pas au plugin. | Une seule implémentation relue et testée, au lieu d'une par plugin. | revue ; auto : PHPUnit du plugin |
| **Avant la désinstallation**, export complet ; s'il échoue, la désinstallation s'arrête **avant toute suppression** (exception : le cœur ignore la valeur renvoyée par `plugin_<clé>_uninstall()`) et les tâches automatiques, retirées par le cœur avant l'appel, sont réenregistrées (`CronTasks::restoreAfterRefusedUninstall()`, sans masquer le refus). | Une désinstallation ne perd jamais de données sans copie ; un plugin resté installé garde ses tâches. | auto : PHPUnit (unitaire et intégration) |
| **Avant chaque migration**, au début de `plugin_<clé>_install()`, copie `pre-update-<version cible>` si le plugin a des données ; une copie existante n'est **jamais écrasée** (après un échec, elle garde l'état d'avant la première tentative) ; si elle échoue, l'installation renvoie `false` et la migration n'est pas lancée. L'en-tête porte la **version des données** (celle d'avant la mise à jour, gardée par le composant dans le réglage `data_version` du contexte `plugin:<clé>:backup`, le cœur inscrivant la nouvelle version dans `glpi_plugins` avant la migration) et la version cible (`target`), affichées toutes deux par `backup:list` et la simulation. | Retour arrière possible après une migration ratée, même relancée plusieurs fois ; l'exploitant voit de quelle version sont les données. | auto : PHPUnit (unitaire et intégration) |
| Fichiers sous `GLPI_PLUGIN_DOC_DIR/<clé>/backups` (`files/_plugins`, **hors de la racine web**), dossier 0700, fichiers 0600, écrits dans un fichier temporaire renommé à la fin. **Aucune page** ne les liste ni ne les sert : lecture, restauration et retour arrière en **console** seulement (`plugins:<clé>:backup:list`, `create`, `restore`, `rollback`). | Une sauvegarde contient toutes les données du plugin : elle ne se télécharge pas depuis le navigateur. | revue |
| Fichiers **signés** (HMAC-SHA256 avec la clé de chiffrement de GLPI) ; un fichier modifié, tronqué, venu d'une autre instance ou d'un autre plugin est refusé avant toute écriture ; le nom passé en console est un nom de fichier du dossier, jamais un chemin ; la structure rejouée ne peut créer que la table déclarée attendue. | Un fichier déposé dans le dossier ne devient pas une injection SQL ni une lecture de fichier arbitraire. | auto : PHPUnit |
| **Aucun secret en clair** : les champs et réglages chiffrés par `GLPIKey` (hooks `secured_fields`, `secured_configs`) sont copiés chiffrés ; une colonne ou un réglage au nom de secret (mot de passe, jeton, clé d'API...) non déclaré chiffré n'est pas copié, sauf une colonne déclarée sans secret dans `NOT_SECRET_COLUMNS` (« table.colonne » d'une table du plugin : nom d'un secret, nombre de jetons, date d'utilisation). À la restauration, un réglage chiffré est déchiffré en mémoire puis rechiffré par `Config` du cœur. | Une sauvegarde volée ne livre aucun accès. | auto : PHPUnit (intégration) ; Semgrep `glpi-decrypted-secret-written-to-file` |
| **Restauration simulée d'abord** (sans `--apply`, rien n'est écrit) ; avec `--apply`, l'état remplacé est sauvegardé (`pre-restore-…`), puis tables, réglages (`Config`) et droits (`ProfileRight`) sont remis. Données plus anciennes que le code (d'après la version des données, y compris pour une copie d'avant migration ; version inconnue d'une ancienne copie : « à mettre à jour ») : le plugin repasse « à mettre à jour » pour rejouer la migration ; plus récentes : refus. | Rien d'irréversible sans voir ce qui sera remplacé ; pas de données d'une version future sous un code ancien. | auto : PHPUnit (intégration) |
| Le cœur d'abord : lecture par `$DB->request()`, réglages par `Config`, droits par `ProfileRight`, état par `Plugin`, clé par `GLPIKey`, dossier par `GLPI_PLUGIN_DOC_DIR`. Seul SQL brut : `SHOW CREATE TABLE` et la recréation de la table, dans des fonctions d'installation (`*Table*`). | Pas de doublon du cœur, exigence marketplace « pas de SQL brut ». | auto : `check-marketplace-readiness.php` |

Les sauvegardes ne sont jamais supprimées automatiquement (ni à la désinstallation) ; l'exploitant
retire celles qui ne servent plus. Mode d'emploi : section « Sauvegarde des données » du README.

## 9 quater. Assistant de première configuration (composant commun)

Un administrateur qui vient d'installer un plugin doit voir tout de suite ce qu'il reste à régler,
et où. Composant commun du modèle (#37), repris tel quel : le plugin ne déclare que ses étapes.

| Règle | Raison | Contrôle |
|---|---|---|
| Composant `src/SetupWizard.php`, page `front/setup.php` (rangée dans Configuration > Plugins) et gabarit `templates/setup.html.twig`. Le plugin déclare ses étapes dans `SetupWizard::forPlugin()` : clé, titre, explication, calcul de l'état (**Fait**, **À faire**, **Facultatif**), lien vers l'écran du réglage, **chemin complet du menu**, droit éventuel pour voir l'étape. | Une seule implémentation relue et testée ; la règle « Liste de démarrage » de la section 9 appliquée partout de la même façon. | revue ; auto : PHPUnit du plugin |
| L'assistant **ne modifie aucun réglage** : il calcule l'état de chaque étape à partir des réglages et ne garde que son propre état (étapes passées, assistant terminé) dans la configuration du cœur, retiré à la désinstallation (`SetupWizard::uninstall()`). | Un réglage ne se fait qu'à son écran, avec ses contrôles ; « Passer » ou « Terminer » ne change rien au plugin. | auto : PHPUnit (intégration) |
| **Droits** : la page exige le droit de configuration de GLPI (`Session::checkRight('config', UPDATE)`), comme la page de configuration ; une étape qui demande un autre droit (profils...) n'est affichée qu'avec lui. Actions « Passer », « Ne plus passer », « Terminer », « Rouvrir » en **POST avec le jeton CSRF** ; une étape ou une action inconnue est refusée. | Aucun contournement des droits ; aucune action en GET. | auto : `check-entrypoints-auth.sh` ; PHPUnit |
| Lien d'étape : une adresse de GLPI (`/…`), jamais extérieure ; affichage Twig échappé, sans `\|raw`. | Pas de redirection ni d'injection par une étape mal déclarée. | auto : PHPUnit ; Semgrep `glpi-twig-raw-output` |
| **Retour** : un lien d'étape vers la configuration porte `wizard=1` (et l'onglet, `tab=`) ; la page de configuration affiche alors « Retour à l'assistant de configuration ». Sans ce paramètre, elle affiche l'avancement et « Ouvrir l'assistant de configuration », juste après l'encadré « Version du plugin ». | L'administrateur va du réglage à l'assistant sans chercher le chemin. | auto : contrôle d'ergonomie (`config-version-premier`) ; revue |

## 10. Documentation

| Fichier | Contenu | Contrôle |
|---|---|---|
| `README.md` (français) et `README.en.md` (anglais) | Présentation, Principes, Compatibilité, Installation, Utilisation, Documentation, Réutilisation et citation, Licence ; lien vers cette charte | auto : charte (fichiers, réutilisation, lien) |
| `CHANGELOG.md` | [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), section `## [Unreleased]` ; SemVer. Une entrée par PR, **en fragment** `changes/unreleased/<issue>-<sujet>.md` (jamais `CHANGELOG.md` directement : deux PR ouvertes se conflictaient), rangée sous la version à la publication par `tools/build_changelog.py`, script commun copié du modèle | auto : charte ; contrôle commun `changelog` ; CI du plugin |
| `AGENTS.md` | Attribution, règles de contribution, lien vers cette charte | auto : charte |
| `SECURITY.md`, `NOTICE`, `CITATION.cff` | Signalement privé ; titulaire ; citation | auto : charte |
| `ROADMAP.md`, `ARCHITECTURE.md`, guide utilisateur (`USER_GUIDE.md` ou `docs/`) | Conseillés dès que le plugin dépasse quelques écrans | revue |

### Badges du README (même jeu, même ordre, dans tous les dépôts)

Une seule ligne de badges, juste sous le titre de `README.md` et `README.en.md`, dans cet ordre.
Un badge n'y figure que s'il renseigne un visiteur ou un administrateur GLPI qui choisit un plugin.

| Ordre | Badge | Pourquoi |
|---|---|---|
| 1 | Licence (GPLv3, shields.io) | Conditions de réutilisation, premier critère d'adoption en entreprise. |
| 2 | PHP minimal (8.2+), plugins seulement | Dit tout de suite si le serveur GLPI peut l'exécuter. |
| 3 | GLPI (11 \| 12), plugins seulement | Versions de GLPI prises en charge, critère de compatibilité direct. |
| 4 | CI (statut du workflow principal sur la branche par défaut) | Montre que les tests passent aujourd'hui, pas seulement à la dernière version. |
| 5 | Version (dernière release GitHub) | Activité du projet et numéro à installer ; omis tant qu'il n'y a aucune release. |
| 6 | Téléchargements (total des releases), plugins publiés | Indice d'usage réel ; omis sans archive publiée. |
| 7 | Niveau PHPStan (`PHPStan-niveau%206` ; `level` dans `README.en.md`), dès qu'une configuration `phpstan.neon(.dist)` existe | Rigueur de l'analyse statique ; doit afficher le niveau de la configuration. |
| 8 | Barrière qualité SonarQube Cloud | Verdict global sur le nouveau code, mis à jour à chaque analyse. |
| 9 | Couverture SonarQube Cloud | Part du code exercée par les tests (pcov). |
| 10 | Sécurité SonarQube Cloud | Note des vulnérabilités détectées, critère clé pour un outil d'administration. |
| 11 | Fiabilité SonarQube Cloud | Note des bogues détectés. |
| 12 | Maintenabilité SonarQube Cloud | Dette technique, indice de pérennité du plugin. |
| 13 | OpenSSF Scorecard | Score des bonnes pratiques de sécurité du dépôt (branches protégées, actions épinglées, revue). |

Retirés : badges redondants (deux versions, deux licences), décoratifs ou toujours identiques
(« made with », « PRs welcome »), cassés (release absente, badge Weblate : un lien texte vers le
projet Weblate, dans la section des traductions, suffit). À ajouter quand elle existe : lien
vers la fiche du plugin dans le marketplace GLPI. Un dépôt qui n'est pas
un plugin omet PHP, GLPI et les téléchargements et garde l'ordre des autres. *auto : avertissement
de `check-readme-badges.py` (glpi-plugin-security)*

## 11. Publication

- Version dans `setup.php` (`PLUGIN_<CLÉ>_VERSION`) ; sa modification fusionnée dans la branche
  principale crée l'étiquette (`auto-tag.yml`), qui lance `release.yml` : archive `git archive` +
  `composer install --no-dev`, publication GitHub, PR de mise à jour du catalogue `<clé>.xml` de la
  marketplace avec sa ligne de CHANGELOG. Copier ces workflows depuis le plugin le plus récent.
- **Rapport qualité** joint à chaque release : job `quality-report` de `release.yml` (`needs:` le
  job qui crée la release ; permissions `contents: write`, `actions: read`, `checks: read`) qui
  appelle `parime/glpi-plugin-security/.github/workflows/quality-report.yml` : couverture, notes
  SonarQube Cloud, niveau PHPStan, nombre de tests, score OpenSSF Scorecard et état des contrôles
  du commit publié, en pièce jointe et à la fin des notes de version.
- Description longue du catalogue `<clé>.xml`, en français et en anglais : sections en Markdown
  sans indentation, puis, juste avant la fin, une section **« Avec nos autres plugins »** (« With
  our other plugins »). Une ligne par plugin de la famille, avec son nom affiché dans son propre
  XML, qui dit ce que les deux plugins font **réellement** ensemble, vérifié dans le code des deux
  (`Plugin::isPluginActive()`, classes, tables ou réglages lus de l'autre). Sans intégration, une
  ligne courte et vraie qui dit à quoi sert l'autre plugin en complément ; jamais de fonction
  absente promise. Exemple :

  ```markdown
  **Avec nos autres plugins**

  - GRC Manager : constats repris comme preuves ISO 27001.
  - Configuration GLPI Auto : connexions déclarées et testées depuis son assistant.
  - FinOps : les coûts du cloud et de la virtualisation rattachés aux actifs de GLPI.
  ```

  Pas de phrase « Logiciel libre (GPL), auto-hébergé », ni de nombre de langues, ni « sans
  abonnement » : la licence est dans `<license>`, les langues dans `<langs>`, et ces phrases
  n'apprennent rien au lecteur.
- Chaque lot fini et testé part en version, sans attendre (GRC : `dev` puis `main`, puis `main`
  ramené dans `dev` par un merge commit).
- `main` et `dev` (quand elle existe) sont protégées contre la suppression et le force push
  (`scripts/protect-branches.sh` de glpi-plugin-security) : sans cela, la fusion d'une PR `main`
  vers `dev` supprime `main` et plus rien ne peut être publié (cas réel : glpi-finops). Contrôle :
  audit hebdomadaire de glpi-plugin-security.

## 12. Commits, PR et issues

- Commits et titres de PR : préfixe Conventional Commits (`feat`, `fix`, `docs`, `chore`, `ci`,
  `style`, `test`, `refactor`) puis description **en français** ; corps qui dit pourquoi.
- PR en français, liée à son issue, avec son fragment de CHANGELOG (`changes/unreleased/`) et des
  captures pour l'interface.
- Issues en français : besoin ou constat, proposition, liste de cases à cocher.

## 13. Données et typographie

- **Données fictives** dans les tests, captures et documentation : `example.org`, adresses IP de
  documentation (192.0.2.0/24, 198.51.100.0/24, 203.0.113.0/24), personnes et sociétés inventées.
  *revue*
- **Pas de tiret cadratin** (U+2014) : « : », virgule, parenthèses ou « - ». *auto : typographie*

## Contrôles automatiques et évolution

| Contrôle (glpi-plugin-security) | Règles | Mode |
|---|---|---|
| Règles Semgrep communes | 3 | bloquant |
| Traductions sans contenu actif | 2 | bloquant |
| Aucun tiret cadratin | 13 | bloquant |
| Archive de release sans fichier de développement | 4 | bloquant |
| Workflows GitHub Actions valides | 7 | bloquant |
| Contrôles dans un vrai GLPI (onglets, droits, notifications, désinstallation) | 3, 4 | bloquant |
| Contrôles dans un vrai GLPI : menus | 9 | bloquant (v1.9.0) |
| Charte commune (licence, documentation, langues) | 1, 2, 10 | bloquant (v1.9.0) ; `charter-mode: warning` le temps d'une mise en conformité |

Modifier la charte : PR sur ce dépôt (glpi-plugin-template), avec, si une règle devient
vérifiable, son contrôle dans glpi-plugin-security (cas secbad/secgood) et une issue dans chaque
plugin en écart. Une règle plus stricte arrive en avertissement pour une version, puis en bloquant.

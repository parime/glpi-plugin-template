# Changelog

Toutes les évolutions notables de ce projet sont consignées ici.

Le format suit [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), et ce projet adhère au
[Semantic Versioning](https://semver.org/lang/fr/).

## [Unreleased]

### Ajouté

- **Sauvegarde : version des données, tâches automatiques, colonnes sans secret** (#46, repris de
  parime/glpi-docker-inventory#193 et parime/glpi-iso27001-management#1820) :
  - la copie `pre-update-<version cible>` porte la version des données qu'elle contient (celle
    d'avant la mise à jour) et, à part, la version cible ; `backup:list` et la simulation les
    affichent toutes deux (avant : « 0.23.0 » pour des données en 0.22.2). Le cœur inscrivant la
    nouvelle version dans `glpi_plugins` avant la migration, le composant garde la version des
    données (réglage `data_version` du contexte `plugin:<clé>:backup`) ; l'état après
    restauration suit la version des données, les anciens fichiers gardent la règle « à mettre à
    jour » ;
  - `src/Install/CronTasks.php` : tâches automatiques déclarées une fois, enregistrées à
    l'installation et réenregistrées après une désinstallation refusée (le cœur les retire avant
    d'appeler le plugin) ;
  - `Backup::NOT_SECRET_COLUMNS` : colonnes dont le nom évoque un secret sans en contenir, copiées
    malgré la règle des noms de secrets ;
  - `BackupFile.php` : les deux suppressions du fichier temporaire (créé par la classe, nom
    aléatoire) portent `// nosemgrep` avec leur justification, la règle Semgrep `unlink-use` les
    signalant dès que le fichier est modifié (vu sur parime/Configuration-glpi-auto#597).

- **Composant commun « Sauvegarde des données »** (#37, pour parime/glpi-iso27001-management#1800,
  parime/Configuration-glpi-auto#572 et les autres plugins) : le plugin déclare ses tables, ses
  contextes de configuration et ses droits dans `src/Install/Backup.php`. Export complet sous
  `files/_plugins/<clé>/backups/` avant la désinstallation (rien n'est supprimé s'il échoue),
  copie `pre-update-<version>` avant chaque migration (jamais écrasée après un échec), commandes
  console `plugins:<clé>:backup:list`, `create`, `restore` et `rollback`, simulées sans `--apply`.
  Fichiers signés par la clé de chiffrement de GLPI, hors de la racine web et servis par aucune
  page ; secrets chiffrés gardés chiffrés, secrets en clair jamais copiés. Le cœur est réutilisé
  (`Config`, `ProfileRight`, `Plugin`, `GLPIKey`, `$DB->request()`). Charte, section 9 ter ;
  tests unitaires et d'intégration.
- **Composant commun « Assistant de première configuration »** (#37, pour parime/assetsign-glpi#512,
  parime/glpi-docker-inventory#180 et parime/glpi-finops#128) : le plugin déclare ses étapes
  (titre, explication, état Fait / À faire / Facultatif calculé depuis ses réglages, lien vers le
  réglage, chemin complet du menu, droit éventuel) dans `src/SetupWizard.php`. Page
  `front/setup.php` (Configuration > Plugins, droit de configuration de GLPI), « Passer » et
  « Terminer » en POST avec jeton CSRF, retour depuis la page de configuration (`wizard=1`, onglet
  `tab=`), avancement affiché sous l'encadré de version. L'assistant ne modifie aucun réglage.
  Charte, section 9 quater ; tests unitaires et d'intégration.

### Modifié

- **CI : une PR de documentation seule ne lance plus les jobs lourds** (glpi-plugin-security
  v1.15.6). `security.yml` passe `heavy-paths: '@documentation'` et `ci.yml` appelle
  `changes.yml` : README et autres `.md` de la racine, `.md` et captures de `docs/`, fragments de
  CHANGELOG, formulaires d'issue et fiche du catalogue ne lancent ni PHPUnit, ni les tests
  d'intégration dans un vrai GLPI, ni les traductions, ni les contrôles lourds communs. Tout autre
  fichier, même inconnu, lance tout. `ci.yml` ne tourne plus au push que sur `main` (comme
  `security.yml`) : une branche de travail est contrôlée par sa PR.
- **Charte, section 11 : fiche du catalogue** : la description longue de `<clé>.xml` se termine
  par une section « Avec nos autres plugins » qui ne cite que des intégrations réelles, vérifiées
  dans le code des deux plugins, et ne contient plus de phrase « Logiciel libre (GPL),
  auto-hébergé », de nombre de langues ni de « sans abonnement ».

### Corrigé

- Hook `csrf_compliant` retiré de `setup.php` : GLPI l'ignore depuis la version 11.0. Le
  contrôle CSRF est central (jeton `_glpi_csrf_token` sous GLPI 11, en-têtes `Origin` et
  `Sec-Fetch-Site` sous GLPI 12, qui n'a plus de jeton). Commentaire de `front/config.php` et
  ligne de la charte (section sécurité) corrigés en conséquence.
- **Droits à la première installation** (#33, relevé sur glpi-telephony-inventory#32) : juste après
  l'activation, aucun profil n'avait le droit du plugin, pas même Super-Admin ; le menu restait
  invisible et les pages répondaient 403. `src/Install/InitialRights.php` crée le droit à 0 pour
  tous les profils puis l'accorde en entier au profil Super-Admin et au profil actif de la personne
  qui installe (menu visible sans se reconnecter). Une installation rejouée (mise à jour) ne modifie
  plus rien, et n'échoue plus sur la clé unique de `glpi_profilerights`. Test d'intégration
  `tests/Integration/InitialRightsTest.php` ; règle ajoutée à la charte (section 4).

### Sécurité

- **Contrôles de sécurité communs v1.17.0** (depuis v1.16.1, parime/glpi-plugin-security#62) :
  cliquet de couverture des tests (la couverture globale, tests unitaires et d'intégration, ne peut
  plus passer de plus de 0,5 point sous le seuil `.github/coverage-baseline.txt`, qui ne fait que
  monter), OpenSSF Scorecard (`.github/workflows/scorecard.yml`), badge OpenSSF Scorecard dans
  les README. Charte, sections 7, 10 et 11 : cliquet de couverture, OpenSSF Scorecard, badge
  PHPStan et rapport qualité joint à chaque version publiée (`quality-report.yml`).
- **Contrôles de sécurité communs v1.16.1** (depuis v1.15.6) : règle Semgrep bloquante contre un
  secret déchiffré par `GLPIKey::decrypt()` écrit dans un fichier ou un journal, essai CSRF de la
  matrice d'accès commune valable sous GLPI 12 (en-têtes `Origin` et `Sec-Fetch-Site`
  d'un autre site), téléchargement d'axe-core fiable pour le parcours des pages (registre npm,
  jsDelivr puis unpkg, empreinte vérifiée).
- Contrôles de sécurité communs v1.15.5 (parime/glpi-plugin-security#80) : le badge Weblate, qui
  s'affiche cassé, sort du jeu commun de badges du README et donne un avertissement s'il revient.
  Charte, section 10 : badge retiré de la liste, un lien texte vers le projet Weblate suffit ;
  `security.yml`, le job `sonar` et les scripts communs du job `integration` (commit de
  l'étiquette v1.15.5) suivent cette version.
- Contrôles de sécurité communs v1.15.4 (parime/glpi-plugin-security#78) : `AGENTS.md`, destiné aux
  assistants de code, est un fichier de développement ; il est exclu de l'archive publiée
  (`/AGENTS.md export-ignore` dans `.gitattributes`), et le contrôle de l'archive refuse désormais ces
  consignes (`AGENTS.md`, `CLAUDE.md`, `.cursorrules`) ; `security.yml`, le job `sonar` et les
  scripts communs du job `integration` (commit de l'étiquette v1.15.4) suivent cette version.
- Contrôles de sécurité communs v1.15.3 (parime/glpi-plugin-security#74, #76) : l'archive publiée
  est contrôlée aussi pour les documents et scripts internes (`composer.lock` de dev, `CHARTE.md`,
  `tools/`, brouillons sous `docs/`), et un secret chiffré par GLPIKey doit être déclaré à GLPI
  (`Hooks::SECURED_FIELDS`, `Hooks::SECURED_CONFIGS`) ; `security.yml`, le job `sonar` et les
  scripts communs du job `integration` (commit de l'étiquette v1.15.3) suivent cette version.
- Contrôles de sécurité communs v1.15.2 (parime/glpi-plugin-security#71) : la règle
  `glpi-outgoing-http-without-url-allowlist` ne signale plus `Toolbox::callCurl()` appelé avec
  `check_url_safeness` à `true`, déjà contrôlé par GLPI ; `security.yml`, le job `sonar` et les
  scripts communs du job `integration` (commit de l'étiquette v1.15.2) suivent cette version.
- Client HTTP commun (`src/Compat/Http.php`) : respecte la liste GLPI_SERVERSIDE_URL_ALLOWLIST de
  GLPI 11 (protocole et hôte ; le port n'est pas contrôlé, pour ne pas couper les connecteurs
  existants). Une adresse refusée n'est jamais appelée (exception de code `ERROR_URL_NOT_ALLOWED`,
  message traduit du cœur), comme pour les webhooks et flux RSS de GLPI. GLPI 12 n'a plus cette
  liste (son client applique sa propre politique). Conforme à la règle commune
  `glpi-outgoing-http-without-url-allowlist` de glpi-plugin-security.

### Modifié

- Tests et CI (#31) : le job `integration` mesure la couverture sur GLPI 11 et sur GLPI 12 (le
  code propre à GLPI 12, comme `Compat\Http::getWithGlpi12()`, n'était jamais mesuré) ; sous
  GLPI 12, le contexte HTTP du plugin est autorisé vers les réseaux privés le temps des tests
  (`GLPI_SERVERSIDE_URL_ALLOWED_PRIVATE_NETWORKS_CONTEXTS`), pour appeler le GLPI de test
  lui-même. Nouveaux tests : adresse sans hôte refusée, clé de plugin invalide, archives absentes
  de la réponse de GitHub, cache indisponible à la désinstallation.
- CI : scripts communs du job `integration` (`start-glpi.sh`) épinglés sur le commit de
  glpi-plugin-security v1.15.1, même version que `security.yml` et le job `sonar` (ils restaient
  sur un commit antérieur à v1.14.0).
- CI : gettext et les autres paquets sont installés même quand un dépôt tiers du runner GitHub
  (packages.microsoft.com, 403 sur Ubuntu 26.04) fait échouer `apt-get update` ; contrôles communs
  passés à v1.15.1 (même correctif dans les tests d'intégration).
- CI : tests d'intégration dans un vrai GLPI 11 (`tests/Integration`, `phpunit-integration.xml.dist`,
  job `integration` de `ci.yml`, GLPI démarré par le script commun `start-glpi.sh`) avec couverture
  pcov publiée en artefact, et analyse SonarQube Cloud déplacée dans le job `sonar` de `ci.yml`
  (`needs: integration`, entrées `coverage-artifacts` et `coverage-source-root`), comme AssetSign :
  configuration, droits, menu, onglet des profils, cache de la version et client HTTP comptent
  désormais dans la couverture. `.github/workflows/sonar.yml` supprimé. Passe des tests
  d'intégration en français des contrôles communs activée (`integration-command`). Charte,
  section 7, mise à jour. `phpunit-integration.xml.dist` et `sonar-project.properties` exclus de
  l'archive publiée (`export-ignore`).

- Charte, section 7 : analyse SonarQube Cloud obligatoire (parime/glpi-plugin-security#62). Le
  modèle a son workflow `sonar.yml`, son `sonar-project.properties`, la couverture des sources
  `src` dans `phpunit.xml.dist` et les badges dans les README.
- Charte, section 10 : jeu commun de badges du README (licence, PHP, GLPI, CI, version,
  téléchargements, SonarQube Cloud, Weblate), même ordre dans tous les dépôts, une ligne de
  justification par badge.
- Charte, sections 9 et 9 bis : l'encadré « Version du plugin » est le premier bloc affiché de la
  page de configuration, tout en haut de son premier onglet (seuls l'aide de page et la barre
  d'onglets le précèdent), vérifié par l'écart `config-version-premier` des contrôles communs
  v1.11.3 ; chaque étape d'une liste de démarrage a un bouton direct vers son écran et le chemin
  complet du menu (#18). Commentaire dans `templates/config.html.twig`.

### Corrigé

- Accessibilité de l'encadré « Version du plugin » (relevé par le parcours commun des pages, axe-core) :
  badges de version, et badges « information » et « neutre » de `_badge.html.twig` (charte section 8),
  en `bg-*-subtle text-*-emphasis` (contraste suffisant) et lien
  « Voir les versions sur GitHub » souligné, reconnaissable sans la couleur.
- Badges « ok », « warning » et « danger » de `_badge.html.twig` en `bg-*-subtle text-*-emphasis` :
  les `bg-*-lt` n'atteignent pas le contraste WCAG AA (#16). Barre d'onglets `_section_nav.html.twig`
  en `role=tablist`/`role=tab` avec `aria-selected`, onglets en `text-body` (l'onglet focalisé au
  clavier prenait la couleur de focus de GLPI, contraste 3,26), comme l'exige le parcours des pages
  des contrôles communs depuis la v1.10.3.
- `src/Menu.php` ne redéclare plus `$rightname` : erreur fatale « Type of ...::$rightname must be string »
  en GLPI 12 dès l'activation du plugin ; le droit est vérifié par `canView()` (#12).

### Changed

- CI : contrôles de sécurité communs glpi-plugin-security v1.10.1 (secrets, dépendances, CodeQL, test de mise à jour depuis la version publiée, tests d'intégration en français, parcours de toutes les pages).
- CI : contrôles de sécurité communs glpi-plugin-security v1.9.0 (charte commune et contrôle des menus bloquants par défaut).
- CI : le contrôle « Sécurité commune » ne tourne plus sur chaque push de branche de travail, seulement sur les PR et les branches principales (moins d'exécutions en double et de notifications d'échec).

### Ajouté

- Composant commun « Version du plugin » (#12) : encadré en tête de l'onglet Général de la
  configuration (`templates/_plugin_version.html.twig`, classe `src/PluginVersion.php`, clé du plugin
  et dépôt en paramètres) avec la version installée, la dernière release GitHub et un badge « À jour »,
  « Mise à jour disponible » (notes de version, archive) ou « Dernière version inconnue » avec la raison
  et la date de la dernière vérification réussie. Lecture côté serveur par le client HTTP de GLPI
  (`src/Compat/Http.php`, proxy respecté), délai de 3 s, cache de 12 h, ETag, dernier résultat
  réutilisé en cas d'échec, option pour désactiver. Tests `tests/Unit/PluginVersionTest.php`,
  22 chaînes traduites, section 9 bis de la charte.
- Feuille commune `public/css/monplugin.css`, chargée par `Hooks::ADD_CSS` : classes `bg-X-subtle`,
  `text-X-emphasis` et `border-X-subtle` des douze couleurs nommées de Tabler (blue, azure, indigo,
  purple, pink, red, orange, yellow, lime, green, teal, cyan), en thème clair et sombre, absentes de
  GLPI et de Tabler (badges sans fond sinon). Reprise de GRC. Test `tests/Unit/SubtleColorClassesTest.php`
  (job CI « PHPUnit ») et règle documentée dans la charte, section 8 (#10).
- Charte commune des plugins (`CHARTE.md`), dont les traductions collaboratives (Hosted Weblate).
- Modèle conforme à la charte : classes dans `src/` (`GlpiPlugin\Monplugin\`), une seule entrée de
  menu d'usage, page de configuration en onglets, encadré d'aide, badges, onglets de rubrique,
  18 langues avec msgid en anglais et `.pot`, script des variantes régionales, en-têtes de licence,
  `NOTICE`, `CITATION.cff`, `AGENTS.md`, README français et anglais.
- CI : syntaxe PHP 8.2 à 8.5 et traductions complètes ; contrôles communs v1.7.0.

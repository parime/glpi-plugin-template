### Ajouté

- **Entrées de CHANGELOG en fragments** (#49) : une PR ajoute
  `changes/unreleased/<issue>-<sujet>.md` au lieu de modifier `CHANGELOG.md`, deux PR ouvertes en
  même temps ne se conflictent plus. Script d'assemblage commun `tools/build_changelog.py`, à
  copier tel quel dans chaque plugin (repris de GRC et FinOps) : `--check`, `--stdout`,
  `--release <version> [date]` ; rubriques anglaises ou françaises fusionnées, ordre par numéro,
  section de version créée ou complétée, rien d'autre ne change sans fragment. Tests unitaires
  (`tools/test_build_changelog.py`) dans le job « CHANGELOG en fragments » ; règle dans
  `AGENTS.md` et la charte ; `changes/unreleased/README.md` décrit le format.

# Contacts-only import

Run from the application directory. This stage imports only `sw_cts_contact.tsv`. The outreach, category-assignment and channel imports will be separate migrations after the generated contact IDs have been copied into their preparation tables.

Private records remain outside version control. The migration pins the exact reviewed contacts TSV hash and count (2,058). Do not update the export or hash without reviewing the resulting change.

The shared MySQL connection must use `utf8mb4`, not `utf8` (MySQL's three-byte UTF-8). The contact columns already use `utf8mb4`. The migration checks the connection before inserting, preserving four-byte names without stripping characters. The failed earlier import rolled back its records; auto-increment numbers may nevertheless have gaps.

Check without writing to the application database:

```sh
SW_CONTACT_IMPORT_DIR=../z_gitignore/data/outreach-import \
php console/outreach/contact-import-smoke.php
```

The test uses the actual package schema in in-memory SQLite databases, verifies both prefixes and all contact fields (including Unicode), staff-first order, reference identity, refusal of changed files/non-empty targets, rollback on an insert failure, and untouched dependent tables. SQLite testing does not itself verify MySQL connection encoding.

After backing up and stopping contact writers, apply only this pending migration:

```sh
SW_CONTACT_IMPORT_DIR=../z_gitignore/data/outreach-import \
php yii migrate/up 1
```

Inspect the migration name before confirming. The language/place references must match the checked snapshot. The contacts table must be empty. No reference tables, outreach rows, category assignments, channels or legacy contacts are changed.

The two staff contacts are inserted first with kind `person`; other unclassified contacts use `unknown`. Blank active flags default to `1`. Blank creation/update timestamps use the import time. Supplied audit user IDs, names, notes and selected locations are preserved. A selected place is the relevant location chosen during review, not necessarily residence or origin.

After a successful import, export a verified mapping for copying IDs into the spreadsheet:

```sh
SW_CONTACT_IMPORT_DIR=../z_gitignore/data/outreach-import \
php console/outreach/contact-id-map.php > ../z_gitignore/data/outreach-import/sw_cts_contact-id_map.tsv
```

The mapping command is read-only against the database. It compares the complete imported records with the reviewed export before emitting any rows. Use SWID as the matching key; do not assume contiguous IDs or derive them from SWID. Run before editing the newly imported contacts, since the exporter intentionally refuses changed data.

Automatic rollback is refused to avoid deleting later edits and relationships. Restore a backup or prepare a separately reviewed corrective migration if needed.


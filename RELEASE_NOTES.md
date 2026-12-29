# IndiGram Consolidated Release Notes

This package consolidates the latest available full project archive (htdocs 26) with the follow-priority/global discovery changes, 15-minute OTP expiry correction, immersive Cine feed, public Cine discovery backfill, public default audience for new Cine uploads, privacy-aware Cine access and a service-worker cache version bump.

The source has been consolidated into one installable tree. Historical nested ZIP/project copies and temporary audit files are intentionally excluded.

Before public GitHub upload:
- Review all configuration files and confirm they contain no real secrets.
- Keep database.php, mail.php and installed.lock out of Git.
- Review user-uploaded media and remove any personal/private data.
- Add a LICENSE if you want to grant reuse rights.

Database migrations are in htdocs/database/. See README.md for import order and admin bootstrap.

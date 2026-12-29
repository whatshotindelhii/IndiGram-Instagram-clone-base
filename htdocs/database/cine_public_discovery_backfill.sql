-- IndiGram Cine public discovery backfill.
-- Run once in phpMyAdmin after uploading this release.
-- Only active public accounts are changed; private accounts remain protected.
UPDATE cine_items c
INNER JOIN users u ON u.id=c.user_id
SET c.visibility='public'
WHERE u.is_private=0 AND u.status='active'
  AND c.status='published' AND c.visibility='followers';

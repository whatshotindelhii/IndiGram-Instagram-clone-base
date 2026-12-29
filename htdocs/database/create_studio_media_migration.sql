-- IndiGram Create Studio fix: enable video media in Instants posts.
-- Take a database backup before running this migration.
ALTER TABLE post_media
  MODIFY media_type ENUM('image','video') NOT NULL DEFAULT 'image';

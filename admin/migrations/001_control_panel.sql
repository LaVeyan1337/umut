-- Umut Sarıarslan Yönetim Merkezi
-- Güvenli biçimde yeni cms_ tablolarını ekler. Mevcut tabloları silmez veya değiştirmez.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cms_pages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(190) NOT NULL,
  slug VARCHAR(190) NOT NULL,
  eyebrow VARCHAR(190) NOT NULL DEFAULT '',
  summary TEXT NULL,
  content LONGTEXT NOT NULL,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  sort_order INT NOT NULL DEFAULT 0,
  meta_title VARCHAR(255) NOT NULL DEFAULT '',
  meta_description VARCHAR(320) NOT NULL DEFAULT '',
  og_image VARCHAR(500) NOT NULL DEFAULT '',
  published_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cms_pages_slug (slug),
  KEY idx_cms_pages_status_sort (status, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cms_page_revisions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  page_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  slug VARCHAR(190) NOT NULL,
  eyebrow VARCHAR(190) NOT NULL DEFAULT '',
  summary TEXT NULL,
  content LONGTEXT NOT NULL,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  sort_order INT NOT NULL DEFAULT 0,
  meta_title VARCHAR(255) NOT NULL DEFAULT '',
  meta_description VARCHAR(320) NOT NULL DEFAULT '',
  og_image VARCHAR(500) NOT NULL DEFAULT '',
  noindex TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cms_page_revisions_page (page_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cms_menu_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  menu_area ENUM('header','footer') NOT NULL DEFAULT 'header',
  label VARCHAR(120) NOT NULL,
  url VARCHAR(500) NOT NULL,
  target ENUM('_self','_blank') NOT NULL DEFAULT '_self',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cms_menu_area_sort (menu_area, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cms_page_meta (
  page_key VARCHAR(190) NOT NULL,
  title VARCHAR(255) NOT NULL DEFAULT '',
  description VARCHAR(320) NOT NULL DEFAULT '',
  og_image VARCHAR(500) NOT NULL DEFAULT '',
  noindex TINYINT(1) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (page_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cms_site_options (
  option_key VARCHAR(120) NOT NULL,
  option_value TEXT NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (option_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cms_activity_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NULL,
  user_email VARCHAR(190) NOT NULL DEFAULT '',
  action VARCHAR(40) NOT NULL,
  entity VARCHAR(80) NOT NULL,
  entity_id BIGINT UNSIGNED NULL,
  detail VARCHAR(500) NOT NULL DEFAULT '',
  ip_address VARCHAR(45) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cms_logs_created (created_at),
  KEY idx_cms_logs_entity (entity, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cms_blog_categories (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(150) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cms_blog_category_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cms_blog_posts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id BIGINT UNSIGNED NULL,
  title VARCHAR(220) NOT NULL,
  slug VARCHAR(220) NOT NULL,
  excerpt TEXT NULL,
  content LONGTEXT NOT NULL,
  cover_url VARCHAR(500) NOT NULL DEFAULT '',
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  published_at DATETIME NULL,
  meta_title VARCHAR(255) NOT NULL DEFAULT '',
  meta_description VARCHAR(320) NOT NULL DEFAULT '',
  noindex TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cms_blog_post_slug (slug),
  KEY idx_cms_blog_status_date (status, published_at),
  KEY idx_cms_blog_category (category_id),
  CONSTRAINT fk_cms_blog_category FOREIGN KEY (category_id) REFERENCES cms_blog_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Varsayılan ana menü. Menü zaten eklenmişse ikinci kez eklenmez.
INSERT INTO cms_menu_items (menu_area,label,url,target,sort_order,is_active)
SELECT 'header','Ana Sayfa','index.php','_self',10,1 WHERE NOT EXISTS (SELECT 1 FROM cms_menu_items WHERE menu_area='header');
INSERT INTO cms_menu_items (menu_area,label,url,target,sort_order,is_active)
SELECT 'header','Hakkımda','hakkimda.php','_self',20,1 WHERE (SELECT COUNT(*) FROM cms_menu_items WHERE menu_area='header')=1;
INSERT INTO cms_menu_items (menu_area,label,url,target,sort_order,is_active)
SELECT 'header','Radyo Programları','radyo-programlari.php','_self',30,1 WHERE (SELECT COUNT(*) FROM cms_menu_items WHERE menu_area='header')=2;
INSERT INTO cms_menu_items (menu_area,label,url,target,sort_order,is_active)
SELECT 'header','Tiyatro Çalışmaları','tiyatro-calismalari.php','_self',40,1 WHERE (SELECT COUNT(*) FROM cms_menu_items WHERE menu_area='header')=3;
INSERT INTO cms_menu_items (menu_area,label,url,target,sort_order,is_active)
SELECT 'header','Akademik Çalışmalar','akademik-calismalar.php','_self',50,1 WHERE (SELECT COUNT(*) FROM cms_menu_items WHERE menu_area='header')=4;
INSERT INTO cms_menu_items (menu_area,label,url,target,sort_order,is_active)
SELECT 'header','Teşekkür ve Takdir Belgeleri','etkinlikler.php','_self',60,1 WHERE (SELECT COUNT(*) FROM cms_menu_items WHERE menu_area='header')=5;
INSERT INTO cms_menu_items (menu_area,label,url,target,sort_order,is_active)
SELECT 'header','İletişim','iletisim.php','_self',70,1 WHERE (SELECT COUNT(*) FROM cms_menu_items WHERE menu_area='header')=6;

INSERT INTO cms_menu_items (menu_area,label,url,target,sort_order,is_active)
SELECT 'footer','Hakkımda','hakkimda.php','_self',10,1 WHERE NOT EXISTS (SELECT 1 FROM cms_menu_items WHERE menu_area='footer');
INSERT INTO cms_menu_items (menu_area,label,url,target,sort_order,is_active)
SELECT 'footer','Radyo Programları','radyo-programlari.php','_self',20,1 WHERE (SELECT COUNT(*) FROM cms_menu_items WHERE menu_area='footer')=1;
INSERT INTO cms_menu_items (menu_area,label,url,target,sort_order,is_active)
SELECT 'footer','Tiyatro Çalışmaları','tiyatro-calismalari.php','_self',30,1 WHERE (SELECT COUNT(*) FROM cms_menu_items WHERE menu_area='footer')=2;
INSERT INTO cms_menu_items (menu_area,label,url,target,sort_order,is_active)
SELECT 'footer','Akademik Çalışmalar','akademik-calismalar.php','_self',40,1 WHERE (SELECT COUNT(*) FROM cms_menu_items WHERE menu_area='footer')=3;
INSERT INTO cms_menu_items (menu_area,label,url,target,sort_order,is_active)
SELECT 'footer','İletişim','iletisim.php','_self',50,1 WHERE (SELECT COUNT(*) FROM cms_menu_items WHERE menu_area='footer')=4;

-- Blog bağlantısı başlangıçta görünmez; istenirse Menü & Navigasyon sayfasından eklenebilir.

INSERT IGNORE INTO cms_site_options (option_key, option_value) VALUES
 ('site_name','Umut Sarıarslan'),
 ('logo_url','assets/logo.png'),
 ('favicon_url','assets/favicon.svg'),
 ('default_og_image','assets/og-image.png'),
 ('social_instagram',''),
 ('social_youtube',''),
 ('social_linkedin',''),
 ('social_facebook',''),
 ('social_x','');

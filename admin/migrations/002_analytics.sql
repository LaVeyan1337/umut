-- Site visit statistics. Safe additive migration; no existing site tables are altered.
CREATE TABLE IF NOT EXISTS cms_analytics_views (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  visitor_hash CHAR(64) NOT NULL,
  session_hash CHAR(64) NOT NULL,
  page_path VARCHAR(190) NOT NULL,
  page_title VARCHAR(255) NOT NULL DEFAULT '',
  referrer_host VARCHAR(190) NOT NULL DEFAULT '',
  viewed_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cms_analytics_viewed (viewed_at),
  KEY idx_cms_analytics_visitor_time (visitor_hash, viewed_at),
  KEY idx_cms_analytics_session_time (session_hash, viewed_at),
  KEY idx_cms_analytics_page_time (page_path, viewed_at),
  KEY idx_cms_analytics_referrer (referrer_host, viewed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

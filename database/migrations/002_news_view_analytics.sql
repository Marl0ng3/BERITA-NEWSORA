CREATE TABLE IF NOT EXISTS news_view_stats (
    news_id INT UNSIGNED NOT NULL,
    viewed_on DATE NOT NULL,
    views INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (news_id, viewed_on),
    KEY idx_news_view_stats_date (viewed_on, news_id),
    CONSTRAINT fk_news_view_stats_news FOREIGN KEY (news_id) REFERENCES news (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

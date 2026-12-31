CREATE TABLE IF NOT EXISTS referral_clicks (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reseller_id INT NOT NULL,
    visitor_token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    visit_token CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    clicked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_referral_clicks_visit_token (visit_token),
    KEY idx_referral_clicks_reseller_clicked_at (reseller_id, clicked_at),
    KEY idx_referral_clicks_visitor_clicked_at (visitor_token, clicked_at),
    CONSTRAINT fk_referral_clicks_reseller
        FOREIGN KEY (reseller_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

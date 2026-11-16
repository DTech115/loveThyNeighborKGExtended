-- Foodway donations from us/LTN schema

CREATE TABLE `donations_ltn` (
    `entry_id`        INT NOT NULL AUTO_INCREMENT,
    `entry_date`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `organization`    VARCHAR(150) NOT NULL,
    `details`         VARCHAR(500) NULL DEFAULT NULL,
    `scale_weight`    DECIMAL(8,2) NOT NULL,
    `cart_applied`    DECIMAL(8,2) NOT NULL DEFAULT 0,
    `total_weight`    DECIMAL(8,2) GENERATED ALWAYS AS (`scale_weight` - `cart_applied`) STORED,
    PRIMARY KEY (`entry_id`),
    KEY `idx_donations_ltn_date` (`entry_date`),
    KEY `idx_donations_ltn_org` (`organization`),
    CONSTRAINT `chk_donations_ltn_org_not_blank`   CHECK (CHAR_LENGTH(TRIM(`organization`)) > 0),
    CONSTRAINT `chk_donations_ltn_scale_positive`  CHECK (`scale_weight` > 0),
    CONSTRAINT `chk_donations_ltn_cart_nonneg`     CHECK (`cart_applied` >= 0),
    CONSTRAINT `chk_donations_ltn_no_negative`     CHECK (`scale_weight` >= `cart_applied`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
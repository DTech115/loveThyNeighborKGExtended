-- Foodway Donations From schema [food in: donations from other people]

CREATE TABLE `donations_from` (
    `entry_id`        INT NOT NULL AUTO_INCREMENT,
    `entry_date`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `donor`           VARCHAR(150) NOT NULL,
    `scale_weight`    DECIMAL(8,2) NOT NULL,
    `cart_applied`    DECIMAL(8,2) NOT NULL DEFAULT 0,
    `total_weight`    DECIMAL(8,2) GENERATED ALWAYS AS (`scale_weight` - `cart_applied`) STORED,
    PRIMARY KEY (`entry_id`),
    KEY `idx_donations_from_date` (`entry_date`),
    KEY `idx_donations_from_donor` (`donor`),
    CONSTRAINT `chk_donations_from_donor_not_blank`  CHECK (CHAR_LENGTH(TRIM(`donor`)) > 0),
    CONSTRAINT `chk_donations_from_scale_positive`   CHECK (`scale_weight` > 0),
    CONSTRAINT `chk_donations_from_cart_nonneg`      CHECK (`cart_applied` >= 0),
    CONSTRAINT `chk_donations_from_no_negative`      CHECK (`scale_weight` >= `cart_applied`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
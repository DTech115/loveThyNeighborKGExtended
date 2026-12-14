-- Foodway FRFB schema (food in: deliveries from the food bank, with an invoice number)

CREATE TABLE `FRFB` (
    `entry_id`        INT NOT NULL AUTO_INCREMENT,
    `entry_date`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `invoice_number`  VARCHAR(20) NOT NULL,
    `usda_weight`     DECIMAL(8,2) NOT NULL DEFAULT 0,
    `nonusda_weight`  DECIMAL(8,2) NOT NULL DEFAULT 0,
    `cart_applied`    DECIMAL(8,2) NOT NULL DEFAULT 0,
    `usda_total`      DECIMAL(8,2) GENERATED ALWAYS AS (IF(`usda_weight` > 0, `usda_weight` - `cart_applied`, 0)) STORED,
    `nonusda_total`   DECIMAL(8,2) GENERATED ALWAYS AS (IF(`nonusda_weight` > 0, `nonusda_weight` - `cart_applied`, 0)) STORED,
    `total_weight`    DECIMAL(8,2) GENERATED ALWAYS AS (IF(`usda_weight` > 0, `usda_weight` - `cart_applied`, 0) + IF(`nonusda_weight` > 0, `nonusda_weight` - `cart_applied`, 0)) STORED,
    PRIMARY KEY (`entry_id`),
    KEY `idx_FRFB_date` (`entry_date`),
    KEY `idx_FRFB_invoice` (`invoice_number`),
    CONSTRAINT `chk_FRFB_invoice_not_blank`  CHECK (CHAR_LENGTH(TRIM(`invoice_number`)) > 0),
    CONSTRAINT `chk_FRFB_weights_nonneg`     CHECK (`usda_weight` >= 0 AND `nonusda_weight` >= 0),
    CONSTRAINT `chk_FRFB_some_weight`        CHECK (`usda_weight` > 0 OR `nonusda_weight` > 0),
    CONSTRAINT `chk_FRFB_cart_nonneg`        CHECK (`cart_applied` >= 0),
    CONSTRAINT `chk_FRFB_usda_beats_cart`    CHECK (`usda_weight` = 0 OR `usda_weight` > `cart_applied`),
    CONSTRAINT `chk_FRFB_nonusda_beats_cart` CHECK (`nonusda_weight` = 0 OR `nonusda_weight` > `cart_applied`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
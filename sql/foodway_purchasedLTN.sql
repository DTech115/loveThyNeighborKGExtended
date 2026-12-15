-- Foodway Purchased by LTN schema [food in: food LTN bought itself]

CREATE TABLE `purchased_ltn` (
    `entry_id`        INT NOT NULL AUTO_INCREMENT,
    `entry_date`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `scale_weight`    DECIMAL(8,2) NOT NULL COMMENT 'raw number off the scale, as typed',
    `cart_applied`    DECIMAL(8,2) NOT NULL DEFAULT 0 COMMENT 'app writes 56 (or 0); stored per row so old data survives a cart change',
    `total_weight`    DECIMAL(8,2) GENERATED ALWAYS AS (`scale_weight` - `cart_applied`) STORED,
    PRIMARY KEY (`entry_id`),
    KEY `idx_purchased_ltn_date` (`entry_date`),
    CONSTRAINT `chk_purchased_ltn_scale_positive`    CHECK (`scale_weight` > 0),
    CONSTRAINT `chk_purchased_ltn_cart_nonnegative`  CHECK (`cart_applied` >= 0),
    CONSTRAINT `chk_purchased_ltn_no_negative_total` CHECK (`scale_weight` >= `cart_applied`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
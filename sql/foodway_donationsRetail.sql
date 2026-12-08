-- Foodway Retail Donations schema [food in: donations from retail stores]

CREATE TABLE `donations_retail` (
    `entry_id`        INT NOT NULL AUTO_INCREMENT,
    `entry_date`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `retail_store`    VARCHAR(100) NOT NULL,
    `category`        VARCHAR(100) NOT NULL,
    `scale_weight`    DECIMAL(8,2) NOT NULL,
    `cart_applied`    DECIMAL(8,2) NOT NULL DEFAULT 0,
    `total_weight`    DECIMAL(8,2) GENERATED ALWAYS AS (`scale_weight` - `cart_applied`) STORED,
    PRIMARY KEY (`entry_id`),
    KEY `idx_donations_retail_date` (`entry_date`),
    KEY `idx_donations_retail_store` (`retail_store`),
    KEY `idx_donations_retail_category` (`category`),
    CONSTRAINT `chk_donations_retail_store_not_blank`    CHECK (CHAR_LENGTH(TRIM(`retail_store`)) > 0),
    CONSTRAINT `chk_donations_retail_category_not_blank` CHECK (CHAR_LENGTH(TRIM(`category`)) > 0),
    CONSTRAINT `chk_donations_retail_scale_positive`     CHECK (`scale_weight` > 0),
    CONSTRAINT `chk_donations_retail_cart_nonneg`        CHECK (`cart_applied` >= 0),
    CONSTRAINT `chk_donations_retail_no_negative`        CHECK (`scale_weight` >= `cart_applied`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
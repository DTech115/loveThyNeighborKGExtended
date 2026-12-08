-- Foodway Settings schema (cart weight & the dropdown choices the pages use)

-- One row per single-value setting, such as the cart weight.
CREATE TABLE `settings` (
    `setting_key`   VARCHAR(50)  NOT NULL,
    `setting_value` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- One row per dropdown choice. list_key says which dropdown it belongs to.
CREATE TABLE `setting_options` (
    `option_id`   INT NOT NULL AUTO_INCREMENT,
    `list_key`    VARCHAR(50)  NOT NULL,
    `label`       VARCHAR(100) NOT NULL,
    `sort_order`  INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`option_id`),
    UNIQUE KEY `uq_setting_option` (`list_key`, `label`),
    CONSTRAINT `chk_setting_option_not_blank` CHECK (CHAR_LENGTH(TRIM(`label`)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Initial defaults
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES ('cart_weight', '56');

INSERT INTO `setting_options` (`list_key`, `label`, `sort_order`) VALUES
    ('retail_store', 'Food Lion', 1),
    ('retail_store', 'Walmart',   2),
    ('retail_store', 'Wegmans',   3),
    ('retail_store', 'Other',     4),
    ('retail_category', 'Meat',    1),
    ('retail_category', 'Dairy',   2),
    ('retail_category', 'Mix',     3),
    ('retail_category', 'Bakery',  4),
    ('retail_category', 'Produce', 5),
    ('retail_category', 'Other',   6);
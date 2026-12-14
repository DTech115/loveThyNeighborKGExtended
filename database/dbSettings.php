<?php

include_once('dbinfo.php');


// gets one single-value setting
// returns $default if the setting is missing or the lookup failed
function getSetting($key, $default = null) {
    $con = null;
    try {
        $con = connect();
        $query = "SELECT `setting_value` FROM `settings` WHERE `setting_key` = ?";
        $stmt = $con->prepare($query);
        $stmt->bind_param("s", $key);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_row();
        return $row ? $row[0] : $default;
    } catch (Throwable $e) {
        error_log('Foodway getSetting failed: ' . $e->getMessage());
        return $default;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

// saves one single-value setting [adds it if it's new]
function setSetting($key, $value) {
    $con = null;
    try {
        $con = connect();
        $query = "INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)";
        $stmt = $con->prepare($query);
        $stmt->bind_param("ss", $key, $value);
        $stmt->execute();
        return true;
    } catch (Throwable $e) {
        error_log('Foodway setSetting failed: ' . $e->getMessage());
        return false;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

// gets the choices for one dropdown in the order they should be shown ["Other" always last]
// $listkey is 'retail_store' or 'retail_category'
// returns an array of labels [empty if none or lookup failed]
function getSettingOptions($listkey) {
    $con = null;
    try {
        $con = connect();
        $query = "SELECT `label` FROM `setting_options` WHERE `list_key` = ? ORDER BY (`label` = 'Other'), `sort_order`, `label`";
        $stmt = $con->prepare($query);
        $stmt->bind_param("s", $listkey);
        $stmt->execute();
        $result = $stmt->get_result();
        $labels = [];
        while ($row = $result->fetch_row()) {
            $labels[] = $row[0];
        }
        return $labels;
    } catch (Throwable $e) {
        error_log('Foodway getSettingOptions failed: ' . $e->getMessage());
        return [];
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

// same list as getSettingOptions, but each item is an array with its option_id & label
// so the Settings page can remove one. returns an empty array if there are none or the lookup failed.
function getSettingOptionRows($listkey) {
    $con = null;
    try {
        $con = connect();
        $query = "SELECT `option_id`, `label` FROM `setting_options` WHERE `list_key` = ? ORDER BY (`label` = 'Other'), `sort_order`, `label`";
        $stmt = $con->prepare($query);
        $stmt->bind_param("s", $listkey);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    } catch (Throwable $e) {
        error_log('Foodway getSettingOptionRows failed: ' . $e->getMessage());
        return [];
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

// adds a choice to the end of one dropdown's list
// returns true if it was added, 'duplicate' if that name is already on the list, false if it failed
function addSettingOption($listkey, $label) {
    $con = null;
    try {
        $con = connect();
        $query = "INSERT INTO `setting_options` (`list_key`, `label`, `sort_order`)
                SELECT ?, ?, COALESCE(MAX(`sort_order`), 0) + 1 FROM `setting_options` WHERE `list_key` = ?";
        $stmt = $con->prepare($query);
        $stmt->bind_param("sss", $listkey, $label, $listkey);
        $stmt->execute();
        return true;
    } catch (Throwable $e) {
        if ($e instanceof mysqli_sql_exception && (int)$e->getCode() === 1062) {
            return 'duplicate';
        }
        error_log('Foodway addSettingOption failed: ' . $e->getMessage());
        return false;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

// removes a choice from a dropdown's list. entries already saved keep their text, so nothing else changes
// returns true if the removal ran, 'denied' if the database account is not allowed to delete, false if it failed
function removeSettingOption($optionid, $listkey) {
    $con = null;
    try {
        $con = connect();
        $query = "DELETE FROM `setting_options` WHERE `option_id` = ? AND `list_key` = ?";
        $stmt = $con->prepare($query);
        $stmt->bind_param("is", $optionid, $listkey);
        $stmt->execute();
        return true;
    } catch (Throwable $e) {
        error_log('Foodway removeSettingOption failed: ' . $e->getMessage());
        if ($e instanceof mysqli_sql_exception && in_array((int)$e->getCode(), [1142, 1044], true)) {
            return 'denied'; // the database account has no DELETE permission
        }
        return false;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

?>
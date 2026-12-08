<?php
// manages the functions necessary to interact with the setting_options table 
// in the database for LTN [Foodway: the choices behind the dropdown boxes, kept in Settings]

include_once('dbinfo.php');

/* gets the choices for one dropdown, in the order they should be shown.
 * $listkey is 'retail_store' or 'retail_category'.
 * returns an array of labels (empty if there are none or the lookup failed).
 */
function getSettingOptions($listkey)
{
    $con = null;
    try {
        $con = connect();
        $query = "SELECT `label` FROM `setting_options` WHERE `list_key` = ? ORDER BY `sort_order`, `label`";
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
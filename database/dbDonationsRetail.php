<?php
/*
 * purpose: to manage the functions necessary to interact with the donations_retail table in the
 *  database for LTN (Foodway: donations from retail stores, food in)
 */

include_once('dbinfo.php');

/* adds one retail donation.
 * returns the new entry_id, or false if the entry was not saved.
 * total_weight is calculated by the database (scale weight minus cart), so it is not passed in.
 */
function addDonationRetail($store, $category, $scaleweight, $cartapplied)
{
    $con = null;
    try {
        $con = connect();
        $query = "INSERT INTO `donations_retail` (`retail_store`, `category`, `scale_weight`, `cart_applied`) VALUES (?, ?, ?, ?)";
        $stmt = $con->prepare($query);
        // weights are bound as strings so DECIMAL values are not rounded through a float
        $scale = (string)$scaleweight;
        $cart = (string)$cartapplied;
        $stmt->bind_param("ssss", $store, $category, $scale, $cart);
        $stmt->execute();
        return $con->insert_id;
    } catch (Throwable $e) {
        error_log('Foodway addDonationRetail failed: ' . $e->getMessage());
        return false;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

/* gets one retail donation.
 * returns an array with the entry's columns (retail_store, category, scale_weight, cart_applied,
 * total_weight, entry_date), or null if there is no such entry.
 */
function getDonationRetailEntry($entryid)
{
    $con = null;
    try {
        $con = connect();
        $query = "SELECT `retail_store`, `category`, `scale_weight`, `cart_applied`, `total_weight`, `entry_date` FROM `donations_retail` WHERE `entry_id` = ?";
        $stmt = $con->prepare($query);
        $stmt->bind_param("i", $entryid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? $row : null;
    } catch (Throwable $e) {
        error_log('Foodway getDonationRetailEntry failed: ' . $e->getMessage());
        return null;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

/* overwrites one existing retail donation in place, so editing never creates a duplicate.
 * returns true if the update ran, false if not.
 */
function updateDonationRetail($entryid, $store, $category, $scaleweight, $cartapplied)
{
    $con = null;
    try {
        $con = connect();
        $query = "UPDATE `donations_retail` SET `retail_store` = ?, `category` = ?, `scale_weight` = ?, `cart_applied` = ? WHERE `entry_id` = ?";
        $stmt = $con->prepare($query);
        $scale = (string)$scaleweight;
        $cart = (string)$cartapplied;
        $stmt->bind_param("ssssi", $store, $category, $scale, $cart, $entryid);
        $stmt->execute();
        return true;
    } catch (Throwable $e) {
        error_log('Foodway updateDonationRetail failed: ' . $e->getMessage());
        return false;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}
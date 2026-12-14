<?php
include_once('dbinfo.php');

// adds one FRFB entry. weights are the raw scale readings, 0 for a weight that was not entered
// returns the new entry_id or false if the entry was not saved
function addFRFB($invoice, $usdaweight, $nonusdaweight, $cartapplied) {
    $con = null;
    try {
        $con = connect();
        $query = "INSERT INTO `FRFB` (`invoice_number`, `usda_weight`, `nonusda_weight`, `cart_applied`) VALUES (?, ?, ?, ?)";
        $stmt = $con->prepare($query);
        // weights are bound as strings so DECIMAL values are not rounded through a float
        $usda = (string)$usdaweight;
        $non = (string)$nonusdaweight;
        $cart = (string)$cartapplied;
        $stmt->bind_param("ssss", $invoice, $usda, $non, $cart);
        $stmt->execute();
        return $con->insert_id;
    } catch (Throwable $e) {
        error_log('Foodway addFRFB failed: ' . $e->getMessage());
        return false;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

// nabs one FRFB entry
// returns an array with the entry's columns [invoice_number, usda_weight, nonusda_weight, cart_applied,
// usda_total, nonusda_total, total_weight, entry_date], or null if there is no such entry
function getFRFBEntry($entryid) {
    $con = null;
    try {
        $con = connect();
        $query = "SELECT `invoice_number`, `usda_weight`, `nonusda_weight`, `cart_applied`, `usda_total`, `nonusda_total`, `total_weight`, `entry_date` FROM `FRFB` WHERE `entry_id` = ?";
        $stmt = $con->prepare($query);
        $stmt->bind_param("i", $entryid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? $row : null;
    } catch (Throwable $e) {
        error_log('Foodway getFRFBEntry failed: ' . $e->getMessage());
        return null;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

// overwrites one existing FRFB entry in place so editing never creates a duplicate.
function updateFRFB($entryid, $invoice, $usdaweight, $nonusdaweight, $cartapplied) {
    $con = null;
    try {
        $con = connect();
        $query = "UPDATE `FRFB` SET `invoice_number` = ?, `usda_weight` = ?, `nonusda_weight` = ?, `cart_applied` = ? WHERE `entry_id` = ?";
        $stmt = $con->prepare($query);
        $usda = (string)$usdaweight;
        $non = (string)$nonusdaweight;
        $cart = (string)$cartapplied;
        $stmt->bind_param("ssssi", $invoice, $usda, $non, $cart, $entryid);
        $stmt->execute();
        return true;
    } catch (Throwable $e) {
        error_log('Foodway updateFRFB failed: ' . $e->getMessage());
        return false;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}
<?php
include_once('dbinfo.php');

// adds one purchase entry
function addPurchasedLTN($scaleweight, $cartapplied) {
    $con = null;
    try {
        $con = connect();
        $query = "INSERT INTO `purchased_ltn` (`scale_weight`, `cart_applied`) VALUES (?, ?)";
        $stmt = $con->prepare($query);
        // weights are bound as strings so DECIMAL values are not rounded through a float
        $scale = (string)$scaleweight;
        $cart = (string)$cartapplied;
        $stmt->bind_param("ss", $scale, $cart);
        $stmt->execute();
        return $con->insert_id;
    } catch (Throwable $e) {
        error_log('Foodway addPurchasedLTN failed: ' . $e->getMessage());
        return false;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

// gets one purchase entry
function getPurchasedLTNEntry($entryid) {
    $con = null;
    try {
        $con = connect();
        $query = "SELECT `scale_weight`, `cart_applied`, `total_weight`, `entry_date` FROM `purchased_ltn` WHERE `entry_id` = ?";
        $stmt = $con->prepare($query);
        $stmt->bind_param("i", $entryid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? $row : null;
    } catch (Throwable $e) {
        error_log('Foodway getPurchasedLTNEntry failed: ' . $e->getMessage());
        return null;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

// overwrites one existing purchase entry in place, so editing never creates a duplicate
function updatePurchasedLTN($entryid, $scaleweight, $cartapplied) {
    $con = null;
    try {
        $con = connect();
        $query = "UPDATE `purchased_ltn` SET `scale_weight` = ?, `cart_applied` = ? WHERE `entry_id` = ?";
        $stmt = $con->prepare($query);
        $scale = (string)$scaleweight;
        $cart = (string)$cartapplied;
        $stmt->bind_param("ssi", $scale, $cart, $entryid);
        $stmt->execute();
        return true;
    } catch (Throwable $e) {
        error_log('Foodway updatePurchasedLTN failed: ' . $e->getMessage());
        return false;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}
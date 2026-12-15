<?php

include_once('dbinfo.php');

// adds one donation.
function addDonationFrom($donor, $scaleweight, $cartapplied) {
    $con = null;
    try {
        $con = connect();
        $query = "INSERT INTO `donations_from` (`donor`, `scale_weight`, `cart_applied`) VALUES (?, ?, ?)";
        $stmt = $con->prepare($query);
        // weights are bound as strings so DECIMAL values are not rounded through a float
        $scale = (string)$scaleweight;
        $cart = (string)$cartapplied;
        $stmt->bind_param("sss", $donor, $scale, $cart);
        $stmt->execute();
        return $con->insert_id;
    } catch (Throwable $e) {
        error_log('Foodway addDonationFrom failed: ' . $e->getMessage());
        return false;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

//  gets one donation
function getDonationFromEntry($entryid) {
    $con = null;
    try {
        $con = connect();
        $query = "SELECT `donor`, `scale_weight`, `cart_applied`, `total_weight`, `entry_date` FROM `donations_from` WHERE `entry_id` = ?";
        $stmt = $con->prepare($query);
        $stmt->bind_param("i", $entryid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? $row : null;
    } catch (Throwable $e) {
        error_log('Foodway getDonationFromEntry failed: ' . $e->getMessage());
        return null;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

// overwrites one existing donation in place, so editing never creates a duplicate
function updateDonationFrom($entryid, $donor, $scaleweight, $cartapplied) {
    $con = null;
    try {
        $con = connect();
        $query = "UPDATE `donations_from` SET `donor` = ?, `scale_weight` = ?, `cart_applied` = ? WHERE `entry_id` = ?";
        $stmt = $con->prepare($query);
        $scale = (string)$scaleweight;
        $cart = (string)$cartapplied;
        $stmt->bind_param("sssi", $donor, $scale, $cart, $entryid);
        $stmt->execute();
        return true;
    } catch (Throwable $e) {
        error_log('Foodway updateDonationFrom failed: ' . $e->getMessage());
        return false;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}
<?php
// functions for the in-house use part of the database

include_once('dbinfo.php');

// adds one in-house entry, returns the new entry_id or false if not saved
function addInHouse($scaleweight, $cartapplied)
{
    $con = null;
    try {
        $con = connect();
        $query = "INSERT INTO `in_house_use` (`scale_weight`, `cart_applied`) VALUES (?, ?)";
        $stmt = $con->prepare($query);
        // kept as strings so that float conversion doesn't ruin it
        $scale = (string)$scaleweight;
        $cart = (string)$cartapplied;
        $stmt->bind_param("ss", $scale, $cart);
        $stmt->execute();
        return $con->insert_id;
    } catch (Throwable $e) {
        error_log('Foodway addInHouse failed: ' . $e->getMessage());
        return false;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

// gets one active in house use entry so the page confirms what was just saved, 
// returns array with entry's columns or null if no such entry
function getInHouseEntry($entryid)
{
    $con = null;
    try {
        $con = connect();
        $query = "SELECT `scale_weight`, `cart_applied`, `total_weight`, `entry_date` FROM `in_house_use` WHERE `entry_id` = ?";
        $stmt = $con->prepare($query);
        $stmt->bind_param("i", $entryid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? $row : null;
    } catch (Throwable $e) {
        error_log('Foodway getInHouseEntry failed: ' . $e->getMessage());
        return null;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

// updates an existing entry in place, recalculating total_weight, returns true if update succeeded, false otherwise
function updateInHouse($entryid, $scaleweight, $cartapplied)
{
    $con = null;
    try {
        $con = connect();
        $query = "UPDATE `in_house_use` SET `scale_weight` = ?, `cart_applied` = ? WHERE `entry_id` = ?";
        $stmt = $con->prepare($query);
        $scale = (string)$scaleweight;
        $cart = (string)$cartapplied;
        $stmt->bind_param("ssi", $scale, $cart, $entryid);
        $stmt->execute();
        return true;
    } catch (Throwable $e) {
        error_log('Foodway updateInHouse failed: ' . $e->getMessage());
        return false;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}
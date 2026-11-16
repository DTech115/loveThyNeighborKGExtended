<?php
// functions for the in-house use part of the database

include_once('dbinfo.php');

// adds one one donation entry, returns the new entry_id or false if not saved
function addDonationLTN($organization, $details, $scaleweight, $cartapplied)
{
    $con = null;
    try {
        $con = connect();
        $query = "INSERT INTO `donations_ltn` (`organization`, `details`, `scale_weight`, `cart_applied`) VALUES (?, ?, ?, ?)";
        $stmt = $con->prepare($query);
        // weights are bound as strings so DECIMAL values are not rounded through a float
        $scale = (string)$scaleweight;
        $cart = (string)$cartapplied;
        $stmt->bind_param("ssss", $organization, $details, $scale, $cart);
        $stmt->execute();
        return $con->insert_id;
    } catch (Throwable $e) {
        error_log('Foodway addDonationLTN failed: ' . $e->getMessage());
        return false;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

// gets one donation entry so the page confirms what was just saved, 
// returns array with entry's columns or null if no such entry
function getDonationLTNEntry($entryid)
{
    $con = null;
    try {
        $con = connect();
        $query = "SELECT `organization`, `details`, `scale_weight`, `cart_applied`, `total_weight`, `entry_date` FROM `donations_ltn` WHERE `entry_id` = ?";
        $stmt = $con->prepare($query);
        $stmt->bind_param("i", $entryid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? $row : null;
    } catch (Throwable $e) {
        error_log('Foodway getDonationLTNEntry failed: ' . $e->getMessage());
        return null;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

// updates an existing entry in place, recalculating total_weight, returns true if update succeeded, false otherwise
function updateDonationLTN($entryid, $organization, $details, $scaleweight, $cartapplied)
{
    $con = null;
    try {
        $con = connect();
        $query = "UPDATE `donations_ltn` SET `organization` = ?, `details` = ?, `scale_weight` = ?, `cart_applied` = ? WHERE `entry_id` = ?";
        $stmt = $con->prepare($query);
        $scale = (string)$scaleweight;
        $cart = (string)$cartapplied;
        $stmt->bind_param("ssssi", $organization, $details, $scale, $cart, $entryid);
        $stmt->execute();
        return true;
    } catch (Throwable $e) {
        error_log('Foodway updateDonationLTN failed: ' . $e->getMessage());
        return false;
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}

function getDonationLTNOrganizations()
{
    $con = null;
    try {
        $con = connect();
        $query = "SELECT `organization` FROM `donations_ltn` GROUP BY `organization` ORDER BY MAX(`entry_date`) DESC LIMIT 50";
        $result = $con->query($query);
        $names = [];
        while ($row = $result->fetch_row()) {
            $names[] = $row[0];
        }
        return $names;
    } catch (Throwable $e) {
        error_log('Foodway getDonationLTNOrganizations failed: ' . $e->getMessage());
        return [];
    } finally {
        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}
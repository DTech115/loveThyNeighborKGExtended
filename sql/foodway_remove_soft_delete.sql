-- Foodway: remove the soft-delete feature (the deleted_at columns and the _active views)
-- Run this once on the existing database. Every saved entry is kept.
-- Run the steps one at a time in phpMyAdmin's SQL tab, starting with STEP 1 by itself.

-- STEP 1: look first.
-- If either count is above 0, those entries are hidden right now and will REAPPEAR in every
-- report once the column is gone. If they are mistakes, remove them in step 2 first.
SELECT COUNT(*) AS hidden_shopping_entries FROM goods_out WHERE deleted_at IS NOT NULL;
SELECT COUNT(*) AS hidden_waste_entries    FROM waste     WHERE deleted_at IS NOT NULL;

-- STEP 2 (only if step 1 found hidden entries you do NOT want back): remove them permanently.
-- There is no undo. Remove the leading "-- " to run.
DELETE FROM goods_out WHERE deleted_at IS NOT NULL;
DELETE FROM waste     WHERE deleted_at IS NOT NULL;

-- STEP 3: remove the views first, then the columns.
DROP VIEW IF EXISTS goods_out_active;
DROP VIEW IF EXISTS waste_active;
ALTER TABLE goods_out DROP COLUMN deleted_at;
ALTER TABLE waste     DROP COLUMN deleted_at;

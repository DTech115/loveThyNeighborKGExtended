-- Foodway: some helpful queries for Love Thy Neighbor
--
-- HOW TO USE: in phpMyAdmin, open the database, click the SQL tab, paste ONE query, click Go.
-- Change the dates in quotes to the period you want. Results can be saved with Export [CSV is fine].
--
-- Always read from the "_active" views [shopping_active, waste_active]. They leave out entries
-- that were marked deleted, so the totals match what the pantry actually did.
--
-- DATE RANGES: use  >= start  AND  < day AFTER the end.  For all of October 2026:
--     entry_date >= '2026-10-01' AND entry_date < '2026-11-01'
-- (BETWEEN '2026-10-01' AND '2026-10-31' would miss everything after midnight on the 31st.)
--
-- WEIGHTS: total_weight is the food weight after the cart is subtracted. scale_weight is the raw reading.


-- =====================================================================
-- 1. HOW MUCH FOOD DID WE RECEIVE EACH MONTH?
-- =====================================================================
-- Goods In has not been built yet, so there is nothing to query. Once it exists, this question
-- uses the same pattern as question 2 below, run against the Goods In table.


-- =====================================================================
-- 2. HOW MUCH FOOD DID WE DISTRIBUTE EACH MONTH? (shopping)
-- =====================================================================
SELECT DATE_FORMAT(entry_date, '%Y-%m') AS month,
       COUNT(*)                         AS visits,
       SUM(total_weight)                AS lbs_distributed
FROM shopping_active
GROUP BY month
ORDER BY month;

-- Same thing for one specific period:
SELECT COUNT(*)          AS visits,
       SUM(total_weight) AS lbs_distributed
FROM shopping_active
WHERE entry_date >= '2026-10-01' AND entry_date < '2026-11-01';


-- =====================================================================
-- 3. HOW MANY POUNDS DID AN AVERAGE HOUSEHOLD RECEIVE?
-- =====================================================================
-- Shared carts split one weight across several households, so we divide by households, not visits.
--   households_served       = households counted on every visit (a household that comes twice counts twice)
--   different_customer_ids  = distinct customer IDs that shopped
--   lbs_per_household_visit = total pounds / households served   (average per household per visit)
--   lbs_per_customer_id     = total pounds / different customer IDs   (average over the whole period)
SELECT SUM(total_weight)                                          AS lbs_distributed,
       COUNT(*)                                                   AS visits,
       SUM(household_count)                                       AS households_served,
       COUNT(DISTINCT customer_id)                                AS different_customer_ids,
       ROUND(SUM(total_weight) / SUM(household_count), 2)         AS lbs_per_household_visit,
       ROUND(SUM(total_weight) / COUNT(DISTINCT customer_id), 2)  AS lbs_per_customer_id
FROM shopping_active
WHERE entry_date >= '2026-10-01' AND entry_date < '2026-11-01';

-- The same averages for every month at once:
SELECT DATE_FORMAT(entry_date, '%Y-%m')                           AS month,
       SUM(total_weight)                                          AS lbs_distributed,
       SUM(household_count)                                       AS households_served,
       COUNT(DISTINCT customer_id)                                AS different_customer_ids,
       ROUND(SUM(total_weight) / SUM(household_count), 2)         AS lbs_per_household_visit,
       ROUND(SUM(total_weight) / COUNT(DISTINCT customer_id), 2)  AS lbs_per_customer_id
FROM shopping_active
GROUP BY month
ORDER BY month;


-- =====================================================================
-- 4. WASTE
-- =====================================================================
-- Waste per month, split into pig food and trash:
SELECT DATE_FORMAT(entry_date, '%Y-%m') AS month,
       waste_type,
       SUM(total_weight)                AS lbs
FROM waste_active
GROUP BY month, waste_type
ORDER BY month, waste_type;


-- =====================================================================
-- 5. ALL FOOD OUT, BY MONTH (shopping + pig food + trash together)
-- =====================================================================
SELECT month, category, SUM(lbs) AS lbs
FROM (
    SELECT DATE_FORMAT(entry_date, '%Y-%m') AS month, 'shopping' AS category, total_weight AS lbs
    FROM shopping_active
    UNION ALL
    SELECT DATE_FORMAT(entry_date, '%Y-%m'), waste_type, total_weight
    FROM waste_active
) AS all_food_out
GROUP BY month, category
ORDER BY month, category;


-- =====================================================================
-- 6. LOOKING THINGS UP
-- =====================================================================
-- The 20 most recent shopping entries:
SELECT * FROM shopping_active ORDER BY entry_date DESC LIMIT 20;

-- Everything entered today:
SELECT * FROM shopping_active
WHERE entry_date >= CURDATE() AND entry_date < CURDATE() + INTERVAL 1 DAY
ORDER BY entry_date;

-- One customer's visits (change 42 to the customer ID):
SELECT * FROM shopping_active WHERE customer_id = 42 ORDER BY entry_date DESC;

-- Pounds per day for a month:
SELECT DATE(entry_date) AS day, COUNT(*) AS visits, SUM(total_weight) AS lbs_distributed
FROM shopping_active
WHERE entry_date >= '2026-10-01' AND entry_date < '2026-11-01'
GROUP BY day
ORDER BY day;

-- Pounds per customer for a period, biggest first:
SELECT customer_id, COUNT(*) AS visits, SUM(total_weight) AS lbs
FROM shopping_active
WHERE entry_date >= '2026-10-01' AND entry_date < '2026-11-01'
GROUP BY customer_id
ORDER BY lbs DESC;


-- =====================================================================
-- 7. FIXING MISTAKES (these CHANGE data, so each one is commented out)
-- =====================================================================
-- Nothing is ever erased. "Deleting" an entry fills in deleted_at, which hides it from the _active
-- views and from every report above. Run a SELECT first to be sure you have the right entry_id.

-- Find the entry:
-- SELECT * FROM shopping WHERE customer_id = 42 ORDER BY entry_date DESC;

-- Hide (delete) it, remove the leading "-- " to run:
-- UPDATE shopping SET deleted_at = NOW() WHERE entry_id = 123;

-- Bring it back:
-- UPDATE shopping SET deleted_at = NULL WHERE entry_id = 123;

-- See everything that has been deleted:
-- SELECT * FROM shopping WHERE deleted_at IS NOT NULL;

-- Waste entries work the same way, using the waste table:
-- UPDATE waste SET deleted_at = NOW() WHERE entry_id = 45;
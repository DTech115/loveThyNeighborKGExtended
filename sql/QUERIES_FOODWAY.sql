-- HOW TO USE
--   1. In phpMyAdmin, open the database & click the SQL tab.
--   2. Copy ONE query [from SELECT to the semicolon] into the box & click Go.
--   3. Change the dates in quotes to the period you want.
--   4. Export to keep the results.
-- GOOD TO KNOW
--   total_weight = pounds after the cart is subtracted [this is what every total uses]
--   Dates = use "on or after the start" & "before the day AFTER the end".
--   All of October 2026 is:
--   entry_date >= '2026-10-01' AND entry_date < '2026-11-01'


-- 1. How much food did we receive each month?
-- Only retail donations exist so far. When more Food In pages are added, put their tables
-- in the spot marked below
SELECT DATE_FORMAT(entry_date, '%Y-%m') AS month,
    SUM(total_weight) AS lbs_received
FROM (
    SELECT entry_date, total_weight FROM donations_retail
    -- UNION ALL SELECT entry_date, total_weight FROM [the next Food In table here]
) AS food_in
GROUP BY month
ORDER BY month;

-- 2. How much food did we distribute each month?
SELECT DATE_FORMAT(entry_date, '%Y-%m') AS month, COUNT(*) AS visits, SUM(total_weight) AS lbs_distributed 
FROM shopping GROUP BY month ORDER BY month;
-- you can also swap shopping for in_house or donations_ltn to see those instead
-- [they have no "visits" worth counting for in_house, so delete that line if you do].


-- 3. How many pounds did an average household receive in a time period?
SELECT SUM(total_weight) AS lbs_distributed, SUM(household_count) AS households_served, 
    ROUND(SUM(total_weight) / SUM(household_count), 2) AS lbs_per_household
FROM shopping
WHERE entry_date >= '2026-10-01' AND entry_date < '2026-11-01';
-- replace SUM(household_count) with COUNT(DISTINCT customer_id) in both places to get pounds 
-- per customer ID over the whole period instead.


-- 4. How much did each retail store give us, & in what categories?
-- [pounds received from each store, split by category, for a time period]
SELECT retail_store, category, SUM(total_weight) AS lbs FROM donations_retail
WHERE entry_date >= '2026-10-01' & entry_date < '2026-11-01'
GROUP BY retail_store, category
ORDER BY retail_store, category;

-- 5. All the food that went out, by month & type
-- Stacks every Food Out table together so one report shows shopping, pig food, trash, in-house use & donations side by side.
SELECT month, type, SUM(lbs) AS lbs
FROM (
    SELECT DATE_FORMAT(entry_date, '%Y-%m') AS month, 'shopping' AS type, total_weight AS lbs
    FROM shopping
    UNION ALL
    SELECT DATE_FORMAT(entry_date, '%Y-%m'), waste_type, total_weight
    FROM waste
    UNION ALL
    SELECT DATE_FORMAT(entry_date, '%Y-%m'), 'in_house', total_weight
    FROM in_house
    UNION ALL
    SELECT DATE_FORMAT(entry_date, '%Y-%m'), 'donations_ltn', total_weight
    FROM donations_ltn
) AS all_food_out
GROUP BY month, type
ORDER BY month, type;

-- 6. Look up entries
-- The 20 most recent shopping visits for one customer [change 42 to the customer ID].
SELECT entry_id, entry_date, customer_id, household_count, scale_weight, total_weight
FROM shopping
WHERE customer_id = 42
ORDER BY entry_date DESC
LIMIT 20;


-- FIXING ANY MISTAKES [these change data, so they are commented out]
-- Recent mistakes are easiest to fix on the site with the "Previous" buttons.
-- For older ones, find the entry_id with a lookup like query 6, then remove the leading "-- " to run:
--   Change a weight: UPDATE shopping SET scale_weight = 140 WHERE entry_id = 123;
--   Remove an entry: DELETE FROM shopping WHERE entry_id = 123;      !!![permanent, there is no undo]!!!
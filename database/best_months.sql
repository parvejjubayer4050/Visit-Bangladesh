-- Suggested best months to visit (check with the team). Safe to run again.
USE vb_site;

DELETE m FROM destination_months m JOIN destinations d ON d.id = m.destination_id
 WHERE d.slug IN ('coxsbazar', 'sundarbans', 'saint-martin', 'sajek', 'sylhet');

INSERT INTO destination_months (destination_id, month)
SELECT d.id, x.month FROM destinations d JOIN (
  SELECT 'coxsbazar' AS slug, 11 AS month UNION ALL SELECT 'coxsbazar', 12 UNION ALL SELECT 'coxsbazar', 1 UNION ALL SELECT 'coxsbazar', 2 UNION ALL SELECT 'coxsbazar', 3
  UNION ALL SELECT 'sundarbans', 11 UNION ALL SELECT 'sundarbans', 12 UNION ALL SELECT 'sundarbans', 1 UNION ALL SELECT 'sundarbans', 2
  UNION ALL SELECT 'saint-martin', 11 UNION ALL SELECT 'saint-martin', 12 UNION ALL SELECT 'saint-martin', 1 UNION ALL SELECT 'saint-martin', 2
  UNION ALL SELECT 'sajek', 9 UNION ALL SELECT 'sajek', 10 UNION ALL SELECT 'sajek', 11 UNION ALL SELECT 'sajek', 12 UNION ALL SELECT 'sajek', 1 UNION ALL SELECT 'sajek', 2
  UNION ALL SELECT 'sylhet', 6 UNION ALL SELECT 'sylhet', 7 UNION ALL SELECT 'sylhet', 8 UNION ALL SELECT 'sylhet', 9 UNION ALL SELECT 'sylhet', 10
) x ON x.slug = d.slug;

SELECT d.name, GROUP_CONCAT(m.month ORDER BY m.month) AS best_months
FROM destinations d JOIN destination_months m ON m.destination_id = d.id GROUP BY d.id;

# Visit Bangladesh

Web Programming 2 term project (Dong-eui University) — a travel guide for Bangladesh built with PHP, MySQL (PDO), HTML, CSS and JavaScript.

## Setup (XAMPP)

1. Put this folder in `htdocs` as `Visit_Bangladesh`.
2. Open phpMyAdmin and import, in this order:
   `database/schema.sql`, `database/seed.sql`, `database/best_months.sql`, `database/admin.sql`
3. Open http://localhost/visit_bangladesh/
4. Admin login: the email and password are written at the top of `database/admin.sql`.

The database settings are in `includes/db.php`.

## Pages

| File | What it does |
|---|---|
| index.php | Homepage: interests, map, featured places, best time to go, newsletter |
| destinations.php | All places with search, interest/region filters, grid or feature view |
| destination.php | One place: photos, hotels, facts, map, nearby places |
| culture.php | Festivals, food and crafts with a month calendar |
| planyourtrip.php | Trip planner (places, dates, hotels) — saves to the database |
| saved.php | Places saved with the heart button |
| register.php / login.php / logout.php | Accounts (password_hash, sessions) |
| dashboard.php | My trips: edit, change status (trip-status.php), delete (trip-delete.php) |
| subscribe.php | Newsletter sign-up |
| admin/ | Admin panel: destinations, hotels, images and users (admins only) |

## Database tables

users, destinations, destination_images, interests, destination_interests, destination_months,
accommodations, trip_plans, trip_stops, newsletter_subscribers

## Security

- PDO prepared statements for every query that uses user input
- password_hash() / password_verify() for accounts
- Session check at the top of protected pages; admin pages also check the role in the database
- htmlspecialchars() on all output
- A CSRF token on every form that changes data
- Uploads: extension check, real-image check, 5 MB limit, unique file names

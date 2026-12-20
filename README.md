# Mini Hotel

Lightweight hotel room and reservation management web application built with **PHP** and **MySQL** (MySQLi).

## Features

- **Client Side:** Browse rooms (`chambres.php`), register/login (`register.php`, `login.php`), and make reservations (`reservations.php`).
- **Admin Dashboard (`admin/`):** Manage rooms (`chambres.php`) and reservations (add, edit, delete).
- **Database Schema:** Included in `database.sql` (`type_chambre`, `client`, `chambre`, `reservation`, `paiement`, `associer`).

## Project Structure

```text
mini-hotel/
├── admin/              # Admin room & reservation CRUD pages
├── connect.php         # MySQLi database connection config
├── database.sql        # Database schema dump
├── index.html          # Landing page
├── indexC.php          # Client dashboard
├── chambres.php        # Room listing
├── reservations.php    # Reservation management
├── login.php / logout.php / register.php
└── *.css / *.js        # Frontend styles and scripts
```

## Getting Started

1. Start Apache and MySQL (e.g., XAMPP / WAMP / Laragon).
2. Import `database.sql` into a MySQL database named `hotel_base_donnees`.
3. Update credentials in `connect.php` if your MySQL setup differs from default (`localhost`, `root`, empty password).
4. Place the folder in your web root (`htdocs/` or `www/`) and open it in your browser.

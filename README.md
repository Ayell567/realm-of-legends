# Realm of Legends: The Lost Kingdom

A 2D single-player, top-down RPG web game built around exploring a fantasy world and developing a character.

## Tech stack

- HTML5 Canvas, CSS3, and Vanilla JavaScript
- PHP with PDO
- MySQL and phpMyAdmin
- XAMPP for local development

## Features implemented

- Player registration and login with hashed passwords
- Character creation with starting stats, progress, and inventory
- Canvas-based Emerald Village and Shadow Forest with keyboard movement, collisions, NPCs, and map travel
- Dark Ruins with stone corridors, torchlight, a one-time treasure chest, and the Shadow Knight final boss
- Turn-based Forest Slime combat, quest progress, and rewards
- Village Merchant shop with server-validated purchases
- Inventory management, consumable Health Potions, and weapon/shield equipment bonuses
- Wild Goblin mini-boss with persistent victory logging
- Final-boss victory screen with saved battle rewards and endgame stats
- XP-based level-ups, Power Strike cooldowns, battle feedback, and synthesized sound effects
- Character HUD showing health, experience, and gold

## Run locally

1. Install XAMPP, place this project in `C:\xampp\htdocs\realm-of-legends`, and start Apache and MySQL.
2. Create a MySQL database named `realm_of_legends` in phpMyAdmin. Import the schema and seed data. If you include a database export in the repository, place a sanitized dump at `database/realm_of_legends.sql`.
3. Import `database/phase9.sql` into the `realm_of_legends` database to seed Dark Ruins and the Shadow Knight and create the per-character treasure record table. The migration is safe to re-run.
4. Copy `config/database.example.php` to `config/database.php` and adjust the connection values if your local setup differs. The example uses host `127.0.0.1`, port `3307`, user `root`, and an empty password. **XAMPP commonly uses port `3306`; use the MySQL port configured on your machine.**
5. Open [http://localhost/realm-of-legends/](http://localhost/realm-of-legends/) in your browser and register an account.

Keep local credentials and private user data out of commits. Review any SQL export and remove real account data before publishing it.

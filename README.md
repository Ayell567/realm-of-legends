# Realm of Legends: The Lost Kingdom

Realm of Legends is a 2D single-player, top-down RPG web game. Explore a fantasy kingdom, develop your hero, and face the Shadow Knight.

## Tech stack

- HTML5 Canvas, CSS3, and Vanilla JavaScript
- PHP with PDO
- MySQL and phpMyAdmin
- XAMPP for local development

## Features

- Account registration and login with securely hashed passwords
- Character creation and saved character progress
- Three explorable maps: Emerald Village, Shadow Forest, and Dark Ruins
- Canvas movement, map transitions, and collision detection
- Village Elder dialogue and the Pembersihan Hutan slime quest
- Merchant shop, inventory, potions, and weapon/shield equipment
- Turn-based combat, Forest Slimes, the Wild Goblin mini-boss, and the Shadow Knight final boss
- XP-based level-ups, Power Strike, battle logs, and combat feedback
- Synthesized Web Audio sound effects with a mute toggle
- One-time treasure chest rewards and a final victory screen
- Automatic position/map saving, including on map travel and page exit

## Local setup

1. Install XAMPP and place the project at `C:\xampp\htdocs\realm-of-legends`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. In phpMyAdmin, create a database named `realm_of_legends` and use `utf8mb4`.
4. Import the SQL files into that database in this order:
   1. `database/schema.sql` — creates the ten core tables.
   2. `database/seed.sql` — inserts the initial maps, items, monsters, and quest.
   3. `database/phase9.sql` — adds the Dark Ruins, Shadow Knight, and persistent treasure table.
   
   The seed and Phase 9 migration are safe to re-run. The SQL files contain catalog data only, not player accounts.
5. Configure `config/database.php` for your local MySQL installation. The current XAMPP settings are host `127.0.0.1`, port `3307`, database `realm_of_legends`, username `root`, and an empty password. If MySQL uses a different port on your machine, update the port value.
6. Open [http://localhost/realm-of-legends/](http://localhost/realm-of-legends/) and register an account.

If `config/database.php` is not present, copy `config/database.example.php` to that path and update its connection values. Do not commit local credentials or SQL exports containing real user/character data.

## Controls

| Input | Action |
| --- | --- |
| `WASD` or Arrow keys | Move |
| `E` | Interact with NPCs or open the nearby chest |
| `I` | Open or close inventory |
| `M` | Mute or unmute audio |
| `Escape` | Close a modal or run from battle |

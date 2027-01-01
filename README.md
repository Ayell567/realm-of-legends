# Realm of Legends: The Lost Kingdom (Grand Expansion)

Realm of Legends is a 2D single-player, top-down RPG web game built with HTML5 Canvas, Vanilla JavaScript, PHP 8 (PDO), and MySQL/MariaDB. Explore **54 interconnected maps across 9 distinct biomes**, forge **+1 to +10 equipment**, solve **10 ancient world puzzles**, and conquer tactical bosses up to the **Astral Archon**.

## Tech Stack

- **Frontend:** HTML5 Canvas (procedural biome layouts + corner minimap + weather particles), CSS3, Vanilla JavaScript, Web Audio API
- **Backend:** PHP 8+ with PDO, repository layer, world graph catalog & CSRF-protected session auth
- **Database:** MySQL / MariaDB (`utf8mb4`)
- **Local Environment:** XAMPP

## Project Structure

```text
realm-of-legends/
├── api/
│   └── game.php                 # JSON controller (travel, fast travel, combat AI, forge, puzzles, chests)
├── character/
│   ├── create.php               # New hero creation page
│   └── dashboard.php            # Character overview (HP/XP bars, gear bonuses, current realm)
├── config/
│   ├── database.example.php     # Template PDO configuration
│   └── database.php             # Local PDO database connection (git-ignored)
├── css/
│   ├── style.css                # Shared design tokens & landing page styles
│   ├── auth.css                 # Authentication & character dashboard styles
│   └── game.css                 # HUD, canvas, tactical battle, forge, atlas & puzzle styles
├── database/
│   ├── install.sql              # Base all-in-one schema + seed
│   ├── expansion.sql            # Grand Expansion migration (54 maps, 30 items, 40 monsters, 9 quests)
│   ├── schema.sql               # Legacy core tables
│   ├── seed.sql                 # Legacy initial seed
│   ├── phase9.sql               # Phase 9 migration
│   └── phase10.sql              # Phase 10 migration
├── game/
│   ├── index.php                # Game page shell & initial world bootstrap
│   ├── audio.js                 # Web Audio SFX (hit, defend, power, forge, puzzle, portal, chest)
│   ├── world-data.js            # 54-map seeded biome layout engine & collision helpers
│   ├── renderer.js              # 10-biome 2D Canvas renderer, weather particles & live minimap
│   └── game.js                  # Overworld enemy AI, modals, Forge, Atlas, Quests & battle loop
├── includes/
│   ├── auth.php                 # Session management, CSRF protection & escaping helpers
│   ├── world_catalog.php        # 54-map bidirectional graph, 9 NPCs, 10 puzzles & 14 chests
│   └── game_repository.php      # Shared PDO queries, +1..+10 forge math & quest chain loader
├── index.php                    # Landing page
├── login.php                    # Player sign-in
├── logout.php                   # Session sign-out
└── register.php                 # Account registration
```

## Expansion Highlights

- **54 Interconnected Maps Across 9 Regions:**
  1. *Emerald Heartland* (Lv 1–3)
  2. *Shadow Wilds* (Lv 2–5)
  3. *Sunken Catacombs* (Lv 5–7)
  4. *Frostpeak Mountains* (Lv 7–10)
  5. *Sunscorch Sands* (Lv 10–13)
  6. *Mire of Whispers* (Lv 13–16)
  7. *Clockwork Bastion* (Lv 16–19)
  8. *Ashen Wastes* (Lv 19–20)
  9. *Astral Sanctum* (Lv 22–25)
- **Non-Duplicate Equipment & Blacksmith Forge (`+1` to `+10`):**
  - Weapons, Shields, Armors, and Relics are purchased **once** (marked *Owned* in the shop—never duplicate clutter!).
  - Upgrade any owned equipment from `+1` to `+10` at Garrick's Blacksmith Forge (`F`), using Gold for `+1..+3` and regional monster materials for `+4..+10`.
- **Smarter Overworld & Tactical Battle AI:**
  - Overworld archetypes: **Patrol** (waypoint guards with vision aggro), **Stalker** (telegraphed lunge bursts), **Ranged** (strafing kiters), and **Guardian** (territory defenders with obstacle-sliding).
  - Tactical combat stances: Enemies use **Telegraphed Heavy Charges** (countered with **Defend** for 65%+ reduction & parry counter-damage!), **Fortified Guard Stances** (shattered by **Power Strike** for `1.95x` critical damage!), and **Low-HP Enrage**.
- **9 Distinct NPCs & 9-Stage Quest Journal (`Q`):** Elders, Quartermasters, Blacksmiths, Sanctuary Healers, Expedition Captains, Relic Scholars, Swamp Alchemists, and Archivists.
- **10 Interactive World Puzzles & 14 Regional Treasure Chests:** Runic Pillar Sequences, 4-Brazier Flame Matrices (Lights-Out), and Sphinx / Clockmaker / Constellation Riddle Obelisks.
- **World Atlas & Waystone Fast-Travel (`Tab`):** Live corner minimap + full 9-region World Atlas with instant teleportation between discovered Waystones.

## Local Setup

1. Start **Apache** and **MySQL** in XAMPP (`127.0.0.1:3307` by default in `config/database.php`).
2. Create the `realm_of_legends` database (`utf8mb4`), then import:
   - `database/install.sql`
   - `database/expansion.sql`
   *(Both scripts are idempotent and safe to run on existing databases without losing user/character progress.)*
3. Open `http://localhost/realm-of-legends/` in your browser.

## Controls

| Input | Action |
| --- | --- |
| `WASD` or Arrow keys | Move |
| `E` | Interact with NPCs, Bosses, Puzzles, Chests, or Waystones |
| `Tab` | Open / Close Kingdom World Atlas & Waystone Fast Travel |
| `F` | Open / Close Blacksmith Gear Forge |
| `Q` | Open / Close Quest Journal |
| `I` | Open / Close Inventory & Equipment |
| `M` | Mute or unmute audio |
| `Escape` | Close modals or flee battle |

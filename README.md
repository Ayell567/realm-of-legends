# Realm of Legends: The Lost Kingdom (Grand Evolution)

Realm of Legends is a 2D single-player, top-down RPG web game built with HTML5 Canvas, Vanilla JavaScript, PHP 8 (PDO), and MySQL/MariaDB. Explore **54 interconnected maps across 9 distinct biomes**, awaken one of **4 Hero Classes**, customize your **Skill Tree**, forge **+10 Runestone-enchanted Legendary gear**, bond with **Companion Pets**, solve **10 ancient puzzles**, and push the **Endless Astral Rift**.

## Tech Stack

- **Frontend:** HTML5 Canvas (10 biomes, day/night lantern lighting, visible weapon/shield sprites, companions, minimap & interactive World Atlas), CSS3, Vanilla JavaScript, Web Audio API (SFX + procedural looping BGM)
- **Backend:** PHP 8+ with PDO, repository/catalog layers, output-buffered JSON API & CSRF-protected session auth
- **Database:** MySQL / MariaDB (`utf8mb4`)
- **Local Environment:** XAMPP

## Project Structure

```text
realm-of-legends/
├── api/
│   └── game.php                 # JSON controller (classes, skills, combat combos, forge, enchanting, alchemy, rift, events)
├── character/
│   ├── create.php               # Hero creation with 4-class picker
│   └── dashboard.php            # Character overview (HP/MP/XP bars, class, title, pet, Rift floor, maps)
├── config/
│   ├── database.example.php     # Template PDO configuration
│   └── database.php             # Local PDO database connection (git-ignored)
├── css/
│   ├── style.css                # Shared design tokens & landing page styles
│   ├── auth.css                 # Auth, class picker, dashboard & leaderboard styles
│   └── game.css                 # HUD, canvas, tactical battle, forge, hero hall, bestiary & atlas styles
├── database/
│   ├── install.sql              # Base all-in-one schema + seed
│   ├── expansion.sql            # 54 maps, 30 items, 40 monsters, 9 quests migration
│   ├── evolution.sql            # Classes, MP, talents, rarity/affix/enchants, alchemy, pets, achievements & Rift
│   ├── schema.sql               # Legacy core tables
│   ├── seed.sql                 # Legacy initial seed
│   ├── phase9.sql               # Phase 9 migration
│   └── phase10.sql              # Phase 10 migration
├── game/
│   ├── index.php                # Game page shell & initial state bootstrap
│   ├── audio.js                 # Web Audio SFX + procedural biome/boss/rift BGM sequencer
│   ├── world-data.js            # 54-map seeded biome layout engine, road clearance & collision helpers
│   ├── renderer.js              # 10-biome renderer, visible gear, companions, lighting, events & minimap
│   └── game.js                  # Dash, AI, encounters, tactical combat & all interactive modals
├── includes/
│   ├── auth.php                 # Session management, CSRF protection & escaping helpers
│   ├── world_catalog.php        # 54-map bidirectional graph, 9 NPCs, 10 puzzles & 14 chests
│   ├── evolution_catalog.php    # Classes, skill tree, pets, runes, affixes, alchemy, achievements & Rift scaling
│   └── game_repository.php      # Shared PDO queries, forge/rarity math, bestiary & progression sync
├── index.php                    # Landing page
├── leaderboard.php              # Hall of Legends ranking page
├── login.php                    # Player sign-in
├── logout.php                   # Session sign-out
└── register.php                 # Account registration
```

## Key Features (Phases 1–6 Complete)

- **4 Playable Hero Classes & MP System:** *Vanguard Knight*, *Shadow Rogue*, *Arcane Battlemage*, and *Verdant Warden* — each with unique passives, 2 Mana skills, and free Class Awakening inside the **Hero Hall (`K`)**.
- **3-Branch Skill Tree (`K`):** Earn 1 Talent Point per level across *Offense*, *Survival*, and *Fortune* (with free Refund All).
- **Elemental Combat & Status Combos:** Burn, Chill, Poison, Bleed, Stun, Barrier, and Fury buffs with **Toxic Detonation**, **Shatter Shock**, and **Lethal Execute** combos, Biome Weaknesses (+35%), Critical Hits, and Parry counters (`Defend`).
- **Overworld Dash (`Space`/`Shift`), Visible Gear & Atmosphere:** Dash with dust trails and trap i-frames, see your equipped weapon/shield (and elemental enchant glow) on your hero, experience day/night lantern lighting, **Boss Entrance Banners**, and toggleable **procedural BGM & SFX**.
- **Forge, Runestone Enchanting & Alchemy (`F`):** Non-duplicate equipment upgraded `+1` to `+10`, **5 Elemental Runestones** promoting gear rarity up to **Legendary** with random affixes, and **Alchemy Cauldron** brewing tactical elixirs.
- **4 Unlockable Companion Pets:** *Glow Wisp*, *Frost Wolf Pup*, *Clockwork Owl*, and *Ember Hatchling* visibly follow behind you and provide passive/combat assists.
- **Living World Events:** Catch fleeing **Golden Treasure Goblins** with Dash or commune with **Shrines of Fortune**.
- **54 Maps, Interactive Graphical World Atlas (`Tab`), 10 Puzzles & 9-Stage Quests (`Q`).**
- **Endgame Replayability:** **Endless Astral Rift (`R`)**, **Monster Bestiary (`B`)** with Species Mastery (+10% dmg), **16 Achievements & Equipable Titles**, and **Hall of Legends (`leaderboard.php`)**.

## Local Setup

1. Start **Apache** and **MySQL** in XAMPP (`127.0.0.1:3307` by default in `config/database.php`).
2. Create the `realm_of_legends` database (`utf8mb4`), then import in order:
   - `database/install.sql`
   - `database/expansion.sql`
   - `database/evolution.sql`
   *(All three scripts are idempotent and preserve existing users and character progress.)*
3. Open `http://localhost/realm-of-legends/` in your browser.

## Controls

| Input | Action |
| --- | --- |
| `WASD` or Arrow keys | Move |
| `Space` or `Shift` | Dash (brief trap invulnerability + catch Treasure Goblins) |
| `E` | Interact with NPCs, Bosses, Puzzles, Chests, Shrines, or Waystones |
| `Tab` | Open / Close Interactive Kingdom World Atlas & Waystone Fast Travel |
| `K` | Open / Close Hero Hall (Skill Tree, Classes, Companions, Achievements & Titles) |
| `F` | Open / Close Blacksmith Forge, Runestone Enchanting & Alchemy Cauldron |
| `R` | Open / Close Endless Astral Rift |
| `B` | Open / Close Monster Bestiary |
| `Q` | Open / Close Quest Journal |
| `I` | Open / Close Inventory & Equipment |
| `M` | Mute / Unmute SFX |
| `Escape` | Close modals or flee battle |

<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/game_repository.php';
requireLogin();

$player = gameLoadPlayer($pdo, currentUserId());

if (!$player) {
    $characterStatement = $pdo->prepare(
        'SELECT id FROM characters WHERE user_id = :user_id LIMIT 1'
    );
    $characterStatement->execute(['user_id' => currentUserId()]);

    if (!$characterStatement->fetch()) {
        header('Location: ../character/create.php');
        exit;
    }

    http_response_code(500);
    exit('Unable to load character progress. Import database/expansion.sql and database/evolution.sql, then reload.');
}

$characterId = (int) $player['id'];
$currentMapId = (int) $player['current_map_id'];

gameRecordDiscovery($pdo, $characterId, 1);
gameRecordDiscovery($pdo, $characterId, $currentMapId);

$mapsById = gameLoadAllMaps($pdo);
if (count($mapsById) < 4 || !isset($mapsById[$currentMapId])) {
    http_response_code(500);
    exit('World map data is incomplete. Import database/expansion.sql, then reload this page.');
}

$currentMap = $mapsById[$currentMapId];
$worldGraph = worldBuildGraph($mapsById);
$allMonsters = gameLoadAllMonsters($pdo);
$currentMapMonsters = worldMonstersForMap($currentMap, $allMonsters);
$currentMapTraps = worldTrapsForMap($currentMapId, $currentMap['biome'], $currentMap['difficulty']);

$defeatedMonsterIds = gameLoadDefeatedMonsterIds($pdo, $characterId);
$discoveredMapIds = gameLoadDiscoveries($pdo, $characterId);
$solvedPuzzles = gameLoadSolvedPuzzles($pdo, $characterId);
$openedTreasures = gameLoadOpenedTreasures($pdo, $characterId);
$questChain = gameLoadQuestChain($pdo, $characterId);
$headlineQuest = gameActiveHeadlineQuest($questChain);

$potion = gameLoadPotions($pdo, $characterId);
$shopItems = gameLoadShopItems($pdo);
$inventory = gameLoadInventory($pdo, $characterId);
$unlockedCompanions = gameSyncCompanions($pdo, $player, $discoveredMapIds, $solvedPuzzles, $defeatedMonsterIds);
$unlockedAchievements = gameSyncAchievements($pdo, $player, $discoveredMapIds, $solvedPuzzles, $defeatedMonsterIds, $inventory);
$bestiary = gameLoadBestiary($pdo, $characterId, $allMonsters, $mapsById);
$gameCsrfToken = csrfToken('game_csrf_token');

$maxHp = max(1, (int) $player['max_hp']);
$hp = max(0, min($maxHp, (int) $player['hp']));
$maxMp = max(1, (int) ($player['max_mp'] ?? 60));
$mp = max(0, min($maxMp, (int) ($player['mp'] ?? 60)));

$activeBattle = $_SESSION['active_battle'] ?? null;
if (
    !is_array($activeBattle) ||
    (int) ($activeBattle['character_id'] ?? 0) !== $characterId ||
    ((empty($activeBattle['is_rift'])) && (int) ($activeBattle['map_id'] ?? 0) !== $currentMapId) ||
    (int) ($activeBattle['monster_xp_reward'] ?? 0) <= 0
) {
    unset($_SESSION['active_battle']);
    $activeBattle = null;
}

// Sanitize puzzle hints/nodes for client rendering without exposing answerIndex or sequence solution arrays
$clientPuzzles = [];
foreach (worldPuzzles() as $key => $pz) {
    $clientPuzzles[$key] = [
        'key' => $pz['key'],
        'mapId' => (int) $pz['mapId'],
        'type' => $pz['type'],
        'title' => $pz['title'],
        'x' => (int) $pz['x'],
        'y' => (int) $pz['y'],
        'hint' => $pz['hint'],
        'nodes' => $pz['nodes'] ?? null,
        'initial' => $pz['initial'] ?? null,
        'choices' => $pz['choices'] ?? null,
        'goldReward' => (int) $pz['goldReward'],
        'xpReward' => (int) $pz['xpReward'],
    ];
}

$playerState = array_merge(gamePlayerState($player, (int) $potion['quantity']), [
    'id' => $characterId,
    'x' => (float) $player['pos_x'],
    'y' => (float) $player['pos_y'],
]);

$gameData = [
    'player' => $playerState,
    'map' => [
        'id' => $currentMapId,
        'name' => $currentMap['name'],
        'region' => $currentMap['region'],
        'biome' => $currentMap['biome'],
        'width' => 800,
        'height' => 600,
        'level' => (int) $currentMap['level'],
        'difficulty' => $currentMap['difficulty'],
        'hasWaystone' => (bool) $currentMap['hasWaystone'],
        'monsters' => $currentMapMonsters,
        'traps' => $currentMapTraps,
    ],
    'worldMaps' => array_values($mapsById),
    'worldGraph' => $worldGraph,
    'npcs' => worldNpcs(),
    'puzzles' => array_values($clientPuzzles),
    'treasures' => array_values(worldTreasures()),
    'classes' => evolutionClasses(),
    'talents' => evolutionTalents(),
    'companions' => evolutionCompanions(),
    'runes' => evolutionRunes(),
    'affixes' => evolutionAffixes(),
    'rarities' => evolutionRarityMultipliers(),
    'alchemyRecipes' => evolutionAlchemyRecipes(),
    'achievements' => evolutionAchievements(),
    'unlockedCompanions' => $unlockedCompanions,
    'unlockedAchievements' => $unlockedAchievements,
    'bestiary' => $bestiary,
    'discoveredMapIds' => $discoveredMapIds,
    'solvedPuzzles' => $solvedPuzzles,
    'openedTreasures' => $openedTreasures,
    'defeatedMonsterIds' => $defeatedMonsterIds,
    'darkRuinsUnlocked' => (bool) $player['dark_ruins_unlocked'],
    'ashenCitadelUnlocked' => (bool) $player['ashen_citadel_unlocked'],
    'astralUnlocked' => in_array(9, $defeatedMonsterIds, true),
    'stage2Status' => gameStage2SealStatus($allMonsters, $mapsById, $defeatedMonsterIds),
    'quest' => $headlineQuest,
    'quests' => $questChain,
    'shopItems' => $shopItems,
    'inventory' => $inventory,
    'potion' => [
        'id' => (int) $potion['item_id'],
        'quantity' => (int) $potion['quantity'],
    ],
    'csrfToken' => $gameCsrfToken,
    'activeBattle' => $activeBattle ? [
        'isRift' => !empty($activeBattle['is_rift']),
        'riftFloor' => (int) ($activeBattle['rift_floor'] ?? 0),
        'monsterId' => (int) ($activeBattle['monster_id'] ?? 1),
        'monsterName' => (string) ($activeBattle['monster_name'] ?? 'Monster'),
        'slimeIndex' => (int) ($activeBattle['slime_index'] ?? -1),
        'monsterHp' => (int) $activeBattle['monster_hp'],
        'monsterMaxHp' => (int) ($activeBattle['monster_max_hp'] ?? $activeBattle['monster_hp']),
        'isBoss' => !empty($activeBattle['monster_is_boss']),
        'bossPhase' => (int) ($activeBattle['boss_phase'] ?? 1),
        'weakness' => $activeBattle['monster_weakness'] ?? null,
        'mastered' => !empty($activeBattle['species_mastered']),
        'statuses' => (object) ($activeBattle['monster_statuses'] ?? []),
        'playerBarrier' => (int) ($activeBattle['player_barrier'] ?? 0),
        'playerFuryTurns' => (int) ($activeBattle['player_fury_turns'] ?? 0),
        'playerVulnerableTurns' => (int) ($activeBattle['player_vulnerable_turns'] ?? 0),
        'intent' => (string) ($activeBattle['enemy_intent'] ?? 'normal'),
        'powerStrikeCooldown' => (int) ($activeBattle['power_strike_cooldown'] ?? 0),
    ] : null,
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($currentMap['name']) ?> | Realm of Legends</title>
    <link rel="stylesheet" href="../css/style.css?v=<?= @filemtime(__DIR__ . '/../css/style.css') ?: 1 ?>">
    <link rel="stylesheet" href="../css/game.css?v=<?= @filemtime(__DIR__ . '/../css/game.css') ?: 1 ?>">
</head>
<body class="game-body">
    <main class="game-layout">
        <div class="level-up-toast" id="level-up-toast" role="status" aria-live="assertive" hidden></div>
        <div class="treasure-toast" id="treasure-toast" role="status" aria-live="assertive" hidden></div>

        <header class="game-hud">
            <div class="hud-identity">
                <span class="hud-kicker" id="hud-title-class"><?= e($playerState['activeTitle']) ?> · <?= e($playerState['className']) ?></span>
                <strong><?= e($player['name']) ?></strong>
                <span class="hud-level" id="hud-level">Lv. <?= (int) $player['level'] ?></span>
            </div>

            <div class="hud-vitals">
                <div class="vital-labels"><span>HP</span><span id="hud-hp-text"><?= $hp ?> / <?= $maxHp ?></span></div>
                <div class="hp-track" role="meter" aria-label="Health" aria-valuemin="0"
                     id="hud-hp-meter" aria-valuemax="<?= $maxHp ?>" aria-valuenow="<?= $hp ?>">
                    <span id="hud-hp-bar" style="width: <?= (int) round(($hp / $maxHp) * 100) ?>%"></span>
                </div>
                <div class="vital-labels vital-labels-mp"><span>MP</span><span id="hud-mp-text"><?= $mp ?> / <?= $maxMp ?></span></div>
                <div class="mp-track" role="meter" aria-label="Mana" aria-valuemin="0"
                     id="hud-mp-meter" aria-valuemax="<?= $maxMp ?>" aria-valuenow="<?= $mp ?>">
                    <span id="hud-mp-bar" style="width: <?= (int) round(($mp / $maxMp) * 100) ?>%"></span>
                </div>
            </div>

            <div class="hud-resource"><span>XP</span><strong id="hud-xp"><?= (int) $player['xp'] ?></strong></div>
            <div class="hud-resource"><span>Gold</span><strong id="hud-gold"><?= (int) $player['gold'] ?></strong></div>

            <div class="hud-actions">
                <span class="save-indicator" id="save-indicator" role="status" aria-live="polite" hidden>Saved</span>
                <button class="hud-inventory-button" id="worldmap-toggle" type="button">Atlas <kbd>Tab</kbd></button>
                <button class="hud-inventory-button" id="hero-toggle" type="button">
                    Hero <kbd>K</kbd><span class="talent-dot" id="talent-dot" <?= $playerState['talentPoints'] > 0 ? '' : 'hidden' ?>></span>
                </button>
                <button class="hud-inventory-button" id="forge-toggle" type="button">Forge <kbd>F</kbd></button>
                <button class="hud-inventory-button" id="rift-toggle" type="button">Rift <kbd>R</kbd></button>
                <button class="hud-inventory-button" id="bestiary-toggle" type="button">Bestiary <kbd>B</kbd></button>
                <button class="hud-inventory-button" id="quests-toggle" type="button">Quests <kbd>Q</kbd></button>
                <button class="hud-inventory-button" id="inventory-toggle" type="button">Pack <kbd>I</kbd></button>
                <button class="hud-sound-button" id="bgm-toggle" type="button" aria-pressed="false">BGM</button>
                <button class="hud-sound-button" id="sound-toggle" type="button" aria-pressed="false">SFX</button>
                <button class="hud-sound-button" id="view-mode-toggle" type="button" aria-pressed="false" title="Maximize or minimize game view (V)">⛶ Max <kbd>V</kbd></button>
                <a class="hud-back" href="../character/dashboard.php">Dashboard</a>
            </div>
        </header>

        <section class="world-panel" aria-labelledby="world-title">
            <div class="world-heading">
                <div>
                    <span class="hud-kicker" id="world-region"><?= e($currentMap['region']) ?> · <?= count($discoveredMapIds) ?>/<?= count($mapsById) ?> Realms Discovered</span>
                    <h1 id="world-title"><?= e($currentMap['name']) ?></h1>
                </div>
                <div class="world-heading-tools">
                    <span class="world-coordinate" id="world-coordinate" aria-live="polite"></span>
                    <button class="world-view-button" id="world-view-toggle" type="button" aria-pressed="false" title="Maximize or minimize game view (V)">⛶ Maximize</button>
                </div>
            </div>

            <div class="quest-tracker" id="quest-tracker" aria-live="polite">
                <strong id="quest-title"><?= e($headlineQuest['title']) ?></strong>
                <span id="quest-counter"></span>
            </div>

            <div class="canvas-frame">
                <canvas id="game-canvas" width="800" height="600"
                        aria-label="<?= e($currentMap['name']) ?> game world">
                    Your browser does not support the HTML canvas.
                </canvas>
                <div class="map-transition" id="map-transition" aria-hidden="true"></div>
                <div class="trap-flash" id="trap-flash" aria-hidden="true"></div>

                <div class="canvas-audio-toast" id="canvas-audio-toast" role="status" aria-live="polite" aria-hidden="true">
                    <span class="canvas-audio-icon" id="canvas-audio-icon" aria-hidden="true">🔊</span>
                    <span class="canvas-audio-label" id="canvas-audio-label">Sound Unmuted</span>
                </div>

                <!-- Boss Entrance Cutscene Banner -->
                <div class="boss-banner" id="boss-banner" role="alert" aria-live="assertive" hidden>
                    <span class="boss-banner-kicker">Region Sovereign Approaches</span>
                    <h2 id="boss-banner-title">BOSS</h2>
                    <p id="boss-banner-sub"></p>
                </div>

                <div class="interaction-prompt" id="interaction-prompt" hidden>
                    <span>Press</span> <kbd>E</kbd> <span>to interact</span>
                </div>

                <!-- Dynamic NPC Dialogue Modal -->
                <section class="dialogue-box" id="npc-dialogue" role="dialog"
                         aria-labelledby="npc-dialogue-title" hidden>
                    <div class="dialogue-heading">
                        <div>
                            <span class="dialogue-kicker" id="npc-dialogue-role">Emerald Village</span>
                            <h2 id="npc-dialogue-title">Village Elder</h2>
                        </div>
                        <button class="dialogue-close" id="dialogue-close" type="button"
                                aria-label="Close dialogue">&times;</button>
                    </div>
                    <p id="npc-dialogue-body"></p>
                    <p class="quest-introduction" id="npc-dialogue-hint"></p>
                    <div class="dialogue-actions" id="npc-dialogue-actions"></div>
                </section>

                <!-- Tactical Turn-Based Battle Modal -->
                <section class="battle-overlay" id="battle-overlay" role="dialog"
                         aria-labelledby="battle-title" aria-modal="true" hidden>
                    <div class="battle-card">
                        <div class="battle-heading">
                            <span class="dialogue-kicker" id="battle-kicker">Turn-based encounter</span>
                            <h2 id="battle-title">A monster attacks!</h2>
                            <div class="battle-badges-row">
                                <span class="battle-intent-badge" id="battle-intent-badge" hidden></span>
                                <span class="battle-weakness-badge" id="battle-monster-weakness" hidden></span>
                                <span class="battle-combo-flash" id="battle-combo-flash" hidden></span>
                            </div>
                        </div>
                        <div class="battle-combatants">
                            <div class="combatant" id="player-combatant">
                                <div class="combatant-label">
                                    <strong id="battle-player-name"></strong>
                                    <span id="battle-player-hp-text"></span>
                                </div>
                                <div class="battle-hp-track"><span id="battle-player-hp-bar"></span></div>
                                <div class="battle-mp-track"><span id="battle-player-mp-bar"></span></div>
                                <div class="combatant-meta">
                                    <span id="battle-player-mp-text" class="mp-mini-label"></span>
                                    <span id="battle-player-barrier" class="status-chip is-barrier" hidden></span>
                                    <span id="battle-player-fury" class="status-chip is-fury" hidden></span>
                                    <span id="battle-player-vuln" class="status-chip is-vuln" hidden></span>
                                </div>
                                <span class="floating-feedback damage-feedback" id="player-damage-float" aria-hidden="true"></span>
                                <span class="floating-feedback heal-feedback" id="player-heal-float" aria-hidden="true"></span>
                            </div>
                            <div class="battle-versus">VS</div>
                            <div class="combatant" id="monster-combatant">
                                <div class="boss-portrait-wrap" id="boss-portrait-wrap" hidden>
                                    <canvas id="battle-boss-portrait" width="160" height="160" aria-label="Boss portrait"></canvas>
                                    <span class="boss-phase-badge" id="boss-phase-badge" hidden>Phase 1</span>
                                </div>
                                <div class="combatant-label">
                                    <strong id="battle-monster-name">Monster</strong>
                                    <span id="battle-monster-hp-text"></span>
                                </div>
                                <div class="battle-hp-track monster-hp-track"><span id="battle-monster-hp-bar"></span></div>
                                <div class="combatant-meta" id="battle-monster-statuses"></div>
                                <span class="floating-feedback damage-feedback" id="monster-damage-float" aria-hidden="true"></span>
                            </div>
                        </div>
                        <p class="battle-log" id="battle-log" aria-live="polite">Choose your action.</p>

                        <div class="battle-skills-row" id="battle-skills-row">
                            <button type="button" class="battle-action battle-skill" id="battle-skill-1">Skill 1</button>
                            <button type="button" class="battle-action battle-skill" id="battle-skill-2">Skill 2</button>
                        </div>

                        <div class="battle-actions battle-actions-5">
                            <button type="button" class="battle-action battle-attack" id="battle-attack">Attack</button>
                            <button type="button" class="battle-action battle-power" id="battle-power">Power Strike</button>
                            <button type="button" class="battle-action battle-defend" id="battle-defend">Defend</button>
                            <button type="button" class="battle-action" id="battle-potion">
                                Potion <span id="battle-potion-count"></span>
                            </button>
                            <button type="button" class="battle-action battle-run" id="battle-run">Run</button>
                        </div>
                        <div class="battle-rift-next" id="battle-rift-next" hidden>
                            <button type="button" class="item-action" id="rift-next-floor-btn">Continue to Next Rift Floor →</button>
                        </div>
                    </div>
                </section>

                <!-- Merchant Quartermaster Modal -->
                <section class="feature-modal" id="shop-overlay" role="dialog"
                         aria-labelledby="shop-title" aria-modal="true" hidden>
                    <div class="feature-modal-card">
                        <div class="feature-modal-heading">
                            <div>
                                <span class="dialogue-kicker">Quartermaster Supplies</span>
                                <h2 id="shop-title">Merchant Wares</h2>
                            </div>
                            <div class="feature-modal-tools">
                                <span>Gold: <strong id="shop-gold"><?= (int) $player['gold'] ?></strong></span>
                                <button class="item-action" id="shop-open-forge" type="button">Forge / Alchemy</button>
                                <button class="dialogue-close" id="shop-close" type="button"
                                        aria-label="Close shop">&times;</button>
                            </div>
                        </div>
                        <p class="feature-modal-intro">Equipment is bought once—upgrade, enchant with Runestones, and brew potions at the Forge!</p>
                        <div class="shop-filter-tabs" id="shop-filter-tabs">
                            <button type="button" class="filter-tab is-active" data-filter="all">All</button>
                            <button type="button" class="filter-tab" data-filter="potion">Potions</button>
                            <button type="button" class="filter-tab" data-filter="weapon">Weapons</button>
                            <button type="button" class="filter-tab" data-filter="shield">Shields</button>
                            <button type="button" class="filter-tab" data-filter="armor">Armor</button>
                            <button type="button" class="filter-tab" data-filter="relic">Relics</button>
                        </div>
                        <div class="shop-items" id="shop-items"></div>
                    </div>
                </section>

                <!-- Blacksmith Upgrade Forge, Runestone Enchanting & Alchemy Modal -->
                <section class="feature-modal" id="forge-overlay" role="dialog"
                         aria-labelledby="forge-title" aria-modal="true" hidden>
                    <div class="feature-modal-card feature-modal-wide">
                        <div class="feature-modal-heading">
                            <div>
                                <span class="dialogue-kicker">Temper · Enchant · Alchemy</span>
                                <h2 id="forge-title">Blacksmith Forge &amp; Cauldron</h2>
                            </div>
                            <div class="feature-modal-tools">
                                <span>Gold: <strong id="forge-gold"><?= (int) $player['gold'] ?></strong></span>
                                <button class="dialogue-close" id="forge-close" type="button"
                                        aria-label="Close forge">&times;</button>
                            </div>
                        </div>
                        <div class="shop-filter-tabs" id="forge-tabs">
                            <button type="button" class="filter-tab is-active" data-forge-tab="upgrade">Upgrade (+1..+10)</button>
                            <button type="button" class="filter-tab" data-forge-tab="enchant">Runestone Enchant</button>
                            <button type="button" class="filter-tab" data-forge-tab="alchemy">Alchemy Cauldron</button>
                        </div>
                        <p class="feature-modal-intro" id="forge-intro"></p>
                        <div class="inventory-items" id="forge-items"></div>
                    </div>
                </section>

                <!-- Hero Hub Modal (Skill Tree, Classes, Companions, Achievements & Titles) -->
                <section class="feature-modal" id="hero-overlay" role="dialog"
                         aria-labelledby="hero-title" aria-modal="true" hidden>
                    <div class="feature-modal-card feature-modal-wide">
                        <div class="feature-modal-heading">
                            <div>
                                <span class="dialogue-kicker" id="hero-kicker">Specialization &amp; Legacy</span>
                                <h2 id="hero-title">Hero Hall</h2>
                            </div>
                            <div class="feature-modal-tools">
                                <span id="hero-talent-points">Points: <strong>0</strong></span>
                                <button class="dialogue-close" id="hero-close" type="button"
                                        aria-label="Close hero hall">&times;</button>
                            </div>
                        </div>
                        <div class="shop-filter-tabs" id="hero-tabs">
                            <button type="button" class="filter-tab is-active" data-hero-tab="talents">Skill Tree</button>
                            <button type="button" class="filter-tab" data-hero-tab="classes">Class Awakening</button>
                            <button type="button" class="filter-tab" data-hero-tab="companions">Companions</button>
                            <button type="button" class="filter-tab" data-hero-tab="achievements">Achievements &amp; Titles</button>
                        </div>
                        <div id="hero-content"></div>
                    </div>
                </section>

                <!-- Inventory Modal -->
                <section class="feature-modal" id="inventory-overlay" role="dialog"
                         aria-labelledby="inventory-title" aria-modal="true" hidden>
                    <div class="feature-modal-card">
                        <div class="feature-modal-heading">
                            <div>
                                <span class="dialogue-kicker">Adventurer's Pack</span>
                                <h2 id="inventory-title">Inventory &amp; Gear</h2>
                            </div>
                            <button class="dialogue-close" id="inventory-close" type="button"
                                    aria-label="Close inventory">&times;</button>
                        </div>
                        <p class="inventory-stat-line" id="inventory-stat-line"></p>
                        <div class="inventory-items" id="inventory-items"></div>
                    </div>
                </section>

                <!-- Graphical Parchment World Atlas & Waystone Fast-Travel Modal -->
                <section class="feature-modal" id="worldmap-overlay" role="dialog"
                         aria-labelledby="worldmap-title" aria-modal="true" hidden>
                    <div class="feature-modal-card feature-modal-wide">
                        <div class="feature-modal-heading">
                            <div>
                                <span class="dialogue-kicker">15 Regions · 84 Maps · Stage 1 &amp; Stage 2 Atlas</span>
                                <h2 id="worldmap-title">Kingdom World Atlas</h2>
                            </div>
                            <button class="dialogue-close" id="worldmap-close" type="button"
                                    aria-label="Close world atlas">&times;</button>
                        </div>
                        <p class="feature-modal-intro" id="worldmap-summary"></p>
                        <div class="atlas-canvas-wrap">
                            <canvas id="atlas-canvas" width="720" height="310" aria-label="Interactive world map"></canvas>
                        </div>
                        <div class="atlas-regions" id="atlas-regions"></div>
                    </div>
                </section>

                <!-- Monster Bestiary Modal -->
                <section class="feature-modal" id="bestiary-overlay" role="dialog"
                         aria-labelledby="bestiary-title" aria-modal="true" hidden>
                    <div class="feature-modal-card feature-modal-wide">
                        <div class="feature-modal-heading">
                            <div>
                                <span class="dialogue-kicker"><?= count($allMonsters) ?> Creatures · Species Mastery (+10% Damage)</span>
                                <h2 id="bestiary-title">Monster Bestiary</h2>
                            </div>
                            <button class="dialogue-close" id="bestiary-close" type="button"
                                    aria-label="Close bestiary">&times;</button>
                        </div>
                        <p class="feature-modal-intro">Master a species by slaying 3 (or 1 Boss) to gain +10% permanent damage against it.</p>
                        <div class="bestiary-grid" id="bestiary-grid"></div>
                    </div>
                </section>

                <!-- Endless Astral Rift Modal -->
                <section class="feature-modal" id="rift-overlay" role="dialog"
                         aria-labelledby="rift-title" aria-modal="true" hidden>
                    <div class="feature-modal-card">
                        <div class="feature-modal-heading">
                            <div>
                                <span class="dialogue-kicker">Infinite Scaling Endgame</span>
                                <h2 id="rift-title">Endless Astral Rift</h2>
                            </div>
                            <button class="dialogue-close" id="rift-close" type="button"
                                    aria-label="Close astral rift">&times;</button>
                        </div>
                        <div class="rift-card">
                            <p id="rift-summary"></p>
                            <div class="rift-controls">
                                <label for="rift-floor-input">Choose Floor</label>
                                <input id="rift-floor-input" type="number" min="1" value="1">
                                <button type="button" class="item-action" id="rift-enter-btn">Enter Rift Battle</button>
                            </div>
                            <p class="feature-modal-intro">
                                Every 5th floor spawns a Rift Sovereign Boss with guaranteed rare Forge Materials!
                                Compare records on the <a class="inline-gold-link" href="../leaderboard.php">Hall of Legends</a>.
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Quest Journal Modal -->
                <section class="feature-modal" id="quests-overlay" role="dialog"
                         aria-labelledby="quests-title" aria-modal="true" hidden>
                    <div class="feature-modal-card">
                        <div class="feature-modal-heading">
                            <div>
                                <span class="dialogue-kicker">Chronicle of the Nine Realms</span>
                                <h2 id="quests-title">Quest Journal</h2>
                            </div>
                            <button class="dialogue-close" id="quests-close" type="button"
                                    aria-label="Close quest journal">&times;</button>
                        </div>
                        <div class="quest-list" id="quest-list"></div>
                    </div>
                </section>

                <!-- Ancient Puzzle Altar Modal -->
                <section class="feature-modal" id="puzzle-overlay" role="dialog"
                         aria-labelledby="puzzle-title" aria-modal="true" hidden>
                    <div class="feature-modal-card">
                        <div class="feature-modal-heading">
                            <div>
                                <span class="dialogue-kicker">Ancient Mechanism</span>
                                <h2 id="puzzle-title">Runic Puzzle</h2>
                            </div>
                            <button class="dialogue-close" id="puzzle-close" type="button"
                                    aria-label="Close puzzle">&times;</button>
                        </div>
                        <p class="quest-introduction" id="puzzle-hint"></p>
                        <div class="puzzle-stage" id="puzzle-stage"></div>
                        <p class="feature-modal-intro" id="puzzle-feedback"></p>
                    </div>
                </section>

                <!-- Mysterious Shrine Event Modal -->
                <section class="feature-modal" id="shrine-overlay" role="dialog"
                         aria-labelledby="shrine-title" aria-modal="true" hidden>
                    <div class="feature-modal-card">
                        <div class="feature-modal-heading">
                            <div>
                                <span class="dialogue-kicker">Random World Event</span>
                                <h2 id="shrine-title">Shrine of Fortune</h2>
                            </div>
                            <button class="dialogue-close" id="shrine-close" type="button"
                                    aria-label="Close shrine">&times;</button>
                        </div>
                        <p class="feature-modal-intro">A radiant altar hums with ancient energy. Choose your offering:</p>
                        <div class="shrine-choices">
                            <button type="button" class="puzzle-node-btn" id="shrine-blessing-btn">
                                ✨ Pray for Blessing<br><small>Restore 100% HP &amp; MP</small>
                            </button>
                            <button type="button" class="puzzle-node-btn" id="shrine-sacrifice-btn">
                                🩸 Blood Pact<br><small>Pay 22% HP for Gold &amp; 2× Materials</small>
                            </button>
                        </div>
                    </div>
                </section>

                <!-- Stage 2 Eclipse Gate Seal Checklist Modal -->
                <section class="feature-modal" id="stage2-gate-overlay" role="dialog"
                         aria-labelledby="stage2-gate-title" aria-modal="true" hidden>
                    <div class="feature-modal-card feature-modal-wide">
                        <div class="feature-modal-heading">
                            <div>
                                <span class="dialogue-kicker">Stage 2: The Shattered Beyond</span>
                                <h2 id="stage2-gate-title">Advanced Eclipse Gate Seals</h2>
                            </div>
                            <button class="dialogue-close" id="stage2-gate-close" type="button"
                                    aria-label="Close seal checklist">&times;</button>
                        </div>
                        <p class="feature-modal-intro" id="stage2-gate-summary"></p>
                        <div class="seal-checklist-grid" id="stage2-seal-list"></div>
                    </div>
                </section>

                <!-- Final Victory Modal -->
                <section class="victory-overlay" id="victory-overlay" role="dialog"
                         aria-labelledby="victory-title" aria-modal="true" hidden>
                    <div class="victory-card">
                        <span class="victory-kicker" id="victory-kicker">The Lost Kingdom Reclaimed</span>
                        <h2 id="victory-title">VICTORY</h2>
                        <p class="victory-subtitle" id="victory-subtitle">Champion of the Nine Realms!</p>
                        <div class="victory-stats">
                            <div><strong id="final-level">1</strong><span>Level</span></div>
                            <div><strong id="final-gold">0</strong><span>Gold</span></div>
                            <div><strong id="final-monsters">0</strong><span>Victories</span></div>
                        </div>
                        <div class="victory-actions">
                            <button class="victory-continue victory-stage2-btn" id="victory-return-village" type="button" hidden>
                                ✦ Return to Emerald Village — Enter Stage 2
                            </button>
                            <button class="victory-continue" id="continue-exploring" type="button">
                                Continue Exploring
                            </button>
                            <a href="../leaderboard.php">Hall of Legends</a>
                            <a href="../character/dashboard.php">Return to Dashboard</a>
                        </div>
                    </div>
                </section>
            </div>

            <p class="game-status" id="game-status" role="status" aria-live="polite" hidden></p>
            <ul class="control-legend" aria-label="Game controls">
                <li><kbd>WASD / Arrows</kbd><span>Move</span></li>
                <li><kbd>Space / Shift</kbd><span>Dash</span></li>
                <li><kbd>E</kbd><span>Interact</span></li>
                <li><kbd>Tab</kbd><span>Atlas</span></li>
                <li><kbd>K</kbd><span>Hero / Skills</span></li>
                <li><kbd>F</kbd><span>Forge / Alchemy</span></li>
                <li><kbd>R</kbd><span>Rift</span></li>
                <li><kbd>B</kbd><span>Bestiary</span></li>
                <li><kbd>Q</kbd><span>Quests</span></li>
                <li><kbd>I</kbd><span>Pack</span></li>
                <li><kbd>M</kbd><span>Mute</span></li>
                <li><kbd>V</kbd><span>Max / Min</span></li>
                <li><kbd>Esc</kbd><span>Close / Flee</span></li>
            </ul>
        </section>
    </main>

    <script id="game-data" type="application/json"><?= json_encode(
        $gameData,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
    ) ?></script>
    <script src="audio.js?v=<?= @filemtime(__DIR__ . '/audio.js') ?: 1 ?>" defer></script>
    <script src="world-data.js?v=<?= @filemtime(__DIR__ . '/world-data.js') ?: 1 ?>" defer></script>
    <script src="boss-art.js?v=<?= @filemtime(__DIR__ . '/boss-art.js') ?: 1 ?>" defer></script>
    <script src="renderer.js?v=<?= @filemtime(__DIR__ . '/renderer.js') ?: 1 ?>" defer></script>
    <script src="game.js?v=<?= @filemtime(__DIR__ . '/game.js') ?: 1 ?>" defer></script>
</body>
</html>

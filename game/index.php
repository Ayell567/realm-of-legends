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
    exit('Unable to load character progress. Import database/expansion.sql and reload.');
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
$gameCsrfToken = csrfToken('game_csrf_token');

$maxHp = max(1, (int) $player['max_hp']);
$hp = max(0, min($maxHp, (int) $player['hp']));

$activeBattle = $_SESSION['active_battle'] ?? null;
if (
    !is_array($activeBattle) ||
    (int) ($activeBattle['character_id'] ?? 0) !== $characterId ||
    (int) ($activeBattle['map_id'] ?? 0) !== $currentMapId ||
    (int) ($activeBattle['monster_xp_reward'] ?? 0) <= 0
) {
    unset($_SESSION['active_battle']);
    $activeBattle = null;
}

// Sanitize puzzle hints/nodes for client rendering without exposing riddle answerIndex or sequence solution arrays!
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

$gameData = [
    'player' => [
        'id' => $characterId,
        'x' => (float) $player['pos_x'],
        'y' => (float) $player['pos_y'],
        'name' => $player['name'],
        'level' => (int) $player['level'],
        'hp' => $hp,
        'maxHp' => $maxHp,
        'baseMaxHp' => (int) $player['base_max_hp'],
        'baseAttack' => (int) $player['base_attack'],
        'baseDefence' => (int) $player['base_defence'],
        'attack' => (int) $player['attack'],
        'defence' => (int) $player['defence'],
        'xp' => (int) $player['xp'],
        'xpToNextLevel' => max(100, (int) $player['level'] * 100),
        'gold' => (int) $player['gold'],
    ],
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
    'discoveredMapIds' => $discoveredMapIds,
    'solvedPuzzles' => $solvedPuzzles,
    'openedTreasures' => $openedTreasures,
    'defeatedMonsterIds' => $defeatedMonsterIds,
    'darkRuinsUnlocked' => (bool) $player['dark_ruins_unlocked'],
    'ashenCitadelUnlocked' => (bool) $player['ashen_citadel_unlocked'],
    'astralUnlocked' => in_array(9, $defeatedMonsterIds, true),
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
        'monsterId' => (int) ($activeBattle['monster_id'] ?? 1),
        'monsterName' => (string) ($activeBattle['monster_name'] ?? 'Monster'),
        'slimeIndex' => (int) ($activeBattle['slime_index'] ?? -1),
        'monsterHp' => (int) $activeBattle['monster_hp'],
        'monsterMaxHp' => (int) ($activeBattle['monster_max_hp'] ?? $activeBattle['monster_hp']),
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
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/game.css">
</head>
<body class="game-body">
    <main class="game-layout">
        <div class="level-up-toast" id="level-up-toast" role="status" aria-live="assertive" hidden></div>
        <div class="treasure-toast" id="treasure-toast" role="status" aria-live="assertive" hidden></div>

        <header class="game-hud">
            <div class="hud-identity">
                <span class="hud-kicker">Adventurer</span>
                <strong><?= e($player['name']) ?></strong>
                <span class="hud-level" id="hud-level">Level <?= (int) $player['level'] ?></span>
            </div>

            <div class="hud-vitals">
                <div class="vital-labels"><span>HP</span><span id="hud-hp-text"><?= $hp ?> / <?= $maxHp ?></span></div>
                <div class="hp-track" role="meter" aria-label="Health" aria-valuemin="0"
                     id="hud-hp-meter" aria-valuemax="<?= $maxHp ?>" aria-valuenow="<?= $hp ?>">
                    <span id="hud-hp-bar" style="width: <?= (int) round(($hp / $maxHp) * 100) ?>%"></span>
                </div>
            </div>
            <div class="hud-resource"><span>XP</span><strong id="hud-xp"><?= (int) $player['xp'] ?></strong></div>
            <div class="hud-resource"><span>Gold</span><strong id="hud-gold"><?= (int) $player['gold'] ?></strong></div>
            <div class="hud-actions">
                <span class="save-indicator" id="save-indicator" role="status" aria-live="polite" hidden>Saved</span>
                <button class="hud-inventory-button" id="worldmap-toggle" type="button">Atlas <kbd>Tab</kbd></button>
                <button class="hud-inventory-button" id="quests-toggle" type="button">Quests <kbd>Q</kbd></button>
                <button class="hud-inventory-button" id="forge-toggle" type="button">Forge <kbd>F</kbd></button>
                <button class="hud-inventory-button" id="inventory-toggle" type="button">Pack <kbd>I</kbd></button>
                <button class="hud-sound-button" id="sound-toggle" type="button" aria-pressed="false">Mute</button>
                <a class="hud-back" href="../character/dashboard.php">Dashboard</a>
            </div>
        </header>

        <section class="world-panel" aria-labelledby="world-title">
            <div class="world-heading">
                <div>
                    <span class="hud-kicker" id="world-region"><?= e($currentMap['region']) ?> · <span id="discovery-counter"><?= count($discoveredMapIds) ?>/<?= count($mapsById) ?> Realms Discovered</span></span>
                    <h1 id="world-title"><?= e($currentMap['name']) ?></h1>
                </div>
                <span class="world-coordinate" id="world-coordinate" aria-live="polite"></span>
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
                            <span class="battle-intent-badge" id="battle-intent-badge" hidden></span>
                        </div>
                        <div class="battle-combatants">
                            <div class="combatant" id="player-combatant">
                                <div class="combatant-label">
                                    <strong id="battle-player-name"></strong>
                                    <span id="battle-player-hp-text"></span>
                                </div>
                                <div class="battle-hp-track"><span id="battle-player-hp-bar"></span></div>
                                <span class="floating-feedback damage-feedback" id="player-damage-float" aria-hidden="true"></span>
                                <span class="floating-feedback heal-feedback" id="player-heal-float" aria-hidden="true"></span>
                            </div>
                            <div class="battle-versus">VS</div>
                            <div class="combatant" id="monster-combatant">
                                <div class="combatant-label">
                                    <strong id="battle-monster-name">Monster</strong>
                                    <span id="battle-monster-hp-text"></span>
                                </div>
                                <div class="battle-hp-track monster-hp-track"><span id="battle-monster-hp-bar"></span></div>
                                <span class="floating-feedback damage-feedback" id="monster-damage-float" aria-hidden="true"></span>
                            </div>
                        </div>
                        <p class="battle-log" id="battle-log" aria-live="polite">Choose your action.</p>
                        <div class="battle-actions battle-actions-5">
                            <button type="button" class="battle-action battle-attack" id="battle-attack">Attack</button>
                            <button type="button" class="battle-action battle-power" id="battle-power">Power Strike</button>
                            <button type="button" class="battle-action battle-defend" id="battle-defend">Defend</button>
                            <button type="button" class="battle-action" id="battle-potion">
                                Potion <span id="battle-potion-count"></span>
                            </button>
                            <button type="button" class="battle-action battle-run" id="battle-run">Run</button>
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
                                <button class="item-action" id="shop-open-forge" type="button">Go to Forge</button>
                                <button class="dialogue-close" id="shop-close" type="button"
                                        aria-label="Close shop">&times;</button>
                            </div>
                        </div>
                        <p class="feature-modal-intro">Equipment is purchased once—no duplicate clutter! Upgrade owned gear up to +10 at the Blacksmith Forge.</p>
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

                <!-- Blacksmith Upgrade Forge Modal -->
                <section class="feature-modal" id="forge-overlay" role="dialog"
                         aria-labelledby="forge-title" aria-modal="true" hidden>
                    <div class="feature-modal-card">
                        <div class="feature-modal-heading">
                            <div>
                                <span class="dialogue-kicker">Master Tempering (+1 to +10)</span>
                                <h2 id="forge-title">Blacksmith Forge</h2>
                            </div>
                            <div class="feature-modal-tools">
                                <span>Gold: <strong id="forge-gold"><?= (int) $player['gold'] ?></strong></span>
                                <button class="dialogue-close" id="forge-close" type="button"
                                        aria-label="Close forge">&times;</button>
                            </div>
                        </div>
                        <p class="feature-modal-intro" id="forge-intro">Temper your weapons, shields, armor, and relics. Upgrades +1 to +3 require Gold; +4 to +10 infuse monster materials.</p>
                        <div class="inventory-items" id="forge-items"></div>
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

                <!-- World Atlas & Waystone Fast-Travel Modal -->
                <section class="feature-modal" id="worldmap-overlay" role="dialog"
                         aria-labelledby="worldmap-title" aria-modal="true" hidden>
                    <div class="feature-modal-card feature-modal-wide">
                        <div class="feature-modal-heading">
                            <div>
                                <span class="dialogue-kicker">9 Regions · 54 Maps · Waystone Network</span>
                                <h2 id="worldmap-title">Kingdom World Atlas</h2>
                            </div>
                            <button class="dialogue-close" id="worldmap-close" type="button"
                                    aria-label="Close world atlas">&times;</button>
                        </div>
                        <p class="feature-modal-intro" id="worldmap-summary"></p>
                        <div class="atlas-regions" id="atlas-regions"></div>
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

                <!-- Final Victory Modal -->
                <section class="victory-overlay" id="victory-overlay" role="dialog"
                         aria-labelledby="victory-title" aria-modal="true" hidden>
                    <div class="victory-card">
                        <span class="victory-kicker">The Lost Kingdom Reclaimed</span>
                        <h2 id="victory-title">VICTORY</h2>
                        <p class="victory-subtitle">Champion of the Nine Realms!</p>
                        <div class="victory-stats">
                            <div><strong id="final-level">1</strong><span>Level</span></div>
                            <div><strong id="final-gold">0</strong><span>Gold</span></div>
                            <div><strong id="final-monsters">0</strong><span>Victories</span></div>
                        </div>
                        <div class="victory-actions">
                            <button class="victory-continue" id="continue-exploring" type="button">
                                Continue Exploring
                            </button>
                            <a href="../character/dashboard.php">Return to Dashboard</a>
                        </div>
                    </div>
                </section>
            </div>

            <p class="game-status" id="game-status" role="status" aria-live="polite" hidden></p>
            <ul class="control-legend" aria-label="Game controls">
                <li><kbd>WASD / Arrows</kbd><span>Move</span></li>
                <li><kbd>E</kbd><span>NPC / Boss / Puzzle / Chest / Waystone</span></li>
                <li><kbd>Tab</kbd><span>World Atlas &amp; Fast Travel</span></li>
                <li><kbd>F</kbd><span>Forge</span></li>
                <li><kbd>Q</kbd><span>Quests</span></li>
                <li><kbd>I</kbd><span>Pack</span></li>
                <li><kbd>M</kbd><span>Mute</span></li>
                <li><kbd>Esc</kbd><span>Close / Flee</span></li>
            </ul>
        </section>
    </main>

    <script id="game-data" type="application/json"><?= json_encode(
        $gameData,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
    ) ?></script>
    <script src="audio.js" defer></script>
    <script src="world-data.js" defer></script>
    <script src="renderer.js" defer></script>
    <script src="game.js" defer></script>
</body>
</html>

<?php

declare(strict_types=1);

/**
 * Authoritative World Catalog for Realm of Legends (54 Maps across 9 Regions).
 * Shared between server-side validation (`api/game.php`) and client bootstrap (`game/index.php`).
 */

function worldPortalCoords(int $mapId, string $dir): array
{
    // Keep classic map portal coordinates intact for maps 1..4 where applicable
    if ($mapId === 2 && $dir === 'south') {
        return ['x' => 330, 'y' => 570, 'spawnX' => 330, 'spawnY' => 528];
    }

    return match ($dir) {
        'north' => ['x' => 400, 'y' => 28, 'spawnX' => 400, 'spawnY' => 76],
        'south' => ['x' => 400, 'y' => 572, 'spawnX' => 400, 'spawnY' => 524],
        'west'  => ['x' => 28, 'y' => 300, 'spawnX' => 76, 'spawnY' => 300],
        'east'  => ['x' => 772, 'y' => 300, 'spawnX' => 724, 'spawnY' => 300],
        default => ['x' => 400, 'y' => 300, 'spawnX' => 400, 'spawnY' => 300],
    };
}

/**
 * Symmetric bidirectional world edges across all 54 maps.
 * Format: [mapA, dirFromA, mapB, dirFromB, optionalGateKey]
 */
function worldEdges(): array
{
    return [
        // Classic core connections
        [1, 'east', 2, 'west', null],
        [2, 'south', 3, 'north', 'dark_ruins'],
        [3, 'west', 4, 'south', 'ashen_citadel'],

        // Region 1: Emerald Heartland (1, 5, 6, 7, 8, 9)
        [1, 'south', 5, 'north', null],
        [1, 'north', 8, 'south', null],
        [5, 'east', 6, 'west', null],
        [5, 'south', 7, 'north', null],
        [8, 'east', 9, 'west', null],
        [9, 'south', 6, 'north', null],
        [7, 'east', 11, 'west', null],
        [9, 'east', 12, 'west', null],

        // Region 2: Shadow Wilds (2, 10, 11, 12, 13, 14, 15)
        [2, 'east', 10, 'west', null],
        [10, 'south', 11, 'north', null],
        [10, 'north', 12, 'south', null],
        [10, 'east', 13, 'west', null],
        [11, 'east', 14, 'west', null],
        [13, 'south', 14, 'north', null],
        [12, 'east', 15, 'west', null],
        [15, 'south', 13, 'north', null],
        [14, 'south', 16, 'north', null],
        [15, 'east', 21, 'west', null],

        // Region 3: Sunken Catacombs (3, 16, 17, 18, 19, 20)
        [3, 'east', 16, 'west', null],
        [16, 'east', 17, 'west', null],
        [16, 'south', 18, 'north', null],
        [17, 'south', 19, 'north', null],
        [18, 'east', 19, 'west', null],
        [18, 'south', 20, 'north', null],
        [17, 'north', 21, 'south', null],
        [19, 'east', 22, 'south', null],
        [20, 'east', 28, 'west', null],

        // Region 4: Frostpeak Mountains (21..27)
        [21, 'north', 23, 'south', null],
        [21, 'east', 22, 'west', null],
        [22, 'north', 25, 'south', null],
        [23, 'east', 25, 'west', null],
        [22, 'east', 24, 'west', null],
        [25, 'east', 26, 'west', null],
        [24, 'north', 26, 'south', null],
        [26, 'north', 27, 'south', null],
        [24, 'south', 28, 'north', null],
        [27, 'east', 29, 'north', null],

        // Region 5: Sunscorch Sands (28..34)
        [28, 'east', 29, 'west', null],
        [28, 'south', 30, 'north', null],
        [29, 'east', 31, 'west', null],
        [29, 'south', 32, 'north', null],
        [30, 'east', 32, 'west', null],
        [31, 'south', 33, 'north', null],
        [32, 'east', 33, 'west', null],
        [33, 'east', 34, 'west', null],
        [30, 'south', 35, 'north', null],
        [34, 'south', 36, 'north', null],

        // Region 6: Mire of Whispers (35..40)
        [35, 'east', 36, 'west', null],
        [35, 'south', 37, 'north', null],
        [36, 'south', 38, 'north', null],
        [37, 'east', 38, 'west', null],
        [37, 'south', 39, 'north', null],
        [39, 'east', 40, 'west', null],
        [38, 'south', 40, 'north', null],
        [38, 'east', 41, 'west', null],
        [40, 'east', 43, 'west', null],

        // Region 7: Clockwork Bastion (41..46)
        [41, 'east', 42, 'west', null],
        [41, 'south', 43, 'north', null],
        [42, 'south', 44, 'north', null],
        [43, 'east', 44, 'west', null],
        [43, 'south', 45, 'north', null],
        [44, 'south', 46, 'north', null],
        [45, 'east', 46, 'west', null],
        [45, 'south', 47, 'north', null],
        [46, 'east', 48, 'north', null],

        // Region 8: Ashen Wastes (4, 47..50)
        [47, 'east', 48, 'west', null],
        [47, 'south', 49, 'north', null],
        [48, 'south', 50, 'north', null],
        [49, 'east', 50, 'west', null],
        [50, 'east', 4, 'west', null],

        // Region 9: Astral Sanctum (51..54) — unlocked by defeating Infernal Regent!
        [4, 'north', 51, 'south', 'astral_sanctum'],
        [51, 'east', 52, 'west', null],
        [51, 'north', 53, 'south', null],
        [52, 'north', 54, 'east', null],
        [53, 'north', 54, 'south', null],
    ];
}

function worldBuildGraph(array $mapsById): array
{
    $graph = [];
    foreach ($mapsById as $mapId => $map) {
        $graph[(int) $mapId] = [];
    }

    foreach (worldEdges() as [$mapA, $dirA, $mapB, $dirB, $gate]) {
        if (!isset($mapsById[$mapA], $mapsById[$mapB])) {
            continue;
        }
        $coordsA = worldPortalCoords($mapA, $dirA);
        $coordsB = worldPortalCoords($mapB, $dirB);

        $graph[$mapA][$dirA] = [
            'direction' => $dirA,
            'targetMapId' => $mapB,
            'targetMapName' => $mapsById[$mapB]['name'],
            'x' => $coordsA['x'],
            'y' => $coordsA['y'],
            'spawnX' => $coordsB['spawnX'],
            'spawnY' => $coordsB['spawnY'],
            'gate' => $gate,
        ];

        $graph[$mapB][$dirB] = [
            'direction' => $dirB,
            'targetMapId' => $mapA,
            'targetMapName' => $mapsById[$mapA]['name'],
            'x' => $coordsB['x'],
            'y' => $coordsB['y'],
            'spawnX' => $coordsA['spawnX'],
            'spawnY' => $coordsA['spawnY'],
            'gate' => null, // Returning back is always open once reached
        ];
    }

    return $graph;
}

/**
 * 8 Distinct NPCs placed in strategic hubs across the 54 maps.
 */
function worldNpcs(): array
{
    return [
        [
            'id' => 'elder_rowan',
            'mapId' => 1,
            'name' => 'Village Elder Rowan',
            'title' => 'Keeper of Emerald Village',
            'role' => 'elder',
            'x' => 448,
            'y' => 270,
            'palette' => 'elder',
            'greeting' => 'Shadows stir far beyond our borders—from the frozen peaks of Ymir to the volcanic throne of the Infernal Regent.',
            'hint' => 'Review your active regional quests or press Q anytime to open your Quest Journal.',
        ],
        [
            'id' => 'merchant_lyra',
            'mapId' => 1,
            'name' => 'Lyra the Quartermaster',
            'title' => 'Emerald Village Merchant',
            'role' => 'merchant',
            'x' => 150,
            'y' => 330,
            'palette' => 'merchant',
            'greeting' => 'Fine steel, sturdy shields, and alchemical tonics! Once you own a piece of gear, visit Garrick to temper it.',
            'hint' => 'Equipment is bought once—no duplicates! Upgrade your weapons and armor at the Forge.',
        ],
        [
            'id' => 'blacksmith_garrick',
            'mapId' => 1,
            'name' => 'Garrick Ironhand',
            'title' => 'Master Blacksmith',
            'role' => 'blacksmith',
            'x' => 615,
            'y' => 235,
            'palette' => 'blacksmith',
            'greeting' => 'Why buy ten wooden swords when one tempered blade can cleave stone? Bring me Gold and monster materials to forge +1 through +10 gear!',
            'hint' => 'Upgrades +1 to +3 require only Gold. Higher upgrades infuse monster materials for massive stat boosts.',
        ],
        [
            'id' => 'sage_lyris',
            'mapId' => 8,
            'name' => 'Mystic Sage Lyris',
            'title' => 'Waystone Warden',
            'role' => 'healer',
            'x' => 400,
            'y' => 250,
            'palette' => 'sage',
            'greeting' => 'The ancient Waystone network hums beneath your boots. Any Waystone sanctuary you discover can be traveled to in an instant.',
            'hint' => 'Press M (or click World Map) to fast-travel between discovered Waystones, and rest here to restore full HP.',
        ],
        [
            'id' => 'captain_vance',
            'mapId' => 21,
            'name' => 'Captain Vance',
            'title' => 'Frostpeak Expedition Leader',
            'role' => 'captain',
            'x' => 265,
            'y' => 285,
            'palette' => 'captain',
            'greeting' => 'Watch enemy stances in battle! When a boss winds up a heavy blow, use Defend to slash their damage and counterattack.',
            'hint' => 'Power Strike shatters enemy Guard stances for bonus damage!',
        ],
        [
            'id' => 'scholar_zahir',
            'mapId' => 29,
            'name' => 'Zahir the Relic Scholar',
            'title' => 'Mirage Oasis Trader & Lorekeeper',
            'role' => 'merchant',
            'x' => 520,
            'y' => 285,
            'palette' => 'scholar',
            'greeting' => 'Desert tombs hide runic sequences, flame matrices, and sphinx riddles. Solve them to claim ancient caches—and browse my caravan wares!',
            'hint' => 'Exotic desert and astral gear is stocked right here in Mirage Oasis.',
        ],
        [
            'id' => 'alchemist_wren',
            'mapId' => 38,
            'name' => 'Wren the Swamp Alchemist',
            'title' => 'Apothecary of the Mire',
            'role' => 'healer',
            'x' => 400,
            'y' => 265,
            'palette' => 'alchemist',
            'greeting' => 'Venomfen spores will sap even the toughest knight. Drink deep of my restorative brew before facing the Venomscale Hydra!',
            'hint' => 'Speaking with Wren restores your hero to 100% Max HP.',
        ],
        [
            'id' => 'master_anvil',
            'mapId' => 43,
            'name' => 'Dwarven Steam-Forge',
            'title' => 'Automated Master Anvil',
            'role' => 'blacksmith',
            'x' => 400,
            'y' => 270,
            'palette' => 'blacksmith',
            'greeting' => 'Pressurized steam hammers stand ready to temper your arms and armor to legendary +10 perfection.',
            'hint' => 'Upgrade your late-game equipment before challenging Aegis Prime Titan and the Infernal Regent.',
        ],
        [
            'id' => 'archivist_orin',
            'mapId' => 45,
            'name' => 'Archivist Orin',
            'title' => 'Chronicler of the Astral Seal',
            'role' => 'archivist',
            'x' => 400,
            'y' => 255,
            'palette' => 'sage',
            'greeting' => 'Beyond the Ashen Citadel lies the Starfall Causeway. Only the slayer of the Infernal Regent may ascend to the Throne of Eternity.',
            'hint' => 'Orin restores your health and reviews your quests across all 9 regions.',
        ],
    ];
}

/**
 * 10 Interactive World Puzzles across the 9 regions.
 * Types:
 * - `sequence`: Activate 3-4 rune pillars in the hinted order
 * - `lights_out`: Toggle linked arcane braziers until all 4 burn bright
 * - `riddle`: Solve an ancient lore inscription
 */
function worldPuzzles(): array
{
    return [
        'treant_seasons' => [
            'key' => 'treant_seasons',
            'mapId' => 15,
            'type' => 'sequence',
            'title' => 'Druid Circle of Seasons',
            'x' => 235,
            'y' => 245,
            'hint' => 'Awaken the cycle of life from first bud to silent snow: Sprout → Blossom → Harvest → Frost.',
            'nodes' => ['Harvest', 'Sprout', 'Frost', 'Blossom'],
            'solution' => [1, 3, 0, 2],
            'goldReward' => 110,
            'xpReward' => 120,
            'itemRewardId' => 4,
            'itemRewardQty' => 2,
        ],
        'echo_pillars' => [
            'key' => 'echo_pillars',
            'mapId' => 16,
            'type' => 'sequence',
            'title' => 'Pillars of Rising Echo',
            'x' => 400,
            'y' => 250,
            'hint' => 'Strike the stones from softest sound to loudest roar: Whisper → Footstep → Thunder.',
            'nodes' => ['Thunder', 'Whisper', 'Footstep'],
            'solution' => [1, 2, 0],
            'goldReward' => 135,
            'xpReward' => 150,
            'itemRewardId' => 4,
            'itemRewardQty' => 3,
        ],
        'sanctum_braziers' => [
            'key' => 'sanctum_braziers',
            'mapId' => 19,
            'type' => 'lights_out',
            'title' => 'Sanctum Shadow Braziers',
            'x' => 400,
            'y' => 255,
            'hint' => 'Igniting a brazier also flips its immediate neighbors. Make all 4 braziers blaze with golden fire!',
            'initial' => [true, false, false, true],
            'goldReward' => 165,
            'xpReward' => 180,
            'itemRewardId' => 5,
            'itemRewardQty' => 1,
        ],
        'glacial_crystals' => [
            'key' => 'glacial_crystals',
            'mapId' => 23,
            'type' => 'sequence',
            'title' => 'Glacial Resonance Spires',
            'x' => 400,
            'y' => 250,
            'hint' => 'Trace water\'s winter journey from sky to valley: Snowflake → Icicle → Glacier → Avalanche.',
            'nodes' => ['Glacier', 'Snowflake', 'Avalanche', 'Icicle'],
            'solution' => [1, 3, 0, 2],
            'goldReward' => 220,
            'xpReward' => 240,
            'itemRewardId' => 26,
            'itemRewardQty' => 3,
        ],
        'solar_riddle' => [
            'key' => 'solar_riddle',
            'mapId' => 31,
            'type' => 'riddle',
            'title' => 'The Solar Sphinx Obelisk',
            'x' => 400,
            'y' => 255,
            'hint' => '"I am born each dawn without breath, shrink at noon beneath your feet, and stretch tallest before I die at dusk. What am I?"',
            'choices' => ['A Desert Mirage', 'A Shadow', 'A Sandstorm', 'An Obelisk'],
            'answerIndex' => 1,
            'goldReward' => 290,
            'xpReward' => 310,
            'itemRewardId' => 27,
            'itemRewardQty' => 3,
        ],
        'ankh_flames' => [
            'key' => 'ankh_flames',
            'mapId' => 33,
            'type' => 'lights_out',
            'title' => 'Pharaoh\'s Ankh Seal',
            'x' => 400,
            'y' => 255,
            'hint' => 'Balance the solar vessels so all four sacred flames burn together.',
            'initial' => [false, true, false, false],
            'goldReward' => 330,
            'xpReward' => 350,
            'itemRewardId' => 27,
            'itemRewardQty' => 3,
        ],
        'mire_totems' => [
            'key' => 'mire_totems',
            'mapId' => 39,
            'type' => 'sequence',
            'title' => 'Totems of the Venom Bog',
            'x' => 400,
            'y' => 250,
            'hint' => 'Honor the marsh hierarchy from smallest swimmer to many-headed sovereign: Tadpole → Viper → Crocodile → Hydra.',
            'nodes' => ['Crocodile', 'Hydra', 'Tadpole', 'Viper'],
            'solution' => [2, 3, 0, 1],
            'goldReward' => 410,
            'xpReward' => 440,
            'itemRewardId' => 28,
            'itemRewardQty' => 3,
        ],
        'chrono_dial' => [
            'key' => 'chrono_dial',
            'mapId' => 44,
            'type' => 'riddle',
            'title' => 'The Master Clockmaker\'s Dial',
            'x' => 400,
            'y' => 255,
            'hint' => '"Three brass gears mesh in a line: Gear A has 12 teeth and turns clockwise. Gear B has 24 teeth. Gear C has 12 teeth. Which way does Gear C turn?"',
            'choices' => ['Counter-clockwise', 'Clockwise', 'It locks still', 'Alternates every turn'],
            'answerIndex' => 1,
            'goldReward' => 520,
            'xpReward' => 560,
            'itemRewardId' => 29,
            'itemRewardQty' => 3,
        ],
        'magma_braziers' => [
            'key' => 'magma_braziers',
            'mapId' => 50,
            'type' => 'lights_out',
            'title' => 'Infernal Crucible Locks',
            'x' => 400,
            'y' => 255,
            'hint' => 'Channel magma through all four crucible vents simultaneously to unseal the forge cache.',
            'initial' => [false, false, true, false],
            'goldReward' => 650,
            'xpReward' => 700,
            'itemRewardId' => 6,
            'itemRewardQty' => 3,
        ],
        'astral_constellation' => [
            'key' => 'astral_constellation',
            'mapId' => 53,
            'type' => 'riddle',
            'title' => 'Gate of the First Star',
            'x' => 400,
            'y' => 255,
            'hint' => '"Nine realms form the lost kingdom: verdant hearth, shadowed bough, sunken stone, frozen peak, burning sand, whispering mire, ticking brass, ashen flame—what crowns the ninth?"',
            'choices' => ['The Endless Sea', 'The Astral Starlight', 'The Iron Underworld', 'The Goblin Crown'],
            'answerIndex' => 1,
            'goldReward' => 900,
            'xpReward' => 1000,
            'itemRewardId' => 30,
            'itemRewardQty' => 3,
        ],
    ];
}

/**
 * 14 Persistent Treasure Chests hidden across the 9 regions.
 */
function worldTreasures(): array
{
    return [
        'dark_ruins_chest' => ['key' => 'dark_ruins_chest', 'mapId' => 3, 'x' => 75, 'y' => 520, 'gold' => 50, 'itemId' => 1, 'qty' => 2],
        'orchard_cache'    => ['key' => 'orchard_cache',    'mapId' => 6, 'x' => 685, 'y' => 115, 'gold' => 45, 'itemId' => 1, 'qty' => 2],
        'bandit_strongbox' => ['key' => 'bandit_strongbox', 'mapId' => 14, 'x' => 680, 'y' => 495, 'gold' => 85, 'itemId' => 4, 'qty' => 2],
        'shadow_vault_box' => ['key' => 'shadow_vault_box', 'mapId' => 20, 'x' => 665, 'y' => 130, 'gold' => 140, 'itemId' => 5, 'qty' => 1],
        'frozen_lake_chest'=> ['key' => 'frozen_lake_chest','mapId' => 24, 'x' => 115, 'y' => 120, 'gold' => 180, 'itemId' => 26, 'qty' => 2],
        'frost_jarl_hoard' => ['key' => 'frost_jarl_hoard', 'mapId' => 27, 'x' => 690, 'y' => 135, 'gold' => 240, 'itemId' => 7, 'qty' => 2],
        'scarab_sarcophagus'=>['key' => 'scarab_sarcophagus','mapId' => 32, 'x' => 685, 'y' => 500, 'gold' => 280, 'itemId' => 27, 'qty' => 2],
        'solar_reliquary'  => ['key' => 'solar_reliquary',  'mapId' => 34, 'x' => 110, 'y' => 135, 'gold' => 350, 'itemId' => 7, 'qty' => 2],
        'venomfen_cache'   => ['key' => 'venomfen_cache',   'mapId' => 37, 'x' => 685, 'y' => 125, 'gold' => 390, 'itemId' => 28, 'qty' => 2],
        'steam_conduit_box'=> ['key' => 'steam_conduit_box','mapId' => 42, 'x' => 680, 'y' => 495, 'gold' => 480, 'itemId' => 29, 'qty' => 2],
        'automaton_vault'  => ['key' => 'automaton_vault',  'mapId' => 46, 'x' => 115, 'y' => 135, 'gold' => 600, 'itemId' => 8, 'qty' => 2],
        'obsidian_chest'   => ['key' => 'obsidian_chest',   'mapId' => 49, 'x' => 685, 'y' => 130, 'gold' => 720, 'itemId' => 6, 'qty' => 2],
        'nebula_reliquary' => ['key' => 'nebula_reliquary', 'mapId' => 52, 'x' => 685, 'y' => 500, 'gold' => 950, 'itemId' => 30, 'qty' => 2],
        'eternity_coffer'  => ['key' => 'eternity_coffer',  'mapId' => 54, 'x' => 110, 'y' => 135, 'gold' => 1250, 'itemId' => 8, 'qty' => 3],
    ];
}

/**
 * Deterministic environmental traps for hazardous maps (Ruins, Frost, Desert, Swamp, Clockwork, Volcanic, Astral).
 */
function worldTrapsForMap(int $mapId, string $biome, string $difficulty): array
{
    if ($difficulty === 'Safe' || in_array($biome, ['village', 'meadow', 'forest'], true)) {
        return [];
    }
    if ($mapId === 3) {
        return [
            ['id' => 'ruins-poison-1', 'x' => 315, 'y' => 225, 'type' => 'poison', 'damage' => 12],
            ['id' => 'ruins-spikes-1', 'x' => 485, 'y' => 310, 'type' => 'spikes', 'damage' => 12],
            ['id' => 'ruins-poison-2', 'x' => 400, 'y' => 455, 'type' => 'poison', 'damage' => 12],
        ];
    }
    if ($mapId === 4) {
        return [
            ['id' => 'citadel-embers-1', 'x' => 300, 'y' => 245, 'type' => 'embers', 'damage' => 18],
            ['id' => 'citadel-spikes-1', 'x' => 500, 'y' => 355, 'type' => 'spikes', 'damage' => 18],
            ['id' => 'citadel-embers-2', 'x' => 400, 'y' => 465, 'type' => 'embers', 'damage' => 18],
        ];
    }

    $trapType = match ($biome) {
        'ruins'     => 'poison',
        'frost'     => 'frost',
        'desert'    => 'quicksand',
        'swamp'     => 'poison',
        'clockwork' => 'spikes',
        'volcanic'  => 'embers',
        'astral'    => 'void',
        default     => 'spikes',
    };
    $damage = match ($biome) {
        'ruins'     => 12,
        'frost'     => 15,
        'desert'    => 18,
        'swamp'     => 22,
        'clockwork' => 26,
        'volcanic'  => 30,
        'astral'    => 36,
        default     => 12,
    };

    $offsetA = (($mapId * 37) % 90) - 45;
    $offsetB = (($mapId * 53) % 80) - 40;

    return [
        ['id' => "trap-{$mapId}-1", 'x' => 270 + $offsetA, 'y' => 215 + (int) ($offsetB / 2), 'type' => $trapType, 'damage' => $damage],
        ['id' => "trap-{$mapId}-2", 'x' => 530 - $offsetA, 'y' => 375 - (int) ($offsetB / 2), 'type' => ($mapId % 2 === 0 ? 'spikes' : $trapType), 'damage' => $damage],
    ];
}

/**
 * Resolves which monsters inhabit a given map so all 54 maps feel alive!
 * Combines explicit `monsters.map_id = $mapId` assignments with biome-appropriate roaming monsters.
 */
function worldMonstersForMap(array $map, array $allMonsters): array
{
    $mapId = (int) $map['id'];
    $biome = (string) $map['biome'];
    $difficulty = (string) $map['difficulty'];

    if ($difficulty === 'Safe' || $mapId === 1) {
        return [];
    }

    $direct = array_values(array_filter(
        $allMonsters,
        static fn(array $m): bool => (int) $m['map_id'] === $mapId
    ));

    // Classic maps 2, 3, 4 already have tailored monster rosters
    if (in_array($mapId, [2, 3, 4], true)) {
        return $direct;
    }

    $nonBossDirect = array_filter($direct, static fn(array $m): bool => empty($m['is_boss']));
    if (count($nonBossDirect) >= 2) {
        return $direct;
    }

    // Pull biome-appropriate non-boss monsters so every frontier/dungeon map has 2-3 active enemies
    $biomePoolNames = match ($biome) {
        'meadow'    => ['Meadow Hornet', 'River Snapper', 'Forest Slime'],
        'forest'    => ['Thorn Stalker', 'Sporeling Mystic', 'Canopy Weaver', 'Forest Brigand'],
        'ruins'     => ['Shadow Skeleton', 'Dark Golem', 'Crypt Cultist', 'Bone Revenant'],
        'frost'     => ['Frost Wolf', 'Rime Wraith', 'Glacial Golem'],
        'desert'    => ['Dune Scorpion', 'Mirage Djinn', 'Gilded Anubite'],
        'swamp'     => ['Bog Lurker', 'Plague Witch', 'Mire Shambler'],
        'clockwork' => ['Brass Automaton', 'Arcane Turret Drone', 'Chrono Knight'],
        'volcanic'  => ['Ashen Sentinel', 'Magma Wyrm', 'Cinder Hound', 'Pyromancer Acolyte'],
        'astral'    => ['Starlight Lancer', 'Void Weaver', 'Celestial Arbiter'],
        default     => ['Forest Slime'],
    };

    $pool = array_values(array_filter(
        $allMonsters,
        static fn(array $m): bool => empty($m['is_boss']) && in_array($m['name'], $biomePoolNames, true)
    ));

    $selected = $direct;
    $existingIds = array_map(static fn(array $m): int => (int) $m['id'], $selected);
    if ($pool) {
        $countNeeded = 2 - count($nonBossDirect);
        for ($i = 0; $i < count($pool) && $countNeeded > 0; $i++) {
            $pick = $pool[($mapId + $i) % count($pool)];
            if (!in_array((int) $pick['id'], $existingIds, true)) {
                $selected[] = $pick;
                $existingIds[] = (int) $pick['id'];
                $countNeeded--;
            }
        }
    }

    return $selected;
}

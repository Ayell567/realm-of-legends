<?php

declare(strict_types=1);

/**
 * Authoritative World Catalog for Realm of Legends (84 Maps across 15 Regions — Stage 1 & Stage 2).
 * Shared between server-side validation (`api/game.php`) and client bootstrap (`game/index.php`).
 */

function worldStage1BossIds(): array
{
    return [2, 3, 6, 9, 16, 22, 26, 30, 34, 40];
}

function worldStage2BossIds(): array
{
    return [46, 52, 58, 64, 70, 72];
}

/**
 * Authoritative sequential world tier (1..15) used for progressive difficulty scaling.
 */
function worldRegionTier(string $region): int
{
    return match ($region) {
        'Emerald Heartland'    => 1,
        'Shadow Wilds'         => 2,
        'Sunken Catacombs'     => 3,
        'Frostpeak Mountains'  => 4,
        'Sunscorch Sands'      => 5,
        'Mire of Whispers'     => 6,
        'Clockwork Bastion'    => 7,
        'Ashen Wastes'         => 8,
        'Astral Sanctum'       => 9,
        'Eclipse Crossroads'   => 10,
        'Crimson Labyrinth'    => 11,
        'Abyssal Neon Reef'    => 12,
        'Iron Skyforge'        => 13,
        'Porcelain Gardens'    => 14,
        'Sanctuary of Nowhere' => 15,
        default                => 1,
    };
}

function worldPortalCoords(int $mapId, string $dir): array
{
    // Keep classic map portal coordinates intact for maps 1..4 where applicable
    if ($mapId === 2 && $dir === 'south') {
        return ['x' => 330, 'y' => 570, 'spawnX' => 330, 'spawnY' => 528];
    }
    // Ceremonial open plaza in Emerald Village for the Advanced Stage 2 Eclipse Gate
    if ($mapId === 1 && $dir === 'stage2') {
        return ['x' => 175, 'y' => 175, 'spawnX' => 235, 'spawnY' => 235];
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

        // STAGE 2 GATE: Emerald Village (World 1) -> Eclipse Crossroads (Hub)
        [1, 'stage2', 55, 'west', 'stage2_eclipse'],

        // Region 10: Eclipse Crossroads (55..59)
        [55, 'east', 56, 'west', null],
        [55, 'south', 57, 'north', null],
        [56, 'south', 58, 'north', null],
        [57, 'east', 58, 'west', null],
        [58, 'east', 59, 'west', null],
        [59, 'east', 60, 'west', null],

        // Region 11: Crimson Labyrinth (60..64)
        [60, 'east', 61, 'west', null],
        [60, 'south', 62, 'north', null],
        [61, 'south', 63, 'north', null],
        [62, 'east', 63, 'west', null],
        [63, 'east', 64, 'west', null],
        [64, 'south', 65, 'north', null],

        // Region 12: Abyssal Neon Reef (65..69)
        [65, 'east', 66, 'west', null],
        [65, 'south', 67, 'north', null],
        [66, 'south', 68, 'north', null],
        [67, 'east', 68, 'west', null],
        [68, 'east', 69, 'west', null],
        [69, 'east', 70, 'west', null],

        // Region 13: Iron Skyforge (70..74)
        [70, 'east', 71, 'west', null],
        [70, 'south', 72, 'north', null],
        [71, 'south', 73, 'north', null],
        [72, 'east', 73, 'west', null],
        [73, 'east', 74, 'west', null],
        [74, 'south', 75, 'north', null],

        // Region 14: Porcelain Gardens (75..79)
        [75, 'east', 76, 'west', null],
        [75, 'south', 77, 'north', null],
        [76, 'south', 78, 'north', null],
        [77, 'east', 78, 'west', null],
        [78, 'east', 79, 'west', null],
        [79, 'east', 80, 'west', null],

        // Region 15: Sanctuary of Nowhere (80..84)
        [80, 'east', 81, 'west', null],
        [80, 'south', 82, 'north', null],
        [81, 'south', 83, 'north', null],
        [82, 'east', 83, 'west', null],
        [83, 'east', 84, 'west', null],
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
        [
            'id' => 'artificer_solis',
            'mapId' => 55,
            'name' => 'Grand Artificer Solis',
            'title' => 'Stage 2 Luxury Outfitter',
            'role' => 'luxury_merchant',
            'x' => 520,
            'y' => 245,
            'palette' => 'scholar',
            'greeting' => 'Welcome to the Shattered Beyond! Ordinary steel shatters here—browse my Tier 7–10 Mythic armaments and Transcendent elixirs.',
            'hint' => 'Save your Gold for Crown of Nowhere and Nowhere\'s Edge—and temper them to +15 at Forge Vael!',
        ],
        [
            'id' => 'eclipse_forgemaster',
            'mapId' => 55,
            'name' => 'Transcendent Forge Vael',
            'title' => 'Master of +15 Forging',
            'role' => 'blacksmith',
            'x' => 615,
            'y' => 365,
            'palette' => 'blacksmith',
            'greeting' => 'Beyond +10 lies Transcendent Steel! Bring me Eclipse Shards, Seraph Feathers, Porcelain Fragments, and Origami Souls.',
            'hint' => 'Vael tempers weapons, shields, armor, and relics all the way to +15!',
        ],
        [
            'id' => 'porcelain_curator',
            'mapId' => 75,
            'name' => 'Curator Lumina',
            'title' => 'Conservatory Luxury Merchant',
            'role' => 'luxury_merchant',
            'x' => 520,
            'y' => 265,
            'palette' => 'merchant',
            'greeting' => 'The Little Nowhere King awaits beyond the rain-streaked gate. Equip yourself with the finest Porcelain and Nowhere relics before stepping forth.',
            'hint' => 'Stock up on Transcendent Elixirs and Porcelain Ward Vials for the 3-phase final battle!',
        ],
        [
            'id' => 'sanctuary_mender',
            'mapId' => 75,
            'name' => 'Mender Aurelia',
            'title' => 'Keeper of Silent Chimes',
            'role' => 'healer',
            'x' => 270,
            'y' => 265,
            'palette' => 'sage',
            'greeting' => 'Rest beneath the porcelain arches. Let the music box mend every fracture in your body and spirit.',
            'hint' => 'Speaking with Aurelia restores 100% of your HP and MP.',
        ],
        [
            'id' => 'ranger_kaelen',
            'mapId' => 12,
            'name' => 'Ranger Kaelen',
            'title' => 'Shadow Wilds Scout',
            'role' => 'tactical_scout',
            'x' => 555,
            'y' => 180,
            'palette' => 'alchemist',
            'greeting' => 'Watch the treeline—Stalkers anticipate your steps and ambush wounded heroes! Use Fire skills to burn Elder Thornback.',
            'hint' => 'When an enemy telegraphs Ambush, brace with Defend or Stun them before they sunder your armour.',
        ],
        [
            'id' => 'sister_vespera',
            'mapId' => 17,
            'name' => 'Sister Vespera',
            'title' => 'Cloister Confessor',
            'role' => 'healer',
            'x' => 555,
            'y' => 180,
            'palette' => 'sage',
            'greeting' => 'The Catacomb Guardians have grown cunning—while in Fortified Guard, they mend their own wounds each turn!',
            'hint' => 'Shatter their Guard immediately with Power Strike or a Stun skill so they cannot regenerate HP.',
        ],
        [
            'id' => 'forgelord_vulcan',
            'mapId' => 47,
            'name' => 'Forgelord Vulcan',
            'title' => 'Ashen Expedition Smith',
            'role' => 'blacksmith',
            'x' => 555,
            'y' => 180,
            'palette' => 'blacksmith',
            'greeting' => 'The Infernal Regent draws a ferocious Second Wind when weakened below 40% HP. Temper your steel and strike with Frost!',
            'hint' => 'Vulcan provides full Forge upgrades and Runestone enchanting right at Caldera Approach.',
        ],
        [
            'id' => 'seer_celeste',
            'mapId' => 51,
            'name' => 'Astral Seeress Celeste',
            'title' => 'Oracle of the Eclipse Seal',
            'role' => 'archivist',
            'x' => 555,
            'y' => 180,
            'palette' => 'sage',
            'greeting' => 'Every Stage 1 Boss you slay breaks one of the ten seals on Emerald Village\'s Eclipse Gate. Beware the Archon\'s Barrier-breaking Siphon!',
            'hint' => 'Celeste restores 100% HP & MP before your duel with the Astral Archon.',
        ],
        [
            'id' => 'pierrot_unmasked',
            'mapId' => 60,
            'name' => 'Pierrot the Unmasked',
            'title' => 'Labyrinth Defector',
            'role' => 'tactical_scout',
            'x' => 555,
            'y' => 180,
            'palette' => 'scholar',
            'greeting' => 'Never strike Vexis\'s Mirror Illusion with a basic Attack—it reflects your own blade! Shatter his mirror with a Class Skill or Power Strike.',
            'hint' => 'Pierrot offers Field First-Aid and stocks Stage 2 Luxury supplies.',
        ],
        [
            'id' => 'captain_nereus',
            'mapId' => 65,
            'name' => 'Captain Nereus',
            'title' => 'Deep-Tide Quartermaster',
            'role' => 'luxury_merchant',
            'x' => 555,
            'y' => 180,
            'palette' => 'captain',
            'greeting' => 'Charybdis\'s corrosive ink eats right through heavy plate! Bring Lightning skills and plenty of Transcendent Elixirs.',
            'hint' => 'Browse Tier 7–10 Mythic armaments and Luxury Elixirs before diving into Kraken\'s Maw.',
        ],
        [
            'id' => 'artificer_zephyr',
            'mapId' => 70,
            'name' => 'Chief Artificer Zephyr',
            'title' => 'Skyforge Master Engineer',
            'role' => 'blacksmith',
            'x' => 555,
            'y' => 180,
            'palette' => 'blacksmith',
            'greeting' => 'Valkyrion\'s Skyforge Lance pierces straight through weak shields! Push your armour and relics to +15 Transcendent mastery here.',
            'hint' => 'Zephyr tempers Stage 2 gear to +15 and sockets elemental Runestones.',
        ],
        [
            'id' => 'lantern_keeper',
            'mapId' => 80,
            'name' => 'The Paper Lantern Keeper',
            'title' => 'Warden of Silent Memories',
            'role' => 'healer',
            'x' => 555,
            'y' => 180,
            'palette' => 'elder',
            'greeting' => 'The Little Nowhere King is lonely, not cruel—yet his Paper Storm spares no one. Guard when his crown blazes bright gold!',
            'hint' => 'Rest here for 100% HP & MP, brew Porcelain Ward Vials, or grab final Luxury Gear before Map #84.',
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
        'eclipse_sundial' => [
            'key' => 'eclipse_sundial',
            'mapId' => 57,
            'type' => 'sequence',
            'title' => 'Sundial of Broken Dusk',
            'x' => 400,
            'y' => 250,
            'hint' => 'Align the eclipse phases in order: Dawn → Zenith → Eclipse → Twilight.',
            'nodes' => ['Eclipse', 'Twilight', 'Dawn', 'Zenith'],
            'solution' => [2, 3, 0, 1],
            'goldReward' => 1600,
            'xpReward' => 1200,
            'itemRewardId' => 35,
            'itemRewardQty' => 3,
        ],
        'mirror_labyrinth_riddle' => [
            'key' => 'mirror_labyrinth_riddle',
            'mapId' => 62,
            'type' => 'riddle',
            'title' => 'Prism of the Mirror Jester',
            'x' => 400,
            'y' => 255,
            'hint' => '"I copy your smile without feeling joy, reverse your sword without lifting steel, and shatter into a thousand lies when struck. What am I?"',
            'choices' => ['A Painting', 'A Mirror', 'A Dream', 'A Shadow'],
            'answerIndex' => 1,
            'goldReward' => 2200,
            'xpReward' => 1500,
            'itemRewardId' => 35,
            'itemRewardQty' => 4,
        ],
        'lantern_reef_braziers' => [
            'key' => 'lantern_reef_braziers',
            'mapId' => 67,
            'type' => 'lights_out',
            'title' => 'Lanterns of the Deep',
            'x' => 400,
            'y' => 255,
            'hint' => 'Balance the four neon beacons so all burn bright beneath the abyssal tide.',
            'initial' => [true, false, true, false],
            'goldReward' => 3000,
            'xpReward' => 1900,
            'itemRewardId' => 36,
            'itemRewardQty' => 4,
        ],
        'nowhere_origami_seal' => [
            'key' => 'nowhere_origami_seal',
            'mapId' => 82,
            'type' => 'riddle',
            'title' => 'Inscription of the Little King',
            'x' => 400,
            'y' => 255,
            'hint' => '"I am folded from silence, fragile as rain yet able to fly past forgotten walls. What carries the Little King\'s memories?"',
            'choices' => ['An Iron Key', 'A Paper Origami Bird', 'A Crimson Mask', 'A Brass Cog'],
            'answerIndex' => 1,
            'goldReward' => 5000,
            'xpReward' => 2800,
            'itemRewardId' => 39,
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
        'eclipse_cache'    => ['key' => 'eclipse_cache',    'mapId' => 58, 'x' => 680, 'y' => 135, 'gold' => 2000, 'itemId' => 35, 'qty' => 3],
        'mirror_chest'     => ['key' => 'mirror_chest',     'mapId' => 63, 'x' => 115, 'y' => 495, 'gold' => 3000, 'itemId' => 40, 'qty' => 2],
        'reef_pearl_box'   => ['key' => 'reef_pearl_box',   'mapId' => 68, 'x' => 680, 'y' => 495, 'gold' => 4200, 'itemId' => 36, 'qty' => 3],
        'skyforge_coffer'  => ['key' => 'skyforge_coffer',  'mapId' => 73, 'x' => 115, 'y' => 135, 'gold' => 5500, 'itemId' => 37, 'qty' => 3],
        'porcelain_vault'  => ['key' => 'porcelain_vault',  'mapId' => 78, 'x' => 685, 'y' => 135, 'gold' => 6800, 'itemId' => 38, 'qty' => 3],
        'nowhere_keepsake' => ['key' => 'nowhere_keepsake', 'mapId' => 83, 'x' => 115, 'y' => 495, 'gold' => 8000, 'itemId' => 39, 'qty' => 3],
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
        'eclipse'   => 'void',
        'labyrinth' => 'spikes',
        'reef'      => 'frost',
        'skyforge'  => 'void',
        'porcelain' => 'spikes',
        'nowhere'   => 'void',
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
        'eclipse'   => 48,
        'labyrinth' => 58,
        'reef'      => 68,
        'skyforge'  => 80,
        'porcelain' => 92,
        'nowhere'   => 110,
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
        'eclipse'   => ['Dusk Stalker', 'Eclipse Herald', 'Shard Golem', 'Twilight Wisp', 'Umbral Duelist'],
        'labyrinth' => ['Mirror Phantom', 'Scarlet Marionette', 'Glass Harlequin', 'Bloodmarble Guard', 'Prism Mimic'],
        'reef'      => ['Neon Angler', 'Coral Leviathan', 'Biolume Siren', 'Trench Stalker', 'Abyssal Jelly'],
        'skyforge'  => ['Storm Valet', 'Thunder Knight', 'Dynamo Archon', 'Skyforge Dragoon', 'Gilded Valkyrie'],
        'porcelain' => ['Cracked Figurine', 'Silk Puppeteer', 'Musicbox Automaton', 'Porcelain Duelist', 'Ivory Widow'],
        'nowhere'   => ['Rainborn Shade', 'Origami Executioner', 'Porcelain Hollow'],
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

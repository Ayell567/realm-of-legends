<?php

declare(strict_types=1);

/**
 * Grand Evolution Catalog (Phases 1–6):
 * Hero Classes & MP Skills, 3-Branch Skill Tree, Companion Pets,
 * Runestone Enchanting & Affixes, Alchemy Cauldron, Bestiary Mastery,
 * Achievements & Titles, and Endless Astral Rift scaling.
 */

function evolutionClasses(): array
{
    return [
        'knight' => [
            'key' => 'knight',
            'name' => 'Vanguard Knight',
            'icon' => '🛡️',
            'tagline' => 'Armored bulwark mastering shield stuns, barriers, and counter-strikes.',
            'hpMultiplier' => 1.18,
            'mpMultiplier' => 1.0,
            'bonusAttack' => 1,
            'bonusDefence' => 3,
            'bonusCrit' => 4,
            'speedMultiplier' => 1.0,
            'skills' => [
                [
                    'key' => 'aegis_bash',
                    'name' => 'Aegis Bash',
                    'mpCost' => 14,
                    'element' => 'lightning',
                    'multiplier' => 1.38,
                    'effect' => 'stun',
                    'description' => '14 MP · Deals 138% Lightning-infused slam and Stuns the foe for 1 turn (interrupts charges!).',
                ],
                [
                    'key' => 'iron_fortress',
                    'name' => 'Iron Fortress',
                    'mpCost' => 18,
                    'element' => 'astral',
                    'multiplier' => 1.15,
                    'effect' => 'barrier',
                    'description' => '18 MP · Deals 115% strike and erects a heavy Shield Barrier absorbing incoming hits.',
                ],
            ],
        ],
        'rogue' => [
            'key' => 'rogue',
            'name' => 'Shadow Rogue',
            'icon' => '🗡️',
            'tagline' => 'Swift assassin chaining lethal crits, venom, and bleeding wounds.',
            'hpMultiplier' => 1.0,
            'mpMultiplier' => 1.05,
            'bonusAttack' => 3,
            'bonusDefence' => 0,
            'bonusCrit' => 18,
            'speedMultiplier' => 1.12,
            'skills' => [
                [
                    'key' => 'venom_backstab',
                    'name' => 'Venom Backstab',
                    'mpCost' => 14,
                    'element' => 'poison',
                    'multiplier' => 1.45,
                    'effect' => 'bleed_poison',
                    'description' => '14 MP · High-crit strike inflicting both Poison and Bleed for 3 turns.',
                ],
                [
                    'key' => 'shadow_execute',
                    'name' => 'Shadow Execute',
                    'mpCost' => 20,
                    'element' => 'astral',
                    'multiplier' => 1.75,
                    'effect' => 'execute',
                    'description' => '20 MP · Lethal finisher! Guaranteed 2.25× Critical Hit against Bleeding, Poisoned, or Stunned foes.',
                ],
            ],
        ],
        'mage' => [
            'key' => 'mage',
            'name' => 'Arcane Battlemage',
            'icon' => '🔥',
            'tagline' => 'Spellblade detonating Fire, Frost, and Lightning elemental combos.',
            'hpMultiplier' => 0.96,
            'mpMultiplier' => 1.40,
            'bonusAttack' => 4,
            'bonusDefence' => 0,
            'bonusCrit' => 8,
            'speedMultiplier' => 1.03,
            'skills' => [
                [
                    'key' => 'pyroclasm',
                    'name' => 'Pyroclasm',
                    'mpCost' => 15,
                    'element' => 'fire',
                    'multiplier' => 1.62,
                    'effect' => 'burn',
                    'description' => '15 MP · Blazing Fireball inflicting Burn (triggers Toxic Detonation on Poisoned foes!).',
                ],
                [
                    'key' => 'glacial_storm',
                    'name' => 'Glacial Storm',
                    'mpCost' => 18,
                    'element' => 'frost',
                    'multiplier' => 1.55,
                    'effect' => 'chill_shock',
                    'description' => '18 MP · Rime tempest inflicting Chill (triggers Shatter Shock + Stun on Chilled foes!).',
                ],
            ],
        ],
        'warden' => [
            'key' => 'warden',
            'name' => 'Verdant Warden',
            'icon' => '🌿',
            'tagline' => 'Nature guardian weaving life-draining thorns, barriers, and regeneration.',
            'hpMultiplier' => 1.10,
            'mpMultiplier' => 1.20,
            'bonusAttack' => 2,
            'bonusDefence' => 2,
            'bonusCrit' => 7,
            'speedMultiplier' => 1.05,
            'skills' => [
                [
                    'key' => 'bramble_snare',
                    'name' => 'Bramble Snare',
                    'mpCost' => 14,
                    'element' => 'poison',
                    'multiplier' => 1.42,
                    'effect' => 'poison_chill',
                    'description' => '14 MP · Crushing thorns inflicting Poison and Chill to weaken enemy attacks.',
                ],
                [
                    'key' => 'siphon_blossom',
                    'name' => 'Siphon Blossom',
                    'mpCost' => 18,
                    'element' => 'astral',
                    'multiplier' => 1.52,
                    'effect' => 'lifesteal',
                    'description' => '18 MP · Astral drain dealing 152% damage, healing 50% of damage dealt, and granting a Barrier.',
                ],
            ],
        ],
    ];
}

function evolutionTalents(): array
{
    return [
        // Offense Branch
        'fierce_strikes' => [
            'key' => 'fierce_strikes',
            'branch' => 'Offense',
            'name' => 'Fierce Strikes',
            'maxRank' => 5,
            'description' => '+4 Attack per rank.',
        ],
        'keen_edge' => [
            'key' => 'keen_edge',
            'branch' => 'Offense',
            'name' => 'Keen Edge',
            'maxRank' => 5,
            'description' => '+5% Critical Hit Chance per rank.',
        ],
        'spellweaver' => [
            'key' => 'spellweaver',
            'branch' => 'Offense',
            'name' => 'Elemental Mastery',
            'maxRank' => 5,
            'description' => '+12% Class Skill & Elemental Combo damage per rank.',
        ],
        // Defense Branch
        'titan_vitality' => [
            'key' => 'titan_vitality',
            'branch' => 'Survival',
            'name' => 'Titan Vitality',
            'maxRank' => 5,
            'description' => '+26 Max HP per rank.',
        ],
        'bulwark_poise' => [
            'key' => 'bulwark_poise',
            'branch' => 'Survival',
            'name' => 'Bulwark Poise',
            'maxRank' => 5,
            'description' => '+3 Defence & +14 Shield Barrier strength per rank.',
        ],
        'arcane_well' => [
            'key' => 'arcane_well',
            'branch' => 'Survival',
            'name' => 'Arcane Wellspring',
            'maxRank' => 5,
            'description' => '+18 Max MP & +3 MP restored each combat turn per rank.',
        ],
        // Fortune & Exploration Branch
        'golden_touch' => [
            'key' => 'golden_touch',
            'branch' => 'Fortune',
            'name' => 'Golden Touch',
            'maxRank' => 5,
            'description' => '+12% Gold earned from battles and chests per rank.',
        ],
        'master_smith' => [
            'key' => 'master_smith',
            'branch' => 'Fortune',
            'name' => 'Master Forgesmith',
            'maxRank' => 5,
            'description' => '-10% Gold cost on Blacksmith Upgrades & Runestone Enchanting per rank.',
        ],
        'apex_hunter' => [
            'key' => 'apex_hunter',
            'branch' => 'Fortune',
            'name' => 'Monster Scholar',
            'maxRank' => 5,
            'description' => '+12% Battle XP & +8% Loot Drop Chance per rank.',
        ],
    ];
}

function evolutionCompanions(): array
{
    return [
        'wisp' => [
            'key' => 'wisp',
            'name' => 'Glow Wisp',
            'title' => 'Lantern Spirit of Emerald Heartland',
            'color' => '#8ef7c8',
            'unlockRule' => 'Starter companion bonded to every adventurer.',
            'passive' => 'Illuminates dark caves and restores 8% HP & 15% MP after every battle victory.',
        ],
        'wolf' => [
            'key' => 'wolf',
            'name' => 'Frost Wolf Pup',
            'title' => 'Loyal Fang of Frostpeak',
            'color' => '#8ad8ff',
            'unlockRule' => 'Reach Level 6 or discover Frostpeak Mountains.',
            'passive' => '+8% Crit Chance; lunges every 2nd battle turn for bonus Frost damage & Chill.',
        ],
        'owl' => [
            'key' => 'owl',
            'name' => 'Clockwork Owl',
            'title' => 'Brass Scout of the Observatory',
            'color' => '#ffd275',
            'unlockRule' => 'Solve 2 Ancient Puzzles or reach Level 9.',
            'passive' => '+22% Battle Gold, +15% Item Drop Chance, and pings secrets on the minimap.',
        ],
        'drake' => [
            'key' => 'drake',
            'name' => 'Ember Hatchling',
            'title' => 'Cinder Wyrmling of Ashen Wastes',
            'color' => '#ff7d4d',
            'unlockRule' => 'Defeat 2 Bosses or reach Level 12.',
            'passive' => '+6 Attack; breathes searing embers every 2nd battle turn to inflict Burn.',
        ],
        'hirono' => [
            'key' => 'hirono',
            'name' => 'Little Nowhere',
            'title' => 'Keepsake Companion of the Paper Throne',
            'color' => '#f5e6c4',
            'unlockRule' => 'Defeat Hirono, The Little Nowhere King in Stage 2.',
            'passive' => '+15% Attack & Defence, +20% Gold, and hurls origami memory shards every 2nd battle turn!',
        ],
    ];
}

function evolutionRarityMultipliers(): array
{
    return [
        'common'    => ['label' => 'Common',    'mult' => 1.00, 'color' => '#cfc8b8'],
        'uncommon'  => ['label' => 'Uncommon',  'mult' => 1.10, 'color' => '#8ad879'],
        'rare'      => ['label' => 'Rare',      'mult' => 1.22, 'color' => '#6ec4ff'],
        'epic'      => ['label' => 'Epic',      'mult' => 1.36, 'color' => '#c88cff'],
        'legendary' => ['label' => 'Legendary', 'mult' => 1.52, 'color' => '#ffb84d'],
    ];
}

function evolutionAffixes(): array
{
    return [
        'keen'     => ['key' => 'keen',     'label' => 'of Precision', 'desc' => '+8% Crit Chance'],
        'vampiric' => ['key' => 'vampiric', 'label' => 'of the Leech', 'desc' => '8% Lifesteal on attacks'],
        'gilded'   => ['key' => 'gilded',   'label' => 'of Prosperity','desc' => '+15% Battle Gold'],
        'thorns'   => ['key' => 'thorns',   'label' => 'of Thorns',    'desc' => 'Reflects 18% melee damage'],
        'arcane'   => ['key' => 'arcane',   'label' => 'of Wisdom',    'desc' => '+20 Max MP'],
    ];
}

function evolutionRunes(): array
{
    return [
        'fire'      => ['element' => 'fire',      'name' => 'Ember Rune',     'materialId' => 4,  'materialName' => 'Shadow Essence',  'goldCost' => 65,  'desc' => ' Basic & Power attacks scorch foes (35% Burn chance).'],
        'frost'     => ['element' => 'frost',     'name' => 'Rime Rune',      'materialId' => 26, 'materialName' => 'Frost Crystal',   'goldCost' => 95,  'desc' => 'Attacks chill foes (35% Chill chance; +35% vs Volcanic).'],
        'poison'    => ['element' => 'poison',    'name' => 'Venom Rune',     'materialId' => 28, 'materialName' => 'Venom Sac',       'goldCost' => 120, 'desc' => 'Attacks envenom foes (40% Poison chance).'],
        'lightning' => ['element' => 'lightning', 'name' => 'Storm Rune',     'materialId' => 27, 'materialName' => 'Sunstone Shard',  'goldCost' => 135, 'desc' => 'Attacks shock foes (25% Stun chance; +35% vs Clockwork).'],
        'astral'    => ['element' => 'astral',    'name' => 'Starlight Rune', 'materialId' => 5,  'materialName' => 'Ancient Core',    'goldCost' => 180, 'desc' => 'Attacks siphon +6 MP & deal +25% vs Undead/Astral.'],
    ];
}

function evolutionAlchemyRecipes(): array
{
    return [
        [
            'key' => 'brew_mana',
            'resultItemId' => 31,
            'resultName' => 'Arcane Mana Vial',
            'resultQty' => 2,
            'goldCost' => 25,
            'materialId' => 4,
            'materialName' => 'Shadow Essence',
            'materialQty' => 1,
            'description' => 'Brews 2× Arcane Mana Vials (+45 MP, +15 HP each).',
        ],
        [
            'key' => 'brew_fury',
            'resultItemId' => 32,
            'resultName' => 'Tonic of Fury',
            'resultQty' => 1,
            'goldCost' => 40,
            'materialId' => 4,
            'materialName' => 'Shadow Essence',
            'materialQty' => 2,
            'description' => 'Brews 1× Tonic of Fury (+30% Attack for 3 turns & +40 HP).',
        ],
        [
            'key' => 'brew_aegis',
            'resultItemId' => 33,
            'resultName' => 'Aegis Draught',
            'resultQty' => 1,
            'goldCost' => 45,
            'materialId' => 26,
            'materialName' => 'Frost Crystal',
            'materialQty' => 1,
            'description' => 'Brews 1× Aegis Draught (75-HP Shield Barrier & +35 HP).',
        ],
        [
            'key' => 'brew_panacea',
            'resultItemId' => 34,
            'resultName' => 'Panacea Elixir',
            'resultQty' => 1,
            'goldCost' => 75,
            'materialId' => 28,
            'materialName' => 'Venom Sac',
            'materialQty' => 1,
            'description' => 'Brews 1× Panacea Elixir (+150 HP, +60 MP & cleanses debuffs).',
        ],
        [
            'key' => 'brew_transcendent',
            'resultItemId' => 40,
            'resultName' => 'Transcendent Elixir',
            'resultQty' => 1,
            'goldCost' => 350,
            'materialId' => 35,
            'materialName' => 'Eclipse Shard',
            'materialQty' => 2,
            'description' => 'Brews 1× Transcendent Elixir (+1,500 HP & +300 MP).',
        ],
        [
            'key' => 'brew_porcelain_ward',
            'resultItemId' => 42,
            'resultName' => 'Porcelain Ward Vial',
            'resultQty' => 1,
            'goldCost' => 650,
            'materialId' => 38,
            'materialName' => 'Porcelain Fragment',
            'materialQty' => 2,
            'description' => 'Brews 1× Porcelain Ward Vial (+750 HP, +150 MP & +75 Shield Barrier).',
        ],
    ];
}

function evolutionAchievements(): array
{
    return [
        'first_victory'   => ['key' => 'first_victory',   'name' => 'First Blood',         'title' => 'Sworn Blade',        'desc' => 'Win your first monster encounter.'],
        'level_5'         => ['key' => 'level_5',         'name' => 'Rising Hero',         'title' => 'Vanguard',           'desc' => 'Reach Character Level 5.'],
        'level_15'        => ['key' => 'level_15',        'name' => 'Veteran Champion',    'title' => 'High Champion',      'desc' => 'Reach Character Level 15.'],
        'level_25'        => ['key' => 'level_25',        'name' => 'Mythic Ascendant',    'title' => 'Demigod',            'desc' => 'Reach Character Level 25.'],
        'explorer_15'     => ['key' => 'explorer_15',     'name' => 'Frontier Scout',      'title' => 'Wayfarer',           'desc' => 'Discover 15 maps across the kingdom.'],
        'explorer_54'     => ['key' => 'explorer_54',     'name' => 'Master Cartographer', 'title' => 'Grand Cartographer', 'desc' => 'Discover all 54 maps across all 9 regions.'],
        'puzzle_3'        => ['key' => 'puzzle_3',        'name' => 'Rune Seeker',         'title' => 'Lorekeeper',         'desc' => 'Solve 3 Ancient World Puzzles.'],
        'puzzle_10'       => ['key' => 'puzzle_10',       'name' => 'Grand Puzzler',       'title' => 'Sphinxbreaker',      'desc' => 'Solve all 10 Ancient World Puzzles.'],
        'forge_5'         => ['key' => 'forge_5',         'name' => 'Tempered Steel',      'title' => 'Ironwright',         'desc' => 'Forge any piece of equipment to +5.'],
        'forge_10'        => ['key' => 'forge_10',        'name' => 'Masterwork Artisan',  'title' => 'Grand Forgemaster',  'desc' => 'Forge any piece of equipment to +10.'],
        'legendary_gear'  => ['key' => 'legendary_gear',  'name' => 'Relic of Legend',     'title' => 'Runebearer',         'desc' => 'Enchant an item up to Legendary rarity.'],
        'boss_slayer_3'   => ['key' => 'boss_slayer_3',   'name' => 'Bane of Warlords',    'title' => 'Boss Hunter',        'desc' => 'Defeat 3 distinct regional bosses.'],
        'regent_slayer'   => ['key' => 'regent_slayer',   'name' => 'Fall of the Citadel', 'title' => 'Ashen Conqueror',    'desc' => 'Defeat the Infernal Regent.'],
        'archon_slayer'   => ['key' => 'archon_slayer',   'name' => 'Savior of Eternity',  'title' => 'Astral Sovereign',   'desc' => 'Defeat the Astral Archon.'],
        'rift_5'          => ['key' => 'rift_5',          'name' => 'Rift Diver',          'title' => 'Riftwalker',         'desc' => 'Clear Floor 5 of the Endless Astral Rift.'],
        'rift_15'         => ['key' => 'rift_15',         'name' => 'Lord of Infinity',    'title' => 'Eternal Legend',     'desc' => 'Clear Floor 15 of the Endless Astral Rift.'],
        'stage2_unlocked' => ['key' => 'stage2_unlocked', 'name' => 'Beyond the Eclipse',  'title' => 'Eclipse Walker',     'desc' => 'Break all 10 Stage 1 Boss Seals and unseal Stage 2.'],
        'explorer_84'     => ['key' => 'explorer_84',     'name' => 'Master of Both Realms','title' => 'Worldstrider',      'desc' => 'Discover all 84 maps across Stage 1 & Stage 2.'],
        'forge_15'        => ['key' => 'forge_15',        'name' => 'Transcendent Artisan','title' => 'Apex Forgemaster',   'desc' => 'Forge any piece of equipment to +15.'],
        'jester_kraken_slayer' => ['key' => 'jester_kraken_slayer', 'name' => 'Mirror & Abyss', 'title' => 'Tidebreaker', 'desc' => 'Defeat both Vexis, The Mirror Jester and Charybdis, The Lantern Kraken.'],
        'porcelain_slayer'=> ['key' => 'porcelain_slayer','name' => 'Shattered Salon',     'title' => 'Kintsugi Knight',    'desc' => 'Defeat Mademoiselle Vitra, The Porcelain Empress.'],
        'nowhere_sovereign'=> ['key' => 'nowhere_sovereign','name' => 'Beyond Nowhere',    'title' => 'Sovereign of Nowhere','desc' => 'Defeat Hirono, The Little Nowhere King and complete Stage 2!'],
    ];
}

function evolutionBiomeWeakness(string $biome): ?string
{
    return match ($biome) {
        'frost'     => 'fire',
        'volcanic'  => 'frost',
        'desert'    => 'frost',
        'swamp'     => 'fire',
        'forest'    => 'fire',
        'clockwork' => 'lightning',
        'ruins'     => 'astral',
        'astral'    => 'astral',
        'eclipse'   => 'astral',
        'labyrinth' => 'fire',
        'reef'      => 'lightning',
        'skyforge'  => 'frost',
        'porcelain' => 'fire',
        'nowhere'   => 'astral',
        default     => null,
    };
}

function evolutionRiftFloorConfig(int $floor, array $allMonsters): array
{
    $f = max(1, $floor);
    $modifiers = [
        ['name' => 'Solar Surge',      'desc' => 'Fire & Astral attacks deal +25% damage.', 'goldMult' => 1.15, 'hpMult' => 1.0,  'atkMult' => 1.05],
        ['name' => 'Gilded Vault',     'desc' => '+60% Gold reward on floor clear!',        'goldMult' => 1.60, 'hpMult' => 1.05, 'atkMult' => 1.0],
        ['name' => 'Titan Plating',    'desc' => 'Rift guardian has +20% HP & Guard stance.', 'goldMult' => 1.30, 'hpMult' => 1.20, 'atkMult' => 0.95],
        ['name' => 'Void Frenzy',      'desc' => 'Fierce guardian (+15% Atk) with +40% XP!', 'goldMult' => 1.25, 'hpMult' => 0.95, 'atkMult' => 1.15],
    ];
    $mod = $modifiers[($f - 1) % count($modifiers)];
    $isBossFloor = ($f % 5 === 0);

    $pool = array_values(array_filter(
        $allMonsters,
        static fn(array $m): bool => $isBossFloor ? !empty($m['isBoss']) : empty($m['isBoss'])
    )) ?: $allMonsters;

    $template = $pool[($f * 3) % count($pool)];
    $hp = (int) round((65 + $f * 38 + ($f * $f * 2.2)) * ($isBossFloor ? 1.45 : 1.0) * $mod['hpMult']);
    $atk = (int) round((11 + $f * 4.2) * ($isBossFloor ? 1.18 : 1.0) * $mod['atkMult']);
    $def = (int) round(3 + $f * 1.8);
    $xp = (int) round((45 + $f * 28) * ($isBossFloor ? 1.6 : 1.0));
    $gold = (int) round((35 + $f * 24) * ($isBossFloor ? 1.7 : 1.0) * $mod['goldMult']);

    $dropMaterials = [4, 26, 27, 28, 29, 6, 5, 30];
    $dropId = $dropMaterials[min(count($dropMaterials) - 1, (int) floor(($f - 1) / 3))];

    return [
        'floor' => $f,
        'isBossFloor' => $isBossFloor,
        'modifier' => $mod,
        'monster' => [
            'id' => (int) $template['id'],
            'name' => ($isBossFloor ? "Rift Sovereign " : "Rift ") . $template['name'] . " [F{$f}]",
            'hp' => $hp,
            'attack' => $atk,
            'defence' => $def,
            'xpReward' => $xp,
            'goldReward' => $gold,
            'dropItemId' => $dropId,
            'dropChance' => $isBossFloor ? 100 : 75,
            'aiType' => $isBossFloor ? 'boss' : ($template['aiType'] ?? 'stalker'),
            'isBoss' => $isBossFloor,
        ],
    ];
}

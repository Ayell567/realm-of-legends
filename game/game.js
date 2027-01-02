(() => {
    "use strict";

    const canvas = document.getElementById("game-canvas");
    const gameDataElement = document.getElementById("game-data");
    if (!canvas || !gameDataElement || !window.RealmWorld || !window.RealmRenderer) {
        return;
    }
    const context = canvas.getContext("2d");
    if (!context) {
        return;
    }

    const coordinateLabel = document.getElementById("world-coordinate");
    const interactionPrompt = document.getElementById("interaction-prompt");
    const locationTitle = document.getElementById("world-title");
    const regionLabel = document.getElementById("world-region");
    const questTitleEl = document.getElementById("quest-title");
    const questCounter = document.getElementById("quest-counter");
    const questTracker = document.getElementById("quest-tracker");
    const gameStatus = document.getElementById("game-status");

    const dialogueBox = document.getElementById("npc-dialogue");
    const dialogueClose = document.getElementById("dialogue-close");
    const dialogueRole = document.getElementById("npc-dialogue-role");
    const dialogueTitle = document.getElementById("npc-dialogue-title");
    const dialogueBody = document.getElementById("npc-dialogue-body");
    const dialogueHint = document.getElementById("npc-dialogue-hint");
    const dialogueActions = document.getElementById("npc-dialogue-actions");

    const bossBanner = document.getElementById("boss-banner");
    const bossBannerTitle = document.getElementById("boss-banner-title");
    const bossBannerSub = document.getElementById("boss-banner-sub");

    const battleOverlay = document.getElementById("battle-overlay");
    const bossPortraitWrap = document.getElementById("boss-portrait-wrap");
    const battleBossPortrait = document.getElementById("battle-boss-portrait");
    const bossPhaseBadge = document.getElementById("boss-phase-badge");
    const stage2GateOverlay = document.getElementById("stage2-gate-overlay");
    const stage2SealList = document.getElementById("stage2-seal-list");
    const stage2GateSummary = document.getElementById("stage2-gate-summary");
    const victoryReturnVillageBtn = document.getElementById("victory-return-village");
    const victoryKickerEl = document.getElementById("victory-kicker");
    const victorySubtitleEl = document.getElementById("victory-subtitle");
    const battleKicker = document.getElementById("battle-kicker");
    const battleLog = document.getElementById("battle-log");
    const battleIntentBadge = document.getElementById("battle-intent-badge");
    const battleWeaknessBadge = document.getElementById("battle-monster-weakness");
    const battleComboFlash = document.getElementById("battle-combo-flash");
    const battleMonsterStatuses = document.getElementById("battle-monster-statuses");
    const battlePlayerBarrier = document.getElementById("battle-player-barrier");
    const battlePlayerFury = document.getElementById("battle-player-fury");
    const battlePlayerVuln = document.getElementById("battle-player-vuln");
    const battleRiftNext = document.getElementById("battle-rift-next");
    const skillBtn1 = document.getElementById("battle-skill-1");
    const skillBtn2 = document.getElementById("battle-skill-2");
    const attackButton = document.getElementById("battle-attack");
    const powerStrikeButton = document.getElementById("battle-power");
    const defendButton = document.getElementById("battle-defend");
    const potionButton = document.getElementById("battle-potion");
    const runButton = document.getElementById("battle-run");

    const soundToggle = document.getElementById("sound-toggle");
    const bgmToggle = document.getElementById("bgm-toggle");
    const viewModeToggle = document.getElementById("view-mode-toggle");
    const worldViewToggle = document.getElementById("world-view-toggle");
    const canvasAudioToast = document.getElementById("canvas-audio-toast");
    const canvasAudioIcon = document.getElementById("canvas-audio-icon");
    const canvasAudioLabel = document.getElementById("canvas-audio-label");
    const VIEW_MODE_KEY = "realm_of_legends_maximized";
    let audioToastTimer = null;
    let isMaximized = false;
    const talentDot = document.getElementById("talent-dot");
    const levelUpToast = document.getElementById("level-up-toast");
    const saveIndicator = document.getElementById("save-indicator");
    const treasureToast = document.getElementById("treasure-toast");
    const mapTransition = document.getElementById("map-transition");
    const trapFlash = document.getElementById("trap-flash");

    const shopOverlay = document.getElementById("shop-overlay");
    const shopItemsElement = document.getElementById("shop-items");
    const forgeOverlay = document.getElementById("forge-overlay");
    const forgeItemsElement = document.getElementById("forge-items");
    const heroOverlay = document.getElementById("hero-overlay");
    const heroContentElement = document.getElementById("hero-content");
    const inventoryOverlay = document.getElementById("inventory-overlay");
    const inventoryItemsElement = document.getElementById("inventory-items");
    const worldmapOverlay = document.getElementById("worldmap-overlay");
    const atlasCanvas = document.getElementById("atlas-canvas");
    const bestiaryOverlay = document.getElementById("bestiary-overlay");
    const riftOverlay = document.getElementById("rift-overlay");
    const questsOverlay = document.getElementById("quests-overlay");
    const puzzleOverlay = document.getElementById("puzzle-overlay");
    const shrineOverlay = document.getElementById("shrine-overlay");
    const victoryOverlay = document.getElementById("victory-overlay");

    const { clamp, createWorldConfig } = window.RealmWorld;
    const gameData = JSON.parse(gameDataElement.textContent);
    const audio = window.realmOfLegendsAudio || null;
    const world = createWorldConfig(gameData, canvas.width, canvas.height);
    const renderer = window.RealmRenderer.createRenderer(context, world);
    const { width, height, playerRadius } = world;

    const player = {
        x: clamp(Number(gameData.player.x), 16, width - 16),
        y: clamp(Number(gameData.player.y), 16, height - 16),
        facing: "down",
        moving: false,
        walkTime: 0,
        dashTimer: 0,
        dashCooldown: 0,
        dashCooldownMax: 1.25,
        dashDx: 0,
        dashDy: 1
    };

    const companionPos = {
        x: player.x - 28,
        y: player.y + 8
    };

    let dashTrail = [];
    let floatingTexts = [];
    let atlasNodes = [];

    let positionDirty =
        Math.round(player.x) !== Math.round(Number(gameData.player.x)) ||
        Math.round(player.y) !== Math.round(Number(gameData.player.y));
    let positionRevision = positionDirty ? 1 : 0;
    const keys = new Set();

    let currentMap = { ...gameData.map };
    let currentMapId = Number(currentMap.id);
    let currentPlayer = { ...gameData.player };
    let questState = { ...gameData.quest };
    let questChain = [...(gameData.quests || [])];
    let potionCount = Number(gameData.potion.quantity);
    let inventoryItems = [...gameData.inventory];
    let bestiaryList = [...(gameData.bestiary || [])];

    let shopFilter = "all";
    let forgeTab = "upgrade";
    let heroTab = "talents";
    let selectedEnchantItemId = null;

    const discoveredMapIds = new Set((gameData.discoveredMapIds || []).map(Number));
    const solvedPuzzles = new Set(gameData.solvedPuzzles || []);
    const openedTreasures = new Set(gameData.openedTreasures || []);
    const defeatedBossIds = new Set((gameData.defeatedMonsterIds || []).map(Number));
    const unlockedCompanions = new Set(gameData.unlockedCompanions || ["wisp"]);
    const unlockedAchievements = new Set(gameData.unlockedAchievements || []);

    let mapEnemies = [];
    let mapTraps = [...(currentMap.traps || [])];
    let worldEvent = null;
    const activeTrapContacts = new Set();
    const trapDamageCooldowns = new Map();
    let trapDamagePending = false;

    let powerStrikeCooldown = Number(gameData.activeBattle?.powerStrikeCooldown || 0);
    let playerBarrier = Number(gameData.activeBattle?.playerBarrier || 0);
    let playerFuryTurns = Number(gameData.activeBattle?.playerFuryTurns || 0);
    let playerVulnerableTurns = Number(gameData.activeBattle?.playerVulnerableTurns || 0);
    let playerVx = 0;
    let playerVy = 0;
    let activeEncounter = null;
    let battleMonster = null;
    let battleActive = false;
    let battleIsRift = Boolean(gameData.activeBattle?.isRift);
    let battleRiftFloor = Number(gameData.activeBattle?.riftFloor || 0);
    let battleStarting = false;
    let battleActionPending = false;
    let battleFinished = false;
    let bossBannerActive = false;
    let transitioning = false;
    let blockedEncounterKey = null;

    let dialogueOpen = false;
    let shopOpen = false;
    let forgeOpen = false;
    let heroOpen = false;
    let inventoryOpen = false;
    let worldmapOpen = false;
    let bestiaryOpen = false;
    let riftOpen = false;
    let questsOpen = false;
    let puzzleOpen = false;
    let shrineOpen = false;
    let stage2GateOpen = false;
    let bossHurtFlashUntil = 0;
    let stage2Status = gameData.stage2Status || { requiredCount: 10, brokenCount: 0, unlocked: false, seals: [] };
    let shopLuxuryMode = false;
    let victoryOpen = false;
    let chestOpening = false;

    let previousTime = 0;
    let levelUpTimeout = null;
    let saveIndicatorTimeout = null;
    let saveTimer = null;
    let pendingPositionSave = null;
    let treasureToastTimeout = null;

    function addFloatingText(text, x, y, color = "#ffe88a", size = 13) {
        floatingTexts.push({ text, x, y, color, size, age: 0, maxAge: 1.15 });
    }

    function syncProgressionMeta(result) {
        if (!result) return;
        if (Array.isArray(result.unlockedCompanions)) {
            unlockedCompanions.clear();
            result.unlockedCompanions.forEach((k) => unlockedCompanions.add(k));
        }
        if (Array.isArray(result.unlockedAchievements)) {
            const prevSize = unlockedAchievements.size;
            unlockedAchievements.clear();
            result.unlockedAchievements.forEach((k) => unlockedAchievements.add(k));
            if (unlockedAchievements.size > prevSize && prevSize > 0) {
                showTreasureToast("🏆 Achievement Unlocked! Open Hero Hall (K) to equip its Title.");
            }
        }
        if (Array.isArray(result.bestiary)) {
            bestiaryList = result.bestiary;
        }
        if (result.stage2Status) {
            stage2Status = result.stage2Status;
            gameData.stage2Status = result.stage2Status;
        }
    }

    function isAnyModalOpen() {
        return (
            dialogueOpen || shopOpen || forgeOpen || heroOpen || inventoryOpen ||
            worldmapOpen || bestiaryOpen || riftOpen || questsOpen || puzzleOpen ||
            shrineOpen || stage2GateOpen || victoryOpen
        );
    }

    function isBusy() {
        return (
            isAnyModalOpen() || battleActive || battleStarting || bossBannerActive ||
            transitioning || chestOpening || trapDamagePending
        );
    }

    function closeAllModals() {
        dialogueOpen = false;
        shopOpen = false;
        forgeOpen = false;
        heroOpen = false;
        inventoryOpen = false;
        worldmapOpen = false;
        bestiaryOpen = false;
        riftOpen = false;
        questsOpen = false;
        puzzleOpen = false;
        shrineOpen = false;
        stage2GateOpen = false;
        [
            dialogueBox, shopOverlay, forgeOverlay, heroOverlay, inventoryOverlay,
            worldmapOverlay, bestiaryOverlay, riftOverlay, questsOverlay, puzzleOverlay, shrineOverlay, stage2GateOverlay
        ].forEach((el) => { if (el) el.hidden = true; });
        keys.clear();
    }

    function updateMusicForCurrentMap() {
        if (!audio || typeof audio.setMusicMode !== "function") return;
        if (battleActive && battleIsRift) {
            audio.setMusicMode("rift");
            return;
        }
        if (battleActive && battleMonster && battleMonster.isBoss) {
            audio.setMusicMode("boss");
            return;
        }
        if (currentMap.biome === "nowhere") {
            audio.setMusicMode("nowhere");
        } else if (currentMap.biome === "porcelain") {
            audio.setMusicMode("porcelain");
        } else if (["eclipse", "labyrinth", "reef", "skyforge"].includes(currentMap.biome)) {
            audio.setMusicMode("eclipse");
        } else if (currentMap.difficulty === "Safe" || currentMapId === 1) {
            audio.setMusicMode("village");
        } else if (["ruins", "swamp", "volcanic", "astral", "clockwork"].includes(currentMap.biome)) {
            audio.setMusicMode("dungeon");
        } else {
            audio.setMusicMode("frontier");
        }
    }

    function rollWorldEventForMap() {
        worldEvent = null;
        if (currentMap.difficulty === "Safe" || currentMapId === 1) return;

        // Deterministic yet lively chance based on map + time seed
        const roll = Math.random();
        const candidateX = 180 + Math.round(Math.random() * 440);
        const candidateY = 170 + Math.round(Math.random() * 260);
        if (world.collides(currentMapId, candidateX, candidateY, 16, true)) return;

        if (roll < 0.36) {
            worldEvent = {
                type: "treasure_goblin",
                x: candidateX,
                y: candidateY,
                claimed: false,
                escapeTimer: 16
            };
        } else if (roll < 0.64) {
            worldEvent = {
                type: "fortune_shrine",
                x: candidateX,
                y: candidateY,
                claimed: false
            };
        }
    }

    function spawnEnemiesForCurrentMap() {
        mapEnemies = [];
        const roster = currentMap.monsters || [];
        if (roster.length === 0) return;

        if (currentMapId === 2) {
            const slimeDef = roster.find((m) => Number(m.id) === 1);
            if (slimeDef) {
                const q1 = questChain.find((q) => Number(q.id) === 1);
                const count = (q1 && q1.status === "active")
                    ? Math.max(1, Number(q1.targetCount) - Number(q1.progress))
                    : 2;
                world.slimeSpawns.slice(0, count).forEach((pt, idx) => {
                    mapEnemies.push({
                        ...slimeDef,
                        uid: `slime-${idx}`,
                        slimeIndex: (q1 ? Number(q1.progress) : 0) + idx,
                        x: pt.x,
                        y: pt.y,
                        homeX: pt.x,
                        homeY: pt.y,
                        patrol: [pt, { x: pt.x + 28, y: pt.y - 18 }],
                        patrolIdx: 0,
                        phase: idx * 1.6,
                        alerted: false,
                        lungeTimer: 0
                    });
                });
            }
            const goblinDef = roster.find((m) => Number(m.id) === 2);
            if (goblinDef && !defeatedBossIds.has(2)) {
                mapEnemies.push({
                    ...goblinDef,
                    uid: "boss-2",
                    x: 335,
                    y: 465,
                    homeX: 335,
                    homeY: 465,
                    phase: 0.5,
                    alerted: false
                });
            }
            return;
        }

        let roamIndex = 0;
        roster.forEach((monster) => {
            const mId = Number(monster.id);
            if (monster.isBoss) {
                if (defeatedBossIds.has(mId)) return;
                const bossPos = (currentMapId === 3 && monster.name === "Shadow Knight")
                    ? { x: 400, y: 290 }
                    : { x: 400, y: 135 };
                mapEnemies.push({
                    ...monster,
                    uid: `boss-${mId}`,
                    x: bossPos.x,
                    y: bossPos.y,
                    homeX: bossPos.x,
                    homeY: bossPos.y,
                    phase: mId * 0.4,
                    alerted: false
                });
            } else {
                const slot = world.roamSlots[roamIndex % world.roamSlots.length];
                roamIndex += 1;
                mapEnemies.push({
                    ...monster,
                    uid: `mob-${mId}-${roamIndex}`,
                    x: slot.x,
                    y: slot.y,
                    homeX: slot.x,
                    homeY: slot.y,
                    patrol: slot.patrol,
                    patrolIdx: 0,
                    phase: roamIndex * 1.3,
                    alerted: false,
                    lungeTimer: 0,
                    strafeDir: roamIndex % 2 === 0 ? 1 : -1
                });
            }
        });
    }

    function syncMapState(nextMap) {
        if (nextMap) {
            currentMap = { ...currentMap, ...nextMap };
            currentMapId = Number(currentMap.id);
            mapTraps = [...(nextMap.traps || [])];
            if (Array.isArray(nextMap.discoveredMapIds)) {
                nextMap.discoveredMapIds.forEach((id) => discoveredMapIds.add(Number(id)));
            }
        }
        discoveredMapIds.add(currentMapId);
        companionPos.x = player.x - 26;
        companionPos.y = player.y + 8;
        activeTrapContacts.clear();
        trapDamageCooldowns.clear();
        blockedEncounterKey = null;
        spawnEnemiesForCurrentMap();
        rollWorldEventForMap();
        updateMapHeader();
        updateMusicForCurrentMap();
    }

    function moveEntityWithSlide(entity, vx, vy, deltaTime, radius = 12) {
        const nextX = clamp(entity.x + vx * deltaTime, 26, width - 26);
        const nextY = clamp(entity.y + vy * deltaTime, 26, height - 26);
        if (!world.collides(currentMapId, nextX, entity.y, radius, false)) entity.x = nextX;
        if (!world.collides(currentMapId, entity.x, nextY, radius, false)) entity.y = nextY;
    }

    function updateWorldEvent(deltaTime) {
        if (!worldEvent || worldEvent.claimed || isBusy()) return;
        if (worldEvent.type !== "treasure_goblin") return;

        const dx = worldEvent.x - player.x;
        const dy = worldEvent.y - player.y;
        const dist = Math.hypot(dx, dy) || 1;

        if (dist <= 26) {
            worldEvent.claimed = true;
            void claimWorldEvent("treasure_goblin");
            return;
        }
        if (dist <= 155) {
            // Flee away from the player! Catch it with Dash (Space/Shift)!
            moveEntityWithSlide(worldEvent, (dx / dist) * 145, (dy / dist) * 145, deltaTime, 12);
        }
    }

    function steerEntitySmart(entity, targetX, targetY, speed, deltaTime, radius = 12) {
        const dx = targetX - entity.x;
        const dy = targetY - entity.y;
        const dist = Math.hypot(dx, dy);
        if (dist < 1) return false;
        const baseAngle = Math.atan2(dy, dx);
        const testOffsets = [0, 0.66, -0.66, 1.25, -1.25];
        for (const offset of testOffsets) {
            const ang = baseAngle + offset;
            const vx = Math.cos(ang) * speed;
            const vy = Math.sin(ang) * speed;
            const nx = clamp(entity.x + vx * deltaTime, 26, width - 26);
            const ny = clamp(entity.y + vy * deltaTime, 26, height - 26);
            if (!world.collides(currentMapId, nx, ny, radius, false)) {
                entity.x = nx;
                entity.y = ny;
                return true;
            }
        }
        moveEntityWithSlide(entity, (dx / dist) * speed, (dy / dist) * speed, deltaTime, radius);
        return true;
    }

    function updateEnemies(deltaTime, time) {
        const layout = world.getMapLayout(currentMapId);
        const mapLevel = Math.max(1, Number(currentMap.level || 1));
        const speedScale = 1 + Math.min(0.28, mapLevel * 0.005);
        let alertedPackIndex = 0;

        mapEnemies.forEach((enemy) => {
            if (enemy.uid === blockedEncounterKey) {
                enemy.alerted = false;
                return;
            }
            const dx = player.x - enemy.x;
            const dy = player.y - enemy.y;
            const dist = Math.hypot(dx, dy) || 1;

            // Living Boss Arena Tracking (tethered within 38px of home pedestal)
            if (enemy.isBoss) {
                if (dist <= 210) {
                    enemy.alerted = true;
                    const desiredX = clamp(enemy.homeX + (dx / dist) * 36, enemy.homeX - 38, enemy.homeX + 38);
                    const desiredY = clamp(enemy.homeY + (dy / dist) * 32, enemy.homeY - 34, enemy.homeY + 34);
                    steerEntitySmart(enemy, desiredX, desiredY, 44 * speedScale, deltaTime, 18);
                } else {
                    enemy.alerted = false;
                    if (Math.hypot(enemy.homeX - enemy.x, enemy.homeY - enemy.y) > 4) {
                        steerEntitySmart(enemy, enemy.homeX, enemy.homeY, 34, deltaTime, 18);
                    }
                }
                return;
            }

            const ai = enemy.aiType || "patrol";

            // Pack pincer flank offset for secondary alerted chasers
            const flankAngle = alertedPackIndex === 0 ? 0 : (alertedPackIndex % 2 === 1 ? Math.PI / 2 : -Math.PI / 2);
            const flankDist = alertedPackIndex === 0 ? 0 : 52;
            const pAngle = Math.atan2(dy, dx);
            const flankX = player.x - Math.cos(pAngle + flankAngle) * flankDist;
            const flankY = player.y - Math.sin(pAngle + flankAngle) * flankDist;

            if (ai === "stalker") {
                const aggroRange = 255 + Math.min(55, mapLevel * 1.2);
                if (dist <= aggroRange) {
                    enemy.alerted = true;
                    alertedPackIndex += 1;
                    enemy.lungeTimer = (enemy.lungeTimer || 0) + deltaTime;
                    const cycle = enemy.lungeTimer % 1.45;
                    const speed = (cycle < 0.28 ? 22 : (cycle < 0.95 ? 120 : 58)) * speedScale;
                    // Predictive lead interception toward where player is running!
                    const leadX = clamp(flankX + playerVx * 0.36, 30, width - 30);
                    const leadY = clamp(flankY + playerVy * 0.36, 30, height - 30);
                    if (dist > 20) steerEntitySmart(enemy, leadX, leadY, speed, deltaTime);
                } else {
                    enemy.alerted = false;
                    enemy.lungeTimer = 0;
                }
            } else if (ai === "ranged") {
                if (dist <= 260) {
                    enemy.alerted = true;
                    alertedPackIndex += 1;
                    // Maintain tactical orbit (115-195px), surge in if an ally flanks
                    const desiredDist = alertedPackIndex > 1 ? 105 : 155;
                    const radial = dist > desiredDist + 25 ? 1 : (dist < desiredDist - 25 ? -0.75 : 0);
                    const perpX = (-dy / dist) * enemy.strafeDir;
                    const perpY = (dx / dist) * enemy.strafeDir;
                    const tx = enemy.x + ((dx / dist) * radial + perpX * 0.85) * 90;
                    const ty = enemy.y + ((dy / dist) * radial + perpY * 0.85) * 90;
                    if (dist > 22) steerEntitySmart(enemy, tx, ty, 70 * speedScale, deltaTime);
                } else {
                    enemy.alerted = false;
                }
            } else if (ai === "guardian") {
                // Guard nearest objective on the map (boss, unopened chest, unsolved puzzle)
                let objX = enemy.homeX;
                let objY = enemy.homeY;
                const liveBoss = mapEnemies.find((m) => m.isBoss);
                const openChest = layout.treasures.find((t) => !openedTreasures.has(t.key));
                const openPuzzle = layout.puzzles.find((p) => !solvedPuzzles.has(p.key));
                if (liveBoss) { objX = liveBoss.x; objY = liveBoss.y; }
                else if (openChest) { objX = openChest.x; objY = openChest.y; }
                else if (openPuzzle) { objX = openPuzzle.x; objY = openPuzzle.y; }

                const distFromObj = Math.hypot(player.x - objX, player.y - objY);
                if (distFromObj <= 240 || dist <= 165) {
                    enemy.alerted = true;
                    alertedPackIndex += 1;
                    // Interpose halfway between objective and player if still far
                    const guardX = dist <= 110 ? player.x : (objX * 0.35 + player.x * 0.65);
                    const guardY = dist <= 110 ? player.y : (objY * 0.35 + player.y * 0.65);
                    if (dist > 20) steerEntitySmart(enemy, guardX, guardY, 64 * speedScale, deltaTime);
                } else {
                    enemy.alerted = false;
                    if (Math.hypot(enemy.homeX - enemy.x, enemy.homeY - enemy.y) > 6) {
                        steerEntitySmart(enemy, enemy.homeX, enemy.homeY, 46, deltaTime);
                    }
                }
            } else {
                if (dist <= 195 && enemy.name !== "Forest Slime") {
                    enemy.alerted = true;
                    alertedPackIndex += 1;
                    if (dist > 20) steerEntitySmart(enemy, flankX, flankY, 70 * speedScale, deltaTime);
                } else {
                    enemy.alerted = false;
                    const pts = enemy.patrol;
                    if (Array.isArray(pts) && pts.length > 1) {
                        const target = pts[enemy.patrolIdx % pts.length];
                        if (Math.hypot(target.x - enemy.x, target.y - enemy.y) < 10) {
                            enemy.patrolIdx = (enemy.patrolIdx + 1) % pts.length;
                        } else {
                            steerEntitySmart(enemy, target.x, target.y, 40 * speedScale, deltaTime);
                        }
                    }
                }
            }
        });
    }

    function triggerDash() {
        if (isBusy() || player.dashCooldown > 0) return;
        let dx = 0;
        let dy = 0;
        if (keys.has("a") || keys.has("arrowleft")) dx -= 1;
        if (keys.has("d") || keys.has("arrowright")) dx += 1;
        if (keys.has("w") || keys.has("arrowup")) dy -= 1;
        if (keys.has("s") || keys.has("arrowdown")) dy += 1;
        if (dx === 0 && dy === 0) {
            const dirMap = { left: [-1, 0], right: [1, 0], up: [0, -1], down: [0, 1] };
            [dx, dy] = dirMap[player.facing] || [0, 1];
        } else {
            const len = Math.hypot(dx, dy);
            dx /= len;
            dy /= len;
        }
        player.dashDx = dx;
        player.dashDy = dy;
        player.dashTimer = 0.18;
        player.dashCooldown = player.dashCooldownMax;
        if (audio) audio.play("dash");
        addFloatingText("DASH!", player.x, player.y - 26, "#8be8ff", 11);
    }

    function updatePlayer(deltaTime, time) {
        if (player.dashCooldown > 0) player.dashCooldown = Math.max(0, player.dashCooldown - deltaTime);

        // Update particles & floating texts even during brief pauses
        dashTrail.forEach((p) => { p.age += deltaTime; });
        dashTrail = dashTrail.filter((p) => p.age < p.maxAge);
        floatingTexts.forEach((ft) => { ft.age += deltaTime; ft.y -= 28 * deltaTime; });
        floatingTexts = floatingTexts.filter((ft) => ft.age < ft.maxAge);

        // Smooth companion spring-follow behind hero
        const cdx = (player.x - 26) - companionPos.x;
        const cdy = (player.y + 8) - companionPos.y;
        const cdist = Math.hypot(cdx, cdy);
        if (cdist > 14) {
            companionPos.x += cdx * Math.min(1, deltaTime * 5.2);
            companionPos.y += cdy * Math.min(1, deltaTime * 5.2);
        }

        if (isBusy()) {
            player.moving = false;
            playerVx = 0;
            playerVy = 0;
            return;
        }

        const speedMult = Number(currentPlayer.speedMultiplier || 1.0);
        if (player.dashTimer > 0) {
            player.dashTimer = Math.max(0, player.dashTimer - deltaTime);
            const dashStep = 560 * speedMult * deltaTime;
            playerVx = player.dashDx * 560 * speedMult;
            playerVy = player.dashDy * 560 * speedMult;
            const prevX = player.x;
            const prevY = player.y;
            const nx = player.x + player.dashDx * dashStep;
            const ny = player.y + player.dashDy * dashStep;
            if (!world.collides(currentMapId, nx, player.y, playerRadius)) player.x = nx;
            if (!world.collides(currentMapId, player.x, ny, playerRadius)) player.y = ny;
            dashTrail.push({ x: prevX, y: prevY + 6, age: 0, maxAge: 0.25 });
            if (player.x !== prevX || player.y !== prevY) markPositionDirty();
            player.moving = true;
            updateEnemies(deltaTime, time);
            updateWorldEvent(deltaTime);
            return;
        }

        let dx = 0;
        let dy = 0;
        if (keys.has("a") || keys.has("arrowleft")) dx -= 1;
        if (keys.has("d") || keys.has("arrowright")) dx += 1;
        if (keys.has("w") || keys.has("arrowup")) dy -= 1;
        if (keys.has("s") || keys.has("arrowdown")) dy += 1;

        player.moving = dx !== 0 || dy !== 0;
        if (player.moving) {
            if (Math.abs(dx) > Math.abs(dy)) player.facing = dx < 0 ? "left" : "right";
            else if (dy !== 0) player.facing = dy < 0 ? "up" : "down";
            if (dx !== 0 && dy !== 0) {
                const len = Math.hypot(dx, dy);
                dx /= len;
                dy /= len;
            }
            const step = 195 * speedMult * deltaTime;
            playerVx = dx * 195 * speedMult;
            playerVy = dy * 195 * speedMult;
            const nextX = player.x + dx * step;
            const nextY = player.y + dy * step;
            const prevX = player.x;
            const prevY = player.y;

            if (!world.collides(currentMapId, nextX, player.y, playerRadius)) player.x = nextX;
            if (!world.collides(currentMapId, player.x, nextY, playerRadius)) player.y = nextY;

            player.walkTime += deltaTime;
            if (player.x !== prevX || player.y !== prevY) markPositionDirty();
        } else {
            playerVx = 0;
            playerVy = 0;
        }

        updateEnemies(deltaTime, time);
        updateWorldEvent(deltaTime);
    }

    function getNearbyInteractable() {
        const layout = world.getMapLayout(currentMapId);

        if (worldEvent && !worldEvent.claimed && worldEvent.type === "fortune_shrine" &&
            Math.hypot(player.x - worldEvent.x, player.y - worldEvent.y) <= 58) {
            return { kind: "shrine", data: worldEvent };
        }
        for (const npc of layout.npcs) {
            if (Math.hypot(player.x - npc.x, player.y - npc.y) <= 64) {
                return { kind: "npc", data: npc };
            }
        }
        for (const chest of layout.treasures) {
            if (!openedTreasures.has(chest.key) && Math.hypot(player.x - chest.x, player.y - chest.y) <= 60) {
                return { kind: "chest", data: chest };
            }
        }
        for (const pz of layout.puzzles) {
            if (Math.hypot(player.x - pz.x, player.y - pz.y) <= 62) {
                return { kind: "puzzle", data: pz };
            }
        }
        for (const enemy of mapEnemies) {
            if (enemy.isBoss && enemy.name !== "Wild Goblin" && Math.hypot(player.x - enemy.x, player.y - enemy.y) <= 64) {
                return { kind: "boss", data: enemy };
            }
        }
        if (layout.waystone && Math.hypot(player.x - layout.waystone.x, player.y - layout.waystone.y) <= 56) {
            return { kind: "waystone", data: layout.waystone };
        }
        for (const portal of layout.portals) {
            if (Math.hypot(player.x - portal.x, player.y - portal.y) <= 54) {
                return { kind: "portal", data: portal };
            }
        }
        return null;
    }

    function openStage2GateModal() {
        closeAllModals();
        stage2GateOpen = true;
        if (stage2GateSummary) {
            const broken = Number(stage2Status?.brokenCount || 0);
            const req = Number(stage2Status?.requiredCount || 10);
            stage2GateSummary.textContent = stage2Status?.unlocked
                ? `All ${req}/${req} Stage 1 Boss Seals are broken! Step into the Advanced Eclipse Gate to enter Stage 2.`
                : `Defeat all ${req} Stage 1 Bosses to awaken the Advanced Eclipse Gate (${broken}/${req} seals broken).`;
        }
        if (stage2SealList) {
            stage2SealList.textContent = "";
            (stage2Status?.seals || []).forEach((seal) => {
                const row = document.createElement("div");
                row.className = "seal-row" + (seal.defeated ? " is-broken" : "");
                const left = document.createElement("div");
                const title = document.createElement("strong");
                title.textContent = seal.name;
                const meta = document.createElement("small");
                meta.textContent = `${seal.mapName} (${seal.region})`;
                left.append(title, meta);
                const status = document.createElement("span");
                status.textContent = seal.defeated ? "✅ Broken" : "🔒 Sealed";
                status.style.color = seal.defeated ? (seal.color || "#ffe078") : "#9e96ad";
                row.append(left, status);
                stage2SealList.append(row);
            });
        }
        if (stage2GateOverlay) stage2GateOverlay.hidden = false;
    }

    function isPortalLocked(portal) {
        if (portal.gate === "dark_ruins") return !gameData.darkRuinsUnlocked;
        if (portal.gate === "ashen_citadel") return !gameData.ashenCitadelUnlocked;
        if (portal.gate === "astral_sanctum") return !gameData.astralUnlocked;
        if (portal.gate === "stage2_eclipse") return !stage2Status?.unlocked;
        return false;
    }

    function updateInteractionPrompt() {
        if (!interactionPrompt) return;
        if (isBusy()) {
            interactionPrompt.hidden = true;
            return;
        }
        const near = getNearbyInteractable();
        if (!near) {
            interactionPrompt.hidden = true;
            return;
        }

        if (near.kind === "shrine") {
            interactionPrompt.innerHTML = "<span>Press</span> <kbd>E</kbd> <span>to commune with Shrine of Fortune</span>";
        } else if (near.kind === "npc") {
            interactionPrompt.innerHTML = `<span>Press</span> <kbd>E</kbd> <span>to speak with ${near.data.name}</span>`;
        } else if (near.kind === "chest") {
            interactionPrompt.innerHTML = "<span>Press</span> <kbd>E</kbd> <span>to open Treasure Chest</span>";
        } else if (near.kind === "puzzle") {
            const done = solvedPuzzles.has(near.data.key);
            interactionPrompt.innerHTML = done
                ? `<span>Solved: ${near.data.title}</span>`
                : `<span>Press</span> <kbd>E</kbd> <span>to inspect ${near.data.title}</span>`;
        } else if (near.kind === "boss") {
            interactionPrompt.innerHTML = `<span>Press</span> <kbd>E</kbd> <span>to challenge ${near.data.name}</span>`;
        } else if (near.kind === "waystone") {
            interactionPrompt.innerHTML = "<span>Press</span> <kbd>E</kbd> <span>to attune Waystone (Heal &amp; Atlas)</span>";
        } else if (near.kind === "portal") {
            if (near.data.gate === "stage2_eclipse") {
                interactionPrompt.innerHTML = isPortalLocked(near.data)
                    ? `<span>Press</span> <kbd>E</kbd> <span>to inspect Eclipse Gate Seals (${Number(stage2Status?.brokenCount || 0)}/${Number(stage2Status?.requiredCount || 10)})</span>`
                    : `<span>✦ Walk in or press</span> <kbd>E</kbd> <span>to enter STAGE 2: Eclipse Crossroads</span>`;
            } else {
                interactionPrompt.textContent = isPortalLocked(near.data)
                    ? `Portal to ${near.data.targetMapName} is sealed—defeat the region boss first!`
                    : `Walk into portal to enter ${near.data.targetMapName}`;
            }
        }
        interactionPrompt.hidden = false;
    }

    function checkPortalTravel() {
        if (isBusy()) return;
        const layout = world.getMapLayout(currentMapId);
        for (const portal of layout.portals) {
            if (Math.hypot(player.x - portal.x, player.y - portal.y) <= 34) {
                if (!isPortalLocked(portal)) {
                    if (portal.gate === "stage2_eclipse" && audio) audio.play("warp");
                    void transitionToMap(portal.targetMapId);
                }
                return;
            }
        }
    }

    function checkMonsterEncounter() {
        if (isBusy() || mapEnemies.length === 0) return;

        if (blockedEncounterKey !== null) {
            const blocked = mapEnemies.find((e) => e.uid === blockedEncounterKey);
            if (!blocked || Math.hypot(player.x - blocked.x, player.y - blocked.y) > 52) {
                blockedEncounterKey = null;
            }
        }

        const touching = mapEnemies.find((enemy) => {
            if (enemy.isBoss && enemy.name !== "Wild Goblin") return false;
            return enemy.uid !== blockedEncounterKey &&
                Math.hypot(player.x - enemy.x, player.y - enemy.y) <= playerRadius + 18;
        });
        if (touching) void triggerEncounterWithBanner(touching);
    }

    function triggerTrapFlash() {
        if (!trapFlash) return;
        trapFlash.classList.remove("is-active");
        void trapFlash.offsetWidth;
        trapFlash.classList.add("is-active");
    }

    function checkTrapContact() {
        // Brief invulnerability frames while dashing across traps!
        if (player.dashTimer > 0 || mapTraps.length === 0 || isBusy()) return;

        const touching = mapTraps.filter((trap) =>
            Math.hypot(player.x - trap.x, player.y - trap.y) <= 21
        );
        const touchingIds = new Set(touching.map((t) => t.id));
        activeTrapContacts.forEach((id) => {
            if (!touchingIds.has(id)) activeTrapContacts.delete(id);
        });

        const newTrap = touching.find((t) => !activeTrapContacts.has(t.id));
        if (!newTrap || trapDamagePending || Date.now() < (trapDamageCooldowns.get(newTrap.id) || 0)) {
            return;
        }

        activeTrapContacts.add(newTrap.id);
        trapDamagePending = true;
        trapDamageCooldowns.set(newTrap.id, Date.now() + 1800);

        postGameAction({
            action: "damage_trap",
            map_id: currentMapId,
            trap_key: newTrap.id,
            x: Math.round(player.x),
            y: Math.round(player.y)
        }).then((result) => {
            if (audio) audio.play("trap");
            triggerTrapFlash();
            addFloatingText(`-${result.damage}`, player.x, player.y - 26, "#ff7b6b", 15);
            if (result.player) updateHud(result.player);
            showGameStatus(result.message);
            if (result.map) {
                player.x = Number(result.map.x);
                player.y = Number(result.map.y);
                positionDirty = false;
                positionRevision += 1;
                syncMapState(result.map);
            }
        }).catch((error) => {
            showGameStatus(error.message);
        }).finally(() => {
            trapDamagePending = false;
        });
    }

    async function postGameAction(payload) {
        let response;
        try {
            response = await fetch("../api/game.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": gameData.csrfToken
                },
                body: JSON.stringify(payload)
            });
        } catch {
            throw new Error("Could not reach the game server. Check your connection.");
        }

        let result;
        try {
            result = await response.json();
        } catch {
            throw new Error("The game server returned an invalid response.");
        }
        if (!response.ok || !result.ok) {
            throw new Error(result.error || "The game action could not be completed.");
        }
        return result;
    }

    async function claimWorldEvent(eventType, choice = "blessing") {
        try {
            const result = await postGameAction({
                action: "claim_world_event",
                event_type: eventType,
                choice
            });
            if (audio) audio.play(eventType === "treasure_goblin" ? "goblin" : "shrine");
            if (worldEvent) worldEvent.claimed = true;
            if (result.player) updateHud(result.player);
            if (Array.isArray(result.inventory)) inventoryItems = result.inventory;
            if (result.leveled_up) showLevelUp(Number(result.player.level));
            addFloatingText(eventType === "treasure_goblin" ? "CAUGHT!" : "BLESSED!", player.x, player.y - 28, "#ffe675", 14);
            closeAllModals();
            showTreasureToast(result.message);
        } catch (error) {
            showGameStatus(error.message);
        }
    }

    async function transitionToMap(targetMapId, isFastTravel = false) {
        if (battleActive || battleStarting || transitioning || bossBannerActive) return;
        closeAllModals();
        if (saveTimer !== null) {
            window.clearTimeout(saveTimer);
            saveTimer = null;
        }
        transitioning = true;
        keys.clear();
        showGameStatus(isFastTravel ? "Attuning Waystone..." : "Traveling...");
        if (mapTransition) {
            mapTransition.classList.add("is-transitioning");
            await new Promise((resolve) => window.setTimeout(resolve, 200));
        }

        try {
            if (pendingPositionSave) await pendingPositionSave;
            const payload = isFastTravel
                ? { action: "fast_travel", target_map_id: Number(targetMapId) }
                : { action: "travel", target_map_id: Number(targetMapId), x: Math.round(player.x), y: Math.round(player.y) };
            const result = await postGameAction(payload);
            syncProgressionMeta(result);
            if (audio) audio.play("portal");
            player.x = Number(result.map.x);
            player.y = Number(result.map.y);
            player.moving = false;
            positionRevision += 1;
            positionDirty = false;
            syncMapState(result.map);
            showSavedIndicator();
            addFloatingText(currentMap.name, player.x, player.y - 30, "#a8eeff", 12);
            showGameStatus(result.message || `Entered ${currentMap.name} (${currentMap.region}).`);
        } catch (error) {
            showGameStatus(error.message);
        } finally {
            transitioning = false;
            if (mapTransition) {
                window.setTimeout(() => mapTransition.classList.remove("is-transitioning"), 40);
            }
        }
    }

    // NPC Dialogue Modal
    function openNpcDialogue(npc) {
        closeAllModals();
        dialogueOpen = true;
        if (dialogueRole) dialogueRole.textContent = npc.title;
        if (dialogueTitle) dialogueTitle.textContent = npc.name;
        if (dialogueBody) dialogueBody.textContent = npc.greeting;
        if (dialogueHint) dialogueHint.textContent = npc.hint;
        if (dialogueActions) {
            dialogueActions.textContent = "";
            const addBtn = (label, onClick) => {
                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "item-action";
                btn.textContent = label;
                btn.addEventListener("click", onClick);
                dialogueActions.append(btn);
            };
            if (npc.role === "merchant") {
                addBtn("Browse Wares", () => openShop(false));
                addBtn("Forge / Enchant", () => openForge("upgrade"));
            } else if (npc.role === "luxury_merchant") {
                addBtn("Luxury Stage 2 Wares", () => openShop(true));
                addBtn("Forge (+1..+15)", () => openForge("upgrade"));
            } else if (npc.role === "blacksmith") {
                addBtn("Upgrade (+1..+15)", () => openForge("upgrade"));
                addBtn("Runestone Enchant", () => openForge("enchant"));
            } else if (npc.role === "tactical_scout") {
                addBtn("Field First-Aid (Heal)", () => restAtSanctuary());
                if (currentMapId >= 55) {
                    addBtn("Luxury Stage 2 Wares", () => openShop(true));
                } else {
                    addBtn("Monster Bestiary", () => openBestiary());
                }
            } else if (npc.role === "healer" || npc.role === "archivist" || npc.role === "elder") {
                addBtn("Restore HP & MP", () => restAtSanctuary());
                addBtn("Alchemy Cauldron", () => openForge("alchemy"));
                if (npc.id === "lantern_keeper") {
                    addBtn("Luxury Stage 2 Wares", () => openShop(true));
                } else {
                    addBtn("Hero Hall / Class", () => openHero("classes"));
                }
            }
            addBtn("Astral Rift", () => openRift());
            addBtn("Quest Journal", () => openQuests());
        }
        if (dialogueBox) dialogueBox.hidden = false;
    }

    async function restAtSanctuary(openAtlasAfter = false) {
        try {
            const result = await postGameAction({ action: "rest_healer" });
            if (audio) audio.play("heal");
            if (result.player) updateHud(result.player);
            addFloatingText("FULL HP & MP!", player.x, player.y - 26, "#8ef7b0", 13);
            showTreasureToast(result.message);
            if (openAtlasAfter) openWorldMap();
        } catch (error) {
            showGameStatus(error.message);
        }
    }

    // Merchant Quartermaster Modal
    function itemStatsText(item) {
        const parts = [];
        if (Number(item.hpRestore) > 0) parts.push(`+${item.hpRestore} HP`);
        if (Number(item.mpRestore) > 0) parts.push(`+${item.mpRestore} MP`);
        if (Number(item.attackBonus) > 0) parts.push(`Atk +${item.attackBonus}`);
        if (Number(item.defenceBonus) > 0) parts.push(`Def +${item.defenceBonus}`);
        if (Number(item.hpBonus) > 0) parts.push(`Max HP +${item.hpBonus}`);
        return parts.join(" · ");
    }

    function renderShop() {
        if (!shopItemsElement) return;
        shopItemsElement.textContent = "";
        const goldLabel = document.getElementById("shop-gold");
        if (goldLabel) goldLabel.textContent = String(currentPlayer.gold);

        const ownedById = new Map();
        inventoryItems.forEach((inv) => ownedById.set(Number(inv.id), inv));

        const shopTitleEl = document.getElementById("shop-title");
        if (shopTitleEl) {
            shopTitleEl.textContent = shopLuxuryMode ? "Stage 2 Luxury Outfitter (Tier 7–10)" : "Merchant Wares";
        }

        gameData.shopItems
            .filter((item) => {
                const tier = Number(item.tier || 1);
                if (shopLuxuryMode ? tier < 7 : tier >= 7) return false;
                return shopFilter === "all" || item.type === shopFilter;
            })
            .forEach((item) => {
                const card = document.createElement("article");
                card.className = "item-card";

                const heading = document.createElement("div");
                heading.className = "inventory-item-heading";
                const title = document.createElement("h3");
                title.textContent = item.name;
                const tierTag = document.createElement("span");
                tierTag.className = "item-quantity";
                tierTag.textContent = `Tier ${item.tier || 1}`;
                heading.append(title, tierTag);

                const desc = document.createElement("p");
                desc.textContent = item.description || itemStatsText(item);
                const stats = document.createElement("span");
                stats.className = "item-card-stats";
                stats.textContent = itemStatsText(item);

                const footer = document.createElement("div");
                footer.className = "item-card-footer";
                const price = document.createElement("strong");
                price.textContent = `${item.price} Gold`;

                const ownedItem = ownedById.get(Number(item.id));
                if (item.uniqueEquipment && ownedItem) {
                    const badge = document.createElement("span");
                    badge.className = "owned-badge";
                    badge.textContent = ownedItem.upgradeLevel > 0 ? `Owned (+${ownedItem.upgradeLevel})` : "Owned";
                    footer.append(price, badge);
                } else {
                    const buy = document.createElement("button");
                    buy.type = "button";
                    buy.className = "item-action";
                    buy.textContent = "Buy";
                    buy.disabled = Number(currentPlayer.gold) < Number(item.price);
                    buy.addEventListener("click", () => performInventoryAction({ action: "buy_item", item_id: item.id }, buy));
                    footer.append(price, buy);
                }

                card.append(heading, desc, stats, footer);
                shopItemsElement.append(card);
            });
    }

    function openShop(luxuryMode = null) {
        if (battleActive || battleStarting || transitioning) return;
        closeAllModals();
        shopLuxuryMode = luxuryMode === null ? [55, 60, 65, 75, 80].includes(currentMapId) : Boolean(luxuryMode);
        shopOpen = true;
        if (shopOverlay) shopOverlay.hidden = false;
        renderShop();
    }

    // Blacksmith Forge, Runestone Enchanting & Alchemy Cauldron Modal
    function canForgeOnCurrentMap() {
        return currentMap.difficulty === "Safe" || [1, 29, 38, 43, 47, 55, 70, 75, 80].includes(currentMapId);
    }

    function renderForge() {
        if (!forgeItemsElement) return;
        forgeItemsElement.textContent = "";
        const goldLabel = document.getElementById("forge-gold");
        if (goldLabel) goldLabel.textContent = String(currentPlayer.gold);
        const intro = document.getElementById("forge-intro");
        const allowedHere = canForgeOnCurrentMap();

        const ownedQtyById = new Map();
        inventoryItems.forEach((inv) => ownedQtyById.set(Number(inv.id), Number(inv.quantity)));

        if (forgeTab === "alchemy") {
            if (intro) {
                intro.textContent = allowedHere
                    ? "Brew tactical elixirs using monster materials for Fury surges, Shield Barriers, and MP recovery."
                    : "Return to a Safe Haven (Emerald Village, Watchtower, Mirage Oasis, or Wren's Hermitage) to brew.";
            }
            (gameData.alchemyRecipes || []).forEach((rec) => {
                const card = document.createElement("article");
                card.className = "item-card";
                const h3 = document.createElement("h3");
                h3.textContent = `${rec.resultQty}× ${rec.resultName}`;
                const desc = document.createElement("p");
                desc.textContent = rec.description;
                const haveMat = ownedQtyById.get(Number(rec.materialId)) || 0;
                const req = document.createElement("span");
                req.className = "item-card-stats";
                req.textContent = `Requires: ${rec.goldCost}g + ${rec.materialQty}× ${rec.materialName} (Have ${haveMat})`;

                const footer = document.createElement("div");
                footer.className = "item-card-footer";
                const cost = document.createElement("strong");
                cost.textContent = `${rec.goldCost} Gold`;
                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "item-action";
                btn.textContent = "Brew";
                btn.disabled = !allowedHere || Number(currentPlayer.gold) < rec.goldCost || haveMat < rec.materialQty;
                btn.addEventListener("click", () => performInventoryAction({ action: "brew_alchemy", recipe_key: rec.key }, btn));
                footer.append(cost, btn);
                card.append(h3, desc, req, footer);
                forgeItemsElement.append(card);
            });
            return;
        }

        const equipItems = inventoryItems.filter((item) => ["weapon", "shield", "armor", "relic"].includes(item.type));
        if (equipItems.length === 0) {
            const empty = document.createElement("p");
            empty.className = "inventory-empty";
            empty.textContent = "No equipment owned yet. Visit a Merchant first!";
            forgeItemsElement.append(empty);
            return;
        }

        if (forgeTab === "enchant") {
            if (intro) {
                intro.textContent = "Select an item, then infuse a Runestone to add an elemental proc, elevate rarity toward Legendary, and roll a random Affix!";
            }
            if (!selectedEnchantItemId || !equipItems.some((e) => Number(e.id) === Number(selectedEnchantItemId))) {
                selectedEnchantItemId = Number(equipItems[0].id);
            }
            const picker = document.createElement("div");
            picker.className = "enchant-picker";
            equipItems.forEach((eq) => {
                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "filter-tab" + (Number(eq.id) === Number(selectedEnchantItemId) ? " is-active" : "");
                btn.textContent = `${eq.displayName || eq.name} [${eq.rarity}]`;
                btn.addEventListener("click", () => {
                    selectedEnchantItemId = Number(eq.id);
                    renderForge();
                });
                picker.append(btn);
            });
            forgeItemsElement.append(picker);

            Object.values(gameData.runes || {}).forEach((rune) => {
                const card = document.createElement("article");
                card.className = `item-card rarity-border-${rune.element}`;
                const h3 = document.createElement("h3");
                h3.textContent = rune.name;
                const desc = document.createElement("p");
                desc.textContent = rune.desc;
                const haveMat = ownedQtyById.get(Number(rune.materialId)) || 0;
                const req = document.createElement("span");
                req.className = "item-card-stats";
                req.textContent = `Requires: 1× ${rune.materialName} (Have ${haveMat})`;

                const footer = document.createElement("div");
                footer.className = "item-card-footer";
                const cost = document.createElement("strong");
                cost.textContent = `${rune.goldCost} Gold`;
                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "item-action";
                btn.textContent = "Infuse";
                btn.disabled = !allowedHere || Number(currentPlayer.gold) < rune.goldCost || haveMat < 1;
                btn.addEventListener("click", () => performInventoryAction({
                    action: "enchant_item",
                    item_id: selectedEnchantItemId,
                    element: rune.element
                }, btn));
                footer.append(cost, btn);
                card.append(h3, desc, req, footer);
                forgeItemsElement.append(card);
            });
            return;
        }

        // Classic +1..+10 Upgrade tab
        if (intro) {
            intro.textContent = allowedHere
                ? "Temper your weapons, shields, armor, and relics up to +10. Upgrades +1..+3 cost Gold; +4..+10 infuse monster materials."
                : "Travel to Emerald Village, Mirage Oasis, Foundry Floor, or any Safe Haven to forge upgrades.";
        }
        equipItems.forEach((item) => {
            const card = document.createElement("article");
            card.className = `item-card rarity-${item.rarity || "common"}`;

            const heading = document.createElement("div");
            heading.className = "inventory-item-heading";
            const title = document.createElement("h3");
            title.textContent = item.displayName || item.name;
            const slotBadge = document.createElement("span");
            slotBadge.className = item.isEquipped ? "equipment-status is-equipped" : "item-quantity";
            slotBadge.textContent = item.isEquipped ? `Equipped ${item.type}` : item.type;
            heading.append(title, slotBadge);

            const currentStats = document.createElement("span");
            currentStats.className = "item-card-stats";
            currentStats.textContent = `[${(item.rarity || "common").toUpperCase()}] ${itemStatsText(item)}`;

            const reqLine = document.createElement("p");
            const footer = document.createElement("div");
            footer.className = "item-card-footer";

            if (!item.upgrade) {
                reqLine.textContent = "Maximum +10 Masterwork achieved!";
                const maxBadge = document.createElement("span");
                maxBadge.className = "owned-badge";
                maxBadge.textContent = "MAX +10";
                footer.append(document.createElement("span"), maxBadge);
            } else {
                const up = item.upgrade;
                const nextParts = [];
                if (up.nextAttackBonus > 0) nextParts.push(`Atk +${up.nextAttackBonus}`);
                if (up.nextDefenceBonus > 0) nextParts.push(`Def +${up.nextDefenceBonus}`);
                if (up.nextHpBonus > 0) nextParts.push(`Max HP +${up.nextHpBonus}`);
                const matText = up.materialName
                    ? ` + ${up.materialQty}× ${up.materialName} (Have ${up.ownedMaterialQty})`
                    : " (Gold only)";
                reqLine.textContent = `Next (+${up.nextLevel}): ${nextParts.join(" · ")}${matText}`;

                const costLabel = document.createElement("strong");
                costLabel.textContent = `${up.goldCost} Gold`;
                const hasGold = Number(currentPlayer.gold) >= Number(up.goldCost);
                const hasMat = !up.materialId || Number(up.ownedMaterialQty) >= Number(up.materialQty);

                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "item-action";
                btn.textContent = `Forge +${up.nextLevel}`;
                btn.disabled = !allowedHere || !hasGold || !hasMat;
                btn.addEventListener("click", () => performInventoryAction({ action: "upgrade_item", item_id: item.id }, btn));
                footer.append(costLabel, btn);
            }

            card.append(heading, currentStats, reqLine, footer);
            forgeItemsElement.append(card);
        });
    }

    function openForge(tab = "upgrade") {
        if (battleActive || battleStarting || transitioning) return;
        closeAllModals();
        forgeTab = tab;
        document.querySelectorAll("#forge-tabs .filter-tab").forEach((t) => {
            t.classList.toggle("is-active", t.getAttribute("data-forge-tab") === forgeTab);
        });
        forgeOpen = true;
        if (forgeOverlay) forgeOverlay.hidden = false;
        renderForge();
    }

    // Hero Hub Modal (Skill Tree, Classes, Companions, Achievements & Titles)
    function renderHero() {
        if (!heroContentElement) return;
        heroContentElement.textContent = "";
        const tpLabel = document.getElementById("hero-talent-points");
        if (tpLabel) tpLabel.innerHTML = `Talent Pts: <strong>${currentPlayer.talentPoints || 0}</strong>`;

        if (heroTab === "talents") {
            const topBar = document.createElement("div");
            topBar.className = "hero-sub-bar";
            const info = document.createElement("span");
            info.textContent = `Level ${currentPlayer.level} · Unspent Talent Points: ${currentPlayer.talentPoints || 0}`;
            const resetBtn = document.createElement("button");
            resetBtn.type = "button";
            resetBtn.className = "item-action";
            resetBtn.textContent = "Refund All";
            resetBtn.addEventListener("click", async () => {
                try {
                    const res = await postGameAction({ action: "reset_talents" });
                    updateHud(res.player);
                    if (res.inventory) inventoryItems = res.inventory;
                    renderHero();
                    showGameStatus(res.message);
                } catch (e) { showGameStatus(e.message); }
            });
            topBar.append(info, resetBtn);
            heroContentElement.append(topBar);

            const grid = document.createElement("div");
            grid.className = "talent-grid";
            Object.values(gameData.talents || {}).forEach((tal) => {
                const rank = Number((currentPlayer.talents || {})[tal.key] || 0);
                const card = document.createElement("article");
                card.className = "item-card";
                const h3 = document.createElement("h3");
                h3.textContent = `${tal.name} (${rank}/${tal.maxRank})`;
                const branch = document.createElement("span");
                branch.className = "item-card-stats";
                branch.textContent = tal.branch;
                const desc = document.createElement("p");
                desc.textContent = tal.description;
                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "item-action";
                btn.textContent = rank >= tal.maxRank ? "Maxed" : "+1 Learn";
                btn.disabled = (currentPlayer.talentPoints || 0) <= 0 || rank >= tal.maxRank;
                btn.addEventListener("click", async () => {
                    try {
                        const res = await postGameAction({ action: "learn_talent", talent_key: tal.key });
                        if (audio) audio.play("talent");
                        updateHud(res.player);
                        if (res.inventory) inventoryItems = res.inventory;
                        renderHero();
                        showGameStatus(res.message);
                    } catch (e) { showGameStatus(e.message); }
                });
                card.append(h3, branch, desc, btn);
                grid.append(card);
            });
            heroContentElement.append(grid);
        } else if (heroTab === "classes") {
            const grid = document.createElement("div");
            grid.className = "inventory-items";
            Object.values(gameData.classes || {}).forEach((cls) => {
                const isCurr = currentPlayer.heroClass === cls.key;
                const card = document.createElement("article");
                card.className = "item-card" + (isCurr ? " is-selected-card" : "");
                const h3 = document.createElement("h3");
                h3.textContent = `${cls.icon} ${cls.name}`;
                const desc = document.createElement("p");
                desc.textContent = cls.tagline;
                const skList = document.createElement("span");
                skList.className = "item-card-stats";
                skList.textContent = cls.skills.map((s) => `${s.name} (${s.mpCost} MP)`).join(" · ");
                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "item-action";
                btn.textContent = isCurr ? "Active Class" : "Awaken Class";
                btn.disabled = isCurr;
                btn.addEventListener("click", async () => {
                    try {
                        const res = await postGameAction({ action: "change_class", class_key: cls.key });
                        if (audio) audio.play("levelUp");
                        updateHud(res.player);
                        renderHero();
                        showTreasureToast(res.message);
                    } catch (e) { showGameStatus(e.message); }
                });
                card.append(h3, desc, skList, btn);
                grid.append(card);
            });
            heroContentElement.append(grid);
        } else if (heroTab === "companions") {
            const grid = document.createElement("div");
            grid.className = "inventory-items";
            Object.values(gameData.companions || {}).forEach((pet) => {
                const unlocked = unlockedCompanions.has(pet.key);
                const active = currentPlayer.activeCompanion === pet.key;
                const card = document.createElement("article");
                card.className = "item-card" + (active ? " is-selected-card" : "");
                const h3 = document.createElement("h3");
                h3.textContent = `● ${pet.name}`;
                h3.style.color = pet.color;
                const desc = document.createElement("p");
                desc.textContent = pet.passive;
                const rule = document.createElement("span");
                rule.className = "item-card-stats";
                rule.textContent = unlocked ? pet.title : `Unlock: ${pet.unlockRule}`;
                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "item-action";
                btn.textContent = active ? "Following You" : (unlocked ? "Summon" : "Locked");
                btn.disabled = active || !unlocked;
                btn.addEventListener("click", async () => {
                    try {
                        const res = await postGameAction({ action: "select_companion", companion_key: pet.key });
                        if (audio) audio.play("shrine");
                        syncProgressionMeta(res);
                        updateHud(res.player);
                        renderHero();
                        showGameStatus(res.message);
                    } catch (e) { showGameStatus(e.message); }
                });
                card.append(h3, desc, rule, btn);
                grid.append(card);
            });
            heroContentElement.append(grid);
        } else if (heroTab === "achievements") {
            const linkRow = document.createElement("div");
            linkRow.className = "hero-sub-bar";
            const countTxt = document.createElement("span");
            countTxt.textContent = `Unlocked ${unlockedAchievements.size} / ${Object.keys(gameData.achievements || {}).length} Achievements`;
            const lbLink = document.createElement("a");
            lbLink.href = "../leaderboard.php";
            lbLink.className = "item-action";
            lbLink.textContent = "Hall of Legends";
            linkRow.append(countTxt, lbLink);
            heroContentElement.append(linkRow);

            const grid = document.createElement("div");
            grid.className = "inventory-items";
            Object.values(gameData.achievements || {}).forEach((ach) => {
                const earned = unlockedAchievements.has(ach.key);
                const equipped = currentPlayer.activeTitle === ach.title;
                const card = document.createElement("article");
                card.className = "item-card" + (earned ? " rarity-uncommon" : " is-dimmed");
                const h3 = document.createElement("h3");
                h3.textContent = `${earned ? "🏆 " : "🔒 "}${ach.name}`;
                const desc = document.createElement("p");
                desc.textContent = ach.desc;
                const titleLine = document.createElement("span");
                titleLine.className = "item-card-stats";
                titleLine.textContent = `Title: «${ach.title}»`;
                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "item-action";
                btn.textContent = equipped ? "Equipped Title" : (earned ? "Equip Title" : "Locked");
                btn.disabled = !earned || equipped;
                btn.addEventListener("click", async () => {
                    try {
                        const res = await postGameAction({ action: "select_title", title: ach.title });
                        updateHud(res.player);
                        renderHero();
                        showGameStatus(res.message);
                    } catch (e) { showGameStatus(e.message); }
                });
                card.append(h3, desc, titleLine, btn);
                grid.append(card);
            });
            heroContentElement.append(grid);
        }
    }

    function openHero(tab = "talents") {
        if (battleActive || battleStarting || transitioning) return;
        closeAllModals();
        heroTab = tab;
        document.querySelectorAll("#hero-tabs .filter-tab").forEach((t) => {
            t.classList.toggle("is-active", t.getAttribute("data-hero-tab") === heroTab);
        });
        heroOpen = true;
        if (heroOverlay) heroOverlay.hidden = false;
        renderHero();
    }

    // Inventory Modal
    function renderInventory() {
        if (!inventoryItemsElement) return;
        inventoryItemsElement.textContent = "";
        const statsLine = document.getElementById("inventory-stat-line");
        if (statsLine) {
            const atkBonus = Math.max(0, Number(currentPlayer.attack) - Number(currentPlayer.baseAttack));
            const defBonus = Math.max(0, Number(currentPlayer.defence) - Number(currentPlayer.baseDefence));
            statsLine.textContent =
                `Atk ${currentPlayer.attack} (+${atkBonus}) · Def ${currentPlayer.defence} (+${defBonus}) · ` +
                `Crit ${currentPlayer.critChance || 10}% · Max HP ${currentPlayer.maxHp} · Max MP ${currentPlayer.maxMp}`;
        }

        if (inventoryItems.length === 0) {
            const empty = document.createElement("p");
            empty.className = "inventory-empty";
            empty.textContent = "Your pack is empty.";
            inventoryItemsElement.append(empty);
            return;
        }

        inventoryItems.forEach((item) => {
            const card = document.createElement("article");
            card.className = `item-card rarity-${item.rarity || "common"}`;
            const heading = document.createElement("div");
            heading.className = "inventory-item-heading";
            const title = document.createElement("h3");
            title.textContent = item.displayName || item.name;
            const qty = document.createElement("span");
            qty.className = "item-quantity";
            qty.textContent = ["weapon", "shield", "armor", "relic"].includes(item.type)
                ? (item.rarity || "common").toUpperCase()
                : `× ${item.quantity}`;
            heading.append(title, qty);

            const desc = document.createElement("p");
            desc.textContent = item.description || itemStatsText(item);
            const stats = document.createElement("span");
            stats.className = "item-card-stats";
            const extras = [];
            if (item.enchantElement && item.enchantElement !== "none") extras.push(`Rune: ${item.enchantElement.toUpperCase()}`);
            if (item.affixDesc) extras.push(item.affixDesc);
            stats.textContent = [itemStatsText(item), ...extras].filter(Boolean).join(" · ") || "Forge Material";

            const footer = document.createElement("div");
            footer.className = "item-card-footer";
            const status = document.createElement("span");
            status.className = item.isEquipped ? "equipment-status is-equipped" : "equipment-status";
            status.textContent = item.isEquipped ? "Equipped" : "";
            footer.append(status);

            if (item.type === "potion") {
                const use = document.createElement("button");
                use.type = "button";
                use.className = "item-action";
                use.textContent = "Drink";
                use.disabled = Number(currentPlayer.hp) >= Number(currentPlayer.maxHp) && Number(currentPlayer.mp) >= Number(currentPlayer.maxMp);
                use.addEventListener("click", () => performInventoryAction({ action: "use_inventory_item", item_id: item.id }, use));
                footer.append(use);
            } else if (["weapon", "shield", "armor", "relic"].includes(item.type)) {
                const equip = document.createElement("button");
                equip.type = "button";
                equip.className = "item-action";
                equip.textContent = item.isEquipped ? "Unequip" : "Equip";
                equip.addEventListener("click", () => performInventoryAction({
                    action: "equip_item",
                    item_id: item.id,
                    equip: !item.isEquipped
                }, equip));
                footer.append(equip);
            }

            card.append(heading, desc, stats, footer);
            inventoryItemsElement.append(card);
        });
    }

    function openInventory() {
        if (battleActive || battleStarting || transitioning) return;
        closeAllModals();
        inventoryOpen = true;
        if (inventoryOverlay) inventoryOverlay.hidden = false;
        renderInventory();
    }

    async function performInventoryAction(payload, button) {
        if (button) button.disabled = true;
        try {
            const result = await postGameAction(payload);
            if (result.upgraded && audio) audio.play("forge");
            if (result.brewed && audio) audio.play("heal");
            syncProgressionMeta(result);
            inventoryItems = result.inventory || inventoryItems;
            updateHud(result.player);
            if (shopOpen) renderShop();
            if (forgeOpen) renderForge();
            if (inventoryOpen) renderInventory();
            showGameStatus(result.message);
        } catch (error) {
            showGameStatus(error.message);
            if (button) button.disabled = false;
        }
    }

    // Graphical Parchment World Atlas Canvas + Region Pills
    function drawGraphicalAtlas() {
        if (!atlasCanvas || typeof atlasCanvas.getContext !== "function") return;
        const actx = atlasCanvas.getContext("2d");
        if (!actx) return;

        const W = atlasCanvas.width;
        const H = atlasCanvas.height;
        const regionCenters = {
            "Emerald Heartland": [65, 130, "#74b86a"],
            "Shadow Wilds": [132, 72, "#4c8a5a"],
            "Sunken Catacombs": [175, 198, "#9c87d6"],
            "Frostpeak Mountains": [228, 72, "#8fd6f2"],
            "Sunscorch Sands": [275, 200, "#e6b85c"],
            "Mire of Whispers": [326, 86, "#83cf6b"],
            "Clockwork Bastion": [368, 200, "#e0a55a"],
            "Ashen Wastes": [416, 128, "#e86e4a"],
            "Astral Sanctum": [422, 48, "#a99aff"],
            // Stage 2: The Shattered Beyond
            "Eclipse Crossroads": [490, 145, "#d88cff"],
            "Crimson Labyrinth": [540, 74, "#ff6884"],
            "Abyssal Neon Reef": [556, 215, "#52fff2"],
            "Iron Skyforge": [618, 92, "#ffd166"],
            "Porcelain Gardens": [635, 208, "#f5e6d8"],
            "Sanctuary of Nowhere": [676, 135, "#ffe9a8"]
        };

        actx.fillStyle = "#191f1c";
        actx.fillRect(0, 0, W, H);
        actx.strokeStyle = "rgba(212, 178, 106, 0.2)";
        actx.lineWidth = 1;
        actx.strokeRect(4, 4, W - 8, H - 8);

        // Compute deterministic positions for all 54 maps grouped around their region hub
        const posById = new Map();
        const regionIndex = new Map();
        atlasNodes = [];

        gameData.worldMaps.forEach((m) => {
            const rc = regionCenters[m.region] || [360, 155, "#c9b382"];
            const idx = regionIndex.get(m.region) || 0;
            regionIndex.set(m.region, idx + 1);
            const ang = idx * 1.15;
            const rad = idx === 0 ? 0 : (18 + (idx % 3) * 10);
            const x = clamp(rc[0] + Math.cos(ang) * rad, 24, W - 24);
            const y = clamp(rc[1] + Math.sin(ang) * rad, 24, H - 24);
            posById.set(Number(m.id), { x, y, color: rc[2], map: m });
        });

        // Draw edges
        actx.strokeStyle = "rgba(212, 186, 128, 0.28)";
        actx.lineWidth = 1.2;
        Object.entries(gameData.worldGraph || {}).forEach(([fromId, portals]) => {
            const a = posById.get(Number(fromId));
            if (!a) return;
            Object.values(portals || {}).forEach((p) => {
                const b = posById.get(Number(p.targetMapId));
                if (!b || Number(p.targetMapId) < Number(fromId)) return;
                actx.beginPath();
                actx.moveTo(a.x, a.y);
                actx.lineTo(b.x, b.y);
                actx.stroke();
            });
        });

        // Draw region labels
        actx.font = "bold 9px Arial, sans-serif";
        actx.textAlign = "center";
        Object.entries(regionCenters).forEach(([rName, [rx, ry, col]]) => {
            actx.fillStyle = col;
            actx.fillText(rName, rx, Math.min(H - 10, ry + 42));
        });

        // Draw map nodes
        posById.forEach(({ x, y, color, map }, id) => {
            const disc = discoveredMapIds.has(id);
            const isCurr = id === currentMapId;
            actx.beginPath();
            actx.arc(x, y, isCurr ? 7.5 : (map.hasWaystone ? 6 : 4.2), 0, Math.PI * 2);
            actx.fillStyle = isCurr ? "#ffffff" : (disc ? color : "rgba(130, 130, 130, 0.35)");
            actx.fill();
            if (map.hasWaystone && disc) {
                actx.strokeStyle = "#78e4ff";
                actx.lineWidth = 1.8;
                actx.stroke();
            }
            if (isCurr) {
                actx.strokeStyle = "#ffcf56";
                actx.lineWidth = 2;
                actx.stroke();
            }
            atlasNodes.push({ id, x, y, disc, hasWaystone: Boolean(map.hasWaystone), name: map.name });
        });
    }

    function openWorldMap() {
        if (battleActive || battleStarting || transitioning) return;
        closeAllModals();
        worldmapOpen = true;
        const container = document.getElementById("atlas-regions");
        const summary = document.getElementById("worldmap-summary");
        if (summary) {
            const sealsTxt = stage2Status?.unlocked
                ? "Stage 2 Eclipse Gate OPEN"
                : `Stage 2 Gate: ${Number(stage2Status?.brokenCount || 0)}/${Number(stage2Status?.requiredCount || 10)} Stage 1 Boss Seals`;
            summary.textContent = `Discovered ${discoveredMapIds.size}/${gameData.worldMaps.length} maps across 15 Regions (${sealsTxt}). Click any glowing cyan Waystone node to teleport instantly.`;
        }
        drawGraphicalAtlas();
        if (container) {
            container.textContent = "";
            const byRegion = new Map();
            gameData.worldMaps.forEach((m) => {
                if (!byRegion.has(m.region)) byRegion.set(m.region, []);
                byRegion.get(m.region).push(m);
            });

            byRegion.forEach((maps, regionName) => {
                const section = document.createElement("div");
                section.className = "atlas-region-card";
                const h3 = document.createElement("h3");
                const discCount = maps.filter((m) => discoveredMapIds.has(Number(m.id))).length;
                h3.textContent = `${regionName} (${discCount}/${maps.length})`;
                const pills = document.createElement("div");
                pills.className = "atlas-map-pills";

                maps.forEach((m) => {
                    const mId = Number(m.id);
                    const discovered = discoveredMapIds.has(mId);
                    const pill = document.createElement("div");
                    pill.className = "atlas-pill" + (mId === currentMapId ? " is-current" : "") + (!discovered ? " is-undiscovered" : "");
                    const label = document.createElement("span");
                    label.textContent = discovered ? `${m.hasWaystone ? "✦ " : ""}${m.name} (Lv.${m.level})` : `??? (Lv.${m.level})`;
                    pill.append(label);

                    if (discovered && m.hasWaystone && mId !== currentMapId) {
                        const btn = document.createElement("button");
                        btn.type = "button";
                        btn.className = "atlas-travel-btn";
                        btn.textContent = "Teleport";
                        btn.addEventListener("click", () => transitionToMap(mId, true));
                        pill.append(btn);
                    }
                    pills.append(pill);
                });
                section.append(h3, pills);
                container.append(section);
            });
        }
        if (worldmapOverlay) worldmapOverlay.hidden = false;
    }

    // Bestiary Modal
    function openBestiary() {
        if (battleActive || battleStarting || transitioning) return;
        closeAllModals();
        bestiaryOpen = true;
        const grid = document.getElementById("bestiary-grid");
        if (grid) {
            grid.textContent = "";
            bestiaryList.forEach((mob) => {
                const card = document.createElement("article");
                card.className = "item-card" + (mob.mastered ? " rarity-uncommon" : "");
                const h3 = document.createElement("h3");
                h3.textContent = `${mob.isBoss ? "👑 " : ""}${mob.name}`;
                const meta = document.createElement("span");
                meta.className = "item-card-stats";
                meta.textContent = `${mob.mapName} · ${mob.aiType.toUpperCase()}${mob.weakness ? ` · Weak: ${mob.weakness.toUpperCase()}` : ""}`;
                const desc = document.createElement("p");
                desc.textContent = `HP ${mob.hp} · Atk ${mob.attack} · Def ${mob.defence} · Slain: ${mob.kills}${mob.mastered ? " (MASTERED +10% DMG)" : ""}`;
                card.append(h3, meta, desc);
                grid.append(card);
            });
        }
        if (bestiaryOverlay) bestiaryOverlay.hidden = false;
    }

    // Endless Astral Rift Modal
    function openRift() {
        if (battleActive || battleStarting || transitioning) return;
        closeAllModals();
        riftOpen = true;
        const highest = Number(currentPlayer.highestRiftFloor || 0);
        const summary = document.getElementById("rift-summary");
        const floorInput = document.getElementById("rift-floor-input");
        if (summary) {
            summary.innerHTML = `Highest Cleared Floor: <strong>Floor ${highest}</strong> · Unlocked up to <strong>Floor ${highest + 1}</strong>`;
        }
        if (floorInput) {
            floorInput.max = String(highest + 1);
            floorInput.value = String(highest + 1);
        }
        if (riftOverlay) riftOverlay.hidden = false;
    }

    // Quest Journal Modal
    function openQuests() {
        if (battleActive || battleStarting || transitioning) return;
        closeAllModals();
        questsOpen = true;
        const list = document.getElementById("quest-list");
        if (list) {
            list.textContent = "";
            questChain.forEach((q) => {
                const card = document.createElement("article");
                card.className = "quest-card" + (q.status === "completed" ? " is-completed" : "") + (q.status === "locked" ? " is-locked" : "");
                const head = document.createElement("div");
                head.className = "quest-card-header";
                const title = document.createElement("strong");
                title.textContent = `${q.id}. ${q.title}`;
                const status = document.createElement("span");
                status.className = "item-quantity";
                status.textContent = q.status === "completed" ? "✓ Completed" : q.status === "active" ? `Active (${q.progress}/${q.targetCount})` : "Locked";
                head.append(title, status);
                const desc = document.createElement("p");
                desc.textContent = `${q.description} — Location: ${q.mapName}`;
                const rew = document.createElement("span");
                rew.className = "item-card-stats";
                rew.textContent = `Rewards: +${q.xpReward} XP · +${q.goldReward} Gold${q.rewardItemName ? ` · ${q.rewardItemName}` : ""}`;
                card.append(head, desc, rew);
                list.append(card);
            });
        }
        if (questsOverlay) questsOverlay.hidden = false;
    }

    // Ancient Puzzle Altar Modal
    function openPuzzle(puzzle) {
        if (battleActive || battleStarting || transitioning) return;
        if (solvedPuzzles.has(puzzle.key)) {
            showGameStatus(`${puzzle.title} has already been solved!`);
            return;
        }
        closeAllModals();
        puzzleOpen = true;
        const titleEl = document.getElementById("puzzle-title");
        const hintEl = document.getElementById("puzzle-hint");
        const stageEl = document.getElementById("puzzle-stage");
        const feedbackEl = document.getElementById("puzzle-feedback");
        if (titleEl) titleEl.textContent = puzzle.title;
        if (hintEl) hintEl.textContent = puzzle.hint;
        if (feedbackEl) feedbackEl.textContent = `Reward: +${puzzle.xpReward} XP & +${puzzle.goldReward} Gold`;
        if (!stageEl) return;
        stageEl.textContent = "";

        const submitAttempt = async (attempt) => {
            try {
                const result = await postGameAction({ action: "solve_puzzle", puzzle_key: puzzle.key, attempt });
                if (audio) audio.play("puzzle");
                solvedPuzzles.add(puzzle.key);
                syncProgressionMeta(result);
                if (result.player) updateHud(result.player);
                if (Array.isArray(result.inventory)) inventoryItems = result.inventory;
                if (result.leveled_up) showLevelUp(Number(result.player.level));
                closeAllModals();
                showTreasureToast(result.message);
            } catch (error) {
                if (feedbackEl) feedbackEl.textContent = error.message;
            }
        };

        if (puzzle.type === "sequence") {
            let picked = [];
            const buttons = (puzzle.nodes || []).map((label, idx) => {
                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "puzzle-node-btn";
                btn.textContent = label;
                btn.addEventListener("click", () => {
                    if (picked.includes(idx)) return;
                    picked.push(idx);
                    btn.classList.add("is-lit");
                    btn.textContent = `${picked.length}. ${label}`;
                    if (picked.length === puzzle.nodes.length) {
                        submitAttempt(picked).catch(() => {});
                        window.setTimeout(() => {
                            if (puzzleOpen) {
                                picked = [];
                                buttons.forEach((b, i) => {
                                    b.classList.remove("is-lit");
                                    b.textContent = puzzle.nodes[i];
                                });
                            }
                        }, 650);
                    }
                });
                stageEl.append(btn);
                return btn;
            });
        } else if (puzzle.type === "lights_out") {
            const state = [...(puzzle.initial || [true, false, false, true])];
            const buttons = state.map((_, idx) => {
                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "puzzle-node-btn";
                btn.addEventListener("click", () => {
                    [idx - 1, idx, idx + 1].forEach((n) => {
                        if (n >= 0 && n < state.length) state[n] = !state[n];
                    });
                    renderBraziers();
                    if (state.every(Boolean)) void submitAttempt(state);
                });
                stageEl.append(btn);
                return btn;
            });
            const renderBraziers = () => {
                buttons.forEach((b, i) => {
                    b.classList.toggle("is-lit", Boolean(state[i]));
                    b.textContent = state[i] ? `🔥 Brazier ${i + 1} (Lit)` : `🌑 Brazier ${i + 1}`;
                });
            };
            renderBraziers();
        } else if (puzzle.type === "riddle") {
            (puzzle.choices || []).forEach((choice, idx) => {
                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "puzzle-node-btn";
                btn.textContent = choice;
                btn.addEventListener("click", () => submitAttempt(idx));
                stageEl.append(btn);
            });
        }
        if (puzzleOverlay) puzzleOverlay.hidden = false;
    }

    async function openTreasureChest(chest) {
        if (chestOpening || openedTreasures.has(chest.key)) return;
        chestOpening = true;
        keys.clear();
        try {
            const result = await postGameAction({
                action: "open_treasure",
                treasure_key: chest.key,
                x: Math.round(player.x),
                y: Math.round(player.y)
            });
            openedTreasures.add(chest.key);
            if (result.player) updateHud(result.player);
            if (Array.isArray(result.inventory)) inventoryItems = result.inventory;
            if (!result.alreadyOpened && audio) audio.play("chest");
            addFloatingText("TREASURE!", chest.x, chest.y - 20, "#ffd866", 13);
            showTreasureToast(result.message);
        } catch (error) {
            showGameStatus(error.message);
        } finally {
            chestOpening = false;
        }
    }

    // Boss Cutscene Banner & Battle Engagement
    async function triggerEncounterWithBanner(enemy) {
        if (isBusy()) return;
        if (enemy.isBoss && bossBanner && bossBannerTitle && bossBannerSub) {
            bossBannerActive = true;
            keys.clear();
            bossBannerTitle.textContent = enemy.name;
            bossBannerSub.textContent = `${currentMap.region} · Sovereign Encounter`;
            bossBanner.hidden = false;
            if (audio) {
                audio.play("bossIntro");
                audio.setMusicMode("boss");
            }
            await new Promise((r) => window.setTimeout(r, 950));
            bossBanner.hidden = true;
            bossBannerActive = false;
        }
        await startBattle(enemy);
    }

    function updateIntentAndStatusUI() {
        if (!battleMonster) return;
        if (battleIntentBadge) {
            const intentLabels = {
                charging: "⚡ Heavy Charge — DEFEND to Parry or STUN!",
                guarding: "🛡 Fortified Guard (Mends HP!) — POWER STRIKE to Shatter!",
                mirror_stance: "🪞 Mirror Illusion (Reflects Attack!) — Use SKILL or POWER STRIKE!",
                ambush: "🗡 Lethal Ambush (-22% DEF!) — DEFEND to Block Sunder!",
                siphon: "🔮 Arcane Siphon (Shatters Barrier & MP!) — STUN or Strike!"
            };
            const label = intentLabels[battleMonster.intent];
            if (label) {
                battleIntentBadge.textContent = label;
                battleIntentBadge.hidden = false;
            } else {
                battleIntentBadge.hidden = true;
            }
        }
        if (battleWeaknessBadge) {
            if (battleMonster.weakness) {
                battleWeaknessBadge.textContent = `Weak: ${String(battleMonster.weakness).toUpperCase()} (+35%)`;
                battleWeaknessBadge.hidden = false;
            } else {
                battleWeaknessBadge.hidden = true;
            }
        }
        if (battleMonsterStatuses) {
            battleMonsterStatuses.textContent = "";
            const icons = { burn: "🔥", chill: "❄️", poison: "☠️", bleed: "🩸", stun: "⚡" };
            Object.entries(battleMonster.statuses || {}).forEach(([k, turns]) => {
                if (Number(turns) <= 0) return;
                const chip = document.createElement("span");
                chip.className = `status-chip is-${k}`;
                chip.textContent = `${icons[k] || "•"} ${k} (${turns})`;
                battleMonsterStatuses.append(chip);
            });
        }
        if (battlePlayerBarrier) {
            battlePlayerBarrier.hidden = playerBarrier <= 0;
            battlePlayerBarrier.textContent = `🛡 Barrier ${playerBarrier}`;
        }
        if (battlePlayerFury) {
            battlePlayerFury.hidden = playerFuryTurns <= 0;
            battlePlayerFury.textContent = `⚔ Fury (${playerFuryTurns})`;
        }
        if (battlePlayerVuln) {
            battlePlayerVuln.hidden = playerVulnerableTurns <= 0;
            battlePlayerVuln.textContent = `💔 Sundered -22% DEF (${playerVulnerableTurns})`;
        }
    }

    function refreshClassSkillButtons(disabled) {
        const cls = (gameData.classes || {})[currentPlayer.heroClass] || null;
        const skills = cls?.skills || [];
        [skillBtn1, skillBtn2].forEach((btn, idx) => {
            if (!btn) return;
            const sk = skills[idx];
            if (!sk) {
                btn.hidden = true;
                return;
            }
            btn.hidden = false;
            btn.textContent = `${sk.name} (${sk.mpCost} MP)`;
            btn.title = sk.description;
            btn.dataset.skillKey = sk.key;
            btn.disabled = disabled || Number(currentPlayer.mp || 0) < Number(sk.mpCost) || battleFinished;
        });
    }

    async function startBattle(enemy, isRift = false, riftFloor = 1) {
        if (battleStarting || battleActive || transitioning) return;
        closeAllModals();
        battleStarting = true;
        keys.clear();
        showGameStatus("");

        try {
            const payload = isRift
                ? { action: "start_rift_battle", floor: Number(riftFloor) }
                : {
                    action: "start_battle",
                    monster_id: Number(enemy.id),
                    slime_index: enemy.slimeIndex ?? -1,
                    spawn_slot: enemy.uid,
                    x: Math.round(player.x),
                    y: Math.round(player.y)
                };
            const result = await postGameAction(payload);
            battleIsRift = Boolean(result.isRift);
            battleRiftFloor = Number(result.riftFloor || 0);
            activeEncounter = isRift ? null : enemy;
            battleMonster = {
                ...(enemy || {}),
                ...result.monster,
                hp: Number(result.monster.hp),
                maxHp: Number(result.monster.maxHp),
                intent: result.monster.intent || "normal",
                statuses: result.monster.statuses || {},
                weakness: result.monster.weakness || null
            };
            powerStrikeCooldown = Number(result.powerStrikeCooldown || 0);
            playerBarrier = Number(result.playerBarrier || 0);
            playerFuryTurns = Number(result.playerFuryTurns || 0);
            playerVulnerableTurns = Number(result.playerVulnerableTurns || 0);
            battleActive = true;
            battleFinished = false;
            updateHud(result.player);
            if (result.quests) questChain = result.quests;
            updateQuestUI(result.quest);
            updateMusicForCurrentMap();

            if (battleOverlay) battleOverlay.hidden = false;
            if (battleRiftNext) battleRiftNext.hidden = true;
            if (battleComboFlash) battleComboFlash.hidden = true;
            if (battleKicker) {
                battleKicker.textContent = battleIsRift
                    ? `Endless Astral Rift · Floor ${battleRiftFloor}${result.riftModifier ? ` (${result.riftModifier.name})` : ""}`
                    : `Tactical Encounter · ${(battleMonster.aiType || "patrol").toUpperCase()} AI`;
            }
            const battleTitle = document.getElementById("battle-title");
            if (battleTitle) battleTitle.textContent = `${battleMonster.name}`;
            if (battleLog) {
                battleLog.textContent = battleIsRift && result.riftModifier
                    ? `Rift Modifier: ${result.riftModifier.desc}`
                    : "Choose your action—exploit weaknesses & combo statuses!";
            }
            if (runButton) runButton.textContent = "Run";
            updateBattleUI();
            setBattleButtonsDisabled(false);
        } catch (error) {
            if (enemy) blockedEncounterKey = enemy.uid;
            showGameStatus(error.message);
        } finally {
            battleStarting = false;
        }
    }

    function setBattleButtonsDisabled(disabled) {
        if (attackButton) attackButton.disabled = disabled || battleFinished;
        if (defendButton) defendButton.disabled = disabled || battleFinished;
        if (potionButton) potionButton.disabled = disabled || potionCount <= 0 || battleFinished;
        if (powerStrikeButton) {
            powerStrikeButton.textContent = powerStrikeCooldown > 0 ? `Power (${powerStrikeCooldown})` : "Power Strike";
            powerStrikeButton.disabled = disabled || powerStrikeCooldown > 0 || battleFinished;
        }
        refreshClassSkillButtons(disabled);
        if (runButton) runButton.disabled = disabled;
    }

    function updateBattleUI() {
        if (!battleActive || !battleMonster) return;
        const pMax = Math.max(1, Number(currentPlayer.maxHp));
        const pMpMax = Math.max(1, Number(currentPlayer.maxMp || 60));
        const mMax = Math.max(1, Number(battleMonster.maxHp));
        const pHp = clamp(Number(currentPlayer.hp), 0, pMax);
        const pMp = clamp(Number(currentPlayer.mp || 0), 0, pMpMax);
        const mHp = clamp(Number(battleMonster.hp), 0, mMax);

        const setText = (id, t) => { const el = document.getElementById(id); if (el) el.textContent = t; };
        const setW = (id, pct) => { const el = document.getElementById(id); if (el) el.style.width = `${pct}%`; };

        setText("battle-player-name", currentPlayer.name);
        setText("battle-player-hp-text", `${pHp} / ${pMax} HP`);
        setW("battle-player-hp-bar", Math.round((pHp / pMax) * 100));
        setW("battle-player-mp-bar", Math.round((pMp / pMpMax) * 100));
        setText("battle-player-mp-text", `MP ${pMp}/${pMpMax}`);
        setText("battle-monster-name", battleMonster.name);
        setText("battle-monster-hp-text", `${mHp} / ${mMax} HP`);
        setW("battle-monster-hp-bar", Math.round((mHp / mMax) * 100));
        setText("battle-potion-count", `(${potionCount})`);

        updateIntentAndStatusUI();
        if (bossPortraitWrap && battleBossPortrait) {
            const showPortrait = Boolean(battleMonster.isBoss) && window.RealmBossArt && window.RealmBossArt.hasBossArt(battleMonster.id || battleMonster.monsterId);
            bossPortraitWrap.hidden = !showPortrait;
            if (bossPhaseBadge) {
                const phase = Number(battleMonster.bossPhase || 1);
                const isHirono = Number(battleMonster.id || battleMonster.monsterId) === 72;
                bossPhaseBadge.hidden = !isHirono;
                if (isHirono) {
                    const labels = { 1: "Phase 1 · Quiet Shelter", 2: "Phase 2 · Fractured Porcelain", 3: "Phase 3 · Sovereign of Nowhere" };
                    bossPhaseBadge.textContent = labels[phase] || labels[1];
                    bossPhaseBadge.className = `boss-phase-badge phase-${phase}`;
                }
            }
        }
        setBattleButtonsDisabled(battleActionPending || battleFinished);
        if (battleFinished && runButton) runButton.disabled = false;
    }

    function showFloatingFeedback(elementId, text, isCrit = false) {
        const el = document.getElementById(elementId);
        if (!el) return;
        el.textContent = text;
        el.classList.toggle("is-crit", isCrit);
        el.classList.remove("is-visible");
        void el.offsetWidth;
        el.classList.add("is-visible");
        window.setTimeout(() => el.classList.remove("is-visible"), 950);
    }

    function shakeCombatant(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove("is-hit");
        void el.offsetWidth;
        el.classList.add("is-hit");
        window.setTimeout(() => el.classList.remove("is-hit"), 300);
    }

    async function performBattleAction(action, skillKey = "") {
        if (!battleActive || battleStarting || battleActionPending || battleFinished) {
            if (battleFinished && action === "run") closeBattle();
            return;
        }
        battleActionPending = true;
        setBattleButtonsDisabled(true);

        try {
            const payload = { action };
            if (action === "cast_skill") payload.skill_key = skillKey;
            const result = await postGameAction(payload);

            if (result.powerStrikeCooldown !== undefined) powerStrikeCooldown = Math.max(0, Number(result.powerStrikeCooldown));
            if (result.playerBarrier !== undefined) playerBarrier = Number(result.playerBarrier);
            if (result.playerFuryTurns !== undefined) playerFuryTurns = Number(result.playerFuryTurns);
            if (result.playerVulnerableTurns !== undefined) playerVulnerableTurns = Number(result.playerVulnerableTurns);
            if (result.quests) questChain = result.quests;
            syncProgressionMeta(result);
            updateHud(result.player);
            updateQuestUI(result.quest);
            if (Array.isArray(result.inventory)) inventoryItems = result.inventory;
            if (battleLog) battleLog.textContent = result.message;

            if (battleComboFlash) {
                if (result.comboLabel) {
                    battleComboFlash.textContent = result.comboLabel;
                    battleComboFlash.hidden = false;
                } else {
                    battleComboFlash.hidden = true;
                }
            }

            if (Number(result.damage) > 0) {
                showFloatingFeedback("monster-damage-float", result.isCrit ? `CRIT -${result.damage}!` : `-${result.damage}`, Boolean(result.isCrit));
                shakeCombatant("monster-combatant");
                bossHurtFlashUntil = performance.now() + 260;
            }
            if (Number(result.healing) > 0) showFloatingFeedback("player-heal-float", `+${result.healing} HP`);
            if (Number(result.monsterDamage) > 0) {
                showFloatingFeedback("player-damage-float", `-${result.monsterDamage}`);
                shakeCombatant("player-combatant");
            }

            if (audio) {
                if (result.comboLabel) audio.play("combo");
                else if (result.isCrit) audio.play("crit");
                else if (action === "cast_skill") audio.play("skill");
                else if (action === "power_strike") audio.play("power");
                else if (action === "defend") audio.play("defend");
                else if (action === "attack" && Number(result.damage) > 0) audio.play("hit");
                else if (action === "use_potion" && Number(result.healing) > 0) audio.play("heal");
                if (result.result === "victory") audio.play("victory");
                if (result.leveled_up) audio.play("levelUp");
            }
            if (result.leveled_up) showLevelUp(Number(result.player.level));

            if (result.result === "continue") {
                battleActionPending = false;
                if (result.monster) {
                    battleMonster.hp = Number(result.monster.hp);
                    battleMonster.intent = result.monster.intent || "normal";
                    battleMonster.statuses = result.monster.statuses || {};
                    if (result.monster.bossPhase !== undefined) battleMonster.bossPhase = Number(result.monster.bossPhase);
                }
                updateBattleUI();
            } else if (result.result === "victory") {
                battleActionPending = false;
                battleMonster.hp = 0;
                battleMonster.intent = "normal";
                battleMonster.statuses = {};

                if (activeEncounter) {
                    mapEnemies = mapEnemies.filter((e) => e.uid !== activeEncounter.uid);
                    if (activeEncounter.isBoss) defeatedBossIds.add(Number(activeEncounter.id));
                }
                if (result.darkRuinsUnlocked && !gameData.darkRuinsUnlocked) {
                    gameData.darkRuinsUnlocked = true;
                    showTreasureToast("Dark Ruins portal is now unlocked!");
                }
                if (result.ashenCitadelUnlocked && !gameData.ashenCitadelUnlocked) {
                    gameData.ashenCitadelUnlocked = true;
                    showTreasureToast("Ashen Citadel portal is now unlocked!");
                }
                if (result.astralUnlocked && !gameData.astralUnlocked) {
                    gameData.astralUnlocked = true;
                    showTreasureToast("Starfall Causeway to the Astral Sanctum is now unsealed!");
                }
                if (result.stage2JustUnlocked) {
                    showTreasureToast("✦ ALL 10 STAGE 1 SEALS BROKEN! Return to Emerald Village to enter Stage 2!");
                }
                if ((result.finalBoss || result.stage2FinalBoss) && result.victoryStats) {
                    closeBattle();
                    showVictoryScreen(result.victoryStats);
                    return;
                }
                battleFinished = true;
                if (battleIsRift && battleRiftNext) battleRiftNext.hidden = false;
                if (runButton) runButton.textContent = battleIsRift ? "Leave Rift" : "Continue";
                updateBattleUI();
            } else if (result.result === "run") {
                battleActionPending = false;
                if (activeEncounter) {
                    const safePos = world.findSafeRetreatPosition(currentMapId, player.x, player.y, activeEncounter.x, activeEncounter.y, playerRadius);
                    player.x = safePos.x;
                    player.y = safePos.y;
                    blockedEncounterKey = activeEncounter.uid;
                    markPositionDirty();
                }
                closeBattle();
                showGameStatus(result.message);
            } else if (result.result === "defeat") {
                battleActionPending = false;
                if (result.map) {
                    player.x = Number(result.map.x);
                    player.y = Number(result.map.y);
                    positionDirty = false;
                    positionRevision += 1;
                    syncMapState(result.map);
                }
                battleFinished = true;
                if (runButton) runButton.textContent = "Continue";
                updateBattleUI();
            }
        } catch (error) {
            battleActionPending = false;
            if (battleLog) battleLog.textContent = error.message;
            setBattleButtonsDisabled(false);
        }
    }

    function closeBattle() {
        battleActive = false;
        battleIsRift = false;
        battleStarting = false;
        battleActionPending = false;
        battleFinished = false;
        powerStrikeCooldown = 0;
        playerBarrier = 0;
        playerFuryTurns = 0;
        playerVulnerableTurns = 0;
        activeEncounter = null;
        battleMonster = null;
        if (battleOverlay) battleOverlay.hidden = true;
        if (bossPortraitWrap) bossPortraitWrap.hidden = true;
        if (battleRiftNext) battleRiftNext.hidden = true;
        if (runButton) runButton.textContent = "Run";
        updateMusicForCurrentMap();
        keys.clear();
    }

    // HUD, Toasts & Background Position Saves
    function updateHud(playerState) {
        if (!playerState) return;
        currentPlayer = { ...currentPlayer, ...playerState };
        potionCount = Number(playerState.potions ?? potionCount);

        const maxHp = Math.max(1, Number(currentPlayer.maxHp));
        const hp = clamp(Number(currentPlayer.hp), 0, maxHp);
        const maxMp = Math.max(1, Number(currentPlayer.maxMp || 60));
        const mp = clamp(Number(currentPlayer.mp || 0), 0, maxMp);

        const setEl = (id, text) => { const el = document.getElementById(id); if (el) el.textContent = text; };
        setEl("hud-title-class", `${currentPlayer.activeTitle || "Adventurer"} · ${currentPlayer.className || "Knight"}`);
        setEl("hud-hp-text", `${hp} / ${maxHp}`);
        setEl("hud-mp-text", `${mp} / ${maxMp}`);
        setEl("hud-xp", String(currentPlayer.xp));
        setEl("hud-gold", String(currentPlayer.gold));
        setEl("hud-level", `Lv. ${currentPlayer.level}`);

        const hpBar = document.getElementById("hud-hp-bar");
        if (hpBar) hpBar.style.width = `${Math.round((hp / maxHp) * 100)}%`;
        const mpBar = document.getElementById("hud-mp-bar");
        if (mpBar) mpBar.style.width = `${Math.round((mp / maxMp) * 100)}%`;
        if (talentDot) talentDot.hidden = Number(currentPlayer.talentPoints || 0) <= 0;

        updateBattleUI();
    }

    function updateQuestUI(nextQuest) {
        if (!nextQuest) return;
        questState = { ...questState, ...nextQuest };
        const progress = Math.min(Number(questState.progress), Number(questState.targetCount));
        const target = Number(questState.targetCount);
        const complete = questState.status === "completed" || progress >= target;
        if (questTitleEl) questTitleEl.textContent = questState.title;
        if (questCounter) {
            questCounter.textContent = complete
                ? "All regional quests complete! Push the Endless Astral Rift (R)."
                : `${questState.description || questState.title} (${progress}/${target})`;
        }
        if (questTracker) questTracker.classList.toggle("is-complete", complete);
    }

    function updateMapHeader() {
        const label = `${currentMap.name} — Lv.${currentMap.level} (${currentMap.difficulty})`;
        if (locationTitle) locationTitle.textContent = label;
        if (regionLabel) regionLabel.textContent = `${currentMap.region} · ${discoveredMapIds.size}/${gameData.worldMaps.length} Realms Discovered`;
        canvas.setAttribute("aria-label", `${label} game world`);
        document.title = `${currentMap.name} | Realm of Legends`;
    }

    function showGameStatus(message) {
        if (!gameStatus) return;
        gameStatus.textContent = message;
        gameStatus.hidden = !message;
    }

    function showLevelUp(level) {
        if (!levelUpToast) return;
        window.clearTimeout(levelUpTimeout);
        levelUpToast.textContent = `LEVEL UP! Lv.${level} (+1 Talent Point)`;
        levelUpToast.hidden = false;
        levelUpToast.classList.remove("is-visible");
        void levelUpToast.offsetWidth;
        levelUpToast.classList.add("is-visible");
        levelUpTimeout = window.setTimeout(() => {
            levelUpToast.classList.remove("is-visible");
            levelUpToast.hidden = true;
        }, 2800);
    }

    function showTreasureToast(message) {
        if (!treasureToast) return;
        window.clearTimeout(treasureToastTimeout);
        treasureToast.textContent = message;
        treasureToast.hidden = false;
        treasureToast.classList.remove("is-visible");
        void treasureToast.offsetWidth;
        treasureToast.classList.add("is-visible");
        treasureToastTimeout = window.setTimeout(() => {
            treasureToast.classList.remove("is-visible");
            treasureToast.hidden = true;
        }, 3400);
    }

    function showVictoryScreen(stats) {
        if (!victoryOverlay || !stats) return;
        const setEl = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = String(v); };
        setEl("final-level", stats.level);
        setEl("final-gold", stats.gold);
        setEl("final-monsters", stats.monstersDefeated);
        const isStage2 = Number(stats.stage || 1) === 2;
        if (victoryKickerEl) {
            victoryKickerEl.textContent = isStage2 ? "The Shattered Beyond Conquered" : "The Lost Kingdom Reclaimed";
        }
        if (victorySubtitleEl) {
            victorySubtitleEl.textContent = isStage2
                ? "Sovereign of Nowhere — Little Nowhere Companion & Title Unlocked!"
                : (stage2Status?.unlocked
                    ? "Champion of the Nine Realms! Stage 2 Eclipse Gate is now OPEN in Emerald Village!"
                    : "Champion of the Nine Realms! Break all 10 Stage 1 Boss Seals to unlock Stage 2.");
        }
        if (victoryReturnVillageBtn) {
            victoryReturnVillageBtn.hidden = isStage2;
            victoryReturnVillageBtn.textContent = stage2Status?.unlocked
                ? "✦ Return to Emerald Village — Enter Stage 2"
                : "Return to Emerald Village (Inspect Stage 2 Gate)";
        }
        victoryOpen = true;
        keys.clear();
        victoryOverlay.hidden = false;
    }

    function showSavedIndicator() {
        if (!saveIndicator) return;
        window.clearTimeout(saveIndicatorTimeout);
        saveIndicator.hidden = false;
        saveIndicator.classList.remove("is-visible");
        void saveIndicator.offsetWidth;
        saveIndicator.classList.add("is-visible");
        saveIndicatorTimeout = window.setTimeout(() => {
            saveIndicator.classList.remove("is-visible");
            saveIndicator.hidden = true;
        }, 1800);
    }

    function schedulePositionSave(delay = 1800) {
        if (!positionDirty || transitioning || saveTimer !== null || pendingPositionSave) return;
        saveTimer = window.setTimeout(() => {
            saveTimer = null;
            void savePlayerPosition();
        }, delay);
    }

    function markPositionDirty() {
        positionDirty = true;
        positionRevision += 1;
        schedulePositionSave();
    }

    function savePlayerPosition() {
        if (!positionDirty || transitioning) return Promise.resolve();
        if (pendingPositionSave) return pendingPositionSave;
        const revision = positionRevision;
        const mapId = currentMapId;
        pendingPositionSave = postGameAction({
            action: "save_position",
            map_id: mapId,
            x: Math.round(player.x),
            y: Math.round(player.y)
        }).then(() => {
            if (revision === positionRevision && mapId === currentMapId) {
                positionDirty = false;
                showSavedIndicator();
            } else {
                positionDirty = true;
            }
        }).catch(() => {
            positionDirty = true;
        }).finally(() => {
            pendingPositionSave = null;
            if (positionDirty && !transitioning) schedulePositionSave(5000);
        });
        return pendingPositionSave;
    }

    function sendFinalPositionSave() {
        if (!positionDirty) return;
        const payload = JSON.stringify({
            action: "save_position",
            map_id: currentMapId,
            x: Math.round(player.x),
            y: Math.round(player.y),
            csrf_token: gameData.csrfToken
        });
        const blob = new Blob([payload], { type: "application/json" });
        if (navigator.sendBeacon && navigator.sendBeacon("../api/game.php", blob)) return;
        fetch("../api/game.php", {
            method: "POST",
            credentials: "same-origin",
            keepalive: true,
            headers: { "Content-Type": "application/json", "X-CSRF-Token": gameData.csrfToken },
            body: payload
        }).catch(() => {});
    }

    function updateAudioToggles() {
        const available = audio && audio.isAvailable();
        if (soundToggle) {
            soundToggle.disabled = !available;
            soundToggle.textContent = available && audio.isMuted() ? "SFX OFF" : "SFX";
            soundToggle.setAttribute("aria-pressed", String(Boolean(available && audio.isMuted())));
        }
        if (bgmToggle && audio && typeof audio.isBgmMuted === "function") {
            bgmToggle.disabled = !available;
            bgmToggle.textContent = available && audio.isBgmMuted() ? "BGM OFF" : "BGM";
            bgmToggle.setAttribute("aria-pressed", String(Boolean(available && audio.isBgmMuted())));
        }
    }

    function showAudioToast(icon, label, isMuted) {
        if (!canvasAudioToast) return;
        if (canvasAudioIcon) canvasAudioIcon.textContent = icon;
        if (canvasAudioLabel) canvasAudioLabel.textContent = label;
        canvasAudioToast.classList.toggle("is-muted", Boolean(isMuted));
        canvasAudioToast.classList.add("is-visible");
        canvasAudioToast.setAttribute("aria-hidden", "false");
        if (audioToastTimer) window.clearTimeout(audioToastTimer);
        audioToastTimer = window.setTimeout(() => {
            canvasAudioToast.classList.remove("is-visible");
            canvasAudioToast.setAttribute("aria-hidden", "true");
            audioToastTimer = null;
        }, 1400);
    }

    function applyViewMode(maximized, announce, useFullscreen = false) {
        isMaximized = Boolean(maximized);
        document.body.classList.toggle("is-maximized", isMaximized);
        try { window.localStorage.setItem(VIEW_MODE_KEY, isMaximized ? "1" : "0"); } catch {}
        if (useFullscreen) {
            if (isMaximized && !document.fullscreenElement && document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen().catch(() => {});
            } else if (!isMaximized && document.fullscreenElement && document.exitFullscreen) {
                document.exitFullscreen().catch(() => {});
            }
        }
        if (viewModeToggle) {
            viewModeToggle.innerHTML = isMaximized ? "🗗 Min <kbd>V</kbd>" : "⛶ Max <kbd>V</kbd>";
            viewModeToggle.setAttribute("aria-pressed", String(isMaximized));
        }
        if (worldViewToggle) {
            worldViewToggle.textContent = isMaximized ? "🗗 Minimize" : "⛶ Maximize";
            worldViewToggle.setAttribute("aria-pressed", String(isMaximized));
        }
        if (announce) {
            showAudioToast(isMaximized ? "⛶" : "🗗", isMaximized ? "Fullscreen Maximized" : "Minimized View", false);
        }
    }

    function frame(time) {
        const deltaTime = Math.min((time - previousTime) / 1000 || 0, 0.05);
        previousTime = time;
        updatePlayer(deltaTime, time);

        renderer.drawWorld(time, {
            currentMapId,
            player,
            enemies: mapEnemies,
            traps: mapTraps,
            worldEvent,
            companionState: { key: currentPlayer.activeCompanion || "wisp", x: companionPos.x, y: companionPos.y },
            openedTreasures,
            solvedPuzzles,
            darkRuinsUnlocked: gameData.darkRuinsUnlocked,
            ashenCitadelUnlocked: gameData.ashenCitadelUnlocked,
            astralUnlocked: gameData.astralUnlocked,
            stage2Status
        });
        renderer.drawPlayer(time, player, currentPlayer.name, currentPlayer, dashTrail);
        renderer.drawFloatingTexts(floatingTexts);

        if (battleActive && battleMonster && battleMonster.isBoss && battleBossPortrait && window.RealmBossArt) {
            const pctx = battleBossPortrait.getContext("2d");
            if (pctx) {
                window.RealmBossArt.drawPortrait(
                    pctx,
                    battleBossPortrait.width,
                    battleBossPortrait.height,
                    battleMonster.id || battleMonster.monsterId,
                    battleMonster.name,
                    time,
                    {
                        phase: Number(battleMonster.bossPhase || 1),
                        intent: battleMonster.intent || "normal",
                        hurtFlash: performance.now() < bossHurtFlashUntil
                    }
                );
            }
        }

        if (coordinateLabel) {
            coordinateLabel.textContent = `X ${Math.round(player.x)} · Y ${Math.round(player.y)}`;
        }
        updateInteractionPrompt();
        checkPortalTravel();
        checkMonsterEncounter();
        checkTrapContact();

        window.requestAnimationFrame(frame);
    }

    // Input & Hotkeys
    window.addEventListener("keydown", (event) => {
        const key = event.key.toLowerCase();
        if (key === " " || key === "shift") {
            if (!isBusy()) {
                event.preventDefault();
                triggerDash();
            }
            return;
        }
        if (key === "m") {
            event.preventDefault();
            if (audio && audio.isAvailable()) {
                audio.unlock();
                audio.setMuted(!audio.isMuted());
                updateAudioToggles();
                const muted = audio.isMuted();
                showAudioToast(muted ? "🔇" : "🔊", muted ? "Sound Muted" : "Sound Unmuted", muted);
                setStatus(muted ? "Sound muted (Press M to unmute)." : "Sound unmuted.");
            }
            return;
        }
        if (key === "v") {
            event.preventDefault();
            applyViewMode(!isMaximized, true, true);
            return;
        }
        if (key === "tab") { event.preventDefault(); worldmapOpen ? closeAllModals() : openWorldMap(); return; }
        if (key === "k") { event.preventDefault(); heroOpen ? closeAllModals() : openHero("talents"); return; }
        if (key === "f") { event.preventDefault(); forgeOpen ? closeAllModals() : openForge("upgrade"); return; }
        if (key === "r") { event.preventDefault(); riftOpen ? closeAllModals() : openRift(); return; }
        if (key === "b") { event.preventDefault(); bestiaryOpen ? closeAllModals() : openBestiary(); return; }
        if (key === "q") { event.preventDefault(); questsOpen ? closeAllModals() : openQuests(); return; }
        if (key === "i") { event.preventDefault(); inventoryOpen ? closeAllModals() : openInventory(); return; }
        if (key === "escape") {
            event.preventDefault();
            if (victoryOpen) { victoryOpen = false; if (victoryOverlay) victoryOverlay.hidden = true; }
            else if (battleActive && !battleActionPending) void performBattleAction("run");
            else if (isAnyModalOpen()) closeAllModals();
            keys.clear();
            return;
        }
        if (key === "e") {
            event.preventDefault();
            if (battleActive || battleStarting || transitioning || bossBannerActive || chestOpening || trapDamagePending) return;
            if (isAnyModalOpen()) { closeAllModals(); return; }
            const near = getNearbyInteractable();
            if (!near) return;
            if (near.kind === "shrine") { closeAllModals(); shrineOpen = true; if (shrineOverlay) shrineOverlay.hidden = false; }
            else if (near.kind === "npc") openNpcDialogue(near.data);
            else if (near.kind === "chest") void openTreasureChest(near.data);
            else if (near.kind === "puzzle") openPuzzle(near.data);
            else if (near.kind === "boss") void triggerEncounterWithBanner(near.data);
            else if (near.kind === "waystone") void restAtSanctuary(true);
            else if (near.kind === "portal") {
                if (near.data.gate === "stage2_eclipse") {
                    if (isPortalLocked(near.data)) openStage2GateModal();
                    else {
                        if (audio) audio.play("warp");
                        void transitionToMap(near.data.targetMapId);
                    }
                } else if (!isPortalLocked(near.data)) {
                    void transitionToMap(near.data.targetMapId);
                }
            }
            return;
        }
        if (["w", "a", "s", "d", "arrowup", "arrowdown", "arrowleft", "arrowright"].includes(key)) {
            event.preventDefault();
            if (!isBusy()) keys.add(key);
        }
    });

    window.addEventListener("keyup", (event) => keys.delete(event.key.toLowerCase()));
    window.addEventListener("blur", () => keys.clear());
    window.addEventListener("pagehide", sendFinalPositionSave);

    // Clickable Waystone nodes on the Graphical Atlas Canvas
    if (atlasCanvas) {
        atlasCanvas.addEventListener("click", (event) => {
            const rect = atlasCanvas.getBoundingClientRect();
            const scaleX = atlasCanvas.width / Math.max(1, rect.width);
            const scaleY = atlasCanvas.height / Math.max(1, rect.height);
            const cx = (event.clientX - rect.left) * scaleX;
            const cy = (event.clientY - rect.top) * scaleY;
            const hit = atlasNodes.find((n) => n.disc && n.hasWaystone && n.id !== currentMapId && Math.hypot(cx - n.x, cy - n.y) <= 12);
            if (hit) void transitionToMap(hit.id, true);
        });
    }

    // Modal close & tab listeners
    [
        "dialogue-close", "shop-close", "forge-close", "hero-close", "inventory-close",
        "worldmap-close", "bestiary-close", "rift-close", "quests-close", "puzzle-close", "shrine-close"
    ].forEach((id) => document.getElementById(id)?.addEventListener("click", closeAllModals));

    document.getElementById("shop-open-forge")?.addEventListener("click", () => openForge("upgrade"));
    document.getElementById("worldmap-toggle")?.addEventListener("click", () => (worldmapOpen ? closeAllModals() : openWorldMap()));
    document.getElementById("hero-toggle")?.addEventListener("click", () => (heroOpen ? closeAllModals() : openHero("talents")));
    document.getElementById("forge-toggle")?.addEventListener("click", () => (forgeOpen ? closeAllModals() : openForge("upgrade")));
    document.getElementById("rift-toggle")?.addEventListener("click", () => (riftOpen ? closeAllModals() : openRift()));
    document.getElementById("bestiary-toggle")?.addEventListener("click", () => (bestiaryOpen ? closeAllModals() : openBestiary()));
    document.getElementById("quests-toggle")?.addEventListener("click", () => (questsOpen ? closeAllModals() : openQuests()));
    document.getElementById("inventory-toggle")?.addEventListener("click", () => (inventoryOpen ? closeAllModals() : openInventory()));
    document.getElementById("continue-exploring")?.addEventListener("click", () => { victoryOpen = false; if (victoryOverlay) victoryOverlay.hidden = true; });
    document.getElementById("stage2-gate-close")?.addEventListener("click", closeAllModals);
    victoryReturnVillageBtn?.addEventListener("click", () => {
        victoryOpen = false;
        if (victoryOverlay) victoryOverlay.hidden = true;
        if (audio) audio.play("warp");
        void transitionToMap(1, true);
    });

    document.getElementById("shrine-blessing-btn")?.addEventListener("click", () => void claimWorldEvent("fortune_shrine", "blessing"));
    document.getElementById("shrine-sacrifice-btn")?.addEventListener("click", () => void claimWorldEvent("fortune_shrine", "sacrifice"));
    document.getElementById("rift-enter-btn")?.addEventListener("click", () => {
        const fl = Number(document.getElementById("rift-floor-input")?.value || 1);
        void startBattle(null, true, fl);
    });
    document.getElementById("rift-next-floor-btn")?.addEventListener("click", () => {
        const nextFloor = battleRiftFloor + 1;
        closeBattle();
        void startBattle(null, true, nextFloor);
    });

    document.querySelectorAll("#shop-filter-tabs .filter-tab").forEach((tab) => {
        tab.addEventListener("click", () => {
            document.querySelectorAll("#shop-filter-tabs .filter-tab").forEach((t) => t.classList.remove("is-active"));
            tab.classList.add("is-active");
            shopFilter = tab.getAttribute("data-filter") || "all";
            renderShop();
        });
    });
    document.querySelectorAll("#forge-tabs .filter-tab").forEach((tab) => {
        tab.addEventListener("click", () => {
            document.querySelectorAll("#forge-tabs .filter-tab").forEach((t) => t.classList.remove("is-active"));
            tab.classList.add("is-active");
            forgeTab = tab.getAttribute("data-forge-tab") || "upgrade";
            renderForge();
        });
    });
    document.querySelectorAll("#hero-tabs .filter-tab").forEach((tab) => {
        tab.addEventListener("click", () => {
            document.querySelectorAll("#hero-tabs .filter-tab").forEach((t) => t.classList.remove("is-active"));
            tab.classList.add("is-active");
            heroTab = tab.getAttribute("data-hero-tab") || "talents";
            renderHero();
        });
    });

    if (viewModeToggle) viewModeToggle.addEventListener("click", () => applyViewMode(!isMaximized, true, true));
    if (worldViewToggle) worldViewToggle.addEventListener("click", () => applyViewMode(!isMaximized, true, true));
    document.addEventListener("fullscreenchange", () => {
        if (!document.fullscreenElement && isMaximized) {
            applyViewMode(false, false, false);
        }
    });
    try {
        if (window.localStorage.getItem(VIEW_MODE_KEY) === "1") {
            applyViewMode(true, false, false);
        }
    } catch {}

    if (soundToggle && audio) soundToggle.addEventListener("click", () => {
        audio.unlock();
        audio.setMuted(!audio.isMuted());
        updateAudioToggles();
        const muted = audio.isMuted();
        showAudioToast(muted ? "🔇" : "🔊", muted ? "Sound Muted" : "Sound Unmuted", muted);
        setStatus(muted ? "Sound muted (Press M to unmute)." : "Sound unmuted.");
    });
    if (bgmToggle && audio && typeof audio.setBgmMuted === "function") bgmToggle.addEventListener("click", () => {
        audio.unlock();
        audio.setBgmMuted(!audio.isBgmMuted());
        updateAudioToggles();
        const muted = audio.isBgmMuted();
        showAudioToast(muted ? "🔇" : "🎵", muted ? "BGM Muted" : "BGM Unmuted", muted);
    });
    if (audio) {
        window.addEventListener("realm-audio-unavailable", updateAudioToggles);
        window.addEventListener("pointerdown", () => audio.unlock(), { once: true });
        window.addEventListener("keydown", () => audio.unlock(), { once: true });
    }

    if (skillBtn1) skillBtn1.addEventListener("click", () => void performBattleAction("cast_skill", skillBtn1.dataset.skillKey || ""));
    if (skillBtn2) skillBtn2.addEventListener("click", () => void performBattleAction("cast_skill", skillBtn2.dataset.skillKey || ""));
    if (attackButton) attackButton.addEventListener("click", () => void performBattleAction("attack"));
    if (powerStrikeButton) powerStrikeButton.addEventListener("click", () => void performBattleAction("power_strike"));
    if (defendButton) defendButton.addEventListener("click", () => void performBattleAction("defend"));
    if (potionButton) potionButton.addEventListener("click", () => void performBattleAction("use_potion"));
    if (runButton) runButton.addEventListener("click", () => void performBattleAction("run"));

    updateAudioToggles();
    updateHud(currentPlayer);
    updateQuestUI(questState);
    syncMapState();
    if (positionDirty) schedulePositionSave();

    if (gameData.activeBattle) {
        const ab = gameData.activeBattle;
        battleIsRift = Boolean(ab.isRift);
        battleRiftFloor = Number(ab.riftFloor || 0);
        activeEncounter = battleIsRift ? null : (mapEnemies.find((e) => Number(e.id) === Number(ab.monsterId)) || null);
        battleMonster = {
            id: Number(ab.monsterId),
            name: ab.monsterName || "Monster",
            hp: Number(ab.monsterHp),
            maxHp: Number(ab.monsterMaxHp || ab.monsterHp),
            weakness: ab.weakness || null,
            statuses: ab.statuses || {},
            intent: ab.intent || "normal"
        };
        battleActive = true;
        battleFinished = false;
        if (battleOverlay) battleOverlay.hidden = false;
        updateMusicForCurrentMap();
        updateBattleUI();
    }

    window.requestAnimationFrame(frame);
})();

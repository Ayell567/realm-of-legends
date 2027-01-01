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

    const battleOverlay = document.getElementById("battle-overlay");
    const battleLog = document.getElementById("battle-log");
    const battleIntentBadge = document.getElementById("battle-intent-badge");
    const attackButton = document.getElementById("battle-attack");
    const powerStrikeButton = document.getElementById("battle-power");
    const defendButton = document.getElementById("battle-defend");
    const potionButton = document.getElementById("battle-potion");
    const runButton = document.getElementById("battle-run");

    const soundToggle = document.getElementById("sound-toggle");
    const levelUpToast = document.getElementById("level-up-toast");
    const saveIndicator = document.getElementById("save-indicator");
    const treasureToast = document.getElementById("treasure-toast");
    const mapTransition = document.getElementById("map-transition");
    const trapFlash = document.getElementById("trap-flash");

    const shopOverlay = document.getElementById("shop-overlay");
    const shopItemsElement = document.getElementById("shop-items");
    const forgeOverlay = document.getElementById("forge-overlay");
    const forgeItemsElement = document.getElementById("forge-items");
    const inventoryOverlay = document.getElementById("inventory-overlay");
    const inventoryItemsElement = document.getElementById("inventory-items");
    const worldmapOverlay = document.getElementById("worldmap-overlay");
    const questsOverlay = document.getElementById("quests-overlay");
    const puzzleOverlay = document.getElementById("puzzle-overlay");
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
        walkTime: 0
    };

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
    let shopFilter = "all";

    const discoveredMapIds = new Set((gameData.discoveredMapIds || []).map(Number));
    const solvedPuzzles = new Set(gameData.solvedPuzzles || []);
    const openedTreasures = new Set(gameData.openedTreasures || []);
    const defeatedBossIds = new Set((gameData.defeatedMonsterIds || []).map(Number));

    let mapEnemies = [];
    let mapTraps = [...(currentMap.traps || [])];
    const activeTrapContacts = new Set();
    const trapDamageCooldowns = new Map();
    let trapDamagePending = false;

    let powerStrikeCooldown = Number(gameData.activeBattle?.powerStrikeCooldown || 0);
    let activeEncounter = null;
    let battleMonster = null;
    let battleActive = false;
    let battleStarting = false;
    let battleActionPending = false;
    let battleFinished = false;
    let transitioning = false;
    let blockedEncounterKey = null;

    let dialogueOpen = false;
    let shopOpen = false;
    let forgeOpen = false;
    let inventoryOpen = false;
    let worldmapOpen = false;
    let questsOpen = false;
    let puzzleOpen = false;
    let victoryOpen = false;
    let chestOpening = false;

    let previousTime = 0;
    let levelUpTimeout = null;
    let saveIndicatorTimeout = null;
    let saveTimer = null;
    let pendingPositionSave = null;
    let treasureToastTimeout = null;

    function isAnyModalOpen() {
        return (
            dialogueOpen || shopOpen || forgeOpen || inventoryOpen ||
            worldmapOpen || questsOpen || puzzleOpen || victoryOpen
        );
    }

    function isBusy() {
        return isAnyModalOpen() || battleActive || battleStarting || transitioning || chestOpening || trapDamagePending;
    }

    function closeAllModals() {
        dialogueOpen = false;
        shopOpen = false;
        forgeOpen = false;
        inventoryOpen = false;
        worldmapOpen = false;
        questsOpen = false;
        puzzleOpen = false;
        if (dialogueBox) dialogueBox.hidden = true;
        if (shopOverlay) shopOverlay.hidden = true;
        if (forgeOverlay) forgeOverlay.hidden = true;
        if (inventoryOverlay) inventoryOverlay.hidden = true;
        if (worldmapOverlay) worldmapOverlay.hidden = true;
        if (questsOverlay) questsOverlay.hidden = true;
        if (puzzleOverlay) puzzleOverlay.hidden = true;
        keys.clear();
    }

    function spawnEnemiesForCurrentMap() {
        mapEnemies = [];
        const roster = currentMap.monsters || [];
        if (roster.length === 0) return;

        // Special classic Forest Slime spawn handling on Shadow Forest (Map 2)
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
        activeTrapContacts.clear();
        trapDamageCooldowns.clear();
        blockedEncounterKey = null;
        spawnEnemiesForCurrentMap();
        updateMapHeader();
    }

    // Smart Overworld Enemy AI (Patrol, Stalker Lunge, Ranged Kiter/Strafer, Territory Guardian)
    function moveEnemyWithSlide(enemy, vx, vy, deltaTime) {
        const nextX = clamp(enemy.x + vx * deltaTime, 26, width - 26);
        const nextY = clamp(enemy.y + vy * deltaTime, 26, height - 26);
        if (!world.collides(currentMapId, nextX, enemy.y, 12, false)) enemy.x = nextX;
        if (!world.collides(currentMapId, enemy.x, nextY, 12, false)) enemy.y = nextY;
    }

    function updateEnemies(deltaTime, time) {
        mapEnemies.forEach((enemy) => {
            if (enemy.isBoss) return;
            if (enemy.uid === blockedEncounterKey) {
                enemy.alerted = false;
                return;
            }

            const dx = player.x - enemy.x;
            const dy = player.y - enemy.y;
            const dist = Math.hypot(dx, dy) || 1;
            const ai = enemy.aiType || "patrol";

            if (ai === "stalker") {
                if (dist <= 255) {
                    enemy.alerted = true;
                    enemy.lungeTimer = (enemy.lungeTimer || 0) + deltaTime;
                    // Brief 0.28s wind-up pause then rapid lunge burst!
                    const cycle = enemy.lungeTimer % 1.45;
                    const speed = cycle < 0.28 ? 18 : (cycle < 0.95 ? 118 : 56);
                    if (dist > 20) {
                        moveEnemyWithSlide(enemy, (dx / dist) * speed, (dy / dist) * speed, deltaTime);
                    }
                } else {
                    enemy.alerted = false;
                    enemy.lungeTimer = 0;
                }
            } else if (ai === "ranged") {
                if (dist <= 240) {
                    enemy.alerted = true;
                    // Strafe/orbit around player while closing in rhythmically
                    const pulseApproach = Math.sin(time / 550 + enemy.phase) > -0.25 ? 1 : -0.35;
                    const perpX = (-dy / dist) * enemy.strafeDir;
                    const perpY = (dx / dist) * enemy.strafeDir;
                    const speed = 66;
                    const vx = ((dx / dist) * 0.72 * pulseApproach + perpX * 0.68) * speed;
                    const vy = ((dy / dist) * 0.72 * pulseApproach + perpY * 0.68) * speed;
                    if (dist > 20) moveEnemyWithSlide(enemy, vx, vy, deltaTime);
                } else {
                    enemy.alerted = false;
                }
            } else if (ai === "guardian") {
                const distFromHome = Math.hypot(player.x - enemy.homeX, player.y - enemy.homeY);
                if (distFromHome <= 215 || dist <= 155) {
                    enemy.alerted = true;
                    if (dist > 20) {
                        moveEnemyWithSlide(enemy, (dx / dist) * 58, (dy / dist) * 58, deltaTime);
                    }
                } else {
                    enemy.alerted = false;
                    const hdx = enemy.homeX - enemy.x;
                    const hdy = enemy.homeY - enemy.y;
                    const hdist = Math.hypot(hdx, hdy);
                    if (hdist > 6) {
                        moveEnemyWithSlide(enemy, (hdx / hdist) * 44, (hdy / hdist) * 44, deltaTime);
                    }
                }
            } else {
                // `patrol`: walks waypoints until player enters vision radius
                if (dist <= 185 && enemy.name !== "Forest Slime") {
                    enemy.alerted = true;
                    if (dist > 20) {
                        moveEnemyWithSlide(enemy, (dx / dist) * 68, (dy / dist) * 68, deltaTime);
                    }
                } else {
                    enemy.alerted = false;
                    const pts = enemy.patrol;
                    if (Array.isArray(pts) && pts.length > 1) {
                        const target = pts[enemy.patrolIdx % pts.length];
                        const pdx = target.x - enemy.x;
                        const pdy = target.y - enemy.y;
                        const pdist = Math.hypot(pdx, pdy);
                        if (pdist < 8) {
                            enemy.patrolIdx = (enemy.patrolIdx + 1) % pts.length;
                        } else {
                            moveEnemyWithSlide(enemy, (pdx / pdist) * 36, (pdy / pdist) * 36, deltaTime);
                        }
                    }
                }
            }
        });
    }

    function updatePlayer(deltaTime, time) {
        if (isBusy()) {
            player.moving = false;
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
            if (Math.abs(dx) > Math.abs(dy)) {
                player.facing = dx < 0 ? "left" : "right";
            } else if (dy !== 0) {
                player.facing = dy < 0 ? "up" : "down";
            }
            if (dx !== 0 && dy !== 0) {
                const len = Math.hypot(dx, dy);
                dx /= len;
                dy /= len;
            }
            const step = 195 * deltaTime;
            const nextX = player.x + dx * step;
            const nextY = player.y + dy * step;
            const prevX = player.x;
            const prevY = player.y;

            if (!world.collides(currentMapId, nextX, player.y, playerRadius)) player.x = nextX;
            if (!world.collides(currentMapId, player.x, nextY, playerRadius)) player.y = nextY;

            player.walkTime += deltaTime;
            if (player.x !== prevX || player.y !== prevY) markPositionDirty();
        }

        updateEnemies(deltaTime, time);
    }

    function getNearbyInteractable() {
        const layout = world.getMapLayout(currentMapId);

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

    function isPortalLocked(portal) {
        if (portal.gate === "dark_ruins") return !gameData.darkRuinsUnlocked;
        if (portal.gate === "ashen_citadel") return !gameData.ashenCitadelUnlocked;
        if (portal.gate === "astral_sanctum") return !gameData.astralUnlocked;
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

        if (near.kind === "npc") {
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
            interactionPrompt.innerHTML = "<span>Press</span> <kbd>E</kbd> <span>to attune Waystone (Heal &amp; Fast Travel)</span>";
        } else if (near.kind === "portal") {
            interactionPrompt.textContent = isPortalLocked(near.data)
                ? `Portal to ${near.data.targetMapName} is sealed—defeat the region boss first!`
                : `Walk into portal to enter ${near.data.targetMapName}`;
        }
        interactionPrompt.hidden = false;
    }

    function checkPortalTravel() {
        if (isBusy()) return;
        const layout = world.getMapLayout(currentMapId);
        for (const portal of layout.portals) {
            if (Math.hypot(player.x - portal.x, player.y - portal.y) <= 34) {
                if (!isPortalLocked(portal)) {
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

        if (touching) {
            void startBattle(touching);
        }
    }

    function triggerTrapFlash() {
        if (!trapFlash) return;
        trapFlash.classList.remove("is-active");
        void trapFlash.offsetWidth;
        trapFlash.classList.add("is-active");
    }

    function checkTrapContact() {
        if (mapTraps.length === 0 || isBusy()) return;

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

    async function transitionToMap(targetMapId, isFastTravel = false) {
        if (battleActive || battleStarting || transitioning) return;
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
            await new Promise((resolve) => window.setTimeout(resolve, 220));
        }

        try {
            if (pendingPositionSave) await pendingPositionSave;
            const payload = isFastTravel
                ? { action: "fast_travel", target_map_id: Number(targetMapId) }
                : { action: "travel", target_map_id: Number(targetMapId), x: Math.round(player.x), y: Math.round(player.y) };
            const result = await postGameAction(payload);
            if (audio) audio.play("portal");
            player.x = Number(result.map.x);
            player.y = Number(result.map.y);
            player.moving = false;
            positionRevision += 1;
            positionDirty = false;
            syncMapState(result.map);
            showSavedIndicator();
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
                addBtn("Browse Wares", () => openShop());
                addBtn("Open Forge", () => openForge());
            } else if (npc.role === "blacksmith") {
                addBtn("Open Blacksmith Forge", () => openForge());
            } else if (npc.role === "healer" || npc.role === "archivist" || npc.role === "elder") {
                addBtn("Restore Full HP", () => restAtSanctuary());
                if (currentMapId === 38) addBtn("Browse Apothecary", () => openShop());
                addBtn("World Atlas", () => openWorldMap());
            }
            addBtn("Quest Journal", () => openQuests());
        }
        if (dialogueBox) dialogueBox.hidden = false;
    }

    async function restAtSanctuary(openAtlasAfter = false) {
        try {
            const result = await postGameAction({ action: "rest_healer" });
            if (audio) audio.play("heal");
            if (result.player) updateHud(result.player);
            showTreasureToast(result.message);
            if (openAtlasAfter) openWorldMap();
        } catch (error) {
            showGameStatus(error.message);
        }
    }

    // Merchant Quartermaster Modal (No Duplicate Gear Buying!)
    function itemStatsText(item) {
        const parts = [];
        if (Number(item.hpRestore) > 0) parts.push(`Restores ${item.hpRestore} HP`);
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

        const items = gameData.shopItems.filter((item) =>
            shopFilter === "all" || item.type === shopFilter
        );

        items.forEach((item) => {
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
                badge.textContent = ownedItem.upgradeLevel > 0
                    ? `Owned (+${ownedItem.upgradeLevel})`
                    : "Owned";
                footer.append(price, badge);
            } else {
                const buy = document.createElement("button");
                buy.type = "button";
                buy.className = "item-action";
                buy.textContent = "Buy";
                buy.disabled = Number(currentPlayer.gold) < Number(item.price);
                buy.addEventListener("click", () => performInventoryAction(
                    { action: "buy_item", item_id: item.id },
                    buy
                ));
                footer.append(price, buy);
            }

            card.append(heading, desc, stats, footer);
            shopItemsElement.append(card);
        });
    }

    function openShop() {
        if (battleActive || battleStarting || transitioning) return;
        closeAllModals();
        shopOpen = true;
        if (shopOverlay) shopOverlay.hidden = false;
        renderShop();
    }

    // Blacksmith Upgrade Forge Modal (+1 to +10)
    function canForgeOnCurrentMap() {
        return currentMap.difficulty === "Safe" || [1, 29, 43].includes(currentMapId);
    }

    function renderForge() {
        if (!forgeItemsElement) return;
        forgeItemsElement.textContent = "";
        const goldLabel = document.getElementById("forge-gold");
        if (goldLabel) goldLabel.textContent = String(currentPlayer.gold);
        const intro = document.getElementById("forge-intro");
        const allowedHere = canForgeOnCurrentMap();
        if (intro) {
            intro.textContent = allowedHere
                ? "Temper your owned weapons, shields, armor, and relics up to +10. Upgrades +1 to +3 require Gold; +4 to +10 infuse monster materials."
                : "Forging requires an anvil or sanctuary! Travel to Emerald Village, Mirage Oasis, Foundry Floor, or any Safe Haven to temper gear.";
        }

        const equipItems = inventoryItems.filter((item) =>
            ["weapon", "shield", "armor", "relic"].includes(item.type)
        );

        if (equipItems.length === 0) {
            const empty = document.createElement("p");
            empty.className = "inventory-empty";
            empty.textContent = "You do not own any weapons, shields, armor, or relics yet. Visit the Merchant first!";
            forgeItemsElement.append(empty);
            return;
        }

        equipItems.forEach((item) => {
            const card = document.createElement("article");
            card.className = "item-card";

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
            currentStats.textContent = `Current: ${itemStatsText(item)}`;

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
                reqLine.textContent = `Next (+${up.nextLevel}): ${nextParts.join(" · ")} | Cost: ${up.goldCost}g${matText}`;

                const costLabel = document.createElement("strong");
                costLabel.textContent = `${up.goldCost} Gold`;

                const hasGold = Number(currentPlayer.gold) >= Number(up.goldCost);
                const hasMat = !up.materialId || Number(up.ownedMaterialQty) >= Number(up.materialQty);

                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "item-action";
                btn.textContent = `Forge +${up.nextLevel}`;
                btn.disabled = !allowedHere || !hasGold || !hasMat;
                btn.addEventListener("click", () => performInventoryAction(
                    { action: "upgrade_item", item_id: item.id },
                    btn
                ));
                footer.append(costLabel, btn);
            }

            card.append(heading, currentStats, reqLine, footer);
            forgeItemsElement.append(card);
        });
    }

    function openForge() {
        if (battleActive || battleStarting || transitioning) return;
        closeAllModals();
        forgeOpen = true;
        if (forgeOverlay) forgeOverlay.hidden = false;
        renderForge();
    }

    // Inventory Modal
    function renderInventory() {
        if (!inventoryItemsElement) return;
        inventoryItemsElement.textContent = "";
        const statsLine = document.getElementById("inventory-stat-line");
        if (statsLine) {
            const atkBonus = Math.max(0, Number(currentPlayer.attack) - Number(currentPlayer.baseAttack));
            const defBonus = Math.max(0, Number(currentPlayer.defence) - Number(currentPlayer.baseDefence));
            const hpBonus = Math.max(0, Number(currentPlayer.maxHp) - Number(currentPlayer.baseMaxHp || currentPlayer.maxHp));
            statsLine.textContent =
                `Attack ${currentPlayer.attack} (${currentPlayer.baseAttack} + ${atkBonus} gear) · ` +
                `Defence ${currentPlayer.defence} (${currentPlayer.baseDefence} + ${defBonus} gear) · ` +
                `Max HP ${currentPlayer.maxHp}${hpBonus > 0 ? ` (+${hpBonus} gear)` : ""}`;
        }

        if (inventoryItems.length === 0) {
            const empty = document.createElement("p");
            empty.className = "inventory-empty";
            empty.textContent = "Your pack is empty. Visit a Quartermaster for supplies.";
            inventoryItemsElement.append(empty);
            return;
        }

        inventoryItems.forEach((item) => {
            const card = document.createElement("article");
            card.className = "item-card";
            const heading = document.createElement("div");
            heading.className = "inventory-item-heading";
            const title = document.createElement("h3");
            title.textContent = item.displayName || item.name;
            const qty = document.createElement("span");
            qty.className = "item-quantity";
            qty.textContent = ["weapon", "shield", "armor", "relic"].includes(item.type)
                ? item.type.toUpperCase()
                : `× ${item.quantity}`;
            heading.append(title, qty);

            const desc = document.createElement("p");
            desc.textContent = item.description || itemStatsText(item);
            const stats = document.createElement("span");
            stats.className = "item-card-stats";
            stats.textContent = itemStatsText(item) || "Crafting / Forge Material";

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
                use.disabled = Number(currentPlayer.hp) >= Number(currentPlayer.maxHp);
                use.addEventListener("click", () => performInventoryAction(
                    { action: "use_inventory_item", item_id: item.id },
                    use
                ));
                footer.append(use);
            } else if (["weapon", "shield", "armor", "relic"].includes(item.type)) {
                const equip = document.createElement("button");
                equip.type = "button";
                equip.className = "item-action";
                equip.textContent = item.isEquipped ? "Unequip" : "Equip";
                equip.addEventListener("click", () => performInventoryAction(
                    { action: "equip_item", item_id: item.id, equip: !item.isEquipped },
                    equip
                ));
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

    // World Atlas & Waystone Fast Travel Modal
    function openWorldMap() {
        if (battleActive || battleStarting || transitioning) return;
        closeAllModals();
        worldmapOpen = true;
        const container = document.getElementById("atlas-regions");
        const summary = document.getElementById("worldmap-summary");
        if (summary) {
            summary.textContent = `Discovered ${discoveredMapIds.size} of ${gameData.worldMaps.length} maps across 9 Regions. Click Teleport on any discovered Waystone (✦) to fast-travel instantly.`;
        }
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
                    pill.className = "atlas-pill" +
                        (mId === currentMapId ? " is-current" : "") +
                        (!discovered ? " is-undiscovered" : "");

                    const label = document.createElement("span");
                    label.textContent = discovered
                        ? `${m.hasWaystone ? "✦ " : ""}${m.name} (Lv.${m.level})`
                        : `??? (Lv.${m.level})`;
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
                card.className = "quest-card" +
                    (q.status === "completed" ? " is-completed" : "") +
                    (q.status === "locked" ? " is-locked" : "");

                const head = document.createElement("div");
                head.className = "quest-card-header";
                const title = document.createElement("strong");
                title.textContent = `${q.id}. ${q.title}`;
                const status = document.createElement("span");
                status.className = "item-quantity";
                status.textContent = q.status === "completed"
                    ? "✓ Completed"
                    : q.status === "active"
                        ? `Active (${q.progress}/${q.targetCount})`
                        : "Locked";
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

    // Ancient Puzzle Altar Modal (Sequence, Lights-Out Braziers, Riddle Obelisks)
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
                const result = await postGameAction({
                    action: "solve_puzzle",
                    puzzle_key: puzzle.key,
                    attempt
                });
                if (audio) audio.play("puzzle");
                solvedPuzzles.add(puzzle.key);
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
                    if (state.every(Boolean)) {
                        void submitAttempt(state);
                    }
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
            showTreasureToast(result.message);
        } catch (error) {
            showGameStatus(error.message);
        } finally {
            chestOpening = false;
        }
    }

    // Tactical Turn-Based Combat
    function updateIntentBadge(intent) {
        if (!battleIntentBadge) return;
        if (intent === "charging") {
            battleIntentBadge.textContent = "⚡ Enemy Winding Up Heavy Blow — Use DEFEND to Parry!";
            battleIntentBadge.hidden = false;
        } else if (intent === "guarding") {
            battleIntentBadge.textContent = "🛡 Enemy Guard Raised — Use POWER STRIKE to Shatter!";
            battleIntentBadge.hidden = false;
        } else {
            battleIntentBadge.hidden = true;
        }
    }

    async function startBattle(enemy) {
        if (isBusy()) return;
        battleStarting = true;
        keys.clear();
        showGameStatus("");

        try {
            const result = await postGameAction({
                action: "start_battle",
                monster_id: Number(enemy.id),
                slime_index: enemy.slimeIndex ?? -1,
                spawn_slot: enemy.uid,
                x: Math.round(player.x),
                y: Math.round(player.y)
            });
            activeEncounter = enemy;
            battleMonster = {
                ...enemy,
                ...result.monster,
                hp: Number(result.monster.hp),
                maxHp: Number(result.monster.maxHp),
                intent: result.monster.intent || "normal"
            };
            powerStrikeCooldown = Number(result.powerStrikeCooldown || 0);
            battleActive = true;
            battleFinished = false;
            updateHud(result.player);
            if (result.quests) questChain = result.quests;
            updateQuestUI(result.quest);

            if (battleOverlay) battleOverlay.hidden = false;
            const battleTitle = document.getElementById("battle-title");
            if (battleTitle) battleTitle.textContent = `${battleMonster.name} engages!`;
            if (battleLog) battleLog.textContent = `Tactical encounter (${enemy.aiType || "patrol"} AI). Choose your move.`;
            if (runButton) runButton.textContent = "Run";
            updateIntentBadge(battleMonster.intent);
            updateBattleUI();
            setBattleButtonsDisabled(false);
        } catch (error) {
            blockedEncounterKey = enemy.uid;
            showGameStatus(error.message);
        } finally {
            battleStarting = false;
        }
    }

    function setBattleButtonsDisabled(disabled) {
        if (attackButton) attackButton.disabled = disabled;
        if (defendButton) defendButton.disabled = disabled || battleFinished;
        if (potionButton) potionButton.disabled = disabled || potionCount <= 0;
        if (powerStrikeButton) {
            powerStrikeButton.textContent = powerStrikeCooldown > 0
                ? `Power (${powerStrikeCooldown})`
                : "Power Strike";
            powerStrikeButton.disabled = disabled || powerStrikeCooldown > 0 || battleFinished;
        }
        if (runButton) runButton.disabled = disabled;
    }

    function updateBattleUI() {
        if (!battleActive || !battleMonster) return;
        const playerName = document.getElementById("battle-player-name");
        const playerHpText = document.getElementById("battle-player-hp-text");
        const playerHpBar = document.getElementById("battle-player-hp-bar");
        const monsterName = document.getElementById("battle-monster-name");
        const monsterHpText = document.getElementById("battle-monster-hp-text");
        const monsterHpBar = document.getElementById("battle-monster-hp-bar");
        const potionLabel = document.getElementById("battle-potion-count");

        const pMax = Math.max(1, Number(currentPlayer.maxHp));
        const mMax = Math.max(1, Number(battleMonster.maxHp));
        const pHp = clamp(Number(currentPlayer.hp), 0, pMax);
        const mHp = clamp(Number(battleMonster.hp), 0, mMax);

        if (playerName) playerName.textContent = currentPlayer.name;
        if (playerHpText) playerHpText.textContent = `${pHp} / ${pMax} HP`;
        if (playerHpBar) playerHpBar.style.width = `${Math.round((pHp / pMax) * 100)}%`;
        if (monsterName) monsterName.textContent = battleMonster.name;
        if (monsterHpText) monsterHpText.textContent = `${mHp} / ${mMax} HP`;
        if (monsterHpBar) monsterHpBar.style.width = `${Math.round((mHp / mMax) * 100)}%`;
        if (potionLabel) potionLabel.textContent = `(${potionCount})`;
        updateIntentBadge(battleMonster.intent);
        setBattleButtonsDisabled(battleActionPending || battleFinished);
        if (battleFinished && runButton) runButton.disabled = false;
    }

    function showFloatingFeedback(elementId, text) {
        const el = document.getElementById(elementId);
        if (!el) return;
        el.textContent = text;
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

    async function performBattleAction(action) {
        if (!battleActive || battleStarting || battleActionPending || battleFinished) {
            if (battleFinished && action === "run") closeBattle();
            return;
        }
        battleActionPending = true;
        setBattleButtonsDisabled(true);

        try {
            const result = await postGameAction({ action });
            if (result.powerStrikeCooldown !== undefined) {
                powerStrikeCooldown = Math.max(0, Number(result.powerStrikeCooldown));
            }
            if (result.quests) questChain = result.quests;
            updateHud(result.player);
            updateQuestUI(result.quest);
            if (Array.isArray(result.inventory)) inventoryItems = result.inventory;
            if (battleLog) battleLog.textContent = result.message;

            if (Number(result.damage) > 0) {
                showFloatingFeedback("monster-damage-float", `-${result.damage}`);
                shakeCombatant("monster-combatant");
            }
            if (Number(result.healing) > 0) {
                showFloatingFeedback("player-heal-float", `+${result.healing} HP`);
            }
            if (Number(result.monsterDamage) > 0) {
                showFloatingFeedback("player-damage-float", `-${result.monsterDamage}`);
                shakeCombatant("player-combatant");
            }

            if (audio) {
                if (action === "power_strike") audio.play("power");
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
                }
                updateBattleUI();
            } else if (result.result === "victory") {
                battleActionPending = false;
                battleMonster.hp = 0;
                battleMonster.intent = "normal";

                if (activeEncounter) {
                    mapEnemies = mapEnemies.filter((e) => e.uid !== activeEncounter.uid);
                    if (activeEncounter.isBoss) {
                        defeatedBossIds.add(Number(activeEncounter.id));
                    }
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
                if (result.finalBoss && result.victoryStats) {
                    closeBattle();
                    showVictoryScreen(result.victoryStats);
                    return;
                }
                battleFinished = true;
                if (runButton) runButton.textContent = "Continue";
                updateBattleUI();
            } else if (result.result === "run") {
                battleActionPending = false;
                if (activeEncounter) {
                    const safePos = world.findSafeRetreatPosition(
                        currentMapId,
                        player.x,
                        player.y,
                        activeEncounter.x,
                        activeEncounter.y,
                        playerRadius
                    );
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
        battleStarting = false;
        battleActionPending = false;
        battleFinished = false;
        powerStrikeCooldown = 0;
        activeEncounter = null;
        battleMonster = null;
        if (battleOverlay) battleOverlay.hidden = true;
        if (runButton) runButton.textContent = "Run";
        keys.clear();
    }

    // HUD, Toasts, and Background Position Saves
    function updateHud(playerState) {
        if (!playerState) return;
        currentPlayer = { ...currentPlayer, ...playerState };
        potionCount = Number(playerState.potions ?? potionCount);

        const maxHp = Math.max(1, Number(currentPlayer.maxHp));
        const hp = clamp(Number(currentPlayer.hp), 0, maxHp);
        const hpText = document.getElementById("hud-hp-text");
        const hpMeter = document.getElementById("hud-hp-meter");
        const hpBar = document.getElementById("hud-hp-bar");
        const xpLabel = document.getElementById("hud-xp");
        const goldLabel = document.getElementById("hud-gold");
        const levelLabel = document.getElementById("hud-level");

        if (hpText) hpText.textContent = `${hp} / ${maxHp}`;
        if (hpMeter) {
            hpMeter.setAttribute("aria-valuenow", String(hp));
            hpMeter.setAttribute("aria-valuemax", String(maxHp));
        }
        if (hpBar) hpBar.style.width = `${Math.round((hp / maxHp) * 100)}%`;
        if (xpLabel) xpLabel.textContent = String(currentPlayer.xp);
        if (goldLabel) goldLabel.textContent = String(currentPlayer.gold);
        if (levelLabel) levelLabel.textContent = `Level ${currentPlayer.level}`;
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
                ? "All regional objectives complete! Explore the 54 realms."
                : `${questState.description || questState.title} (${progress}/${target})`;
        }
        if (questTracker) questTracker.classList.toggle("is-complete", complete);
    }

    function updateMapHeader() {
        const label = `${currentMap.name} — Lv.${currentMap.level} (${currentMap.difficulty})`;
        if (locationTitle) locationTitle.textContent = label;
        if (regionLabel) {
            regionLabel.textContent = `${currentMap.region} · ${discoveredMapIds.size}/${gameData.worldMaps.length} Realms Discovered`;
        }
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
        levelUpToast.textContent = `LEVEL UP! Level ${level}`;
        levelUpToast.hidden = false;
        levelUpToast.classList.remove("is-visible");
        void levelUpToast.offsetWidth;
        levelUpToast.classList.add("is-visible");
        levelUpTimeout = window.setTimeout(() => {
            levelUpToast.classList.remove("is-visible");
            levelUpToast.hidden = true;
        }, 2600);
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
        }, 3300);
    }

    function showVictoryScreen(stats) {
        if (!victoryOverlay || !stats) return;
        const level = document.getElementById("final-level");
        const gold = document.getElementById("final-gold");
        const monsters = document.getElementById("final-monsters");
        if (level) level.textContent = String(stats.level);
        if (gold) gold.textContent = String(stats.gold);
        if (monsters) monsters.textContent = String(stats.monstersDefeated);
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
        const x = Math.round(player.x);
        const y = Math.round(player.y);

        pendingPositionSave = postGameAction({
            action: "save_position",
            map_id: mapId,
            x,
            y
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

    function updateSoundToggle() {
        if (!soundToggle) return;
        const available = audio && audio.isAvailable();
        soundToggle.disabled = !available;
        soundToggle.textContent = available && audio.isMuted() ? "Unmute" : "Mute";
        soundToggle.setAttribute("aria-pressed", String(Boolean(available && audio.isMuted())));
    }

    function toggleSound() {
        if (!audio || !audio.isAvailable()) return;
        audio.unlock();
        audio.setMuted(!audio.isMuted());
        updateSoundToggle();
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
            openedTreasures,
            solvedPuzzles,
            darkRuinsUnlocked: gameData.darkRuinsUnlocked,
            ashenCitadelUnlocked: gameData.ashenCitadelUnlocked,
            astralUnlocked: gameData.astralUnlocked
        });
        renderer.drawPlayer(time, player, currentPlayer.name);

        if (coordinateLabel) {
            coordinateLabel.textContent = `X ${Math.round(player.x)} · Y ${Math.round(player.y)}`;
        }
        updateInteractionPrompt();
        checkPortalTravel();
        checkMonsterEncounter();
        checkTrapContact();

        window.requestAnimationFrame(frame);
    }

    // Input & Button Bindings
    window.addEventListener("keydown", (event) => {
        const key = event.key.toLowerCase();

        if (key === "m") {
            event.preventDefault();
            toggleSound();
            return;
        }
        if (key === "tab") {
            event.preventDefault();
            if (worldmapOpen) closeAllModals();
            else openWorldMap();
            return;
        }
        if (key === "f") {
            event.preventDefault();
            if (forgeOpen) closeAllModals();
            else openForge();
            return;
        }
        if (key === "q") {
            event.preventDefault();
            if (questsOpen) closeAllModals();
            else openQuests();
            return;
        }
        if (key === "i") {
            event.preventDefault();
            if (inventoryOpen) closeAllModals();
            else openInventory();
            return;
        }
        if (key === "escape") {
            event.preventDefault();
            if (victoryOpen) {
                victoryOpen = false;
                if (victoryOverlay) victoryOverlay.hidden = true;
            } else if (battleActive && !battleActionPending) {
                void performBattleAction("run");
            } else if (isAnyModalOpen()) {
                closeAllModals();
            }
            keys.clear();
            return;
        }
        if (key === "e") {
            event.preventDefault();
            if (battleActive || battleStarting || transitioning || chestOpening || trapDamagePending) return;
            if (isAnyModalOpen()) {
                closeAllModals();
                return;
            }
            const near = getNearbyInteractable();
            if (!near) return;
            if (near.kind === "npc") openNpcDialogue(near.data);
            else if (near.kind === "chest") void openTreasureChest(near.data);
            else if (near.kind === "puzzle") openPuzzle(near.data);
            else if (near.kind === "boss") void startBattle(near.data);
            else if (near.kind === "waystone") void restAtSanctuary(true);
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

    if (dialogueClose) dialogueClose.addEventListener("click", closeAllModals);
    document.getElementById("shop-close")?.addEventListener("click", closeAllModals);
    document.getElementById("shop-open-forge")?.addEventListener("click", openForge);
    document.getElementById("forge-close")?.addEventListener("click", closeAllModals);
    document.getElementById("inventory-close")?.addEventListener("click", closeAllModals);
    document.getElementById("worldmap-close")?.addEventListener("click", closeAllModals);
    document.getElementById("quests-close")?.addEventListener("click", closeAllModals);
    document.getElementById("puzzle-close")?.addEventListener("click", closeAllModals);

    document.getElementById("worldmap-toggle")?.addEventListener("click", () => (worldmapOpen ? closeAllModals() : openWorldMap()));
    document.getElementById("quests-toggle")?.addEventListener("click", () => (questsOpen ? closeAllModals() : openQuests()));
    document.getElementById("forge-toggle")?.addEventListener("click", () => (forgeOpen ? closeAllModals() : openForge()));
    document.getElementById("inventory-toggle")?.addEventListener("click", () => (inventoryOpen ? closeAllModals() : openInventory()));
    document.getElementById("continue-exploring")?.addEventListener("click", () => {
        victoryOpen = false;
        if (victoryOverlay) victoryOverlay.hidden = true;
    });

    document.querySelectorAll("#shop-filter-tabs .filter-tab").forEach((tab) => {
        tab.addEventListener("click", () => {
            document.querySelectorAll("#shop-filter-tabs .filter-tab").forEach((t) => t.classList.remove("is-active"));
            tab.classList.add("is-active");
            shopFilter = tab.getAttribute("data-filter") || "all";
            renderShop();
        });
    });

    if (soundToggle && audio) soundToggle.addEventListener("click", toggleSound);
    if (audio) {
        window.addEventListener("realm-audio-unavailable", updateSoundToggle);
        window.addEventListener("pointerdown", () => audio.unlock(), { once: true });
        window.addEventListener("keydown", () => audio.unlock(), { once: true });
    }

    if (attackButton) attackButton.addEventListener("click", () => performBattleAction("attack"));
    if (powerStrikeButton) powerStrikeButton.addEventListener("click", () => performBattleAction("power_strike"));
    if (defendButton) defendButton.addEventListener("click", () => performBattleAction("defend"));
    if (potionButton) potionButton.addEventListener("click", () => performBattleAction("use_potion"));
    if (runButton) runButton.addEventListener("click", () => performBattleAction("run"));

    updateSoundToggle();
    updateHud(currentPlayer);
    updateQuestUI(questState);
    syncMapState();
    if (positionDirty) schedulePositionSave();

    if (gameData.activeBattle) {
        const ab = gameData.activeBattle;
        activeEncounter = mapEnemies.find((e) => Number(e.id) === Number(ab.monsterId)) || null;
        battleMonster = {
            id: Number(ab.monsterId),
            name: ab.monsterName || "Monster",
            hp: Number(ab.monsterHp),
            maxHp: Number(ab.monsterMaxHp || ab.monsterHp),
            intent: ab.intent || "normal"
        };
        battleActive = true;
        battleFinished = false;
        if (battleOverlay) battleOverlay.hidden = false;
        updateBattleUI();
    }

    window.requestAnimationFrame(frame);
})();

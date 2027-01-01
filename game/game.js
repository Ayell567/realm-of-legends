(() => {
    "use strict";

    const canvas = document.getElementById("game-canvas");
    const coordinateLabel = document.getElementById("world-coordinate");
    const gameDataElement = document.getElementById("game-data");
    const interactionPrompt = document.getElementById("interaction-prompt");
    const dialogueBox = document.getElementById("elder-dialogue");
    const dialogueClose = document.getElementById("dialogue-close");
    const locationTitle = document.getElementById("world-title");
    const questCounter = document.getElementById("quest-counter");
    const questTracker = document.getElementById("quest-tracker");
    const gameStatus = document.getElementById("game-status");
    const battleOverlay = document.getElementById("battle-overlay");
    const battleLog = document.getElementById("battle-log");
    const attackButton = document.getElementById("battle-attack");
    const powerStrikeButton = document.getElementById("battle-power");
    const potionButton = document.getElementById("battle-potion");
    const runButton = document.getElementById("battle-run");
    const soundToggle = document.getElementById("sound-toggle");
    const levelUpToast = document.getElementById("level-up-toast");
    const shopOverlay = document.getElementById("shop-overlay");
    const shopItemsElement = document.getElementById("shop-items");
    const inventoryOverlay = document.getElementById("inventory-overlay");
    const inventoryItemsElement = document.getElementById("inventory-items");
    const inventoryToggle = document.getElementById("inventory-toggle");

    if (!canvas || !gameDataElement) {
        return;
    }

    const context = canvas.getContext("2d");
    if (!context) {
        return;
    }

    const gameData = JSON.parse(gameDataElement.textContent);
    const audio = window.realmOfLegendsAudio || null;
    const width = canvas.width;
    const height = canvas.height;
    const tileSize = 40;
    const defaultVillageSpawn =
        Number(gameData.map.id) === 1 && gameData.player.x === 120 && gameData.player.y === 120;
    const initialPosition = defaultVillageSpawn
        ? { x: 400, y: 320 }
        : gameData.player;
    const player = {
        x: clamp(initialPosition.x, 16, width - 16),
        y: clamp(initialPosition.y, 16, height - 16),
        facing: "down",
        moving: false,
        walkTime: 0
    };
    const keys = new Set();
    const villageTrees = [
        [62, 67], [190, 65], [710, 67], [748, 118],
        [62, 265], [738, 310], [105, 535], [700, 525],
        [650, 480], [160, 465]
    ];
    const forestTrees = [
        [75, 70], [150, 85], [225, 65], [350, 70], [500, 75], [690, 65], [765, 110],
        [80, 175], [190, 190], [340, 165], [550, 165], [735, 200],
        [90, 440], [180, 500], [290, 530], [390, 500], [520, 520], [680, 500], [760, 430],
        [110, 360], [250, 410], [560, 420], [720, 350], [300, 105], [640, 130],
        [130, 255], [690, 270]
    ];
    const pond = { x: 555, y: 380, width: 148, height: 96 };
    const house = { x: 320, y: 110, width: 164, height: 130 };
    const elder = { x: 448, y: 270 };
    const merchant = { x: 150, y: 330 };
    const forestExit = { x: 30, y: 300 };
    const villageExit = { x: 770, y: 300 };
    const goblinSpawn = { x: 335, y: 465 };
    const slimeSpawnPoints = [
        { x: 280, y: 260 },
        { x: 445, y: 390 },
        { x: 625, y: 250 }
    ];
    const playerRadius = 10;
    let currentMapId = Number(gameData.map.id);
    let currentMapName = gameData.map.name;
    let currentPlayer = { ...gameData.player };
    let questState = { ...gameData.quest };
    let potionCount = Number(gameData.potion.quantity);
    let inventoryItems = [...gameData.inventory];
    let powerStrikeCooldown = Number(gameData.activeBattle?.powerStrikeCooldown || 0);
    let slimes = [];
    let goblin = null;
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
    let inventoryOpen = false;
    let previousTime = 0;
    let levelUpTimeout = null;

    function clamp(value, min, max) {
        return Math.max(min, Math.min(max, value));
    }

    function initializeSlimes() {
        const remaining = Math.max(0, Number(questState.targetCount) - Number(questState.progress));
        slimes = slimeSpawnPoints.slice(0, remaining).map((point, index) => ({
            id: Number(questState.progress) + index,
            x: point.x,
            y: point.y,
            phase: index * 1.7
        }));
    }

    function initializeGoblin() {
        goblin = currentMapId === 2 && !gameData.goblinDefeated
            ? { ...gameData.goblin, ...goblinSpawn, type: "goblin" }
            : null;
    }

    function drawWorld(time) {
        const inForest = currentMapId === 2;
        context.fillStyle = inForest ? "#263e32" : "#52794a";
        context.fillRect(0, 0, width, height);

        const villageTiles = ["#5d8452", "#567d4d", "#5a814f", "#52794a"];
        const forestTiles = ["#304a37", "#35513a", "#294432", "#38543a"];
        const tiles = inForest ? forestTiles : villageTiles;

        for (let row = 0; row < height / tileSize; row += 1) {
            for (let column = 0; column < width / tileSize; column += 1) {
                const variation = (column * 17 + row * 31) % tiles.length;
                context.fillStyle = tiles[variation];
                context.fillRect(column * tileSize, row * tileSize, tileSize, tileSize);

                if ((column * 7 + row * 13) % (inForest ? 3 : 4) === 0) {
                    context.fillStyle = inForest
                        ? "rgba(151, 177, 101, 0.15)"
                        : "rgba(207, 209, 128, 0.2)";
                    context.fillRect(column * tileSize + 8, row * tileSize + 12, 3, 3);
                    context.fillRect(column * tileSize + 27, row * tileSize + 29, 2, 2);
                }
            }
        }

        if (inForest) {
            drawForestPath();
            forestTrees.forEach(([x, y]) => drawTree(x, y, true));
            drawPortal(forestExit.x, forestExit.y, "left", "Emerald Village", time);
            slimes.forEach((slime) => drawSlime(slime, time));
            if (goblin) drawGoblin(goblin, time);
        } else {
            drawVillagePath();
            drawPond();
            drawHouse();
            villageTrees.forEach(([x, y]) => drawTree(x, y, false));
            drawVillageElder(time);
            drawMerchant(time);
            drawPortal(villageExit.x, villageExit.y, "right", "Shadow Forest", time);
        }
    }

    function drawVillagePath() {
        context.save();
        context.lineCap = "round";
        context.lineJoin = "round";

        context.beginPath();
        context.moveTo(-20, 340);
        context.bezierCurveTo(170, 330, 205, 425, 365, 410);
        context.bezierCurveTo(505, 397, 565, 295, 820, 300);
        strokeDirtPath(86, 72);

        context.beginPath();
        context.moveTo(395, 406);
        context.bezierCurveTo(385, 500, 400, 545, 410, 625);
        strokeDirtPath(76, 62);

        context.beginPath();
        context.moveTo(400, 220);
        context.lineTo(400, 345);
        strokeDirtPath(55, 43);
        context.restore();

        drawPathSpeckles(340);
    }

    function drawForestPath() {
        context.save();
        context.lineCap = "round";
        context.lineJoin = "round";

        context.beginPath();
        context.moveTo(-20, 300);
        context.bezierCurveTo(150, 285, 245, 320, 365, 320);
        context.bezierCurveTo(520, 320, 620, 275, 820, 290);
        strokeDirtPath(82, 66, "#6e5940", "#97805a");

        context.beginPath();
        context.moveTo(355, 317);
        context.bezierCurveTo(330, 400, 360, 500, 330, 620);
        strokeDirtPath(62, 48, "#6e5940", "#97805a");
        context.restore();

        drawPathSpeckles(300);
    }

    function strokeDirtPath(outerWidth, innerWidth, outerColor = "#806743", innerColor = "#b69a6a") {
        context.lineWidth = outerWidth;
        context.strokeStyle = outerColor;
        context.stroke();
        context.lineWidth = innerWidth;
        context.strokeStyle = innerColor;
        context.stroke();
    }

    function drawPathSpeckles(centerY) {
        context.fillStyle = "rgba(65, 50, 33, 0.32)";
        for (let index = 0; index < 36; index += 1) {
            const x = (index * 97 + 29) % width;
            const y = (index * 53 + centerY) % height;
            if (isOnPath(x, y)) {
                context.fillRect(x, y, 3, 2);
            }
        }
    }

    function isOnPath(x, y) {
        if (currentMapId === 1) {
            return (
                Math.abs(y - (340 + Math.sin(x / 95) * 39)) < 28 ||
                (x > 366 && x < 432 && y > 390) ||
                (x > 373 && x < 427 && y > 220 && y < 340)
            );
        }
        return Math.abs(y - (300 + Math.sin(x / 150) * 12)) < 32 ||
            (x > 300 && x < 390 && y > 310);
    }

    function drawPond() {
        context.save();
        context.shadowColor = "rgba(27, 52, 47, 0.28)";
        context.shadowBlur = 12;
        context.fillStyle = "#384c3c";
        roundedRect(pond.x, pond.y, pond.width, pond.height, 34);
        context.fill();
        context.shadowBlur = 0;
        context.fillStyle = "#477f83";
        roundedRect(pond.x + 7, pond.y + 7, pond.width - 14, pond.height - 14, 30);
        context.fill();

        context.strokeStyle = "rgba(191, 211, 172, 0.32)";
        context.lineWidth = 2;
        context.beginPath();
        context.moveTo(pond.x + 34, pond.y + 35);
        context.quadraticCurveTo(pond.x + 56, pond.y + 27, pond.x + 76, pond.y + 35);
        context.moveTo(pond.x + 84, pond.y + 64);
        context.quadraticCurveTo(pond.x + 106, pond.y + 56, pond.x + 127, pond.y + 64);
        context.stroke();
        context.restore();
    }

    function drawHouse() {
        context.save();
        context.fillStyle = "rgba(31, 40, 31, 0.26)";
        context.fillRect(house.x + 8, house.y + 48, house.width, house.height - 34);
        context.fillStyle = "#c7ae7b";
        context.fillRect(house.x + 12, house.y + 53, house.width - 24, house.height - 62);

        context.fillStyle = "#523c31";
        context.beginPath();
        context.moveTo(house.x - 8, house.y + 58);
        context.lineTo(house.x + house.width / 2, house.y);
        context.lineTo(house.x + house.width + 8, house.y + 58);
        context.closePath();
        context.fill();
        context.fillStyle = "#785344";
        context.beginPath();
        context.moveTo(house.x + 10, house.y + 56);
        context.lineTo(house.x + house.width / 2, house.y + 13);
        context.lineTo(house.x + house.width - 10, house.y + 56);
        context.closePath();
        context.fill();

        context.fillStyle = "#49392d";
        context.fillRect(house.x + 70, house.y + 93, 30, 58);
        context.fillStyle = "#d7c58e";
        context.fillRect(house.x + 34, house.y + 76, 24, 24);
        context.fillRect(house.x + 106, house.y + 76, 24, 24);
        context.fillStyle = "#526c61";
        context.fillRect(house.x + 38, house.y + 80, 16, 16);
        context.fillRect(house.x + 110, house.y + 80, 16, 16);
        context.restore();
    }

    function drawTree(x, y, inForest) {
        context.save();
        context.fillStyle = "rgba(15, 26, 19, 0.34)";
        context.beginPath();
        context.ellipse(x + 3, y + 27, 22, 11, 0, 0, Math.PI * 2);
        context.fill();

        context.fillStyle = inForest ? "#4e4233" : "#594536";
        context.fillRect(x - 5, y + 1, 10, 29);
        context.fillStyle = inForest ? "#172d24" : "#324d39";
        context.beginPath();
        context.arc(x, y - 8, 24, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = inForest ? "#254333" : "#416343";
        context.beginPath();
        context.arc(x - 8, y - 14, 17, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = inForest ? "#36543a" : "#54764a";
        context.beginPath();
        context.arc(x + 7, y - 19, 12, 0, Math.PI * 2);
        context.fill();
        context.restore();
    }

    function drawVillageElder(time) {
        const bob = Math.sin(time / 520) * 1.5;
        const x = elder.x;
        const y = elder.y + bob;

        context.save();
        context.fillStyle = "rgba(24, 36, 28, 0.34)";
        context.beginPath();
        context.ellipse(x, elder.y + 11, 13, 6, 0, 0, Math.PI * 2);
        context.fill();

        context.fillStyle = "#66513b";
        context.beginPath();
        context.moveTo(x - 11, y + 13);
        context.lineTo(x - 8, y - 1);
        context.lineTo(x + 8, y - 1);
        context.lineTo(x + 12, y + 13);
        context.closePath();
        context.fill();

        context.fillStyle = "#d0b78a";
        context.beginPath();
        context.arc(x, y - 8, 7, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = "#c3c0ad";
        context.beginPath();
        context.arc(x, y - 12, 7, Math.PI, Math.PI * 2);
        context.fill();
        context.beginPath();
        context.moveTo(x - 4, y - 5);
        context.lineTo(x, y + 1);
        context.lineTo(x + 4, y - 5);
        context.closePath();
        context.fill();

        context.strokeStyle = "#806743";
        context.lineWidth = 3;
        context.beginPath();
        context.moveTo(x + 12, y - 1);
        context.lineTo(x + 14, y + 14);
        context.stroke();

        const iconY = y - 37 + Math.sin(time / 300) * 2;
        context.fillStyle = "rgba(37, 44, 33, 0.92)";
        context.beginPath();
        context.arc(x, iconY, 11, 0, Math.PI * 2);
        context.fill();
        context.strokeStyle = "#d9b45c";
        context.lineWidth = 1.5;
        context.stroke();
        context.fillStyle = "#f0cf70";
        context.font = "bold 16px Georgia, serif";
        context.textAlign = "center";
        context.textBaseline = "middle";
        context.fillText("!", x, iconY + 1);
        context.restore();
    }

    function drawMerchant(time) {
        const bob = Math.sin(time / 620) * 1;
        const x = merchant.x;
        const y = merchant.y + bob;

        context.save();
        context.fillStyle = "rgba(24, 36, 28, 0.34)";
        context.beginPath();
        context.ellipse(x, merchant.y + 10, 14, 6, 0, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = "#415c59";
        context.beginPath();
        context.moveTo(x - 12, y + 11);
        context.lineTo(x - 9, y - 4);
        context.lineTo(x + 9, y - 4);
        context.lineTo(x + 12, y + 11);
        context.closePath();
        context.fill();
        context.fillStyle = "#b99860";
        context.fillRect(x - 7, y + 1, 14, 10);
        context.fillStyle = "#d0ae78";
        context.beginPath();
        context.arc(x, y - 10, 7, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = "#463c2f";
        context.beginPath();
        context.ellipse(x, y - 15, 11, 4, 0, Math.PI, Math.PI * 2);
        context.fill();
        context.fillRect(x - 8, y - 18, 16, 4);
        context.fillStyle = "#e5c56e";
        context.beginPath();
        context.arc(x + 11, y - 2, 3, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = "#f1e5c4";
        context.font = "10px Arial, sans-serif";
        context.textAlign = "center";
        context.fillText("Merchant", x, y - 26);
        context.restore();
    }

    function drawPortal(x, y, direction, destination, time) {
        const pulse = 0.8 + (Math.sin(time / 260) + 1) * 0.12;
        context.save();
        context.shadowColor = "#d5c276";
        context.shadowBlur = 18 * pulse;
        context.strokeStyle = "#e2cf83";
        context.lineWidth = 5;
        context.beginPath();
        context.ellipse(x, y - 7, 14 * pulse, 24 * pulse, 0, 0, Math.PI * 2);
        context.stroke();
        context.shadowBlur = 0;
        context.strokeStyle = "rgba(246, 231, 164, 0.82)";
        context.lineWidth = 2;
        context.beginPath();
        context.ellipse(x, y - 7, 8, 17, 0, 0, Math.PI * 2);
        context.stroke();
        context.fillStyle = "#d1b36a";
        context.fillRect(x - 17, y + 17, 34, 5);
        context.fillStyle = "#f5e3a4";
        context.font = "bold 15px Georgia, serif";
        context.textAlign = "center";
        context.textBaseline = "middle";
        context.fillText(direction === "right" ? ">" : "<", x, y - 7);
        context.fillStyle = "#f1e5c4";
        context.font = "10px Arial, sans-serif";
        context.textAlign = direction === "right" ? "right" : "left";
        context.fillText(destination, direction === "right" ? x - 18 : x + 22, y + 34);
        context.restore();
    }

    function drawSlime(slime, time) {
        const bounce = Math.abs(Math.sin(time / 230 + slime.phase)) * 5;
        const x = slime.x;
        const y = slime.y - bounce;

        context.save();
        context.fillStyle = "rgba(10, 19, 13, 0.38)";
        context.beginPath();
        context.ellipse(x, slime.y + 10, 19, 7, 0, 0, Math.PI * 2);
        context.fill();

        context.fillStyle = "#75b94e";
        context.beginPath();
        context.moveTo(x - 19, y + 7);
        context.quadraticCurveTo(x - 18, y - 13, x - 7, y - 18);
        context.quadraticCurveTo(x, y - 24, x + 7, y - 18);
        context.quadraticCurveTo(x + 18, y - 13, x + 19, y + 7);
        context.quadraticCurveTo(x, y + 17, x - 19, y + 7);
        context.fill();
        context.fillStyle = "rgba(205, 242, 132, 0.72)";
        context.beginPath();
        context.ellipse(x - 6, y - 10, 5, 3, -0.5, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = "#203b2a";
        context.beginPath();
        context.arc(x - 6, y - 2, 2, 0, Math.PI * 2);
        context.arc(x + 6, y - 2, 2, 0, Math.PI * 2);
        context.fill();

        context.fillStyle = "#e7f3ce";
        context.font = "10px Arial, sans-serif";
        context.textAlign = "center";
        context.fillText("Forest Slime", x, y - 28);
        context.restore();
    }

    function drawGoblin(enemy, time) {
        const bounce = Math.abs(Math.sin(time / 390)) * 2;
        const x = enemy.x;
        const y = enemy.y - bounce;

        context.save();
        context.fillStyle = "rgba(10, 19, 13, 0.48)";
        context.beginPath();
        context.ellipse(x, enemy.y + 13, 22, 8, 0, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = "#334336";
        context.beginPath();
        context.moveTo(x - 15, y + 12);
        context.lineTo(x - 13, y - 8);
        context.lineTo(x - 8, y - 17);
        context.lineTo(x + 9, y - 17);
        context.lineTo(x + 15, y - 7);
        context.lineTo(x + 17, y + 12);
        context.closePath();
        context.fill();
        context.fillStyle = "#5a6d42";
        context.beginPath();
        context.ellipse(x, y - 13, 14, 12, 0, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = "#b7473f";
        context.fillRect(x - 14, y - 9, 28, 5);
        context.fillStyle = "#f4d9aa";
        context.beginPath();
        context.arc(x - 5, y - 13, 2, 0, Math.PI * 2);
        context.arc(x + 5, y - 13, 2, 0, Math.PI * 2);
        context.fill();
        context.strokeStyle = "#594536";
        context.lineWidth = 5;
        context.beginPath();
        context.moveTo(x + 15, y - 2);
        context.lineTo(x + 24, y + 12);
        context.stroke();
        context.fillStyle = "#836c4c";
        context.fillRect(x + 19, y + 9, 12, 5);
        context.fillStyle = "#f1e5c4";
        context.font = "10px Arial, sans-serif";
        context.textAlign = "center";
        context.fillText("Wild Goblin", x, y - 33);
        context.restore();
    }

    function roundedRect(x, y, rectWidth, rectHeight, radius) {
        context.beginPath();
        context.roundRect(x, y, rectWidth, rectHeight, radius);
    }

    function collides(x, y) {
        if (
            x < playerRadius ||
            y < playerRadius ||
            x > width - playerRadius ||
            y > height - playerRadius
        ) {
            return true;
        }

        const obstacles = currentMapId === 1
            ? [
                { x: pond.x + 7, y: pond.y + 7, width: pond.width - 14, height: pond.height - 14 },
                { x: house.x - 8, y: house.y, width: house.width + 16, height: house.height + 8 },
                ...villageTrees.map(([treeX, treeY]) => ({
                    x: treeX - 5, y: treeY + 1, width: 10, height: 29
                }))
            ]
            : forestTrees.map(([treeX, treeY]) => ({
                x: treeX - 5, y: treeY + 1, width: 10, height: 29
            }));

        if (obstacles.some((rect) => circleIntersectsRect(x, y, playerRadius, rect))) {
            return true;
        }

        if (
            currentMapId === 1 &&
            (
                Math.hypot(x - elder.x, y - elder.y) < playerRadius + 11 ||
                Math.hypot(x - merchant.x, y - merchant.y) < playerRadius + 13
            )
        ) {
            return true;
        }

        return false;
    }

    function circleIntersectsRect(x, y, radius, rect) {
        const nearestX = clamp(x, rect.x, rect.x + rect.width);
        const nearestY = clamp(y, rect.y, rect.y + rect.height);
        const dx = x - nearestX;
        const dy = y - nearestY;
        return dx * dx + dy * dy < radius * radius;
    }

    function isNearElder() {
        return currentMapId === 1 && Math.hypot(player.x - elder.x, player.y - elder.y) <= 64;
    }

    function isNearMerchant() {
        return currentMapId === 1 && Math.hypot(player.x - merchant.x, player.y - merchant.y) <= 64;
    }

    function inVillageExitZone() {
        return currentMapId === 1 &&
            player.x >= 748 &&
            player.y >= 260 &&
            player.y <= 340;
    }

    function inForestExitZone() {
        return currentMapId === 2 &&
            player.x <= 52 &&
            player.y >= 260 &&
            player.y <= 340;
    }

    function setDialogueOpen(isOpen) {
        dialogueOpen = isOpen;
        if (dialogueBox) dialogueBox.hidden = !isOpen;
        if (interactionPrompt) interactionPrompt.hidden = isOpen || !isNearElder();
        if (isOpen) keys.clear();
    }

    function updateInteractionPrompt() {
        if (!interactionPrompt) return;
        if (battleActive || battleStarting || transitioning || dialogueOpen || shopOpen || inventoryOpen) {
            interactionPrompt.hidden = true;
            return;
        }

        if (isNearMerchant()) {
            interactionPrompt.innerHTML = "<span>Press</span> <kbd>E</kbd> <span>to browse the Merchant's wares</span>";
            interactionPrompt.hidden = false;
        } else if (isNearElder()) {
            interactionPrompt.innerHTML = "<span>Press</span> <kbd>E</kbd> <span>to talk to the Village Elder</span>";
            interactionPrompt.hidden = false;
        } else if (inVillageExitZone()) {
            interactionPrompt.textContent = "Walk through the portal to enter Shadow Forest";
            interactionPrompt.hidden = false;
        } else if (inForestExitZone()) {
            interactionPrompt.textContent = "Walk through the portal to return to Emerald Village";
            interactionPrompt.hidden = false;
        } else {
            interactionPrompt.hidden = true;
        }
    }

    function drawPlayer(time) {
        const bob = player.moving ? Math.sin(player.walkTime * 13) * 2 : 0;
        const x = player.x;
        const y = player.y + bob;

        context.save();
        context.fillStyle = "rgba(25, 35, 28, 0.35)";
        context.beginPath();
        context.ellipse(x, player.y + 10, 13, 6, 0, 0, Math.PI * 2);
        context.fill();

        context.fillStyle = "#283c32";
        context.beginPath();
        context.ellipse(x, y + 5, 10, 13, 0, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = "#be9658";
        context.beginPath();
        context.arc(x, y - 8, 8, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = "#d9c49a";
        context.beginPath();
        context.arc(x, y - 10, 6, Math.PI, Math.PI * 2);
        context.fill();

        const direction = {
            up: [0, -1],
            down: [0, 1],
            left: [-1, 0],
            right: [1, 0]
        }[player.facing];
        const indicatorX = x + direction[0] * 15;
        const indicatorY = y - 1 + direction[1] * 15;
        context.fillStyle = "#edcf7d";
        context.beginPath();
        context.arc(indicatorX, indicatorY, 3 + Math.sin(time / 200) * 0.4, 0, Math.PI * 2);
        context.fill();

        context.fillStyle = "#fff4d6";
        context.font = "12px Arial, sans-serif";
        context.textAlign = "center";
        context.fillText(currentPlayer.name, x, y - 24);
        context.restore();
    }

    function update(deltaTime) {
        if (dialogueOpen || shopOpen || inventoryOpen || battleActive || battleStarting || transitioning) {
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
        if (!player.moving) return;

        if (Math.abs(dx) > Math.abs(dy)) {
            player.facing = dx < 0 ? "left" : "right";
        } else if (dy !== 0) {
            player.facing = dy < 0 ? "up" : "down";
        }

        if (dx !== 0 && dy !== 0) {
            const length = Math.hypot(dx, dy);
            dx /= length;
            dy /= length;
        }

        const distance = 190 * deltaTime;
        const nextX = player.x + dx * distance;
        const nextY = player.y + dy * distance;
        if (!collides(nextX, player.y)) player.x = nextX;
        if (!collides(player.x, nextY)) player.y = nextY;
        player.walkTime += deltaTime;
    }

    function updateHud(playerState) {
        if (!playerState) return;
        currentPlayer = { ...currentPlayer, ...playerState };
        potionCount = Number(playerState.potions ?? potionCount);
        const hp = clamp(Number(currentPlayer.hp), 0, Math.max(1, Number(currentPlayer.maxHp)));
        const maxHp = Math.max(1, Number(currentPlayer.maxHp));
        const hpText = document.getElementById("hud-hp-text");
        const hpMeter = document.getElementById("hud-hp-meter");
        const hpBar = document.getElementById("hud-hp-bar");
        const xpLabel = document.getElementById("hud-xp");
        const goldLabel = document.getElementById("hud-gold");
        const levelLabel = document.getElementById("hud-level");

        if (hpText) hpText.textContent = `${hp} / ${maxHp}`;
        if (hpMeter) hpMeter.setAttribute("aria-valuenow", String(hp));
        if (hpBar) hpBar.style.width = `${Math.round((hp / maxHp) * 100)}%`;
        if (xpLabel) xpLabel.textContent = String(currentPlayer.xp);
        if (goldLabel) goldLabel.textContent = String(currentPlayer.gold);
        if (levelLabel) levelLabel.textContent = `Level ${currentPlayer.level}`;
        updateBattleUI();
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

    function showFloatingFeedback(elementId, text) {
        const element = document.getElementById(elementId);
        if (!element) return;
        element.textContent = text;
        element.classList.remove("is-visible");
        void element.offsetWidth;
        element.classList.add("is-visible");
        window.setTimeout(() => element.classList.remove("is-visible"), 950);
    }

    function shakeCombatant(combatantId) {
        const combatant = document.getElementById(combatantId);
        if (!combatant) return;
        combatant.classList.remove("is-hit");
        void combatant.offsetWidth;
        combatant.classList.add("is-hit");
        window.setTimeout(() => combatant.classList.remove("is-hit"), 300);
    }

    function showBattleFeedback(result) {
        const damage = Number(result.damage || 0);
        const incomingDamage = Number(result.monsterDamage || 0);
        const healing = Number(result.healing || 0);
        if (damage > 0) {
            showFloatingFeedback("monster-damage-float", `-${damage}`);
            shakeCombatant("monster-combatant");
        }
        if (healing > 0) {
            showFloatingFeedback("player-heal-float", `+${healing} HP`);
        }
        if (incomingDamage > 0) {
            showFloatingFeedback("player-damage-float", `-${incomingDamage}`);
            shakeCombatant("player-combatant");
        }
    }

    function updateSoundToggle() {
        if (!soundToggle) return;
        const available = audio && audio.isAvailable();
        soundToggle.disabled = !available;
        soundToggle.textContent = available && audio.isMuted() ? "Unmute" : "Mute";
        soundToggle.setAttribute("aria-pressed", String(Boolean(available && audio.isMuted())));
        soundToggle.title = available ? "Toggle sound effects" : "Web Audio is not available in this browser";
    }

    function updateQuestUI(nextQuest) {
        if (!nextQuest) return;
        questState = { ...questState, ...nextQuest };
        const progress = Math.min(Number(questState.progress), Number(questState.targetCount));
        const target = Number(questState.targetCount);
        const complete = questState.status === "completed" || progress >= target;

        if (questCounter) {
            questCounter.textContent = complete
                ? "Quest complete! The Forest Slimes have been defeated."
                : `${gameData.quest.title}: ${progress}/${target} Slimes defeated`;
        }
        if (questTracker) questTracker.classList.toggle("is-complete", complete);
    }

    function updateMapHeader() {
        if (locationTitle) locationTitle.textContent = currentMapName;
        canvas.setAttribute("aria-label", `${currentMapName} game world`);
        document.title = `${currentMapName} | Realm of Legends`;
    }

    function showGameStatus(message) {
        if (!gameStatus) return;
        gameStatus.textContent = message;
        gameStatus.hidden = !message;
    }

    function itemStats(item) {
        const stats = [];
        if (Number(item.hpRestore) > 0) stats.push(`Restores ${item.hpRestore} HP`);
        if (Number(item.attackBonus) > 0) stats.push(`Attack +${item.attackBonus}`);
        if (Number(item.defenceBonus) > 0) stats.push(`Defence +${item.defenceBonus}`);
        return stats.join(" · ");
    }

    function renderShop() {
        if (!shopItemsElement) return;
        shopItemsElement.textContent = "";
        const goldLabel = document.getElementById("shop-gold");
        if (goldLabel) goldLabel.textContent = String(currentPlayer.gold);

        gameData.shopItems.forEach((item) => {
            const card = document.createElement("article");
            card.className = "item-card";
            const title = document.createElement("h3");
            title.textContent = item.name;
            const description = document.createElement("p");
            description.textContent = item.description || itemStats(item);
            const stats = document.createElement("span");
            stats.className = "item-card-stats";
            stats.textContent = itemStats(item);
            const footer = document.createElement("div");
            footer.className = "item-card-footer";
            const price = document.createElement("strong");
            price.textContent = `${item.price} Gold`;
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
            card.append(title, description, stats, footer);
            shopItemsElement.append(card);
        });
    }

    function renderInventory() {
        if (!inventoryItemsElement) return;
        inventoryItemsElement.textContent = "";
        const statsLine = document.getElementById("inventory-stat-line");
        if (statsLine) {
            const attackBonus = Number(currentPlayer.attack) - Number(currentPlayer.baseAttack);
            const defenceBonus = Number(currentPlayer.defence) - Number(currentPlayer.baseDefence);
            statsLine.textContent = `Attack ${currentPlayer.attack} (${currentPlayer.baseAttack} base${attackBonus > 0 ? ` + ${attackBonus} equipped` : ""}) · Defence ${currentPlayer.defence} (${currentPlayer.baseDefence} base${defenceBonus > 0 ? ` + ${defenceBonus} equipped` : ""})`;
        }

        if (inventoryItems.length === 0) {
            const empty = document.createElement("p");
            empty.className = "inventory-empty";
            empty.textContent = "Your pack is empty. Visit the Village Merchant for supplies.";
            inventoryItemsElement.append(empty);
            return;
        }

        inventoryItems.forEach((item) => {
            const card = document.createElement("article");
            card.className = "item-card";
            const heading = document.createElement("div");
            heading.className = "inventory-item-heading";
            const title = document.createElement("h3");
            title.textContent = item.name;
            const quantity = document.createElement("span");
            quantity.className = "item-quantity";
            quantity.textContent = `× ${item.quantity}`;
            heading.append(title, quantity);
            const description = document.createElement("p");
            description.textContent = item.description || itemStats(item);
            const detail = document.createElement("span");
            detail.className = "item-card-stats";
            detail.textContent = itemStats(item) || "A useful travel item";
            const footer = document.createElement("div");
            footer.className = "item-card-footer";
            const status = document.createElement("span");
            status.className = item.isEquipped ? "equipment-status is-equipped" : "equipment-status";
            status.textContent = item.isEquipped ? "Equipped" : "";
            footer.append(status);

            if (item.type === "potion" && item.name === "Health Potion") {
                const use = document.createElement("button");
                use.type = "button";
                use.className = "item-action";
                use.textContent = "Use";
                use.disabled = Number(currentPlayer.hp) >= Number(currentPlayer.maxHp);
                use.addEventListener("click", () => performInventoryAction(
                    { action: "use_inventory_item", item_id: item.id },
                    use
                ));
                footer.append(use);
            } else if (item.type === "weapon" || item.type === "shield") {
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

            card.append(heading, description, detail, footer);
            inventoryItemsElement.append(card);
        });
    }

    function openShop() {
        if (battleActive || battleStarting || transitioning) return;
        setDialogueOpen(false);
        closeInventory();
        shopOpen = true;
        if (shopOverlay) shopOverlay.hidden = false;
        keys.clear();
        renderShop();
    }

    function closeShop() {
        shopOpen = false;
        if (shopOverlay) shopOverlay.hidden = true;
    }

    function openInventory() {
        if (battleActive || battleStarting || transitioning) return;
        setDialogueOpen(false);
        closeShop();
        inventoryOpen = true;
        if (inventoryOverlay) inventoryOverlay.hidden = false;
        keys.clear();
        renderInventory();
    }

    function closeInventory() {
        inventoryOpen = false;
        if (inventoryOverlay) inventoryOverlay.hidden = true;
    }

    async function performInventoryAction(payload, button) {
        if (button) button.disabled = true;
        try {
            const result = await postGameAction(payload);
            inventoryItems = result.inventory || inventoryItems;
            updateHud(result.player);
            renderShop();
            renderInventory();
            showGameStatus(result.message);
        } catch (error) {
            showGameStatus(error.message);
            if (button) button.disabled = false;
        }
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
        } catch (error) {
            throw new Error("Could not reach the game server. Check your connection and try again.");
        }

        let result;
        try {
            result = await response.json();
        } catch (error) {
            throw new Error("The game server returned an invalid response.");
        }
        if (!response.ok || !result.ok) {
            throw new Error(result.error || "The game action could not be completed.");
        }
        return result;
    }

    async function transitionToMap(targetMapId) {
        if (transitioning || battleActive || battleStarting || dialogueOpen || shopOpen || inventoryOpen) return;
        transitioning = true;
        keys.clear();
        showGameStatus("Traveling between maps...");

        try {
            const result = await postGameAction({
                action: "travel",
                target_map_id: targetMapId,
                x: Math.round(player.x),
                y: Math.round(player.y)
            });
            currentMapId = Number(result.map.id);
            currentMapName = result.map.name;
            player.x = Number(result.map.x);
            player.y = Number(result.map.y);
            player.moving = false;
            blockedEncounterKey = null;
            setDialogueOpen(false);
            closeShop();
            closeInventory();
            if (currentMapId === 2) {
                initializeSlimes();
                initializeGoblin();
            } else {
                slimes = [];
                goblin = null;
            }
            updateMapHeader();
            showGameStatus(`You arrived at ${currentMapName}.`);
        } catch (error) {
            showGameStatus(error.message);
        } finally {
            transitioning = false;
        }
    }

    function checkMapExit() {
        if (dialogueOpen || shopOpen || inventoryOpen || battleActive || battleStarting) return;
        if (inVillageExitZone()) {
            transitionToMap(2);
        } else if (inForestExitZone()) {
            transitionToMap(1);
        }
    }

    function encounterKey(encounter) {
        return encounter.type === "goblin" ? "goblin" : `slime:${encounter.id}`;
    }

    async function startBattle(encounter) {
        if (
            battleStarting || battleActive || transitioning ||
            dialogueOpen || shopOpen || inventoryOpen
        ) return;
        battleStarting = true;
        keys.clear();
        showGameStatus("");

        try {
            const payload = {
                action: "start_battle",
                monster_id: encounter.monsterId
            };
            if (encounter.type === "slime") payload.slime_index = encounter.id;
            const result = await postGameAction(payload);
            activeEncounter = encounter;
            const monsterData = encounter.type === "goblin" ? gameData.goblin : gameData.monster;
            battleMonster = {
                ...monsterData,
                ...result.monster
            };
            battleMonster.hp = Number(result.monster.hp);
            battleMonster.maxHp = Number(result.monster.maxHp);
            powerStrikeCooldown = Number(result.powerStrikeCooldown || 0);
            battleActive = true;
            battleFinished = false;
            updateHud(result.player);
            updateQuestUI(result.quest);
            if (battleOverlay) battleOverlay.hidden = false;
            const battleTitle = document.getElementById("battle-title");
            if (battleTitle) battleTitle.textContent = `A ${battleMonster.name} attacks!`;
            if (battleLog) battleLog.textContent = `A ${battleMonster.name} blocks your path. Choose an action.`;
            if (runButton) runButton.textContent = "Run";
            updateBattleUI();
            setBattleButtonsDisabled(false);
        } catch (error) {
            blockedEncounterKey = encounterKey(encounter);
            showGameStatus(error.message);
        } finally {
            battleStarting = false;
        }
    }

    function setBattleButtonsDisabled(disabled) {
        if (attackButton) attackButton.disabled = disabled;
        if (potionButton) potionButton.disabled = disabled || potionCount <= 0;
        refreshPowerStrikeButton(disabled);
        if (runButton) runButton.disabled = disabled;
    }

    function refreshPowerStrikeButton(disabled = false) {
        if (!powerStrikeButton) return;
        powerStrikeButton.textContent = powerStrikeCooldown > 0
            ? `Power Strike (${powerStrikeCooldown})`
            : "Power Strike";
        powerStrikeButton.disabled = disabled || powerStrikeCooldown > 0 || battleFinished;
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
        const playerMaxHp = Math.max(1, Number(currentPlayer.maxHp));
        const monsterMaxHp = Math.max(1, Number(battleMonster.maxHp));
        const playerHp = clamp(Number(currentPlayer.hp), 0, playerMaxHp);
        const monsterHp = clamp(Number(battleMonster.hp), 0, monsterMaxHp);

        if (playerName) playerName.textContent = currentPlayer.name;
        if (playerHpText) playerHpText.textContent = `${playerHp} / ${playerMaxHp} HP`;
        if (playerHpBar) playerHpBar.style.width = `${Math.round((playerHp / playerMaxHp) * 100)}%`;
        if (monsterName) monsterName.textContent = battleMonster.name;
        if (monsterHpText) monsterHpText.textContent = `${monsterHp} / ${monsterMaxHp} HP`;
        if (monsterHpBar) monsterHpBar.style.width = `${Math.round((monsterHp / monsterMaxHp) * 100)}%`;
        if (potionLabel) potionLabel.textContent = `(${potionCount})`;
        if (potionButton) potionButton.disabled = potionCount <= 0 || battleFinished || battleActionPending;
        refreshPowerStrikeButton(battleActionPending);
    }

    function beginBattleScreen(encounter, monsterHp) {
        if (!encounter) return;
        activeEncounter = encounter;
        const monsterData = encounter.type === "goblin" ? gameData.goblin : gameData.monster;
        battleMonster = {
            ...monsterData,
            hp: Number(monsterHp),
            maxHp: Number(monsterData.hp)
        };
        battleActive = true;
        battleFinished = false;
        if (battleOverlay) battleOverlay.hidden = false;
        const battleTitle = document.getElementById("battle-title");
        if (battleTitle) battleTitle.textContent = `A ${battleMonster.name} attacks!`;
        if (battleLog) battleLog.textContent = `Your battle with the ${battleMonster.name} resumes. Choose an action.`;
        updateBattleUI();
    }

    async function performBattleAction(action) {
        if (!battleActive || battleStarting || battleFinished) {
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
            updateHud(result.player);
            updateQuestUI(result.quest);
            if (Array.isArray(result.inventory)) inventoryItems = result.inventory;
            if (battleLog) battleLog.textContent = result.message;
            showBattleFeedback(result);
            if (audio) {
                if (action === "power_strike") audio.play("power");
                else if (action === "attack" && Number(result.damage) > 0) audio.play("hit");
                else if (action === "use_potion" && Number(result.healing) > 0) audio.play("heal");
                if (result.result === "victory") audio.play("victory");
                if (result.leveled_up) audio.play("levelUp");
            }
            if (result.leveled_up) showLevelUp(Number(result.player.level));

            if (result.result === "continue") {
                battleActionPending = false;
                if (result.monster) battleMonster.hp = Number(result.monster.hp);
                updateBattleUI();
                setBattleButtonsDisabled(false);
            } else if (result.result === "victory") {
                battleActionPending = false;
                if (battleMonster) battleMonster.hp = 0;
                if (activeEncounter && activeEncounter.type === "slime") {
                    slimes = slimes.filter((slime) => slime.id !== activeEncounter.id);
                    slimes.forEach((slime, index) => {
                        slime.id = Number(questState.progress) + index;
                    });
                    if (questState.status === "completed") slimes = [];
                } else if (activeEncounter && activeEncounter.type === "goblin") {
                    gameData.goblinDefeated = true;
                    goblin = null;
                }
                battleFinished = true;
                if (runButton) runButton.textContent = "Continue";
                setBattleButtonsDisabled(true);
                if (runButton) runButton.disabled = false;
                if (activeEncounter && activeEncounter.type === "slime" && questState.status === "completed") {
                    showGameStatus("Pembersihan Hutan is complete! The Forest Slimes are defeated.");
                }
                updateBattleUI();
            } else if (result.result === "run") {
                battleActionPending = false;
                moveAwayFromEncounter();
                closeBattle();
                showGameStatus(result.message);
            } else if (result.result === "defeat") {
                battleActionPending = false;
                if (result.map) {
                    currentMapId = Number(result.map.id);
                    currentMapName = result.map.name;
                    player.x = Number(result.map.x);
                    player.y = Number(result.map.y);
                    slimes = [];
                    updateMapHeader();
                }
                battleFinished = true;
                if (runButton) runButton.textContent = "Continue";
                setBattleButtonsDisabled(true);
                if (runButton) runButton.disabled = false;
            }
        } catch (error) {
            battleActionPending = false;
            if (battleLog) battleLog.textContent = error.message;
            setBattleButtonsDisabled(false);
        }
    }

    function moveAwayFromEncounter() {
        if (!activeEncounter) return;
        let dx = player.x - activeEncounter.x;
        let dy = player.y - activeEncounter.y;
        let distance = Math.hypot(dx, dy);
        if (distance === 0) {
            dx = 1;
            dy = 0;
            distance = 1;
        }
        player.x = clamp(activeEncounter.x + (dx / distance) * 40, playerRadius, width - playerRadius);
        player.y = clamp(activeEncounter.y + (dy / distance) * 40, playerRadius, height - playerRadius);
        blockedEncounterKey = encounterKey(activeEncounter);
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
        setBattleButtonsDisabled(false);
    }

    function checkMonsterEncounter() {
        if (
            currentMapId !== 2 || battleActive || battleStarting || transitioning ||
            dialogueOpen || shopOpen || inventoryOpen
        ) return;

        if (blockedEncounterKey !== null) {
            const blocked = blockedEncounterKey === "goblin"
                ? goblin
                : slimes.find((slime) => `slime:${slime.id}` === blockedEncounterKey);
            if (!blocked || Math.hypot(player.x - blocked.x, player.y - blocked.y) > 48) {
                blockedEncounterKey = null;
            }
        }

        const touchingSlime = slimes.find((slime) =>
            Math.hypot(player.x - slime.x, player.y - slime.y) <= playerRadius + 16
        );
        if (touchingSlime && `slime:${touchingSlime.id}` !== blockedEncounterKey) {
            startBattle({
                ...touchingSlime,
                type: "slime",
                monsterId: Number(gameData.monster.id)
            });
            return;
        }

        if (goblin && Math.hypot(player.x - goblin.x, player.y - goblin.y) <= playerRadius + 19 &&
            blockedEncounterKey !== "goblin") {
            startBattle({ ...goblin, type: "goblin", monsterId: Number(gameData.goblin.id) });
        }
    }

    function frame(time) {
        const deltaTime = Math.min((time - previousTime) / 1000 || 0, 0.05);
        previousTime = time;
        update(deltaTime);

        drawWorld(time);
        drawPlayer(time);

        if (coordinateLabel) {
            coordinateLabel.textContent = `X ${Math.round(player.x)} · Y ${Math.round(player.y)}`;
        }
        updateInteractionPrompt();
        checkMapExit();
        checkMonsterEncounter();

        window.requestAnimationFrame(frame);
    }

    window.addEventListener("keydown", (event) => {
        const key = event.key.toLowerCase();
        if (key === "e") {
            event.preventDefault();
            if (battleActive || battleStarting || transitioning) return;
            if (shopOpen) {
                closeShop();
            } else if (dialogueOpen) {
                setDialogueOpen(false);
            } else if (inventoryOpen) {
                closeInventory();
            } else if (isNearMerchant()) {
                openShop();
            } else if (isNearElder()) {
                setDialogueOpen(true);
            }
            return;
        }

        if (key === "i") {
            event.preventDefault();
            if (battleActive || battleStarting || transitioning || dialogueOpen) return;
            if (inventoryOpen) closeInventory();
            else openInventory();
            return;
        }

        if (key === "escape") {
            if (shopOpen) closeShop();
            else if (inventoryOpen) closeInventory();
            else if (dialogueOpen) setDialogueOpen(false);
            return;
        }

        if (["w", "a", "s", "d", "arrowup", "arrowdown", "arrowleft", "arrowright"].includes(key)) {
            event.preventDefault();
            if (!dialogueOpen && !shopOpen && !inventoryOpen && !battleActive && !battleStarting && !transitioning) {
                keys.add(key);
            }
        }
    });

    if (dialogueClose) {
        dialogueClose.addEventListener("click", () => setDialogueOpen(false));
    }
    const shopClose = document.getElementById("shop-close");
    if (shopClose) shopClose.addEventListener("click", closeShop);
    const inventoryClose = document.getElementById("inventory-close");
    if (inventoryClose) inventoryClose.addEventListener("click", closeInventory);
    if (inventoryToggle) {
        inventoryToggle.addEventListener("click", () => {
            if (inventoryOpen) closeInventory();
            else openInventory();
        });
    }
    if (soundToggle && audio) {
        soundToggle.addEventListener("click", () => {
            audio.unlock();
            audio.setMuted(!audio.isMuted());
            updateSoundToggle();
        });
    }
    if (audio) {
        window.addEventListener("realm-audio-unavailable", () => {
            updateSoundToggle();
            showGameStatus("Sound effects are unavailable in this browser.");
        });
    }
    if (attackButton) {
        attackButton.addEventListener("click", () => performBattleAction("attack"));
    }
    if (powerStrikeButton) {
        powerStrikeButton.addEventListener("click", () => performBattleAction("power_strike"));
    }
    if (potionButton) {
        potionButton.addEventListener("click", () => performBattleAction("use_potion"));
    }
    if (runButton) {
        runButton.addEventListener("click", () => performBattleAction("run"));
    }

    window.addEventListener("keyup", (event) => keys.delete(event.key.toLowerCase()));
    window.addEventListener("blur", () => keys.clear());

    if (audio) {
        window.addEventListener("pointerdown", () => audio.unlock(), { once: true });
        window.addEventListener("keydown", () => audio.unlock(), { once: true });
    }
    updateSoundToggle();
    updateMapHeader();
    updateHud(currentPlayer);
    updateQuestUI(questState);
    if (currentMapId === 2) {
        initializeSlimes();
        initializeGoblin();
        if (gameData.activeBattle) {
            const monsterId = Number(gameData.activeBattle.monsterId);
            const resumedEncounter = monsterId === Number(gameData.goblin.id)
                ? goblin
                : slimes.find((slime) => slime.id === Number(gameData.activeBattle.slimeIndex));
            beginBattleScreen(resumedEncounter, gameData.activeBattle.monsterHp);
        }
    }

    window.requestAnimationFrame(frame);
})();

(() => {
    "use strict";

    const canvas = document.getElementById("game-canvas");
    const coordinateLabel = document.getElementById("world-coordinate");
    const gameDataElement = document.getElementById("game-data");

    if (!canvas || !gameDataElement) {
        return;
    }

    const context = canvas.getContext("2d");
    if (!context) {
        return;
    }

    const gameData = JSON.parse(gameDataElement.textContent);
    const width = canvas.width;
    const height = canvas.height;
    const tileSize = 40;
    const player = {
        x: clamp(gameData.player.x, 16, width - 16),
        y: clamp(gameData.player.y, 16, height - 16),
        facing: "down",
        moving: false,
        walkTime: 0
    };
    const keys = new Set();
    const trees = [
        [62, 67], [190, 65], [710, 67], [748, 118],
        [62, 265], [738, 310], [105, 535], [700, 525],
        [650, 480], [160, 465]
    ];
    const pond = { x: 555, y: 380, width: 148, height: 96 };
    const house = { x: 320, y: 110, width: 164, height: 130 };
    const solidRects = [
        { x: pond.x + 8, y: pond.y + 8, width: pond.width - 16, height: pond.height - 16 },
        { x: house.x, y: house.y + 42, width: house.width, height: house.height - 42 }
    ];
    let previousTime = 0;

    function clamp(value, min, max) {
        return Math.max(min, Math.min(max, value));
    }

    function drawWorld() {
        context.fillStyle = "#52794a";
        context.fillRect(0, 0, width, height);

        for (let row = 0; row < height / tileSize; row += 1) {
            for (let column = 0; column < width / tileSize; column += 1) {
                const variation = (column * 17 + row * 31) % 5;
                context.fillStyle = variation === 0 ? "#5d8452" : variation === 1 ? "#567d4d" : "#5a814f";
                context.fillRect(column * tileSize, row * tileSize, tileSize, tileSize);

                if ((column * 7 + row * 13) % 4 === 0) {
                    context.fillStyle = "rgba(207, 209, 128, 0.2)";
                    context.fillRect(column * tileSize + 8, row * tileSize + 12, 3, 3);
                    context.fillRect(column * tileSize + 27, row * tileSize + 29, 2, 2);
                }
            }
        }

        drawPath();
        drawPond();
        drawHouse();
        trees.forEach(([x, y]) => drawTree(x, y));
    }

    function drawPath() {
        context.save();
        context.lineCap = "round";
        context.lineJoin = "round";

        context.beginPath();
        context.moveTo(-20, 340);
        context.bezierCurveTo(170, 330, 205, 425, 365, 410);
        context.bezierCurveTo(505, 397, 565, 295, 820, 300);
        context.lineWidth = 86;
        context.strokeStyle = "#806743";
        context.stroke();
        context.lineWidth = 72;
        context.strokeStyle = "#b69a6a";
        context.stroke();

        context.beginPath();
        context.moveTo(395, 406);
        context.bezierCurveTo(385, 500, 400, 545, 410, 625);
        context.lineWidth = 76;
        context.strokeStyle = "#806743";
        context.stroke();
        context.lineWidth = 62;
        context.strokeStyle = "#b69a6a";
        context.stroke();

        context.beginPath();
        context.moveTo(400, 220);
        context.lineTo(400, 345);
        context.lineWidth = 55;
        context.strokeStyle = "#806743";
        context.stroke();
        context.lineWidth = 43;
        context.strokeStyle = "#b69a6a";
        context.stroke();
        context.restore();

        context.fillStyle = "rgba(91, 68, 42, 0.3)";
        for (let index = 0; index < 36; index += 1) {
            const x = (index * 97 + 29) % width;
            const y = (index * 53 + 338) % height;
            if (isOnPath(x, y)) {
                context.fillRect(x, y, 3, 2);
            }
        }
    }

    function isOnPath(x, y) {
        return (
            Math.abs(y - (340 + Math.sin(x / 95) * 39)) < 28 ||
            (x > 366 && x < 432 && y > 390) ||
            (x > 373 && x < 427 && y > 220 && y < 340)
        );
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

    function drawTree(x, y) {
        context.save();
        context.fillStyle = "rgba(24, 36, 28, 0.28)";
        context.beginPath();
        context.ellipse(x + 3, y + 27, 22, 11, 0, 0, Math.PI * 2);
        context.fill();

        context.fillStyle = "#594536";
        context.fillRect(x - 5, y + 1, 10, 29);
        context.fillStyle = "#324d39";
        context.beginPath();
        context.arc(x, y - 8, 24, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = "#416343";
        context.beginPath();
        context.arc(x - 8, y - 14, 17, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = "#54764a";
        context.beginPath();
        context.arc(x + 7, y - 19, 12, 0, Math.PI * 2);
        context.fill();
        context.restore();
    }

    function roundedRect(x, y, rectWidth, rectHeight, radius) {
        context.beginPath();
        context.roundRect(x, y, rectWidth, rectHeight, radius);
    }

    function collides(x, y) {
        const radius = 10;
        if (x < radius || y < radius || x > width - radius || y > height - radius) {
            return true;
        }

        if (solidRects.some((rect) =>
            x + radius > rect.x &&
            x - radius < rect.x + rect.width &&
            y + radius > rect.y &&
            y - radius < rect.y + rect.height
        )) {
            return true;
        }

        return trees.some(([treeX, treeY]) => {
            const dx = x - treeX;
            const dy = y - (treeY + 7);
            return dx * dx + dy * dy < 24 * 24;
        });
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
        context.fillText(gameData.player.name, x, y - 24);
        context.restore();
    }

    function update(deltaTime) {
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

    function frame(time) {
        const deltaTime = Math.min((time - previousTime) / 1000 || 0, 0.05);
        previousTime = time;
        update(deltaTime);

        drawWorld();
        drawPlayer(time);
        if (coordinateLabel) {
            coordinateLabel.textContent = `X ${Math.round(player.x)} · Y ${Math.round(player.y)}`;
        }

        window.requestAnimationFrame(frame);
    }

    window.addEventListener("keydown", (event) => {
        const key = event.key.toLowerCase();
        if (["w", "a", "s", "d", "arrowup", "arrowdown", "arrowleft", "arrowright"].includes(key)) {
            event.preventDefault();
            keys.add(key);
        }
    });

    window.addEventListener("keyup", (event) => keys.delete(event.key.toLowerCase()));
    window.addEventListener("blur", () => keys.clear());
    window.requestAnimationFrame(frame);
})();

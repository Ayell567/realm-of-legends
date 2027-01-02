(() => {
    "use strict";

    const BIOME_PALETTES = {
        village: {
            bg: "#52794a",
            tiles: ["#5d8452", "#567d4d", "#5a814f", "#52794a"],
            speckle: "rgba(207, 209, 128, 0.2)",
            pathOuter: "#806743",
            pathInner: "#b69a6a",
            particle: "rgba(255, 238, 165, 0.45)",
            darkness: 0.06
        },
        meadow: {
            bg: "#5d8b4c",
            tiles: ["#669454", "#5f8c4e", "#6b9958", "#588548"],
            speckle: "rgba(244, 224, 126, 0.28)",
            pathOuter: "#876d47",
            pathInner: "#c0a372",
            particle: "rgba(255, 245, 178, 0.5)",
            darkness: 0.04
        },
        forest: {
            bg: "#263e32",
            tiles: ["#304a37", "#35513a", "#294432", "#38543a"],
            speckle: "rgba(151, 177, 101, 0.16)",
            pathOuter: "#614e38",
            pathInner: "#8c7451",
            particle: "rgba(176, 242, 138, 0.48)",
            darkness: 0.16
        },
        ruins: {
            bg: "#24232b",
            tiles: ["#38363d", "#302f36", "#3d3a42", "#343239"],
            speckle: "rgba(181, 160, 188, 0.12)",
            pathOuter: "#292a32",
            pathInner: "#4a4854",
            particle: "rgba(196, 170, 235, 0.3)",
            grid: true,
            darkness: 0.30
        },
        frost: {
            bg: "#88a7bc",
            tiles: ["#9ab8cb", "#8fadbf", "#a5c3d5", "#93b1c4"],
            speckle: "rgba(255, 255, 255, 0.35)",
            pathOuter: "#5e788c",
            pathInner: "#bdd4e3",
            particle: "rgba(255, 255, 255, 0.72)",
            darkness: 0.06
        },
        desert: {
            bg: "#b88d52",
            tiles: ["#c69b5d", "#bd9256", "#cfa466", "#b58a4f"],
            speckle: "rgba(255, 235, 185, 0.25)",
            pathOuter: "#8f6938",
            pathInner: "#dec089",
            particle: "rgba(255, 226, 162, 0.45)",
            darkness: 0.05
        },
        swamp: {
            bg: "#26362c",
            tiles: ["#2d3f33", "#27382d", "#324537", "#243429"],
            speckle: "rgba(136, 199, 110, 0.18)",
            pathOuter: "#3d3729",
            pathInner: "#5d563f",
            particle: "rgba(148, 235, 112, 0.48)",
            darkness: 0.24
        },
        clockwork: {
            bg: "#342d26",
            tiles: ["#42382e", "#3b3229", "#493e33", "#372f27"],
            speckle: "rgba(232, 185, 98, 0.16)",
            pathOuter: "#5c4932",
            pathInner: "#8a6f4b",
            particle: "rgba(255, 206, 112, 0.5)",
            grid: true,
            darkness: 0.18
        },
        volcanic: {
            bg: "#321f22",
            tiles: ["#492b2b", "#3b2528", "#512d2a", "#402629"],
            speckle: "rgba(255, 129, 68, 0.15)",
            pathOuter: "#26171a",
            pathInner: "#593836",
            particle: "rgba(255, 118, 56, 0.65)",
            grid: true,
            darkness: 0.26
        },
        astral: {
            bg: "#17142b",
            tiles: ["#211c3a", "#1c1833", "#262044", "#19152e"],
            speckle: "rgba(165, 208, 255, 0.25)",
            pathOuter: "#352c61",
            pathInner: "#5c4f99",
            particle: "rgba(196, 226, 255, 0.75)",
            grid: true,
            darkness: 0.24
        },
        eclipse: {
            bg: "#1c1629",
            tiles: ["#261e38", "#211930", "#2d2442", "#1e172c"],
            speckle: "rgba(240, 198, 102, 0.22)",
            pathOuter: "#4d3866",
            pathInner: "#9c7b4a",
            particle: "rgba(255, 214, 128, 0.65)",
            grid: true,
            darkness: 0.20
        },
        labyrinth: {
            bg: "#2b1319",
            tiles: ["#3b1a22", "#32161d", "#451e28", "#2e141a"],
            speckle: "rgba(255, 165, 185, 0.16)",
            pathOuter: "#591d2b",
            pathInner: "#94354a",
            particle: "rgba(255, 145, 165, 0.55)",
            grid: true,
            darkness: 0.24
        },
        reef: {
            bg: "#0b2430",
            tiles: ["#113444", "#0e2b38", "#153d50", "#0c2733"],
            speckle: "rgba(82, 255, 242, 0.22)",
            pathOuter: "#174b59",
            pathInner: "#2c7c8f",
            particle: "rgba(82, 255, 242, 0.62)",
            darkness: 0.22
        },
        skyforge: {
            bg: "#1e2738",
            tiles: ["#29364d", "#232e42", "#30405b", "#202a3c"],
            speckle: "rgba(255, 218, 118, 0.22)",
            pathOuter: "#5c4d2e",
            pathInner: "#b89549",
            particle: "rgba(128, 228, 255, 0.68)",
            grid: true,
            darkness: 0.14
        },
        porcelain: {
            bg: "#2c282e",
            tiles: ["#3a343d", "#332e36", "#423b45", "#2f2a32"],
            speckle: "rgba(247, 232, 214, 0.22)",
            pathOuter: "#615158",
            pathInner: "#cbb8ae",
            particle: "rgba(255, 238, 220, 0.58)",
            grid: true,
            darkness: 0.16
        },
        nowhere: {
            bg: "#252624",
            tiles: ["#2e302c", "#292b28", "#343631", "#262825"],
            speckle: "rgba(235, 220, 186, 0.22)",
            pathOuter: "#4a4338",
            pathInner: "#8f7e63",
            particle: "rgba(245, 236, 214, 0.65)",
            grid: false,
            darkness: 0.18
        }
    };

    const ELEMENT_COLORS = {
        fire: "#ff783f",
        frost: "#7ce0ff",
        poison: "#80e86e",
        lightning: "#ffe366",
        astral: "#c99aff",
        none: "#dedbd2"
    };

    const TIER_COLORS = {
        1: "#a99e8d",
        2: "#b7c4cf",
        3: "#76d4ff",
        4: "#f2c14e",
        5: "#e88b5a",
        6: "#d09cff",
        7: "#e066ff",
        8: "#66f0ff",
        9: "#fff0d6",
        10: "#ffd84d"
    };

    function createRenderer(context, world) {
        const { width, height, tileSize, pond, house, forgeAnvil } = world;

        function strokeRoad(points, outerColor, innerColor, outerW = 76, innerW = 60) {
            if (points.length < 2) return;
            context.save();
            context.lineCap = "round";
            context.lineJoin = "round";
            context.beginPath();
            context.moveTo(points[0][0], points[0][1]);
            for (let i = 1; i < points.length; i += 1) {
                context.lineTo(points[i][0], points[i][1]);
            }
            context.lineWidth = outerW;
            context.strokeStyle = outerColor;
            context.stroke();
            context.lineWidth = innerW;
            context.strokeStyle = innerColor;
            context.stroke();
            context.restore();
        }

        function drawPortalRoads(layout, palette) {
            const center = [400, 300];
            layout.portals.forEach((portal) => {
                strokeRoad([center, [portal.x, portal.y]], palette.pathOuter, palette.pathInner, 74, 58);
            });
            if (layout.id === 1) {
                strokeRoad([[400, 215], [400, 300]], palette.pathOuter, palette.pathInner, 54, 42);
                strokeRoad([[400, 300], [150, 330]], palette.pathOuter, palette.pathInner, 54, 42);
                strokeRoad([[400, 300], [615, 240]], palette.pathOuter, palette.pathInner, 50, 38);
            }
        }

        function drawPondAndVillageHub(time) {
            context.save();
            context.fillStyle = "#384c3c";
            context.beginPath();
            context.roundRect(pond.x, pond.y, pond.width, pond.height, 34);
            context.fill();
            context.fillStyle = "#477f83";
            context.beginPath();
            context.roundRect(pond.x + 7, pond.y + 7, pond.width - 14, pond.height - 14, 30);
            context.fill();

            context.fillStyle = "rgba(31, 40, 31, 0.26)";
            context.fillRect(house.x + 8, house.y + 46, house.width, house.height - 32);
            context.fillStyle = "#c7ae7b";
            context.fillRect(house.x + 12, house.y + 50, house.width - 24, house.height - 56);
            context.fillStyle = "#523c31";
            context.beginPath();
            context.moveTo(house.x - 8, house.y + 54);
            context.lineTo(house.x + house.width / 2, house.y);
            context.lineTo(house.x + house.width + 8, house.y + 54);
            context.closePath();
            context.fill();
            context.fillStyle = "#785344";
            context.beginPath();
            context.moveTo(house.x + 10, house.y + 52);
            context.lineTo(house.x + house.width / 2, house.y + 12);
            context.lineTo(house.x + house.width - 10, house.y + 52);
            context.closePath();
            context.fill();
            context.fillStyle = "#49392d";
            context.fillRect(house.x + 70, house.y + 86, 28, 34);

            const glow = 0.7 + Math.sin(time / 160) * 0.25;
            context.fillStyle = "#3b3533";
            context.fillRect(forgeAnvil.x - 4, forgeAnvil.y - 6, 56, 38);
            context.fillStyle = `rgba(255, 118, 48, ${glow})`;
            context.shadowColor = "#ff7b36";
            context.shadowBlur = 14;
            context.fillRect(forgeAnvil.x + 4, forgeAnvil.y + 2, 18, 16);
            context.shadowBlur = 0;
            context.fillStyle = "#8a8f99";
            context.fillRect(forgeAnvil.x + 28, forgeAnvil.y + 6, 18, 12);
            context.restore();
        }

        function drawBiomeProp(prop, time) {
            const { kind, biome, x, y } = prop;
            context.save();

            if (kind === "basin") {
                const fill = biome === "frost" ? "#a9d8eb"
                    : biome === "swamp" ? "#4b6b3c"
                        : biome === "desert" ? "#3f878f" : "#477f83";
                context.fillStyle = "rgba(15, 22, 20, 0.35)";
                context.beginPath();
                context.roundRect(x, y, prop.width, prop.height, 24);
                context.fill();
                context.fillStyle = fill;
                context.beginPath();
                context.roundRect(x + 6, y + 6, prop.width - 12, prop.height - 12, 20);
                context.fill();
                context.restore();
                return;
            }

            if (kind === "wall" || kind === "pillar") {
                const baseColor = biome === "clockwork" ? "#785f3e"
                    : biome === "volcanic" ? "#4a3335"
                        : biome === "astral" ? "#463d75" : "#5b5661";
                const topColor = biome === "clockwork" ? "#ad8a57"
                    : biome === "volcanic" ? "#6b4747"
                        : biome === "astral" ? "#7568ba" : "#78727f";
                context.fillStyle = "rgba(5, 6, 10, 0.44)";
                context.fillRect(x + 5, y + prop.height - 2, prop.width, 11);
                context.fillStyle = baseColor;
                context.fillRect(x, y, prop.width, prop.height);
                context.fillStyle = topColor;
                context.fillRect(x + 3, y + 2, prop.width - 6, 6);
                if (biome === "astral" || biome === "clockwork") {
                    context.fillStyle = biome === "astral" ? "#9ad8ff" : "#ffd175";
                    context.fillRect(x + prop.width / 2 - 3, y + prop.height / 2 - 3, 6, 6);
                }
                context.restore();
                return;
            }

            context.fillStyle = "rgba(12, 20, 16, 0.32)";
            context.beginPath();
            context.ellipse(x + 2, y + 25, 20, 10, 0, 0, Math.PI * 2);
            context.fill();

            if (biome === "desert") {
                if (prop.variant === 0) {
                    context.fillStyle = "#a37b45";
                    context.beginPath();
                    context.moveTo(x - 12, y + 24);
                    context.lineTo(x - 7, y - 16);
                    context.lineTo(x, y - 26);
                    context.lineTo(x + 7, y - 16);
                    context.lineTo(x + 12, y + 24);
                    context.closePath();
                    context.fill();
                    context.fillStyle = "#f2cf7e";
                    context.fillRect(x - 2, y - 8, 4, 14);
                } else {
                    context.fillStyle = "#7a5b3a";
                    context.fillRect(x - 4, y - 4, 8, 28);
                    context.fillStyle = "#4d7d44";
                    for (let a = 0; a < 5; a += 1) {
                        const ang = (a / 5) * Math.PI * 2;
                        context.beginPath();
                        context.ellipse(x + Math.cos(ang) * 14, y - 8 + Math.sin(ang) * 7, 13, 5, ang, 0, Math.PI * 2);
                        context.fill();
                    }
                }
            } else if (biome === "frost") {
                if (prop.variant === 0) {
                    context.fillStyle = "#bfe8ff";
                    context.beginPath();
                    context.moveTo(x - 13, y + 22);
                    context.lineTo(x, y - 25);
                    context.lineTo(x + 13, y + 22);
                    context.closePath();
                    context.fill();
                    context.fillStyle = "#ffffff";
                    context.fillRect(x - 2, y - 14, 4, 24);
                } else {
                    context.fillStyle = "#4d3e33";
                    context.fillRect(x - 4, y + 4, 8, 22);
                    context.fillStyle = "#35585c";
                    context.beginPath();
                    context.moveTo(x - 22, y + 10);
                    context.lineTo(x, y - 26);
                    context.lineTo(x + 22, y + 10);
                    context.closePath();
                    context.fill();
                    context.fillStyle = "#eef8ff";
                    context.beginPath();
                    context.moveTo(x - 14, y - 3);
                    context.lineTo(x, y - 26);
                    context.lineTo(x + 14, y - 3);
                    context.closePath();
                    context.fill();
                }
            } else if (biome === "swamp") {
                context.fillStyle = "#3c352a";
                context.fillRect(x - 6, y - 2, 12, 28);
                context.fillStyle = "#2b4a34";
                context.beginPath();
                context.arc(x, y - 10, 23, 0, Math.PI * 2);
                context.fill();
                context.fillStyle = "#7bd474";
                context.beginPath();
                context.arc(x + 8, y + 18, 5 + Math.sin(time / 400 + x) * 1.2, 0, Math.PI * 2);
                context.fill();
            } else {
                const inForest = biome === "forest";
                context.fillStyle = inForest ? "#4e4233" : "#594536";
                context.fillRect(x - 5, y + 1, 10, 27);
                context.fillStyle = inForest ? "#172d24" : "#324d39";
                context.beginPath();
                context.arc(x, y - 8, 23, 0, Math.PI * 2);
                context.fill();
                context.fillStyle = inForest ? "#254333" : "#487046";
                context.beginPath();
                context.arc(x - 7, y - 14, 16, 0, Math.PI * 2);
                context.fill();
                if (biome === "meadow" && prop.variant === 1) {
                    context.fillStyle = "#f2c66d";
                    context.beginPath();
                    context.arc(x + 6, y - 8, 3, 0, Math.PI * 2);
                    context.arc(x - 8, y - 5, 2.5, 0, Math.PI * 2);
                    context.fill();
                }
            }
            context.restore();
        }

        function drawTorch(x, y, time, index, biome) {
            const flicker = Math.sin(time / 90 + index * 1.8);
            const flameColor = biome === "astral" ? "#7ec8ff" : biome === "clockwork" ? "#ffbe55" : "#ff873f";
            context.save();
            context.shadowColor = flameColor;
            context.shadowBlur = 18 + flicker * 4;
            context.fillStyle = "rgba(240, 155, 82, 0.14)";
            context.beginPath();
            context.arc(x, y - 8, 30 + flicker * 2, 0, Math.PI * 2);
            context.fill();
            context.shadowBlur = 0;
            context.fillStyle = "#61503d";
            context.fillRect(x - 3, y - 8, 6, 20);
            context.fillStyle = flameColor;
            context.beginPath();
            context.arc(x, y - 14, 6 + Math.abs(flicker) * 1.5, 0, Math.PI * 2);
            context.fill();
            context.restore();
        }

        function drawWaystone(ws, time) {
            if (!ws) return;
            const pulse = 0.78 + (Math.sin(time / 240) + 1) * 0.14;
            context.save();
            context.fillStyle = "rgba(12, 20, 28, 0.45)";
            context.beginPath();
            context.ellipse(ws.x, ws.y + 14, 22, 9, 0, 0, Math.PI * 2);
            context.fill();

            context.strokeStyle = "rgba(116, 220, 255, 0.55)";
            context.lineWidth = 2;
            context.beginPath();
            context.ellipse(ws.x, ws.y + 12, 18 * pulse, 7 * pulse, 0, 0, Math.PI * 2);
            context.stroke();

            context.shadowColor = "#63d8ff";
            context.shadowBlur = 16 * pulse;
            context.fillStyle = "#2e4d63";
            context.beginPath();
            context.moveTo(ws.x - 11, ws.y + 12);
            context.lineTo(ws.x - 8, ws.y - 14);
            context.lineTo(ws.x, ws.y - 26);
            context.lineTo(ws.x + 8, ws.y - 14);
            context.lineTo(ws.x + 11, ws.y + 12);
            context.closePath();
            context.fill();

            context.fillStyle = "#8ce8ff";
            context.beginPath();
            context.moveTo(ws.x, ws.y - 18);
            context.lineTo(ws.x + 5, ws.y - 6);
            context.lineTo(ws.x, ws.y + 5);
            context.lineTo(ws.x - 5, ws.y - 6);
            context.closePath();
            context.fill();
            context.shadowBlur = 0;

            context.fillStyle = "#d9f6ff";
            context.font = "bold 9px Arial, sans-serif";
            context.textAlign = "center";
            context.fillText("Waystone", ws.x, ws.y - 32);
            context.restore();
        }

        function drawPuzzleAltar(puzzle, solved, time) {
            const pulse = solved ? 1 : 0.75 + (Math.sin(time / 220) + 1) * 0.15;
            const color = solved ? "#85c872" : "#e8b954";
            context.save();
            context.strokeStyle = color;
            context.lineWidth = 3;
            context.shadowColor = color;
            context.shadowBlur = solved ? 6 : 16 * pulse;
            context.beginPath();
            context.ellipse(puzzle.x, puzzle.y + 4, 26, 15, 0, 0, Math.PI * 2);
            context.stroke();

            context.fillStyle = "#3c3845";
            context.fillRect(puzzle.x - 14, puzzle.y - 14, 28, 22);
            context.fillStyle = color;
            context.font = "bold 14px Georgia, serif";
            context.textAlign = "center";
            context.fillText(solved ? "✓" : "◈", puzzle.x, puzzle.y + 2);
            context.shadowBlur = 0;

            context.fillStyle = "#f5e8c8";
            context.font = "bold 9px Arial, sans-serif";
            context.fillText(solved ? `${puzzle.title} (Solved)` : puzzle.title, puzzle.x, puzzle.y - 22);
            context.restore();
        }

        function drawTreasureChest(chest, opened, time) {
            const glow = opened ? 0 : 0.65 + (Math.sin(time / 300) + 1) * 0.2;
            context.save();
            context.fillStyle = "rgba(6, 5, 10, 0.55)";
            context.beginPath();
            context.ellipse(chest.x, chest.y + 8, 25, 9, 0, 0, Math.PI * 2);
            context.fill();
            if (!opened) {
                context.shadowColor = "#f4c95f";
                context.shadowBlur = 15 * glow;
            }
            context.fillStyle = opened ? "#654a2c" : "#9c6528";
            context.fillRect(chest.x - 18, chest.y - 9, 36, 19);
            context.shadowBlur = 0;
            context.strokeStyle = "#f0c95e";
            context.lineWidth = 2.5;
            context.strokeRect(chest.x - 18, chest.y - 9, 36, 19);
            context.fillStyle = "#f5d477";
            context.fillRect(chest.x - 3, chest.y - 5, 6, 9);
            context.fillStyle = opened ? "#bfb59b" : "#f6e7c1";
            context.font = "bold 9px Arial, sans-serif";
            context.textAlign = "center";
            context.fillText(opened ? "OPENED" : "Treasure Chest", chest.x, chest.y - 16);
            context.restore();
        }

        function drawWorldEvents(time, worldEvent) {
            if (!worldEvent || worldEvent.claimed) return;
            const { type, x, y } = worldEvent;
            context.save();

            if (type === "treasure_goblin") {
                const hop = Math.abs(Math.sin(time / 120)) * 5;
                context.fillStyle = "rgba(15, 15, 8, 0.45)";
                context.beginPath();
                context.ellipse(x, y + 12, 16, 6, 0, 0, Math.PI * 2);
                context.fill();

                context.shadowColor = "#ffd95c";
                context.shadowBlur = 16;
                context.fillStyle = "#d99f26";
                context.beginPath();
                context.arc(x - 6, y - 2 - hop, 10, 0, Math.PI * 2);
                context.fill();
                context.fillStyle = "#5d8c3e";
                context.beginPath();
                context.arc(x + 3, y - hop, 9, 0, Math.PI * 2);
                context.fill();
                context.fillStyle = "#fff199";
                context.fillRect(x + 1, y - 3 - hop, 3, 2);
                context.fillRect(x + 6, y - 3 - hop, 3, 2);
                context.shadowBlur = 0;

                context.fillStyle = "#ffe580";
                context.font = "bold 9px Arial, sans-serif";
                context.textAlign = "center";
                context.fillText("★ Treasure Goblin!", x, y - 21 - hop);
            } else if (type === "fortune_shrine") {
                const glow = 0.75 + (Math.sin(time / 240) + 1) * 0.14;
                context.shadowColor = "#ffe896";
                context.shadowBlur = 20 * glow;
                context.strokeStyle = "#f2d67c";
                context.lineWidth = 2.5;
                context.beginPath();
                context.ellipse(x, y + 10, 22, 10, 0, 0, Math.PI * 2);
                context.stroke();

                context.fillStyle = "#e8e0cf";
                context.fillRect(x - 10, y - 16, 20, 24);
                context.fillStyle = "#ffdf73";
                context.beginPath();
                context.arc(x, y - 22 + Math.sin(time / 300) * 3, 6, 0, Math.PI * 2);
                context.fill();
                context.shadowBlur = 0;

                context.fillStyle = "#fff4cc";
                context.font = "bold 9px Arial, sans-serif";
                context.textAlign = "center";
                context.fillText("Shrine of Fortune", x, y - 34);
            }

            context.restore();
        }

        function drawNpc(npc, time) {
            const bob = Math.sin(time / 520 + npc.x) * 1.4;
            const x = npc.x;
            const y = npc.y + bob;
            const outfit = {
                elder: "#66513b",
                merchant: "#3c615c",
                blacksmith: "#6e382c",
                sage: "#4a4378",
                captain: "#35536e",
                scholar: "#876532",
                alchemist: "#3b5e3f"
            }[npc.palette] || "#54524c";

            context.save();
            context.fillStyle = "rgba(18, 26, 22, 0.36)";
            context.beginPath();
            context.ellipse(x, npc.y + 11, 14, 6, 0, 0, Math.PI * 2);
            context.fill();

            context.fillStyle = outfit;
            context.beginPath();
            context.moveTo(x - 12, y + 12);
            context.lineTo(x - 9, y - 3);
            context.lineTo(x + 9, y - 3);
            context.lineTo(x + 12, y + 12);
            context.closePath();
            context.fill();

            context.fillStyle = "#d6b78a";
            context.beginPath();
            context.arc(x, y - 10, 7, 0, Math.PI * 2);
            context.fill();

            const badge = npc.role === "blacksmith" ? "⚒"
                : npc.role === "merchant" ? "⛃"
                    : npc.role === "healer" ? "✚" : "!";
            const iconY = y - 32 + Math.sin(time / 300) * 1.8;
            context.fillStyle = "rgba(25, 31, 27, 0.92)";
            context.beginPath();
            context.arc(x, iconY, 10, 0, Math.PI * 2);
            context.fill();
            context.strokeStyle = "#e0bc63";
            context.lineWidth = 1.5;
            context.stroke();
            context.fillStyle = "#f7d97e";
            context.font = "bold 12px Arial, sans-serif";
            context.textAlign = "center";
            context.textBaseline = "middle";
            context.fillText(badge, x, iconY + 0.5);

            context.fillStyle = "#fff3d6";
            context.font = "bold 10px Arial, sans-serif";
            context.fillText(npc.name, x, y + 23);
            context.restore();
        }

        /**
         * Advanced Ceremonial Eclipse Gate in Emerald Village (Stage 2 Portal).
         * Shows 10 Sovereign Seal crystals lighting up as Stage 1 bosses fall,
         * and erupts into a counter-rotating prismatic dimensional rift at 10/10!
         */
        function drawAdvancedStage2Portal(portal, sealStatus, time) {
            const { x, y } = portal;
            const seals = Array.isArray(sealStatus?.seals) ? sealStatus.seals : [];
            const broken = Number(sealStatus?.brokenCount || 0);
            const required = Number(sealStatus?.requiredCount || 10);
            const unlocked = Boolean(sealStatus?.unlocked);

            context.save();
            context.translate(x, y);

            // Ceremonial stone dais & summoning floor circle
            const daisGrad = context.createRadialGradient(0, 0, 8, 0, 0, 58);
            if (unlocked) {
                daisGrad.addColorStop(0, "rgba(196, 130, 255, 0.42)");
                daisGrad.addColorStop(0.55, "rgba(74, 48, 128, 0.28)");
                daisGrad.addColorStop(1, "rgba(16, 12, 28, 0)");
            } else {
                daisGrad.addColorStop(0, "rgba(42, 38, 52, 0.55)");
                daisGrad.addColorStop(1, "rgba(16, 12, 28, 0)");
            }
            context.fillStyle = daisGrad;
            context.beginPath();
            context.arc(0, 0, 58, 0, Math.PI * 2);
            context.fill();

            // Rotating octagram sigil ring
            context.save();
            context.rotate(unlocked ? time / 1400 : time / 6000);
            context.strokeStyle = unlocked ? "rgba(255, 214, 102, 0.72)" : "rgba(130, 122, 145, 0.42)";
            context.lineWidth = unlocked ? 1.8 : 1.2;
            context.beginPath();
            context.arc(0, 0, 44, 0, Math.PI * 2);
            context.stroke();
            for (let i = 0; i < 8; i += 1) {
                const a = (i * Math.PI) / 4;
                const b = ((i + 3) * Math.PI) / 4;
                context.beginPath();
                context.moveTo(Math.cos(a) * 42, Math.sin(a) * 42);
                context.lineTo(Math.cos(b) * 42, Math.sin(b) * 42);
                context.stroke();
            }
            context.restore();

            // Twin flanking levitating rune monolith pillars
            const hoverP = unlocked ? Math.sin(time / 340) * 3.5 : 0;
            [-46, 46].forEach((px) => {
                context.fillStyle = unlocked ? "#3a2e52" : "#3a3842";
                context.strokeStyle = unlocked ? "#e8c468" : "#6e6a78";
                context.lineWidth = 1.5;
                context.beginPath();
                context.moveTo(px - 6, 16 + hoverP);
                context.lineTo(px - 4, -20 + hoverP);
                context.lineTo(px, -28 + hoverP);
                context.lineTo(px + 4, -20 + hoverP);
                context.lineTo(px + 6, 16 + hoverP);
                context.closePath();
                context.fill();
                context.stroke();
                if (unlocked) {
                    context.fillStyle = "#7cf2ff";
                    context.shadowColor = "#7cf2ff";
                    context.shadowBlur = 10;
                    context.fillRect(px - 1.5, -14 + hoverP, 3, 20);
                    context.shadowBlur = 0;
                }
            });

            // Counter-rotating arcane rings + prismatic vortex core
            if (unlocked) {
                const pulse = 0.92 + Math.sin(time / 220) * 0.08;
                context.save();
                context.rotate(-time / 650);
                context.strokeStyle = "#d47cff";
                context.shadowColor = "#c85cff";
                context.shadowBlur = 18;
                context.lineWidth = 3.5;
                context.setLineDash([14, 7]);
                context.beginPath();
                context.arc(0, 0, 31 * pulse, 0, Math.PI * 2);
                context.stroke();
                context.restore();

                context.save();
                context.rotate(time / 480);
                context.strokeStyle = "#ffe078";
                context.shadowColor = "#ffd452";
                context.shadowBlur = 14;
                context.lineWidth = 2.4;
                context.setLineDash([9, 8]);
                context.beginPath();
                context.arc(0, 0, 23 * pulse, 0, Math.PI * 2);
                context.stroke();
                context.restore();

                // Prismatic core swirl
                const vortex = context.createRadialGradient(0, 0, 2, 0, 0, 22 * pulse);
                vortex.addColorStop(0, "#ffffff");
                vortex.addColorStop(0.32, "#7cf4ff");
                vortex.addColorStop(0.7, "#b65cff");
                vortex.addColorStop(1, "rgba(38, 16, 68, 0.9)");
                context.fillStyle = vortex;
                context.beginPath();
                context.arc(0, 0, 21 * pulse, 0, Math.PI * 2);
                context.fill();

                // Animated cyan-magenta lightning arcs
                context.strokeStyle = "#fff5d1";
                context.lineWidth = 1.4;
                for (let i = 0; i < 3; i += 1) {
                    const ang = (time / 280) + i * ((Math.PI * 2) / 3);
                    context.beginPath();
                    context.moveTo(Math.cos(ang) * 14, Math.sin(ang) * 14);
                    context.lineTo(Math.cos(ang + 0.35) * 28, Math.sin(ang + 0.35) * 28);
                    context.lineTo(Math.cos(ang + 0.15) * 38, Math.sin(ang + 0.15) * 38);
                    context.stroke();
                }
            } else {
                // Dormant sealed stone ring
                context.strokeStyle = "#6c6778";
                context.lineWidth = 4;
                context.beginPath();
                context.arc(0, 0, 27, 0, Math.PI * 2);
                context.stroke();
                context.fillStyle = "rgba(18, 16, 26, 0.85)";
                context.beginPath();
                context.arc(0, 0, 23, 0, Math.PI * 2);
                context.fill();
                context.fillStyle = "#b8b0c4";
                context.font = "bold 14px Arial, sans-serif";
                context.textAlign = "center";
                context.textBaseline = "middle";
                context.fillText("🔒", 0, 0);
            }

            // 10 Orbiting Sovereign Seal Crystals (reflect real Stage 1 boss kills!)
            const totalOrbs = Math.max(10, seals.length || 10);
            for (let i = 0; i < totalOrbs; i += 1) {
                const orbAng = (unlocked ? time / 900 : 0) + (i * Math.PI * 2) / totalOrbs - Math.PI / 2;
                const ox = Math.cos(orbAng) * 36;
                const oy = Math.sin(orbAng) * 36;
                const seal = seals[i];
                const lit = Boolean(seal?.defeated);
                context.save();
                if (lit) {
                    context.fillStyle = seal.color || "#ffe078";
                    context.shadowColor = seal.color || "#ffe078";
                    context.shadowBlur = 10;
                } else {
                    context.fillStyle = "#2d2938";
                }
                context.strokeStyle = lit ? "#ffffff" : "#5e576c";
                context.lineWidth = 1;
                context.beginPath();
                context.arc(ox, oy, lit ? 4.2 : 3.2, 0, Math.PI * 2);
                context.fill();
                context.stroke();
                context.restore();
            }

            // Gate label banner
            context.textAlign = "center";
            context.textBaseline = "middle";
            context.font = "bold 10px Arial, sans-serif";
            context.fillStyle = "rgba(12, 10, 20, 0.78)";
            const labelText = unlocked ? "✦ STAGE 2: ECLIPSE GATE ✦" : `Eclipse Gate (${broken}/${required} Seals)`;
            context.fillRect(-78, -60, 156, 17);
            context.strokeStyle = unlocked ? "#ffd86b" : "#706a7c";
            context.lineWidth = 1;
            context.strokeRect(-78, -60, 156, 17);
            context.fillStyle = unlocked ? "#fff2b8" : "#d8d0e0";
            context.fillText(labelText, 0, -51.5);
            context.restore();
        }

        function drawPortal(portal, locked, time, stage2Status = null) {
            if (portal.gate === "stage2_eclipse") {
                drawAdvancedStage2Portal(portal, stage2Status, time);
                return;
            }
            const { x, y, direction, targetMapName, gate } = portal;
            const pulse = 0.82 + (Math.sin(time / 250) + 1) * 0.11;
            const isGated = Boolean(gate);
            const glow = locked ? "#77747b" : isGated ? "#b482eb" : "#e5cf82";

            context.save();
            context.shadowColor = glow;
            context.shadowBlur = locked ? 2 : 16 * pulse;
            context.strokeStyle = glow;
            context.lineWidth = 4.5;
            const rx = (direction === "north" || direction === "south") ? 22 * pulse : 13 * pulse;
            const ry = (direction === "north" || direction === "south") ? 12 * pulse : 22 * pulse;
            context.beginPath();
            context.ellipse(x, y, rx, ry, 0, 0, Math.PI * 2);
            context.stroke();
            context.shadowBlur = 0;

            const arrow = { east: "→", west: "←", north: "↑", south: "↓" }[direction] || "•";
            context.fillStyle = "#fff1c7";
            context.font = "bold 13px Arial, sans-serif";
            context.textAlign = "center";
            context.textBaseline = "middle";
            context.fillText(locked ? "🔒" : arrow, x, y);

            context.font = "bold 10px Arial, sans-serif";
            const labelX = direction === "east" ? x - 22 : direction === "west" ? x + 22 : x;
            const labelY = direction === "north" ? y + 24 : direction === "south" ? y - 22 : y - 28;
            context.textAlign = direction === "east" ? "right" : direction === "west" ? "left" : "center";
            context.fillStyle = locked ? "#cfc6d4" : "#fff2cf";
            context.fillText(locked ? `${targetMapName} (Locked)` : targetMapName, labelX, labelY);
            context.restore();
        }

        function drawTraps(traps, time) {
            (traps || []).forEach((trap, index) => {
                const pulse = 0.78 + (Math.sin(time / 260 + index) + 1) * 0.11;
                const color = trap.type === "embers" ? "rgba(232, 90, 48, 0.36)"
                    : trap.type === "frost" ? "rgba(135, 222, 255, 0.38)"
                        : trap.type === "quicksand" ? "rgba(196, 145, 62, 0.42)"
                            : trap.type === "void" ? "rgba(165, 102, 255, 0.38)"
                                : "rgba(142, 198, 88, 0.32)";
                context.save();
                context.globalAlpha = pulse;
                context.fillStyle = color;
                context.beginPath();
                context.ellipse(trap.x, trap.y, 23, 14, 0, 0, Math.PI * 2);
                context.fill();
                context.strokeStyle = "rgba(240, 232, 214, 0.6)";
                context.lineWidth = 1.6;
                if (trap.type === "spikes") {
                    for (let p = -2; p <= 2; p += 1) {
                        context.beginPath();
                        context.moveTo(trap.x + p * 7, trap.y + 6);
                        context.lineTo(trap.x + p * 7 + 3.5, trap.y - 6);
                        context.lineTo(trap.x + p * 7 + 7, trap.y + 6);
                        context.stroke();
                    }
                } else {
                    context.beginPath();
                    context.ellipse(trap.x, trap.y, 15, 8, 0, 0, Math.PI * 2);
                    context.stroke();
                }
                context.restore();
            });
        }

        function drawEnemy(enemy, time) {
            const isBoss = Boolean(enemy.isBoss);
            if (isBoss && window.RealmBossArt && typeof window.RealmBossArt.drawOverworldBoss === "function") {
                window.RealmBossArt.drawOverworldBoss(context, enemy.x, enemy.y, enemy, time);
                if (enemy.alerted) {
                    context.save();
                    context.fillStyle = "#ffcf56";
                    context.font = "bold 13px Arial, sans-serif";
                    context.textAlign = "center";
                    context.fillText("!", enemy.x, enemy.y - 48);
                    context.restore();
                }
                return;
            }
            const bob = Math.sin(time / (isBoss ? 240 : 320) + Number(enemy.phase || 0)) * (isBoss ? 2.5 : 3.2);
            const x = enemy.x;
            const y = enemy.y - bob;

            context.save();
            context.fillStyle = "rgba(8, 10, 14, 0.48)";
            context.beginPath();
            context.ellipse(x, enemy.y + 13, isBoss ? 26 : 18, 7, 0, 0, Math.PI * 2);
            context.fill();

            if (enemy.name === "Forest Slime") {
                context.fillStyle = "#75b94e";
                context.beginPath();
                context.ellipse(x, y, 17, 13, 0, 0, Math.PI * 2);
                context.fill();
                context.fillStyle = "#1d3324";
                context.fillRect(x - 6, y - 3, 3, 3);
                context.fillRect(x + 3, y - 3, 3, 3);
            } else {
                const aiColors = {
                    boss: "#7a2e46",
                    stalker: "#6e4433",
                    ranged: "#454173",
                    guardian: "#545b63",
                    patrol: "#4a5e44"
                };
                const eyeColors = {
                    boss: "#ff5c77",
                    stalker: "#ffb347",
                    ranged: "#8ae8ff",
                    guardian: "#f0da7a",
                    patrol: "#d9f2a0"
                };
                const ai = isBoss ? "boss" : (enemy.aiType || "patrol");
                if (isBoss) {
                    context.strokeStyle = "rgba(235, 96, 128, 0.48)";
                    context.lineWidth = 3.5;
                    context.beginPath();
                    context.ellipse(x, y, 27, 33, 0, 0, Math.PI * 2);
                    context.stroke();
                }
                context.fillStyle = aiColors[ai] || "#4c4854";
                const w = isBoss ? 36 : 26;
                const h = isBoss ? 40 : 28;
                context.beginPath();
                context.roundRect(x - w / 2, y - h / 2, w, h, isBoss ? 8 : 6);
                context.fill();

                const eye = eyeColors[ai] || "#ffd27d";
                context.fillStyle = eye;
                context.shadowColor = eye;
                context.shadowBlur = 8;
                context.fillRect(x - 7, y - 6, 4, 3);
                context.fillRect(x + 3, y - 6, 4, 3);
                context.shadowBlur = 0;
            }

            if (enemy.alerted) {
                context.fillStyle = "#ffcf56";
                context.font = "bold 13px Arial, sans-serif";
                context.textAlign = "center";
                context.fillText("!", x, y - (isBoss ? 38 : 29));
            }

            context.fillStyle = isBoss ? "#ffd9df" : "#f2e7d3";
            context.font = `${isBoss ? "bold 10px" : "9px"} Arial, sans-serif`;
            context.textAlign = "center";
            context.fillText(enemy.name, x, y - (isBoss ? 25 : 18));
            context.restore();
        }

        function drawAmbientParticles(palette, time) {
            context.save();
            context.fillStyle = palette.particle;
            for (let i = 0; i < 16; i += 1) {
                const px = (i * 137 + Math.sin(time / 900 + i) * 38 + (time / 45) * (i % 2 ? 1 : -0.5) + width * 4) % width;
                const py = (i * 89 + (time / 35) * ((i % 3) * 0.4 + 0.3)) % height;
                context.beginPath();
                context.arc(px, py, (i % 2) + 1.4, 0, Math.PI * 2);
                context.fill();
            }
            context.restore();
        }

        function drawCompanion(time, companionState) {
            if (!companionState || !companionState.key) return;
            const { key, x, y } = companionState;
            const hover = Math.sin(time / 220) * 3.5;

            context.save();
            if (key === "wisp") {
                context.shadowColor = "#7ff7c8";
                context.shadowBlur = 16;
                context.fillStyle = "#a3ffda";
                context.beginPath();
                context.arc(x, y - 6 + hover, 6, 0, Math.PI * 2);
                context.fill();
                context.fillStyle = "#ffffff";
                context.beginPath();
                context.arc(x - 1.5, y - 7.5 + hover, 2.2, 0, Math.PI * 2);
                context.fill();
            } else if (key === "wolf") {
                context.fillStyle = "rgba(10, 18, 24, 0.35)";
                context.beginPath();
                context.ellipse(x, y + 6, 9, 4, 0, 0, Math.PI * 2);
                context.fill();
                context.fillStyle = "#ccebff";
                context.beginPath();
                context.ellipse(x, y, 9, 6, 0, 0, Math.PI * 2);
                context.fill();
                context.fillStyle = "#6cc8ff";
                context.fillRect(x - 4, y - 2, 2.5, 2);
                context.fillRect(x + 2, y - 2, 2.5, 2);
            } else if (key === "owl") {
                const flap = Math.sin(time / 120) * 4;
                context.fillStyle = "#cfa042";
                context.beginPath();
                context.ellipse(x, y - 10 + hover, 7, 6, 0, 0, Math.PI * 2);
                context.fill();
                context.fillStyle = "#f2cb6d";
                context.fillRect(x - 12, y - 12 + hover + flap * 0.4, 6, 3);
                context.fillRect(x + 6, y - 12 + hover - flap * 0.4, 6, 3);
                context.fillStyle = "#7cf0ff";
                context.fillRect(x - 3, y - 12 + hover, 2, 2);
                context.fillRect(x + 1, y - 12 + hover, 2, 2);
            } else if (key === "drake") {
                context.shadowColor = "#ff783f";
                context.shadowBlur = 12;
                context.fillStyle = "#b83d27";
                context.beginPath();
                context.ellipse(x, y - 6 + hover, 8, 6.5, 0, 0, Math.PI * 2);
                context.fill();
                context.fillStyle = "#ffd15c";
                context.beginPath();
                context.arc(x - 9, y - 5 + hover, 3, 0, Math.PI * 2);
                context.fill();
                context.fillRect(x + 2, y - 9 + hover, 2.5, 2);
            } else if (key === "hirono") {
                // Mini Little Nowhere keepsake companion
                context.fillStyle = "#3c4238";
                context.beginPath();
                context.moveTo(x - 6, y + 7 + hover);
                context.lineTo(x - 4, y - 4 + hover);
                context.lineTo(x + 4, y - 4 + hover);
                context.lineTo(x + 6, y + 7 + hover);
                context.closePath();
                context.fill();
                context.fillStyle = "#f2e8d5";
                context.beginPath();
                context.arc(x, y - 9 + hover, 6.2, 0, Math.PI * 2);
                context.fill();
                context.fillStyle = "#2b2829";
                context.beginPath();
                context.arc(x, y - 10.5 + hover, 6.3, Math.PI, Math.PI * 2);
                context.fill();
                context.fillStyle = "#f2c969";
                context.beginPath();
                context.moveTo(x - 4, y - 15 + hover);
                context.lineTo(x, y - 20 + hover);
                context.lineTo(x + 4, y - 15 + hover);
                context.closePath();
                context.fill();
                context.shadowColor = "#ffd166";
                context.shadowBlur = 10;
                context.fillStyle = "#ffe699";
                context.beginPath();
                context.arc(x - 9, y - 2 + hover, 2.6, 0, Math.PI * 2);
                context.fill();
            }
            context.restore();
        }

        function drawAtmosphereAndLighting(time, layout, player, companionState) {
            const palette = BIOME_PALETTES[layout.biome] || BIOME_PALETTES.meadow;
            // Subtle living Day/Night cycle for outdoor regions, persistent mood for dungeons
            const dayWave = (Math.sin(time / 22000) + 1) * 0.5;
            const alpha = Math.min(0.32, (palette.darkness || 0.06) + dayWave * 0.09);
            if (alpha <= 0.02) return;

            context.save();
            const isIndoor = ["ruins", "volcanic", "astral", "clockwork"].includes(layout.biome);
            context.fillStyle = isIndoor
                ? `rgba(10, 8, 22, ${alpha})`
                : `rgba(18, 26, 48, ${alpha * 0.72})`;
            context.fillRect(0, 0, width, height);

            // Warm lantern glow pools around hero, torches, waystone & wisp
            if (typeof context.createRadialGradient === "function") {
                const addLight = (lx, ly, radius, color) => {
                    const grad = context.createRadialGradient(lx, ly, 4, lx, ly, radius);
                    grad.addColorStop(0, color);
                    grad.addColorStop(1, "rgba(0,0,0,0)");
                    context.fillStyle = grad;
                    context.beginPath();
                    context.arc(lx, ly, radius, 0, Math.PI * 2);
                    context.fill();
                };

                context.globalCompositeOperation = "lighter";
                addLight(player.x, player.y, companionState?.key === "wisp" ? 130 : 88, "rgba(255, 225, 165, 0.14)");
                if (layout.waystone) {
                    addLight(layout.waystone.x, layout.waystone.y - 6, 95, "rgba(110, 224, 255, 0.18)");
                }
                layout.torches.forEach((t) => addLight(t.x, t.y - 10, 85, "rgba(255, 165, 80, 0.16)"));
            }
            context.restore();
        }

        function drawFloatingTexts(floatingTexts) {
            if (!Array.isArray(floatingTexts) || floatingTexts.length === 0) return;
            context.save();
            context.textAlign = "center";
            floatingTexts.forEach((ft) => {
                const lifeRatio = Math.max(0, 1 - ft.age / ft.maxAge);
                context.globalAlpha = lifeRatio;
                context.font = `bold ${ft.size || 13}px Arial, sans-serif`;
                context.fillStyle = "#0e120f";
                context.fillText(ft.text, ft.x + 1, ft.y + 1);
                context.fillStyle = ft.color || "#ffe88a";
                context.fillText(ft.text, ft.x, ft.y);
            });
            context.restore();
        }

        function drawMiniMap(layout, player, enemies, openedTreasures, solvedPuzzles, worldEvent, activeCompanion) {
            const mw = 116;
            const mh = 87;
            const mx = width - mw - 12;
            const my = 12;
            const sx = mw / width;
            const sy = mh / height;
            const owlActive = activeCompanion === "owl";

            context.save();
            context.fillStyle = "rgba(14, 19, 18, 0.78)";
            context.strokeStyle = owlActive ? "rgba(255, 210, 102, 0.9)" : "rgba(212, 178, 106, 0.65)";
            context.lineWidth = owlActive ? 2 : 1.5;
            context.fillRect(mx, my, mw, mh);
            context.strokeRect(mx, my, mw, mh);

            layout.portals.forEach((p) => {
                context.fillStyle = "#f2d675";
                context.fillRect(mx + p.x * sx - 2, my + p.y * sy - 2, 4, 4);
            });
            if (layout.waystone) {
                context.fillStyle = "#6ee2ff";
                context.fillRect(mx + layout.waystone.x * sx - 2.5, my + layout.waystone.y * sy - 2.5, 5, 5);
            }
            layout.npcs.forEach((n) => {
                context.fillStyle = "#86e38e";
                context.fillRect(mx + n.x * sx - 2, my + n.y * sy - 2, 4, 4);
            });
            layout.treasures.forEach((c) => {
                if (!openedTreasures.has(c.key)) {
                    context.fillStyle = "#ffb84d";
                    const sz = owlActive ? 5.5 : 4;
                    context.fillRect(mx + c.x * sx - sz / 2, my + c.y * sy - sz / 2, sz, sz);
                }
            });
            layout.puzzles.forEach((pz) => {
                if (!solvedPuzzles.has(pz.key)) {
                    context.fillStyle = "#d99bff";
                    const sz = owlActive ? 5.5 : 4;
                    context.fillRect(mx + pz.x * sx - sz / 2, my + pz.y * sy - sz / 2, sz, sz);
                }
            });
            if (worldEvent && !worldEvent.claimed) {
                context.fillStyle = worldEvent.type === "treasure_goblin" ? "#ffe966" : "#fff5cf";
                context.beginPath();
                context.arc(mx + worldEvent.x * sx, my + worldEvent.y * sy, 3.2, 0, Math.PI * 2);
                context.fill();
            }
            enemies.forEach((e) => {
                context.fillStyle = e.isBoss ? "#ff4f6d" : "#e86f58";
                context.fillRect(mx + e.x * sx - 1.5, my + e.y * sy - 1.5, 3, 3);
            });
            context.fillStyle = "#ffffff";
            context.beginPath();
            context.arc(mx + player.x * sx, my + player.y * sy, 2.8, 0, Math.PI * 2);
            context.fill();
            context.restore();
        }

        function drawWorld(time, state) {
            const layout = world.getMapLayout(state.currentMapId);
            const palette = BIOME_PALETTES[layout.biome] || BIOME_PALETTES.meadow;

            context.fillStyle = palette.bg;
            context.fillRect(0, 0, width, height);

            for (let row = 0; row < height / tileSize; row += 1) {
                for (let col = 0; col < width / tileSize; col += 1) {
                    const variation = (col * 17 + row * 31 + layout.id) % palette.tiles.length;
                    context.fillStyle = palette.tiles[variation];
                    context.fillRect(col * tileSize, row * tileSize, tileSize, tileSize);

                    if ((col * 7 + row * 13) % 4 === 0) {
                        context.fillStyle = palette.speckle;
                        context.fillRect(col * tileSize + 9, row * tileSize + 12, 3, 3);
                        context.fillRect(col * tileSize + 26, row * tileSize + 28, 2, 2);
                    }
                    if (palette.grid) {
                        context.strokeStyle = "rgba(10, 11, 16, 0.28)";
                        context.lineWidth = 1;
                        context.strokeRect(col * tileSize + 0.5, row * tileSize + 0.5, tileSize - 1, tileSize - 1);
                    }
                }
            }

            drawPortalRoads(layout, palette);
            if (layout.id === 1) {
                drawPondAndVillageHub(time);
            }

            layout.props.forEach((prop) => drawBiomeProp(prop, time));
            layout.torches.forEach((t, i) => drawTorch(t.x, t.y, time, i, layout.biome));
            drawTraps(state.traps, time);
            drawWaystone(layout.waystone, time);

            layout.puzzles.forEach((pz) => drawPuzzleAltar(pz, state.solvedPuzzles.has(pz.key), time));
            layout.treasures.forEach((ch) => drawTreasureChest(ch, state.openedTreasures.has(ch.key), time));
            drawWorldEvents(time, state.worldEvent);
            layout.npcs.forEach((npc) => drawNpc(npc, time));

            layout.portals.forEach((portal) => {
                const locked = (portal.gate === "dark_ruins" && !state.darkRuinsUnlocked) ||
                    (portal.gate === "ashen_citadel" && !state.ashenCitadelUnlocked) ||
                    (portal.gate === "astral_sanctum" && !state.astralUnlocked) ||
                    (portal.gate === "stage2_eclipse" && !state.stage2Status?.unlocked);
                drawPortal(portal, locked, time, state.stage2Status);
            });

            state.enemies.forEach((enemy) => drawEnemy(enemy, time));
            drawCompanion(time, state.companionState);
            drawAmbientParticles(palette, time);
            drawAtmosphereAndLighting(time, layout, state.player, state.companionState);
            drawMiniMap(
                layout,
                state.player,
                state.enemies,
                state.openedTreasures,
                state.solvedPuzzles,
                state.worldEvent,
                state.companionState?.key
            );
        }

        function drawPlayer(time, player, playerName, playerState = null, dashTrail = []) {
            // Dash dust trail
            if (Array.isArray(dashTrail) && dashTrail.length > 0) {
                context.save();
                dashTrail.forEach((p) => {
                    context.globalAlpha = Math.max(0, 1 - p.age / p.maxAge) * 0.55;
                    context.fillStyle = "#ffe8a6";
                    context.beginPath();
                    context.arc(p.x, p.y, 7 * (1 - p.age / p.maxAge) + 2, 0, Math.PI * 2);
                    context.fill();
                });
                context.restore();
            }

            const bob = player.moving ? Math.sin(player.walkTime * 13) * 2 : 0;
            const x = player.x;
            const y = player.y + bob;
            const heroClass = playerState?.heroClass || "knight";
            const tunicColor = {
                knight: "#284538",
                rogue: "#2b2838",
                mage: "#293c69",
                warden: "#2f5732"
            }[heroClass] || "#284538";

            context.save();
            // Dash cooldown ring under hero feet
            if (player.dashCooldown > 0 && player.dashCooldownMax > 0) {
                const ratio = 1 - (player.dashCooldown / player.dashCooldownMax);
                context.strokeStyle = "rgba(126, 224, 255, 0.7)";
                context.lineWidth = 2;
                context.beginPath();
                context.arc(x, player.y + 8, 16, -Math.PI / 2, -Math.PI / 2 + Math.PI * 2 * ratio);
                context.stroke();
            }

            context.fillStyle = "rgba(20, 28, 22, 0.38)";
            context.beginPath();
            context.ellipse(x, player.y + 10, 13, 6, 0, 0, Math.PI * 2);
            context.fill();

            // Visible Equipped Shield (left hand)
            const shieldVis = playerState?.shieldVisual;
            if (shieldVis) {
                context.fillStyle = TIER_COLORS[shieldVis.tier] || "#a99e8d";
                context.strokeStyle = "#f2d47e";
                context.lineWidth = 1.5;
                context.beginPath();
                context.roundRect(x - 16, y - 3, 9, 13, 3);
                context.fill();
                context.stroke();
            }

            // Hero body & head
            context.fillStyle = tunicColor;
            context.beginPath();
            context.ellipse(x, y + 5, 10, 13, 0, 0, Math.PI * 2);
            context.fill();
            context.fillStyle = "#c99f5e";
            context.beginPath();
            context.arc(x, y - 8, 8, 0, Math.PI * 2);
            context.fill();
            context.fillStyle = "#e3cfa6";
            context.beginPath();
            context.arc(x, y - 10, 6, Math.PI, Math.PI * 2);
            context.fill();

            // Visible Equipped Weapon (right hand)
            const weapVis = playerState?.weaponVisual;
            if (weapVis) {
                const bladeColor = weapVis.element && weapVis.element !== "none"
                    ? (ELEMENT_COLORS[weapVis.element] || "#e5e5e5")
                    : (TIER_COLORS[weapVis.tier] || "#d4cfc4");
                const swing = player.moving ? Math.sin(player.walkTime * 13) * 0.25 : 0;
                context.save();
                context.translate(x + 12, y + 1);
                context.rotate(-0.45 + swing);
                if (weapVis.element && weapVis.element !== "none") {
                    context.shadowColor = bladeColor;
                    context.shadowBlur = 10;
                }
                context.fillStyle = bladeColor;
                const bladeLen = 14 + Math.min(8, (weapVis.tier || 1) * 1.4);
                context.fillRect(-2, -bladeLen, 4, bladeLen);
                context.fillStyle = "#c99a43";
                context.fillRect(-5, -2, 10, 3);
                context.restore();
            }

            const dir = { up: [0, -1], down: [0, 1], left: [-1, 0], right: [1, 0] }[player.facing] || [0, 1];
            context.fillStyle = "#f2d47e";
            context.beginPath();
            context.arc(x + dir[0] * 15, y - 1 + dir[1] * 15, 2.6, 0, Math.PI * 2);
            context.fill();

            // Name & Title
            const title = playerState?.activeTitle && playerState.activeTitle !== "Adventurer"
                ? playerState.activeTitle
                : "";
            context.fillStyle = "#fff5d9";
            context.font = "bold 11px Arial, sans-serif";
            context.textAlign = "center";
            context.fillText(playerName, x, y - (title ? 31 : 23));
            if (title) {
                context.fillStyle = "#f2d179";
                context.font = "italic 9px Georgia, serif";
                context.fillText(`«${title}»`, x, y - 20);
            }
            context.restore();
        }

        return { drawWorld, drawPlayer, drawFloatingTexts };
    }

    window.RealmRenderer = Object.freeze({ createRenderer });
})();

(() => {
    "use strict";

    function clamp(value, min, max) {
        return Math.max(min, Math.min(max, value));
    }

    function circleIntersectsRect(x, y, radius, rect) {
        const nearestX = clamp(x, rect.x, rect.x + rect.width);
        const nearestY = clamp(y, rect.y, rect.y + rect.height);
        const dx = x - nearestX;
        const dy = y - nearestY;
        return dx * dx + dy * dy < radius * radius;
    }

    function mulberry32(seed) {
        let t = seed >>> 0;
        return function () {
            t += 0x6D2B79F5;
            let r = Math.imul(t ^ (t >>> 15), 1 | t);
            r ^= r + Math.imul(r ^ (r >>> 7), 61 | r);
            return ((r ^ (r >>> 14)) >>> 0) / 4294967296;
        };
    }

    function pointToSegmentDistance(px, py, ax, ay, bx, by) {
        const vx = bx - ax;
        const vy = by - ay;
        const lenSq = vx * vx + vy * vy;
        if (lenSq === 0) return Math.hypot(px - ax, py - ay);
        const t = clamp(((px - ax) * vx + (py - ay) * vy) / lenSq, 0, 1);
        return Math.hypot(px - (ax + t * vx), py - (ay + t * vy));
    }

    function createWorldConfig(gameData, width = 800, height = 600) {
        const mapsById = new Map();
        (gameData.worldMaps || []).forEach((m) => mapsById.set(Number(m.id), m));

        const worldGraph = gameData.worldGraph || {};
        const npcs = gameData.npcs || [];
        const puzzles = gameData.puzzles || [];
        const treasures = gameData.treasures || [];

        const pond = { x: 555, y: 380, width: 148, height: 96 };
        const house = { x: 320, y: 96, width: 164, height: 124 };
        const forgeAnvil = { x: 642, y: 205, width: 46, height: 30 };

        const slimeSpawns = [
            { x: 265, y: 245 },
            { x: 465, y: 375 },
            { x: 615, y: 245 }
        ];

        const roamSlots = [
            { x: 235, y: 230, patrol: [{ x: 200, y: 215 }, { x: 295, y: 265 }] },
            { x: 565, y: 375, patrol: [{ x: 520, y: 345 }, { x: 610, y: 415 }] },
            { x: 255, y: 425, patrol: [{ x: 215, y: 400 }, { x: 325, y: 445 }] }
        ];

        const layoutCache = new Map();

        function getWaystonePosition(mapId) {
            const map = mapsById.get(Number(mapId));
            if (!map || !map.hasWaystone) return null;
            if (Number(mapId) === 1) return { x: 305, y: 395 };
            if (Number(mapId) === 2) return { x: 165, y: 225 };
            return { x: 535, y: 445 };
        }

        function isReservedZone(mapId, x, y, pad = 54) {
            // Keep map perimeter & boss arenas clear
            if (x < 58 || x > width - 58 || y < 58 || y > height - 58) return true;
            if (Math.hypot(x - 400, y - 300) < 68) return true;
            if (Math.hypot(x - 400, y - 135) < 76) return true;
            if (mapId === 3 && Math.hypot(x - 400, y - 290) < 76) return true;
            if (mapId === 1 && Math.hypot(x - 175, y - 175) < 88) return true; // Advanced Stage 2 Eclipse Portal plaza

            // Keep EVERY actual portal road segment (including angled roads like Map 2's Dark Ruins path!) clear
            const portals = Object.values(worldGraph[mapId] || {});
            for (const portal of portals) {
                if (pointToSegmentDistance(x, y, 400, 300, portal.x, portal.y) < 66) {
                    return true;
                }
                if (Math.hypot(x - portal.x, y - portal.y) < 72) {
                    return true;
                }
            }

            // Reserve monster spawn & patrol points so enemies never get trapped inside trees/pillars
            if (mapId === 2) {
                for (const sp of slimeSpawns) {
                    if (Math.hypot(x - sp.x, y - sp.y) < 48) return true;
                }
                if (Math.hypot(x - 335, y - 465) < 54) return true; // Wild Goblin
            } else {
                for (const slot of roamSlots) {
                    if (Math.hypot(x - slot.x, y - slot.y) < 48) return true;
                    for (const wp of slot.patrol) {
                        if (Math.hypot(x - wp.x, y - wp.y) < 40) return true;
                    }
                }
            }

            const ws = getWaystonePosition(mapId);
            if (ws && Math.hypot(x - ws.x, y - ws.y) < pad + 18) return true;

            for (const npc of npcs) {
                if (Number(npc.mapId) === mapId && Math.hypot(x - npc.x, y - npc.y) < pad + 18) {
                    return true;
                }
            }
            for (const pz of puzzles) {
                if (Number(pz.mapId) === mapId && Math.hypot(x - pz.x, y - pz.y) < pad + 24) {
                    return true;
                }
            }
            for (const ch of treasures) {
                if (Number(ch.mapId) === mapId && Math.hypot(x - ch.x, y - ch.y) < pad + 20) {
                    return true;
                }
            }
            return false;
        }

        function getMapLayout(mapId) {
            const id = Number(mapId);
            if (layoutCache.has(id)) return layoutCache.get(id);

            const map = mapsById.get(id) || { id, biome: "meadow", difficulty: "Normal" };
            const biome = map.biome || "meadow";
            const rand = mulberry32(id * 7919 + 1337);

            const props = [];
            const obstacles = [];
            const torches = [];

            if (id === 1) {
                // Handcrafted Emerald Village hub
                const villageTrees = [
                    [72, 74], [710, 72], [742, 132],
                    [74, 240], [110, 520], [705, 520], [168, 470]
                ];
                villageTrees.forEach(([tx, ty]) => {
                    props.push({ kind: "tree", biome: "village", x: tx, y: ty });
                    obstacles.push({ x: tx - 6, y: ty + 1, width: 12, height: 28 });
                });
                obstacles.push(
                    { x: pond.x + 7, y: pond.y + 7, width: pond.width - 14, height: pond.height - 14 },
                    { x: house.x - 6, y: house.y, width: house.width + 12, height: house.height + 6 },
                    { x: forgeAnvil.x, y: forgeAnvil.y, width: forgeAnvil.width, height: forgeAnvil.height }
                );
            } else {
                // Procedural deterministic biome props across maps 2..84
                const structuredBiome = ["ruins", "clockwork", "volcanic", "astral", "eclipse", "labyrinth", "skyforge", "porcelain", "nowhere"].includes(biome);
                const count = structuredBiome ? 10 : 18;

                for (let i = 0; i < count * 3 && props.length < count; i += 1) {
                    const px = Math.round(70 + rand() * (width - 140));
                    const py = Math.round(72 + rand() * (height - 144));
                    if (isReservedZone(id, px, py, 50)) continue;
                    if (props.some((other) => Math.hypot(other.x - px, other.y - py) < 62)) continue;

                    if (structuredBiome) {
                        const isPillar = rand() > 0.38;
                        const w = isPillar ? 44 : 78;
                        const h = isPillar ? 52 : 26;
                        if (isReservedZone(id, px + w / 2, py + h / 2, 48)) continue;
                        props.push({
                            kind: isPillar ? "pillar" : "wall",
                            biome,
                            x: px - Math.round(w / 2),
                            y: py - Math.round(h / 2),
                            width: w,
                            height: h
                        });
                        obstacles.push({
                            x: px - Math.round(w / 2),
                            y: py - Math.round(h / 2),
                            width: w,
                            height: h
                        });
                    } else {
                        props.push({ kind: "nature", biome, x: px, y: py, variant: i % 3 });
                        obstacles.push({ x: px - 8, y: py - 2, width: 16, height: 26 });
                    }
                }

                // Decorative biome water/lava/ice basin in one safe quadrant on some maps
                if (id % 3 === 0 && !structuredBiome) {
                    const bx = id % 2 === 0 ? 575 : 130;
                    const by = 115;
                    if (!isReservedZone(id, bx + 45, by + 30, 36)) {
                        props.push({ kind: "basin", biome, x: bx, y: by, width: 96, height: 62 });
                        obstacles.push({ x: bx + 6, y: by + 6, width: 84, height: 50 });
                    }
                }

                if (["ruins", "clockwork", "volcanic", "astral", "village", "eclipse", "labyrinth", "skyforge", "porcelain", "nowhere"].includes(biome)) {
                    torches.push(
                        { x: 155, y: 155 },
                        { x: 645, y: 155 },
                        { x: 155, y: 445 },
                        { x: 645, y: 445 }
                    );
                }
            }

            // Chest collision boxes on this map
            treasures.forEach((chest) => {
                if (Number(chest.mapId) === id) {
                    obstacles.push({ x: chest.x - 20, y: chest.y - 9, width: 40, height: 21 });
                }
            });

            const layout = {
                id,
                biome,
                props,
                obstacles,
                torches,
                waystone: getWaystonePosition(id),
                portals: Object.values(worldGraph[id] || {}),
                npcs: npcs.filter((n) => Number(n.mapId) === id),
                puzzles: puzzles.filter((p) => Number(p.mapId) === id),
                treasures: treasures.filter((t) => Number(t.mapId) === id)
            };
            layoutCache.set(id, layout);
            return layout;
        }

        function collides(mapId, x, y, radius = 10, includeNpcs = true) {
            if (x < radius || y < radius || x > width - radius || y > height - radius) {
                return true;
            }
            const layout = getMapLayout(mapId);
            if (layout.obstacles.some((rect) => circleIntersectsRect(x, y, radius, rect))) {
                return true;
            }
            if (includeNpcs) {
                for (const npc of layout.npcs) {
                    if (Math.hypot(x - npc.x, y - npc.y) < radius + 13) {
                        return true;
                    }
                }
            }
            return false;
        }

        function findSafeRetreatPosition(mapId, playerX, playerY, sourceX, sourceY, radius = 10) {
            let baseAngle = Math.atan2(playerY - sourceY, playerX - sourceX);
            if (!Number.isFinite(baseAngle) || (playerX === sourceX && playerY === sourceY)) {
                baseAngle = Math.PI / 2;
            }
            const angleOffsets = [0, 0.45, -0.45, 0.9, -0.9, 1.4, -1.4, Math.PI];
            for (const offset of angleOffsets) {
                const candidateX = clamp(sourceX + Math.cos(baseAngle + offset) * 48, radius + 4, width - radius - 4);
                const candidateY = clamp(sourceY + Math.sin(baseAngle + offset) * 48, radius + 4, height - radius - 4);
                if (!collides(mapId, candidateX, candidateY, radius)) {
                    return { x: candidateX, y: candidateY };
                }
            }
            return { x: playerX, y: playerY };
        }

        return {
            width,
            height,
            tileSize: 40,
            playerRadius: 10,
            mapsById,
            worldGraph,
            pond,
            house,
            forgeAnvil,
            slimeSpawns,
            roamSlots,
            getMapLayout,
            getWaystonePosition,
            collides,
            findSafeRetreatPosition
        };
    }

    window.RealmWorld = Object.freeze({
        clamp,
        circleIntersectsRect,
        createWorldConfig
    });
})();

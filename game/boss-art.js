(() => {
    "use strict";

    /**
     * Procedural Animated Boss Artwork for Realm of Legends (Stage 1 & Stage 2).
     * Draws distinct 160x160 battle portraits and custom overworld silhouettes for every boss,
     * including the 3-phase Pop Mart Hirono-inspired Final Boss (#72 Hirono, The Little Nowhere King).
     */

    function drawOrigamiBird(ctx, x, y, size, angle, color = "#f7f3e8") {
        ctx.save();
        ctx.translate(x, y);
        ctx.rotate(angle);
        ctx.fillStyle = color;
        ctx.strokeStyle = "rgba(70, 62, 54, 0.35)";
        ctx.lineWidth = 0.8;
        ctx.beginPath();
        ctx.moveTo(0, -size * 0.25);
        ctx.lineTo(size, -size * 0.55);
        ctx.lineTo(size * 0.35, size * 0.2);
        ctx.lineTo(-size, -size * 0.4);
        ctx.closePath();
        ctx.fill();
        ctx.stroke();

        ctx.fillStyle = "rgba(218, 206, 186, 0.85)";
        ctx.beginPath();
        ctx.moveTo(0, -size * 0.25);
        ctx.lineTo(size * 0.2, size * 0.45);
        ctx.lineTo(-size * 0.3, size * 0.15);
        ctx.closePath();
        ctx.fill();
        ctx.restore();
    }

    /**
     * Pop Mart Hirono-inspired Final Boss (#72): Hirono, The Little Nowhere King
     * Phases:
     *   1 — Quiet Shelter (calm melancholic porcelain toy, warm lantern & ochre crown)
     *   2 — Fractured Porcelain (glowing gold/crimson kintsugi cracks, amber eyes, shadow wisps)
     *   3 — Sovereign of Nowhere (blazing moonlit crown, starlight eyes, swirling origami storm)
     */
    function drawHironoPortrait(ctx, w, h, time, opts) {
        const phase = Math.max(1, Math.min(3, Number(opts.phase || 1)));
        const bob = Math.sin(time / 520) * 3;
        const cx = w / 2;
        const cy = h / 2 + 8 + bob;
        const blink = (Math.sin(time / 2900) > 0.96);

        // Background atmosphere per phase
        const bgGrad = ctx.createRadialGradient(cx, cy - 10, 12, cx, cy, w * 0.65);
        if (phase === 3) {
            bgGrad.addColorStop(0, "rgba(255, 224, 145, 0.42)");
            bgGrad.addColorStop(0.5, "rgba(62, 54, 78, 0.92)");
            bgGrad.addColorStop(1, "#12101a");
        } else if (phase === 2) {
            bgGrad.addColorStop(0, "rgba(220, 148, 72, 0.30)");
            bgGrad.addColorStop(0.55, "rgba(44, 34, 38, 0.95)");
            bgGrad.addColorStop(1, "#141012");
        } else {
            bgGrad.addColorStop(0, "rgba(218, 198, 158, 0.24)");
            bgGrad.addColorStop(0.6, "rgba(42, 46, 44, 0.96)");
            bgGrad.addColorStop(1, "#161918");
        }
        ctx.fillStyle = bgGrad;
        ctx.fillRect(0, 0, w, h);

        // Soft drifting rain streaks (signature moody Nowhere motif)
        ctx.save();
        ctx.strokeStyle = phase === 3 ? "rgba(255, 238, 186, 0.22)" : "rgba(205, 212, 222, 0.16)";
        ctx.lineWidth = 1;
        for (let i = 0; i < 14; i += 1) {
            const rx = ((i * 29 + time * 0.02) % (w + 20)) - 10;
            const ry = ((i * 41 + time * 0.14) % (h + 24)) - 12;
            ctx.beginPath();
            ctx.moveTo(rx, ry);
            ctx.lineTo(rx - 4, ry + 13);
            ctx.stroke();
        }
        ctx.restore();

        // Phase 3 swirling moon halo behind head
        if (phase === 3) {
            ctx.save();
            ctx.translate(cx, cy - 12);
            ctx.rotate(time / 1200);
            ctx.strokeStyle = "rgba(255, 224, 130, 0.72)";
            ctx.lineWidth = 2;
            ctx.setLineDash([7, 6]);
            ctx.beginPath();
            ctx.arc(0, 0, 56, 0, Math.PI * 2);
            ctx.stroke();
            ctx.setLineDash([]);
            ctx.restore();
        }

        // Phase 2+ dark memory wisps
        if (phase >= 2) {
            ctx.save();
            for (let i = 0; i < 4; i += 1) {
                const a = time / 700 + i * (Math.PI / 2);
                const wx = cx + Math.cos(a) * 48;
                const wy = cy - 4 + Math.sin(a * 1.4) * 26;
                ctx.fillStyle = phase === 3 ? "rgba(255, 220, 130, 0.28)" : "rgba(235, 118, 80, 0.22)";
                ctx.beginPath();
                ctx.arc(wx, wy, 7, 0, Math.PI * 2);
                ctx.fill();
            }
            ctx.restore();
        }

        // Tattered oversized olive-charcoal patched coat (chibi body)
        ctx.save();
        ctx.fillStyle = "#3c4238";
        ctx.beginPath();
        ctx.moveTo(cx - 28, h + 2);
        ctx.quadraticCurveTo(cx - 26, cy + 28, cx - 18, cy + 22);
        ctx.lineTo(cx + 18, cy + 22);
        ctx.quadraticCurveTo(cx + 26, cy + 28, cx + 28, h + 2);
        ctx.closePath();
        ctx.fill();

        // High shabby collar + scarf fold
        ctx.fillStyle = "#2b302a";
        ctx.beginPath();
        ctx.ellipse(cx, cy + 25, 21, 9, 0, 0, Math.PI * 2);
        ctx.fill();

        // Patched square stitch on coat
        ctx.fillStyle = "#625847";
        ctx.fillRect(cx + 6, cy + 36, 11, 10);
        ctx.strokeStyle = "#b8ab92";
        ctx.lineWidth = 0.8;
        ctx.strokeRect(cx + 6, cy + 36, 11, 10);
        ctx.restore();

        // Oversized matte porcelain-cream vinyl head (iconic Hirono silhouette)
        const headGrad = ctx.createRadialGradient(cx - 10, cy - 22, 6, cx, cy - 8, 42);
        headGrad.addColorStop(0, "#faf4e8");
        headGrad.addColorStop(0.75, "#eae0ce");
        headGrad.addColorStop(1, "#cbc0ab");
        ctx.fillStyle = headGrad;
        ctx.beginPath();
        ctx.ellipse(cx, cy - 10, 34, 31, 0, 0, Math.PI * 2);
        ctx.fill();

        // Soft melancholic under-cheek blush/shadow
        ctx.fillStyle = phase === 2 ? "rgba(214, 128, 92, 0.24)" : "rgba(180, 152, 134, 0.20)";
        ctx.beginPath();
        ctx.ellipse(cx - 18, cy - 2, 7, 4, 0, 0, Math.PI * 2);
        ctx.ellipse(cx + 18, cy - 2, 7, 4, 0, 0, Math.PI * 2);
        ctx.fill();

        // Ears
        ctx.fillStyle = "#ded3c0";
        ctx.beginPath();
        ctx.ellipse(cx - 33, cy - 6, 5.5, 8, -0.15, 0, Math.PI * 2);
        ctx.ellipse(cx + 33, cy - 6, 5.5, 8, 0.15, 0, Math.PI * 2);
        ctx.fill();

        // Signature big moody drooping eyes + catchlights
        [-13, 13].forEach((ox) => {
            const ex = cx + ox;
            const ey = cy - 5;
            if (blink && phase === 1) {
                ctx.strokeStyle = "#2b2623";
                ctx.lineWidth = 2.2;
                ctx.beginPath();
                ctx.moveTo(ex - 7, ey + 1);
                ctx.quadraticCurveTo(ex, ey + 4, ex + 7, ey + 1);
                ctx.stroke();
            } else {
                // Soft moody eyelid shadow
                ctx.fillStyle = "rgba(86, 76, 70, 0.28)";
                ctx.beginPath();
                ctx.ellipse(ex, ey - 1, 9, 8.5, 0, 0, Math.PI * 2);
                ctx.fill();

                // Dark vinyl iris (glows amber in P2, starlight-white in P3!)
                ctx.save();
                if (phase === 3) {
                    ctx.shadowColor = "#fff2c2";
                    ctx.shadowBlur = 12;
                    ctx.fillStyle = "#fff9e3";
                } else if (phase === 2) {
                    ctx.shadowColor = "#ffaa44";
                    ctx.shadowBlur = 9;
                    ctx.fillStyle = "#d97a26";
                } else {
                    ctx.fillStyle = "#231f1e";
                }
                ctx.beginPath();
                ctx.ellipse(ex, ey + 0.5, 6.8, 7.6, 0, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();

                // Droopy upper lid line
                ctx.strokeStyle = "#231f1e";
                ctx.lineWidth = 2.4;
                ctx.beginPath();
                ctx.arc(ex, ey + 0.5, 7.5, Math.PI * 1.05, Math.PI * 1.95);
                ctx.stroke();

                // Crisp dual white vinyl catchlights
                ctx.fillStyle = "#ffffff";
                ctx.beginPath();
                ctx.arc(ex - 2.3, ey - 2.2, 2.2, 0, Math.PI * 2);
                ctx.arc(ex + 2.4, ey + 2.5, 1.1, 0, Math.PI * 2);
                ctx.fill();
            }
        });

        // Subtle melancholic mouth + tiny button nose
        ctx.fillStyle = "#c9bca7";
        ctx.beginPath();
        ctx.arc(cx, cy + 3, 1.8, 0, Math.PI * 2);
        ctx.fill();
        ctx.strokeStyle = "#6e6158";
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        if (phase === 3) {
            ctx.moveTo(cx - 5, cy + 10);
            ctx.quadraticCurveTo(cx, cy + 12.5, cx + 5, cy + 10);
        } else {
            ctx.moveTo(cx - 5, cy + 11.5);
            ctx.quadraticCurveTo(cx, cy + 9.2, cx + 5, cy + 11.5);
        }
        ctx.stroke();

        // Phase 2 & 3 Golden Kintsugi Cracks on Porcelain Cheek!
        if (phase >= 2) {
            ctx.save();
            ctx.strokeStyle = phase === 3 ? "#ffe899" : "#f2a93b";
            ctx.shadowColor = phase === 3 ? "#ffe899" : "#ff8822";
            ctx.shadowBlur = phase === 3 ? 10 : 6;
            ctx.lineWidth = 1.7;
            ctx.beginPath();
            ctx.moveTo(cx + 15, cy + 1);
            ctx.lineTo(cx + 21, cy + 8);
            ctx.lineTo(cx + 17, cy + 14);
            ctx.lineTo(cx + 23, cy + 19);
            ctx.stroke();
            if (phase === 3) {
                ctx.beginPath();
                ctx.moveTo(cx - 19, cy - 12);
                ctx.lineTo(cx - 24, cy - 2);
                ctx.lineTo(cx - 18, cy + 6);
                ctx.stroke();
            }
            ctx.restore();
        }

        // Signature messy layered dark charcoal bangs
        ctx.fillStyle = "#2b2829";
        ctx.beginPath();
        ctx.arc(cx, cy - 17, 34.5, Math.PI * 0.98, Math.PI * 2.02);
        // Choppy uneven bangs
        ctx.lineTo(cx + 31, cy - 12);
        ctx.lineTo(cx + 24, cy - 19);
        ctx.lineTo(cx + 17, cy - 9);
        ctx.lineTo(cx + 9, cy - 18);
        ctx.lineTo(cx + 1, cy - 8);
        ctx.lineTo(cx - 7, cy - 19);
        ctx.lineTo(cx - 16, cy - 10);
        ctx.lineTo(cx - 24, cy - 18);
        ctx.lineTo(cx - 32, cy - 10);
        ctx.closePath();
        ctx.fill();

        // Stray messy hair tuft sticking out left side
        ctx.strokeStyle = "#2b2829";
        ctx.lineWidth = 3;
        ctx.lineCap = "round";
        ctx.beginPath();
        ctx.moveTo(cx - 25, cy - 39);
        ctx.quadraticCurveTo(cx - 37, cy - 45, cx - 32, cy - 31);
        ctx.stroke();

        // Crooked weathered cardboard/paper crown (glows gold in Phase 3!)
        ctx.save();
        ctx.translate(cx + 4, cy - 47);
        ctx.rotate(0.14 + Math.sin(time / 680) * 0.03);
        if (phase === 3) {
            ctx.shadowColor = "#ffe280";
            ctx.shadowBlur = 18;
            ctx.fillStyle = "#f7d46d";
            ctx.strokeStyle = "#fff4cc";
        } else {
            ctx.fillStyle = "#c9a86b";
            ctx.strokeStyle = "#7a6139";
        }
        ctx.lineWidth = 1.6;
        ctx.beginPath();
        ctx.moveTo(-21, 9);
        ctx.lineTo(-24, -12);
        ctx.lineTo(-9, -1);
        ctx.lineTo(0, -16);
        ctx.lineTo(9, -1);
        ctx.lineTo(23, -11);
        ctx.lineTo(20, 9);
        ctx.closePath();
        ctx.fill();
        ctx.stroke();
        ctx.restore();

        // Floating warm paper lantern on the left
        const lx = cx - 50;
        const ly = cy + 6 + Math.sin(time / 380) * 5;
        ctx.save();
        const lGlow = ctx.createRadialGradient(lx, ly, 2, lx, ly, 22);
        lGlow.addColorStop(0, "rgba(255, 198, 92, 0.72)");
        lGlow.addColorStop(1, "rgba(255, 160, 60, 0)");
        ctx.fillStyle = lGlow;
        ctx.beginPath();
        ctx.arc(lx, ly, 22, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = "#ffe099";
        ctx.strokeStyle = "#8a5a2b";
        ctx.lineWidth = 1.2;
        ctx.beginPath();
        ctx.ellipse(lx, ly, 7.5, 9.5, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.stroke();
        ctx.fillStyle = "#5c3f24";
        ctx.fillRect(lx - 4, ly - 11, 8, 2.5);
        ctx.fillRect(lx - 4, ly + 8.5, 8, 2.5);
        ctx.restore();

        // Drifting origami paper birds (more & faster in Phase 3!)
        const birdCount = phase === 3 ? 5 : (phase === 2 ? 3 : 2);
        for (let i = 0; i < birdCount; i += 1) {
            const ang = (time / (phase === 3 ? 520 : 1100)) + i * ((Math.PI * 2) / birdCount);
            const dist = phase === 3 ? 56 : 52;
            const bx = cx + Math.cos(ang) * dist;
            const by = cy - 12 + Math.sin(ang) * (dist * 0.62);
            drawOrigamiBird(ctx, bx, by, phase === 3 ? 10 : 8.5, ang * 0.5, phase === 3 ? "#fff4cf" : "#f7f3e8");
        }
    }

    function drawEclipseSentinelPortrait(ctx, w, h, time) {
        const cx = w / 2, cy = h / 2 + Math.sin(time / 420) * 3;
        ctx.fillStyle = "#141022";
        ctx.fillRect(0, 0, w, h);
        // Rotating eclipse halo
        ctx.save();
        ctx.translate(cx, cy - 6);
        ctx.rotate(time / 1100);
        ctx.strokeStyle = "rgba(232, 186, 88, 0.65)";
        ctx.lineWidth = 3;
        ctx.setLineDash([12, 8]);
        ctx.beginPath();
        ctx.arc(0, 0, 52, 0, Math.PI * 2);
        ctx.stroke();
        ctx.restore();
        // Split half-moon mask
        ctx.fillStyle = "#221e33";
        ctx.beginPath();
        ctx.arc(cx, cy - 6, 36, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = "#e6be6a";
        ctx.beginPath();
        ctx.arc(cx, cy - 6, 36, -Math.PI / 2, Math.PI / 2);
        ctx.fill();
        // Single glowing star eye
        ctx.fillStyle = "#c99aff";
        ctx.shadowColor = "#c99aff";
        ctx.shadowBlur = 16;
        ctx.beginPath();
        ctx.arc(cx, cy - 6, 9, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = "#ffffff";
        ctx.beginPath();
        ctx.arc(cx, cy - 6, 4, 0, Math.PI * 2);
        ctx.fill();
    }

    function drawMirrorJesterPortrait(ctx, w, h, time) {
        const cx = w / 2, cy = h / 2 + 8 + Math.sin(time / 350) * 3;
        ctx.fillStyle = "#1e0d14";
        ctx.fillRect(0, 0, w, h);
        // Floating mirror shards
        for (let i = 0; i < 4; i += 1) {
            const a = time / 800 + i * Math.PI / 2;
            const sx = cx + Math.cos(a) * 56, sy = cy - 10 + Math.sin(a) * 34;
            ctx.fillStyle = i % 2 ? "rgba(255, 110, 130, 0.55)" : "rgba(220, 240, 255, 0.65)";
            ctx.beginPath();
            ctx.moveTo(sx, sy - 8); ctx.lineTo(sx + 6, sy); ctx.lineTo(sx, sy + 8); ctx.lineTo(sx - 6, sy);
            ctx.closePath(); ctx.fill();
        }
        // Jester horns/hat
        ctx.fillStyle = "#8a1c2e";
        ctx.beginPath();
        ctx.moveTo(cx - 26, cy - 22); ctx.quadraticCurveTo(cx - 52, cy - 58, cx - 54, cy - 18); ctx.lineTo(cx - 10, cy - 28);
        ctx.closePath(); ctx.fill();
        ctx.fillStyle = "#e8e0d5";
        ctx.beginPath();
        ctx.moveTo(cx + 26, cy - 22); ctx.quadraticCurveTo(cx + 52, cy - 58, cx + 54, cy - 18); ctx.lineTo(cx + 10, cy - 28);
        ctx.closePath(); ctx.fill();
        // Bells
        ctx.fillStyle = "#f2c85b";
        ctx.beginPath(); ctx.arc(cx - 54, cy - 18, 6, 0, Math.PI * 2); ctx.arc(cx + 54, cy - 18, 6, 0, Math.PI * 2); ctx.fill();
        // Split porcelain mask
        ctx.fillStyle = "#f4ece2";
        ctx.beginPath(); ctx.ellipse(cx, cy - 6, 30, 34, 0, Math.PI / 2, Math.PI * 1.5); ctx.fill();
        ctx.fillStyle = "#9c2032";
        ctx.beginPath(); ctx.ellipse(cx, cy - 6, 30, 34, 0, -Math.PI / 2, Math.PI / 2); ctx.fill();
        // Eyes (diamond + crescent)
        ctx.fillStyle = "#ff4a68";
        ctx.beginPath(); ctx.moveTo(cx - 12, cy - 20); ctx.lineTo(cx - 6, cy - 12); ctx.lineTo(cx - 12, cy - 4); ctx.lineTo(cx - 18, cy - 12); ctx.closePath(); ctx.fill();
        ctx.fillStyle = "#ffe899";
        ctx.beginPath(); ctx.arc(cx + 13, cy - 12, 7, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = "#9c2032";
        ctx.beginPath(); ctx.arc(cx + 10, cy - 14, 6, 0, Math.PI * 2); ctx.fill();
        // Wicked grin
        ctx.strokeStyle = "#1a0a0f";
        ctx.lineWidth = 2.6;
        ctx.beginPath(); ctx.arc(cx, cy + 4, 17, 0.15 * Math.PI, 0.85 * Math.PI); ctx.stroke();
    }

    function drawLanternKrakenPortrait(ctx, w, h, time) {
        const cx = w / 2, cy = h / 2 + 4 + Math.sin(time / 440) * 4;
        ctx.fillStyle = "#081c28";
        ctx.fillRect(0, 0, w, h);
        // Curling tentacles
        ctx.strokeStyle = "#1d6e7d";
        ctx.lineWidth = 8;
        ctx.lineCap = "round";
        for (let i = -2; i <= 2; i += 1) {
            if (i === 0) continue;
            const sway = Math.sin(time / 340 + i) * 8;
            ctx.beginPath();
            ctx.moveTo(cx + i * 15, cy + 16);
            ctx.quadraticCurveTo(cx + i * 28 + sway, cy + 40, cx + i * 22 - sway, h - 4);
            ctx.stroke();
        }
        // Bulbous abyssal mantle
        ctx.fillStyle = "#134e5e";
        ctx.beginPath();
        ctx.ellipse(cx, cy - 12, 34, 40, 0, 0, Math.PI * 2);
        ctx.fill();
        // 4 glowing neon cyan eyes
        ctx.fillStyle = "#52fff2";
        ctx.shadowColor = "#52fff2";
        ctx.shadowBlur = 12;
        [[-15, -4, 5], [15, -4, 5], [-9, 8, 3.5], [9, 8, 3.5]].forEach(([ox, oy, r]) => {
            ctx.beginPath(); ctx.arc(cx + ox, cy + oy, r, 0, Math.PI * 2); ctx.fill();
        });
        ctx.shadowBlur = 0;
        // Swinging angler lantern lure
        const lx = cx + Math.sin(time / 380) * 14;
        const ly = cy - 42;
        ctx.strokeStyle = "#2cb5b8";
        ctx.lineWidth = 2;
        ctx.beginPath(); ctx.moveTo(cx, cy - 48); ctx.quadraticCurveTo(cx + 12, cy - 64, lx, ly); ctx.stroke();
        ctx.fillStyle = "#ffe866";
        ctx.shadowColor = "#ffe866";
        ctx.shadowBlur = 16;
        ctx.beginPath(); ctx.arc(lx, ly, 7, 0, Math.PI * 2); ctx.fill();
    }

    function drawStormSeraphPortrait(ctx, w, h, time) {
        const cx = w / 2, cy = h / 2 + 4 + Math.sin(time / 360) * 3;
        ctx.fillStyle = "#121a2e";
        ctx.fillRect(0, 0, w, h);
        // Six golden storm wings
        const flap = Math.sin(time / 240) * 5;
        ctx.fillStyle = "#e0b85c";
        [-1, 1].forEach((s) => {
            for (let i = 0; i < 3; i += 1) {
                ctx.beginPath();
                ctx.moveTo(cx + s * 14, cy - 4 + i * 10);
                ctx.lineTo(cx + s * (66 - i * 8), cy - 30 + i * 18 + flap);
                ctx.lineTo(cx + s * (42 - i * 6), cy - 2 + i * 12);
                ctx.closePath(); ctx.fill();
            }
        });
        // Spinning triple halo
        ctx.strokeStyle = "#76e4ff";
        ctx.lineWidth = 2;
        ctx.beginPath(); ctx.ellipse(cx, cy - 44, 34, 8, Math.sin(time / 600) * 0.12, 0, Math.PI * 2); ctx.stroke();
        // Winged war-helm
        ctx.fillStyle = "#f2cf72";
        ctx.beginPath(); ctx.moveTo(cx, cy - 36); ctx.lineTo(cx + 26, cy - 8); ctx.lineTo(cx + 16, cy + 28); ctx.lineTo(cx, cy + 36); ctx.lineTo(cx - 16, cy + 28); ctx.lineTo(cx - 26, cy - 8); ctx.closePath(); ctx.fill();
        ctx.fillStyle = "#141d33";
        ctx.fillRect(cx - 18, cy - 8, 36, 12);
        // Electric visor slit
        ctx.fillStyle = "#7ce8ff";
        ctx.shadowColor = "#7ce8ff";
        ctx.shadowBlur = 14;
        ctx.fillRect(cx - 15, cy - 4, 30, 4);
    }

    function drawPorcelainEmpressPortrait(ctx, w, h, time) {
        const cx = w / 2, cy = h / 2 + 8 + Math.sin(time / 480) * 2.5;
        ctx.fillStyle = "#1f1822";
        ctx.fillRect(0, 0, w, h);
        // Crimson puppet strings
        ctx.strokeStyle = "rgba(214, 62, 82, 0.55)";
        ctx.lineWidth = 1.2;
        [-38, -22, 22, 38].forEach((ox) => {
            ctx.beginPath(); ctx.moveTo(cx + ox, 0); ctx.lineTo(cx + ox * 0.7, cy + 44); ctx.stroke();
        });
        // Dark Victorian lace bonnet
        ctx.fillStyle = "#332236";
        ctx.beginPath(); ctx.arc(cx, cy - 16, 44, Math.PI * 0.85, Math.PI * 2.15); ctx.fill();
        ctx.strokeStyle = "#e8dac2";
        ctx.lineWidth = 2;
        ctx.setLineDash([4, 4]);
        ctx.beginPath(); ctx.arc(cx, cy - 16, 39, Math.PI * 0.9, Math.PI * 2.1); ctx.stroke();
        ctx.setLineDash([]);
        // Ivory porcelain doll face
        ctx.fillStyle = "#f7efe4";
        ctx.beginPath(); ctx.ellipse(cx, cy - 6, 28, 32, 0, 0, Math.PI * 2); ctx.fill();
        // Hairline crack
        ctx.strokeStyle = "#59484e";
        ctx.lineWidth = 1.3;
        ctx.beginPath(); ctx.moveTo(cx + 12, cy - 30); ctx.lineTo(cx + 8, cy - 18); ctx.lineTo(cx + 14, cy - 9); ctx.stroke();
        // Normal porcelain eye (left) & Golden Keyhole eye (right)
        ctx.fillStyle = "#2b1d2e";
        ctx.beginPath(); ctx.arc(cx - 11, cy - 8, 6, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = "#fff"; ctx.beginPath(); ctx.arc(cx - 13, cy - 10, 2, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = "#f2c44d";
        ctx.shadowColor = "#f2c44d"; ctx.shadowBlur = 10;
        ctx.beginPath(); ctx.arc(cx + 11, cy - 9, 5, 0, Math.PI * 2); ctx.fill();
        ctx.fillRect(cx + 8.5, cy - 6, 5, 8);
        ctx.shadowBlur = 0;
        // Doll lips
        ctx.fillStyle = "#b8354c";
        ctx.beginPath(); ctx.ellipse(cx, cy + 12, 6, 3.2, 0, 0, Math.PI * 2); ctx.fill();
    }

    function drawStage1BossPortrait(ctx, w, h, monsterId, name, time) {
        const cx = w / 2, cy = h / 2 + 4 + Math.sin(time / 400) * 3;
        const themes = {
            2:  { bg: "#1c2e1c", body: "#4f7d3a", accent: "#ffcf4a", eye: "#ff5c4d", shape: "goblin" },
            3:  { bg: "#191529", body: "#353147", accent: "#9d7eff", eye: "#c799ff", shape: "helm" },
            6:  { bg: "#21162e", body: "#433452", accent: "#d49cff", eye: "#ff6699", shape: "warden" },
            9:  { bg: "#2b110d", body: "#5c2018", accent: "#ff7e38", eye: "#ffe066", shape: "crown_horns" },
            16: { bg: "#18291d", body: "#4f3e2c", accent: "#7ae06c", eye: "#ffe87a", shape: "treant" },
            22: { bg: "#142636", body: "#4d7894", accent: "#b8ecff", eye: "#6ee8ff", shape: "jarl" },
            26: { bg: "#2b200e", body: "#8c6326", accent: "#ffd966", eye: "#fff0a6", shape: "pharaoh" },
            30: { bg: "#10261b", body: "#24593e", accent: "#80ff7a", eye: "#ffee55", shape: "hydra" },
            34: { bg: "#241d14", body: "#6e5638", accent: "#ffcf6e", eye: "#66f2ff", shape: "cyclops" },
            40: { bg: "#120e2e", body: "#392b78", accent: "#a8e6ff", eye: "#fff7cc", shape: "archon" },
        };
        const t = themes[Number(monsterId)] || themes[40];
        ctx.fillStyle = t.bg;
        ctx.fillRect(0, 0, w, h);

        // Aura ring
        ctx.save();
        ctx.strokeStyle = t.accent;
        ctx.globalAlpha = 0.4;
        ctx.lineWidth = 2.5;
        ctx.beginPath();
        ctx.arc(cx, cy - 4, 48 + Math.sin(time / 300) * 3, 0, Math.PI * 2);
        ctx.stroke();
        ctx.restore();

        // Distinct horns/crown/headgear per boss
        ctx.fillStyle = t.accent;
        if (t.shape === "goblin") {
            ctx.beginPath(); ctx.moveTo(cx - 26, cy - 10); ctx.lineTo(cx - 52, cy - 28); ctx.lineTo(cx - 24, cy + 4); ctx.fill();
            ctx.beginPath(); ctx.moveTo(cx + 26, cy - 10); ctx.lineTo(cx + 52, cy - 28); ctx.lineTo(cx + 24, cy + 4); ctx.fill();
        } else if (t.shape === "crown_horns" || t.shape === "jarl") {
            ctx.beginPath(); ctx.moveTo(cx - 24, cy - 22); ctx.lineTo(cx - 46, cy - 58); ctx.lineTo(cx - 10, cy - 30); ctx.fill();
            ctx.beginPath(); ctx.moveTo(cx + 24, cy - 22); ctx.lineTo(cx + 46, cy - 58); ctx.lineTo(cx + 10, cy - 30); ctx.fill();
        } else if (t.shape === "pharaoh") {
            ctx.beginPath(); ctx.moveTo(cx - 46, cy + 28); ctx.lineTo(cx - 32, cy - 34); ctx.lineTo(cx + 32, cy - 34); ctx.lineTo(cx + 46, cy + 28); ctx.closePath(); ctx.fill();
        } else if (t.shape === "archon") {
            ctx.save();
            ctx.translate(cx, cy - 6);
            ctx.rotate(time / 900);
            ctx.strokeStyle = "#a8e6ff";
            ctx.lineWidth = 2;
            ctx.strokeRect(-40, -40, 80, 80);
            ctx.restore();
        } else if (t.shape === "treant") {
            for (let i = -2; i <= 2; i += 1) {
                ctx.beginPath(); ctx.moveTo(cx + i * 11, cy - 24); ctx.lineTo(cx + i * 20, cy - 54); ctx.lineTo(cx + i * 14 + 5, cy - 24); ctx.fill();
            }
        }

        // Core head/mask
        ctx.fillStyle = t.body;
        ctx.beginPath();
        ctx.ellipse(cx, cy - 4, 30, 34, 0, 0, Math.PI * 2);
        ctx.fill();

        // Eyes
        ctx.fillStyle = t.eye;
        ctx.shadowColor = t.eye;
        ctx.shadowBlur = 12;
        if (t.shape === "cyclops") {
            ctx.beginPath(); ctx.arc(cx, cy - 8, 12, 0, Math.PI * 2); ctx.fill();
        } else if (t.shape === "hydra") {
            [[-22, -16], [-10, -16], [10, -16], [22, -16], [-5, 4], [5, 4]].forEach(([ox, oy]) => {
                ctx.beginPath(); ctx.arc(cx + ox, cy + oy, 4, 0, Math.PI * 2); ctx.fill();
            });
        } else {
            ctx.fillRect(cx - 17, cy - 12, 11, 6);
            ctx.fillRect(cx + 6, cy - 12, 11, 6);
        }
        ctx.shadowBlur = 0;

        // Subtle boss initial badge
        ctx.fillStyle = "rgba(255, 245, 215, 0.7)";
        ctx.font = "bold 9px Arial, sans-serif";
        ctx.textAlign = "center";
        ctx.fillText(String(name || "BOSS").toUpperCase().slice(0, 22), cx, h - 10);
    }

    function drawPortrait(ctx, width, height, monsterId, monsterName, time, opts = {}) {
        const id = Number(monsterId);
        ctx.save();
        ctx.clearRect(0, 0, width, height);

        if (opts.hurtFlash) {
            ctx.translate((Math.random() - 0.5) * 10, (Math.random() - 0.5) * 6);
        }

        if (id === 72) drawHironoPortrait(ctx, width, height, time, opts);
        else if (id === 46) drawEclipseSentinelPortrait(ctx, width, height, time);
        else if (id === 52) drawMirrorJesterPortrait(ctx, width, height, time);
        else if (id === 58) drawLanternKrakenPortrait(ctx, width, height, time);
        else if (id === 64) drawStormSeraphPortrait(ctx, width, height, time);
        else if (id === 70) drawPorcelainEmpressPortrait(ctx, width, height, time);
        else drawStage1BossPortrait(ctx, width, height, id, monsterName, time);

        // Charging warning pulse border
        if (opts.intent === "charging") {
            ctx.strokeStyle = `rgba(255, 110, 72, ${0.55 + Math.sin(time / 120) * 0.4})`;
            ctx.lineWidth = 4;
            ctx.strokeRect(2, 2, width - 4, height - 4);
        }

        ctx.restore();
    }

    /**
     * Distinct Overworld Boss Sprite Renderer on the 800x600 map canvas.
     */
    function drawOverworldBoss(ctx, x, y, enemy, time) {
        const id = Number(enemy.id);
        const bob = Math.sin(time / 300) * 2.5;
        ctx.save();

        // Ground shadow
        ctx.fillStyle = "rgba(8, 10, 14, 0.5)";
        ctx.beginPath();
        ctx.ellipse(x, y + 16, 24, 8, 0, 0, Math.PI * 2);
        ctx.fill();

        if (id === 72) {
            // Hirono, The Little Nowhere King — iconic chibi vinyl overworld sprite!
            const hy = y - bob;
            // Golden aura
            ctx.strokeStyle = "rgba(255, 224, 138, 0.65)";
            ctx.lineWidth = 2.5;
            ctx.beginPath();
            ctx.ellipse(x, hy + 2, 26 + Math.sin(time / 280) * 2, 30, 0, 0, Math.PI * 2);
            ctx.stroke();

            // Tattered olive-charcoal coat
            ctx.fillStyle = "#3c4238";
            ctx.beginPath();
            ctx.moveTo(x - 13, hy + 16);
            ctx.lineTo(x - 9, hy - 2);
            ctx.lineTo(x + 9, hy - 2);
            ctx.lineTo(x + 13, hy + 16);
            ctx.closePath();
            ctx.fill();

            // Oversized matte porcelain chibi head
            ctx.fillStyle = "#f2e8d5";
            ctx.beginPath();
            ctx.ellipse(x, hy - 12, 13.5, 12, 0, 0, Math.PI * 2);
            ctx.fill();

            // Messy dark bangs
            ctx.fillStyle = "#2b2829";
            ctx.beginPath();
            ctx.arc(x, hy - 15, 13.8, Math.PI, Math.PI * 2);
            ctx.lineTo(x + 10, hy - 11);
            ctx.lineTo(x + 4, hy - 15);
            ctx.lineTo(x - 2, hy - 10);
            ctx.lineTo(x - 10, hy - 15);
            ctx.closePath();
            ctx.fill();

            // Big moody eyes with catchlights
            ctx.fillStyle = "#231f1e";
            ctx.beginPath();
            ctx.arc(x - 5, hy - 9, 2.6, 0, Math.PI * 2);
            ctx.arc(x + 5, hy - 9, 2.6, 0, Math.PI * 2);
            ctx.fill();
            ctx.fillStyle = "#ffffff";
            ctx.fillRect(x - 6, hy - 10.5, 1.5, 1.5);
            ctx.fillRect(x + 4, hy - 10.5, 1.5, 1.5);

            // Crooked paper crown
            ctx.save();
            ctx.translate(x + 2, hy - 27);
            ctx.rotate(0.18);
            ctx.fillStyle = "#f0c969";
            ctx.beginPath();
            ctx.moveTo(-9, 4); ctx.lineTo(-10, -6); ctx.lineTo(-4, -1); ctx.lineTo(0, -8); ctx.lineTo(4, -1); ctx.lineTo(9, -6); ctx.lineTo(8, 4);
            ctx.closePath(); ctx.fill();
            ctx.restore();

            // Tiny lantern + orbiting origami birds
            ctx.fillStyle = "#ffda7a";
            ctx.shadowColor = "#ffbd55";
            ctx.shadowBlur = 10;
            ctx.beginPath(); ctx.arc(x - 18, hy + 4 + Math.sin(time / 240) * 2, 4, 0, Math.PI * 2); ctx.fill();
            ctx.shadowBlur = 0;

            for (let i = 0; i < 2; i += 1) {
                const a = time / 620 + i * Math.PI;
                drawOrigamiBird(ctx, x + Math.cos(a) * 24, hy - 16 + Math.sin(a) * 10, 5.5, a * 0.4);
            }
        } else {
            // Distinct silhouettes for other bosses
            const colorMap = {
                46: { body: "#2a233d", accent: "#e8c068", eye: "#c99aff" },
                52: { body: "#8c1e30", accent: "#f2e8dc", eye: "#ffe899" },
                58: { body: "#145968", accent: "#52fff2", eye: "#ffe866" },
                64: { body: "#cfa042", accent: "#7ce8ff", eye: "#ffffff" },
                70: { body: "#ede2d5", accent: "#b8354c", eye: "#f2c44d" },
            };
            const c = colorMap[id] || { body: "#7a2e46", accent: "#eb6080", eye: "#ff5c77" };
            const by = y - bob;

            ctx.strokeStyle = c.accent;
            ctx.lineWidth = 2.6;
            ctx.beginPath();
            ctx.ellipse(x, by, 24, 28, 0, 0, Math.PI * 2);
            ctx.stroke();

            ctx.fillStyle = c.body;
            ctx.beginPath();
            ctx.roundRect(x - 16, by - 18, 32, 34, 8);
            ctx.fill();

            ctx.fillStyle = c.eye;
            ctx.shadowColor = c.eye;
            ctx.shadowBlur = 10;
            ctx.fillRect(x - 7, by - 6, 4.5, 3.5);
            ctx.fillRect(x + 2.5, by - 6, 4.5, 3.5);
            ctx.shadowBlur = 0;
        }

        // Boss Name Label
        ctx.fillStyle = id === 72 ? "#ffe9a8" : "#ffd9df";
        ctx.font = "bold 10px Arial, sans-serif";
        ctx.textAlign = "center";
        ctx.fillText(enemy.name, x, y - (id === 72 ? 42 : 34));
        ctx.restore();
    }

    function hasBossArt(monsterId) {
        return [2, 3, 6, 9, 16, 22, 26, 30, 34, 40, 46, 52, 58, 64, 70, 72].includes(Number(monsterId));
    }

    window.RealmBossArt = Object.freeze({
        drawPortrait,
        drawOverworldBoss,
        hasBossArt
    });
})();

(() => {
    "use strict";

    const SFX_KEY = "realm_of_legends_muted";
    const BGM_KEY = "realm_of_legends_bgm_muted";
    const AudioContextConstructor = window.AudioContext || window.webkitAudioContext;
    let audioContext = null;
    let available = typeof AudioContextConstructor === "function";
    let muted = false;
    let bgmMuted = false;
    let musicMode = "village";
    let musicTimer = null;
    let musicStep = 0;

    try {
        muted = window.localStorage.getItem(SFX_KEY) === "1";
        bgmMuted = window.localStorage.getItem(BGM_KEY) === "1";
    } catch {
        muted = false;
        bgmMuted = false;
    }

    const sounds = {
        hit: [
            { frequency: 245, endFrequency: 145, duration: 0.12, delay: 0, type: "square", volume: 0.045 }
        ],
        crit: [
            { frequency: 320, endFrequency: 680, duration: 0.09, delay: 0, type: "sawtooth", volume: 0.05 },
            { frequency: 520, endFrequency: 210, duration: 0.16, delay: 0.06, type: "triangle", volume: 0.055 }
        ],
        combo: [
            { frequency: 440, endFrequency: 880, duration: 0.14, delay: 0, type: "sawtooth", volume: 0.045 },
            { frequency: 660, duration: 0.12, delay: 0.08, type: "triangle", volume: 0.045 },
            { frequency: 988, duration: 0.22, delay: 0.17, type: "sine", volume: 0.05 }
        ],
        skill: [
            { frequency: 290, endFrequency: 560, duration: 0.15, delay: 0, type: "triangle", volume: 0.045 },
            { frequency: 620, endFrequency: 310, duration: 0.18, delay: 0.11, type: "sine", volume: 0.045 }
        ],
        dash: [
            { frequency: 210, endFrequency: 540, duration: 0.11, delay: 0, type: "triangle", volume: 0.032 }
        ],
        defend: [
            { frequency: 310, endFrequency: 420, duration: 0.11, delay: 0, type: "triangle", volume: 0.045 },
            { frequency: 520, duration: 0.12, delay: 0.08, type: "sine", volume: 0.035 }
        ],
        trap: [
            { frequency: 190, endFrequency: 95, duration: 0.18, delay: 0, type: "sawtooth", volume: 0.045 }
        ],
        portal: [
            { frequency: 330, endFrequency: 540, duration: 0.22, delay: 0, type: "sine", volume: 0.035 }
        ],
        forge: [
            { frequency: 740, endFrequency: 420, duration: 0.09, delay: 0, type: "triangle", volume: 0.05 },
            { frequency: 980, endFrequency: 620, duration: 0.18, delay: 0.12, type: "sine", volume: 0.045 }
        ],
        puzzle: [
            { frequency: 440, duration: 0.11, delay: 0, type: "sine", volume: 0.04 },
            { frequency: 554, duration: 0.11, delay: 0.1, type: "sine", volume: 0.04 },
            { frequency: 659, duration: 0.13, delay: 0.2, type: "sine", volume: 0.04 },
            { frequency: 880, duration: 0.24, delay: 0.32, type: "triangle", volume: 0.045 }
        ],
        power: [
            { frequency: 180, endFrequency: 360, duration: 0.16, delay: 0, type: "sawtooth", volume: 0.035 },
            { frequency: 390, endFrequency: 190, duration: 0.18, delay: 0.1, type: "triangle", volume: 0.045 }
        ],
        heal: [
            { frequency: 520, duration: 0.12, delay: 0, type: "sine", volume: 0.04 },
            { frequency: 660, duration: 0.15, delay: 0.1, type: "sine", volume: 0.04 },
            { frequency: 790, duration: 0.2, delay: 0.2, type: "sine", volume: 0.04 }
        ],
        victory: [
            { frequency: 392, duration: 0.16, delay: 0, type: "triangle", volume: 0.04 },
            { frequency: 494, duration: 0.16, delay: 0.14, type: "triangle", volume: 0.04 },
            { frequency: 587, duration: 0.22, delay: 0.28, type: "triangle", volume: 0.045 },
            { frequency: 784, duration: 0.3, delay: 0.46, type: "sine", volume: 0.04 }
        ],
        chest: [
            { frequency: 659, duration: 0.12, delay: 0, type: "sine", volume: 0.04 },
            { frequency: 784, duration: 0.14, delay: 0.11, type: "sine", volume: 0.04 },
            { frequency: 988, duration: 0.24, delay: 0.23, type: "triangle", volume: 0.045 }
        ],
        levelUp: [
            { frequency: 523, duration: 0.13, delay: 0, type: "sine", volume: 0.04 },
            { frequency: 659, duration: 0.13, delay: 0.12, type: "sine", volume: 0.04 },
            { frequency: 784, duration: 0.16, delay: 0.24, type: "sine", volume: 0.04 },
            { frequency: 1047, duration: 0.28, delay: 0.4, type: "sine", volume: 0.045 }
        ],
        bossIntro: [
            { frequency: 110, endFrequency: 92, duration: 0.45, delay: 0, type: "sawtooth", volume: 0.04 },
            { frequency: 165, endFrequency: 138, duration: 0.45, delay: 0.22, type: "sawtooth", volume: 0.035 },
            { frequency: 220, duration: 0.55, delay: 0.46, type: "triangle", volume: 0.04 }
        ],
        goblin: [
            { frequency: 587, duration: 0.08, delay: 0, type: "sine", volume: 0.04 },
            { frequency: 880, duration: 0.09, delay: 0.08, type: "sine", volume: 0.04 },
            { frequency: 1175, duration: 0.18, delay: 0.16, type: "triangle", volume: 0.04 }
        ],
        shrine: [
            { frequency: 440, duration: 0.25, delay: 0, type: "sine", volume: 0.035 },
            { frequency: 659, duration: 0.25, delay: 0.14, type: "sine", volume: 0.035 },
            { frequency: 880, duration: 0.35, delay: 0.28, type: "sine", volume: 0.035 }
        ],
        talent: [
            { frequency: 523, duration: 0.1, delay: 0, type: "triangle", volume: 0.04 },
            { frequency: 784, duration: 0.18, delay: 0.09, type: "sine", volume: 0.045 }
        ],
        warp: [
            { frequency: 220, duration: 0.18, delay: 0, type: "sine", volume: 0.05 },
            { frequency: 330, duration: 0.22, delay: 0.08, type: "triangle", volume: 0.05 },
            { frequency: 523, duration: 0.26, delay: 0.16, type: "sine", volume: 0.06 },
            { frequency: 784, duration: 0.42, delay: 0.25, type: "sine", volume: 0.055 }
        ]
    };

    const BGM_PATTERNS = {
        village: {
            tempoMs: 520,
            wave: "sine",
            bassWave: "triangle",
            volume: 0.015,
            notes: [261.6, 329.6, 392.0, 493.9, 392.0, 329.6, 293.7, 392.0],
            bass: [130.8, 130.8, 146.8, 146.8, 164.8, 164.8, 146.8, 130.8]
        },
        frontier: {
            tempoMs: 440,
            wave: "triangle",
            bassWave: "triangle",
            volume: 0.014,
            notes: [293.7, 349.2, 440.0, 523.3, 440.0, 392.0, 349.2, 329.6],
            bass: [146.8, 146.8, 174.6, 174.6, 130.8, 130.8, 110.0, 146.8]
        },
        dungeon: {
            tempoMs: 490,
            wave: "triangle",
            bassWave: "sawtooth",
            volume: 0.012,
            notes: [220.0, 261.6, 246.9, 207.7, 220.0, 311.1, 293.7, 220.0],
            bass: [110.0, 110.0, 103.8, 103.8, 98.0, 98.0, 82.4, 110.0]
        },
        boss: {
            tempoMs: 250,
            wave: "sawtooth",
            bassWave: "square",
            volume: 0.011,
            notes: [220.0, 220.0, 261.6, 293.7, 220.0, 311.1, 293.7, 261.6],
            bass: [110.0, 110.0, 98.0, 110.0, 87.3, 87.3, 82.4, 98.0]
        },
        rift: {
            tempoMs: 320,
            wave: "sine",
            bassWave: "triangle",
            volume: 0.013,
            notes: [329.6, 440.0, 523.3, 659.3, 587.3, 493.9, 440.0, 392.0],
            bass: [164.8, 130.8, 146.8, 123.5, 164.8, 146.8, 110.0, 123.5]
        },
        eclipse: {
            tempoMs: 420,
            wave: "triangle",
            bassWave: "sine",
            volume: 0.014,
            notes: [246.9, 311.1, 369.9, 493.9, 415.3, 369.9, 311.1, 246.9],
            bass: [123.5, 123.5, 98.0, 98.0, 110.0, 110.0, 123.5, 98.0]
        },
        porcelain: {
            tempoMs: 380,
            wave: "sine",
            bassWave: "sine",
            volume: 0.014,
            notes: [523.3, 493.9, 440.0, 392.0, 440.0, 523.3, 659.3, 587.3],
            bass: [130.8, 110.0, 146.8, 130.8, 110.0, 130.8, 164.8, 146.8]
        },
        nowhere: {
            tempoMs: 560,
            wave: "sine",
            bassWave: "triangle",
            volume: 0.015,
            notes: [392.0, 349.2, 329.6, 261.6, 293.7, 329.6, 246.9, 261.6],
            bass: [130.8, 130.8, 110.0, 110.0, 87.3, 87.3, 98.0, 130.8]
        }
    };

    function playBgmStep() {
        if (!available || muted || bgmMuted || !audioContext || audioContext.state !== "running") return;
        const pat = BGM_PATTERNS[musicMode] || BGM_PATTERNS.village;
        const idx = musicStep % pat.notes.length;
        const dur = (pat.tempoMs / 1000) * 0.85;
        const now = audioContext.currentTime;

        const lead = audioContext.createOscillator();
        const leadGain = audioContext.createGain();
        lead.type = pat.wave;
        lead.frequency.setValueAtTime(pat.notes[idx], now);
        leadGain.gain.setValueAtTime(0.0001, now);
        leadGain.gain.exponentialRampToValueAtTime(pat.volume, now + 0.02);
        leadGain.gain.exponentialRampToValueAtTime(0.0001, now + dur);
        lead.connect(leadGain);
        leadGain.connect(audioContext.destination);
        lead.start(now);
        lead.stop(now + dur + 0.02);

        if (idx % 2 === 0) {
            const bass = audioContext.createOscillator();
            const bassGain = audioContext.createGain();
            bass.type = pat.bassWave;
            bass.frequency.setValueAtTime(pat.bass[idx], now);
            bassGain.gain.setValueAtTime(0.0001, now);
            bassGain.gain.exponentialRampToValueAtTime(pat.volume * 0.65, now + 0.02);
            bassGain.gain.exponentialRampToValueAtTime(0.0001, now + dur * 1.8);
            bass.connect(bassGain);
            bassGain.connect(audioContext.destination);
            bass.start(now);
            bass.stop(now + dur * 1.9);
        }
        musicStep += 1;
    }

    function restartMusicLoop() {
        if (musicTimer !== null) {
            window.clearInterval(musicTimer);
            musicTimer = null;
        }
        if (!available || typeof window.setInterval !== "function") return;
        const pat = BGM_PATTERNS[musicMode] || BGM_PATTERNS.village;
        musicTimer = window.setInterval(playBgmStep, pat.tempoMs);
    }

    function unlock() {
        if (!available) return false;
        try {
            if (!audioContext) audioContext = new AudioContextConstructor();
        } catch (error) {
            available = false;
            console.error("Web Audio could not be initialized.", error);
            window.dispatchEvent(new Event("realm-audio-unavailable"));
            return false;
        }

        if (audioContext.state === "suspended") {
            audioContext.resume().catch(() => {});
        }
        if (musicTimer === null) restartMusicLoop();
        return true;
    }

    function playTone(tone) {
        const startTime = audioContext.currentTime + tone.delay;
        const oscillator = audioContext.createOscillator();
        const gain = audioContext.createGain();
        oscillator.type = tone.type;
        oscillator.frequency.setValueAtTime(tone.frequency, startTime);
        if (tone.endFrequency) {
            oscillator.frequency.exponentialRampToValueAtTime(
                tone.endFrequency,
                startTime + tone.duration
            );
        }
        gain.gain.setValueAtTime(0.0001, startTime);
        gain.gain.exponentialRampToValueAtTime(tone.volume, startTime + 0.012);
        gain.gain.exponentialRampToValueAtTime(0.0001, startTime + tone.duration);
        oscillator.connect(gain);
        gain.connect(audioContext.destination);
        oscillator.start(startTime);
        oscillator.stop(startTime + tone.duration + 0.01);
    }

    function play(name) {
        if (!available || muted || !audioContext || audioContext.state !== "running") return;
        const pattern = sounds[name];
        if (pattern) pattern.forEach(playTone);
    }

    function setMusicMode(mode) {
        if (!BGM_PATTERNS[mode] || mode === musicMode) return;
        musicMode = mode;
        if (musicTimer !== null) restartMusicLoop();
    }

    window.realmOfLegendsAudio = Object.freeze({
        unlock,
        play,
        setMusicMode,
        getMusicMode: () => musicMode,
        isAvailable: () => available,
        isMuted: () => muted,
        isBgmMuted: () => bgmMuted,
        setMuted: (value) => {
            muted = Boolean(value);
            try { window.localStorage.setItem(SFX_KEY, muted ? "1" : "0"); } catch {}
        },
        setBgmMuted: (value) => {
            bgmMuted = Boolean(value);
            try { window.localStorage.setItem(BGM_KEY, bgmMuted ? "1" : "0"); } catch {}
        }
    });
})();

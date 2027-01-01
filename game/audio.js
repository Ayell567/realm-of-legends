(() => {
    "use strict";

    const STORAGE_KEY = "realm_of_legends_muted";
    const AudioContextConstructor = window.AudioContext || window.webkitAudioContext;
    let audioContext = null;
    let available = typeof AudioContextConstructor === "function";
    let muted = false;

    try {
        muted = window.localStorage.getItem(STORAGE_KEY) === "1";
    } catch {
        muted = false;
    }

    const sounds = {
        hit: [
            { frequency: 245, endFrequency: 145, duration: 0.12, delay: 0, type: "square", volume: 0.045 }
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
        ]
    };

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
            audioContext.resume().catch((error) => {
                available = false;
                console.error("Web Audio could not be resumed.", error);
                window.dispatchEvent(new Event("realm-audio-unavailable"));
            });
        }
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

    window.realmOfLegendsAudio = Object.freeze({
        unlock,
        play,
        isAvailable: () => available,
        isMuted: () => muted,
        setMuted: (value) => {
            muted = Boolean(value);
            try {
                window.localStorage.setItem(STORAGE_KEY, muted ? "1" : "0");
            } catch {
                // Ignore storage errors in private browsing modes.
            }
        }
    });
})();

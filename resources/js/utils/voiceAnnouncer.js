const DIGIT_WORDS = {
    '0': 'kosong',
    '1': 'satu',
    '2': 'dua',
    '3': 'tiga',
    '4': 'empat',
    '5': 'lima',
    '6': 'enam',
    '7': 'tujuh',
    '8': 'delapan',
    '9': 'sembilan',
};

let sharedAudioCtx = null;
let announcementChain = Promise.resolve();

function getAudioContext() {
    if (typeof window === 'undefined') return null;
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) return null;

    if (!sharedAudioCtx) {
        sharedAudioCtx = new AudioCtx();
    }
    if (sharedAudioCtx.state === 'suspended') {
        sharedAudioCtx.resume().catch(() => {});
    }
    return sharedAudioCtx;
}

/**
 * Unlock browser audio & preload Indonesian TTS voices on user click.
 */
export function unlockAudioAndSpeech() {
    getAudioContext();
    if (typeof window !== 'undefined' && 'speechSynthesis' in window) {
        window.speechSynthesis.getVoices();
    }
}

/**
 * Convert queue code like "A001" into natural Indonesian spoken form: "A, kosong, kosong, satu".
 */
export function formatQueueCodeForSpeech(queueNumber = '') {
    return String(queueNumber)
        .trim()
        .split('')
        .map((ch) => DIGIT_WORDS[ch] ?? ch.toUpperCase())
        .join(', ');
}

/**
 * Play a warm two-tone lobby chime ("Ting-Tong") and resolve when finished.
 */
export function playLobbyChime() {
    return new Promise((resolve) => {
        const ctx = getAudioContext();
        if (!ctx) {
            resolve();
            return;
        }

        try {
            const notes = [
                { freq: 783.99, start: 0.0, duration: 0.35 },  // G5 ("Ting")
                { freq: 659.25, start: 0.32, duration: 0.55 }, // E5 ("Tong")
            ];

            notes.forEach(({ freq, start, duration }) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();

                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, ctx.currentTime + start);

                gain.gain.setValueAtTime(0.001, ctx.currentTime + start);
                gain.gain.exponentialRampToValueAtTime(0.24, ctx.currentTime + start + 0.03);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + start + duration);

                osc.connect(gain);
                gain.connect(ctx.destination);

                osc.start(ctx.currentTime + start);
                osc.stop(ctx.currentTime + start + duration);
            });

            setTimeout(resolve, 900);
        } catch {
            resolve();
        }
    });
}

function pickIndonesianVoice() {
    if (typeof window === 'undefined' || !('speechSynthesis' in window)) return null;
    const voices = window.speechSynthesis.getVoices() || [];

    return (
        voices.find((v) => v.lang?.toLowerCase() === 'id-id' && v.name?.toLowerCase().includes('natural')) ||
        voices.find((v) => v.lang?.toLowerCase() === 'id-id' && v.name?.toLowerCase().includes('google')) ||
        voices.find((v) => v.lang?.toLowerCase().startsWith('id')) ||
        null
    );
}

function speakIndonesianText(text) {
    return new Promise((resolve) => {
        if (typeof window === 'undefined' || !('speechSynthesis' in window)) {
            resolve();
            return;
        }

        try {
            const utterance = new SpeechSynthesisUtterance(text);
            const idVoice = pickIndonesianVoice();
            if (idVoice) {
                utterance.voice = idVoice;
            }
            utterance.lang = 'id-ID';
            utterance.rate = 0.92;
            utterance.pitch = 1.0;
            utterance.volume = 1.0;

            const safetyTimeout = setTimeout(resolve, 9000);
            utterance.onend = () => {
                clearTimeout(safetyTimeout);
                resolve();
            };
            utterance.onerror = () => {
                clearTimeout(safetyTimeout);
                resolve();
            };

            window.speechSynthesis.speak(utterance);
        } catch {
            resolve();
        }
    });
}

/**
 * Queue a full Indonesian voice announcement (Lobby Chime + Spoken Queue Number & Customer Name).
 */
export function announceQueueCall(queueNumber, customerName = '') {
    const spokenCode = formatQueueCodeForSpeech(queueNumber);
    const cleanName = String(customerName || '').trim();
    const sentence = cleanName && cleanName !== '-'
        ? `Nomor antrean, ${spokenCode}. Atas nama ${cleanName}. Silakan menuju kursi cukur.`
        : `Nomor antrean, ${spokenCode}. Silakan menuju kursi cukur.`;

    announcementChain = announcementChain
        .then(() => playLobbyChime())
        .then(() => speakIndonesianText(sentence))
        .catch(() => {});

    return announcementChain;
}

/**
 * Play a short test announcement to verify speakers and Indonesian TTS voice.
 */
export function announceTestVoice(shopName = 'KuproyCut') {
    announcementChain = announcementChain
        .then(() => playLobbyChime())
        .then(() => speakIndonesianText(`Suara panggilan antrean ${shopName} telah aktif.`))
        .catch(() => {});

    return announcementChain;
}

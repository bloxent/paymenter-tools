/* Bloxent Tools by zrzur.com. Everything here is worked out in the browser; only looking at a server, finding a player and "on my server" ask the shop. */
(() => {
const COLOURS = ['#000000', '#0000AA', '#00AA00', '#00AAAA', '#AA0000', '#AA00AA', '#FFAA00', '#AAAAAA', '#555555', '#5555FF', '#55FF55', '#55FFFF', '#FF5555', '#FF55FF', '#FFFF55', '#FFFFFF'];
const NAMES = ['black', 'dark_blue', 'dark_green', 'dark_aqua', 'dark_red', 'dark_purple', 'gold', 'gray', 'dark_gray', 'blue', 'green', 'aqua', 'red', 'light_purple', 'yellow', 'white'];
const DYES = { white: '#F9FFFE', orange: '#F9801D', magenta: '#C74EBD', light_blue: '#3AB3DA', yellow: '#FED83D', lime: '#80C71F', pink: '#F38BAA', gray: '#474F52', light_gray: '#9D9D97', cyan: '#169C9C', purple: '#8932B8', blue: '#3C44AA', brown: '#835432', green: '#5E7C16', red: '#B02E26', black: '#1D1D21' };
const FIRE = { white: 15790320, orange: 15435844, magenta: 12801229, light_blue: 6719955, yellow: 14602026, lime: 4312372, pink: 14188952, gray: 4408131, light_gray: 11250603, cyan: 2651799, purple: 8073150, blue: 2437522, brown: 5320730, green: 3887386, red: 11743532, black: 1973019 };
const OLD = { base: 'b', stripe_bottom: 'bs', stripe_top: 'ts', stripe_left: 'ls', stripe_right: 'rs', stripe_center: 'cs', stripe_middle: 'ms', stripe_downright: 'drs', stripe_downleft: 'dls', small_stripes: 'ss', cross: 'cr', straight_cross: 'sc', diagonal_left: 'ld', diagonal_right: 'rud', diagonal_up_left: 'lud', diagonal_up_right: 'rd', half_vertical: 'vh', half_vertical_right: 'vhr', half_horizontal: 'hh', half_horizontal_bottom: 'hhb', square_bottom_left: 'bl', square_bottom_right: 'br', square_top_left: 'tl', square_top_right: 'tr', triangle_bottom: 'bt', triangle_top: 'tt', triangles_bottom: 'bts', triangles_top: 'tts', circle: 'mc', rhombus: 'mr', border: 'bo', curly_border: 'cbo', bricks: 'bri', gradient: 'gra', gradient_up: 'gru', creeper: 'cre', skull: 'sku', flower: 'flo', mojang: 'moj', globe: 'glb', piglin: 'pig' };
const hex = (n) => '#' + n.toString(16).padStart(6, '0'), num = (c) => parseInt(c.slice(1), 16), rgb = (c) => [num(c) >> 16, num(c) >> 8 & 255, num(c) & 255], isHex = (c) => /^#[0-9a-f]{6}$/i.test(c);
const clamp = (n, a, b) => Math.min(b, Math.max(a, Number.isFinite(+n) ? +n : a)), whole = (n, a, b) => Math.round(clamp(n, a, b));
const quote = (s) => '"' + String(s).replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '"';

// ---- Pictures of the game
let game = null; const sheets = {};
const picture = (url) => sheets[url] ??= new Promise((good, bad) => { const i = new Image(); i.onload = () => good(i); i.onerror = bad; i.src = url; });
let font = null;
async function letters(set) {
    if (font || !set.font || !game?.letters?.length) return font;
    const sheet = await picture(set.font).catch(() => null); if (!sheet) return null;
    const c = document.createElement('canvas'); c.width = sheet.width; c.height = sheet.height; const x = c.getContext('2d', { willReadFrequently: true }); x.drawImage(sheet, 0, 0);
    const dots = x.getImageData(0, 0, c.width, c.height).data, side = c.width / 16, at = {};
    game.letters.forEach((row, v) => [...row].forEach((sign, u) => {
        if (sign === '\0') return; let wide = 0;
        for (let a = side - 1; a >= 0 && !wide; a--) for (let b = 0; b < side; b++) if (dots[((v * side + b) * c.width + u * side + a) * 4 + 3]) { wide = a + 1; break; }
        at[sign] = [u * side, v * side, Math.ceil(wide * 8 / side)];
    }));
    at[' '] = [0, 0, 3]; return font = { sheet, side, at };
}
const widthOf = (sign, bold, x) => (font?.at[sign] ? font.at[sign][2] + 1 : Math.ceil(x.measureText(sign).width) + 1) + (bold ? 1 : 0);

/** "&aHello &#ff8800you" becomes pieces with their looks. */
function pieces(text) {
    const out = []; let now = { colour: null }, part = '';
    const end = () => { if (part) out.push({ ...now, text: part }); part = ''; };
    for (let i = 0; i < text.length; i++) {
        if (text[i] === '&' || text[i] === '§') {
            const rest = text.slice(i + 1); let is;
            if ((is = rest.match(/^#([0-9a-f]{6})/i))) { end(); now = { colour: '#' + is[1].toLowerCase() }; i += 7; continue; }
            if ((is = rest.match(/^x((?:[&§][0-9a-f]){6})/i))) { end(); now = { colour: '#' + is[1].replace(/[&§]/g, '').toLowerCase() }; i += 13; continue; }
            if ((is = rest.match(/^[0-9a-fk-or]/i))) { end(); const k = is[0].toLowerCase(), c = parseInt(k, 16); if (!Number.isNaN(c)) now = { colour: COLOURS[c].toLowerCase() }; else if (k === 'r') now = { colour: null }; else now = { ...now, [{ l: 'bold', o: 'italic', n: 'under', m: 'strike', k: 'magic' }[k]]: true }; i++; continue; }
        }
        part += text[i];
    }
    end(); return out;
}
const bare = (text) => pieces(text).map((p) => p.text).join('');
function measure(text) { const x = document.createElement('canvas').getContext('2d'); x.font = '8px sans-serif'; return pieces(text).reduce((n, p) => n + [...p.text].reduce((m, s) => m + widthOf(s, p.bold, x), 0), 0); }

/** Paints lines the way the game writes them, with its own letters when they are here. */
function write(canvas, lines, { wide = 270, high = 10, usual = '#aaaaaa', shade = true, back = null } = {}) {
    if (!canvas) return; const ratio = Math.max(1, Math.round((canvas.clientWidth || wide * 2) * (window.devicePixelRatio || 1) / wide)), x = canvas.getContext('2d');
    canvas.width = wide * ratio; canvas.height = (lines.length * high + 2) * ratio; x.setTransform(ratio, 0, 0, ratio, 0, 0); x.imageSmoothingEnabled = false; x.font = '8px sans-serif'; x.textBaseline = 'top';
    if (back) { x.fillStyle = back; x.fillRect(0, 0, wide, canvas.height); }
    const ink = document.createElement('canvas'), y = ink.getContext('2d');
    lines.forEach((line, row) => {
        let at = 1; const top = row * high + 1;
        for (const p of pieces(line)) {
            const colour = p.colour ?? usual, dark = '#' + rgb(colour).map((n) => (n >> 2).toString(16).padStart(2, '0')).join('');
            for (let sign of p.text) {
                if (p.magic && font?.at[sign] && sign !== ' ') { const same = Object.keys(font.at).filter((s) => font.at[s][2] === font.at[sign][2]); sign = same[Math.floor(Math.random() * same.length)]; }
                const w = widthOf(sign, p.bold, x), one = (c, dx, dy) => {
                    const g = font?.at[sign];
                    if (g && sign !== ' ') {
                        ink.width = ink.height = font.side; y.imageSmoothingEnabled = false; y.drawImage(font.sheet, g[0], g[1], font.side, font.side, 0, 0, font.side, font.side); y.globalCompositeOperation = 'source-in'; y.fillStyle = c; y.fillRect(0, 0, font.side, font.side);
                        for (const more of p.bold ? [0, 1] : [0]) { if (p.italic) { for (let r = 0; r < 8; r++) x.drawImage(ink, 0, r * font.side / 8, font.side, font.side / 8, at + dx + more + (3.5 - r) / 4, top + dy + r, 8, 1); } else x.drawImage(ink, 0, 0, font.side, font.side, at + dx + more, top + dy, 8, 8); }
                    } else if (!g) { x.fillStyle = c; x.fillText(sign, at + dx, top + dy); if (p.bold) x.fillText(sign, at + dx + .6, top + dy); }
                    x.fillStyle = c; if (p.under) x.fillRect(at + dx - 1, top + dy + 8, w + 1, 1); if (p.strike) x.fillRect(at + dx - 1, top + dy + 3, w + 1, 1);
                };
                if (shade) one(dark, 1, 1); one(colour, 0, 0); at += w;
            }
        }
    });
}
function mix(stops, part) { if (stops.length === 1) return stops[0]; const at = clamp(part, 0, 1) * (stops.length - 1), i = Math.min(stops.length - 2, Math.floor(at)), a = rgb(stops[i]), b = rgb(stops[i + 1]); return '#' + a.map((n, k) => Math.round(n + (b[k] - n) * (at - i)).toString(16).padStart(2, '0')).join(''); }
const blend = (text, stops) => { const all = [...text]; return all.map((s, i) => s === ' ' ? ' ' : '&' + mix(stops, all.length > 1 ? i / (all.length - 1) : 0) + s).join(''); };
/** The other ways to write the same text. */
const ways = {
    amp: (t) => t.replace(/§/g, '&'),
    section: (t) => pieces(t).map((p) => code(p, '§')).join(''),
    bukkit: (t) => pieces(t).map((p) => code(p, '&')).join(''),
    mini: (t) => pieces(t).map((p) => { const named = COLOURS.findIndex((c) => c.toLowerCase() === p.colour), c = p.colour ? named >= 0 ? NAMES[named] : p.colour : null, tags = [c, p.bold && 'bold', p.italic && 'italic', p.under && 'underlined', p.strike && 'strikethrough', p.magic && 'obfuscated'].filter(Boolean); return tags.map((g) => `<${g}>`).join('') + p.text.replace(/\\/g, '\\\\').replace(/</g, '\\<') + [...tags].reverse().map((g) => `</${g}>`).join(''); }).join(''),
    json: (t) => JSON.stringify(['', ...pieces(t).map((p) => { const named = COLOURS.findIndex((c) => c.toLowerCase() === p.colour); return { text: p.text, ...(p.colour ? { color: named >= 0 ? NAMES[named] : p.colour } : {}), ...(p.bold ? { bold: true } : {}), ...(p.italic ? { italic: true } : {}), ...(p.under ? { underlined: true } : {}), ...(p.strike ? { strikethrough: true } : {}), ...(p.magic ? { obfuscated: true } : {}) }; })]),
};
function code(p, sign) { const named = COLOURS.findIndex((c) => c.toLowerCase() === p.colour); return (p.colour ? named >= 0 ? sign + named.toString(16) : sign + 'x' + [...p.colour.slice(1)].map((c) => sign + c).join('') : sign + 'r') + (p.bold ? sign + 'l' : '') + (p.italic ? sign + 'o' : '') + (p.under ? sign + 'n' : '') + (p.strike ? sign + 'm' : '') + (p.magic ? sign + 'k' : '') + p.text; }
const escaped = (t) => t.replace(/\\/g, '\\\\').replace(/[^\x20-\x7e]/g, (c) => '\\u' + c.charCodeAt(0).toString(16).padStart(4, '0'));

// ---- Small things
function sha1(bytes) { // only where the browser has no own way (pages without https)
    const w = new Uint32Array(80), h = [0x67452301, 0xEFCDAB89, 0x98BADCFE, 0x10325476, 0xC3D2E1F0], n = bytes.length, all = new Uint8Array(((n + 8 >> 6) + 1) * 64); all.set(bytes); all[n] = 128; const v = new DataView(all.buffer); v.setUint32(all.length - 8, Math.floor(n / 0x20000000)); v.setUint32(all.length - 4, n << 3 >>> 0);
    for (let o = 0; o < all.length; o += 64) { for (let i = 0; i < 16; i++) w[i] = v.getUint32(o + i * 4); for (let i = 16; i < 80; i++) { const t = w[i - 3] ^ w[i - 8] ^ w[i - 14] ^ w[i - 16]; w[i] = t << 1 | t >>> 31; } let [a, b, c, d, e] = h; for (let i = 0; i < 80; i++) { const f = i < 20 ? (b & c | ~b & d) + 0x5A827999 : i < 40 ? (b ^ c ^ d) + 0x6ED9EBA1 : i < 60 ? (b & c | b & d | c & d) + 0x8F1BBCDC : (b ^ c ^ d) + 0xCA62C1D6, t = (a << 5 | a >>> 27) + f + e + w[i] | 0; e = d; d = c; c = b << 30 | b >>> 2; b = a; a = t; } [a, b, c, d, e].forEach((x, i) => { h[i] = h[i] + x | 0; }); }
    return h.map((x) => (x >>> 0).toString(16).padStart(8, '0')).join('');
}
const digest = async (buffer) => window.crypto?.subtle ? [...new Uint8Array(await crypto.subtle.digest('SHA-1', buffer))].map((b) => b.toString(16).padStart(2, '0')).join('') : sha1(new Uint8Array(buffer));
/** A zip without packing: the few files of a data pack. */
function zip(files) {
    const table = Array.from({ length: 256 }, (_, n) => { for (let k = 0; k < 8; k++) n = n & 1 ? n >>> 1 ^ 0xEDB88320 : n >>> 1; return n >>> 0; }), text = new TextEncoder(), parts = [], list = []; let at = 0;
    const head = (sign, rest) => { const v = new DataView(new ArrayBuffer(rest.reduce((n, [s]) => n + s, 4))); let o = 4; v.setUint32(0, sign, true); for (const [s, n] of rest) { s === 2 ? v.setUint16(o, n, true) : v.setUint32(o, n, true); o += s; } return new Uint8Array(v.buffer); };
    for (const [name, body] of Object.entries(files)) { const n = text.encode(name), b = text.encode(body), sum = (b.reduce((c, x) => table[(c ^ x) & 255] ^ c >>> 8, -1) ^ -1) >>> 0, same = [[2, 20], [2, 2048], [2, 0], [2, 0], [2, 33], [4, sum], [4, b.length], [4, b.length], [2, n.length], [2, 0]]; const h = head(0x04034b50, same); parts.push(h, n, b); list.push(head(0x02014b50, [[2, 20], ...same, [2, 0], [2, 0], [2, 0], [4, 0], [4, at]]), n); at += h.length + n.length + b.length; }
    const size = list.reduce((n, p) => n + p.length, 0), count = Object.keys(files).length; return new Blob([...parts, ...list, head(0x06054b50, [[2, 0], [2, 0], [2, count], [2, count], [4, size], [4, at], [2, 0]])], { type: 'application/zip' });
}
function save(blob, name) { const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = name; document.body.append(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(a.href), 5000); }
const nbt = (is) => Array.isArray(is) ? '[' + is.map(nbt).join(',') + ']' : is && typeof is === 'object' ? is.raw ?? '{' + Object.entries(is).map(([k, v]) => k + ':' + nbt(v)).join(',') + '}' : typeof is === 'string' ? quote(is) : String(is);
const ints = (list) => ({ raw: '[I;' + list.join(',') + ']' });

// ---- The tools
const tools = {
    motd: () => ({
        s: { a: '&#ffb347&lMy server &8» &fnew season', b: '&7Survival &8| &7friends &8| &71.21' }, w: 'amp', on: 'a',
        begin() { this.$watch('s', () => this.paint()); this.paint(); },
        paint() { this.$nextTick(() => write(this.$refs.view, [this.s.a, this.s.b])); },
        add(sign) { const e = this.$refs[this.on], [from, to] = [e.selectionStart, e.selectionEnd], t = this.s[this.on]; this.s[this.on] = t.slice(0, from) + sign + t.slice(from); this.$nextTick(() => { e.focus(); e.setSelectionRange(to + sign.length, to + sign.length); }); },
        shade() { const e = this.$refs[this.on], t = this.s[this.on]; let [from, to] = [e.selectionStart, e.selectionEnd]; if (from === to) [from, to] = [0, t.length]; const part = pieces(t.slice(from, to)); this.s[this.on] = t.slice(0, from) + blend(part.map((p) => p.text).join(''), [this.from, this.to]).replace(/(&#[0-9a-f]{6})/g, '$1' + (part.some((p) => p.bold) ? '&l' : '')) + t.slice(to); }, from: '#ffb347', to: '#ff5f8f',
        middle() { const t = this.s[this.on].replace(/^((?:[&§](?:#[0-9a-f]{6}|[0-9a-fk-or]))*) +/i, '$1'), free = 270 - measure(t); this.s[this.on] = free > 3 ? ' '.repeat(Math.round(free / 2 / 4)) + t : t; },
        get wide() { return Math.max(measure(this.s.a), measure(this.s.b)) > 270; }, get own() { return pieces(this.s.a + this.s.b).some((p) => p.colour && !COLOURS.some((c) => c.toLowerCase() === p.colour)); },
        get text() { const both = this.s.b ? this.s.a + '\n' + this.s.b : this.s.a; return this.w === 'mini' ? both.split('\n').map(ways.mini).join('<newline>') : 'motd=' + this.line; },
        get line() { return [this.s.a, this.s.b].filter((t, i) => !i || t).map((t) => escaped(ways.section(t).replace(/^§r/, ''))).join('\\n'); },
        giving() { return ['motd', { text: this.line }]; },
    }),
    colours: () => ({
        s: { text: 'Welcome to the server', stops: ['#ffb347', '#ff5f8f', '#8f87e0'], bold: false, italic: false, under: false }, w: 'amp',
        begin() { this.$watch('s', () => this.paint()); this.paint(); }, paint() { this.$nextTick(() => write(this.$refs.view, [this.made], { wide: clamp(measure(this.made) + 4, 120, 420), high: 11 })); },
        get made() { const more = (this.s.bold ? '&l' : '') + (this.s.italic ? '&o' : '') + (this.s.under ? '&n' : ''); return blend(this.s.text.slice(0, 200), this.s.stops.filter(isHex).length ? this.s.stops.filter(isHex) : ['#ffffff']).replace(/(&#[0-9a-f]{6})/g, '$1' + more); },
        get text() { if (this.w === 'mini') { const t = this.s.text.slice(0, 200).replace(/\\/g, '\\\\').replace(/</g, '\\<'), tags = [this.s.bold && 'bold', this.s.italic && 'italic', this.s.under && 'underlined'].filter(Boolean); return `<gradient:${this.s.stops.filter(isHex).join(':')}>` + tags.map((g) => `<${g}>`).join('') + t + [...tags].reverse().map((g) => `</${g}>`).join('') + '</gradient>'; } return ways[this.w](this.made); },
    }),
    icon: () => ({
        s: { fit: 'cover', soft: true, back: '' }, image: null, name: '', data: '', begin() { this.$watch('s', () => this.paint()); },
        async file(e) { const f = e.target?.files?.[0] ?? e.dataTransfer?.files?.[0]; if (!f || !f.type.startsWith('image/') || f.size > 3e7) return this.say(this.set.w.no_picture, true); this.name = f.name; const u = URL.createObjectURL(f); this.image = await picture(u).catch(() => null); URL.revokeObjectURL(u); this.image ? this.paint() : this.say(this.set.w.no_picture, true); },
        paint() {
            if (!this.image) return; const i = this.image, c = document.createElement('canvas'), x = c.getContext('2d'); c.width = c.height = 64; if (isHex(this.s.back)) { x.fillStyle = this.s.back; x.fillRect(0, 0, 64, 64); }
            // Halved step by step, so that small letters stay readable.
            let from = i, [w, h] = [i.width, i.height]; const cut = this.s.fit === 'cover' ? Math.min(w, h) : 0; let [a, b, cw, ch] = cut ? [(w - cut) / 2, (h - cut) / 2, cut, cut] : [0, 0, w, h];
            if (this.s.soft) while (Math.max(cw, ch) > 256) { const t = document.createElement('canvas'); t.width = Math.max(1, Math.round(cw / 2)); t.height = Math.max(1, Math.round(ch / 2)); const y = t.getContext('2d'); y.imageSmoothingQuality = 'high'; y.drawImage(from, a, b, cw, ch, 0, 0, t.width, t.height); from = t; [a, b, cw, ch] = [0, 0, t.width, t.height]; }
            x.imageSmoothingEnabled = this.s.soft; x.imageSmoothingQuality = 'high'; const scale = 64 / Math.max(cw, ch), [tw, th] = [cw * scale, ch * scale]; x.drawImage(from, a, b, cw, ch, (64 - tw) / 2, (64 - th) / 2, tw, th); this.data = c.toDataURL('image/png');
        },
        load() { fetch(this.data).then((r) => r.blob()).then((b) => save(b, 'server-icon.png')); }, get ready() { return this.data !== ''; }, giving() { return ['icon', { picture: this.data.split(',')[1] }]; }, text: '',
    }),
    person: () => ({
        s: { name: '' }, found: null, wrong: '', busy: false, begin() { this.s.name && this.find(); },
        async find() { if (!this.s.name.trim() || this.busy) return; this.busy = true; const r = await this.$wire.person(this.s.name.trim()).catch(() => null); this.busy = false; this.found = r?.good ?? null; this.wrong = r?.wrong ?? (r ? '' : this.set.w.silent); if (this.found?.skin) this.$nextTick(() => this.paint()); },
        async paint() {
            const skin = await picture(this.found.skin).catch(() => null), c = this.$refs.view; if (!skin || !c) return; const x = c.getContext('2d'), old = skin.height < 64, slim = this.found.slim, arm = slim ? 3 : 4; c.width = 44; c.height = 36; x.imageSmoothingEnabled = false;
            const put = (u, v, w, h, a, b, flip) => { x.save(); if (flip) { x.translate(a + w, b); x.scale(-1, 1); x.drawImage(skin, u, v, w, h, 0, 0, w, h); } else x.drawImage(skin, u, v, w, h, a, b, w, h); x.restore(); };
            const body = (o, back) => { const f = back ? 8 + 8 : 0, at = 4 - arm;
                for (const more of old ? [0] : [0, 1]) { const k = more * 16;
                    put(back ? 24 : 8, 8, 8, 8, o + 4, 2); put(back ? 56 : 40, 8, 8, 8, o + 4, 2);
                    put(back ? 32 : 20, 20 + k, 8, 12, o + 4, 10);
                    const [right, left] = back ? [44 + arm + 4, old ? 0 : (more ? 52 : 36) + arm + 4] : [44, old ? 0 : more ? 52 : 36];
                    put(right, 20 + k, arm, 12, back ? o + 12 : o + at, 10); old ? put(back ? 52 : 44, 20, arm, 12, back ? o + at : o + 12, 10, true) : put(left, 52, arm, 12, back ? o + at : o + 12, 10);
                    put(back ? 12 : 4, 20 + k, 4, 12, back ? o + 8 : o + 4, 22); old ? put(back ? 12 : 4, 20, 4, 12, back ? o + 4 : o + 8, 22, true) : put((more ? 0 : 16) + (back ? 12 : 4), 52, 4, 12, back ? o + 4 : o + 8, 22); } };
            body(1, false); body(25, true);
        },
        load() { fetch(this.found.skin).then((r) => r.blob()).then((b) => save(b, this.found.name + '.png')); }, get text() { return this.found ? `/give @p minecraft:player_head[profile=${this.found.name}]` : ''; },
    }),
    look: () => ({
        s: { address: '', kind: 'java' }, found: null, wrong: '', busy: false, begin() { this.s.address && this.find(); },
        async find() { if (!this.s.address.trim() || this.busy) return; this.busy = true; const r = await this.$wire.look(this.s.address.trim(), this.s.kind).catch(() => null); this.busy = false; this.found = r?.good ?? null; this.wrong = r?.wrong ?? (r ? '' : this.set.w.silent); if (this.found) this.$nextTick(() => write(this.$refs.view, this.found.name.split('\n').slice(0, 2).map((l) => l.replace(/&/g, '＆')))); }, text: '',
    }),
    memory: () => ({
        s: { kind: 'plugins', players: 15, many: 20, view: 10 }, text: '', begin() {},
        /** What servers of this kind need by experience, in gigabytes, rounded up to what can be bought. */
        get need() { const p = clamp(this.s.players, 1, 500), m = this.s.kind === 'plain' ? 0 : clamp(this.s.many, 0, 600), far = (clamp(this.s.view, 4, 32) / 10) ** 1.5, [base, each, more] = { plain: [1.6, .055, 0], plugins: [1.9, .065, .02], mods: [3, .1, .026] }[this.s.kind]; const n = base + p * each * far + m * more; return n <= 8 ? Math.ceil(n) : Math.ceil(n / 2) * 2; },
        get fits() { const all = this.set.goods.filter((g) => g.memory).sort((a, b) => a.memory - b.memory); return all.find((g) => g.memory >= this.need * 1000) ?? null; },
    }),
    flags: () => ({
        s: { gb: 4, kind: 'even', jar: 'server.jar', window: false }, begin() {},
        get text() {
            const mb = Math.round(clamp(this.s.gb, .5, 128) * 1024), big = mb >= 12288, jar = (this.s.jar.trim() || 'server.jar').replace(/[^\w.\-/]/g, ''), more = this.s.window ? '' : ' nogui';
            const middle = { plain: '', low: ' -XX:+UseZGC -XX:+AlwaysPreTouch -XX:+DisableExplicitGC -XX:+PerfDisableSharedMem', even: ` -XX:+UseG1GC -XX:+ParallelRefProcEnabled -XX:MaxGCPauseMillis=200 -XX:+UnlockExperimentalVMOptions -XX:+DisableExplicitGC -XX:+AlwaysPreTouch -XX:G1NewSizePercent=${big ? 40 : 30} -XX:G1MaxNewSizePercent=${big ? 50 : 40} -XX:G1HeapRegionSize=${big ? 16 : 8}M -XX:G1ReservePercent=${big ? 15 : 20} -XX:G1HeapWastePercent=5 -XX:G1MixedGCCountTarget=4 -XX:InitiatingHeapOccupancyPercent=${big ? 20 : 15} -XX:G1MixedGCLiveThresholdPercent=90 -XX:G1RSetUpdatingPauseTimePercent=5 -XX:SurvivorRatio=32 -XX:+PerfDisableSharedMem -XX:MaxTenuringThreshold=1` }[this.s.kind];
            return `java -Xms${mb}M -Xmx${mb}M${middle} -jar ${jar}${more}`;
        },
    }),
    nether: () => ({
        s: { x: 1200, y: 64, z: -840 }, begin() {}, there(k) { return Math.floor(whole(this.s[k], -3e7, 3e7) / 8); }, back(k, v) { this.s[k] = whole(v, -3750000, 3750000) * 8; }, get height() { return whole(clamp(this.s.y, 5, 122), 5, 122); },
        get saved() { const far = Math.hypot(whole(this.s.x, -3e7, 3e7), whole(this.s.z, -3e7, 3e7)); return [Math.round(far), Math.round(far / 8)]; }, get text() { return `/execute in minecraft:the_nether run tp @s ${this.there('x')} ${this.height} ${this.there('z')}`; },
    }),
    ticks: () => ({
        s: { ticks: 1200 }, begin() {}, set1(by, v) { this.s.ticks = Math.round(clamp(v, 0, 1e9) * by); }, as(by) { return +(clamp(this.s.ticks, 0, 2e10) / by).toFixed(3); }, get repeaters() { return Math.ceil(clamp(this.s.ticks, 0, 2e10) / 8); }, get text() { return `/schedule function shop:later ${Math.max(1, Math.round(clamp(this.s.ticks, 1, 2147483647)))}t`; },
    }),
    materials: () => ({
        s: { want: [['beacon', 1]], open: {} }, begin() {},
        /** Things that are taken as they are, though something could be made into them. */
        stop: new Set(['leather', 'white_wool', 'string', 'flint', 'bone_meal', 'sand', 'gravel', 'clay_ball', 'wheat', 'dried_kelp', 'slime_ball', 'honey_bottle', 'nether_star', 'diamond', 'emerald', 'coal', 'redstone', 'lapis_lazuli', 'iron_ingot', 'gold_ingot', 'copper_ingot', 'netherite_ingot', 'quartz', 'amethyst_shard']),
        way(at) { const loops = (w) => w[1].length === 1 && (game.recipes[w[1][0][0]] ?? []).some((b) => b[1].some((p) => p[0] === at)); return (game.recipes[at] ?? []).find((w) => !loops(w)); },
        pick(at) { const id = game.items[at][0], had = this.s.want.find((w) => w[0] === id); had ? had[1]++ : this.s.want.push([id, 1]); },
        get list() {
            if (!game) return []; const need = {}, spare = {}, rows = {};
            const take = (at, many, deep, above) => {
                if (spare[at]) { const from = Math.min(spare[at], many); spare[at] -= from; many -= from; } if (!many) return;
                const id = game.items[at][0], way = this.way(at), said = this.s.open[id], split = way && deep < 16 && !above.includes(at) && (said ?? (way[2] < 3 && !this.stop.has(id)));
                if (!split) { rows[at] = { at, id, can: !!way && !above.includes(at), kinds: rows[at]?.kinds ?? 1 }; need[at] = (need[at] ?? 0) + many; return; }
                const times = Math.ceil(many / way[0]); spare[at] = (spare[at] ?? 0) + times * way[0] - many; for (const [p, n, kinds] of way[1]) { take(p, n * times, deep + 1, [...above, at]); if (rows[p] && kinds > 1) rows[p].kinds = kinds; }
            };
            for (const [id, many] of this.s.want) { const at = game.at[id]; if (at !== undefined) { const way = this.way(at), n = whole(many, 1, 1e6); if (way) { const times = Math.ceil(n / way[0]); spare[at] = (spare[at] ?? 0) + times * way[0] - n; for (const [p, k, kinds] of way[1]) { take(p, k * times, 1, [at]); if (rows[p] && kinds > 1) rows[p].kinds = kinds; } } else take(at, n, 0, []); } }
            return Object.values(rows).map((r) => ({ ...r, many: need[r.at] })).sort((a, b) => b.many - a.many);
        },
        packed(n, id) { const size = stack(id), parts = [], boxes = Math.floor(n / size / 27), rest = n - boxes * 27 * size; if (boxes) parts.push(boxes + ' × 27 × ' + size); if (Math.floor(rest / size)) parts.push(Math.floor(rest / size) + ' × ' + size); if (rest % size) parts.push(String(rest % size)); return parts.join(' + '); },
        get text() { return this.list.map((r) => `${r.many} × ${game.items[r.at][1]}`).join('\n'); },
    }),
    enchant: () => ({
        s: { item: 'diamond_sword', has: { sharpness: 5, unbreaking: 3 }, name: '', whole: false, all: false, who: '', many: 1, v: 'new' }, begin() {},
        pick(at) { this.s.item = game.items[at][0]; if (!this.s.all) for (const k in this.s.has) if (!this.fits(k)) delete this.s.has[k]; }, fits(k) { return this.s.item === 'enchanted_book' || game.enchantments[k].fits.includes(game.at[this.s.item]); },
        get rows() { return game ? Object.keys(game.enchantments).map((id, i) => ({ id, name: game.enchanted[i], ...game.enchantments[id] })).filter((e) => this.s.all || this.fits(e.id)) : []; },
        off(e) { return !this.s.all && !this.s.has[e.id] && this.s.item !== 'enchanted_book' && e.not.some((n) => this.s.has[n]); }, level(id, n) { n = whole(n, 0, 255); n ? this.s.has[id] = n : delete this.s.has[id]; },
        get text() { const has = Object.fromEntries(Object.entries(this.s.has).map(([k, n]) => ['minecraft:' + k, n])), book = this.s.item === 'enchanted_book', name = this.s.name.trim(); return give(this, this.s.item, this.s.v === 'old' ? { ...(Object.keys(has).length ? { [book ? 'StoredEnchantments' : 'Enchantments']: Object.entries(has).map(([id, n]) => ({ id, lvl: { raw: n + 's' } })) } : {}), ...(name ? { display: { Name: { raw: single(JSON.stringify({ text: name, italic: false })) } } } : {}), ...(this.s.whole ? { Unbreakable: { raw: '1b' } } : {}) } : { ...(Object.keys(has).length ? { [book ? 'stored_enchantments' : 'enchantments']: { raw: (this.s.v === 'mid' ? '{levels:' : '') + '{' + Object.entries(has).map(([k, n]) => `"${k}":${n}`).join(',') + '}' + (this.s.v === 'mid' ? '}' : '') } } : {}), ...(name ? { custom_name: this.s.v === 'mid' ? { raw: single(JSON.stringify({ text: name, italic: false })) } : { text: name, italic: { raw: 'false' } } } : {}), ...(this.s.whole ? { unbreakable: {} } : {}) }); },
        giving() { return ['command', { line: this.text }]; }, needs: true,
    }),
    recipe: () => ({
        s: { kind: 'shaped', grid: Array(9).fill(''), out: 'diamond', many: 1, name: '', v: 'new', time: 10, xp: .1 }, on: 0, begin() { if (!this.s.grid.some(Boolean)) this.s.grid = ['', '', '', '', 'dirt', '', '', '', '']; },
        pick(at) { const id = game.items[at][0]; this.on === 'out' ? this.s.out = id : this.s.grid[this.on] = id; }, get oven() { return ['smelting', 'blasting', 'smoking', 'campfire_cooking'].includes(this.s.kind); },
        get file() { return (this.s.name.trim().toLowerCase().replace(/[^a-z0-9_]+/g, '_').replace(/^_+|_+$/g, '') || this.s.out + '_own').slice(0, 40); },
        get recipe() {
            const m = (id) => 'minecraft:' + id, one = (id) => this.s.v === 'new' ? m(id) : { item: m(id) }, out = (n) => ({ [this.s.v === 'old' ? 'item' : 'id']: m(this.s.out), ...(n ? { count: n } : {}) }), many = whole(this.s.many, 1, stack(this.s.out)), used = this.s.grid.filter(Boolean);
            if (this.oven) return { type: m(this.s.kind), ingredient: one(this.s.grid[0] || this.s.grid.find(Boolean) || 'dirt'), result: this.s.v === 'old' ? m(this.s.out) : out(0), experience: clamp(this.s.xp, 0, 100), cookingtime: Math.round(clamp(this.s.time, .05, 3600) * 20) };
            if (this.s.kind === 'shapeless') return { type: 'minecraft:crafting_shapeless', category: 'misc', ingredients: used.map(one), result: out(many) };
            const rows = [0, 1, 2].filter((r) => [0, 1, 2].some((c) => this.s.grid[r * 3 + c])), cols = [0, 1, 2].filter((c) => [0, 1, 2].some((r) => this.s.grid[r * 3 + c])), span = (a) => a.length ? Array.from({ length: a.at(-1) - a[0] + 1 }, (_, i) => a[0] + i) : [], kinds = [...new Set(used)], sign = (id) => id ? 'ABCDEFGHI'[kinds.indexOf(id)] : ' ';
            return { type: 'minecraft:crafting_shaped', category: 'misc', pattern: span(rows).map((r) => span(cols).map((c) => sign(this.s.grid[r * 3 + c])).join('')), key: Object.fromEntries(kinds.map((id) => [sign(id), one(id)])), result: out(many) };
        },
        get mark() { const about = 'Own recipes'; return this.s.v === 'old' ? { pack: { pack_format: 26, supported_formats: { min_inclusive: 4, max_inclusive: 26 }, description: about } } : this.s.v === 'mid' ? { pack: { pack_format: 48, supported_formats: { min_inclusive: 41, max_inclusive: 48 }, description: about } } : { pack: { pack_format: 57, supported_formats: { min_inclusive: 57, max_inclusive: 9999 }, min_format: 57, max_format: 9999, description: about } }; },
        get ready() { return this.s.grid.some(Boolean); }, get text() { return JSON.stringify(this.recipe, null, 2); }, /** The folder lost its last letter with 1.21. */
        get folders() { return { old: ['recipes'], mid: ['recipe', 'recipes'], new: ['recipe'] }[this.s.v] ?? ['recipe']; }, load() { save(zip({ 'pack.mcmeta': JSON.stringify(this.mark, null, 2), ...Object.fromEntries(this.folders.map((f) => [`data/shop/${f}/${this.file}.json`, this.text])) }), this.file + '.zip'); }, giving() { return ['recipe', { name: this.file, recipe: this.recipe, mark: this.mark, folders: this.folders }]; },
    }),
    fireworks: () => ({
        s: { flight: 2, many: 16, who: '', v: 'new', stars: [{ shape: 'large_ball', colours: ['orange', 'yellow'], fades: ['pink'], trail: true, twinkle: false }] }, on: 0, begin() { this.$watch('s', () => { clearTimeout(this.soon); this.soon = setTimeout(() => this.fire(), 250); }); this.fire(); },
        get star() { return this.s.stars[Math.min(this.on, this.s.stars.length - 1)]; }, more() { this.s.stars.length < 7 && (this.s.stars.push(JSON.parse(JSON.stringify(this.star))), this.on = this.s.stars.length - 1); }, less(i) { this.s.stars.length > 1 && (this.s.stars.splice(i, 1), this.on = 0); }, flip(list, c) { const at = list.indexOf(c); at < 0 ? list.length < 8 && list.push(c) : list.splice(at, 1); },
        fire() {
            const c = this.$refs.view; if (!c) return; const x = c.getContext('2d'), calm = matchMedia('(prefers-reduced-motion: reduce)').matches; c.width = 480; c.height = 300; cancelAnimationFrame(this.frame); const dots = [];
            this.s.stars.forEach((star, n) => {
                const cs = (star.colours.length ? star.colours : ['white']).map((k) => hex(FIRE[k])), fs = star.fades.map((k) => hex(FIRE[k])), put = (a, b) => dots.push({ a, b, c: cs[dots.length % cs.length], f: fs.length ? fs[dots.length % fs.length] : null, trail: star.trail, twinkle: star.twinkle, late: n * 6 }), r = star.shape === 'large_ball' ? 1.35 : .75;
                if (star.shape === 'star' || star.shape === 'creeper') {
                    const lines = star.shape === 'star' ? Array.from({ length: 11 }, (_, i) => { const t = -Math.PI / 2 + i * Math.PI / 5, l = i % 2 ? .42 : 1; return [Math.cos(t) * l, Math.sin(t) * l]; }) : null;
                    if (lines) for (let i = 0; i < 10; i++) for (let k = 0; k < 6; k++) put(lines[i][0] + (lines[i + 1][0] - lines[i][0]) * k / 6, lines[i][1] + (lines[i + 1][1] - lines[i][1]) * k / 6);
                    else ['XX..XX', 'XX..XX', '..XX..', '.XXXX.', '.XXXX.', '.X..X.'].forEach((row, v) => [...row].forEach((k, u) => { if (k === 'X') for (const [du, dv] of [[0, 0], [.5, 0], [0, .5], [.5, .5]]) put((u + du - 2.75) / 3, (v + dv - 2.75) / 3); }));
                } else for (let i = 0; i < (r > 1 ? 150 : 80); i++) { const t = i * 2.399963, l = Math.sqrt((i + .5) / (r > 1 ? 150 : 80)); star.shape === 'burst' ? put((Math.random() - .5) * .9, -Math.random() * 1.3 + .3) : put(Math.cos(t) * l * r, Math.sin(t) * l * r); }
            });
            const show = (t) => {
                x.fillStyle = t < 1 || calm ? '#0e1020' : 'rgba(14,16,32,.34)'; x.fillRect(0, 0, c.width, c.height);
                for (const d of dots) { const k = t - d.late; if (k < 0) continue; const go = 1 - Math.exp(-k / 9), old = clamp(k / 55, 0, 1); if (old >= 1 || (d.twinkle && old > .55 && Math.random() < .5)) continue; x.globalAlpha = 1 - old ** 3; x.fillStyle = d.f && old > .4 ? mix([d.c, d.f], (old - .4) / .4) : d.c; const s = 4; if (d.trail) { x.globalAlpha *= .45; x.fillRect(240 + d.a * 92 * go * .88 - 1, 140 + d.b * 92 * go * .88 + old * old * 20, 2, 2); x.globalAlpha = 1 - old ** 3; } x.fillRect(240 + d.a * 92 * go - s / 2, 140 + d.b * 92 * go + old * old * 30 - s / 2, s, s); } x.globalAlpha = 1;
            };
            if (calm) return show(24); let t = 0; const step = () => { show(t++); if (t < 62 + this.s.stars.length * 6) this.frame = requestAnimationFrame(step); else { x.fillStyle = '#0e1020'; show(0); show(24); } }; step();
        },
        get text() { const n = (l) => ints(l.map((k) => FIRE[k])), shape = { small_ball: 0, large_ball: 1, star: 2, creeper: 3, burst: 4 }, f = whole(this.s.flight, 1, 3); return give(this, 'firework_rocket', this.s.v === 'old' ? { Fireworks: { Flight: { raw: f + 'b' }, Explosions: this.s.stars.map((s) => ({ Type: { raw: shape[s.shape] + 'b' }, Colors: n(s.colours.length ? s.colours : ['white']), ...(s.fades.length ? { FadeColors: n(s.fades) } : {}), ...(s.trail ? { Trail: { raw: '1b' } } : {}), ...(s.twinkle ? { Flicker: { raw: '1b' } } : {}) })) } } : { fireworks: { flight_duration: f, explosions: this.s.stars.map((s) => ({ shape: s.shape, colors: n(s.colours.length ? s.colours : ['white']), ...(s.fades.length ? { fade_colors: n(s.fades) } : {}), ...(s.trail ? { has_trail: true } : {}), ...(s.twinkle ? { has_twinkle: true } : {}) })) } }); },
        giving() { return ['command', { line: this.text }]; }, needs: true,
    }),
    banner: () => ({
        s: { base: 'purple', has: [['gradient_up', 'orange'], ['stripe_bottom', 'black'], ['triangles_bottom', 'yellow'], ['circle', 'yellow'], ['border', 'black']], shield: false, who: '', many: 1, v: 'new' }, colour: 'white', begin() { this.$watch('s', () => this.paint()); this.paint(); this.small(); },
        async paint() { const sheet = await picture(this.set.patterns).catch(() => null), c = this.$refs.view; if (!sheet || !c) return; c.width = 20; c.height = 40; const x = c.getContext('2d'); layer(x, sheet, 0, DYES[this.s.base]); for (const [k, col] of this.s.has) { const i = game.patterns.indexOf(k); i > 0 && layer(x, sheet, i, DYES[col]); } },
        async small() { const sheet = await picture(this.set.patterns).catch(() => null); if (sheet) this.$nextTick(() => this.$root.querySelectorAll('canvas[data-pattern]').forEach((c) => { c.width = 20; c.height = 40; const x = c.getContext('2d'); layer(x, sheet, 0, DYES.gray); layer(x, sheet, +c.dataset.pattern, DYES.white); })); },
        put(k) { this.s.has.length < 16 && this.s.has.push([k, this.colour]); }, up(i) { if (i) { const [one] = this.s.has.splice(i, 1); this.s.has.splice(i - 1, 0, one); } }, called(k) { return game.woven[game.patterns.indexOf(k)]; },
        get text() { const at = Object.keys(DYES), mine = this.s.has, item = this.s.shield ? 'shield' : this.s.base + '_banner'; return give(this, item, this.s.v === 'old' ? { BlockEntityTag: { ...(this.s.shield ? { Base: at.indexOf(this.s.base) } : {}), Patterns: mine.filter(([k]) => OLD[k]).map(([k, c]) => ({ Pattern: OLD[k], Color: at.indexOf(c) })) } } : { ...(this.s.shield ? { base_color: this.s.base } : {}), ...(mine.length ? { banner_patterns: mine.map(([k, c]) => ({ pattern: k, color: c })) } : {}) }); },
        giving() { return ['command', { line: this.text }]; }, needs: true,
    }),
    pack: () => ({
        s: { url: '', must: false }, name: '', sum: '', size: 0, top: null, busy: false, begin() {},
        async file(e) { const f = e.target?.files?.[0] ?? e.dataTransfer?.files?.[0]; if (!f) return; if (f.size > 262144000) return this.say(this.set.w.too_big, true); this.busy = true; const b = await f.arrayBuffer(); this.sum = await digest(b); this.name = f.name; this.size = f.size; this.top = inside(new Uint8Array(b)).includes('pack.mcmeta'); this.busy = false; },
        get good() { return /^https:\/\/[^\s"\\]+\.[^\s"\\]+$/.test(this.s.url.trim()); }, get ready() { return this.good && this.sum !== ''; },
        get text() { return this.sum ? `resource-pack=${this.s.url.trim().replace(/([\\:=#!])/g, '\\$1')}\nresource-pack-sha1=${this.sum}\nrequire-resource-pack=${this.s.must}` : ''; }, giving() { return ['pack', { url: this.s.url.trim(), sum: this.sum, must: this.s.must }]; },
    }),
};
const stack = (id) => /(_sword|_pickaxe|_axe|_shovel|_hoe|_helmet|_chestplate|_leggings|_boots|_boat|_raft|minecart|_bed|_horse_armor|music_disc_.*|potion|_bucket|shulker_box|_spear|_bundle)$|^(bow|crossbow|trident|mace|shield|elytra|shears|fishing_rod|flint_and_steel|brush|spyglass|saddle|totem_of_undying|enchanted_book|cake|bundle|goat_horn|writable_book|knowledge_book|.*_on_a_stick|mushroom_stew|rabbit_stew|beetroot_soup|suspicious_stew|wolf_armor)$/.test(id) ? 1 : /(_sign|_banner|egg)$|^(bucket|snowball|ender_pearl|honey_bottle|written_book|armor_stand)$/.test(id) ? 16 : 64;
/** What people look for most stands first, as long as nobody searches. */
const KNOWN = ['diamond_sword', 'diamond_pickaxe', 'diamond_axe', 'diamond_shovel', 'diamond_helmet', 'diamond_chestplate', 'diamond_leggings', 'diamond_boots', 'netherite_sword', 'netherite_pickaxe', 'netherite_axe', 'netherite_helmet', 'netherite_chestplate', 'netherite_leggings', 'netherite_boots', 'bow', 'crossbow', 'trident', 'mace', 'elytra', 'shield', 'fishing_rod', 'enchanted_book', 'iron_sword', 'iron_pickaxe', 'crafting_table', 'furnace', 'chest', 'ender_chest', 'hopper', 'beacon', 'enchanting_table', 'anvil', 'brewing_stand', 'bookshelf', 'smithing_table', 'piston', 'observer', 'dispenser', 'repeater', 'comparator', 'rail', 'powered_rail', 'tnt', 'golden_apple', 'enchanted_golden_apple', 'diamond', 'emerald', 'iron_ingot', 'gold_ingot', 'netherite_ingot', 'coal', 'redstone', 'lapis_lazuli', 'stick', 'oak_planks', 'oak_log', 'cobblestone', 'stone', 'dirt', 'glass', 'obsidian', 'nether_star', 'totem_of_undying', 'shulker_box', 'lantern', 'torch', 'bread', 'cake', 'saddle', 'name_tag'];
const known = (id) => { const at = KNOWN.indexOf(id); return at < 0 ? 999 : at; };
const single = (s) => "'" + s.replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
/** /give in the way of the chosen version. */
const give = (t, item, has) => { const who = /^\w{1,16}$/.test(t.s.who.trim()) ? t.s.who.trim() : '@p', many = whole(t.s.many, 1, 6400), keys = Object.entries(has); return `/give ${who} minecraft:${item}` + (!keys.length ? '' : t.s.v === 'old' ? nbt(has) : '[' + keys.map(([k, v]) => k + '=' + nbt(v)).join(',') + ']') + (many > 1 ? ' ' + many : ''); };
const layer = (x, sheet, i, colour) => { const c = document.createElement('canvas'); c.width = 20; c.height = 40; const y = c.getContext('2d'); y.drawImage(sheet, i * 20, 0, 20, 40, 0, 0, 20, 40); y.globalCompositeOperation = 'multiply'; y.fillStyle = colour; y.fillRect(0, 0, 20, 40); y.globalCompositeOperation = 'destination-in'; y.drawImage(sheet, i * 20, 0, 20, 40, 0, 0, 20, 40); x.drawImage(c, 0, 0); };
/** The names of the files in a zip, from the list at its end. */
function inside(b) { const v = new DataView(b.buffer), out = []; let e = b.length - 22; while (e >= 0 && e > b.length - 66000 && v.getUint32(e, true) !== 0x06054b50) e--; if (e < 0 || v.getUint32(e, true) !== 0x06054b50) return out; let at = v.getUint32(e + 16, true); for (let i = v.getUint16(e + 10, true); i-- && at + 46 <= b.length && v.getUint32(at, true) === 0x02014b50;) { const n = v.getUint16(at + 28, true); out.push(new TextDecoder().decode(b.subarray(at + 46, at + 46 + n))); at += 46 + n + v.getUint16(at + 30, true) + v.getUint16(at + 32, true); } return out; }

// Kept as they are written: getters must stay getters.
const join = (...all) => all.reduce((to, from) => Object.defineProperties(to, Object.getOwnPropertyDescriptors(from)), {});
window.bxTool = (name, set) => join({
    set, tool: name, loaded: !set.data, copied: false, server: Object.keys(set.servers)[0] ?? '', sending: false, asking: false, find: '', picking: false, ready: true, needs: false, used: false, said: '',
    async init() {
        if (set.data) { try { game = await fetch(set.data).then((r) => r.json()); game.at = Object.fromEntries(game.items.map((i, n) => [i[0], n])); await letters(set); } catch { this.said = set.w.silent; if (set.must) return; } }
        try { const kept = JSON.parse(decodeURIComponent(escape(atob(location.hash.slice(1).replace(/-/g, '+').replace(/_/g, '/'))))); this.accept(kept); } catch { /* a plain visit */ }
        this.loaded = true; await this.$nextTick(); this.begin(); this.$watch('s', () => { if (!this.used) { this.used = true; this.$wire.used?.(); } });
    },
    /** From a link of somebody else only what this tool knows, in the same kind. */
    accept(kept) { for (const k in this.s) if (k in kept && Array.isArray(kept[k]) === Array.isArray(this.s[k]) && typeof kept[k] === typeof this.s[k] && JSON.stringify(kept[k]).length < 6000) this.s[k] = kept[k]; if (name === 'fireworks') this.s.stars = this.s.stars.slice(0, 7).filter((x) => x && Array.isArray(x.colours) && Array.isArray(x.fades)).map((x) => ({ shape: ['small_ball', 'large_ball', 'star', 'creeper', 'burst'].includes(x.shape) ? x.shape : 'small_ball', colours: x.colours.filter((c) => c in FIRE), fades: x.fades.filter((c) => c in FIRE), trail: !!x.trail, twinkle: !!x.twinkle })); if (name === 'banner') { this.s.has = this.s.has.filter((h) => Array.isArray(h) && game.patterns.includes(h[0]) && h[1] in DYES).slice(0, 16); if (!(this.s.base in DYES)) this.s.base = 'white'; } if (name === 'enchant') { if (!(this.s.item in game.at)) this.s.item = 'diamond_sword'; this.s.has = Object.fromEntries(Object.entries(this.s.has).filter(([k, n]) => k in game.enchantments && n > 0).map(([k, n]) => [k, whole(n, 1, 255)])); } if (name === 'materials') { this.s.want = this.s.want.filter((h) => Array.isArray(h) && h[0] in game.at).slice(0, 60).map(([k, n]) => [k, whole(n, 1, 1e6)]); } if (name === 'recipe') { this.s.grid = Array.from({ length: 9 }, (_, i) => this.s.grid[i] in game.at ? this.s.grid[i] : ''); if (!(this.s.out in game.at)) this.s.out = 'diamond'; } if (name === 'colours') this.s.stops = this.s.stops.filter(isHex).slice(0, 8); },
    say(text, bad = false) { window.dispatchEvent(new CustomEvent('notify', { detail: { message: text, type: bad ? 'error' : 'success' } })); this.said = text; },
    async copy(text) { try { await navigator.clipboard.writeText(text); } catch { const e = document.createElement('textarea'); e.value = text; e.style.position = 'fixed'; document.body.append(e); e.select(); document.execCommand('copy'); e.remove(); } this.copied = text === this.text ? 'text' : 'link'; clearTimeout(this.after); this.after = setTimeout(() => { this.copied = false; }, 1800); },
    link() { const at = btoa(unescape(encodeURIComponent(JSON.stringify(this.s)))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''); history.replaceState(history.state, '', '#' + at); this.copy(location.href); },
    async send() { if (this.sending || !this.giving) return; if (this.needs && !/^\w{1,16}$/.test(this.s.who.trim())) return this.say(set.w.put_player, true); this.asking = false; this.sending = true; const [kind, data] = this.giving(); const r = await this.$wire.put(+this.server, kind, data).catch(() => null); this.sending = false; this.say(r?.good ?? r?.wrong ?? set.w.silent, !r?.good); },
    face(id) { const i = game?.at[id] ?? -1; return i < 0 ? '' : `background-image:url(${set.items});--x:${i % game.side};--y:${Math.floor(i / game.side)}`; }, called2(id) { return game?.items[game.at[id]]?.[1] ?? id; },
    get hits() { if (!game) return []; const f = this.find.trim().toLowerCase(), all = game.items.map((i, at) => ({ at, id: i[0], name: i[1] })), good = this.only ? all.filter((i) => this.only(i)) : all; return (f ? good.filter((i) => i.name.toLowerCase().includes(f) || i.id.replace(/_/g, ' ').includes(f) || i.id.includes(f)).sort((a, b) => a.id.length - b.id.length) : [...good].sort((a, b) => known(a.id) - known(b.id))).slice(0, 72); },
    only: name === 'enchant' ? (i) => i.id === 'enchanted_book' || Object.values(game.enchantments).some((e) => e.fits.includes(i.at)) : name === 'materials' ? (i) => game.recipes[i.at] : null,
    COLOURS, NAMES, DYES, hex, FIRE, get game() { return game; }, stack, number: (n) => new Intl.NumberFormat(document.documentElement.lang || 'en').format(n), size_: (n) => (n / 1048576).toFixed(1) + ' MB',
}, tools[name]());
window.bxTool.parts = { pieces, ways, zip, sha1, inside, blend, escaped, stack };
})();

<?php
session_start();

if (!isset($_SESSION['user_id'])){
    header('Location: login.php');
    exit;
}

$namaLengkap = $_SESSION['nama_lengkap'] ?? 'Pengguna';
$role = $_SESSION['role'] ?? 'user';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Simulasi Paket &amp; SPOF - NetSim</title>
    <style>
        :root {
            box-sizing: border-box;
            padding-top: env(safe-area-inset-top, 0px);
            padding-bottom: env(safe-area-inset-bottom, 0px);
            --bg: #eef3fb;
            --card: #ffffff;
            --tx: #0f1b33;
            --mut: #5b6b88;
            --bd: #cfdcf2;
            --ac: #2563eb;
            --acx: #ffffff;
            color-scheme: light;
        }

        @media (prefers-color-scheme: dark) {
            :root:not([data-theme="light"]) {
                --bg: #0a111f;
                --card: #121c31;
                --tx: #e6edf9;
                --mut: #93a4c4;
                --bd: #25365a;
                --ac: #3b82f6;
                color-scheme: dark;
            }
        }

        :root[data-theme="dark"] {
            --bg: #0a111f;
            --card: #121c31;
            --tx: #e6edf9;
            --mut: #93a4c4;
            --bd: #25365a;
            --ac: #3b82f6;
            color-scheme: dark;
        }

        html {
            scroll-padding-top: env(safe-area-inset-top, 0px);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--tx);
            font: 14px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            padding: 14px;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 8px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            color: var(--ac);
            font-weight: 600;
            font-size: 13px;
            padding: 5px 10px;
            border-radius: 8px;
            background: var(--card);
            border: 1px solid var(--bd);
        }

        .back-link:hover {
            border-color: var(--ac);
        }

        .session-tag {
            font-size: 12px;
            color: var(--mut);
        }

        h1 {
            font-size: 20px;
            margin: 0 0 2px;
        }

        .sub {
            color: var(--mut);
            margin: 0 0 12px;
        }

        .card {
            background: var(--card);
            border: 1px solid var(--bd);
            border-radius: 14px;
            padding: 12px;
        }

        .tabs,
        .ctl {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 10px;
        }

        button {
            font: inherit;
            border: 1px solid var(--bd);
            background: var(--card);
            color: var(--tx);
            padding: 6px 11px;
            border-radius: 9px;
            cursor: pointer;
        }

        button.on {
            background: var(--ac);
            color: var(--acx);
            border-color: var(--ac);
        }

        .main {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 300px;
            gap: 12px;
        }

        @media (max-width: 860px) {
            .main {
                grid-template-columns: 1fr;
            }
        }

        canvas {
            width: 100%;
            aspect-ratio: 16 / 10;
            display: block;
            border-radius: 12px;
            border: 2px solid var(--ac);
            cursor: pointer;
            touch-action: manipulation;
        }

        @media (max-width: 600px) {
            canvas {
                aspect-ratio: 4 / 5;
            }
        }

        .leg {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            color: var(--mut);
            font-size: 12px;
            margin-top: 8px;
        }

        .leg i {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 5px;
        }

        .sl {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--mut);
            font-size: 12px;
        }

        .sl input {
            width: 110px;
        }

        .st {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            margin-bottom: 10px;
        }

        .st div {
            background: var(--bg);
            border-radius: 9px;
            padding: 6px 9px;
        }

        .st b {
            display: block;
            font-size: 17px;
        }

        .st span {
            font-size: 11px;
            color: var(--mut);
        }

        h3 {
            margin: 10px 0 4px;
            font-size: 13px;
        }

        p {
            margin: 0 0 6px;
        }

        .mut {
            color: var(--mut);
            font-size: 13px;
        }

        #log {
            list-style: none;
            margin: 0;
            padding: 0;
            font-size: 12px;
            max-height: 150px;
            overflow: auto;
        }

        #log li {
            padding: 2px 0;
            border-bottom: 1px solid var(--bd);
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <a href="index.php" class="back-link">&larr; Kembali ke NetSim Utama</a>
        <span class="session-tag">Sesi: <strong><?= htmlspecialchars($namaLengkap) ?></strong></span>
    </div>

    <h1>Simulasi Topologi Jaringan</h1>
    <p class="sub">Klik perangkat atau kabel untuk mematikannya, lalu lihat bagaimana paket data mencari jalur lain.</p>

    <div class="tabs" id="tabs"></div>

    <div class="main">
        <div class="card">
            <div class="ctl">
                <button type="button" id="bp">Jeda</button>
                <button type="button" id="bm">Kirim manual</button>
                <button type="button" id="br">Gangguan acak</button>
                <button type="button" id="bf">Pulihkan semua</button>
                <label class="sl">
                    Lalu lintas
                    <input id="rate" type="range" min="0.5" max="10" step="0.5" value="3">
                </label>
                <label class="sl">
                    Kecepatan
                    <input id="spd" type="range" min="0.5" max="3" step="0.1" value="1.3">
                </label>
            </div>

            <canvas id="cv"></canvas>

            <div class="leg">
                <span><i style="background:#2563eb"></i>Titik pusat</span>
                <span><i style="background:#0284c7"></i>Perangkat</span>
                <span><i style="background:#22c55e"></i>Sinyal aktif</span>
                <span><i style="background:#ef4444"></i>Gangguan / down</span>
                <span><i style="background:#f59e0b"></i>Kabel sibuk</span>
            </div>
        </div>

        <div class="card">
            <div class="st">
                <div><b id="s1">0</b><span>Paket terkirim</span></div>
                <div><b id="s2">0</b><span>Sampai</span></div>
                <div><b id="s3">0</b><span>Hilang</span></div>
                <div><b id="s4">-</b><span>Keberhasilan</span></div>
                <div><b id="s5">-</b><span>Rata-rata hop</span></div>
                <div><b id="s6">-</b><span>Rata-rata latensi</span></div>
                <div><b id="s7">100%</b><span>Konektivitas</span></div>
                <div><b id="s8">1</b><span>Segmen jaringan</span></div>
            </div>

            <h3 id="tn"></h3>
            <p class="mut" id="td"></p>

            <h3>Titik kritis (SPOF)</h3>
            <p class="mut" id="sp"></p>

            <h3>Log kejadian</h3>
            <ul id="log"></ul>
        </div>
    </div>

    <script>
        const cv = document.getElementById('cv');
        const cx = cv.getContext('2d');
        const $ = (id) => document.getElementById(id);

        let N = [];
        let L = [];
        let cur = 'star';
        let packets = [];
        let marks = [];
        let acc = 0;
        let paused = false;
        let manual = false;
        let sel = null;
        let logs = [];
        let S = { sent: 0, ok: 0, drop: 0, hops: 0, lat: 0 };

        const INFO = {
            star: [
                'Star (Bintang)',
                'Semua perangkat terhubung ke satu switch pusat. Mudah dikelola, tetapi switch adalah titik tunggal kegagalan.'
            ],
            bus: [
                'Bus',
                'Satu kabel utama dengan percabangan. Murah, tetapi putusnya kabel utama memisahkan jaringan menjadi dua bagian.'
            ],
            ring: [
                'Ring (Cincin)',
                'Perangkat membentuk lingkaran. Simulasi ini mengasumsikan dual ring (dua arah), sehingga satu kegagalan masih bisa dilewati.'
            ],
            mesh: [
                'Mesh (Full)',
                'Setiap perangkat terhubung ke semua yang lain. Sangat andal, tetapi jumlah kabel membengkak.'
            ],
            tree: [
                'Tree (Pohon)',
                'Switch tersusun hierarkis. Mudah diperluas, tetapi gangguan di switch induk memutus seluruh cabang di bawahnya.'
            ],
            hybrid: [
                'Hybrid',
                'Tiga switch inti saling terhubung (segitiga), masing-masing melayani tiga perangkat dengan pola star.'
            ]
        };

        const rg = (n, x, y, rx, ry, o = -Math.PI / 2) =>
            [...Array(n)].map((_, i) => [
                x + rx * Math.cos(o + 6.2832 * i / n),
                y + ry * Math.sin(o + 6.2832 * i / n)
            ]);

        function build(name) {
            N = [];
            L = [];
            let k = 0;

            const a = (x, y, t, l) => (N.push({ id: N.length, x, y, t, l, up: 1 }), N.length - 1);
            const c = (i, j) => L.push({ a: i, b: j, up: 1, load: 0 });
            const pc = (x, y) => a(x, y, 'dev', 'PC ' + (++k));

           if (name === 'star') {
                const s = a(0.5, 0.5, 'core', 'Switch');
                rg(6, 0.5, 0.5, 0.42, 0.42).forEach((p) => c(s, pc(...p)));
            }

            if (name === 'bus') {
                const tp = [0, 1, 2, 3].map((i) => a(0.12 + 0.76 * i / 3, 0.5, 'tap', ''));
                for (let i = 0; i < 3; i++) c(tp[i], tp[i + 1]);
                tp.forEach((t) => {
                    const x = N[t].x;
                    c(t, pc(x, 0.14));
                    c(t, pc(x, 0.86));
                });
            }

            if (name === 'ring') {
            const d = rg(8, 0.5, 0.5, 0.42, 0.42, -Math.PI / 2 + 0.39).map((p) => pc(...p));
            d.forEach((v, i) => c(v, d[(i + 1) % 8]));
            }

            if (name === 'mesh') {
                const d = rg(6, 0.5, 0.5, 0.42, 0.42).map((p) => pc(...p));
                for (let i = 0; i < 6; i++) {
                for (let j = i + 1; j < 6; j++) c(d[i], d[j]);
                }
            }

            if (name === 'tree') {
                const r = a(0.5, 0.12, 'core', 'Root');
                [0.25, 0.75].forEach((x, i) => {
                    const s = a(x, 0.45, 'core', 'SW-' + 'AB'[i]);
                    c(r, s);
                    [-0.17, 0, 0.17].forEach((d) => c(s, pc(x + d, 0.86)));
                });
            }

            if (name === 'hybrid') {
                const cs = rg(3, 0.5, 0.5, 0.2, 0.15).map((p, i) => a(p[0], p[1], 'core', 'SW-' + 'ABC'[i]));
                c(cs[0], cs[1]);
                c(cs[1], cs[2]);
                c(cs[2], cs[0]);

                cs.forEach((s, i) => {
                    [-50, 0, 50].forEach((d) => {
                        const b = (-90 + 120 * i + d) * Math.PI / 180;
                        c(s, pc(N[s].x + 0.17 * Math.cos(b), N[s].y + 0.2 * Math.sin(b)));
                    });
                });
            }
        }

        function comps(ex, st) {
            const adj = N.map(() => []);
            L.forEach((l) => {
                if (l.a === ex || l.b === ex) return;
                if (st && (!l.up || !N[l.a].up || !N[l.b].up)) return;
                adj[l.a].push(l.b);
                adj[l.b].push(l.a);
            });

            const cid = N.map(() => -1);
            let k = 0;

            N.forEach((n) => {
                if (n.id === ex || (st && !n.up) || cid[n.id] >= 0) return;
                const q = [n.id];
                cid[n.id] = k;
                while (q.length) {
                    const u = q.pop();
                    adj[u].forEach((v) => {
                        if (cid[v] < 0) {
                            cid[v] = k;
                            q.push(v);
                        }
                    });
                }
                k++;
            });

            return { cid, k, adj };
        }

        function conn(ex, st) {
            const { cid, k } = comps(ex, st);
            const cnt = Array(k).fill(0);
            let nd = 0;

            N.forEach((n) => {
                if (n.t !== 'dev' || n.id === ex) return;
                nd++;
                if (cid[n.id] >= 0) cnt[cid[n.id]]++;
            });

            const tot = nd * (nd - 1);
            const ok = cnt.reduce((s, c) => s + c * (c - 1), 0);
            return { r: tot ? ok / tot : 1, k: cnt.filter((c) => c > 0).length };
        }

        function bfs(s, d) {
            const { adj } = comps(-1, true);
            const pv = { [s]: -1 };
            const q = [s];

            while (q.length) {
                const u = q.shift();
                if (u === d) break;
                adj[u].forEach((v) => {
                    if (!(v in pv)) {
                        pv[v] = u;
                        q.push(v);
                    }
                });
            }

            if (!(d in pv)) return null;
            const p = [];
            for (let u = d; u !== -1; u = pv[u]) p.unshift(u);
            return p;
        }

        const lk = (a, b) => L.find((l) => (l.a === a && l.b === b) || (l.a === b && l.b === a));

        function log(t) {
            logs.unshift(t);
            logs = logs.slice(0, 40);
            $('log').innerHTML = logs.map((x) => '<li>' + x + '</li>').join('');
        }

        function mark(x, y, c) {
            marks.push({ x, y, c, age: 0 });
        }

        function spawn(s, d) {
            S.sent++;
            const p = bfs(s, d);
            if (!p) {
                S.drop++;
                mark(N[s].x, N[s].y, '#ef4444');
                log('Paket ' + N[s].l + ' → ' + N[d].l + ' hilang: tidak ada jalur');
                return;
            }
            packets.push({ p, i: 0, t: 0, born: p.length - 1, dead: 0 });
        }

        function auto() {
            const dv = N.filter((n) => n.t === 'dev');
            const al = dv.filter((n) => n.up);
            if (!al.length || dv.length < 2) return;
            const s = al[(Math.random() * al.length) | 0];
            let d;
            do {
                d = dv[(Math.random() * dv.length) | 0];
            } while (d.id === s.id);
            spawn(s.id, d.id);
        }

        function drop(p, x, y, why) {
            p.dead = 1;
            S.drop++;
            mark(x, y, '#ef4444');
            log('Paket hilang di tengah jalan (' + why + ')');
        }

        function step(dt) {
            acc += dt * (+$('rate').value);
            while (acc >= 1) {
                acc--;
                auto();
            }

            const sp = +$('spd').value;
            packets.forEach((p) => {
                p.t += dt * sp;
                while (p.t >= 1 && !p.dead) {
                    p.t -= 1;
                    const l = lk(p.p[p.i], p.p[p.i + 1]);
                    if (l) l.load = Math.min(8, l.load + 1);
                    p.i++;
                    if (p.i >= p.p.length - 1) {
                        p.dead = 1;
                        S.ok++;
                        S.hops += p.born;
                        S.lat += Math.round(p.born * (6 + Math.random() * 5));
                        mark(N[p.p[p.i]].x, N[p.p[p.i]].y, '#22c55e');
                    }
                }

                if (!p.dead) {
                    const u = N[p.p[p.i]];
                    const v = N[p.p[p.i + 1]];
                    const l = lk(u.id, v.id);
                    const x = u.x + (v.x - u.x) * p.t;
                    const y = u.y + (v.y - u.y) * p.t;
                    if (!u.up || !v.up || !l.up) {
                        drop(p, x, y, !l.up ? 'kabel putus' : 'node mati');
                    }
                }
            });

            packets = packets.filter((p) => !p.dead);
            L.forEach((l) => (l.load = Math.max(0, l.load - dt * 0.7)));
            marks = marks.filter((m) => (m.age += dt) < 1);
        }

        function stats() {
            $('s1').textContent = S.sent;
            $('s2').textContent = S.ok;
            $('s3').textContent = S.drop;
            const f = S.ok + S.drop;
            $('s4').textContent = f ? Math.round(100 * S.ok / f) + '%' : '-';
            $('s5').textContent = S.ok ? (S.hops / S.ok).toFixed(1) : '-';
            $('s6').textContent = S.ok ? Math.round(S.lat / S.ok) + ' ms' : '-';
            const c = conn(-1, true);
            $('s7').textContent = Math.round(c.r * 100) + '%';
            $('s8').textContent = c.k;
        }

        function spof() {
            const out = [];
            N.forEach((n) => {
                if (n.t === 'dev') return;
                const c = conn(n.id, false);
                if (c.r < 0.999) {
                    out.push(
                        (n.l || 'Kabel utama') +
                        ' (' + (n.t === 'tap' ? 'titik bus' : 'inti') + ') → sisa konektivitas ' +
                        Math.round(c.r * 100) + '%'
                    );
                }
            });
            $('sp').innerHTML = out.length
                ? out.join('<br>')
                : 'Tidak ada. Kehilangan satu node tidak memutus perangkat lain.';
        }

        const X = (n) => {
    const innerW = W - 52;
    const innerH = H - 68;
    const minR = Math.min(innerW, innerH);
    const cxOffset = 26 + (innerW - minR) / 2;
    return cxOffset + n.x * minR;
};

const Y = (n) => {
    const innerW = W - 52;
    const innerH = H - 68;
    const minR = Math.min(innerW, innerH);
    const cyOffset = 34 + (innerH - minR) / 2;
    return cyOffset + n.y * minR;
};
        let W = 0;
        let H = 0;

        function resize() {
            const r = cv.getBoundingClientRect();
            const d = devicePixelRatio || 1;
            W = r.width;
            H = r.height;
            cv.width = W * d;
            cv.height = H * d;
            cx.setTransform(d, 0, 0, d, 0, 0);
        }

        function draw() {
            const g = cx.createRadialGradient(W / 2, H / 2, 0, W / 2, H / 2, Math.max(W, H) * 0.7);
            g.addColorStop(0, '#13234a');
            g.addColorStop(1, '#050a16');
            cx.fillStyle = g;
            cx.fillRect(0, 0, W, H);

            cx.strokeStyle = 'rgba(80, 130, 255, 0.07)';
            cx.lineWidth = 1;
            cx.beginPath();
            for (let x = 0; x < W; x += 30) {
                cx.moveTo(x, 0);
                cx.lineTo(x, H);
            }
            for (let y = 0; y < H; y += 30) {
                cx.moveTo(0, y);
                cx.lineTo(W, y);
            }
            cx.stroke();

            L.forEach((l) => {
                const u = N[l.a];
                const v = N[l.b];
                const dead = !l.up || !u.up || !v.up;
                cx.beginPath();
                cx.moveTo(X(u), Y(u));
                cx.lineTo(X(v), Y(v));

                if (dead) {
                    cx.setLineDash([6, 5]);
                    cx.strokeStyle = '#ef4444';
                    cx.lineWidth = 2;
                } else {
                    cx.setLineDash([]);
                    cx.strokeStyle = 'hsl(' + (205 - Math.min(l.load, 5) * 34) + ', 80%, ' + (42 + l.load * 3) + '%)';
                    cx.lineWidth = 2 + Math.min(l.load, 5) * 0.6;
                }
                cx.stroke();
                cx.setLineDash([]);
            });

            packets.forEach((p) => {
                const u = N[p.p[p.i]];
                const v = N[p.p[p.i + 1]];
                const t = p.t;
                const x = X(u) + (X(v) - X(u)) * t;
                const y = Y(u) + (Y(v) - Y(u)) * t;
                const t0 = Math.max(0, t - 0.22);
                const x0 = X(u) + (X(v) - X(u)) * t0;
                const y0 = Y(u) + (Y(v) - Y(u)) * t0;

                cx.strokeStyle = 'rgba(34, 197, 94, 0.5)';
                cx.lineWidth = 3;
                cx.beginPath();
                cx.moveTo(x0, y0);
                cx.lineTo(x, y);
                cx.stroke();

                cx.shadowColor = '#22c55e';
                cx.shadowBlur = 12;
                cx.fillStyle = '#4ade80';
                cx.beginPath();
                cx.arc(x, y, 4.5, 0, 7);
                cx.fill();
                cx.shadowBlur = 0;
            });

            N.forEach((n) => {
                const x = X(n);
                const y = Y(n);
                const r = n.t === 'core' ? 21 : n.t === 'tap' ? 7 : 17;

                cx.beginPath();
                cx.arc(x, y, r, 0, 7);
                cx.fillStyle = !n.up
                    ? '#dc2626'
                    : n.t === 'core'
                        ? '#2563eb'
                        : n.t === 'tap'
                            ? '#64748b'
                            : '#0284c7';
                cx.fill();

                cx.lineWidth = 2;
                cx.strokeStyle = sel === n.id ? '#fbbf24' : 'rgba(255, 255, 255, 0.85)';
                cx.stroke();

                if (n.t !== 'tap') {
                    cx.fillStyle = '#ffffff';
                    cx.font = 'bold 11px system-ui';
                    cx.textAlign = 'center';
                    cx.textBaseline = 'middle';
                    cx.fillText(!n.up ? 'OFF' : n.t === 'core' ? 'SW' : 'PC', x, y);

                    cx.font = '12px system-ui';
                    cx.fillStyle = n.up ? '#e6edf9' : '#fca5a5';
                    cx.fillText(n.l + (n.up ? '' : ' (Down)'), x, y + r + 12);
                }
            });

            marks.forEach((m) => {
                const n = { x: m.x, y: m.y };
                cx.beginPath();
                cx.arc(X(n), Y(n), 8 + m.age * 24, 0, 7);
                cx.strokeStyle = m.c;
                cx.globalAlpha = 1 - m.age;
                cx.lineWidth = 2;
                cx.stroke();
                cx.globalAlpha = 1;
            });
        }

        let last = performance.now();

        function loop(t) {
            const dt = Math.min(0.05, (t - last) / 1000);
            last = t;
            if (!paused) step(dt);
            draw();
            requestAnimationFrame(loop);
        }

        function pick(e) {
            const r = cv.getBoundingClientRect();
            const mx = e.clientX - r.left;
            const my = e.clientY - r.top;
            const n = N.find((node) => Math.hypot(X(node) - mx, Y(node) - my) < (node.t === 'tap' ? 12 : 24));

            if (n) {
                if (manual) {
                    if (n.t !== 'dev' || !n.up) return;
                    if (sel === null) {
                        sel = n.id;
                    } else if (sel !== n.id) {
                        spawn(sel, n.id);
                        log('Paket manual ' + N[sel].l + ' → ' + n.l);
                        sel = null;
                    } else {
                        sel = null;
                    }
                    return;
                }

                n.up = n.up ? 0 : 1;
                log(n.up ? 'Node ' + (n.l || 'tap') + ' dipulihkan' : 'Node ' + (n.l || 'tap') + ' mati');
                return;
            }

            if (manual) return;

            let best = null;
            let bd = 9;
            L.forEach((l) => {
                const u = N[l.a];
                const v = N[l.b];
                const ax = X(u);
                const ay = Y(u);
                const bx = X(v);
                const by = Y(v);
                const dx = bx - ax;
                const dy = by - ay;
                const q = Math.max(0, Math.min(1, ((mx - ax) * dx + (my - ay) * dy) / (dx * dx + dy * dy)));
                const d = Math.hypot(mx - ax - q * dx, my - ay - q * dy);
                if (d < bd) {
                    bd = d;
                    best = l;
                }
            });

            if (best) {
                best.up = best.up ? 0 : 1;
                log(
                    'Kabel ' +
                    (N[best.a].l || 'tap') +
                    ' – ' +
                    (N[best.b].l || 'tap') +
                    (best.up ? ' tersambung kembali' : ' diputus')
                );
            }
        }

        cv.addEventListener('click', pick);

        function load(name) {
            cur = name;
            build(name);
            packets = [];
            marks = [];
            sel = null;
            S = { sent: 0, ok: 0, drop: 0, hops: 0, lat: 0 };
            $('tn').textContent = INFO[name][0];
            $('td').textContent = INFO[name][1];
            spof();
            document.querySelectorAll('#tabs button').forEach((b) => b.classList.toggle('on', b.dataset.k === name));
            log('Topologi diganti: ' + INFO[name][0]);
        }

        Object.keys(INFO).forEach((k) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = INFO[k][0].split(' ')[0];
            b.dataset.k = k;
            b.onclick = () => load(k);
            $('tabs').appendChild(b);
        });

        $('bp').onclick = (e) => {
            paused = !paused;
            e.target.textContent = paused ? 'Lanjutkan' : 'Jeda';
        };

        $('bm').onclick = (e) => {
            manual = !manual;
            sel = null;
            e.target.classList.toggle('on', manual);
            log(manual ? 'Mode manual: klik perangkat asal lalu tujuan' : 'Mode manual dimatikan');
        };

        $('bf').onclick = () => {
            N.forEach((n) => (n.up = 1));
            L.forEach((l) => (l.up = 1));
            log('Semua node dan kabel dipulihkan');
        };

        $('br').onclick = () => {
            const pool = [
                ...N.filter((n) => n.up).map((n) => ({ n })),
                ...L.filter((l) => l.up).map((l) => ({ l }))
            ];
            if (!pool.length) return;
            const p = pool[(Math.random() * pool.length) | 0];
            if (p.n) {
                p.n.up = 0;
                log('Gangguan acak: node ' + (p.n.l || 'tap') + ' mati');
            } else {
                p.l.up = 0;
                log('Gangguan acak: sebuah kabel putus');
            }
        };

        window.addEventListener('resize', resize);
        resize();
        load('star');
        setInterval(stats, 300);
        requestAnimationFrame(loop);
    </script>
</body>
</html>
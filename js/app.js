const canvas = document.getElementById('network-canvas');
const ctx = canvas.getContext('2d');
const topologySelect = document.getElementById('topology-select');
const topologyInfo = document.getElementById('topology-info');
const connectionStatus = document.getElementById('connection-status');
const btnSimulate = document.getElementById('btn-simulate');
const btnReset = document.getElementById('btn-reset');

let isConnected = false;
let packetProgress = 0;
let wavePhase = 0;
let animationId = null;

const exportState = window.NETSIM_EXPORT_DATA || {
    app: 'NetSim',
    user: { nama_lengkap: 'Mode Tamu', role: 'guest' },
    report: {
        total_simulations: 0,
        total_designs: 0,
        total_quiz_attempts: 0,
        best_quiz_score: 0,
        avg_quiz_score: 0,
        explored_topologies: { star: false, mesh: false, p2p: false, p2mp: false }
    },
    logs: [],
    designs: [],
    quizzes: []
};

// Penjelasan keempat topologi nirkabel sesuai pilihan pengguna
const topologyDescriptions = {
    star: `
        <div class="topo-detail">
            <p class="topo-heading">Star (Bintang)</p>
            <p><strong>Cara kerja:</strong> Semua perangkat (laptop, HP) terhubung ke satu titik pusat, yaitu access point atau router. Perangkat tidak berkomunikasi langsung satu sama lain, melainkan lewat titik pusat. Ini adalah bentuk Wi-Fi yang paling umum di rumah, kampus, dan kantor.</p>
            <p><strong>Kelebihan:</strong></p>
            <ul>
                <li>Mudah dipasang dan dikelola</li>
                <li>Jika satu perangkat bermasalah, perangkat lain tetap berjalan</li>
                <li>Mudah menambah perangkat baru</li>
            </ul>
            <p><strong>Kekurangan:</strong></p>
            <ul>
                <li>Titik pusat menjadi satu titik kegagalan: jika access point mati, seluruh jaringan terputus</li>
                <li>Kinerja turun jika perangkat terlalu banyak</li>
            </ul>
            <p><strong>Di NetSim:</strong> Satu access point di tengah, dengan laptop dan HP di sekelilingnya. Saat access point dimatikan, semua status berubah menjadi &ldquo;tidak terhubung&rdquo;.</p>
            <p><strong>Perbedaan Star dan P2MP:</strong> Keduanya sama-sama berpusat pada satu titik, sehingga sering tertukar. Star dipakai dalam area lokal kecil, seperti satu ruangan atau gedung, dengan perangkat pengguna langsung. P2MP dipakai untuk menghubungkan banyak lokasi berjauhan lewat antena terarah, biasanya di area luar ruangan.</p>
        </div>
    `,
    mesh: `
        <div class="topo-detail">
            <p class="topo-heading">Mesh</p>
            <p><strong>Cara kerja:</strong> Setiap node saling terhubung melalui beberapa jalur. Data bisa mengambil rute alternatif jika satu jalur terputus, sehingga tidak bergantung pada satu titik pusat. Contohnya sistem Wi-Fi mesh di rumah besar dan jaringan luas seperti kampus atau kawasan kota.</p>
            <p><strong>Kelebihan:</strong></p>
            <ul>
                <li>Sangat andal karena ada banyak jalur cadangan</li>
                <li>Jangkauan luas dan sinyal merata</li>
                <li>Jaringan tetap hidup walau satu node mati</li>
            </ul>
            <p><strong>Kekurangan:</strong></p>
            <ul>
                <li>Biaya lebih mahal karena membutuhkan banyak node</li>
                <li>Konfigurasi lebih rumit</li>
                <li>Pengaturan rute data lebih kompleks</li>
            </ul>
            <p><strong>Di NetSim:</strong> Beberapa node saling terhubung dengan banyak garis. Saat satu node dimatikan, simulasi memperlihatkan data berpindah ke jalur lain dan perangkat tetap terhubung.</p>
        </div>
    `,
    p2p: `
        <div class="topo-detail">
            <p class="topo-heading">Point-to-Point (P2P)</p>
            <p><strong>Cara kerja:</strong> Hanya dua titik yang dihubungkan langsung lewat sinyal nirkabel, biasanya dengan antena terarah. Topologi ini dipakai untuk menghubungkan dua lokasi, misalnya dua gedung yang berjauhan, tanpa menarik kabel di antaranya.</p>
            <p><strong>Kelebihan:</strong></p>
            <ul>
                <li>Koneksi stabil dan kecepatannya tinggi karena hanya melayani dua titik</li>
                <li>Jarak bisa jauh bila memakai antena terarah</li>
                <li>Lebih hemat dibanding kabel untuk menyeberangi jarak jauh</li>
            </ul>
            <p><strong>Kekurangan:</strong></p>
            <ul>
                <li>Hanya menghubungkan dua titik</li>
                <li>Kedua antena harus saling menghadap (<em>line of sight</em>)</li>
                <li>Cuaca dan halangan seperti gedung atau pohon bisa mengganggu sinyal</li>
            </ul>
            <p><strong>Di NetSim:</strong> Dua titik saling berhadapan dengan satu garis koneksi. Status &ldquo;terhubung&rdquo; muncul jika keduanya aktif.</p>
        </div>
    `,
    p2mp: `
        <div class="topo-detail">
            <p class="topo-heading">Point-to-Multipoint (P2MP)</p>
            <p><strong>Cara kerja:</strong> Satu titik pusat (<em>base station</em>) melayani beberapa titik lain (<em>client</em>) sekaligus. Titik pusat memancarkan sinyal ke banyak penerima di sekitarnya. Pola ini umum pada penyedia internet nirkabel (WISP) yang melayani banyak pelanggan dari satu menara.</p>
            <p><strong>Kelebihan:</strong></p>
            <ul>
                <li>Satu titik pusat bisa melayani banyak lokasi, sehingga lebih hemat biaya</li>
                <li>Mudah menambah pelanggan baru</li>
                <li>Cocok untuk area yang sulit dijangkau kabel</li>
            </ul>
            <p><strong>Kekurangan:</strong></p>
            <ul>
                <li>Kapasitas dibagi ke semua client, sehingga kecepatan menurun jika client bertambah</li>
                <li>Jika titik pusat mati, semua client terputus</li>
                <li>Sinyal bisa terhalang jika client berada di posisi tidak ideal</li>
            </ul>
            <p><strong>Di NetSim:</strong> Satu titik pusat dengan beberapa titik client di sekitarnya. Simulasi memperlihatkan titik pusat melayani semua client sekaligus.</p>
            <p><strong>Perbedaan Star dan P2MP:</strong> Keduanya sama-sama berpusat pada satu titik, sehingga sering tertukar. Star dipakai dalam area lokal kecil, seperti satu ruangan atau gedung, dengan perangkat pengguna langsung. P2MP dipakai untuk menghubungkan banyak lokasi berjauhan lewat antena terarah, biasanya di area luar ruangan.</p>
        </div>
    `
};

// Definisi perangkat & jalur koneksi tiap topologi (kanvas 820x480)
const topologies = {
    star: {
        nodes: [
            { x: 410, y: 235, label: "Access Point", badge: "AP", isCenter: true, isDown: false },
            { x: 195, y: 105, label: "Laptop 1", badge: "LP1", isCenter: false, isDown: false },
            { x: 625, y: 105, label: "Laptop 2", badge: "LP2", isCenter: false, isDown: false },
            { x: 195, y: 365, label: "HP 1", badge: "HP1", isCenter: false, isDown: false },
            { x: 625, y: 365, label: "HP 2", badge: "HP2", isCenter: false, isDown: false }
        ],
        links: [[0, 1], [0, 2], [0, 3], [0, 4]]
    },
    mesh: {
        nodes: [
            { x: 410, y: 80, label: "Router 1", badge: "R1", isCenter: true, isDown: false },
            { x: 185, y: 235, label: "Access Point 1", badge: "AP1", isCenter: true, isDown: false },
            { x: 635, y: 235, label: "Access Point 2", badge: "AP2", isCenter: true, isDown: false },
            { x: 410, y: 390, label: "Laptop", badge: "LP", isCenter: false, isDown: false }
        ],
        links: [[0, 1], [0, 2], [0, 3], [1, 2], [1, 3], [2, 3]]
    },
    p2p: {
        nodes: [
            { x: 220, y: 235, label: "Router Utama", badge: "AP", isCenter: true, isDown: false },
            { x: 600, y: 235, label: "Laptop Klien", badge: "LP", isCenter: false, isDown: false }
        ],
        links: [[0, 1]]
    },
    p2mp: {
        nodes: [
            { x: 185, y: 235, label: "Base Station / AP", badge: "AP", isCenter: true, isDown: false },
            { x: 615, y: 105, label: "Laptop", badge: "LP", isCenter: false, isDown: false },
            { x: 615, y: 235, label: "HP 1", badge: "HP1", isCenter: false, isDown: false },
            { x: 615, y: 365, label: "HP 2", badge: "HP2", isCenter: false, isDown: false }
        ],
        links: [[0, 1], [0, 2], [0, 3]]
    }
};

function resetNodesState() {
    Object.values(topologies).forEach(topo => {
        topo.nodes.forEach(node => {
            node.isDown = false;
        });
    });
}

function drawGrid() {
    ctx.strokeStyle = "rgba(148, 163, 184, 0.09)";
    ctx.lineWidth = 1;
    const step = 25;

    for (let x = 0; x <= canvas.width; x += step) {
        ctx.beginPath();
        ctx.moveTo(x, 0);
        ctx.lineTo(x, canvas.height);
        ctx.stroke();
    }

    for (let y = 0; y <= canvas.height; y += step) {
        ctx.beginPath();
        ctx.moveTo(0, y);
        ctx.lineTo(canvas.width, y);
        ctx.stroke();
    }
}

function drawSignalWaves(node) {
    if (!isConnected || node.isDown) return;

    const maxRadius = 115;
    const rings = 3;

    for (let i = 0; i < rings; i++) {
        const progress = ((wavePhase + i / rings) % 1);
        const radius = 26 + progress * (maxRadius - 26);
        const alpha = (1 - progress) * 0.28;

        ctx.save();
        ctx.beginPath();
        ctx.arc(node.x, node.y, radius, 0, Math.PI * 2);
        ctx.strokeStyle = `rgba(56, 189, 248, ${alpha.toFixed(3)})`;
        ctx.lineWidth = 1.6;
        ctx.stroke();
        ctx.restore();
    }
}

function drawNetwork() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    drawGrid();

    const currentType = topologySelect.value;
    const data = topologies[currentType];

    data.nodes.forEach(node => {
        if (node.isCenter) {
            drawSignalWaves(node);
        }
    });

    data.links.forEach(([fromIdx, toIdx]) => {
        const from = data.nodes[fromIdx];
        const to = data.nodes[toIdx];
        const linkHealthy = !from.isDown && !to.isDown;
        const linkActive = isConnected && linkHealthy;

        ctx.save();
        ctx.beginPath();
        ctx.moveTo(from.x, from.y);
        ctx.lineTo(to.x, to.y);
        ctx.setLineDash([7, 7]);
        ctx.lineWidth = linkActive ? 3 : 1.8;

        if (linkActive) {
            ctx.strokeStyle = "#22c55e";
            ctx.shadowColor = "#22c55e";
            ctx.shadowBlur = 8;
        } else if (!linkHealthy) {
            ctx.strokeStyle = "#ef4444";
        } else {
            ctx.strokeStyle = "#475569";
        }

        ctx.stroke();
        ctx.restore();

        if (linkActive) {
            const px = from.x + (to.x - from.x) * packetProgress;
            const py = from.y + (to.y - from.y) * packetProgress;

            ctx.save();
            ctx.beginPath();
            ctx.arc(px, py, 5.5, 0, Math.PI * 2);
            ctx.fillStyle = "#fde047";
            ctx.shadowColor = "#facc15";
            ctx.shadowBlur = 10;
            ctx.fill();
            ctx.restore();
        }
    });

    data.nodes.forEach(node => {
        ctx.save();
        const nodeActive = isConnected && !node.isDown;

        if (nodeActive) {
            ctx.beginPath();
            ctx.arc(node.x, node.y, 31, 0, Math.PI * 2);
            ctx.strokeStyle = "rgba(34, 197, 94, 0.35)";
            ctx.lineWidth = 2;
            ctx.stroke();
        }

        ctx.beginPath();
        ctx.arc(node.x, node.y, 24, 0, Math.PI * 2);

        if (node.isDown) {
            ctx.fillStyle = "#dc2626";
            ctx.shadowColor = "rgba(220, 38, 38, 0.65)";
            ctx.shadowBlur = 12;
        } else {
            ctx.fillStyle = node.isCenter ? "#2563eb" : "#0284c7";
            ctx.shadowColor = node.isCenter ? "rgba(37, 99, 235, 0.6)" : "rgba(2, 132, 199, 0.45)";
            ctx.shadowBlur = 12;
        }

        ctx.fill();
        ctx.shadowBlur = 0;
        ctx.lineWidth = 2;
        ctx.strokeStyle = node.isDown ? "#fecaca" : "#e2e8f0";
        ctx.stroke();

        ctx.fillStyle = "#ffffff";
        ctx.font = "bold 11px Segoe UI";
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        ctx.fillText(node.isDown ? "OFF" : node.badge, node.x, node.y);

        ctx.textBaseline = "alphabetic";
        ctx.fillStyle = node.isDown ? "#fca5a5" : "#f1f5f9";
        ctx.font = "600 12.5px Segoe UI";
        ctx.fillText(
            node.isDown ? `${node.label} (Down)` : node.label,
            node.x,
            node.y + 42
        );

        ctx.restore();
    });
}

function updateStatus() {
    const currentType = topologySelect.value;
    const data = topologies[currentType];
    const downCount = data.nodes.filter(n => n.isDown).length;
    const totalLinks = data.links.length;
    const healthyLinks = data.links.filter(([a, b]) => !data.nodes[a].isDown && !data.nodes[b].isDown).length;

    if (!isConnected) {
        if (downCount > 0) {
            connectionStatus.textContent = `Belum Terhubung (${downCount} Perangkat Down)`;
            connectionStatus.className = "status warning";
        } else {
            connectionStatus.textContent = "Belum Terhubung";
            connectionStatus.className = "status disconnected";
        }
        return;
    }

    if (healthyLinks === 0) {
        connectionStatus.textContent = "Terputus Total (Tidak Ada Jalur Aktif)";
        connectionStatus.className = "status disconnected";
    } else if (downCount > 0) {
        if (currentType === 'mesh') {
            connectionStatus.textContent = `Rerouting Mesh Aktif (${healthyLinks}/${totalLinks} Jalur Alternatif)`;
        } else {
            connectionStatus.textContent = `Terganggu (${healthyLinks}/${totalLinks} Jalur Aktif)`;
        }
        connectionStatus.className = "status warning";
    } else {
        connectionStatus.textContent = "Terhubung Penuh (Sinyal & Paket Data Aktif)";
        connectionStatus.className = "status connected";
    }
}

function animateSimulation() {
    if (!isConnected) return;
    packetProgress += 0.015;
    wavePhase += 0.012;
    if (packetProgress > 1) {
        packetProgress = 0;
    }
    if (wavePhase > 1) {
        wavePhase -= 1;
    }
    drawNetwork();
    animationId = requestAnimationFrame(animateSimulation);
}

function stopSimulation() {
    isConnected = false;
    packetProgress = 0;
    wavePhase = 0;
    if (animationId) {
        cancelAnimationFrame(animationId);
        animationId = null;
    }
    updateStatus();
    drawNetwork();
}

// Perbarui Rapor Belajar secara langsung di halaman
function refreshReportUi() {
    if (document.body.dataset.loggedIn !== '1') return;

    const simEl = document.getElementById('report-sim-count');
    const desEl = document.getElementById('report-design-count');
    const bestEl = document.getElementById('report-best-quiz');
    const avgEl = document.getElementById('report-avg-quiz');
    const expCountEl = document.getElementById('report-explored-count');

    const r = exportState.report;
    if (simEl) simEl.textContent = String(r.total_simulations);
    if (desEl) desEl.textContent = String(r.total_designs);
    if (bestEl) bestEl.textContent = String(r.best_quiz_score);
    if (avgEl) avgEl.textContent = `${r.avg_quiz_score}/100`;

    const labelMap = { star: 'Star', mesh: 'Mesh', p2p: 'P2P', p2mp: 'P2MP' };
    let exploredTotal = 0;

    Object.keys(labelMap).forEach((key) => {
        const isDone = Boolean(r.explored_topologies && r.explored_topologies[key]);
        if (isDone) exploredTotal++;

        const badge = document.querySelector(`[data-topo-badge="${key}"]`);
        if (badge) {
            badge.className = `topo-badge ${isDone ? 'done' : 'pending'}`;
            badge.textContent = `${labelMap[key]}: ${isDone ? 'Teruji' : 'Belum'}`;
        }
    });

    if (expCountEl) expCountEl.textContent = `${exploredTotal}/4`;
}

function markTopologyExplored(topologyVal) {
    const key = String(topologyVal || '').toLowerCase();
    if (!exportState.report.explored_topologies) {
        exportState.report.explored_topologies = { star: false, mesh: false, p2p: false, p2mp: false };
    }
    if (Object.prototype.hasOwnProperty.call(exportState.report.explored_topologies, key)) {
        exportState.report.explored_topologies[key] = true;
    }
}

function saveSimulationLog(topologyVal, statusText) {
    if (document.body.dataset.loggedIn !== '1') {
        return;
    }

    fetch('save_log.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            topology: topologyVal,
            status_summary: statusText
        })
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const nowStr = new Date().toISOString().slice(0, 19).replace('T', ' ');
                exportState.report.total_simulations = (exportState.report.total_simulations || 0) + 1;
                markTopologyExplored(topologyVal);
                exportState.logs.unshift({
                    topology_name: topologyVal,
                    status_summary: statusText,
                    created_at: nowStr
                });
                exportState.logs = exportState.logs.slice(0, 10);
                refreshReportUi();

                const historyList = document.getElementById('history-list');
                if (!historyList) return;

                const emptyItem = historyList.querySelector('.empty-history');
                if (emptyItem) emptyItem.remove();

                const li = document.createElement('li');
                li.innerHTML = `<strong>${topologyVal.toUpperCase()}</strong> — <span>${statusText}</span> <small>(${nowStr})</small>`;
                historyList.prepend(li);

                while (historyList.children.length > 5) {
                    historyList.removeChild(historyList.lastElementChild);
                }
            }
        })
        .catch(() => { });
}

canvas.addEventListener('click', (event) => {
    const rect = canvas.getBoundingClientRect();
    const scaleX = canvas.width / rect.width;
    const scaleY = canvas.height / rect.height;
    const clickX = (event.clientX - rect.left) * scaleX;
    const clickY = (event.clientY - rect.top) * scaleY;

    const data = topologies[topologySelect.value];
    const clickedNode = data.nodes.find(node => {
        const dx = clickX - node.x;
        const dy = clickY - node.y;
        return Math.sqrt(dx * dx + dy * dy) <= 26;
    });

    if (clickedNode) {
        clickedNode.isDown = !clickedNode.isDown;
        updateStatus();
        drawNetwork();
    }
});

topologySelect.addEventListener('change', () => {
    if (topologyInfo && topologyDescriptions[topologySelect.value]) {
        topologyInfo.innerHTML = topologyDescriptions[topologySelect.value];
    }
    stopSimulation();
});

btnSimulate.addEventListener('click', () => {
    if (isConnected) return;
    isConnected = true;
    packetProgress = 0;
    wavePhase = 0;
    updateStatus();
    saveSimulationLog(topologySelect.value, connectionStatus.textContent);
    animateSimulation();
});

if (btnReset) {
    btnReset.addEventListener('click', () => {
        resetNodesState();
        stopSimulation();
    });
}

// Fitur Simpan & Muat Rancangan Topologi + Catatan Skenario
const btnSaveDesign = document.getElementById('btn-save-design');
const designTitleInput = document.getElementById('design-title-input');
const designNoteInput = document.getElementById('design-note-input');
const designFeedback = document.getElementById('design-feedback');
const savedDesignsList = document.getElementById('saved-designs-list');

function getCurrentDownIndices() {
    const data = topologies[topologySelect.value];
    if (!data) return [];
    const indices = [];
    data.nodes.forEach((node, idx) => {
        if (node.isDown) indices.push(idx);
    });
    return indices;
}

function applySavedDesign(topologyType, downIndicesCsv) {
    if (!topologies[topologyType]) return;

    stopSimulation();
    resetNodesState();

    topologySelect.value = topologyType;
    if (topologyInfo && topologyDescriptions[topologyType]) {
        topologyInfo.innerHTML = topologyDescriptions[topologyType];
    }

    if (typeof downIndicesCsv === 'string' && downIndicesCsv.trim() !== '') {
        const parsedIndices = downIndicesCsv
            .split(',')
            .map((item) => parseInt(item.trim(), 10))
            .filter((num) => !Number.isNaN(num) && num >= 0 && num < topologies[topologyType].nodes.length);

        parsedIndices.forEach((idx) => {
            topologies[topologyType].nodes[idx].isDown = true;
        });
    }

    updateStatus();
    drawNetwork();
}

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function createDesignListElement(design) {
    const li = document.createElement('li');
    li.className = 'design-item';
    li.dataset.id = design.id;

    const downLabel = design.down_indices && design.down_indices.trim() !== ''
        ? ` · Down: ${design.down_indices}`
        : ' · Normal';

    const noteHtml = design.scenario_note && String(design.scenario_note).trim() !== ''
        ? `<em class="design-note-text">${escapeHtml(design.scenario_note)}</em>`
        : '';

    li.innerHTML = `
        <div class="design-meta">
            <strong>${escapeHtml(design.title)}</strong>
            <span>${escapeHtml(String(design.topology_type).toUpperCase())}${escapeHtml(downLabel)}</span>
            ${noteHtml}
            <small>${escapeHtml(design.created_at || '')}</small>
        </div>
        <div class="design-item-actions">
            <button
                type="button"
                class="btn-load-design"
                data-topology="${escapeHtml(design.topology_type)}"
                data-down="${escapeHtml(design.down_indices || '')}"
                data-note="${escapeHtml(design.scenario_note || '')}"
            >Muat</button>
            <button
                type="button"
                class="btn-delete-design"
                data-id="${escapeHtml(String(design.id))}"
                title="Hapus rancangan"
            >&times;</button>
        </div>
    `;

    return li;
}

function setDesignFeedback(msg, isError = false) {
    if (!designFeedback) return;
    designFeedback.textContent = msg;
    designFeedback.style.color = isError ? '#b91c1c' : '#15803d';
}

if (btnSaveDesign) {
    btnSaveDesign.addEventListener('click', () => {
        if (document.body.dataset.loggedIn !== '1') {
            setDesignFeedback('Silakan login terlebih dahulu untuk menyimpan rancangan.', true);
            return;
        }

        const customTitle = designTitleInput ? designTitleInput.value.trim() : '';
        const scenarioNote = designNoteInput ? designNoteInput.value.trim() : '';
        const payload = {
            title: customTitle,
            topology_type: topologySelect.value,
            down_indices: getCurrentDownIndices(),
            scenario_note: scenarioNote
        };

        btnSaveDesign.disabled = true;
        setDesignFeedback('Menyimpan rancangan...', false);

        fetch('topology_designs.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
            .then((res) => res.json())
            .then((data) => {
                if (data.success && data.design && savedDesignsList) {
                    const emptyItem = savedDesignsList.querySelector('.empty-history');
                    if (emptyItem) emptyItem.remove();

                    const newEl = createDesignListElement(data.design);
                    savedDesignsList.prepend(newEl);

                    exportState.report.total_designs = (exportState.report.total_designs || 0) + 1;
                    markTopologyExplored(data.design.topology_type);
                    exportState.designs.unshift(data.design);
                    exportState.designs = exportState.designs.slice(0, 10);
                    refreshReportUi();

                    if (designTitleInput) designTitleInput.value = '';
                    if (designNoteInput) designNoteInput.value = '';
                    setDesignFeedback(data.message || 'Rancangan tersimpan.', false);
                } else {
                    setDesignFeedback(data.message || 'Gagal menyimpan rancangan.', true);
                }
            })
            .catch(() => {
                setDesignFeedback('Terjadi kesalahan jaringan saat menyimpan.', true);
            })
            .finally(() => {
                btnSaveDesign.disabled = false;
            });
    });
}

if (savedDesignsList) {
    savedDesignsList.addEventListener('click', (event) => {
        const loadBtn = event.target.closest('.btn-load-design');
        if (loadBtn) {
            const topo = loadBtn.dataset.topology;
            const downCsv = loadBtn.dataset.down || '';
            const noteText = loadBtn.dataset.note || '';
            applySavedDesign(topo, downCsv);
            if (noteText.trim() !== '') {
                setDesignFeedback(`Dimuat: "${noteText}"`, false);
            } else {
                setDesignFeedback(`Rancangan "${topo.toUpperCase()}" dimuat ke canvas.`, false);
            }
            return;
        }

        const deleteBtn = event.target.closest('.btn-delete-design');
        if (deleteBtn) {
            const designId = deleteBtn.dataset.id;
            if (!designId) return;

            fetch('topology_designs.php', {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: parseInt(designId, 10) })
            })
                .then((res) => res.json())
                .then((data) => {
                    if (data.success) {
                        const itemEl = deleteBtn.closest('.design-item');
                        if (itemEl) itemEl.remove();

                        exportState.report.total_designs = Math.max(0, (exportState.report.total_designs || 1) - 1);
                        exportState.designs = exportState.designs.filter(item => String(item.id) !== String(designId));
                        refreshReportUi();

                        if (savedDesignsList.children.length === 0) {
                            savedDesignsList.innerHTML = '<li class="empty-history">Belum ada rancangan tersimpan.</li>';
                        }
                        setDesignFeedback('Rancangan dihapus.', false);
                    } else {
                        setDesignFeedback(data.message || 'Gagal menghapus rancangan.', true);
                    }
                })
                .catch(() => {
                    setDesignFeedback('Terjadi kesalahan saat menghapus rancangan.', true);
                });
        }
    });
}

// Fitur Kuis Evaluasi + Pembahasan Singkat
const quizForm = document.getElementById('quiz-form');
const quizResultBox = document.getElementById('quiz-result');
const quizReviewBox = document.getElementById('quiz-review');
const btnResetQuiz = document.getElementById('btn-reset-quiz');

const quizMeta = {
    q1: {
        label: 'Soal 1 (Star)',
        correct: 'a',
        correctText: 'Perangkat terhubung ke satu titik pusat seperti Access Point',
        explanation: 'Pada topologi Star, perangkat klien terhubung melalui satu titik pusat (Access Point/Router).'
    },
    q2: {
        label: 'Soal 2 (Mesh)',
        correct: 'b',
        correctText: 'Node saling terhubung melalui beberapa jalur alternatif',
        explanation: 'Mesh memiliki banyak jalur antar-node sehingga data dapat mengambil rute alternatif saat satu jalur terganggu.'
    },
    q3: {
        label: 'Soal 3 (P2P)',
        correct: 'a',
        correctText: 'Dua titik secara langsung melalui jaringan nirkabel',
        explanation: 'Point-to-Point menghubungkan dua titik secara langsung untuk kebutuhan koneksi terarah antar-lokasi.'
    },
    q4: {
        label: 'Soal 4 (P2MP)',
        correct: 'c',
        correctText: 'Satu titik pusat menghubungkan beberapa titik lainnya',
        explanation: 'Point-to-Multipoint memancarkan sinyal dari satu titik pusat/base station ke beberapa titik penerima.'
    },
    q5: {
        label: 'Soal 5 (Gangguan Star)',
        correct: 'b',
        correctText: 'Komunikasi perangkat klien melalui titik pusat terputus',
        explanation: 'Jika titik pusat (Access Point) pada Star mati, seluruh komunikasi lewat titik pusat ikut terputus.'
    }
};

function renderQuizReview(answers) {
    if (!quizReviewBox) return;

    const itemsHtml = Object.keys(quizMeta).map((key) => {
        const meta = quizMeta[key];
        const userAns = answers[key];
        const isCorrect = userAns === meta.correct;

        return `
            <div class="review-item ${isCorrect ? 'correct' : 'wrong'}">
                <div class="review-head">
                    <strong>${escapeHtml(meta.label)}</strong>
                    <span>${isCorrect ? 'Tepat' : 'Perlu Diperbaiki'}</span>
                </div>
                <p class="review-ans">Jawaban benar: <strong>${escapeHtml(meta.correctText)}</strong></p>
                <p class="review-exp">${escapeHtml(meta.explanation)}</p>
            </div>
        `;
    }).join('');

    quizReviewBox.className = 'quiz-review';
    quizReviewBox.innerHTML = `<h4>Pembahasan Singkat Jawaban</h4>${itemsHtml}`;
}

function prependQuizHistory(scoreText, statusText, dateText) {
    const quizHistoryList = document.getElementById('quiz-history-list');
    if (!quizHistoryList) return;

    const emptyItem = quizHistoryList.querySelector('.empty-history');
    if (emptyItem) emptyItem.remove();

    const li = document.createElement('li');
    li.innerHTML = `<strong>${scoreText}</strong> — <span>${statusText}</span> <small>(${dateText})</small>`;
    quizHistoryList.prepend(li);

    while (quizHistoryList.children.length > 5) {
        quizHistoryList.removeChild(quizHistoryList.lastElementChild);
    }
}

if (quizForm) {
    quizForm.addEventListener('submit', (event) => {
        event.preventDefault();

        const formData = new FormData(quizForm);
        const answers = {};
        let correctCount = 0;
        const keys = Object.keys(quizMeta);
        const totalQuestions = keys.length;

        keys.forEach((key) => {
            const val = formData.get(key);
            answers[key] = val;
            if (val === quizMeta[key].correct) {
                correctCount++;
            }
        });

        const score = Math.round((correctCount / totalQuestions) * 100);
        const passed = score >= 60;
        const statusText = passed ? 'Lulus' : 'Perlu Latihan';

        if (quizResultBox) {
            quizResultBox.className = `quiz-result ${passed ? 'pass' : 'fail'}`;
            quizResultBox.innerHTML = `
                <strong>Skor Anda: ${score}/100</strong> (${correctCount} dari ${totalQuestions} benar) —
                <span>${statusText}</span>
                <p class="quiz-save-note" id="quiz-save-note">Memproses hasil...</p>
            `;
        }

        renderQuizReview(answers);

        if (document.body.dataset.loggedIn !== '1') {
            const saveNote = document.getElementById('quiz-save-note');
            if (saveNote) {
                saveNote.textContent = 'Mode Tamu: skor dan pembahasan tampil langsung. Login untuk menyimpan skor ke rapor & riwayat.';
            }
            return;
        }

        fetch('save_quiz.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ answers })
        })
            .then(res => res.json())
            .then(data => {
                const saveNote = document.getElementById('quiz-save-note');
                if (data.success) {
                    const finalScore = typeof data.score === 'number' ? data.score : score;
                    const finalPassed = typeof data.passed === 'boolean' ? data.passed : passed;
                    const nowStr = new Date().toISOString().slice(0, 19).replace('T', ' ');

                    const prevAttempts = exportState.report.total_quiz_attempts || 0;
                    const prevAvg = exportState.report.avg_quiz_score || 0;
                    const newAttempts = prevAttempts + 1;
                    const newAvg = Math.round(((prevAvg * prevAttempts) + finalScore) / newAttempts);

                    exportState.report.total_quiz_attempts = newAttempts;
                    exportState.report.avg_quiz_score = newAvg;
                    exportState.report.best_quiz_score = Math.max(exportState.report.best_quiz_score || 0, finalScore);
                    exportState.quizzes.unshift({
                        score: finalScore,
                        passed: finalPassed ? 1 : 0,
                        created_at: nowStr
                    });
                    exportState.quizzes = exportState.quizzes.slice(0, 10);
                    refreshReportUi();

                    if (saveNote) {
                        saveNote.textContent = 'Skor berhasil disimpan ke riwayat dan rapor belajar akun Anda.';
                    }
                    prependQuizHistory(`Nilai ${finalScore}/100`, finalPassed ? 'Lulus' : 'Perlu Latihan', nowStr);
                } else if (saveNote) {
                    saveNote.textContent = data.message || 'Skor belum tersimpan ke database.';
                }
            })
            .catch(() => {
                const saveNote = document.getElementById('quiz-save-note');
                if (saveNote) {
                    saveNote.textContent = 'Terjadi gangguan jaringan saat menyimpan skor.';
                }
            });
    });
}

if (btnResetQuiz && quizResultBox) {
    btnResetQuiz.addEventListener('click', () => {
        quizResultBox.className = 'quiz-result hidden';
        quizResultBox.innerHTML = '';
        if (quizReviewBox) {
            quizReviewBox.className = 'quiz-review hidden';
            quizReviewBox.innerHTML = '';
        }
    });
}

// Fitur Ekspor Ringkasan (.txt) untuk Akun Login
const btnExportSummary = document.getElementById('btn-export-summary');

function buildSummaryText() {
    const r = exportState.report || {};
    const exp = r.explored_topologies || {};
    const expLines = ['star', 'mesh', 'p2p', 'p2mp'].map(
        k => `- ${k.toUpperCase()}: ${exp[k] ? 'Teruji' : 'Belum diuji'}`
    ).join('\n');

    const logLines = (exportState.logs && exportState.logs.length > 0)
        ? exportState.logs.slice(0, 5).map(
            l => `- [${l.created_at || '-'}] ${String(l.topology_name || '').toUpperCase()}: ${l.status_summary || ''}`
        ).join('\n')
        : '- Belum ada riwayat simulasi.';

    const designLines = (exportState.designs && exportState.designs.length > 0)
        ? exportState.designs.slice(0, 10).map(d => {
            const downTxt = d.down_indices ? `Down: ${d.down_indices}` : 'Normal';
            const noteTxt = d.scenario_note ? ` | Catatan: ${d.scenario_note}` : '';
            return `- ${d.title || 'Tanpa Judul'} (${String(d.topology_type || '').toUpperCase()}, ${downTxt})${noteTxt}`;
        }).join('\n')
        : '- Belum ada rancangan tersimpan.';

    const quizLines = (exportState.quizzes && exportState.quizzes.length > 0)
        ? exportState.quizzes.slice(0, 5).map(q => {
            const st = Number(q.passed) === 1 ? 'Lulus' : 'Perlu Latihan';
            return `- [${q.created_at || '-'}] Nilai ${q.score}/100 (${st})`;
        }).join('\n')
        : '- Belum ada riwayat kuis.';

    return [
        '============================================================',
        'RINGKASAN BELAJAR & RANCANGAN - NETSIM',
        '============================================================',
        `Tanggal Ekspor : ${exportState.exported_at || new Date().toISOString()}`,
        `Pengguna       : ${exportState.user?.nama_lengkap || '-'} (${exportState.user?.role || '-'})`,
        '',
        '[RAPOR BELAJAR]',
        `- Total Simulasi : ${r.total_simulations ?? 0}`,
        `- Rancangan      : ${r.total_designs ?? 0}`,
        `- Percobaan Kuis : ${r.total_quiz_attempts ?? 0}`,
        `- Skor Terbaik   : ${r.best_quiz_score ?? 0}/100`,
        `- Rata-rata Kuis : ${r.avg_quiz_score ?? 0}/100`,
        expLines,
        '',
        '[RANCANGAN TOPOLOGI TERSIMPAN]',
        designLines,
        '',
        '[RIWAYAT SIMULASI TERAKHIR]',
        logLines,
        '',
        '[RIWAYAT SKOR KUIS]',
        quizLines,
        '============================================================'
    ].join('\n');
}

if (btnExportSummary) {
    btnExportSummary.addEventListener('click', () => {
        if (document.body.dataset.loggedIn !== '1') return;

        const content = buildSummaryText();
        const blob = new Blob([content], { type: 'text/plain;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        const dateStamp = new Date().toISOString().slice(0, 10);

        link.href = url;
        link.download = `netsim-ringkasan-${dateStamp}.txt`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    });
}

// Render awal
if (topologyInfo && topologyDescriptions[topologySelect.value]) {
    topologyInfo.innerHTML = topologyDescriptions[topologySelect.value];
}
updateStatus();
drawNetwork(); 
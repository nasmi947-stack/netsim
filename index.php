<?php
session_start();

require_once 'config/database.php';

$isLoggedIn = isset($_SESSION['user_id']);
$namaLengkap = $isLoggedIn ? ($_SESSION['nama_lengkap'] ?? 'Pengguna') : 'Mode Tamu';
$role = $isLoggedIn ? ($_SESSION['role'] ?? 'guest') : 'guest';

$recentLogs = [];
$recentQuizzes = [];
$savedDesigns = [];
$allLogs = [];
$allQuizzes = [];

if ($isLoggedIn) {
    $userId = (int) $_SESSION['user_id'];

    try {
        $logStmt = $pdo->prepare("
            SELECT topology_name, status_summary, created_at
            FROM simulation_logs
            WHERE user_id = :user_id
            ORDER BY created_at DESC
            LIMIT 25
        ");
        $logStmt->execute([':user_id' => $userId]);
        $allLogs = $logStmt->fetchAll();
        $recentLogs = array_slice($allLogs, 0, 5);
    } catch (PDOException $e) {
        $allLogs = [];
        $recentLogs = [];
    }

    try {
        $quizStmt = $pdo->prepare("
            SELECT score, total_questions, passed, created_at
            FROM quiz_results
            WHERE user_id = :user_id
            ORDER BY created_at DESC
            LIMIT 25
        ");
        $quizStmt->execute([':user_id' => $userId]);
        $allQuizzes = $quizStmt->fetchAll();
        $recentQuizzes = array_slice($allQuizzes, 0, 5);
    } catch (PDOException $e) {
        $allQuizzes = [];
        $recentQuizzes = [];
    }

    try {
        $designStmt = $pdo->prepare("
            SELECT id, title, topology_type, down_indices, scenario_note, created_at
            FROM saved_topologies
            WHERE user_id = :user_id
            ORDER BY created_at DESC, id DESC
            LIMIT 10
        ");
        $designStmt->execute([':user_id' => $userId]);
        $savedDesigns = $designStmt->fetchAll();
    } catch (PDOException $e) {
        $savedDesigns = [];
    }
}

// Hitung statistik Rapor Belajar
$totalSimulations = count($allLogs);
$totalDesigns = count($savedDesigns);
$totalQuizAttempts = count($allQuizzes);
$bestQuizScore = 0;
$avgQuizScore = 0;

if ($totalQuizAttempts > 0) {
    $sumScores = 0;
    foreach ($allQuizzes as $q) {
        $s = (int) ($q['score'] ?? 0);
        $sumScores += $s;
        if ($s > $bestQuizScore) {
            $bestQuizScore = $s;
        }
    }
    $avgQuizScore = (int) round($sumScores / $totalQuizAttempts);
}

$exploredTopologies = [
    'star' => false,
    'mesh' => false,
    'p2p'  => false,
    'p2mp' => false,
];

foreach ($allLogs as $logRow) {
    $tKey = strtolower(trim((string) ($logRow['topology_name'] ?? '')));
    if (isset($exploredTopologies[$tKey])) {
        $exploredTopologies[$tKey] = true;
    }
}
foreach ($savedDesigns as $desRow) {
    $tKey = strtolower(trim((string) ($desRow['topology_type'] ?? '')));
    if (isset($exploredTopologies[$tKey])) {
        $exploredTopologies[$tKey] = true;
    }
}

$exploredCount = count(array_filter($exploredTopologies));

$exportPayload = [
    'app' => 'NetSim',
    'exported_at' => date('Y-m-d H:i:s'),
    'user' => [
        'nama_lengkap' => $namaLengkap,
        'role' => $role,
    ],
    'report' => [
        'total_simulations' => $totalSimulations,
        'total_designs' => $totalDesigns,
        'total_quiz_attempts' => $totalQuizAttempts,
        'best_quiz_score' => $bestQuizScore,
        'avg_quiz_score' => $avgQuizScore,
        'explored_topologies' => $exploredTopologies,
    ],
    'logs' => $recentLogs,
    'designs' => $savedDesigns,
    'quizzes' => $recentQuizzes,
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSim - Aplikasi Simulasi Topologi Jaringan Nirkabel</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body data-logged-in="<?= $isLoggedIn ? '1' : '0' ?>">
    <header class="main-header">
        <div>
            <h1>NetSim (Network Simulation)</h1>
            <p>Aplikasi Simulasi Topologi Jaringan Komputer Nirkabel Berbasis Web</p>
        </div>
        <div class="user-bar">
            <?php if ($isLoggedIn): ?>
                <span>Halo, <strong><?= htmlspecialchars($namaLengkap) ?></strong> (<?= htmlspecialchars($role) ?>)</span>
                <a href="pembelajaran.php" class="btn-login">Paket Pembelajaran</a>
                <a href="paket_sim.php" class="btn-login">Simulasi Paket &amp; SPOF</a>
                <button type="button" id="btn-export-summary" class="btn-export">Unduh Ringkasan (.pdf)</button>
                <a href="logout.php" class="btn-logout">Logout</a>
            <?php else: ?>
                <span>Akses Langsung: <strong>Mode Tamu</strong></span>
                <a href="login.php" class="btn-login">Login</a>
            <?php endif; ?>
        </div>
    </header>

    <main class="container">
        <!-- Kolom Kiri: Panel Kontrol -->
        <section class="control-panel">
            <h2>1. Pilih Topologi Jaringan</h2>
            <select id="topology-select">
                <option value="star">Topologi Star (Access Point)</option>
                <option value="mesh">Topologi Mesh</option>
                <option value="p2p">Point-to-Point (P2P)</option>
                <option value="p2mp">Point-to-Multipoint (P2MP)</option>
            </select>

            <div class="action-buttons">
                <button type="button" id="btn-simulate" class="btn primary">Jalankan Simulasi Koneksi</button>
                <button type="button" id="btn-reset" class="btn secondary">Reset</button>
            </div>

            <!-- Panel Informasi Topologi -->
            <div class="info-box">
                <h3>Informasi Topologi</h3>
                <div id="topology-info"></div>
            </div>

            <!-- Panel Status Koneksi -->
            <div class="status-box">
                <h3>Status Koneksi</h3>
                <p id="connection-status" class="status disconnected">Belum Terhubung</p>
            </div>

            <!-- Rapor Belajar Personal -->
            <div class="report-box">
                <h3>Rapor Belajar</h3>
                <?php if (!$isLoggedIn): ?>
                    <p class="guest-note">
                        <a href="login.php">Login</a> untuk memantau rapor belajar, progres penguasaan 4 topologi, dan mengunduh ringkasan sesi Anda.
                    </p>
                <?php else: ?>
                    <div class="report-stats">
                        <div class="stat-pill">
                            <strong id="report-sim-count"><?= $totalSimulations ?></strong>
                            <span>Simulasi</span>
                        </div>
                        <div class="stat-pill">
                            <strong id="report-design-count"><?= $totalDesigns ?></strong>
                            <span>Rancangan</span>
                        </div>
                        <div class="stat-pill">
                            <strong id="report-best-quiz"><?= $bestQuizScore ?></strong>
                            <span>Skor Terbaik</span>
                        </div>
                    </div>
                    <p class="report-subnote">
                        Rata-rata kuis: <strong id="report-avg-quiz"><?= $avgQuizScore ?>/100</strong>
                        (<?= $totalQuizAttempts ?>x percobaan) · Topologi diuji: <strong id="report-explored-count"><?= $exploredCount ?>/4</strong>
                    </p>
                    <div class="topo-progress-list">
                        <?php foreach (['star' => 'Star', 'mesh' => 'Mesh', 'p2p' => 'P2P', 'p2mp' => 'P2MP'] as $tKey => $tLabel): ?>
                            <?php $isDone = $exploredTopologies[$tKey]; ?>
                            <span class="topo-badge <?= $isDone ? 'done' : 'pending' ?>" data-topo-badge="<?= $tKey ?>">
                                <?= $tLabel ?>: <?= $isDone ? 'Teruji' : 'Belum' ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Riwayat Simulasi Terakhir -->
            <div class="history-box">
                <h3>Riwayat Simulasi Terakhir</h3>
                <?php if (!$isLoggedIn): ?>
                    <p class="guest-note">
                        Anda sedang memakai <strong>Mode Tamu</strong>. Simulasi tetap bisa dijalankan penuh, dan <a href="login.php">login</a> jika ingin menyimpan riwayat ke database.
                    </p>
                <?php else: ?>
                    <ul id="history-list" class="history-list">
                        <?php if (empty($recentLogs)): ?>
                            <li class="empty-history">Belum ada riwayat simulasi tersimpan.</li>
                        <?php else: ?>
                            <?php foreach ($recentLogs as $row): ?>
                                <li>
                                    <strong><?= htmlspecialchars($row['topology_name']) ?></strong> —
                                    <span><?= htmlspecialchars($row['status_summary']) ?></span>
                                    <small>(<?= htmlspecialchars($row['created_at']) ?>)</small>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- Simpan & Muat Rancangan Topologi -->
            <div class="design-box">
                <h3>Simpan &amp; Muat Rancangan</h3>
                <?php if (!$isLoggedIn): ?>
                    <p class="guest-note">
                        Atur topologi dan klik perangkat (<em>Down/Aktif</em>) secara bebas di <strong>Mode Tamu</strong>, lalu <a href="login.php">login</a> untuk menyimpan skenario, catatan, dan memuat ulang rancangan.
                    </p>
                <?php else: ?>
                    <div class="design-save-row">
                        <input
                            type="text"
                            id="design-title-input"
                            maxlength="100"
                            placeholder="Nama rancangan (misal: Mesh Router 1 Down)"
                        >
                        <button type="button" id="btn-save-design" class="btn primary small-btn">Simpan</button>
                    </div>
                    <input
                        type="text"
                        id="design-note-input"
                        maxlength="255"
                        placeholder="Catatan skenario (opsional, misal: jalur tetap lewat AP1 & AP2)"
                    >
                    <p id="design-feedback" class="design-feedback"></p>

                    <ul id="saved-designs-list" class="design-list">
                        <?php if (empty($savedDesigns)): ?>
                            <li class="empty-history">Belum ada rancangan tersimpan.</li>
                        <?php else: ?>
                            <?php foreach ($savedDesigns as $d): ?>
                                <li class="design-item" data-id="<?= (int)$d['id'] ?>">
                                    <div class="design-meta">
                                        <strong><?= htmlspecialchars($d['title']) ?></strong>
                                        <span>
                                            <?= strtoupper(htmlspecialchars($d['topology_type'])) ?>
                                            <?= $d['down_indices'] !== '' ? ' · Down: ' . htmlspecialchars($d['down_indices']) : ' · Normal' ?>
                                        </span>
                                        <?php if (!empty($d['scenario_note'])): ?>
                                            <em class="design-note-text"><?= htmlspecialchars($d['scenario_note']) ?></em>
                                        <?php endif; ?>
                                        <small><?= htmlspecialchars($d['created_at']) ?></small>
                                    </div>
                                    <div class="design-item-actions">
                                        <button
                                            type="button"
                                            class="btn-load-design"
                                            data-topology="<?= htmlspecialchars($d['topology_type']) ?>"
                                            data-down="<?= htmlspecialchars($d['down_indices']) ?>"
                                            data-note="<?= htmlspecialchars($d['scenario_note'] ?? '') ?>"
                                        >Muat</button>
                                        <button
                                            type="button"
                                            class="btn-delete-design"
                                            data-id="<?= (int)$d['id'] ?>"
                                            title="Hapus rancangan"
                                        >&times;</button>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>

        <!-- Kolom Kanan: Area Visualisasi Jaringan -->
        <section class="visualization-area">
            <div class="section-header">
                <h2>2. Visualisasi Jaringan Nirkabel</h2>
                <div class="legend">
                    <span class="legend-item"><i class="dot center"></i> Titik Pusat</span>
                    <span class="legend-item"><i class="dot client"></i> Perangkat</span>
                    <span class="legend-item"><i class="dot active"></i> Sinyal Aktif</span>
                    <span class="legend-item"><i class="dot down"></i> Gangguan / Down</span>
                </div>
            </div>
            <canvas id="network-canvas" width="820" height="480"></canvas>
            <p class="canvas-tip">Tips: Klik perangkat pada visualisasi untuk mensimulasikan gangguan (Down/Aktif).</p>
        </section>
    </main>

    <!-- Bagian Kuis Evaluasi -->
    <section class="quiz-section">
        <div class="quiz-header">
            <div>
                <h2>3. Kuis Evaluasi Topologi Jaringan Nirkabel</h2>
                <p>Kerjakan langsung di halaman ini. Skor, pembahasan singkat, dan riwayat tersimpan otomatis ke akun jika sudah login.</p>
            </div>
            <?php if (!$isLoggedIn): ?>
                <a href="login.php" class="btn-login">Login untuk Simpan Skor</a>
            <?php endif; ?>
        </div>

        <div class="quiz-grid">
            <form id="quiz-form" class="quiz-form">
                <div class="quiz-item">
                    <p class="question">1. Karakteristik utama topologi <strong>Star</strong> pada jaringan nirkabel adalah...</p>
                    <label><input type="radio" name="q1" value="a" required> Perangkat terhubung ke satu titik pusat seperti Access Point</label>
                    <label><input type="radio" name="q1" value="b"> Setiap perangkat hanya terhubung satu arah membentuk lingkaran</label>
                    <label><input type="radio" name="q1" value="c"> Hanya menghubungkan dua titik secara langsung tanpa percabangan</label>
                </div>

                <div class="quiz-item">
                    <p class="question">2. Keunggulan utama topologi <strong>Mesh</strong> saat satu jalur terganggu adalah...</p>
                    <label><input type="radio" name="q2" value="a" required> Biaya perangkat paling murah dibanding topologi lain</label>
                    <label><input type="radio" name="q2" value="b"> Node saling terhubung melalui beberapa jalur alternatif</label>
                    <label><input type="radio" name="q2" value="c"> Tidak memerlukan konfigurasi alamat atau jalur sama sekali</label>
                </div>

                <div class="quiz-item">
                    <p class="question">3. Topologi <strong>Point-to-Point (P2P)</strong> paling tepat menggambarkan koneksi...</p>
                    <label><input type="radio" name="q3" value="a" required> Dua titik secara langsung melalui jaringan nirkabel</label>
                    <label><input type="radio" name="q3" value="b"> Satu base station ke puluhan perangkat klien sekaligus</label>
                    <label><input type="radio" name="q3" value="c"> Jaringan kabel tunggal utama dengan terminal di ujungnya</label>
                </div>

                <div class="quiz-item">
                    <p class="question">4. Pada topologi <strong>Point-to-Multipoint (P2MP)</strong>, pola komunikasinya adalah...</p>
                    <label><input type="radio" name="q4" value="a" required> Semua perangkat wajib terhubung penuh satu sama lain</label>
                    <label><input type="radio" name="q4" value="b"> Hanya dua router yang saling bertukar paket data</label>
                    <label><input type="radio" name="q4" value="c"> Satu titik pusat menghubungkan beberapa titik lainnya</label>
                </div>

                <div class="quiz-item">
                    <p class="question">5. Jika <strong>Access Point</strong> pada topologi Star mengalami gangguan (<em>Down</em>), apa dampaknya?</p>
                    <label><input type="radio" name="q5" value="a" required> Paket data tetap lancar antar-klien melalui jalur cadangan</label>
                    <label><input type="radio" name="q5" value="b"> Komunikasi perangkat klien melalui titik pusat terputus</label>
                    <label><input type="radio" name="q5" value="c"> Kecepatan transmisi nirkabel meningkat otomatis</label>
                </div>

                <div class="quiz-actions">
                    <button type="submit" id="btn-submit-quiz" class="btn primary">Kirim Jawaban Kuis</button>
                    <button type="reset" id="btn-reset-quiz" class="btn secondary">Bersihkan Jawaban</button>
                </div>

                <div id="quiz-result" class="quiz-result hidden"></div>
                <div id="quiz-review" class="quiz-review hidden"></div>
            </form>

            <aside class="quiz-history-card">
                <h3>Riwayat Skor Kuis</h3>
                <?php if (!$isLoggedIn): ?>
                    <p class="guest-note">
                        Anda sedang di <strong>Mode Tamu</strong>. Kuis tetap bisa dikerjakan penuh, dan <a href="login.php">login</a> untuk menyimpan nilai serta status kelulusan ke database.
                    </p>
                <?php else: ?>
                    <ul id="quiz-history-list" class="history-list">
                        <?php if (empty($recentQuizzes)): ?>
                            <li class="empty-history">Belum ada riwayat skor kuis tersimpan.</li>
                        <?php else: ?>
                            <?php foreach ($recentQuizzes as $qRow): ?>
                                <?php $statusLabel = ((int)$qRow['passed'] === 1) ? 'Lulus' : 'Perlu Latihan'; ?>
                                <li>
                                    <strong>Nilai <?= (int)$qRow['score'] ?>/100</strong> —
                                    <span><?= htmlspecialchars($statusLabel) ?></span>
                                    <small>(<?= htmlspecialchars($qRow['created_at']) ?>)</small>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>
            </aside>
        </div>
    </section>

    <script>
        window.NETSIM_EXPORT_DATA = <?= json_encode($exportPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="js/app.js"></script>
    <script>
        (function () {
            const exportBtn = document.getElementById('btn-export-summary');
            if (!exportBtn) return;

            function getDomText(id, fallback = '') {
                const el = document.getElementById(id);
                return el ? el.textContent.trim() : fallback;
            }

            function getListItems(listId) {
                const ul = document.getElementById(listId);
                if (!ul) return [];
                return Array.from(ul.querySelectorAll('li'))
                    .map((li) => li.textContent.replace(/\s+/g, ' ').trim())
                    .filter((txt) => txt && !txt.toLowerCase().includes('belum ada'));
            }

            function buildPdfLines() {
                const payload = window.NETSIM_EXPORT_DATA || {};
                const user = payload.user || {};
                const report = payload.report || {};
                const explored = report.explored_topologies || {};

                const namaUser = user.nama_lengkap || 'Pengguna';
                const roleUser = user.role || 'user';
                const waktuCetak = new Date().toLocaleString('id-ID');

                const simCount = getDomText('report-sim-count', String(report.total_simulations ?? 0));
                const designCount = getDomText('report-design-count', String(report.total_designs ?? 0));
                const bestQuiz = getDomText('report-best-quiz', String(report.best_quiz_score ?? 0));
                const avgQuizText = getDomText('report-avg-quiz', `${report.avg_quiz_score ?? 0}/100`);
                const exploredText = getDomText('report-explored-count', '');

                const exploredLabels = ['star', 'mesh', 'p2p', 'p2mp'].map((key) => {
                    const badge = document.querySelector(`[data-topo-badge="${key}"]`);
                    if (badge) return badge.textContent.replace(/\s+/g, ' ').trim();
                    return `${key.toUpperCase()}: ${explored[key] ? 'Teruji' : 'Belum'}`;
                });

                const domLogs = getListItems('history-list');
                const logLines = domLogs.length
                    ? domLogs.map((item, i) => `  ${i + 1}. ${item}`)
                    : (Array.isArray(payload.logs) && payload.logs.length
                        ? payload.logs.map((r, i) => `  ${i + 1}. ${r.topology_name} - ${r.status_summary} (${r.created_at})`)
                        : ['  Belum ada riwayat simulasi tersimpan.']);

                const domQuizzes = getListItems('quiz-history-list');
                const quizLines = domQuizzes.length
                    ? domQuizzes.map((item, i) => `  ${i + 1}. ${item}`)
                    : (Array.isArray(payload.quizzes) && payload.quizzes.length
                        ? payload.quizzes.map((q, i) => `  ${i + 1}. Nilai ${q.score}/100 - ${Number(q.passed) === 1 ? 'Lulus' : 'Perlu Latihan'} (${q.created_at})`)
                        : ['  Belum ada riwayat skor kuis tersimpan.']);

                const designLines = (Array.isArray(payload.designs) && payload.designs.length)
                    ? payload.designs.map((d, i) => {
                        const downInfo = d.down_indices ? `Down: ${d.down_indices}` : 'Normal';
                        const noteInfo = d.scenario_note ? ` | Catatan: ${d.scenario_note}` : '';
                        return `  ${i + 1}. ${d.title} [${String(d.topology_type || '').toUpperCase()} · ${downInfo}]${noteInfo} (${d.created_at})`;
                    })
                    : ['  Belum ada rancangan tersimpan.'];

                return [
                    'RINGKASAN HASIL SIMULASI & EVALUASI - NETSIM',
                    '================================================',
                    `Nama Pengguna : ${namaUser}`,
                    `Peran         : ${roleUser}`,
                    `Waktu Unduh   : ${waktuCetak}`,
                    '',
                    '1. RAPOR BELAJAR',
                    `   - Total Simulasi    : ${simCount}`,
                    `   - Rancangan Tersimpan : ${designCount}`,
                    `   - Skor Kuis Terbaik : ${bestQuiz}`,
                    `   - Rata-rata Kuis    : ${avgQuizText}${exploredText ? ` | Topologi diuji: ${exploredText}` : ''}`,
                    `   - Status Topologi   : ${exploredLabels.join(' | ')}`,
                    '',
                    '2. RIWAYAT SIMULASI TERAKHIR',
                    ...logLines,
                    '',
                    '3. RIWAYAT SKOR KUIS',
                    ...quizLines,
                    '',
                    '4. RANCANGAN TOPOLOGI TERSIMPAN',
                    ...designLines
                ].join('\n');
            }

            exportBtn.addEventListener('click', () => {
                if (!window.jspdf || !window.jspdf.jsPDF) {
                    alert('Library jsPDF belum termuat. Periksa koneksi internet lalu coba lagi.');
                    return;
                }

                const { jsPDF } = window.jspdf;
                const doc = new jsPDF({
                    orientation: 'portrait',
                    unit: 'mm',
                    format: 'a4'
                });

                const marginX = 14;
                const maxWidth = 182;
                let cursorY = 18;

                const rawText = buildPdfLines();
                const wrappedLines = doc.splitTextToSize(rawText, maxWidth);

                doc.setFont('helvetica', 'normal');
                doc.setFontSize(10.5);

                wrappedLines.forEach((line, idx) => {
                    if (cursorY > 280) {
                        doc.addPage();
                        cursorY = 18;
                    }
                    if (idx === 0) {
                        doc.setFont('helvetica', 'bold');
                        doc.setFontSize(13);
                        doc.text(line, marginX, cursorY);
                        doc.setFont('helvetica', 'normal');
                        doc.setFontSize(10.5);
                        cursorY += 7;
                    } else {
                        doc.text(line, marginX, cursorY);
                        cursorY += 5.5;
                    }
                });

                const namaFile = String(window.NETSIM_EXPORT_DATA?.user?.nama_lengkap || 'Pengguna')
                    .replace(/[^a-zA-Z0-9_-]+/g, '_') || 'Pengguna';

                doc.save(`Ringkasan_NetSim_${namaFile}.pdf`);
            });
        })();
    </script>
</body>
</html>
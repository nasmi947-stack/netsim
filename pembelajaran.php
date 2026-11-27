<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';

$namaLengkap = $_SESSION['nama_lengkap'] ?? 'Pengguna';
$role = $_SESSION['role'] ?? 'user';
$userId = (int) $_SESSION['user_id'];

$totalSimulations = 0;
$totalDesigns = 0;
$bestQuizScore = 0;

try {
    $simStmt = $pdo->prepare("SELECT COUNT(*) FROM simulation_logs WHERE user_id = :user_id");
    $simStmt->execute([':user_id' => $userId]);
    $totalSimulations = (int) ($simStmt->fetchColumn() ?? 0);
} catch (PDOException $e) {
    $totalSimulations = 0;
}

try {
    $designStmt = $pdo->prepare("SELECT COUNT(*) FROM saved_topologies WHERE user_id = :user_id");
    $designStmt->execute([':user_id' => $userId]);
    $totalDesigns = (int) ($designStmt->fetchColumn() ?? 0);
} catch (PDOException $e) {
    $totalDesigns = 0;
}

try {
    $quizStmt = $pdo->prepare("SELECT COALESCE(MAX(score), 0) FROM quiz_results WHERE user_id = :user_id");
    $quizStmt->execute([':user_id' => $userId]);
    $bestQuizScore = (int) ($quizStmt->fetchColumn() ?? 0);
} catch (PDOException $e) {
    $bestQuizScore = 0;
}

$sessions = [
    ['sesi' => 'Sesi 1', 'isi' => 'Modul 1: Konsep dasar topologi, istilah penting, dan SPOF', 'durasi' => '60 menit'],
    ['sesi' => 'Sesi 2', 'isi' => 'Modul 2 (Bagian 1): Topologi Bus, Star, dan Ring', 'durasi' => '90 menit'],
    ['sesi' => 'Sesi 3', 'isi' => 'Modul 2 (Bagian 2): Mesh, Tree, Hybrid, Point-to-Point & Modul 3', 'durasi' => '90 menit'],
    ['sesi' => 'Sesi 4', 'isi' => 'Modul 4 & Modul 5: Memilih topologi, redundansi & praktik simulator', 'durasi' => '120 menit'],
    ['sesi' => 'Sesi 5', 'isi' => 'Latihan uraian, studi kasus, kuis evaluasi & penilaian mandiri', 'durasi' => '60 menit'],
];

$coreTerms = [
    ['term' => 'Node', 'desc' => 'Perangkat apa pun yang terhubung ke jaringan (PC, laptop, printer, server, router).'],
    ['term' => 'Link', 'desc' => 'Jalur penghubung antar node, baik menggunakan kabel maupun nirkabel.'],
    ['term' => 'Switch / Hub', 'desc' => 'Perangkat penghubung banyak node dalam satu jaringan lokal (LAN).'],
    ['term' => 'Router', 'desc' => 'Perangkat penghubung antar jaringan yang berbeda.'],
    ['term' => 'Bandwidth', 'desc' => 'Kapasitas maksimal data yang dapat dikirim per detik.'],
    ['term' => 'Latency', 'desc' => 'Waktu tunda pengiriman data dari sumber ke tujuan.'],
    ['term' => 'Single Point of Failure (SPOF)', 'desc' => 'Satu titik kritis yang bila rusak atau down akan melumpuhkan seluruh atau sebagian besar jaringan.'],
];

$topologies = [
    [
        'id' => 'topo-star',
        'code' => 'TOPO 01 · UTAMA SIMULASI',
        'title' => 'Topologi Star (Bintang / Access Point)',
        'tag' => 'Sangat Umum',
        'diagram' => "        [PC1]\n          |\n[PC4]--[SWITCH/AP]--[PC2]\n          |\n        [PC3]",
        'how' => 'Semua perangkat terhubung ke satu perangkat pusat (switch/hub atau access point). Switch meneruskan data hanya ke node tujuan.',
        'pros' => [
            'Satu kabel/koneksi klien putus hanya memutus node tersebut.',
            'Mudah menambah, memindah, dan mendiagnosis perangkat.',
            'Kinerja stabil karena tidak berbagi satu kabel backbone.'
        ],
        'cons' => [
            'Switch atau Access Point pusat adalah SPOF.',
            'Membutuhkan banyak kabel dan biaya lebih tinggi dari Bus.'
        ],
        'usage' => 'LAN rumah, kantor, lab sekolah, dan jaringan Wi-Fi dengan Access Point.'
    ],
    [
        'id' => 'topo-mesh',
        'code' => 'TOPO 02 · UTAMA SIMULASI',
        'title' => 'Topologi Mesh (Full & Partial Mesh)',
        'tag' => 'Redundansi Tinggi',
        'diagram' => "   [A]-----[B]\n    | \\   / |\n    |  \\ /  |\n    |  / \\  |\n    | /   \\ |\n   [D]-----[C]",
        'how' => 'Node saling terhubung (Full Mesh: semua langsung ke semua; Partial Mesh: sebagian jalur utama/cadangan). Rumus link Full Mesh: n(n-1)/2 (misal 5 node = 10 link; 8 node = 28 link).',
        'pros' => [
            'Sangat andal karena memiliki banyak jalur alternatif (fault tolerance).',
            'Dapat mengirim data langsung atau melewati jalur cadangan saat node/link bermasalah.'
        ],
        'cons' => [
            'Biaya perangkat dan kabel tinggi pada jumlah node banyak.',
            'Konfigurasi dan pemeliharaan lebih kompleks.'
        ],
        'usage' => 'Backbone ISP, router inti, data center (partial mesh), dan jaringan berkeandalan tinggi.'
    ],
    [
        'id' => 'topo-p2p',
        'code' => 'TOPO 03 · UTAMA SIMULASI',
        'title' => 'Topologi Point-to-Point (P2P)',
        'tag' => 'Jalur Langsung',
        'diagram' => "[NODE A / ROUTER 1] <=========> [NODE B / ROUTER 2]",
        'how' => 'Hubungan langsung antara dua titik/perangkat saja (kabel langsung, tautan nirkabel terarah, atau koneksi antar kantor cabang).',
        'pros' => [
            'Sederhana dan fokus untuk komunikasi dua titik.',
            'Cocok untuk penghubung langsung dua lokasi/perangkat.'
        ],
        'cons' => [
            'Tidak memiliki jalur cadangan bawaan pada tautan tunggal tersebut.',
            'Sulit diperluas ke banyak titik tanpa menambah topologi lain.'
        ],
        'usage' => 'Penghubung dua router, dua gedung, atau dua kantor cabang.'
    ],
    [
        'id' => 'topo-p2mp',
        'code' => 'TOPO 04 · UTAMA SIMULASI',
        'title' => 'Topologi Point-to-Multipoint (P2MP)',
        'tag' => 'Pusat ke Cabang',
        'diagram' => "              [TITIK PUSAT / HUB]\n               /        |        \\\n        [CABANG 1] [CABANG 2] [CABANG 3]",
        'how' => 'Satu titik pusat menghubungkan beberapa titik cabang/klien dalam satu cakupan jaringan.',
        'pros' => [
            'Lebih hemat biaya perangkat pusat dibanding membuat banyak tautan P2P terpisah.',
            'Memudahkan distribusi layanan ke banyak lokasi cabang.'
        ],
        'cons' => [
            'Titik pusat bersifat kritis: gangguan pada pusat berdampak ke banyak cabang.',
            'Kualitas sinyal tiap cabang dapat berbeda sesuai jarak dan hambatan.'
        ],
        'usage' => 'Distribusi akses dari satu titik pusat ke beberapa titik cabang/klien.'
    ],
    [
        'id' => 'topo-bus',
        'code' => 'TOPO 05 · SPOF & PAKET',
        'title' => 'Topologi Bus',
        'tag' => 'Backbone Tunggal',
        'diagram' => "  [PC1]   [PC2]   [PC3]   [PC4]\n    |       |       |       |\n====+=======+=======+=======+====  (backbone)\n T                               T   (terminator)",
        'how' => 'Semua perangkat terhubung ke satu kabel utama (backbone) dengan terminator di ujung. Data dikirim ke backbone dan bila dua node mengirim bersamaan terjadi tabrakan (collision).',
        'pros' => [
            'Murah dan membutuhkan kabel lebih sedikit untuk skala kecil.',
            'Mudah dipasang pada jaringan sederhana.'
        ],
        'cons' => [
            'Kabel backbone putus = seluruh jaringan mati (SPOF pada jalur utama).',
            'Collision meningkat saat node bertambah; sulit melacak gangguan.'
        ],
        'usage' => 'Jarang dipakai di LAN modern; penting dipahami untuk konsep bus/collision dan SPOF.'
    ],
    [
        'id' => 'topo-ring',
        'code' => 'TOPO 06 · SPOF & PAKET',
        'title' => 'Topologi Ring (Cincin)',
        'tag' => 'Jalur Melingkar',
        'diagram' => "   [PC1]---[PC2]\n    |         |\n   [PC4]---[PC3]",
        'how' => 'Setiap perangkat terhubung ke dua tetangganya membentuk lingkaran tertutup. Paket berjalan satu arah (atau dual ring), sering memakai mekanisme token.',
        'pros' => [
            'Tidak ada collision pada mekanisme token.',
            'Alur transmisi terstruktur dan terprediksi.'
        ],
        'cons' => [
            'Satu node atau kabel putus pada single ring dapat memutus cincin.',
            'Penambahan node dapat mengganggu jaringan dan menambah jumlah hop.'
        ],
        'usage' => 'Konsep dasar jaringan cincin, FDDI, serta jaringan serat optik metro/ISP dengan proteksi ring.'
    ],
    [
        'id' => 'topo-tree',
        'code' => 'TOPO 07 · HIERARKIS',
        'title' => 'Topologi Tree (Pohon) & Hybrid',
        'tag' => 'Bertingkat / Gabungan',
        'diagram' => "          [CORE SWITCH]\n           /         \\\n   [SWITCH A]       [SWITCH B]\n    /   |   \\        /   |   \\\n  PC1  PC2  PC3    PC4  PC5  PC6",
        'how' => 'Tree menyusun beberapa topologi star secara berjenjang dari root/core switch. Hybrid menggabungkan dua atau lebih topologi (seperti star, tree, mesh, atau point-to-point) sesuai kebutuhan nyata.',
        'pros' => [
            'Mudah diperluas dan dikelola per segmen/lantai/gedung.',
            'Hybrid sangat fleksibel untuk jaringan skala menengah hingga besar.'
        ],
        'cons' => [
            'Jika core/root rusak tanpa redundansi, segmen di bawahnya terdampak.',
            'Biaya dan kompleksitas desain meningkat seiring ukuran jaringan.'
        ],
        'usage' => 'Gedung bertingkat, kampus, kantor multi-lantai, dan jaringan perusahaan/ISP.'
    ],
];

$glossary = [
    ['Backbone', 'Jalur utama berkapasitas besar yang menghubungkan bagian-bagian jaringan.'],
    ['Collision', 'Tabrakan data saat dua perangkat mengirim sinyal bersamaan di media bersama.'],
    ['Redundansi', 'Penyediaan jalur atau perangkat cadangan untuk mencegah matinya layanan.'],
    ['Token', 'Tanda khusus yang mengatur hak kirim data pada jaringan berbasis token/ring.'],
    ['Terminator', 'Komponen penutup ujung kabel bus agar sinyal tidak memantul.'],
    ['Uplink', 'Jalur penghubung dari switch akses ke tingkat jaringan yang lebih tinggi.'],
    ['STP', 'Spanning Tree Protocol — protokol pencegah loop pada jaringan switch redundan.'],
    ['OSPF', 'Protokol routing dinamis yang memilih jalur terbaik.'],
    ['LAN / WAN', 'Local Area Network (area lokal) dan Wide Area Network (area luas).'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paket Pembelajaran Topologi Jaringan — NetSim</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .learn-container {
            max-width: 1220px;
            margin: 20px auto 48px;
            padding: 0 16px;
        }
        .learn-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px 24px;
            margin-bottom: 20px;
            color: #1e293b;
        }
        .learn-card h2,
        .learn-card h3,
        .learn-card h4 {
            color: #0f172a;
            margin-top: 0;
        }
        .hero-flex {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }
        .stats-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .stat-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 10px 14px;
            min-width: 120px;
        }
        .stat-box strong {
            display: block;
            font-size: 1.15rem;
            color: #1d4ed8;
        }
        .stat-box span {
            font-size: 0.78rem;
            color: #475569;
        }
        .quick-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 20px;
        }
        .quick-nav a {
            text-decoration: none;
            background: #eff6ff;
            color: #1e40af;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            padding: 7px 12px;
            font-size: 0.84rem;
            font-weight: 600;
        }
        .quick-nav a:hover {
            background: #dbeafe;
        }
        .table-wrap {
            overflow-x: auto;
        }
        table.learn-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.88rem;
        }
        table.learn-table th,
        table.learn-table td {
            border: 1px solid #e2e8f0;
            padding: 9px 12px;
            text-align: left;
            vertical-align: top;
        }
        table.learn-table th {
            background: #f8fafc;
            font-weight: 700;
            color: #0f172a;
        }
        .terms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        .term-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 0.88rem;
            line-height: 1.45;
        }
        .topo-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 16px;
        }
        .topo-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .topo-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            font-size: 0.78rem;
        }
        .topo-code {
            font-weight: 700;
            color: #2563eb;
        }
        .topo-tag {
            background: #f1f5f9;
            color: #334155;
            padding: 3px 8px;
            border-radius: 999px;
            font-weight: 600;
        }
        pre.ascii-topo {
            background: #0f172a;
            color: #e2e8f0;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 0.78rem;
            line-height: 1.35;
            overflow-x: auto;
            margin: 0;
        }
        .topo-box ul {
            margin: 4px 0 0;
            padding-left: 18px;
            font-size: 0.86rem;
            line-height: 1.48;
        }
        .topo-usage {
            margin-top: auto;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
            border-radius: 8px;
            padding: 8px 11px;
            font-size: 0.84rem;
        }
        .two-col {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 16px;
        }
        .sub-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 16px;
            font-size: 0.88rem;
            line-height: 1.5;
        }
        .quiz-q {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 14px;
            margin-bottom: 10px;
            font-size: 0.9rem;
        }
        .quiz-q label {
            display: block;
            margin-top: 5px;
            cursor: pointer;
        }
        .answer-box {
            margin-top: 12px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 0.88rem;
            line-height: 1.5;
        }
        .hidden {
            display: none;
        }
    </style>
</head>
<body data-logged-in="1">
    <header class="main-header">
        <div>
            <h1>NetSim — Paket Pembelajaran Topologi Jaringan</h1>
            <p>Materi Lengkap (Star, Mesh, P2P, P2MP, Bus, Ring, Tree &amp; Hybrid), Praktik, Latihan, Kuis &amp; Glosarium</p>
        </div>
        <div class="user-bar">
            <span>Halo, <strong><?= htmlspecialchars($namaLengkap) ?></strong> (<?= htmlspecialchars($role) ?>)</span>
            <a href="index.php" class="btn-login">Beranda Simulasi</a>
            <a href="paket_sim.php" class="btn-login">Simulasi Paket &amp; SPOF</a>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </header>

    <main class="learn-container">
        <section class="learn-card hero-flex">
            <div>
                <h2>Panduan Belajar Mandiri (Pemula – Menengah)</h2>
                <p>Prasyarat: mengenal komputer dan internet. Estimasi total waktu: sekitar 6–8 jam (5 sesi).</p>
            </div>
            <div class="stats-row">
                <div class="stat-box">
                    <strong><?= $totalSimulations ?></strong>
                    <span>Simulasi Anda</span>
                </div>
                <div class="stat-box">
                    <strong><?= $totalDesigns ?></strong>
                    <span>Rancangan</span>
                </div>
                <div class="stat-box">
                    <strong><?= $bestQuizScore ?>/100</strong>
                    <span>Skor Kuis Terbaik</span>
                </div>
            </div>
        </section>

        <nav class="quick-nav" aria-label="Navigasi Paket Pembelajaran">
            <a href="#panduan-sesi">Panduan &amp; Sesi</a>
            <a href="#modul-1">Modul 1: Konsep Dasar</a>
            <a href="#modul-2">Modul 2: Jenis Topologi</a>
            <a href="#modul-3">Modul 3: Fisik vs Logis</a>
            <a href="#modul-4">Modul 4: Pemilihan &amp; Redundansi</a>
            <a href="#modul-5">Modul 5: Praktik Simulator</a>
            <a href="#latihan-kuis">Latihan &amp; Kuis</a>
            <a href="#glosarium">Glosarium</a>
        </nav>

        <section id="panduan-sesi" class="learn-card">
            <h3>Panduan Penggunaan &amp; Tujuan Pembelajaran</h3>
            <p>Setelah menyelesaikan paket ini, Anda diharapkan mampu:</p>
            <ol>
                <li>Menjelaskan pengertian dan fungsi topologi jaringan.</li>
                <li>Membedakan topologi fisik dan topologi logis.</li>
                <li>Mengidentifikasi karakteristik, kelebihan, dan kekurangan topologi Bus, Star, Ring, Mesh, Tree, Hybrid, dan Point-to-Point (serta P2MP).</li>
                <li>Memilih topologi yang tepat untuk rumah, sekolah, kantor, kampus, maupun data center.</li>
                <li>Membangun dan menguji topologi sederhana menggunakan simulator (NetSim / Cisco Packet Tracer / GNS3).</li>
            </ol>

            <h4>Rencana Sesi Belajar</h4>
            <div class="table-wrap">
                <table class="learn-table">
                    <thead>
                        <tr>
                            <th>Sesi</th>
                            <th>Isi Materi</th>
                            <th>Durasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sessions as $s): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($s['sesi']) ?></strong></td>
                                <td><?= htmlspecialchars($s['isi']) ?></td>
                                <td><?= htmlspecialchars($s['durasi']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="modul-1" class="learn-card">
            <h3>Modul 1: Konsep Dasar</h3>
            <p><strong>1.1 Pengertian:</strong> Topologi jaringan adalah cara perangkat jaringan (komputer, printer, switch, router, server) disusun dan dihubungkan satu sama lain—ibarat denah jalan yang menentukan alur perpindahan data.</p>
            <p><strong>1.3 Mengapa Topologi Penting?</strong> Memengaruhi <em>biaya</em>, <em>kinerja</em>, <em>keandalan</em>, <em>skalabilitas</em>, dan <em>kemudahan pemeliharaan</em>.</p>

            <h4>1.2 Istilah Penting</h4>
            <div class="terms-grid">
                <?php foreach ($coreTerms as $t): ?>
                    <div class="term-item">
                        <strong><?= htmlspecialchars($t['term']) ?>:</strong> <?= htmlspecialchars($t['desc']) ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <p style="margin-top:12px;"><em>Cek pemahaman:</em> Mengapa jaringan dengan SPOF berisiko? Karena satu titik kritis yang gagal dapat menghentikan layanan banyak perangkat sekaligus.</p>
        </section>

        <section id="modul-2" class="learn-card">
            <h3>Modul 2: Jenis-Jenis Topologi</h3>
            <p>Pelajari karakteristik, kelebihan, kekurangan, serta keterkaitannya dengan simulasi paket dan analisis SPOF:</p>

            <div class="topo-cards" style="margin-top:14px;">
                <?php foreach ($topologies as $topo): ?>
                    <article id="<?= htmlspecialchars($topo['id']) ?>" class="topo-box">
                        <div class="topo-meta">
                            <span class="topo-code"><?= htmlspecialchars($topo['code']) ?></span>
                            <span class="topo-tag"><?= htmlspecialchars($topo['tag']) ?></span>
                        </div>
                        <h4><?= htmlspecialchars($topo['title']) ?></h4>
                        <pre class="ascii-topo"><?= htmlspecialchars($topo['diagram']) ?></pre>
                        <p style="margin:0; font-size:0.88rem; line-height:1.48;"><strong>Cara kerja:</strong> <?= htmlspecialchars($topo['how']) ?></p>
                        <div>
                            <strong style="font-size:0.86rem;">Kelebihan:</strong>
                            <ul>
                                <?php foreach ($topo['pros'] as $p): ?>
                                    <li><?= htmlspecialchars($p) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <div>
                            <strong style="font-size:0.86rem;">Kekurangan &amp; Risiko:</strong>
                            <ul>
                                <?php foreach ($topo['cons'] as $c): ?>
                                    <li><?= htmlspecialchars($c) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <div class="topo-usage">
                            <strong>Penggunaan:</strong> <?= htmlspecialchars($topo['usage']) ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <h4 style="margin-top:20px;">2.8 Tabel Ringkasan Topologi</h4>
            <div class="table-wrap">
                <table class="learn-table">
                    <thead>
                        <tr>
                            <th>Topologi</th>
                            <th>Perangkat Pusat</th>
                            <th>Ketahanan</th>
                            <th>Biaya</th>
                            <th>Kemudahan Tambah Node</th>
                            <th>Pemakaian Modern</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td><strong>Bus</strong></td><td>Tidak ada (backbone)</td><td>Rendah</td><td>Murah</td><td>Sedang</td><td>Jarang (konsep &amp; sejarah)</td></tr>
                        <tr><td><strong>Star</strong></td><td>Switch / Hub / AP</td><td>Sedang</td><td>Sedang</td><td>Mudah</td><td>Sangat umum (LAN &amp; Wi-Fi)</td></tr>
                        <tr><td><strong>Ring</strong></td><td>Tidak ada</td><td>Sedang</td><td>Sedang</td><td>Sulit</td><td>ISP / metro / konsep ring</td></tr>
                        <tr><td><strong>Mesh</strong></td><td>Tidak ada</td><td>Sangat tinggi</td><td>Mahal</td><td>Sulit</td><td>Backbone / data center</td></tr>
                        <tr><td><strong>Tree</strong></td><td>Core switch</td><td>Sedang</td><td>Sedang–Tinggi</td><td>Mudah</td><td>Gedung &amp; kampus</td></tr>
                        <tr><td><strong>Hybrid</strong></td><td>Bervariasi</td><td>Tinggi</td><td>Tinggi</td><td>Fleksibel</td><td>Jaringan besar</td></tr>
                        <tr><td><strong>Point-to-Point</strong></td><td>Tidak ada</td><td>Rendah (1 link)</td><td>Murah</td><td>Tidak berlaku</td><td>Link antar cabang / titik</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="modul-3" class="learn-card">
            <h3>Modul 3: Topologi Fisik vs. Topologi Logis</h3>
            <div class="table-wrap">
                <table class="learn-table">
                    <thead>
                        <tr>
                            <th>Aspek</th>
                            <th>Topologi Fisik</th>
                            <th>Topologi Logis</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Yang dilihat</strong></td>
                            <td>Tata letak nyata perangkat dan kabel</td>
                            <td>Alur perpindahan data / frame antar perangkat</td>
                        </tr>
                        <tr>
                            <td><strong>Contoh pertanyaan</strong></td>
                            <td>Kabel berjalan ke mana?</td>
                            <td>Bagaimana data/frame berpindah?</td>
                        </tr>
                        <tr>
                            <td><strong>Dapat berbeda?</strong></td>
                            <td colspan="2">Ya. Contoh: Hub (fisik Star, logis Bus), Token Ring (fisik Star, logis Ring), Switch modern (fisik Star, logis Star), Wi-Fi (fisik Star via AP, media udara bersama).</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p style="margin-top:10px;"><strong>Latihan mini:</strong> Ruang lab 20 PC dikabel ke satu switch → Topologi fisik: <strong>Star</strong>, topologi logis: <strong>Star</strong>.</p>
        </section>

        <section id="modul-4" class="learn-card">
            <h3>Modul 4: Memilih Topologi yang Tepat &amp; Redundansi</h3>
            <p><strong>Faktor pertimbangan:</strong> jumlah &amp; pertumbuhan perangkat, anggaran, kebutuhan ketersediaan (uptime), jarak/kondisi gedung, kemampuan perawatan, dan jenis trafik.</p>
            <div class="table-wrap" style="margin-top:10px;">
                <table class="learn-table">
                    <thead>
                        <tr>
                            <th>Skenario</th>
                            <th>Rekomendasi</th>
                            <th>Alasan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td>Rumah (5 perangkat)</td><td>Star (router/AP)</td><td>Murah dan mudah</td></tr>
                        <tr><td>Lab komputer sekolah</td><td>Star</td><td>Mudah diagnosis &amp; kelola</td></tr>
                        <tr><td>Kantor 3 lantai</td><td>Tree (hybrid star)</td><td>Struktur hierarkis</td></tr>
                        <tr><td>Kampus banyak gedung</td><td>Hybrid tree + partial mesh</td><td>Skala besar &amp; redundansi</td></tr>
                        <tr><td>Bank / rumah sakit</td><td>Star/tree dengan redundansi</td><td>Ketersediaan tinggi</td></tr>
                        <tr><td>2 kantor cabang</td><td>Point-to-point (VPN/leased line)</td><td>Sederhana &amp; terarah</td></tr>
                        <tr><td>Backbone ISP</td><td>Partial/full mesh atau ring</td><td>Jalur cadangan</td></tr>
                    </tbody>
                </table>
            </div>
            <p style="margin-top:12px;"><strong>Redundansi:</strong> Tambahkan perangkat/jalur cadangan untuk mengurangi SPOF. Gunakan <strong>STP</strong> untuk mencegah loop pada switch redundan dan protokol routing seperti <strong>OSPF</strong> untuk memilih jalur terbaik.</p>
        </section>

        <section id="modul-5" class="learn-card">
            <h3>Modul 5: Praktik dengan Simulator</h3>
            <p>Selain simulasi di <strong>NetSim</strong>, Anda juga dapat berlatih di <strong>Cisco Packet Tracer</strong> atau <strong>GNS3</strong>.</p>
            <div class="two-col" style="margin-top:10px;">
                <div class="sub-box">
                    <h4>Praktik 1: Topologi Star</h4>
                    <ol>
                        <li>Siapkan 1 switch/pusat dan 4 PC/node.</li>
                        <li>Hubungkan tiap node ke pusat dan uji konektivitas.</li>
                        <li>Putuskan 1 koneksi node: amati node lain tetap terhubung.</li>
                        <li>Matikan/Down pusat: amati dampaknya (SPOF).</li>
                    </ol>
                </div>
                <div class="sub-box">
                    <h4>Praktik 2 &amp; 3: Tree dan Partial Mesh</h4>
                    <ol>
                        <li><strong>Tree:</strong> 1 core ke 2 switch akses; uji putusnya link core ke salah satu switch.</li>
                        <li><strong>Partial Mesh:</strong> 3 router segitiga dengan routing dinamis; uji putusnya 1 link dan pastikan jalur alternatif tetap jalan.</li>
                    </ol>
                </div>
            </div>
        </section>

        <section id="latihan-kuis" class="learn-card">
            <h3>Latihan Soal, Studi Kasus &amp; Kuis Pilihan Ganda</h3>
            <div class="two-col">
                <div class="sub-box">
                    <h4>Latihan Uraian (Poin Utama)</h4>
                    <ol>
                        <li>Jelaskan pengertian topologi jaringan dan 3 faktor yang dipengaruhinya (biaya, kinerja, keandalan, skalabilitas, pemeliharaan).</li>
                        <li>Gambarkan topologi star dengan 5 PC dan tunjukkan switch pusat sebagai titik kegagalan terbesarnya.</li>
                        <li>Hitung link full mesh 8 node: <code>8 x 7 / 2 = 28 link</code>.</li>
                        <li>Bedakan topologi fisik dan logis beserta contoh (misal hub: fisik star, logis bus).</li>
                        <li>Rancang 3 gedung (masing-masing 30 PC): star per gedung + hierarki core/tree + link cadangan.</li>
                        <li>Klinik tanpa henti: tambah switch/link cadangan, aktifkan STP, sediakan UPS &amp; jalur cadangan.</li>
                        <li>Mengapa bus ditinggalkan di LAN modern: 1 kabel SPOF, collision meningkat, sulit melacak gangguan.</li>
                    </ol>
                </div>
                <div class="sub-box">
                    <h4>Studi Kasus: PT Maju Jaya</h4>
                    <p>Kantor pusat 4 lantai (tiap lantai 25 PC) + 2 cabang di kota lain, butuh biaya terkendali, koneksi stabil, dan cabang terhubung ke pusat.</p>
                    <ul>
                        <li><strong>Dalam lantai:</strong> Star (switch akses per lantai).</li>
                        <li><strong>Antar lantai:</strong> Tree dengan core switch dan uplink redundan (STP).</li>
                        <li><strong>Antar kantor:</strong> Point-to-point (VPN/leased line) atau partial mesh untuk keandalan lebih tinggi (keseluruhan: <strong>Hybrid</strong>).</li>
                    </ul>
                </div>
            </div>

            <h4 style="margin-top:18px;">Kuis Cepat 10 Soal Pilihan Ganda</h4>
            <form id="mini-quiz-form">
                <?php
                $mcqs = [
                    1 => ['q' => 'Perangkat pusat pada topologi star biasanya adalah:', 'a' => 'Terminator', 'b' => 'Switch', 'c' => 'Repeater', 'd' => 'Modem'],
                    2 => ['q' => 'Kekurangan utama topologi bus adalah:', 'a' => 'Terlalu banyak kabel', 'b' => 'Kabel utama rusak menjatuhkan seluruh jaringan', 'c' => 'Sangat mahal', 'd' => 'Tidak bisa menambah node'],
                    3 => ['q' => 'Jumlah link pada full mesh dengan 6 node adalah:', 'a' => '6', 'b' => '12', 'c' => '15', 'd' => '30'],
                    4 => ['q' => 'Topologi yang paling andal karena banyak jalur alternatif adalah:', 'a' => 'Bus', 'b' => 'Star', 'c' => 'Mesh', 'd' => 'Point-to-point'],
                    5 => ['q' => 'Topologi tree merupakan gabungan dari:', 'a' => 'Beberapa topologi star bertingkat', 'b' => 'Dua topologi ring', 'c' => 'Bus dan ring saja', 'd' => 'Mesh penuh'],
                    6 => ['q' => 'Jaringan dengan hub: topologi fisik star, topologi logis:', 'a' => 'Ring', 'b' => 'Mesh', 'c' => 'Bus', 'd' => 'Tree'],
                    7 => ['q' => 'Single point of failure berarti:', 'a' => 'Jaringan dengan satu pengguna', 'b' => 'Satu titik yang bila rusak melumpuhkan jaringan', 'c' => 'Satu kabel saja', 'd' => 'Satu protokol saja'],
                    8 => ['q' => 'Topologi yang paling umum dipakai pada LAN kantor modern adalah:', 'a' => 'Bus', 'b' => 'Ring', 'c' => 'Star/tree', 'd' => 'Full mesh'],
                    9 => ['q' => 'Protokol yang mencegah loop pada jaringan switch redundan adalah:', 'a' => 'DHCP', 'b' => 'DNS', 'c' => 'STP', 'd' => 'HTTP'],
                    10 => ['q' => 'Dua kantor yang dihubungkan satu link langsung merupakan topologi:', 'a' => 'Star', 'b' => 'Tree', 'c' => 'Point-to-point', 'd' => 'Hybrid'],
                ];
                foreach ($mcqs as $num => $item): ?>
                    <div class="quiz-q">
                        <strong><?= $num ?>. <?= htmlspecialchars($item['q']) ?></strong>
                        <?php foreach (['a', 'b', 'c', 'd'] as $opt): ?>
                            <label>
                                <input type="radio" name="mq<?= $num ?>" value="<?= $opt ?>">
                                <?= strtoupper($opt) ?>. <?= htmlspecialchars($item[$opt]) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>

                <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:10px;">
                    <button type="button" id="btn-check-mcq" class="btn primary">Periksa Jawaban Kuis</button>
                    <button type="button" id="btn-toggle-key" class="btn secondary">Tampilkan / Sembunyikan Kunci Jawaban</button>
                </div>
            </form>

            <div id="mcq-score-output" class="answer-box hidden"></div>

            <div id="mcq-answer-key" class="answer-box hidden">
                <strong>Kunci Jawaban &amp; Pembahasan (1–10):</strong>
                <ol style="margin:6px 0 0; padding-left:20px;">
                    <li><strong>B</strong> — Switch/titik pusat menghubungkan node.</li>
                    <li><strong>B</strong> — Backbone menjadi satu-satunya jalur utama.</li>
                    <li><strong>C</strong> — <code>6 x 5 / 2 = 15</code> link.</li>
                    <li><strong>C</strong> — Mesh menyediakan jalur redundan.</li>
                    <li><strong>A</strong> — Tree menyusun star secara hierarkis.</li>
                    <li><strong>C</strong> — Hub menyiarkan trafik sehingga logisnya seperti bus.</li>
                    <li><strong>B</strong> — Satu titik kritis yang gagal melumpuhkan layanan.</li>
                    <li><strong>C</strong> — Star dan tree mendominasi LAN modern.</li>
                    <li><strong>C</strong> — STP mencegah loop pada topologi switch redundan.</li>
                    <li><strong>C</strong> — Tautan langsung dua titik.</li>
                </ol>
                <p style="margin:8px 0 0;"><strong>Penilaian mandiri:</strong> PG (10x3=30) + Uraian (7x5=35) + Studi kasus (20) + Praktik (15) = 100. Skor &ge;80 lanjut ke VLAN/subnetting/routing; 60–79 ulangi modul lemah; &lt;60 baca ulang &amp; praktik lagi.</p>
            </div>
        </section>

        <section id="glosarium" class="learn-card">
            <h3>Glosarium</h3>
            <div class="table-wrap">
                <table class="learn-table">
                    <thead>
                        <tr>
                            <th>Istilah</th>
                            <th>Arti</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($glossary as [$term, $meaning]): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($term) ?></strong></td>
                                <td><?= htmlspecialchars($meaning) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <script>
        (function () {
            const keyMap = {
                mq1: 'b', mq2: 'b', mq3: 'c', mq4: 'c', mq5: 'a',
                mq6: 'c', mq7: 'b', mq8: 'c', mq9: 'c', mq10: 'c'
            };

            document.getElementById('btn-check-mcq')?.addEventListener('click', () => {
                let correct = 0;
                const total = Object.keys(keyMap).length;
                Object.keys(keyMap).forEach((name) => {
                    const checked = document.querySelector(`input[name="${name}"]:checked`);
                    if (checked && checked.value === keyMap[name]) {
                        correct++;
                    }
                });
                const nilai = Math.round((correct / total) * 100);
                const out = document.getElementById('mcq-score-output');
                if (out) {
                    out.classList.remove('hidden');
                    out.innerHTML = `<strong>Hasil Kuis:</strong> ${correct}/${total} benar (Nilai: <strong>${nilai}/100</strong>).`;
                }
            });

            document.getElementById('btn-toggle-key')?.addEventListener('click', () => {
                document.getElementById('mcq-answer-key')?.classList.toggle('hidden');
            });
        })();
    </script>
</body>
</html>
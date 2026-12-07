
<?php
session_start();

// ==========================================================
// 1. DAFTAR TARGET OBJEK GAME
// ==========================================================
$daftar_target = [
    'cat'                => 'Kucing',
    'dog'                => 'Anjing',
    'banana'             => 'Pisang',
    'sports car'         => 'Mobil Balap / Mobil',
    'coffee mug'         => 'Cangkir Kopi',
    'laptop'             => 'Laptop / Komputer',
    'acoustic guitar'    => 'Gitar',
    'cellular telephone' => 'Handphone / HP',
    'water bottle'       => 'Botol Minum'
];

// ==========================================================
// 2. LOGIKA ACAK TARGET
// ==========================================================
if (isset($_GET['reset']) || !isset($_SESSION['target_key'])) {
    $random_key = array_rand($daftar_target);

    $_SESSION['target_key'] = $random_key;
    $_SESSION['target_label'] = $daftar_target[$random_key];

    if (isset($_GET['reset'])) {
        header("Location: game.php");
        exit;
    }
}

$smessage = "";
$sstatus = "";

// ==========================================================
// 3. LOGIKA VALIDASI GAME
// ==========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ai_label'])) {
    $detected_label = strtolower(trim($_POST['ai_label']));
    $confidence = isset($_POST['ai_confidence'])
        ? $_POST['ai_confidence']
        : '0';

    if (!empty($detected_label)) {
        $target_key = $_SESSION['target_key'];
        $first_word = explode(' ', $target_key)[0];

        // Cek kecocokan target dengan label prediksi MobileNet
        if (
            strpos($detected_label, $target_key) !== false ||
            strpos($detected_label, $first_word) !== false
        ) {
            $sstatus = "success";

            $smessage = "🎉 BERHASIL! AI mendeteksi '" .
                strtoupper($detected_label) .
                "' dengan keyakinan " .
                $confidence .
                "%!";

            // Acak misi baru setelah berhasil
            $random_key = array_rand($daftar_target);

            $_SESSION['target_key'] = $random_key;
            $_SESSION['target_label'] = $daftar_target[$random_key];

        } else {
            $sstatus = "danger";

            $smessage = "❌ SALAH! Gambar terdeteksi sebagai '" .
                strtoupper($detected_label) .
                "', padahal targetnya adalah '" .
                strtoupper($_SESSION['target_label']) .
                "'. Coba lagi!";
        }

    } else {
        $sstatus = "warning";
        $smessage = "⚠️ AI tidak menemukan objek yang dikenali pada gambar.";
    }
}

// Ambil data target terkini
$target_key = $_SESSION['target_key'];
$target_label = $_SESSION['target_label'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Game AI Vision Multi-Target - PHP & TF.js</title>

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@picocss/pico@1/css/pico.min.css"
    >

    <!-- TensorFlow.js & MobileNet CDN -->
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs"></script>
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow-models/mobilenet"></script>

    <style>
        /* =========================================
           BACKGROUND HALAMAN
        ========================================= */
        html {
        min-height: 100%;
        background:
        radial-gradient(
            circle at 15% 20%,
            rgba(59, 130, 246, 0.45),
            transparent 35%
        ),
        radial-gradient(
            circle at 85% 80%,
            rgba(147, 51, 234, 0.4),
            transparent 40%
        ),
        linear-gradient(
            135deg,
            #020617 0%,
            #172554 35%,
            #312e81 65%,
            #0e7490 100%
        );

        background-attachment: fixed;
}

        body {
        padding: 20px;
        max-width: 650px;
        margin: auto;
        min-height: 100vh;
        background: transparent;
        color: #f1f5f9;
}

        /* =========================================
           CONTAINER UTAMA - GRADIENT
        ========================================= */
        main.container {
            background: linear-gradient(
                145deg,
                #1e293b 0%,
                #263449 50%,
                #334155 100%
            );

            padding: 25px;
            border-radius: 12px;

            border: 1px solid rgba(148, 163, 184, 0.15);

            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        /* =========================================
           KOTAK MISI
        ========================================= */
        .target-box {
            background: #1a2332;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 20px;
            border-top: 4px solid #3b82f6;
        }

        /* =========================================
           PREVIEW GAMBAR
        ========================================= */
        #preview {
            max-height: 250px;
            display: none;
            margin: 15px auto;
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
        }

        /* =========================================
           HASIL EVALUASI
        ========================================= */
        .result-card {
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            text-align: center;
        }

        .success {
            background-color: #14532d;
            color: #f0fdf4;
            border: 1px solid #22c55e;
        }

        .danger {
            background-color: #7f1d1d;
            color: #fef2f2;
            border: 1px solid #ef4444;
        }

        .warning {
            background-color: #713f12;
            color: #fefce8;
            border: 1px solid #eab308;
        }

        /* =========================================
           STATUS LOADING
        ========================================= */
        #loading_status {
            font-weight: bold;
            color: #eab308;
            display: block;
            text-align: center;
            margin: 10px 0;
        }

        /* =========================================
           TOMBOL GANTI MISI
        ========================================= */
        .btn-reset {
            background-color: #374151;
            border: none;
            padding: 6px 12px;
            font-size: 0.85em;
            width: auto;
            margin-top: 10px;
            display: inline-block;
            text-decoration: none;
            border-radius: 4px;
        }

        .btn-reset:hover {
            background-color: #4b5563;
        }

        /* =========================================
           LABEL TARGET
        ========================================= */
        .badge-target {
            font-size: 1.6em;
            font-weight: bold;
            color: #60a5fa;
            margin-bottom: 5px;
        }
    </style>
</head>

<body>

    <main class="container">

        <h2>Game Vision AI Multi-Target</h2>

        <p>
            <small>
                Praktikum Minggu ke-5: client-side AI + PHP State Management
            </small>
        </p>

        <!-- =====================================
             MISI GAME
        ====================================== -->
        <div class="target-box">

            <h3 style="margin-bottom: 5px;">
                Misi Saat Ini:
            </h3>

            <p class="badge-target">
                <?php echo strtoupper($target_label); ?>
            </p>

            <p>
                <small>
                    Keyword AI:
                    <code><?php echo $target_key; ?></code>
                </small>
            </p>

            <a href="game.php?reset=1" class="btn-reset">
                🔄 Ganti Misi Acak
            </a>

        </div>

        <!-- =====================================
             FORM UPLOAD GAMBAR
        ====================================== -->
        <form id="game_form" action="" method="POST">

            <label for="image_input">
                Unggah Foto Objek Target:
            </label>

            <input
                type="file"
                id="image_input"
                accept="image/*"
                onchange="processImage(event)"
                required
            >

            <img
                id="preview"
                src="#"
                alt="Preview Gambar"
            >

            <p id="loading_status">
                ⏳ Memuat model MobileNet AI...
            </p>

            <input
                type="hidden"
                name="ai_label"
                id="ai_label"
            >

            <input
                type="hidden"
                name="ai_confidence"
                id="ai_confidence"
            >

            <button
                type="submit"
                id="submit_btn"
                disabled
            >
                Periksa dengan AI
            </button>

        </form>

        <!-- =====================================
             HASIL EVALUASI
        ====================================== -->
        <?php if (!empty($smessage)): ?>

            <div class="result-card <?php echo $sstatus; ?>">

                <h4>Hasil Evaluasi</h4>

                <p>
                    <?php echo $smessage; ?>
                </p>

            </div>

        <?php endif; ?>

    </main>

    <!-- =========================================
         JAVASCRIPT MOBILE NET
    ========================================== -->
    <script>
        let model = null;

        const loading = document.getElementById('loading_status');
        const submitBtn = document.getElementById('submit_btn');

        // Memuat model MobileNet
        async function loadModel() {
            try {
                model = await mobilenet.load();

                loading.textContent =
                    "✅ Model AI MobileNet Siap! Silakan pilih foto.";

                loading.style.color = "#4ade80";

                console.log("Model AI MobileNet Siap!");

            } catch (err) {
                loading.textContent =
                    "❌ Gagal mengunduh model AI MobileNet. Pastikan komputer terhubung ke internet.";

                loading.style.color = "#f87171";

                console.error(err);
            }
        }

        loadModel();

        // Memproses gambar yang diunggah
        async function processImage(event) {
            const file = event.target.files[0];

            if (!file) return;

            const preview = document.getElementById('preview');

            if (!model) {
                alert(
                    "Model AI masih diunduh dari internet, mohon tunggu sebentar..."
                );

                return;
            }

            loading.style.display = 'block';
            loading.style.color = '#eab308';

            loading.textContent =
                '🔍 AI sedang membaca dan mengklasifikasikan gambar...';

            submitBtn.disabled = true;

            preview.onload = async () => {
                try {
                    const predictions = await model.classify(preview);

                    loading.style.display = 'none';

                    if (predictions.length > 0) {
                        const topPrediction = predictions[0];

                        const cleanLabel =
                            topPrediction.className.split(',')[0].trim();

                        const confidence =
                            Math.round(topPrediction.probability * 100);

                        document.getElementById('ai_label').value =
                            topPrediction.className;

                        document.getElementById('ai_confidence').value =
                            confidence;

                        submitBtn.disabled = false;

                        submitBtn.textContent =
                            `Periksa dengan AI (Terdeteksi: ${cleanLabel} - ${confidence}%)`;

                    } else {
                        loading.textContent =
                            'Objek tidak dapat dikenali oleh model.';

                        loading.style.display = 'block';
                    }

                } catch (e) {
                    loading.textContent =
                        'Gagal memproses gambar.';

                    loading.style.display = 'block';

                    console.error(e);
                }
            };

            preview.src = URL.createObjectURL(file);
            preview.style.display = 'block';
        }
    </script>

</body>
</html>


<?php
session_start();
require_once "../config/database.php";

// 1. Validasi login customer
if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "customer"
) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];
$orderId = isset($_GET["order_id"]) ? (int) $_GET["order_id"] : 0;

$error = "";
$success = "";

if ($orderId <= 0) {
    header("Location: pesanan.php");
    exit;
}

// Token keamanan form
if (empty($_SESSION["csrf_payment"])) {
    $_SESSION["csrf_payment"] = bin2hex(random_bytes(32));
}

// 2. Ambil pesanan dan pembayaran milik customer
function ambilPesanan($conn, $orderId, $userId) {
    $sql = "
        SELECT
            o.order_id,
            o.order_code,
            o.grand_total,
            o.payment_status AS order_payment_status,
            p.payment_id,
            p.amount,
            p.payment_type,
            p.payment_method,
            p.payment_status,
            p.proof_image
        FROM orders o
        INNER JOIN payments p
            ON p.payment_id = (
                SELECT MAX(p2.payment_id)
                FROM payments p2
                WHERE p2.order_id = o.order_id
            )
        WHERE o.order_id = ?
          AND o.user_id = ?
        LIMIT 1
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        die("Query gagal: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "ii", $orderId, $userId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return $data;
}

$pesanan = ambilPesanan($conn, $orderId, $userId);

if (!$pesanan) {
    header("Location: pesanan.php");
    exit;
}

// 3. Proses upload bukti pembayaran
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["upload_bukti"])
) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals(
            $_SESSION["csrf_payment"],
            $_POST["csrf_token"]
        )
    ) {
        $error = "Permintaan tidak valid. Silakan muat ulang halaman.";
    } elseif ($pesanan["payment_status"] === "verified") {
        $error = "Pembayaran ini sudah berhasil diverifikasi.";
    } elseif (
        !isset($_FILES["bukti_pembayaran"]) ||
        $_FILES["bukti_pembayaran"]["error"] !== UPLOAD_ERR_OK
    ) {
        $error = "Pilih file bukti pembayaran terlebih dahulu.";
    } elseif (
        $_FILES["bukti_pembayaran"]["size"] > 5 * 1024 * 1024
    ) {
        $error = "Ukuran file maksimal 5 MB.";
    } else {

        $tmpFile = $_FILES["bukti_pembayaran"]["tmp_name"];

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $tmpFile);
        finfo_close($finfo);

        $allowedTypes = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp"
        ];

        if (!isset($allowedTypes[$mime])) {
            $error = "Format bukti harus JPG, PNG, atau WEBP.";
        } else {

            $uploadDir = __DIR__ . "/../uploads/bukti-pembayaran/";

            if (
                !is_dir($uploadDir) &&
                !mkdir($uploadDir, 0775, true)
            ) {
                $error = "Folder upload gagal dibuat.";
            } else {

                $fileName = "bukti_" . $orderId . "_" .
                    bin2hex(random_bytes(8)) . "." .
                    $allowedTypes[$mime];

                $destination = $uploadDir . $fileName;

                if (move_uploaded_file($tmpFile, $destination)) {

                    $update = mysqli_prepare($conn, "
                        UPDATE payments
                        SET
                            proof_image = ?,
                            payment_status = 'pending'
                        WHERE payment_id = ?
                          AND order_id = ?
                          AND payment_status != 'verified'
                    ");

                    mysqli_stmt_bind_param(
                        $update,
                        "sii",
                        $fileName,
                        $pesanan["payment_id"],
                        $orderId
                    );

                    if (mysqli_stmt_execute($update)) {

                        $affected = mysqli_stmt_affected_rows($update);
                        mysqli_stmt_close($update);

                        if ($affected > 0) {
                            header(
                                "Location: pembayaran.php?order_id=" .
                                $orderId . "&uploaded=1"
                            );
                            exit;
                        }

                        unlink($destination);
                        $error = "Pembayaran tidak dapat diperbarui.";
                    } else {

                        mysqli_stmt_close($update);
                        unlink($destination);

                        $error = "Bukti gagal disimpan ke database.";
                    }

                } else {
                    $error = "File gagal diunggah. Coba lagi.";
                }
            }
        }
    }
}

// 4. Ambil ulang data terbaru
$pesanan = ambilPesanan($conn, $orderId, $userId);

if (!$pesanan) {
    header("Location: pesanan.php");
    exit;
}

if (isset($_GET["uploaded"])) {
    $success = "Bukti pembayaran berhasil diunggah dan sedang menunggu verifikasi admin.";
}

$status = $pesanan["payment_status"];
$adaBukti = !empty($pesanan["proof_image"]);
$metode = strtolower($pesanan["payment_method"] ?? "");

// 5. Format rupiah
function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pembayaran Pesanan</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .payment-container {
            width: 84%;
            max-width: 800px;
            margin: 40px auto;
        }

        .payment-card {
            background: white;
            padding: 25px;
            margin-bottom: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,.07);
        }

        .payment-card h2,
        .payment-card h3 {
            color: #8b4513;
            margin-bottom: 14px;
        }

        .payment-card p {
            margin: 9px 0;
            color: #75685c;
        }

        .payment-total {
            color: #d97706;
            font-size: 28px;
            font-weight: bold;
            margin: 10px 0;
        }

        .payment-card input[type=file] {
            display: block;
            width: 100%;
            margin: 15px 0;
        }

        .submit-button {
            display: inline-block;
            padding: 12px 20px;
            border: 0;
            border-radius: 7px;
            background: #d97706;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        .submit-button:hover {
            background: #b45309;
        }

        .message {
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 15px;
        }

        .error {
            background: #fee2e2;
            color: #b91c1c;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .pending {
            color: #d97706 !important;
            font-weight: bold;
        }

        .verified {
            color: #15803d !important;
            font-weight: bold;
        }

        .proof-image {
            display: block;
            max-width: 100%;
            max-height: 350px;
            margin-top: 15px;
            border-radius: 8px;
        }

        .payment-instruction {
            background: #fff4e5;
            border-left: 4px solid #d97706;
            padding: 18px;
            border-radius: 8px;
        }

        .back-link {
            display: inline-block;
            margin-top: 10px;
            color: #8b4513;
            font-weight: bold;
        }

        @media(max-width:600px) {
            .payment-container {
                width: 90%;
                margin: 25px auto;
            }

            .payment-card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">
    <div class="logo">PO Makanan</div>

    <div class="nav-links">
        <a href="dashboard.php">Beranda</a>
        <a href="katalog.php">Katalog</a>
        <a href="keranjang.php">Keranjang</a>
        <a href="pesanan.php">Pesanan Saya</a>
        <a href="logout.php" class="login-btn">Logout</a>
    </div>
</nav>

<main class="payment-container">

    <div class="payment-card">

        <h2>Detail Pembayaran</h2>

        <p>
            Kode pesanan:
            <strong>
                <?= htmlspecialchars($pesanan["order_code"]) ?>
            </strong>
        </p>

        <p>
            Total pesanan:
            <strong>
                <?= rupiah($pesanan["grand_total"]) ?>
            </strong>
        </p>

        <p>
            Jenis pembayaran:
            <?= htmlspecialchars(strtoupper($pesanan["payment_type"])) ?>
        </p>

        <p>
            Metode pembayaran:
            <?= htmlspecialchars($pesanan["payment_method"]) ?>
        </p>

        <p>Jumlah yang harus dibayar:</p>

        <div class="payment-total">
            <?= rupiah($pesanan["amount"]) ?>
        </div>

    </div>

    <?php if ($error !== ""): ?>
        <div class="message error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ""): ?>
        <div class="message success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <div class="payment-card">

        <?php if ($status === "verified"): ?>

            <h3 class="verified">Pembayaran Berhasil</h3>

            <p>
                Bukti pembayaran sudah diverifikasi oleh admin.
            </p>

            <?php if ($adaBukti): ?>
                <p>Bukti pembayaran:</p>

                <img
                    class="proof-image"
                    src="../uploads/bukti-pembayaran/<?= rawurlencode(basename($pesanan["proof_image"])) ?>"
                    alt="Bukti pembayaran"
                >
            <?php endif; ?>

        <?php elseif ($status === "pending" && $adaBukti): ?>

            <h3 class="pending">Menunggu Verifikasi</h3>

            <p>
                Bukti pembayaran sudah diterima.
                Silakan tunggu admin memeriksa pembayaranmu.
            </p>

            <p>Bukti yang sudah diunggah:</p>

            <img
                class="proof-image"
                src="../uploads/bukti-pembayaran/<?= rawurlencode(basename($pesanan["proof_image"])) ?>"
                alt="Bukti pembayaran"
            >

        <?php else: ?>

            <h3>Instruksi Pembayaran</h3>

            <div class="payment-instruction">

                <?php if (strpos($metode, "transfer") !== false): ?>

                    <p>
                        Silakan transfer sesuai jumlah tagihan
                        ke rekening resmi pengelola PO.
                    </p>

                    <p>
                        Nomor rekening dan nama pemilik rekening
                        harus mengikuti informasi resmi pengelola.
                    </p>

                <?php else: ?>

                    <p>
                        Silakan lakukan pembayaran melalui
                        e-wallet sesuai jumlah tagihan.
                    </p>

                    <p>
                        Nomor akun e-wallet harus mengikuti
                        informasi resmi pengelola.
                    </p>

                <?php endif; ?>

            </div>

            <?php if ($status === "rejected"): ?>
                <p class="error">
                    Bukti sebelumnya ditolak.
                    Silakan unggah bukti pembayaran yang benar.
                </p>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION["csrf_payment"]) ?>"
                >

                <label for="bukti_pembayaran">
                    <strong>Upload bukti pembayaran</strong>
                </label>

                <input
                    type="file"
                    id="bukti_pembayaran"
                    name="bukti_pembayaran"
                    accept=".jpg,.jpeg,.png,.webp"
                    required
                >

                <button
                    type="submit"
                    name="upload_bukti"
                    class="submit-button"
                >
                    Kirim Bukti Pembayaran
                </button>

            </form>

        <?php endif; ?>

    </div>

    <a href="pesanan.php" class="back-link">
        ← Kembali ke Pesanan Saya
    </a>

</main>

</body>
</html>

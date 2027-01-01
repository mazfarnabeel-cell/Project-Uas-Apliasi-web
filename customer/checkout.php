
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];
$error = "";

// ==================================================
// PROSES UPLOAD BUKTI PEMBAYARAN
// ==================================================

if (
    isset($_POST['upload_bukti']) &&
    isset($_SESSION['pesanan_berhasil'])
) {
    $orderId = (int) $_SESSION['pesanan_berhasil']['order_id'];

    if (
        !isset($_FILES['bukti_pembayaran']) ||
        $_FILES['bukti_pembayaran']['error'] !== UPLOAD_ERR_OK
    ) {
        $_SESSION['pesan_upload'] = "Pilih gambar bukti pembayaran terlebih dahulu.";
        header("Location: checkout.php?berhasil=1");
        exit;
    }

    $file = $_FILES['bukti_pembayaran'];

    if ($file['size'] > 5 * 1024 * 1024) {
        $_SESSION['pesan_upload'] = "Ukuran gambar maksimal 5 MB.";
        header("Location: checkout.php?berhasil=1");
        exit;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($allowed[$mime])) {
        $_SESSION['pesan_upload'] = "Format bukti harus JPG, PNG, atau WEBP.";
        header("Location: checkout.php?berhasil=1");
        exit;
    }

    $folder = "../uploads/bukti-pembayaran/";

    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }

    $namaFile = "bukti_" . $orderId . "_" . bin2hex(random_bytes(8)) . "." . $allowed[$mime];
    $tujuan = $folder . $namaFile;

    if (move_uploaded_file($file['tmp_name'], $tujuan)) {

        $pathDatabase = "uploads/bukti-pembayaran/" . $namaFile;

        $stmtUpload = mysqli_prepare($conn, "
            UPDATE payments
            SET proof_image = ?
            WHERE order_id = ?
            AND payment_status = 'pending'
            ORDER BY payment_id DESC
            LIMIT 1
        ");

        mysqli_stmt_bind_param(
            $stmtUpload,
            "si",
            $pathDatabase,
            $orderId
        );

        if (mysqli_stmt_execute($stmtUpload)) {
            $_SESSION['pesan_upload'] = "Bukti pembayaran berhasil diunggah. Menunggu verifikasi admin.";
        } else {
            $_SESSION['pesan_upload'] = "Gagal menyimpan bukti pembayaran.";
            if (file_exists($tujuan)) {
                unlink($tujuan);
            }
        }

        mysqli_stmt_close($stmtUpload);

    } else {
        $_SESSION['pesan_upload'] = "Gagal mengunggah gambar.";
    }

    header("Location: checkout.php?berhasil=1");
    exit;
}

// ==================================================
// HALAMAN PEMBAYARAN SETELAH PESANAN DIBUAT
// ==================================================

if (isset($_GET['berhasil']) && isset($_SESSION['pesanan_berhasil'])) {

    $hasil = $_SESSION['pesanan_berhasil'];

    $pesanUpload = $_SESSION['pesan_upload'] ?? "";
    unset($_SESSION['pesan_upload']);

    $orderId = (int) $hasil['order_id'];

    $stmtCek = mysqli_prepare($conn, "
        SELECT proof_image, payment_status
        FROM payments
        WHERE order_id = ?
        ORDER BY payment_id DESC
        LIMIT 1
    ");

    mysqli_stmt_bind_param($stmtCek, "i", $orderId);
    mysqli_stmt_execute($stmtCek);

    $resultCek = mysqli_stmt_get_result($stmtCek);
    $dataPembayaran = mysqli_fetch_assoc($resultCek);

    mysqli_stmt_close($stmtCek);

    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Pembayaran Pesanan</title>
        <link rel="stylesheet" href="../assets/css/style.css">

        <style>
            body {
                background: #f5f5f5;
                font-family: Arial, sans-serif;
                color: #333;
            }

            .payment-container {
                max-width: 760px;
                margin: 35px auto;
                padding: 20px;
            }

            .payment-card {
                background: white;
                padding: 25px;
                margin-bottom: 18px;
                border-radius: 10px;
                box-shadow: 0 2px 8px rgba(0,0,0,.06);
            }

            .success-title {
                color: #16a34a;
                text-align: center;
                font-size: 24px;
            }

            .payment-total {
                font-size: 30px;
                font-weight: bold;
                color: #ee4d2d;
                margin: 10px 0;
            }

            .payment-row {
                display: flex;
                justify-content: space-between;
                gap: 15px;
                padding: 12px 0;
                border-bottom: 1px solid #eee;
            }

            .payment-instruction {
                background: #fff7ed;
                padding: 16px;
                border-radius: 8px;
                line-height: 1.7;
            }

            .upload-input {
                width: 100%;
                margin: 15px 0;
            }

            .main-button {
                display: block;
                width: 100%;
                border: none;
                background: #ee4d2d;
                color: white;
                padding: 14px;
                border-radius: 7px;
                font-size: 16px;
                cursor: pointer;
                text-align: center;
                text-decoration: none;
                box-sizing: border-box;
            }

            .main-button:hover {
                background: #d94324;
            }

            .status-pending {
                color: #d97706;
                font-weight: bold;
            }

            @media(max-width: 600px) {
                .payment-container {
                    margin: 10px auto;
                    padding: 12px;
                }

                .payment-card {
                    padding: 18px;
                }
            }
        </style>
    </head>

    <body>

    <div class="payment-container">

        <div class="payment-card">
            <h2 class="success-title">✓ Pesanan Berhasil Dibuat!</h2>

            <p style="text-align:center;">
                Terima kasih sudah melakukan pemesanan.
                Silakan lanjutkan pembayaran.
            </p>
        </div>

        <div class="payment-card">

            <h3>Informasi Pesanan</h3>

            <div class="payment-row">
                <span>Kode Pesanan</span>
                <strong><?= htmlspecialchars($hasil['order_code']) ?></strong>
            </div>

            <div class="payment-row">
                <span>Total Pesanan</span>
                <strong>Rp <?= number_format($hasil['total'], 0, ',', '.') ?></strong>
            </div>

            <div class="payment-row">
                <span>Jenis Pembayaran</span>
                <strong><?= htmlspecialchars($hasil['payment_type']) ?></strong>
            </div>

            <div class="payment-row">
                <span>Metode Pembayaran</span>
                <strong><?= htmlspecialchars($hasil['payment_method']) ?></strong>
            </div>

            <div class="payment-row">
                <span>Pengiriman</span>
                <strong><?= htmlspecialchars($hasil['delivery_method']) ?></strong>
            </div>

        </div>

        <div class="payment-card">

            <h3>Rincian Pembayaran</h3>

            <p>Total yang harus dibayar:</p>

            <div class="payment-total">
                Rp <?= number_format($hasil['payment_amount'], 0, ',', '.') ?>
            </div>

            <p class="status-pending">
                Status: Menunggu pembayaran
            </p>

        </div>

        <div class="payment-card">

            <h3>Instruksi Pembayaran</h3>

            <div class="payment-instruction">

                <?php if ($hasil['payment_method'] === 'Transfer Bank'): ?>

                    <strong>Transfer Bank</strong>

                    <p>
                        Silakan transfer ke rekening resmi penjual.
                    </p>

                    <p>
                        Nama bank, nomor rekening, dan nama pemilik
                        rekening akan ditampilkan setelah data rekening
                        resmi dimasukkan oleh admin.
                    </p>

                <?php elseif ($hasil['payment_method'] === 'E-Wallet'): ?>

                    <strong>Pembayaran E-Wallet</strong>

                    <p>
                        Silakan lakukan pembayaran melalui akun
                        E-Wallet resmi penjual.
                    </p>

                    <p>
                        Nomor akun dan nama pemilik akan ditampilkan
                        setelah data resmi dimasukkan oleh admin.
                    </p>

                <?php endif; ?>

                <p>
                    Pastikan nominal transfer sesuai dengan tagihan:
                    <strong>
                        Rp <?= number_format($hasil['payment_amount'], 0, ',', '.') ?>
                    </strong>
                </p>

            </div>

        </div>

        <div class="payment-card">

            <h3>Upload Bukti Pembayaran</h3>

            <?php if ($pesanUpload !== ''): ?>
                <p style="color:green;">
                    <?= htmlspecialchars($pesanUpload) ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($dataPembayaran['proof_image'])): ?>

                <p style="color:green;">
                    Bukti pembayaran sudah diunggah.
                </p>

                <img
                    src="../<?= htmlspecialchars($dataPembayaran['proof_image']) ?>"
                    alt="Bukti pembayaran"
                    style="max-width:100%;max-height:300px;border-radius:8px;"
                >

                <p class="status-pending">
                    Menunggu verifikasi admin.
                </p>

            <?php else: ?>

                <p>
                    Unggah foto atau screenshot bukti pembayaran.
                    Format JPG, PNG, atau WEBP. Maksimal 5 MB.
                </p>

                <form method="POST" enctype="multipart/form-data">

                    <input
                        type="file"
                        name="bukti_pembayaran"
                        accept="image/jpeg,image/png,image/webp"
                        class="upload-input"
                        required
                    >

                    <button
                        type="submit"
                        name="upload_bukti"
                        class="main-button"
                    >
                        Unggah Bukti Pembayaran
                    </button>

                </form>

            <?php endif; ?>

        </div>

        <a href="katalog.php" class="main-button">
            Kembali ke Katalog
        </a>

    </div>

    </body>
    </html>

    <?php
    exit;
}

// ==================================================
// HALAMAN CHECKOUT
// ==================================================

if (empty($_SESSION['keranjang'])) {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Keranjang Kosong</title>
    </head>
    <body>
        <h2>Keranjang masih kosong</h2>
        <p>Yuk, pilih makanan favoritmu!</p>
        <a href="katalog.php">Lihat Katalog</a>
    </body>
    </html>
    <?php
    exit;
}

// Ambil periode PO
$queryPO = mysqli_query($conn, "
    SELECT *
    FROM po_periods
    WHERE status = 'open'
    AND start_date <= CURDATE()
    AND CURDATE() <= DATE_SUB(delivery_date, INTERVAL cutoff_days DAY)
    ORDER BY delivery_date ASC
    LIMIT 1
");

$po = mysqli_fetch_assoc($queryPO);

if (!$po) {
    die("Maaf, saat ini tidak ada periode PO yang tersedia.");
}

$poId = (int) $po['po_id'];
$total = 0;
$items = [];

// Ambil data produk
foreach ($_SESSION['keranjang'] as $key => $jumlah) {

    $bagian = explode("_", $key);

    $foodId = (int) $bagian[0];
    $ukuran = $bagian[1] ?? 'normal';
    $jumlah = (int) $jumlah;

    if (
        $jumlah <= 0 ||
        !in_array($ukuran, ['normal', 'small'], true)
    ) {
        continue;
    }

    $stmtFood = mysqli_prepare($conn, "
        SELECT food_id, food_name, price_non_app, app_discount, small_price
        FROM foods
        WHERE food_id = ?
    ");

    mysqli_stmt_bind_param($stmtFood, "i", $foodId);
    mysqli_stmt_execute($stmtFood);

    $resultFood = mysqli_stmt_get_result($stmtFood);
    $food = mysqli_fetch_assoc($resultFood);

    mysqli_stmt_close($stmtFood);

    if (!$food) {
        continue;
    }

    if ($ukuran === 'small') {
        $harga = (float) $food['small_price'];
    } else {
        $harga = (float) $food['price_non_app']
               - (float) $food['app_discount'];
    }

    $subtotal = $harga * $jumlah;
    $total += $subtotal;

    $items[] = [
        'food_id' => $foodId,
        'food_name' => $food['food_name'],
        'size' => $ukuran,
        'quantity' => $jumlah,
        'unit_price' => $harga,
        'subtotal' => $subtotal
    ];
}

if (empty($items)) {
    die("Tidak ada produk valid di keranjang.");
}

$dpMinimal = ceil($total * 0.5);

// ==================================================
// PROSES BUAT PESANAN
// ==================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $paymentMethod = $_POST['payment_method'] ?? '';
    $paymentType = $_POST['payment_type'] ?? '';
    $deliveryMethod = $_POST['delivery_method'] ?? '';
    $alamat = trim($_POST['alamat'] ?? '');

    if (!in_array($paymentMethod, ['Transfer Bank', 'E-Wallet'], true)) {
        $error = "Pilih metode pembayaran yang benar.";
    } elseif (!in_array($paymentType, ['dp', 'full'], true)) {
        $error = "Pilih jenis pembayaran yang benar.";
    } elseif (!in_array($deliveryMethod, ['pickup', 'delivery'], true)) {
        $error = "Pilih metode pengiriman yang benar.";
    } elseif ($deliveryMethod === 'delivery' && $alamat === '') {
        $error = "Alamat pengiriman wajib diisi.";
    }

    if ($error === '') {

        $shippingFee = 0;
        $grandTotal = $total + $shippingFee;

        $paymentAmount = ($paymentType === 'dp')
            ? ceil($grandTotal * 0.5)
            : $grandTotal;

        $orderCode = 'PO-' . date('YmdHis') . '-' . $userId;

        mysqli_begin_transaction($conn);

        try {

            // Simpan orders
            $sqlOrder = "
                INSERT INTO orders (
                    user_id, po_id, order_code, order_type,
                    subtotal, shipping_fee, grand_total,
                    payment_status, payment_method, payment_amount,
                    order_status, delivery_address, delivery_method
                ) VALUES (
                    ?, ?, ?, 'regular', ?, ?, ?,
                    'unpaid', ?, ?, 'pending', ?, ?
                )
            ";

            $stmt = mysqli_prepare($conn, $sqlOrder);

            if (!$stmt) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                "iisdddsdss",
                $userId,
                $poId,
                $orderCode,
                $total,
                $shippingFee,
                $grandTotal,
                $paymentMethod,
                $paymentAmount,
                $alamat,
                $deliveryMethod
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            $orderId = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            // Simpan order_details
            $sqlDetail = "
                INSERT INTO order_details (
                    order_id, food_id, quantity,
                    size, unit_price, subtotal
                ) VALUES (?, ?, ?, ?, ?, ?)
            ";

            $stmtDetail = mysqli_prepare($conn, $sqlDetail);

            if (!$stmtDetail) {
                throw new Exception(mysqli_error($conn));
            }

            foreach ($items as $item) {

                $foodId = $item['food_id'];
                $quantity = $item['quantity'];
                $size = $item['size'];
                $unitPrice = $item['unit_price'];
                $itemSubtotal = $item['subtotal'];

                mysqli_stmt_bind_param(
                    $stmtDetail,
                    "iiisdd",
                    $orderId,
                    $foodId,
                    $quantity,
                    $size,
                    $unitPrice,
                    $itemSubtotal
                );

                if (!mysqli_stmt_execute($stmtDetail)) {
                    throw new Exception(mysqli_stmt_error($stmtDetail));
                }
            }

            mysqli_stmt_close($stmtDetail);

            // Simpan payments
            $sqlPayment = "
                INSERT INTO payments (
                    order_id, amount, payment_type,
                    payment_method, payment_status
                ) VALUES (?, ?, ?, ?, 'pending')
            ";

            $stmtPayment = mysqli_prepare($conn, $sqlPayment);

            if (!$stmtPayment) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmtPayment,
                "idss",
                $orderId,
                $paymentAmount,
                $paymentType,
                $paymentMethod
            );

            if (!mysqli_stmt_execute($stmtPayment)) {
                throw new Exception(mysqli_stmt_error($stmtPayment));
            }

            mysqli_stmt_close($stmtPayment);

            mysqli_commit($conn);

            // Kosongkan keranjang
            unset($_SESSION['keranjang']);

            // Simpan data untuk halaman pembayaran
            $_SESSION['pesanan_berhasil'] = [
                'order_id' => $orderId,
                'order_code' => $orderCode,
                'total' => $grandTotal,
                'payment_type' => $paymentType === 'dp'
                    ? 'DP 50%'
                    : 'Lunas 100%',
                'payment_method' => $paymentMethod,
                'payment_amount' => $paymentAmount,
                'delivery_method' => $deliveryMethod === 'pickup'
                    ? 'Ambil Sendiri'
                    : 'Delivery'
            ];

            header("Location: checkout.php?berhasil=1");
            exit;

        } catch (Exception $e) {

            mysqli_rollback($conn);
            $error = "Pesanan gagal dibuat: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Pesanan</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
            background: #f5f5f5;
            font-family: Arial, sans-serif;
            color: #333;
        }

        .checkout-container {
            max-width: 850px;
            margin: 30px auto;
            padding: 15px;
        }

        .checkout-card {
            background: white;
            padding: 22px;
            margin-bottom: 18px;
            border-radius: 9px;
            box-shadow: 0 2px 7px rgba(0,0,0,.05);
        }

        .checkout-card h2 {
            margin-top: 0;
            font-size: 19px;
        }

        .product-item {
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        .product-item:last-child {
            border-bottom: none;
        }

        .price {
            color: #ee4d2d;
            font-weight: bold;
        }

        .checkout-card select,
        .checkout-card textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin-top: 8px;
            box-sizing: border-box;
        }

        .checkout-card label {
            display: block;
            margin: 12px 0;
        }

        .checkout-card input[type="radio"] {
            margin-right: 8px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
        }

        .submit-button {
            width: 100%;
            background: #ee4d2d;
            color: white;
            border: none;
            padding: 15px;
            font-size: 16px;
            font-weight: bold;
            border-radius: 7px;
            cursor: pointer;
        }

        .submit-button:hover {
            background: #d94324;
        }

        .error-message {
            background: #fee2e2;
            color: #b91c1c;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        @media(max-width:600px) {
            .checkout-container {
                margin: 10px auto;
                padding: 10px;
            }

            .checkout-card {
                padding: 17px;
            }
        }
    </style>
</head>

<body>

<div class="checkout-container">

    <h1>Checkout Pesanan</h1>

    <div class="checkout-card">

        <h2>Informasi Periode PO</h2>

        <h3><?= htmlspecialchars($po['po_name']) ?></h3>

        <p>
            Tanggal pengiriman:
            <strong>
                <?= date('d-m-Y', strtotime($po['delivery_date'])) ?>
            </strong>
        </p>

        <p>
            Batas pemesanan:
            <strong>
                <?= date(
                    'd-m-Y',
                    strtotime($po['delivery_date'] . ' -' . $po['cutoff_days'] . ' days')
                ) ?>
            </strong>
        </p>

    </div>

    <div class="checkout-card">

        <h2>Ringkasan Pesanan</h2>

        <?php foreach ($items as $item): ?>

            <div class="product-item">

                <h3><?= htmlspecialchars($item['food_name']) ?></h3>

                <p>
                    Ukuran:
                    <?= htmlspecialchars(ucfirst($item['size'])) ?>
                </p>

                <p>Jumlah: <?= $item['quantity'] ?></p>

                <p class="price">
                    Subtotal:
                    Rp <?= number_format($item['subtotal'], 0, ',', '.') ?>
                </p>

            </div>

        <?php endforeach; ?>

        <div class="total-row">
            <strong>Total</strong>
            <strong class="price">
                Rp <?= number_format($total, 0, ',', '.') ?>
            </strong>
        </div>

        <div class="total-row">
            <span>DP minimal 50%</span>
            <strong>
                Rp <?= number_format($dpMinimal, 0, ',', '.') ?>
            </strong>
        </div>

    </div>

    <?php if ($error !== ''): ?>
        <div class="error-message">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="checkout-card">

            <h2>Metode Pembayaran</h2>

            <label>Pilih metode pembayaran</label>

            <select name="payment_method" required>
                <option value="">-- Pilih Pembayaran --</option>
                <option value="Transfer Bank">Transfer Bank</option>
                <option value="E-Wallet">E-Wallet</option>
            </select>

            <br><br>

            <label>Pilih jenis pembayaran</label>

            <select name="payment_type" required>
                <option value="">-- Pilih Jenis Pembayaran --</option>

                <option value="dp">
                    DP minimal 50% - Rp <?= number_format($dpMinimal, 0, ',', '.') ?>
                </option>

                <option value="full">
                    Bayar Lunas 100% - Rp <?= number_format($total, 0, ',', '.') ?>
                </option>
            </select>

        </div>

        <div class="checkout-card">

            <h2>Opsi Pengiriman</h2>

            <label>
                <input type="radio" name="delivery_method" value="pickup" required>
                Ambil Sendiri (Pickup)
            </label>

            <label>
                <input type="radio" name="delivery_method" value="delivery" required>
                Delivery (Pesanan Diantar)
            </label>

            <label>Alamat Pengiriman (Isi jika memilih Delivery)</label>

            <textarea
                name="alamat"
                rows="4"
                placeholder="Masukkan alamat lengkap jika memilih delivery..."
            ></textarea>

            <p>
                Ongkos kirim sementara Rp0 dan akan disesuaikan
                dengan kebijakan pengiriman.
            </p>

        </div>

        <div class="checkout-card">

            <h2>Konfirmasi Pesanan</h2>

            <p>
                Pastikan produk, pembayaran, dan pengiriman
                sudah sesuai sebelum membuat pesanan.
            </p>

            <button type="submit" class="submit-button">
                Buat Pesanan
            </button>

        </div>

    </form>

</div>

</body>
</html>

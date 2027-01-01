
<?php
session_start();
require_once "../config/database.php";

// Pastikan customer sudah login
if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "customer"
) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

// Ambil seluruh transaksi milik customer
$stmt = mysqli_prepare($conn, "
    SELECT
        o.order_id,
        o.order_code,
        o.subtotal,
        o.shipping_fee,
        o.grand_total,
        o.payment_amount,
        o.payment_status,
        o.order_status,
        o.payment_method,
        o.delivery_method,
        o.created_at,

        p.payment_id,
        p.payment_status AS verification_status,
        p.payment_type,
        p.payment_method AS metode_pembayaran,
        p.proof_image,
        p.amount AS jumlah_dibayar

    FROM orders o

    LEFT JOIN payments p
        ON p.payment_id = (
            SELECT MAX(p2.payment_id)
            FROM payments p2
            WHERE p2.order_id = o.order_id
        )

    WHERE o.user_id = ?

    ORDER BY o.created_at DESC
");

if (!$stmt) {
    die("Query pesanan gagal: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

function statusPembayaran($pesanan) {

    $status = $pesanan["verification_status"];

    if ($status === "verified") {
        return [
            "Pembayaran Berhasil",
            "status-berhasil"
        ];
    }

    if ($status === "rejected") {
        return [
            "Pembayaran Ditolak",
            "status-ditolak"
        ];
    }

    if (!empty($pesanan["proof_image"])) {
        return [
            "Menunggu Verifikasi",
            "status-menunggu"
        ];
    }

    return [
        "Belum Dibayar",
        "status-belum"
    ];
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pesanan Saya - PO Makanan</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .pesanan-container {
            width: 84%;
            max-width: 1000px;
            margin: 40px auto;
        }

        .pesanan-container h1 {
            color: #6b3515;
            margin-bottom: 10px;
        }

        .pesanan-subtitle {
            color: #75685c;
            margin-bottom: 25px;
        }

        .pesanan-card {
            background: white;
            padding: 25px;
            margin-bottom: 22px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,.07);
        }

        .pesanan-header {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            border-bottom: 1px solid #eee2d5;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }

        .pesanan-header h3 {
            color: #8b4513;
        }

        .pesanan-info p {
            margin: 9px 0;
            color: #75685c;
        }

        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
        }

        .status-belum {
            background: #fff0d9;
            color: #b45309;
        }

        .status-menunggu {
            background: #e0f2fe;
            color: #0369a1;
        }

        .status-berhasil {
            background: #dcfce7;
            color: #15803d;
        }

        .status-ditolak {
            background: #fee2e2;
            color: #b91c1c;
        }

        .pesanan-total {
            border-top: 1px solid #eee2d5;
            margin-top: 15px;
            padding-top: 15px;
            display: flex;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            font-weight: bold;
        }

        .pesanan-total strong {
            color: #d97706;
            font-size: 20px;
        }

        .btn-pembayaran {
            display: inline-block;
            margin-top: 18px;
            padding: 12px 20px;
            background: #d97706;
            color: white;
            text-decoration: none;
            border-radius: 7px;
            font-weight: bold;
        }

        .btn-pembayaran:hover {
            background: #b45309;
        }

        .btn-detail {
            background: #8b4513;
        }

        .kosong {
            background: white;
            padding: 35px;
            text-align: center;
            border-radius: 12px;
        }

        .kosong h3 {
            color: #8b4513;
            margin-bottom: 10px;
        }

        @media(max-width:600px) {
            .pesanan-container {
                width: 92%;
                margin: 25px auto;
            }

            .pesanan-card {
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

<div class="pesanan-container">

    <h1>Pesanan Saya</h1>

    <p class="pesanan-subtitle">
        Pantau transaksi dan status pembayaran pesananmu di sini.
    </p>

    <?php if (mysqli_num_rows($result) === 0): ?>

        <div class="kosong">
            <h3>Belum Ada Pesanan</h3>

            <p>
                Kamu belum mempunyai transaksi.
                Silakan pilih makanan favoritmu terlebih dahulu.
            </p>

            <a href="katalog.php" class="btn-pembayaran">
                Lihat Katalog
            </a>
        </div>

    <?php else: ?>

        <?php while ($pesanan = mysqli_fetch_assoc($result)): ?>

            <?php
                list($labelStatus, $classStatus) =
                    statusPembayaran($pesanan);
            ?>

            <div class="pesanan-card">

                <div class="pesanan-header">

                    <div>
                        <h3>
                            <?= htmlspecialchars($pesanan["order_code"]) ?>
                        </h3>

                        <small>
                            <?= date(
                                "d-m-Y H:i",
                                strtotime($pesanan["created_at"])
                            ) ?>
                        </small>
                    </div>

                    <span class="status <?= $classStatus ?>">
                        <?= htmlspecialchars($labelStatus) ?>
                    </span>

                </div>

                <div class="pesanan-info">

                    <p>
                        Total belanja:
                        <strong>
                            <?= rupiah($pesanan["grand_total"]) ?>
                        </strong>
                    </p>

                    <p>
                        Tagihan pembayaran:
                        <strong>
                            <?= rupiah($pesanan["payment_amount"]) ?>
                        </strong>
                    </p>

                    <p>
                        Metode pembayaran:
                        <?= htmlspecialchars(
                            $pesanan["metode_pembayaran"]
                            ?? $pesanan["payment_method"]
                            ?? "-"
                        ) ?>
                    </p>

                    <p>
                        Jenis pembayaran:
                        <?= htmlspecialchars(
                            $pesanan["payment_type"] ?? "-"
                        ) ?>
                    </p>

                    <p>
                        Status pesanan:
                        <?= htmlspecialchars($pesanan["order_status"]) ?>
                    </p>

                    <?php if (!empty($pesanan["proof_image"])): ?>
                        <p>
                            <strong>
                                Bukti pembayaran sudah diunggah.
                            </strong>
                        </p>
                    <?php endif; ?>

                </div>

                <div class="pesanan-total">

                    <span>Total transaksi</span>

                    <strong>
                        <?= rupiah($pesanan["grand_total"]) ?>
                    </strong>

                </div>

                <?php if (
                    $pesanan["verification_status"] !== "verified"
                ): ?>

                    <a
                        href="pembayaran.php?order_id=<?= (int)$pesanan["order_id"] ?>"
                        class="btn-pembayaran"
                    >
                        <?= !empty($pesanan["proof_image"])
                            ? "Lihat Status Pembayaran"
                            : "Lanjutkan Pembayaran"
                        ?>
                    </a>

                <?php else: ?>

                    <span class="status status-berhasil">
                        Pesanan sudah dibayar
                    </span>

                <?php endif; ?>

            </div>

        <?php endwhile; ?>

    <?php endif; ?>

</div>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>

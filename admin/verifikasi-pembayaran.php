
<?php
session_start();
require_once "../config/database.php";

// Pastikan hanya admin yang bisa membuka halaman
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: ../customer/login.php");
    exit;
}

$adminId = (int) $_SESSION["user_id"];
$pesan = "";

// Token keamanan
if (empty($_SESSION["csrf_admin"])) {
    $_SESSION["csrf_admin"] = bin2hex(random_bytes(32));
}

// Proses persetujuan atau penolakan pembayaran
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_admin"], $_POST["csrf_token"])
    ) {
        $pesan = "Permintaan tidak valid.";

    } else {

        $paymentId = isset($_POST["payment_id"])
            ? (int) $_POST["payment_id"]
            : 0;

        $aksi = $_POST["aksi"] ?? "";

        if (
            $paymentId <= 0 ||
            !in_array($aksi, ["setujui", "tolak"], true)
        ) {
            $pesan = "Data pembayaran tidak valid.";

        } else {

            $statusBaru = ($aksi === "setujui")
                ? "verified"
                : "rejected";

            // Mulai transaksi database
            mysqli_begin_transaction($conn);

            try {

                // Perbarui status pembayaran
                $stmtUpdate = mysqli_prepare($conn, "
                    UPDATE payments
                    SET
                        payment_status = ?,
                        verified_by = ?,
                        verified_at = NOW()
                    WHERE payment_id = ?
                      AND payment_status = 'pending'
                      AND proof_image IS NOT NULL
                      AND proof_image != ''
                ");

                mysqli_stmt_bind_param(
                    $stmtUpdate,
                    "sii",
                    $statusBaru,
                    $adminId,
                    $paymentId
                );

                if (!mysqli_stmt_execute($stmtUpdate)) {
                    throw new Exception("Gagal memperbarui pembayaran.");
                }

                $jumlahBerubah = mysqli_stmt_affected_rows($stmtUpdate);

                mysqli_stmt_close($stmtUpdate);

                if ($jumlahBerubah <= 0) {
                    throw new Exception(
                        "Pembayaran tidak ditemukan atau sudah diproses."
                    );
                }

                // Jika disetujui, konfirmasi pesanan customer
                if ($aksi === "setujui") {

                    $updateOrder = mysqli_prepare($conn, "
                        UPDATE orders o
                        INNER JOIN payments p
                            ON p.order_id = o.order_id
                        SET o.order_status = 'confirmed'
                        WHERE p.payment_id = ?
                    ");

                    mysqli_stmt_bind_param(
                        $updateOrder,
                        "i",
                        $paymentId
                    );

                    if (!mysqli_stmt_execute($updateOrder)) {
                        throw new Exception(
                            "Gagal memperbarui status pesanan."
                        );
                    }

                    mysqli_stmt_close($updateOrder);

                    $pesan = "Pembayaran berhasil disetujui dan pesanan dikonfirmasi.";

                } else {

                    $pesan = "Pembayaran berhasil ditolak.";

                }

                // Simpan perubahan
                mysqli_commit($conn);

            } catch (Exception $e) {

                mysqli_rollback($conn);
                $pesan = $e->getMessage();

            }
        }
    }
}

// Ambil pembayaran yang menunggu verifikasi
$stmt = mysqli_prepare($conn, "
    SELECT
        p.payment_id,
        p.amount,
        p.payment_type,
        p.payment_method,
        p.proof_image,
        p.created_at,
        o.order_code,
        o.grand_total,
        u.name AS customer_name
    FROM payments p
    INNER JOIN orders o
        ON o.order_id = p.order_id
    INNER JOIN users u
        ON u.user_id = o.user_id
    WHERE p.payment_status = 'pending'
      AND p.proof_image IS NOT NULL
      AND p.proof_image != ''
    ORDER BY p.created_at ASC
");

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Verifikasi Pembayaran Admin</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .admin-container {
            width: 90%;
            max-width: 1000px;
            margin: 40px auto;
        }

        .admin-container h1 {
            color: #6b3515;
            margin-bottom: 10px;
        }

        .admin-card {
            background: white;
            padding: 25px;
            margin: 22px 0;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,.07);
        }

        .admin-card h3 {
            color: #8b4513;
            margin-bottom: 15px;
        }

        .admin-card p {
            margin: 9px 0;
            color: #75685c;
        }

        .bukti-admin {
            display: block;
            max-width: 100%;
            max-height: 350px;
            object-fit: contain;
            margin: 18px 0;
            border-radius: 8px;
        }

        .aksi-admin {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .btn-admin {
            padding: 12px 20px;
            border: none;
            border-radius: 7px;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-setujui {
            background: #15803d;
        }

        .btn-tolak {
            background: #b91c1c;
        }

        .pesan-admin {
            padding: 13px;
            background: #fff4e5;
            border-radius: 7px;
            margin: 18px 0;
            color: #8b4513;
        }

        .kosong {
            background: white;
            padding: 30px;
            border-radius: 12px;
        }
    </style>
</head>

<body>

<nav class="navbar">
    <div class="logo">PO Makanan - Admin</div>

    <div class="nav-links">
        <a href="verifikasi-pembayaran.php">
            Verifikasi Pembayaran
        </a>

        <a href="../customer/logout.php" class="login-btn">
            Logout
        </a>
    </div>
</nav>

<main class="admin-container">

    <h1>Verifikasi Pembayaran</h1>

    <p>
        Periksa bukti pembayaran customer sebelum menyetujui transaksi.
    </p>

    <?php if ($pesan !== ""): ?>
        <div class="pesan-admin">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if (mysqli_num_rows($result) === 0): ?>

        <div class="kosong">
            <h3>Tidak Ada Pembayaran Menunggu</h3>
            <p>
                Semua bukti pembayaran sudah diproses
                atau belum ada bukti baru.
            </p>
        </div>

    <?php else: ?>

        <?php while ($data = mysqli_fetch_assoc($result)): ?>

            <div class="admin-card">

                <h3>
                    Pesanan:
                    <?= htmlspecialchars($data["order_code"]) ?>
                </h3>

                <p>
                    Nama customer:
                    <strong>
                        <?= htmlspecialchars($data["customer_name"]) ?>
                    </strong>
                </p>

                <p>
                    Total pesanan:
                    <strong>
                        Rp <?= number_format(
                            $data["grand_total"], 0, ",", "."
                        ) ?>
                    </strong>
                </p>

                <p>
                    Jumlah pembayaran:
                    <strong>
                        Rp <?= number_format(
                            $data["amount"], 0, ",", "."
                        ) ?>
                    </strong>
                </p>

                <p>
                    Jenis pembayaran:
                    <?= htmlspecialchars($data["payment_type"]) ?>
                </p>

                <p>
                    Metode pembayaran:
                    <?= htmlspecialchars($data["payment_method"]) ?>
                </p>

                <p>
                    Tanggal upload:
                    <?= htmlspecialchars($data["created_at"]) ?>
                </p>

                <h4>Bukti Pembayaran Customer</h4>

                <a
                    href="../uploads/bukti-pembayaran/<?= rawurlencode(basename($data["proof_image"])) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <img
                        class="bukti-admin"
                        src="../uploads/bukti-pembayaran/<?= rawurlencode(basename($data["proof_image"])) ?>"
                        alt="Bukti pembayaran customer"
                    >
                </a>

                <div class="aksi-admin">

                    <form method="POST"
                          onsubmit="return confirm('Yakin ingin menyetujui pembayaran ini?');">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION["csrf_admin"]) ?>"
                        >

                        <input
                            type="hidden"
                            name="payment_id"
                            value="<?= (int)$data["payment_id"] ?>"
                        >

                        <button
                            type="submit"
                            name="aksi"
                            value="setujui"
                            class="btn-admin btn-setujui"
                        >
                            Setujui Pembayaran
                        </button>

                    </form>

                    <form method="POST"
                          onsubmit="return confirm('Yakin ingin menolak pembayaran ini?');">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION["csrf_admin"]) ?>"
                        >

                        <input
                            type="hidden"
                            name="payment_id"
                            value="<?= (int)$data["payment_id"] ?>"
                        >

                        <button
                            type="submit"
                            name="aksi"
                            value="tolak"
                            class="btn-admin btn-tolak"
                        >
                            Tolak Pembayaran
                        </button>

                    </form>

                </div>

            </div>

        <?php endwhile; ?>

    <?php endif; ?>

</main>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>

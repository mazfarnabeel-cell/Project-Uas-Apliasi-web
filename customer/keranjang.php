
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["keranjang"])) {
    $_SESSION["keranjang"] = [];
}

// Tambahkan produk ke keranjang
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["tambah"])) {
    $food_id = (int) $_POST["food_id"];
    $jumlah = (int) $_POST["jumlah"];
    $ukuran = $_POST["ukuran"];

    if ($jumlah < 1 || !in_array($ukuran, ["normal", "small"], true)) {
        header("Location: katalog.php");
        exit;
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT food_id FROM foods WHERE food_id = ? AND status = 'available'"
    );

    mysqli_stmt_bind_param($stmt, "i", $food_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $key = $food_id . "_" . $ukuran;

        if (isset($_SESSION["keranjang"][$key])) {
            $_SESSION["keranjang"][$key] += $jumlah;
        } else {
            $_SESSION["keranjang"][$key] = $jumlah;
        }
    }

    mysqli_stmt_close($stmt);

    header("Location: keranjang.php");
    exit;
}

// Hapus produk dari keranjang
if (isset($_GET["hapus"])) {
    $key = $_GET["hapus"];

    unset($_SESSION["keranjang"][$key]);

    header("Location: keranjang.php");
    exit;
}

// Ambil data produk dalam keranjang
$produk = [];
$total = 0;

foreach ($_SESSION["keranjang"] as $key => $jumlah) {
    [$food_id, $ukuran] = explode("_", $key);

    $food_id = (int) $food_id;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM foods WHERE food_id = ? AND status = 'available'"
    );

    mysqli_stmt_bind_param($stmt, "i", $food_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $food = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$food) {
        unset($_SESSION["keranjang"][$key]);
        continue;
    }

    $harga = ($ukuran === "normal")
        ? $food["price_non_app"] - $food["app_discount"]
        : $food["small_price"];

    $subtotal = $harga * $jumlah;
    $total += $subtotal;

    $produk[] = [
        "key" => $key,
        "nama" => $food["food_name"],
        "ukuran" => $ukuran,
        "jumlah" => $jumlah,
        "harga" => $harga,
        "subtotal" => $subtotal
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - PO Makanan</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            background: #fff8ef;
            color: #4b3021;
        }

        header {
            background: #75452b;
            color: white;
            padding: 20px 7%;
        }

        header a {
            color: white;
            text-decoration: none;
            margin-right: 20px;
        }

        .container {
            width: 90%;
            max-width: 900px;
            margin: 40px auto;
        }

        .item {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            box-shadow: 0 3px 10px rgba(0,0,0,.07);
        }

        .total {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: right;
        }

        .hapus {
            color: #c0392b;
            text-decoration: none;
        }

        .tombol {
            display: inline-block;
            background: #a65e32;
            color: white;
            padding: 12px 20px;
            border-radius: 6px;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }

        .kosong {
            text-align: center;
            background: white;
            padding: 35px;
            border-radius: 10px;
        }
    </style>
</head>

<body>

<header>
    <strong>PO Makanan</strong>
    <a href="katalog.php">Kembali ke Katalog</a>
</header>

<div class="container">

    <h1>Keranjang Belanja</h1>

    <?php if (empty($produk)): ?>

        <div class="kosong">
            <h3>Keranjang masih kosong</h3>
            <p>Yuk, pilih makanan favoritmu!</p>
            <a href="katalog.php" class="tombol">Lihat Katalog</a>
        </div>

    <?php else: ?>

        <?php foreach ($produk as $item): ?>

            <div class="item">

                <h3><?= htmlspecialchars($item["nama"]) ?></h3>

                <p>
                    Ukuran:
                    <?= $item["ukuran"] === "normal" ? "Normal" : "Kecil" ?>
                </p>

                <p>Jumlah: <?= $item["jumlah"] ?> buah</p>

                <p>
                    Harga satuan:
                    Rp <?= number_format($item["harga"], 0, ",", ".") ?>
                </p>

                <strong>
                    Subtotal:
                    Rp <?= number_format($item["subtotal"], 0, ",", ".") ?>
                </strong>

                <p>
                    <a
                        class="hapus"
                        href="keranjang.php?hapus=<?= urlencode($item["key"]) ?>"
                        onclick="return confirm('Hapus produk ini dari keranjang?')"
                    >
                        Hapus produk
                    </a>
                </p>

            </div>

        <?php endforeach; ?>

        <div class="total">

            <h2>
                Total: Rp <?= number_format($total, 0, ",", ".") ?>
            </h2>

            <p>
                <a href="katalog.php" class="tombol">
                    Tambah Makanan
                </a>
            </p>

            <p>
                <a href="checkout.php" class="tombol">
                    Lanjut Checkout
                </a>
            </p>

        </div>

    <?php endif; ?>

</div>

</body>
</html>

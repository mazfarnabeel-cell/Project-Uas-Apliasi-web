
<?php
session_start();
require_once "../config/database.php";

// Ambil seluruh produk yang tersedia
$query = mysqli_query(
    $conn,
    "SELECT * FROM foods WHERE status = 'available' ORDER BY food_id ASC"
);

if (!$query) {
    die("Gagal mengambil data makanan: " . mysqli_error($conn));
}

$gambar = [
    1 => "arem-arem.jpg",
    2 => "Lontong-mie.jpg",
    3 => "banana-cake.jpg",
    4 => "lemper.jpg",
    5 => "pempek.jpg"
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Makanan - PO Makanan</title>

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
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        header a {
            color: white;
            text-decoration: none;
            margin-left: 15px;
        }

        .container {
            width: 90%;
            max-width: 1100px;
            margin: 40px auto;
        }

        h1 {
            text-align: center;
            color: #75452b;
        }

        .produk {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,.08);
            padding-bottom: 20px;
        }

        .card img {
            width: 100%;
            height: 190px;
            object-fit: cover;
        }

        .isi {
            padding: 15px;
        }

        .harga {
            color: #a65e32;
            font-weight: bold;
        }

        .harga-asli {
            text-decoration: line-through;
            color: #888;
            font-size: 13px;
        }

        .keterangan {
            color: #777;
            font-size: 14px;
        }

        .pesan {
            display: block;
            text-align: center;
            background: #a65e32;
            color: white;
            text-decoration: none;
            padding: 10px;
            border-radius: 6px;
            margin-top: 15px;
        }
    </style>
</head>

<body>

<header>
    <strong>PO Makanan</strong>

    <nav>
        <a href="../index.php">Beranda</a>
        <a href="katalog.php">Katalog</a>

        <?php if (isset($_SESSION["user_id"])): ?>
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
        <?php endif; ?>
    </nav>
</header>

<div class="container">

    <h1>Katalog Makanan</h1>
    <p style="text-align:center;">
        Pilih makanan tradisional favoritmu!
    </p>

    <div class="produk">

        <?php while ($food = mysqli_fetch_assoc($query)): ?>

            <div class="card">

                <img
                    src="../assets/img/produk/<?= htmlspecialchars($gambar[$food["food_id"]] ?? "arem-arem.jpg") ?>"
                    alt="<?= htmlspecialchars($food["food_name"]) ?>"
                >

                <div class="isi">

                    <h3><?= htmlspecialchars($food["food_name"]) ?></h3>

                    <p class="keterangan">
                        <?= htmlspecialchars($food["description"] ?? "") ?>
                    </p>

                    <p class="harga">
                        Rp <?= number_format(
                            $food["price_non_app"] - $food["app_discount"],
                            0, ",", "."
                        ) ?>
                    </p>

                    <p class="harga-asli">
                        Harga normal: Rp <?= number_format(
                            $food["price_non_app"],
                            0, ",", "."
                        ) ?>
                    </p>

                    <p class="keterangan">
                        Harga ukuran kecil: Rp <?= number_format(
                            $food["small_price"],
                            0, ",", "."
                        ) ?>
                    </p>

                    
<form action="keranjang.php" method="POST">
    <input type="hidden" name="food_id"
           value="<?= (int) $food["food_id"] ?>">

    <label>Ukuran</label>
    <select name="ukuran" required>
        <option value="normal">Normal</option>
        <option value="small">Kecil</option>
    </select>

    <label>Jumlah</label>
    <input type="number" name="jumlah" value="1" min="1" required>

    <button type="submit" name="tambah" class="pesan">
        Tambah ke Keranjang
    </button>
</form>


                </div>
            </div>

        <?php endwhile; ?>

    </div>

</div>

</body>
</html>

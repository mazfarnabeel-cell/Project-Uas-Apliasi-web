
<?php
session_start();

if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "customer"
) {
    header("Location: login.php");
    exit;
}

$nama = $_SESSION["name"];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Customer</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .dashboard-container {
            width: 84%;
            max-width: 1100px;
            margin: 45px auto;
        }

        .welcome-card {
            background: #f4e7d5;
            padding: 35px;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        .welcome-card h1 {
            color: #6b3515;
            margin-bottom: 10px;
        }

        .menu-customer {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
        }

        .menu-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,.07);
        }

        .menu-card h3 {
            color: #8b4513;
            margin-bottom: 10px;
        }

        .menu-card p {
            color: #75685c;
            font-size: 14px;
            margin-bottom: 18px;
        }

        .menu-card a {
            display: inline-block;
            background: #d97706;
            color: white;
            padding: 10px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
        }

        .menu-card a:hover {
            background: #b45309;
        }

        @media (max-width: 700px) {
            .dashboard-container {
                width: 90%;
            }

            .menu-customer {
                grid-template-columns: 1fr;
            }

            .welcome-card {
                padding: 25px;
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

<main class="dashboard-container">

    <section class="welcome-card">
        <h1>Selamat datang, <?= htmlspecialchars($nama) ?>!</h1>

        <p>
            Selamat datang di layanan Pre-Order Makanan.
            Silakan pilih makanan favoritmu dan lakukan pemesanan.
        </p>
    </section>

    <section class="menu-customer">

        <div class="menu-card">
            <h3>Katalog Makanan</h3>
            <p>Lihat berbagai pilihan makanan yang tersedia untuk dipesan.</p>
            <a href="katalog.php">Lihat Katalog</a>
        </div>

        <div class="menu-card">
            <h3>Keranjang Saya</h3>
            <p>Lihat makanan yang sudah kamu pilih sebelum checkout.</p>
            <a href="keranjang.php">Buka Keranjang</a>
        </div>

        <div class="menu-card">
            <h3>Pesanan Saya</h3>
            <p>Pantau pesanan dan lanjutkan pembayaran kapan saja.</p>
            <a href="pesanan.php">Lihat Pesanan</a>
        </div>

    </section>

</main>

<footer>
    <h3>PO Makanan</h3>
    <p>Layanan Pre-Order Makanan</p>
    <p class="copyright">
        &copy; 2027 PO Makanan. All Rights Reserved.
    </p>
</footer>

</body>
</html>

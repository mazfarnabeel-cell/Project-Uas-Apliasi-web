
<?php
require_once "../config/database.php";

$pesan = "";
$tipe_pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $telepon = trim($_POST["phone"]);
    $password = $_POST["password"];
    $konfirmasi = $_POST["confirm_password"];

    if ($nama === "" || $email === "" || $telepon === "" || $password === "") {
        $pesan = "Semua kolom wajib diisi!";
        $tipe_pesan = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid!";
        $tipe_pesan = "error";
    } elseif (strlen($password) < 8) {
        $pesan = "Password minimal 8 karakter!";
        $tipe_pesan = "error";
    } elseif ($password !== $konfirmasi) {
        $pesan = "Konfirmasi password tidak cocok!";
        $tipe_pesan = "error";
    } else {
        $cek = mysqli_prepare(
            $conn,
            "SELECT user_id FROM users WHERE email = ?"
        );
        mysqli_stmt_bind_param($cek, "s", $email);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {
            $pesan = "Email sudah terdaftar!";
            $tipe_pesan = "error";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users (name, email, password, phone, role)
                 VALUES (?, ?, ?, ?, 'customer')"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssss",
                $nama,
                $email,
                $hash,
                $telepon
            );

            if (mysqli_stmt_execute($stmt)) {
                $pesan = "Registrasi berhasil! Silakan login.";
                $tipe_pesan = "success";
            } else {
                $pesan = "Registrasi gagal. Silakan coba lagi.";
                $tipe_pesan = "error";
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_stmt_close($cek);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Customer - PO Makanan</title>
    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            background: #fff8ef;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            background: white;
            width: 100%;
            max-width: 430px;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 5px 20px rgba(0,0,0,.1);
        }

        h2 {
            text-align: center;
            color: #75452b;
        }

        input {
            width: 100%;
            padding: 12px;
            margin: 8px 0 15px;
            border: 1px solid #ddd;
            border-radius: 7px;
        }

        button {
            width: 100%;
            padding: 13px;
            background: #a65e32;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
        }

        .pesan {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 7px;
            background: #eee;
        }

        .success {
            background: #d8f5df;
            color: #17652c;
        }

        .error {
            background: #ffe0e0;
            color: #a32020;
        }

        a {
            color: #a65e32;
        }

        .login {
            text-align: center;
            margin-top: 18px;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Daftar Customer</h2>
    <p style="text-align:center;">Buat akun untuk mulai memesan makanan.</p>

    <?php if ($pesan !== ""): ?>
        <div class="pesan <?= htmlspecialchars($tipe_pesan) ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <label>Nama Lengkap</label>
        <input type="text" name="name" required>

        <label>Email</label>
        <input type="email" name="email" required>

        <label>Nomor Telepon</label>
        <input type="text" name="phone" required>

        <label>Password</label>
        <input type="password" name="password" minlength="8" required>

        <label>Konfirmasi Password</label>
        <input type="password" name="confirm_password" minlength="8" required>

        <button type="submit">Daftar Sekarang</button>
    </form>

    <div class="login">
        Sudah punya akun? <a href="login.php">Login di sini</a>
    </div>
</div>

</body>
</html>

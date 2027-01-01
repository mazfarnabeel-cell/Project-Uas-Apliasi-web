
<?php
session_start();
require_once "../config/database.php";

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    if ($email === "" || $password === "") {
        $pesan = "Email dan password wajib diisi!";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT user_id, name, email, password, role
             FROM users
             WHERE email = ? AND role = 'customer'
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        if ($user && password_verify($password, $user["password"])) {
            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["name"] = $user["name"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];

           header("Location: katalog.php");
            exit;
        } else {
            $pesan = "Email atau password salah!";
        }

        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Customer - PO Makanan</title>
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
            background: #ffe0e0;
            color: #a32020;
        }

        a {
            color: #a65e32;
        }

        .daftar {
            text-align: center;
            margin-top: 18px;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Login Customer</h2>
    <p style="text-align:center;">Masuk untuk melanjutkan pemesanan.</p>

    <?php if ($pesan !== ""): ?>
        <div class="pesan">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <label>Email</label>
        <input type="email" name="email" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit">Login</button>
    </form>

    <div class="daftar">
        Belum punya akun?
        <a href="register.php">Daftar di sini</a>
    </div>
</div>

</body>
</html>


<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "po_makanan";

$conn = mysqli_connect(
    $host,
    $username,
    $password,
    $database
);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>

<?php
$host = "localhost";
$user = "u75";
$pass = "09";
$banco = "u75";

$conexao = mysqli_connect($host, $user, $pass, $banco) or die(mysqli_connect_error());
mysqli_query($conexao, "SET time_zone = '-03:00'");
?>
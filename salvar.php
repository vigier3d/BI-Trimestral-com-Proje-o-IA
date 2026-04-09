<?php
include("db.php");

// 📥 RECEBE DADOS
$mes = $_POST['mes'];
$vendas = $_POST['vendas'];
$fisico = $_POST['fisico'];
$virtual = $_POST['virtual'];

// 💾 INSERE NO BANCO
$sql = "INSERT INTO vendas_trimestre (mes, vendas, fluxo_fisico, fluxo_virtual)
VALUES ('$mes','$vendas','$fisico','$virtual')";

mysqli_query($conexao, $sql);

// 🔁 REDIRECIONA
header("Location: index.php");
?>
<?php include("db.php"); ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>BI Trimestral + Projeção IA</title>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
body{font-family:Arial;background:#ecf0f1;margin:0;}
header{background:#2c3e50;color:#fff;padding:15px;text-align:center;}
.container{padding:20px;}
.card{
    background:#fff;
    padding:20px;
    margin-bottom:20px;
    border-radius:8px;
    box-shadow:0 2px 5px rgba(0,0,0,0.1);
}
.kpi{font-size:20px;font-weight:bold;color:#27ae60;}
</style>

</head>
<body>

<header>
<h2>📊 BI Trimestral com Projeção IA</h2>
</header>

<div class="container">

<!-- ========================= -->
<!-- 📌 CADASTRO -->
<!-- ========================= -->
<div class="card">
<h3>➕ Cadastro de Mês</h3>

<form action="salvar.php" method="POST">
Mês: <input name="mes" required>
Vendas: <input name="vendas" type="number" required>
Físico: <input name="fisico" type="number">
Virtual: <input name="virtual" type="number">
<button>Salvar</button>
</form>
</div>

<!-- ========================= -->
<!-- 📅 FILTRO -->
<!-- ========================= -->
<div class="card">
<h3>📅 Selecionar Trimestre</h3>

<form method="GET">
<select name="tri">
    <option value="0">1º Trimestre</option>
    <option value="3">2º Trimestre</option>
    <option value="6">3º Trimestre</option>
    <option value="9">4º Trimestre</option>
</select>
<button>Carregar</button>
</form>
</div>

<!-- ========================= -->
<!-- 📊 DADOS -->
<!-- ========================= -->
<div class="card">

<?php
$inicio = isset($_GET['tri']) ? intval($_GET['tri']) : 0;

$sql = "SELECT * FROM vendas_trimestre ORDER BY id ASC LIMIT 3 OFFSET $inicio";
$res = mysqli_query($conexao,$sql);

$dados = [];

echo "<table border='1' width='100%'>
<tr><th>Mês</th><th>Vendas</th></tr>";

while($r = mysqli_fetch_assoc($res)){
    echo "<tr>
        <td>{$r['mes']}</td>
        <td>{$r['vendas']}</td>
    </tr>";

    $dados[] = $r;
}

echo "</table>";
?>

</div>

<!-- ========================= -->
<!-- 📊 KPI -->
<!-- ========================= -->
<div class="card">
<h3>📈 Indicadores</h3>
<div class="kpi" id="media"></div>
<div class="kpi" id="crescimento"></div>
</div>

<!-- ========================= -->
<!-- 📊 GRÁFICO -->
<!-- ========================= -->
<div class="card">
<h3>📊 Real vs Projeção IA</h3>
<canvas id="grafico"></canvas>
</div>

<!-- ========================= -->
<!-- 🧠 ANÁLISE -->
<!-- ========================= -->
<div class="card">
<h3>🧠 Análise</h3>
<div id="analise"></div>
</div>

</div>

<script>

// ========================
// 📊 DADOS PHP
// ========================
let dados = <?php echo json_encode($dados); ?>;

let grafico = null;

// ========================
// 📈 KPI
// ========================
function calcularKPIs(){

    let total = dados.reduce((s,d)=>s+Number(d.vendas),0);
    let media = total / dados.length;

    document.getElementById("media").innerText = "Média: R$ " + media.toFixed(2);

    let crescimento = 0;

    for(let i=1;i<dados.length;i++){
        let ant = dados[i-1].vendas;
        let atual = dados[i].vendas;

        crescimento += (atual - ant) / ant;
    }

    crescimento = (crescimento/(dados.length-1))*100;

    document.getElementById("crescimento").innerText = "Crescimento: " + crescimento.toFixed(2)+"%";
}

// ========================
// 🤖 IA AUTOMÁTICA
// ========================
function carregarIA(){

    fetch("ia_projecao.php",{
        method:"POST",
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({
            meses:dados,
            investimento:10
        })
    })
    .then(r=>r.json())
    .then(res=>{

        if(!res.projecao){
            document.getElementById("analise").innerText = "Erro na IA";
            return;
        }

        montarGrafico(res.projecao);
        document.getElementById("analise").innerText = res.analise;

    })
    .catch(err=>{
        document.getElementById("analise").innerText = "Erro ao conectar IA";
        console.log(err);
    });
}

// ========================
// 📊 GRÁFICO
// ========================
function montarGrafico(projecao){

    let ctx = document.getElementById('grafico');

    if(grafico){
        grafico.destroy();
    }

    grafico = new Chart(ctx,{
        type:'bar',
        data:{
            labels:dados.map(d=>d.mes),
            datasets:[
                {
                    label:'Real',
                    data:dados.map(d=>Number(d.vendas))
                },
                {
                    label:'Projeção IA',
                    data:projecao.map(p=>Number(p.valor)),
                    type:'line'
                }
            ]
        }
    });
}

// ========================
// 🚀 INIT
// ========================
window.onload = function(){

    if(!dados || dados.length === 0){
        document.getElementById("analise").innerText = "Cadastre dados para gerar análise";
        return;
    }

    calcularKPIs();
    carregarIA();
};

</script>

</body>
</html>
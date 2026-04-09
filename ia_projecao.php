<?php

header('Content-Type: application/json');

// 🔌 RECEBE DADOS
$input = json_decode(file_get_contents("php://input"), true);

if(!$input || !isset($input['meses'])){
    echo json_encode(["erro"=>"Dados inválidos"]);
    exit;
}

$meses = $input['meses'];
$investimento = floatval($input['investimento'] ?? 0);

// 🔑 SUA CHAVE
$apiKey = "hf_fjOqbp";

// 📊 CALCULA MÉDIA REAL
$soma = 0;
foreach($meses as $m){
    $soma += floatval($m['vendas']);
}
$media = $soma / count($meses);

// 📈 PROMPT MELHORADO
$prompt = "
Responda SOMENTE em JSON válido.

{
  \"projecao\": [
    {\"mes\":\"M1\",\"valor\":1000},
    {\"mes\":\"M2\",\"valor\":1200},
    {\"mes\":\"M3\",\"valor\":1400}
  ],
  \"analise\": \"texto curto\"
}

Considere:
- média atual: {$media}
- investimento: {$investimento}%
- tendência de crescimento ou queda

Dados:
".json_encode($meses);

// 🌐 ENDPOINT CORRETO (OPENROUTER)
$url = "https://openrouter.ai/api/v1/chat/completions";

// 🚀 CURL
$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        "Authorization: Bearer $apiKey",
        "Content-Type: application/json"
    ],
    CURLOPT_POSTFIELDS => json_encode([
        "model" => "google/gemma-4-31B-it",
        "messages" => [
            ["role"=>"user","content"=>$prompt]
        ],
        "temperature"=>0.3
    ])
]);

$response = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);


// ==========================
// 🔍 FUNÇÃO EXTRATOR JSON
// ==========================
function extrairJSON($txt){
    if(preg_match('/\{.*\}/s', $txt, $m)){
        return $m[0];
    }
    return null;
}

// ==========================
// 🧠 FALLBACK MELHORADO
// ==========================
function fallback($motivo, $meses, $investimento){

    $projecao = [];

    // 📊 tendência baseada no histórico
    $crescimentoBase = 0;

    for($i=1; $i<count($meses); $i++){
        $ant = $meses[$i-1]['vendas'];
        $atual = $meses[$i]['vendas'];

        if($ant > 0){
            $crescimentoBase += ($atual - $ant) / $ant;
        }
    }

    $crescimentoBase = $crescimentoBase / max(1,(count($meses)-1));

    // 📈 impacto do investimento
    $impactoInvest = $investimento / 100;

    foreach($meses as $i => $m){

        $base = floatval($m['vendas']);

        // fórmula inteligente
        $fator = 1 + $crescimentoBase + ($impactoInvest * 0.5);

        $valor = $base * $fator;

        $projecao[] = [
            "mes" => $m['mes']." (Prev)",
            "valor" => round($valor,2)
        ];
    }

    echo json_encode([
        "projecao"=>$projecao,
        "analise"=>"Projeção baseada em tendência real + impacto do investimento (fallback automático)."
    ]);

    exit;
}

// ==========================
// 🔍 PROCESSA RESPOSTA IA
// ==========================
$data = json_decode($response, true);

if($http != 200 || !$data){
    fallback("Erro API",$meses,$investimento);
}

$conteudo = $data['choices'][0]['message']['content'] ?? "";

$json = extrairJSON($conteudo);

$final = json_decode($json,true);

if(!$final || !isset($final['projecao'])){
    fallback("JSON inválido",$meses,$investimento);
}

// ✅ GARANTE PADRÃO
echo json_encode([
    "projecao"=>$final['projecao'],
    "analise"=>$final['analise'] ?? "Análise gerada pela IA."
]);

exit;
?>
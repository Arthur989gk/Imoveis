<?php
require_once "funcoes.php";

if (!func_logado()) {
    http_response_code(403);
    exit("Acesso negado.");
}

$idAlvo = (int)($_GET["id"] ?? 0);
$idSessao = (int)$_SESSION["func_id"];
$c = conectar();
$st = $c->prepare(
    "SELECT f.foto_func
     FROM funcionarios f
     WHERE f.id_func = ?"
);
if (!$st) {
    error_log("Erro ao consultar foto do funcionário: " . $c->error);
    http_response_code(500);
    exit("Não foi possível carregar a foto.");
}
$st->bind_param("i", $idAlvo);
$st->execute();
$alvo = $st->get_result()->fetch_assoc();
$st->close();

if (!$alvo) {
    $c->close();
    http_response_code(404);
    exit("Foto não encontrada.");
}

if ($idAlvo !== $idSessao) {
    $st = $c->prepare(
        "SELECT ca.nivel_cargo
         FROM funcionarios f
         JOIN cargos ca ON ca.id_cargo = f.id_cargo
         WHERE f.id_func = ? AND f.ativo_func = 1"
    );
    if (!$st) {
        error_log("Erro ao verificar permissão para foto do funcionário: " . $c->error);
        $c->close();
        http_response_code(500);
        exit("Não foi possível verificar o acesso.");
    }
    $st->bind_param("i", $idSessao);
    $st->execute();
    $ator = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$ator || (int)$ator["nivel_cargo"] < 60) {
        $c->close();
        http_response_code(403);
        exit("Acesso negado.");
    }
}
$c->close();

if (!is_string($alvo["foto_func"]) || !preg_match('~^uploads/funcionarios/[a-f0-9]{32}\.(jpg|png|webp)$~', $alvo["foto_func"])) {
    http_response_code(404);
    exit("Foto não encontrada.");
}

$arquivo = __DIR__ . DIRECTORY_SEPARATOR . str_replace("/", DIRECTORY_SEPARATOR, $alvo["foto_func"]);
if (!is_file($arquivo)) {
    http_response_code(404);
    exit("Foto não encontrada.");
}

$extensao = strtolower(pathinfo($arquivo, PATHINFO_EXTENSION));
$tipos = ["jpg" => "image/jpeg", "png" => "image/png", "webp" => "image/webp"];
header("Content-Type: " . $tipos[$extensao]);
header("X-Content-Type-Options: nosniff");
header("Cache-Control: private, no-store");
header("Content-Length: " . filesize($arquivo));
readfile($arquivo);

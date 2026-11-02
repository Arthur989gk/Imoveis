<?php
require_once "Funcoes.php";

header("Content-Type: application/json; charset=utf-8");

function resposta($codigo, $dados) {
    http_response_code($codigo);
    echo json_encode($dados);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    resposta(405, ["ok" => false, "erro" => "Método não permitido"]);
}

if (!logado()) {
    resposta(401, ["ok" => false, "erro" => "Faça login para salvar favoritos"]);
}

$token = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";
if (!hash_equals(csrf_token(), $token)) {
    resposta(403, ["ok" => false, "erro" => "Sessão expirada"]);
}

$dados = json_decode(file_get_contents("php://input"), true) ?: [];
$acao = $dados["acao"] ?? "";
$id_usu = (int)$_SESSION["id_usu"];

try {
    $c = conectar();
    $favorito = null;

    if ($acao === "alternar") {
        $id = (int)($dados["id"] ?? 0);

        $st = $c->prepare("SELECT 1 FROM favoritos WHERE id_usu = ? AND id_imovel = ?");
        $st->bind_param("ii", $id_usu, $id);
        $st->execute();
        $jaTem = $st->get_result()->num_rows > 0;
        $st->close();

        if ($jaTem) {
            $st = $c->prepare("DELETE FROM favoritos WHERE id_usu = ? AND id_imovel = ?");
            $st->bind_param("ii", $id_usu, $id);
            $st->execute();
            $st->close();
            $favorito = false;
        } else {
            $st = $c->prepare("INSERT IGNORE INTO favoritos (id_usu, id_imovel) SELECT $id_usu, id_imovel FROM imoveis WHERE id_imovel = ? AND status_imovel = 'disponivel'");
            $st->bind_param("i", $id);
            $st->execute();
            $favorito = $st->affected_rows > 0;
            $st->close();
        }

    } elseif ($acao === "sincronizar") {
        // favoritos salvos no navegador antes do login
        $ids = is_array($dados["ids"] ?? null) ? array_slice($dados["ids"], 0, 200) : [];
        $st = $c->prepare("INSERT IGNORE INTO favoritos (id_usu, id_imovel) SELECT $id_usu, id_imovel FROM imoveis WHERE id_imovel = ? AND status_imovel = 'disponivel'");
        foreach ($ids as $idLocal) {
            $id = (int)$idLocal;
            $st->bind_param("i", $id);
            $st->execute();
        }
        $st->close();

    } else {
        resposta(400, ["ok" => false, "erro" => "Ação inválida"]);
    }

    $lista = ids_favoritos($c, $id_usu);
    $c->close();
    resposta(200, ["ok" => true, "favorito" => $favorito, "ids" => $lista]);

} catch (Throwable $ex) {
    resposta(500, ["ok" => false, "erro" => "Erro no servidor"]);
}
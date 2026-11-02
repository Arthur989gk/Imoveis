<?php
/* Funções compartilhadas por Index, Conta, Favoritos, Visitas, Configuracoes e Favoritar */

if (session_status() === PHP_SESSION_NONE) {
    $script = strtolower(basename($_SERVER["SCRIPT_NAME"] ?? ""));
    $rotasFuncionario = [
        "loginfuncionario.php",
        "logoutfuncionario.php",
        "painelfuncionario.php",
        "mensagensfuncionario.php",
        "visitasfuncionario.php",
        "perfilfuncionario.php",
        "funcionariosfuncionario.php",
        "perfilequipe.php",
        "fotofuncionario.php",
    ];
    $perfilFuncionario = in_array($script, $rotasFuncionario, true)
        || (($script === "conversavisita.php" || $script === "sobre.php")
            && (($_GET["perfil"] ?? $_POST["perfil"] ?? "") === "funcionario"));
    if ($perfilFuncionario) {
        session_name("VELMORA_FUNC_SESSID");
    }
    session_start();
}

date_default_timezone_set("America/Sao_Paulo");

function atendimento_aberto_agora() {
    $agora = new DateTimeImmutable("now", new DateTimeZone("America/Sao_Paulo"));
    $dia = (int)$agora->format("N");
    $hora = $agora->format("H:i");

    if ($dia >= 1 && $dia <= 5) {
        return $hora >= "09:00" && $hora < "18:00";
    }
    if ($dia === 6) {
        return $hora >= "09:00" && $hora < "13:00";
    }
    return false;
}

function horario_atendimento_texto() {
    return "Segunda a sexta, das 9h às 18h; sábado, das 9h às 13h. Domingo, fechado.";
}

function funcionario_pode_operar_agora($nivelCargo) {
    return (int)$nivelCargo >= 60 || atendimento_aberto_agora();
}

function conectar() {
    $c = new mysqli("localhost", "root", "", "velmoraimoveis");
    if ($c->connect_error) {
        throw new Exception("Erro na conexão: " . $c->connect_error);
    }
    $c->set_charset("utf8mb4");
    return $c;
}

function e($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, "UTF-8");
}

function logado() {
    return isset($_SESSION["id_usu"]);
}

function func_logado() {
    return isset($_SESSION["func_id"]);
}

function exigir_login() {
    if (!logado()) {
        header("Location: Login.php");
        exit();
    }
}

/* ---------- CSRF ---------- */
function csrf_token() {
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function csrf_campo() {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_ok() {
    return isset($_POST["csrf"], $_SESSION["csrf"]) && hash_equals($_SESSION["csrf"], $_POST["csrf"]);
}

/* ---------- Mensagens ---------- */
function flash($tipo, $msg) {
    $_SESSION["flash"] = ["tipo" => $tipo, "msg" => $msg];
}

function alerta($tipo, $msg) {
    $classe = $tipo === "ok" ? "alert ok" : "alert";
    return '<div class="' . $classe . '" role="alert">' . e($msg) . '</div>';
}

function sprite_icones() {
    return <<<'SVG'
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-check" viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-heart" viewBox="0 0 24 24"><path d="M12 20s-7-4.4-8.8-8.8C2.1 8 3.8 5 6.8 5c1.8 0 3.2.9 4.2 2.3h2C14 5.9 15.4 5 17.2 5c3 0 4.7 3 3.6 6.2C19 15.6 12 20 12 20z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></symbol>
  <symbol id="i-pin" viewBox="0 0 24 24"><path d="M12 21s-6-5.3-6-10a6 6 0 1 1 12 0c0 4.7-6 10-6 10z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><circle cx="12" cy="11" r="2.3" fill="none" stroke="currentColor" stroke-width="1.5"/></symbol>
  <symbol id="i-bed" viewBox="0 0 24 24"><path d="M3 18V7M3 14h18v4M21 14v-2a3 3 0 0 0-3-3h-7v5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-bath" viewBox="0 0 24 24"><path d="M4 12h16v3a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4v-3zM6 12V6a2 2 0 0 1 4 0" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-car" viewBox="0 0 24 24"><path d="M5 16l1.5-5h11L19 16M4 16h16v3H4zM7 19v1M17 19v1" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-area" viewBox="0 0 24 24"><path d="M4 4h16v16H4zM4 10h6v10" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></symbol>
  <symbol id="i-user" viewBox="0 0 24 24"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 20c0-3.5 3.6-6 8-6s8 2.5 8 6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-calendar" viewBox="0 0 24 24"><path d="M4 6h16v14H4zM4 10h16M9 3v4M15 3v4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-gear" viewBox="0 0 24 24"><path d="M4 7h10M18 7h2M4 17h2M10 17h10M16 4v6M8 14v6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></symbol>
  <symbol id="i-help" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.4-1 .9-1 1.7M12 16.8v.2" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></symbol>
  <symbol id="i-logout" viewBox="0 0 24 24"><path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-close" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></symbol>
  <symbol id="i-chev" viewBox="0 0 24 24"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="m3 7 9 6 9-6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></symbol>
  <symbol id="i-phone" viewBox="0 0 24 24"><path d="M7 3h10v18H7zM11 18h2" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M12 7v5l3 2" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
</svg>
SVG;
}

function cpf_funcionario_valido($cpf) {
    $cpf = preg_replace('/\D/', '', (string)$cpf);
    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }

    for ($posicao = 9; $posicao <= 10; $posicao++) {
        $soma = 0;
        for ($i = 0; $i < $posicao; $i++) {
            $soma += (int)$cpf[$i] * (($posicao + 1) - $i);
        }
        $digito = ($soma * 10) % 11;
        if ($digito === 10) {
            $digito = 0;
        }
        if ($digito !== (int)$cpf[$posicao]) {
            return false;
        }
    }

    return $cpf;
}

function salvar_foto_funcionario($arquivo) {
    if (!isset($arquivo["error"]) || $arquivo["error"] === UPLOAD_ERR_NO_FILE) {
        return ["caminho" => null, "erro" => null];
    }
    if ($arquivo["error"] !== UPLOAD_ERR_OK) {
        return ["caminho" => null, "erro" => "Não foi possível receber a foto. Tente enviar novamente."];
    }
    if ($arquivo["size"] > 5 * 1024 * 1024 || !is_uploaded_file($arquivo["tmp_name"])) {
        return ["caminho" => null, "erro" => "A foto deve ter até 5 MB."];
    }

    $imagem = @getimagesize($arquivo["tmp_name"]);
    $tipos = [
        IMAGETYPE_JPEG => ["mime" => "image/jpeg", "ext" => "jpg"],
        IMAGETYPE_PNG => ["mime" => "image/png", "ext" => "png"],
        IMAGETYPE_WEBP => ["mime" => "image/webp", "ext" => "webp"],
    ];
    if (!$imagem || !isset($tipos[$imagem[2]])) {
        return ["caminho" => null, "erro" => "Envie uma imagem JPG, PNG ou WebP válida."];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    if ($finfo->file($arquivo["tmp_name"]) !== $tipos[$imagem[2]]["mime"]) {
        return ["caminho" => null, "erro" => "O formato da foto não é válido."];
    }

    $diretorio = __DIR__ . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . "funcionarios";
    if (!is_dir($diretorio) && !mkdir($diretorio, 0755, true) && !is_dir($diretorio)) {
        error_log("Não foi possível criar o diretório de fotos de funcionários.");
        return ["caminho" => null, "erro" => "Não foi possível salvar a foto neste momento."];
    }

    $nome = bin2hex(random_bytes(16)) . "." . $tipos[$imagem[2]]["ext"];
    if (!move_uploaded_file($arquivo["tmp_name"], $diretorio . DIRECTORY_SEPARATOR . $nome)) {
        error_log("Não foi possível mover a foto enviada para o diretório de funcionários.");
        return ["caminho" => null, "erro" => "Não foi possível salvar a foto neste momento."];
    }

    return ["caminho" => "uploads/funcionarios/" . $nome, "erro" => null];
}

function remover_foto_funcionario($caminho) {
    if (!is_string($caminho) || !preg_match('~^uploads/funcionarios/[a-f0-9]{32}\.(jpg|png|webp)$~', $caminho)) {
        return;
    }

    $arquivo = __DIR__ . DIRECTORY_SEPARATOR . str_replace("/", DIRECTORY_SEPARATOR, $caminho);
    if (is_file($arquivo) && !unlink($arquivo)) {
        error_log("Não foi possível remover uma foto substituída de funcionário.");
    }
}

/* ---------- Imóveis ---------- */
function mapear_imovel($l) {
    return [
        "id"        => (int)$l["id_imovel"],
        "titulo"    => $l["titulo_imovel"],
        "local"     => $l["local_imovel"],
        "tipo"      => $l["tipo_imovel"],
        "preco"     => (float)$l["preco_imovel"],
        "quartos"   => (int)$l["quartos_imovel"],
        "banheiros" => (int)$l["banheiros_imovel"],
        "vagas"     => (int)$l["vagas_imovel"],
        "area"      => (int)$l["area_imovel"],
        "img"       => $l["img_imovel"] ?? "",
        "descricao" => $l["descricao_imovel"] ?? "",
        "status"    => $l["status_imovel"] ?? "disponivel",
    ];
}

function rotulo_status_imovel($status) {
    $rotulos = [
        "disponivel" => "Disponível",
        "vendido" => "Vendido",
        "alugado" => "Alugado",
        "indisponivel" => "Indisponível",
    ];
    return $rotulos[$status] ?? "Indisponível";
}

function buscar_destaques($c, $limite = 4) {
    $r = $c->query("SELECT * FROM imoveis WHERE destaque_imovel = 1 AND status_imovel = 'disponivel' ORDER BY id_imovel DESC LIMIT " . (int)$limite);
    $lista = [];
    while ($l = $r->fetch_assoc()) {
        $lista[] = mapear_imovel($l);
    }
    return $lista;
}

function ids_favoritos($c, $id_usu) {
    $st = $c->prepare("SELECT id_imovel FROM favoritos WHERE id_usu = ?");
    $st->bind_param("i", $id_usu);
    $st->execute();
    $res = $st->get_result();
    $ids = [];
    while ($l = $res->fetch_assoc()) {
        $ids[] = (int)$l["id_imovel"];
    }
    $st->close();
    return $ids;
}

/* Usado no Index só se o banco ainda não tiver a tabela imoveis */
function destaques_padrao() {
    return [
        ["id" => 1, "titulo" => "Casa com piscina",         "local" => "Jardim Europa, São Paulo",       "tipo" => "Venda",   "preco" => 2850000, "quartos" => 4, "banheiros" => 5, "vagas" => 4, "area" => 420, "img" => "img/imovel1.jpg"],
        ["id" => 2, "titulo" => "Apartamento na Vila Nova", "local" => "Vila Nova Conceição, São Paulo", "tipo" => "Venda",   "preco" => 1490000, "quartos" => 3, "banheiros" => 3, "vagas" => 2, "area" => 142, "img" => "img/imovel2.jpg"],
        ["id" => 3, "titulo" => "Studio mobiliado",         "local" => "Pinheiros, São Paulo",           "tipo" => "Aluguel", "preco" => 4200,    "quartos" => 1, "banheiros" => 1, "vagas" => 1, "area" => 38,  "img" => "img/imovel3.jpg"],
        ["id" => 4, "titulo" => "Cobertura duplex",         "local" => "Moema, São Paulo",               "tipo" => "Venda",   "preco" => 3900000, "quartos" => 4, "banheiros" => 4, "vagas" => 3, "area" => 310, "img" => "img/imovel4.jpg"],
    ];
}
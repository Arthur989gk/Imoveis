<?php
require_once "ContaLayout.php";
exigir_login();

$id_usu = (int)$_SESSION["id_usu"];
$conexao = conectar();
$erro = "";

$horarios = ["09:00", "10:00", "11:00", "13:00", "14:00", "15:00", "16:00", "17:00"];

/* ---------- Ações ---------- */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $acao = $_POST["acao"] ?? "";

    if (!csrf_ok()) {
        $erro = "Sessão expirada. Atualize a página e tente de novo.";

    } elseif ($acao === "cancelar") {
        $id_visita = (int)($_POST["id_visita"] ?? 0);
        $st = $conexao->prepare("UPDATE visitas SET status_visita = 'cancelada' WHERE id_visita = ? AND id_usu = ? AND status_visita IN ('agendada', 'confirmada')");
        $st->bind_param("ii", $id_visita, $id_usu);
        $st->execute();
        $st->close();

        flash("ok", "Visita cancelada.");
        header("Location: Visitas.php");
        exit();

    } elseif ($acao === "agendar") {
        $id_imovel = (int)($_POST["id_imovel"] ?? 0);
        $data = $_POST["data_visita"] ?? "";
        $hora = $_POST["hora_visita"] ?? "";
        $mensagem = trim($_POST["mensagem_visita"] ?? "");

        $d = DateTime::createFromFormat("Y-m-d", $data);
        $dataValida = $d && $d->format("Y-m-d") === $data;
        $passado = $dataValida && ($data < date("Y-m-d") || ($data === date("Y-m-d") && $hora <= date("H:i")));

        $st = $conexao->prepare("SELECT id_imovel FROM imoveis WHERE id_imovel = ? AND status_imovel = 'disponivel'");
        $st->bind_param("i", $id_imovel);
        $st->execute();
        $imovelExiste = $st->get_result()->num_rows > 0;
        $st->close();

        if (!$imovelExiste) {
            $erro = "Escolha um imóvel para visitar.";
        } elseif (!$dataValida || !in_array($hora, $horarios, true)) {
            $erro = "Escolha uma data e um horário válidos.";
        } elseif ($mensagem !== "" && mb_strlen($mensagem) > 2000) {
            $erro = "A mensagem para a equipe pode ter no máximo 2000 caracteres.";
        } elseif ($passado) {
            $erro = "Escolha uma data e um horário que ainda não passaram.";
        } else {
            $horaSql = $hora . ":00";
            $st = $conexao->prepare("SELECT id_visita FROM visitas WHERE id_imovel = ? AND data_visita = ? AND hora_visita = ? AND status_visita IN ('agendada', 'confirmada')");
            $st->bind_param("iss", $id_imovel, $data, $horaSql);
            $st->execute();
            $ocupado = $st->get_result()->num_rows > 0;
            $st->close();

            if ($ocupado) {
                $erro = "Esse horário já foi reservado. Escolha outro.";
            } else {
                $st = $conexao->prepare("INSERT INTO visitas (id_usu, id_imovel, data_visita, hora_visita, mensagem_visita) VALUES (?, ?, ?, ?, ?)");
                if (!$st) {
                    error_log("Erro ao preparar agendamento de visita: " . $conexao->error);
                    $erro = "Não foi possível agendar. Execute migracao_painel_funcionarios.sql no banco velmoraimoveis e tente novamente.";
                } else {
                    $st->bind_param("iisss", $id_usu, $id_imovel, $data, $horaSql, $mensagem);
                    if ($st->execute()) {
                        $st->close();
                        flash("ok", "Visita agendada para " . date("d/m/Y", strtotime($data)) . " às " . $hora . ".");
                        header("Location: Visitas.php");
                        exit();
                    }
                    error_log("Erro ao agendar visita: " . $st->error);
                    $st->close();
                    $erro = "Não foi possível agendar. Confira se a migração do painel de funcionários foi executada no banco velmoraimoveis.";
                }
            }
        }
    }
}

/* ---------- Dados da página ---------- */
$imoveis = [];
$r = $conexao->query("SELECT id_imovel, titulo_imovel, local_imovel FROM imoveis WHERE status_imovel = 'disponivel' ORDER BY titulo_imovel");
if (!$r) {
    error_log("Erro ao carregar imóveis para agendamento: " . $conexao->error);
    $conexao->close();
    http_response_code(500);
    exit("Não foi possível carregar os imóveis para agendamento.");
}
while ($l = $r->fetch_assoc()) {
    $imoveis[] = $l;
}

$st = $conexao->prepare(
    "SELECT v.id_visita, v.data_visita, v.hora_visita, v.status_visita,
            i.id_imovel, i.titulo_imovel, i.local_imovel
     FROM visitas v
     JOIN imoveis i ON i.id_imovel = v.id_imovel
     WHERE v.id_usu = ?
     ORDER BY v.data_visita, v.hora_visita"
);
if (!$st) {
    error_log("Erro ao preparar consulta de visitas do cliente: " . $conexao->error);
    $conexao->close();
    http_response_code(500);
    exit("Não foi possível carregar suas visitas. Execute migracao_painel_funcionarios.sql no banco velmoraimoveis e atualize a página.");
}
$st->bind_param("i", $id_usu);
$executou = $st->execute();
if (!$executou) {
    error_log("Erro ao consultar visitas do cliente: " . $st->error);
    $st->close();
    $conexao->close();
    http_response_code(500);
    exit("Não foi possível carregar suas visitas.");
}
$res = $st->get_result();

$proximas = [];
$historico = [];
$hoje = date("Y-m-d");
while ($v = $res->fetch_assoc()) {
    if (in_array($v["status_visita"], ["agendada", "confirmada"], true) && $v["data_visita"] >= $hoje) {
        $proximas[] = $v;
    } else {
        $historico[] = $v;
    }
}
$historico = array_reverse($historico);
$st->close();
$conexao->close();

$imovelSel = (int)($_POST["id_imovel"] ?? $_GET["imovel"] ?? 0);
$dataSel = $_POST["data_visita"] ?? "";
$horaSel = $_POST["hora_visita"] ?? "";

$rotulos = ["agendada" => "Aguardando confirmação", "confirmada" => "Confirmada", "cancelada" => "Cancelada", "realizada" => "Realizada"];

conta_topo("Visitas agendadas", "visitas", "Veja suas próximas visitas ou marque uma nova.");
if ($erro) echo alerta("erro", $erro);
?>

<section class="painel glass">
  <h2>Próximas visitas</h2>
  <?php if (!$proximas): ?>
    <p class="muted">Você não tem visitas marcadas. Use o formulário abaixo para agendar.</p>
  <?php else: ?>
    <ul class="lista-visitas">
      <?php foreach ($proximas as $v): ?>
        <li class="visita" id="visita-<?= (int)$v["id_visita"] ?>">
          <div class="visita-data">
            <b><?= date("d", strtotime($v["data_visita"])) ?></b>
            <span><?= date("m/Y", strtotime($v["data_visita"])) ?></span>
          </div>
          <div class="visita-info">
            <strong><?= e($v["titulo_imovel"]) ?></strong>
            <small><?= e($v["local_imovel"]) ?> · às <?= substr($v["hora_visita"], 0, 5) ?></small>
            <span class="status"><?= e($rotulos[$v["status_visita"]] ?? $v["status_visita"]) ?></span>
            <a class="btn btn-outline btn-sm" href="ConversaVisita.php?id=<?= (int)$v["id_visita"] ?>">Ver visita e mensagens</a>
          </div>
          <form method="POST" action="Visitas.php" onsubmit="return confirm('Cancelar esta visita?');">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="cancelar">
            <input type="hidden" name="id_visita" value="<?= (int)$v["id_visita"] ?>">
            <button type="submit" class="btn btn-outline btn-sm">Cancelar</button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<form class="painel glass" method="POST" action="Visitas.php" id="agendar" novalidate>
  <h2>Agendar nova visita</h2>
  <?= csrf_campo() ?>
  <input type="hidden" name="acao" value="agendar">

  <div class="input-group">
    <label for="id_imovel">Imóvel</label>
    <select id="id_imovel" name="id_imovel" required>
      <option value="">Escolha um imóvel</option>
      <?php foreach ($imoveis as $im): ?>
        <option value="<?= (int)$im["id_imovel"] ?>" <?= $imovelSel === (int)$im["id_imovel"] ? "selected" : "" ?>>
          <?= e($im["titulo_imovel"]) ?> — <?= e($im["local_imovel"]) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="input-row">
    <div class="input-group">
      <label for="data_visita">Data</label>
      <input type="date" id="data_visita" name="data_visita" min="<?= date("Y-m-d") ?>" value="<?= e($dataSel) ?>" required>
    </div>
    <div class="input-group">
      <label for="hora_visita">Horário</label>
      <select id="hora_visita" name="hora_visita" required>
        <option value="">Escolha um horário</option>
        <?php foreach ($horarios as $h): ?>
          <option value="<?= $h ?>" <?= $horaSel === $h ? "selected" : "" ?>><?= $h ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div class="input-group">
    <label for="mensagem_visita">Mensagem para a equipe (opcional)</label>
    <textarea class="campo-mensagem-visita" id="mensagem_visita" name="mensagem_visita" maxlength="2000" rows="10"><?= e($_POST["mensagem_visita"] ?? "") ?></textarea>
  </div>

  <div class="acoes">
    <button type="submit" class="btn btn-gold">Agendar visita</button>
  </div>
</form>

<?php if ($historico): ?>
<section class="painel glass">
  <h2>Histórico</h2>
  <ul class="lista-visitas">
    <?php foreach ($historico as $v):
        $rotulo = $rotulos[$v["status_visita"]] ?? $v["status_visita"]; ?>
      <li class="visita passada">
        <div class="visita-data">
          <b><?= date("d", strtotime($v["data_visita"])) ?></b>
          <span><?= date("m/Y", strtotime($v["data_visita"])) ?></span>
        </div>
        <div class="visita-info">
          <strong><?= e($v["titulo_imovel"]) ?></strong>
          <small><?= e($v["local_imovel"]) ?> · às <?= substr($v["hora_visita"], 0, 5) ?></small>
          <a class="btn btn-outline btn-sm" href="ConversaVisita.php?id=<?= (int)$v["id_visita"] ?>">Ver visita e mensagens</a>
        </div>
        <span class="status"><?= e($rotulo) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<?php conta_rodape(); ?>
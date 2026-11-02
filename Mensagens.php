<?php
require_once "ContaLayout.php";
exigir_login();

$idUsu = (int)$_SESSION["id_usu"];
$emailUsu = (string)($_SESSION["email_usu"] ?? "");
$c = conectar();
$st = $c->prepare(
    "SELECT id_contato, nome_contato, assunto_contato, mensagem_contato,
            status_contato, criado_em
     FROM contatos
     WHERE id_usu = ? OR (id_usu IS NULL AND email_contato = ?)
     ORDER BY criado_em DESC"
);
if (!$st) {
    error_log("Erro ao consultar mensagens da conta do cliente: " . $c->error);
    $c->close();
    http_response_code(500);
    exit("Não foi possível carregar suas mensagens.");
}
$st->bind_param("is", $idUsu, $emailUsu);
$st->execute();
$result = $st->get_result();
$mensagens = [];
while ($row = $result->fetch_assoc()) {
    $row["respostas"] = [];
    $mensagens[(int)$row["id_contato"]] = $row;
}
$st->close();

if ($mensagens) {
    $st = $c->prepare(
        "SELECT rc.id_contato, rc.resposta, rc.criado_em, f.nome_func
         FROM respostas_contatos rc
         JOIN contatos co ON co.id_contato = rc.id_contato
         JOIN funcionarios f ON f.id_func = rc.id_func
         WHERE co.id_usu = ? OR (co.id_usu IS NULL AND co.email_contato = ?)
         ORDER BY rc.criado_em, rc.id_resposta"
    );
    if (!$st) {
        error_log("Erro ao carregar respostas da conta do cliente: " . $c->error);
        $c->close();
        http_response_code(500);
        exit("Não foi possível carregar as respostas.");
    }
    $st->bind_param("is", $idUsu, $emailUsu);
    $st->execute();
    $r = $st->get_result();
    while ($row = $r->fetch_assoc()) {
        $mensagens[(int)$row["id_contato"]]["respostas"][] = $row;
    }
    $st->close();
}
$c->close();

conta_topo("Mensagens", "mensagens", "Acompanhe as conversas e respostas da equipe Velmora.");
?>
<aside class="aviso-horario glass" role="note">
  <strong>Horário de atendimento</strong>
  <p><?= e(horario_atendimento_texto()) ?> Mensagens enviadas fora desse horário serão lidas e respondidas no próximo expediente.</p>
</aside>
<?php if (!$mensagens): ?>
  <section class="painel glass vazio">
    <h2>Nenhuma mensagem por enquanto</h2>
    <p>Quando você entrar em contato com a equipe, a conversa e as respostas aparecerão aqui.</p>
    <a class="btn btn-gold" href="contato.php">Falar com a equipe</a>
  </section>
<?php else: ?>
  <div class="conta-mensagens">
  <?php foreach ($mensagens as $mensagem): ?>
    <article class="painel glass conta-mensagem">
      <div class="conta-mensagem-topo">
        <div><span class="eyebrow small"><?= e($mensagem["assunto_contato"]) ?></span><small>Enviada em <?= e(date("d/m/Y H:i", strtotime($mensagem["criado_em"]))) ?></small></div>
        <span class="status"><?= e(ucfirst($mensagem["status_contato"])) ?></span>
      </div>
      <p class="conta-mensagem-texto"><?= nl2br(e($mensagem["mensagem_contato"])) ?></p>
      <?php foreach ($mensagem["respostas"] as $resposta): ?>
        <div class="conta-resposta">
          <strong>Resposta da equipe · <?= e($resposta["nome_func"]) ?></strong>
          <small><?= e(date("d/m/Y H:i", strtotime($resposta["criado_em"]))) ?></small>
          <p><?= nl2br(e($resposta["resposta"])) ?></p>
        </div>
      <?php endforeach; ?>
      <?php if (!$mensagem["respostas"]): ?><p class="muted">A equipe ainda não respondeu. Você verá a resposta nesta página.</p><?php endif; ?>
    </article>
  <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php conta_rodape(); ?>

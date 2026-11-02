<?php
require_once "ContaLayout.php";
exigir_login();

$id_usu = (int)$_SESSION["id_usu"];
$conexao = conectar();

/* ---------- Remover dos favoritos ---------- */
if ($_SERVER["REQUEST_METHOD"] === "POST" && csrf_ok()) {
    $id_imovel = (int)($_POST["id_imovel"] ?? 0);
    $st = $conexao->prepare("DELETE FROM favoritos WHERE id_usu = ? AND id_imovel = ?");
    $st->bind_param("ii", $id_usu, $id_imovel);
    $st->execute();
    $st->close();

    flash("ok", "Imóvel removido dos favoritos.");
    header("Location: Favoritos.php");
    exit();
}

/* ---------- Listar ---------- */
$st = $conexao->prepare(
    "SELECT i.* FROM favoritos f
     JOIN imoveis i ON i.id_imovel = f.id_imovel
     WHERE f.id_usu = ?
     ORDER BY f.criado_em DESC"
);
$st->bind_param("i", $id_usu);
$st->execute();
$res = $st->get_result();
$imoveis = [];
while ($l = $res->fetch_assoc()) {
    $imoveis[] = mapear_imovel($l);
}
$st->close();
$conexao->close();

$qtd = count($imoveis);
conta_topo("Favoritos", "favoritos", $qtd ? ($qtd . ($qtd === 1 ? " imóvel salvo" : " imóveis salvos") . " por você.") : "");
?>

<?php if (!$qtd): ?>
  <div class="vazio glass">
    <h2>Você ainda não salvou nenhum imóvel</h2>
    <p>Toque no coração de um imóvel para guardá-lo aqui e voltar a ele quando quiser.</p>
    <a href="Index.php#destaques" class="btn btn-gold">Ver imóveis em destaque <svg class="ic"><use href="#i-arrow"/></svg></a>
  </div>
<?php else: ?>
  <div class="grid-imoveis">
    <?php foreach ($imoveis as $im): ?>
      <article class="card-imovel glass">
        <a href="Imovel.php?id=<?= $im["id"] ?>" class="thumb">
          <img src="<?= e($im["img"]) ?>" alt="<?= e($im["titulo"]) ?>" loading="lazy" onerror="this.remove()">
          <span class="tag <?= strtolower($im["tipo"]) ?>"><?= e($im["tipo"]) ?></span>
        </a>

        <form method="POST" action="Favoritos.php">
          <?= csrf_campo() ?>
          <input type="hidden" name="id_imovel" value="<?= $im["id"] ?>">
          <button type="submit" class="fav active" aria-label="Remover <?= e($im["titulo"]) ?> dos favoritos" title="Remover dos favoritos">
            <svg class="ic"><use href="#i-heart"/></svg>
          </button>
        </form>

        <div class="card-body">
          <h3><?= e($im["titulo"]) ?></h3>
          <?php if ($im["status"] !== "disponivel"): ?><p class="muted"><?= e(rotulo_status_imovel($im["status"])) ?> · não disponível para novas visitas</p><?php endif; ?>
          <div class="loc"><svg class="ic"><use href="#i-pin"/></svg> <?= e($im["local"]) ?></div>

          <div class="specs sm">
            <span title="Quartos"><svg class="ic"><use href="#i-bed"/></svg> <?= $im["quartos"] ?></span>
            <span title="Banheiros"><svg class="ic"><use href="#i-bath"/></svg> <?= $im["banheiros"] ?></span>
            <span title="Vagas"><svg class="ic"><use href="#i-car"/></svg> <?= $im["vagas"] ?></span>
            <span title="Área"><svg class="ic"><use href="#i-area"/></svg> <?= $im["area"] ?> m²</span>
          </div>

          <div class="price">
            R$ <?= number_format($im["preco"], 0, ",", ".") ?>
            <?php if ($im["tipo"] === "Aluguel"): ?><small>/mês</small><?php endif; ?>
          </div>

          <?php if ($im["status"] === "disponivel"): ?>
            <a href="Visitas.php?imovel=<?= $im["id"] ?>" class="btn btn-outline btn-sm card-cta">Agendar visita</a>
          <?php else: ?>
            <a href="Imovel.php?id=<?= $im["id"] ?>" class="btn btn-outline btn-sm card-cta">Ver detalhes</a>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php conta_rodape(); ?>
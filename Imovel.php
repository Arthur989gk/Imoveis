<?php
require_once "siteLayout.php";

$id = (int)($_GET["id"] ?? 0);
$c = conectar();
$st = $c->prepare("SELECT * FROM imoveis WHERE id_imovel = ?");
if (!$st) {
    error_log("Erro ao preparar consulta de detalhes do imóvel: " . $c->error);
    $c->close();
    http_response_code(500);
    exit("Não foi possível carregar os detalhes do imóvel.");
}
$st->bind_param("i", $id);
$st->execute();
$registro = $st->get_result()->fetch_assoc();
$st->close();
$c->close();
if (!$registro) {
    http_response_code(404);
    exit("Imóvel não encontrado.");
}
$imovel = mapear_imovel($registro);
$status = rotulo_status_imovel($imovel["status"]);

site_topo($imovel["titulo"]);
?>
<a class="link-arrow" href="<?= $imovel["tipo"] === "Aluguel" ? "Alugar.php" : "Comprar.php" ?>">← Voltar aos imóveis</a>
<article class="imovel-detalhe painel glass">
  <?php if ($imovel["img"]): ?><img class="imovel-detalhe-foto" src="<?= e($imovel["img"]) ?>" alt="<?= e($imovel["titulo"]) ?>"><?php endif; ?>
  <div class="imovel-detalhe-topo">
    <div><span class="eyebrow small"><?= e($imovel["tipo"]) ?> · <?= e($status) ?></span><h1><?= e($imovel["titulo"]) ?></h1><p class="loc"><?= e($imovel["local"]) ?></p></div>
    <strong class="imovel-detalhe-preco">R$ <?= number_format($imovel["preco"], 2, ",", ".") ?><?= $imovel["tipo"] === "Aluguel" ? " / mês" : "" ?></strong>
  </div>
  <div class="specs imovel-detalhe-specs">
    <span><?= $imovel["quartos"] ?> quartos</span><span><?= $imovel["banheiros"] ?> banheiros</span><span><?= $imovel["vagas"] ?> vagas</span><span><?= $imovel["area"] ?> m²</span>
  </div>
  <section class="imovel-detalhe-descricao"><h2>Sobre este imóvel</h2><p><?= $imovel["descricao"] !== "" ? nl2br(e($imovel["descricao"])) : "Entre em contato com nossa equipe para saber mais detalhes sobre este imóvel." ?></p></section>
  <?php if ($imovel["status"] === "disponivel"): ?>
    <div class="imovel-detalhe-acoes">
      <?php if (logado()): ?><button type="button" class="fav" data-id="<?= $imovel["id"] ?>" aria-pressed="false" aria-label="Favoritar <?= e($imovel["titulo"]) ?>"><svg class="ic"><use href="#i-heart"/></svg> Favoritar</button><?php endif; ?>
      <a href="Visitas.php?imovel=<?= $imovel["id"] ?>" class="btn btn-gold">Agendar visita</a>
    </div>
  <?php else: ?>
    <p class="alert">Este imóvel não está disponível para novas visitas.</p>
  <?php endif; ?>
</article>
<?php site_rodape(); ?>

<?php
require_once "siteLayout.php";

$c = conectar();
$r = $c->query(
    "SELECT * FROM imoveis
     WHERE status_imovel = 'disponivel'
     ORDER BY destaque_imovel DESC, id_imovel DESC
     LIMIT 100"
);
if (!$r) {
    error_log("Erro ao carregar catálogo público de imóveis: " . $c->error);
    $c->close();
    http_response_code(500);
    exit("Não foi possível carregar os imóveis. Execute migracao_painel_funcionarios.sql no banco velmoraimoveis.");
}
$imoveis = [];
while ($row = $r->fetch_assoc()) {
    $imoveis[] = mapear_imovel($row);
}
$c->close();

site_topo("Todos os imóveis");
?>
<div class="pagina-topo">
  <span class="eyebrow small">Portfólio Velmora</span>
  <h1>Encontre seu <em>próximo lugar</em></h1>
  <p>Consulte todos os imóveis disponíveis para compra ou locação.</p>
</div>
<?php if (!$imoveis): ?>
  <div class="vazio glass"><h2>Nenhum imóvel disponível no momento</h2><p>Volte em breve para conferir novas opções.</p></div>
<?php else: ?>
  <div class="grid-imoveis">
    <?php foreach ($imoveis as $im): ?>
      <article class="card-imovel glass">
        <a href="Imovel.php?id=<?= $im["id"] ?>" class="thumb">
          <?php if ($im["img"]): ?><img src="<?= e($im["img"]) ?>" alt="<?= e($im["titulo"]) ?>" loading="lazy" onerror="this.remove()"><?php endif; ?>
          <span class="tag <?= strtolower($im["tipo"]) ?>"><?= e($im["tipo"]) ?></span>
        </a>
        <button type="button" class="fav" data-id="<?= $im["id"] ?>" aria-pressed="false" aria-label="Favoritar <?= e($im["titulo"]) ?>"><svg class="ic"><use href="#i-heart"/></svg></button>
        <div class="card-body">
          <h3><?= e($im["titulo"]) ?></h3>
          <div class="loc"><svg class="ic"><use href="#i-pin"/></svg> <?= e($im["local"]) ?></div>
          <div class="specs sm"><span><?= $im["quartos"] ?> quartos</span><span><?= $im["banheiros"] ?> banheiros</span><span><?= $im["vagas"] ?> vagas</span><span><?= $im["area"] ?> m²</span></div>
          <div class="price">R$ <?= number_format($im["preco"], 2, ",", ".") ?><?php if ($im["tipo"] === "Aluguel"): ?><small>/mês</small><?php endif; ?></div>
          <a href="Imovel.php?id=<?= $im["id"] ?>" class="btn btn-outline btn-sm card-cta">Ver detalhes</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php site_rodape(); ?>

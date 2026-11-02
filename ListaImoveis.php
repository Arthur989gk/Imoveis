<?php
require_once "SiteLayout.php";

/* Página de listagem compartilhada por Comprar.php (Venda) e Alugar.php (Aluguel) */
function listagem_imoveis($tipo, $titulo, $ativo, $subtitulo) {

    $busca = trim($_GET["busca"] ?? "");
    $quartos = (int)($_GET["quartos"] ?? 0);
    $precoMax = (float)str_replace(",", ".", $_GET["preco_max"] ?? 0);
    $ordem = $_GET["ordem"] ?? "recentes";

    $ordens = [
        "recentes"   => "id_imovel DESC",
        "menor"      => "preco_imovel ASC",
        "maior"      => "preco_imovel DESC",
        "maior_area" => "area_imovel DESC",
    ];
    if (!isset($ordens[$ordem])) $ordem = "recentes";

    $imoveis = [];
    $erroBanco = false;

    try {
        $c = conectar();

        $sql = "SELECT * FROM imoveis WHERE tipo_imovel = ? AND status_imovel = 'disponivel'";
        $tipos = "s";
        $params = [$tipo];

        if ($busca !== "") {
            $sql .= " AND (titulo_imovel LIKE ? OR local_imovel LIKE ?)";
            $like = "%" . $busca . "%";
            $tipos .= "ss";
            $params[] = $like;
            $params[] = $like;
        }
        if ($quartos > 0) {
            $sql .= " AND quartos_imovel >= ?";
            $tipos .= "i";
            $params[] = $quartos;
        }
        if ($precoMax > 0) {
            $sql .= " AND preco_imovel <= ?";
            $tipos .= "d";
            $params[] = $precoMax;
        }
        $sql .= " ORDER BY " . $ordens[$ordem] . " LIMIT 60";

        $st = $c->prepare($sql);
        $st->bind_param($tipos, ...$params);
        $st->execute();
        $res = $st->get_result();
        while ($l = $res->fetch_assoc()) {
            $imoveis[] = mapear_imovel($l);
        }
        $st->close();
        $c->close();
    } catch (Throwable $ex) {
        error_log("Erro ao consultar catálogo de imóveis: " . $ex->getMessage());
        $erroBanco = true;
    }

    $filtrado = $busca !== "" || $quartos > 0 || $precoMax > 0;
    $arquivo = $tipo === "Venda" ? "Comprar.php" : "Alugar.php";
    $rotuloPreco = $tipo === "Aluguel" ? "Aluguel máximo (R$/mês)" : "Preço máximo (R$)";

    site_topo($titulo, $ativo);
    ?>
  <div class="pagina-topo">
    <span class="eyebrow small"><?= $tipo === "Venda" ? "Imóveis à venda" : "Imóveis para alugar" ?></span>
    <h1><?= e($titulo) ?></h1>
    <p><?= e($subtitulo) ?></p>
  </div>

  <form class="filtros glass" method="GET" action="<?= $arquivo ?>">
    <div class="input-group busca">
      <label for="busca">Buscar</label>
      <input type="text" id="busca" name="busca" value="<?= e($busca) ?>" placeholder="Bairro, cidade ou nome do imóvel">
    </div>
    <div class="input-group">
      <label for="quartos">Quartos</label>
      <select id="quartos" name="quartos">
        <option value="0">Qualquer</option>
        <?php for ($q = 1; $q <= 4; $q++): ?>
          <option value="<?= $q ?>" <?= $quartos === $q ? "selected" : "" ?>><?= $q ?>+</option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="input-group">
      <label for="preco_max"><?= e($rotuloPreco) ?></label>
      <input type="number" id="preco_max" name="preco_max" min="0" step="any" value="<?= $precoMax > 0 ? e($precoMax) : "" ?>" placeholder="Sem limite">
    </div>
    <div class="input-group">
      <label for="ordem">Ordenar</label>
      <select id="ordem" name="ordem">
        <option value="recentes" <?= $ordem === "recentes" ? "selected" : "" ?>>Mais recentes</option>
        <option value="menor" <?= $ordem === "menor" ? "selected" : "" ?>>Menor preço</option>
        <option value="maior" <?= $ordem === "maior" ? "selected" : "" ?>>Maior preço</option>
        <option value="maior_area" <?= $ordem === "maior_area" ? "selected" : "" ?>>Maior área</option>
      </select>
    </div>
    <button type="submit" class="btn btn-gold">Filtrar</button>
  </form>

  <?php if ($erroBanco): ?>
    <?= alerta("erro", "Não foi possível carregar os imóveis. Confira se o banco velmoraimoveis está ativo e execute migracao_painel_funcionarios.sql no phpMyAdmin.") ?>
  <?php else: ?>
    <div class="resultado-info">
      <span><?= count($imoveis) ?> <?= count($imoveis) === 1 ? "imóvel encontrado" : "imóveis encontrados" ?></span>
      <?php if ($filtrado): ?><a href="<?= $arquivo ?>">Limpar filtros</a><?php endif; ?>
    </div>

    <?php if (!$imoveis): ?>
      <div class="vazio glass">
        <h2>Nenhum imóvel encontrado</h2>
        <p><?= $filtrado ? "Tente buscar por outro bairro ou aumentar o valor máximo." : "Ainda não há imóveis nesta categoria. Volte em breve." ?></p>
        <?php if ($filtrado): ?><a href="<?= $arquivo ?>" class="btn btn-gold">Limpar filtros</a><?php endif; ?>
      </div>
    <?php else: ?>
      <div class="grid-imoveis">
        <?php foreach ($imoveis as $im): ?>
          <article class="card-imovel glass">
            <a href="Imovel.php?id=<?= $im["id"] ?>" class="thumb">
              <img src="<?= e($im["img"]) ?>" alt="<?= e($im["titulo"]) ?>" loading="lazy" onerror="this.remove()">
              <span class="tag <?= strtolower($im["tipo"]) ?>"><?= e($im["tipo"]) ?></span>
            </a>
            <button type="button" class="fav" data-id="<?= $im["id"] ?>" aria-pressed="false" aria-label="Favoritar <?= e($im["titulo"]) ?>">
              <svg class="ic"><use href="#i-heart"/></svg>
            </button>
            <div class="card-body">
              <h3><?= e($im["titulo"]) ?></h3>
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
              <a href="Visitas.php?imovel=<?= $im["id"] ?>" class="btn btn-outline btn-sm card-cta">Agendar visita</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
<?php
    site_rodape();
}
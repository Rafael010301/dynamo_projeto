<?php
/**
 * chave.php
 * Chaveamento Mata-Mata Público (Semifinais e Final) em CSS Puro
 * Projeto: Copa Interclasse Handebol ("Dynamo")
 */

require_once __DIR__ . '/core/bootstrap.php';

$tituloPagina = 'Chaveamento Mata-Mata';
require_once __DIR__ . '/includes/header.php';

$db = Database::getConnection();
$partidaModel = new PartidaModel($db);

$edicoes = $db->query("SELECT id, ano, nome, status FROM edicoes ORDER BY ano DESC")->fetchAll();
$edicaoId = (int)($_GET['edicao_id'] ?? 0);
if ($edicaoId <= 0 && !empty($edicoes)) {
    foreach ($edicoes as $e) {
        if ($e['status'] === 'andamento') {
            $edicaoId = (int)$e['id'];
            break;
        }
    }
    if ($edicaoId <= 0) {
        $edicaoId = (int)$edicoes[0]['id'];
    }
}

$semifinais = $edicaoId > 0 ? $partidaModel->listarPorEdicao($edicaoId, PartidaModel::FASE_SEMIFINAL) : [];
$finais     = $edicaoId > 0 ? $partidaModel->listarPorEdicao($edicaoId, PartidaModel::FASE_FINAL) : [];

// Projeção automática caso semifinais ainda não tenham sido geradas
$stmtA = $db->prepare("SELECT * FROM vw_classificacao WHERE edicao_id = :id AND grupo = 'A' ORDER BY P DESC, SG DESC, GP DESC, equipe ASC LIMIT 2");
$stmtA->execute([':id' => $edicaoId]);
$topA = $stmtA->fetchAll();

$stmtB = $db->prepare("SELECT * FROM vw_classificacao WHERE edicao_id = :id AND grupo = 'B' ORDER BY P DESC, SG DESC, GP DESC, equipe ASC LIMIT 2");
$stmtB->execute([':id' => $edicaoId]);
$topB = $stmtB->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="h3 fw-bold dynamo-heading mb-1">
            <i class="bi bi-diagram-3-fill text-dynamo-orange me-2"></i>Chaveamento Mata-Mata
        </h2>
        <p class="text-body-secondary mb-0">Cruzamento olímpico oficial: 1º Grupo A × 2º Grupo B e 1º Grupo B × 2º Grupo A.</p>
    </div>

    <?php if (count($edicoes) > 1): ?>
        <form method="GET" action="<?= $baseUrl ?>/chave.php" class="d-flex align-items-center gap-2">
            <label class="form-label mb-0 small fw-semibold text-body-secondary">Edição:</label>
            <select name="edicao_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($edicoes as $ed): ?>
                    <option value="<?= (int)$ed['id'] ?>" <?= (int)$ed['id'] === $edicaoId ? 'selected' : '' ?>>
                        <?= htmlspecialchars($ed['nome'], ENT_QUOTES, 'UTF-8') ?> (<?= (int)$ed['ano'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    <?php endif; ?>
</div>

<div class="dynamo-card p-4">
    <div class="dynamo-bracket">
        <!-- Coluna Semifinais -->
        <div class="dynamo-bracket-round">
            <div class="small text-uppercase fw-bold text-dynamo-orange mb-1">
                <i class="bi bi-lightning-charge-fill me-1"></i>Semifinais
            </div>

            <?php if (!empty($semifinais)): ?>
                <?php foreach ($semifinais as $idx => $sf): ?>
                    <div class="dynamo-match-node">
                        <div class="d-flex justify-content-between align-items-center small text-body-secondary mb-2">
                            <span>Semifinal <?= $idx + 1 ?></span>
                            <span class="badge <?= $sf['status'] === 'encerrada' ? 'bg-success-subtle text-success' : ($sf['status'] === 'andamento' ? 'bg-danger-subtle text-danger' : 'bg-secondary-subtle text-body-secondary') ?>">
                                <?= htmlspecialchars(ucfirst($sf['status']), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center py-1">
                            <span class="fw-semibold"><?= htmlspecialchars($sf['equipe_casa_nome'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="dynamo-score fw-bold fs-5"><?= (int)$sf['gols_casa'] ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center py-1 border-top border-secondary-subtle mt-1 pt-1">
                            <span class="fw-semibold"><?= htmlspecialchars($sf['equipe_visitante_nome'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="dynamo-score fw-bold fs-5"><?= (int)$sf['gols_visitante'] ?></span>
                        </div>
                        <?php if ($sf['placar_casa_7m'] !== null || $sf['placar_visitante_7m'] !== null): ?>
                            <div class="small text-dynamo-cyan mt-1">
                                7m: <?= (int)$sf['placar_casa_7m'] ?> × <?= (int)$sf['placar_visitante_7m'] ?>
                            </div>
                        <?php endif; ?>
                        <div class="mt-2 pt-2 border-top border-secondary-subtle d-flex justify-content-between align-items-center small text-body-secondary">
                            <span><?= date('d/m/Y', strtotime($sf['data'])) ?> &bull; <?= substr($sf['horario'], 0, 5) ?></span>
                            <a href="<?= $baseUrl ?>/partida.php?id=<?= (int)$sf['id'] ?>" class="text-dynamo-cyan text-decoration-none">Detalhes <i class="bi bi-arrow-right"></i></a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="dynamo-match-node">
                    <div class="small text-body-secondary mb-2">Semifinal 1 (Projeção)</div>
                    <div class="d-flex justify-content-between py-1">
                        <span>1º A: <strong><?= htmlspecialchars($topA[0]['equipe'] ?? 'A definir', ENT_QUOTES, 'UTF-8') ?></strong></span>
                        <span class="text-body-secondary">-</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-top border-secondary-subtle mt-1 pt-1">
                        <span>2º B: <strong><?= htmlspecialchars($topB[1]['equipe'] ?? 'A definir', ENT_QUOTES, 'UTF-8') ?></strong></span>
                        <span class="text-body-secondary">-</span>
                    </div>
                </div>
                <div class="dynamo-match-node">
                    <div class="small text-body-secondary mb-2">Semifinal 2 (Projeção)</div>
                    <div class="d-flex justify-content-between py-1">
                        <span>1º B: <strong><?= htmlspecialchars($topB[0]['equipe'] ?? 'A definir', ENT_QUOTES, 'UTF-8') ?></strong></span>
                        <span class="text-body-secondary">-</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-top border-secondary-subtle mt-1 pt-1">
                        <span>2º A: <strong><?= htmlspecialchars($topA[1]['equipe'] ?? 'A definir', ENT_QUOTES, 'UTF-8') ?></strong></span>
                        <span class="text-body-secondary">-</span>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Coluna Final -->
        <div class="dynamo-bracket-round">
            <div class="small text-uppercase fw-bold text-dynamo-cyan mb-1">
                <i class="bi bi-trophy-fill me-1"></i>Grande Final
            </div>

            <?php if (!empty($finais)): ?>
                <?php $fn = $finais[0]; ?>
                <div class="dynamo-match-node is-final">
                    <div class="d-flex justify-content-between align-items-center small text-body-secondary mb-2">
                        <span>Final Oficial</span>
                        <span class="badge <?= $fn['status'] === 'encerrada' ? 'bg-success-subtle text-success' : 'bg-info-subtle text-info' ?>">
                            <?= htmlspecialchars(ucfirst($fn['status']), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-1">
                        <span class="fw-bold"><?= htmlspecialchars($fn['equipe_casa_nome'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="dynamo-score fw-bold fs-4 text-dynamo-orange"><?= (int)$fn['gols_casa'] ?></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-1 border-top border-secondary-subtle mt-1 pt-1">
                        <span class="fw-bold"><?= htmlspecialchars($fn['equipe_visitante_nome'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="dynamo-score fw-bold fs-4 text-dynamo-orange"><?= (int)$fn['gols_visitante'] ?></span>
                    </div>
                    <?php if ($fn['placar_casa_7m'] !== null || $fn['placar_visitante_7m'] !== null): ?>
                        <div class="small text-dynamo-cyan mt-1">
                            7m: <?= (int)$fn['placar_casa_7m'] ?> × <?= (int)$fn['placar_visitante_7m'] ?>
                        </div>
                    <?php endif; ?>
                    <div class="mt-2 pt-2 border-top border-secondary-subtle d-flex justify-content-between align-items-center small text-body-secondary">
                        <span><?= date('d/m/Y', strtotime($fn['data'])) ?> &bull; <?= substr($fn['horario'], 0, 5) ?></span>
                        <a href="<?= $baseUrl ?>/partida.php?id=<?= (int)$fn['id'] ?>" class="text-dynamo-cyan text-decoration-none">Súmula <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            <?php else: ?>
                <div class="dynamo-match-node is-final">
                    <div class="small text-body-secondary mb-2">Final Oficial</div>
                    <div class="py-1 text-body-secondary">Vencedor Semifinal 1</div>
                    <div class="py-1 border-top border-secondary-subtle mt-1 pt-1 text-body-secondary">Vencedor Semifinal 2</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

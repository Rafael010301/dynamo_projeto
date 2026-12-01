<?php
/**
 * admin/fases.php
 * Gestão de Fases e Geração Automática de Semifinais (1º A x 2º B e 1º B x 2º A) e Final
 * Projeto: Copa Interclasse Handebol ("Dynamo")
 */

require_once __DIR__ . '/../includes/protege.php';
require_once __DIR__ . '/../core/bootstrap.php';

$db = Database::getConnection();
$partidaModel = new PartidaModel($db);

$edicoes = $db->query("SELECT id, ano, nome, status FROM edicoes ORDER BY ano DESC")->fetchAll();
$edicaoId = (int)($_GET['edicao_id'] ?? $_POST['edicao_id'] ?? 0);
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $redirect = AuthMiddleware::getBaseUrl() . "/admin/fases.php?edicao_id={$edicaoId}";

    try {
        $stmtEd = $db->prepare("SELECT status FROM edicoes WHERE id = :id");
        $stmtEd->execute([':id' => $edicaoId]);
        $edRow = $stmtEd->fetch();
        if (!$edRow || $edRow['status'] === 'encerrada') {
            throw new RuntimeException('Edição encerrada ou inválida: geração de fases bloqueada.');
        }

        if ($acao === 'gerar_semifinais') {
            if (!$partidaModel->todasPartidasEncerradas($edicaoId, PartidaModel::FASE_GRUPOS)) {
                throw new RuntimeException('RE07: Encerre todas as partidas da Fase de Grupos antes de gerar as Semifinais.');
            }

            $existentes = $partidaModel->listarPorEdicao($edicaoId, PartidaModel::FASE_SEMIFINAL);
            if (!empty($existentes)) {
                throw new RuntimeException('As semifinais já foram geradas para esta edição.');
            }

            $stmtA = $db->prepare("SELECT equipe_id, equipe FROM vw_classificacao WHERE edicao_id = :id AND grupo = 'A' ORDER BY P DESC, SG DESC, GP DESC, equipe ASC LIMIT 2");
            $stmtA->execute([':id' => $edicaoId]);
            $topA = $stmtA->fetchAll();

            $stmtB = $db->prepare("SELECT equipe_id, equipe FROM vw_classificacao WHERE edicao_id = :id AND grupo = 'B' ORDER BY P DESC, SG DESC, GP DESC, equipe ASC LIMIT 2");
            $stmtB->execute([':id' => $edicaoId]);
            $topB = $stmtB->fetchAll();

            if (count($topA) < 2 || count($topB) < 2) {
                throw new RuntimeException('É necessário ter pelo menos 2 equipes classificadas em cada grupo (A e B).');
            }

            $dataBase = trim((string)($_POST['data'] ?? date('Y-m-d')));
            $quadra   = (int)($_POST['quadra'] ?? 1);

            $partidaModel->agendar([
                'edicao_id' => $edicaoId,
                'fase' => PartidaModel::FASE_SEMIFINAL,
                'data' => $dataBase,
                'horario' => '14:00:00',
                'quadra' => $quadra,
                'equipe_casa_id' => (int)$topA[0]['equipe_id'],
                'equipe_visitante_id' => (int)$topB[1]['equipe_id'],
            ]);

            $partidaModel->agendar([
                'edicao_id' => $edicaoId,
                'fase' => PartidaModel::FASE_SEMIFINAL,
                'data' => $dataBase,
                'horario' => '15:00:00',
                'quadra' => $quadra,
                'equipe_casa_id' => (int)$topB[0]['equipe_id'],
                'equipe_visitante_id' => (int)$topA[1]['equipe_id'],
            ]);

            AuthMiddleware::setFlash('sucesso', 'Semifinais geradas automaticamente (1º A × 2º B e 1º B × 2º A)!');
        }
    } catch (Throwable $e) {
        AuthMiddleware::setFlash('erro', $e->getMessage());
    }

    header("Location: {$redirect}");
    exit;
}

$tituloPagina = 'Fases & Mata-Mata';
require_once __DIR__ . '/../includes/header.php';

$semifinais = $edicaoId > 0 ? $partidaModel->listarPorEdicao($edicaoId, PartidaModel::FASE_SEMIFINAL) : [];
$gruposEncerrados = $edicaoId > 0 && $partidaModel->todasPartidasEncerradas($edicaoId, PartidaModel::FASE_GRUPOS);
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="h3 fw-bold dynamo-heading mb-1">
            <i class="bi bi-diagram-3-fill text-dynamo-orange me-2"></i>Fases & Chaveamento
        </h2>
        <p class="text-body-secondary mb-0">Geração automática do mata-mata após encerramento da Fase de Grupos (RE07).</p>
    </div>

    <?php if (count($edicoes) > 1): ?>
        <form method="GET" action="<?= $baseUrl ?>/admin/fases.php" class="d-flex align-items-center gap-2">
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

<div class="dynamo-card p-4 mb-4">
    <h5 class="dynamo-heading fw-bold mb-3">Gerar Semifinais (1º A × 2º B e 1º B × 2º A)</h5>
    <form method="POST" action="<?= $baseUrl ?>/admin/fases.php" class="row g-3 align-items-end">
        <input type="hidden" name="acao" value="gerar_semifinais">
        <input type="hidden" name="edicao_id" value="<?= $edicaoId ?>">
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Data dos Jogos</label>
            <input type="date" name="data" class="form-control" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Quadra</label>
            <input type="number" name="quadra" class="form-control" value="1" min="1" max="5" required>
        </div>
        <div class="col-md-5">
            <button type="submit" class="btn btn-dynamo w-100" <?= (!$gruposEncerrados || !empty($semifinais)) ? 'disabled' : '' ?>>
                <i class="bi bi-magic me-1"></i>Gerar Semifinais Automaticamente
            </button>
        </div>
    </form>
    <?php if (!$gruposEncerrados): ?>
        <div class="small text-warning mt-2">
            <i class="bi bi-info-circle me-1"></i>Existem partidas pendentes na Fase de Grupos. Encerre-as antes de gerar as semifinais.
        </div>
    <?php endif; ?>
</div>

<div class="dynamo-card p-4">
    <h5 class="dynamo-heading fw-bold mb-3">Semifinais Agendadas</h5>
    <?php if (empty($semifinais)): ?>
        <p class="text-body-secondary mb-0">Nenhuma semifinal gerada ainda para esta edição.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Data / Hora</th>
                        <th>Confronto</th>
                        <th>Status</th>
                        <th class="text-end">Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($semifinais as $sf): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($sf['data'])) ?> <?= substr($sf['horario'], 0, 5) ?></td>
                            <td class="fw-semibold">
                                <?= htmlspecialchars($sf['equipe_casa_nome'], ENT_QUOTES, 'UTF-8') ?>
                                <span class="text-dynamo-orange mx-1"><?= (int)$sf['gols_casa'] ?> × <?= (int)$sf['gols_visitante'] ?></span>
                                <?= htmlspecialchars($sf['equipe_visitante_nome'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars(ucfirst($sf['status']), ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="text-end">
                                <a href="<?= $baseUrl ?>/mesario/sumula.php?id=<?= (int)$sf['id'] ?>" class="btn btn-sm btn-outline-info">Súmula</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

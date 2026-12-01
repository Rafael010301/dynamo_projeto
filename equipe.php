<?php
/**
 * equipe.php
 * Página Pública de Perfil e Elenco da Equipe
 * Projeto: Copa Interclasse Handebol ("Dynamo")
 */

require_once __DIR__ . '/core/bootstrap.php';

$tituloPagina = 'Perfil da Equipe';
require_once __DIR__ . '/includes/header.php';

$equipeId = (int)($_GET['id'] ?? 0);
$db = Database::getConnection();
$equipeModel = new EquipeModel($db);
$equipe = $equipeId > 0 ? $equipeModel->buscarPorId($equipeId) : null;

if (!$equipe): ?>
    <div class="dynamo-card p-5 text-center">
        <i class="bi bi-shield-exclamation text-dynamo-orange display-4 mb-3"></i>
        <h3 class="dynamo-heading">Equipe não encontrada</h3>
        <p class="text-body-secondary mb-4">Selecione uma equipe válida na lista de equipes participantes.</p>
        <a href="<?= $baseUrl ?>/equipes.php" class="btn btn-dynamo">Ver Equipes</a>
    </div>
<?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
endif;

$stmtJog = $db->prepare("
    SELECT j.*,
           (SELECT COUNT(*) FROM eventos_sumula es WHERE es.jogador_id = j.id AND es.tipo = 'gol') AS total_gols
    FROM jogadores j
    WHERE j.equipe_id = :id
    ORDER BY j.numero_camisa ASC, j.nome ASC
");
$stmtJog->execute([':id' => $equipeId]);
$jogadores = $stmtJog->fetchAll();
?>

<div class="mb-3">
    <a href="<?= $baseUrl ?>/equipes.php?edicao_id=<?= (int)$equipe['edicao_id'] ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Voltar às Equipes
    </a>
</div>

<div class="dynamo-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <span class="badge bg-info-subtle text-info border border-info-subtle mb-2">
                <?= htmlspecialchars($equipe['edicao_nome'], ENT_QUOTES, 'UTF-8') ?> &bull; Grupo <?= htmlspecialchars($equipe['grupo'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
            </span>
            <h2 class="h3 fw-bold dynamo-heading mb-1"><?= htmlspecialchars($equipe['nome'], ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="text-body-secondary mb-0">
                Turma: <strong><?= htmlspecialchars($equipe['turma'], ENT_QUOTES, 'UTF-8') ?></strong> &bull;
                Uniforme: <strong><?= htmlspecialchars($equipe['cor_uniforme'], ENT_QUOTES, 'UTF-8') ?></strong>
            </p>
        </div>
        <div class="text-end">
            <div class="small text-body-secondary">Atletas Aptos</div>
            <div class="dynamo-score fs-3 fw-bold text-dynamo-orange"><?= (int)$equipe['total_jogadores_aptos'] ?></div>
        </div>
    </div>
</div>

<div class="dynamo-card p-4">
    <h4 class="h5 fw-bold dynamo-heading mb-3">
        <i class="bi bi-people-fill text-dynamo-cyan me-2"></i>Elenco Inscrito
    </h4>
    <?php if (empty($jogadores)): ?>
        <p class="text-body-secondary mb-0">Nenhum atleta inscrito nesta equipe.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 80px;">Camisa</th>
                        <th>Nome</th>
                        <th>RM</th>
                        <th class="text-center">Gols</th>
                        <th class="text-end">Situação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jogadores as $j): ?>
                        <tr>
                            <td class="fw-bold text-dynamo-orange">#<?= (int)$j['numero_camisa'] ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($j['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-body-secondary"><?= htmlspecialchars($j['rm'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-center fw-bold"><?= (int)$j['total_gols'] ?></td>
                            <td class="text-end">
                                <span class="badge <?= $j['situacao'] === 'ativo' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-body-secondary' ?>">
                                    <?= htmlspecialchars(ucfirst($j['situacao']), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

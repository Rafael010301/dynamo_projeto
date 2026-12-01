<?php
/**
 * partida.php
 * Página Pública de Detalhes e Súmula da Partida
 * Projeto: Copa Interclasse Handebol ("Dynamo")
 */

require_once __DIR__ . '/core/bootstrap.php';

$tituloPagina = 'Detalhes da Partida';
require_once __DIR__ . '/includes/header.php';

$partidaId = (int)($_GET['id'] ?? 0);
$partidaModel = new PartidaModel();
$partida = $partidaId > 0 ? $partidaModel->buscarPorId($partidaId) : null;

if (!$partida): ?>
    <div class="dynamo-card p-5 text-center">
        <i class="bi bi-exclamation-circle text-dynamo-orange display-4 mb-3"></i>
        <h3 class="dynamo-heading">Partida não encontrada</h3>
        <p class="text-body-secondary mb-4">O identificador informado não corresponde a nenhuma partida cadastrada.</p>
        <a href="<?= $baseUrl ?>/jogos.php" class="btn btn-dynamo">Voltar para Jogos</a>
    </div>
<?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
endif;

$eventos = $partidaModel->obterEventos($partidaId);
?>

<div class="mb-3">
    <a href="<?= $baseUrl ?>/jogos.php?edicao_id=<?= (int)$partida['edicao_id'] ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Voltar aos Jogos
    </a>
</div>

<div class="dynamo-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom">
        <div>
            <span class="badge bg-info-subtle text-info border border-info-subtle text-uppercase me-2">
                <?= htmlspecialchars($partida['fase'], ENT_QUOTES, 'UTF-8') ?>
                <?= !empty($partida['grupo']) ? '• Grupo ' . htmlspecialchars($partida['grupo'], ENT_QUOTES, 'UTF-8') : '' ?>
            </span>
            <span class="text-body-secondary small">
                <?= htmlspecialchars($partida['edicao_nome'], ENT_QUOTES, 'UTF-8') ?> &bull;
                <?= date('d/m/Y', strtotime($partida['data'])) ?> às <?= substr($partida['horario'], 0, 5) ?> &bull;
                Quadra <?= (int)$partida['quadra'] ?>
            </span>
        </div>
        <span class="badge <?= $partida['status'] === 'encerrada' ? 'bg-success' : ($partida['status'] === 'andamento' ? 'bg-danger' : 'bg-secondary') ?>">
            <?= htmlspecialchars(strtoupper($partida['status']), ENT_QUOTES, 'UTF-8') ?>
        </span>
    </div>

    <div class="row align-items-center text-center g-3 py-2">
        <div class="col-md-4">
            <a href="<?= $baseUrl ?>/equipe.php?id=<?= (int)$partida['equipe_casa_id'] ?>" class="text-decoration-none text-body">
                <h3 class="h4 fw-bold dynamo-heading mb-1"><?= htmlspecialchars($partida['equipe_casa_nome'], ENT_QUOTES, 'UTF-8') ?></h3>
            </a>
            <div class="small text-body-secondary"><?= htmlspecialchars($partida['equipe_casa_turma'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($partida['equipe_casa_cor'], ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="col-md-4">
            <div class="dynamo-score display-4 fw-extrabold text-dynamo-orange">
                <?= (int)$partida['gols_casa'] ?> <span class="text-body-secondary fs-3">×</span> <?= (int)$partida['gols_visitante'] ?>
            </div>
            <?php if ($partida['placar_casa_7m'] !== null || $partida['placar_visitante_7m'] !== null): ?>
                <div class="small text-dynamo-cyan fw-semibold mt-1">
                    Tiros de 7m: <?= (int)$partida['placar_casa_7m'] ?> × <?= (int)$partida['placar_visitante_7m'] ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-md-4">
            <a href="<?= $baseUrl ?>/equipe.php?id=<?= (int)$partida['equipe_visitante_id'] ?>" class="text-decoration-none text-body">
                <h3 class="h4 fw-bold dynamo-heading mb-1"><?= htmlspecialchars($partida['equipe_visitante_nome'], ENT_QUOTES, 'UTF-8') ?></h3>
            </a>
            <div class="small text-body-secondary"><?= htmlspecialchars($partida['equipe_visitante_turma'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($partida['equipe_visitante_cor'], ENT_QUOTES, 'UTF-8') ?></div>
        </div>
    </div>
</div>

<div class="dynamo-card p-4">
    <h4 class="h5 fw-bold dynamo-heading mb-3">
        <i class="bi bi-list-ul text-dynamo-cyan me-2"></i>Linha do Tempo da Súmula
    </h4>

    <?php if (empty($eventos)): ?>
        <p class="text-body-secondary mb-0">Nenhum lance registrado até o momento.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 90px;">Minuto</th>
                        <th>Equipe</th>
                        <th>Atleta</th>
                        <th>Evento</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($eventos as $ev): ?>
                        <tr>
                            <td class="fw-bold text-dynamo-orange"><?= (int)$ev['minuto'] ?>'</td>
                            <td><?= htmlspecialchars($ev['equipe_nome'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>#<?= (int)$ev['jogador_numero'] ?> <?= htmlspecialchars($ev['jogador_nome'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php
                                $badge = match ($ev['tipo']) {
                                    'gol'             => '<span class="badge bg-success-subtle text-success border border-success-subtle">Gol</span>',
                                    'exclusao_2min'   => '<span class="badge bg-warning-subtle text-warning border border-warning-subtle">Exclusão 2 min</span>',
                                    'cartao_amarelo'  => '<span class="badge bg-warning text-dark">Cartão Amarelo</span>',
                                    'cartao_vermelho' => '<span class="badge bg-danger">Cartão Vermelho</span>',
                                    default           => htmlspecialchars($ev['tipo'], ENT_QUOTES, 'UTF-8'),
                                };
                                echo $badge;
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

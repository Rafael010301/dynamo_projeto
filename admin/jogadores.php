<?php
/**
 * admin/jogadores.php
 * Gestão de Atletas por Equipe (RN05: 7 a 14 atletas, camisa única, bloqueio em edição encerrada)
 * Projeto: Copa Interclasse Handebol ("Dynamo")
 */

require_once __DIR__ . '/../includes/protege.php';
require_once __DIR__ . '/../core/bootstrap.php';

$db = Database::getConnection();
$equipeModel = new EquipeModel($db);

$equipeIdFiltro = (int)($_GET['equipe_id'] ?? $_POST['equipe_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $equipeId = (int)($_POST['equipe_id'] ?? 0);
    $redirect = AuthMiddleware::getBaseUrl() . '/admin/jogadores.php' . ($equipeId > 0 ? "?equipe_id={$equipeId}" : '');

    try {
        if ($equipeId > 0) {
            $eq = $equipeModel->buscarPorId($equipeId);
            if (!$eq) {
                throw new RuntimeException('Equipe não encontrada.');
            }
            if (($eq['edicao_status'] ?? '') === 'encerrada') {
                throw new RuntimeException('Edição encerrada: não é permitido alterar atletas.');
            }
        }

        if ($acao === 'cadastrar') {
            $nome   = trim((string)($_POST['nome'] ?? ''));
            $rm     = trim((string)($_POST['rm'] ?? ''));
            $camisa = (int)($_POST['numero_camisa'] ?? 0);

            if ($equipeId <= 0 || $nome === '' || $rm === '' || $camisa <= 0 || $camisa > 99) {
                throw new InvalidArgumentException('Preencha equipe, nome, RM e camisa (1 a 99).');
            }

            $stmtCnt = $db->prepare("SELECT COUNT(*) FROM jogadores WHERE equipe_id = :eq");
            $stmtCnt->execute([':eq' => $equipeId]);
            if ((int)$stmtCnt->fetchColumn() >= EquipeModel::MAX_JOGADORES) {
                throw new RuntimeException('RN05: Limite máximo de ' . EquipeModel::MAX_JOGADORES . ' atletas por equipe atingido.');
            }

            $stmt = $db->prepare("INSERT INTO jogadores (equipe_id, nome, rm, numero_camisa, situacao) VALUES (:eq, :nome, :rm, :camisa, 'ativo')");
            $stmt->execute([':eq' => $equipeId, ':nome' => $nome, ':rm' => $rm, ':camisa' => $camisa]);
            AuthMiddleware::setFlash('sucesso', 'Atleta inscrito com sucesso!');
        } elseif ($acao === 'excluir') {
            $jogId = (int)($_POST['jogador_id'] ?? 0);
            $stmt = $db->prepare("DELETE FROM jogadores WHERE id = :id");
            $stmt->execute([':id' => $jogId]);
            AuthMiddleware::setFlash('sucesso', 'Atleta removido da equipe.');
        } elseif ($acao === 'alternar_situacao') {
            $jogId = (int)($_POST['jogador_id'] ?? 0);
            $nova  = ($_POST['situacao'] ?? '') === 'inativo' ? 'inativo' : 'ativo';
            $stmt = $db->prepare("UPDATE jogadores SET situacao = :sit WHERE id = :id");
            $stmt->execute([':sit' => $nova, ':id' => $jogId]);
            AuthMiddleware::setFlash('sucesso', 'Situação do atleta atualizada.');
        }
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            AuthMiddleware::setFlash('erro', 'Conflito de integridade: camisa/RM já utilizado nesta equipe ou atleta possui eventos em súmula (ON DELETE RESTRICT).');
        } else {
            AuthMiddleware::setFlash('erro', 'Erro no banco de dados: ' . $e->getMessage());
        }
    } catch (Throwable $e) {
        AuthMiddleware::setFlash('erro', $e->getMessage());
    }

    header("Location: {$redirect}");
    exit;
}

$tituloPagina = 'Gestão de Atletas';
require_once __DIR__ . '/../includes/header.php';

$equipes = $db->query("
    SELECT e.id, e.nome, e.turma, e.grupo, ed.ano, ed.status AS edicao_status,
           (SELECT COUNT(*) FROM jogadores j WHERE j.equipe_id = e.id AND j.situacao = 'ativo') AS aptos
    FROM equipes e
    INNER JOIN edicoes ed ON e.edicao_id = ed.id
    ORDER BY ed.ano DESC, e.nome ASC
")->fetchAll();

if ($equipeIdFiltro <= 0 && !empty($equipes)) {
    $equipeIdFiltro = (int)$equipes[0]['id'];
}

$equipeAtual = $equipeIdFiltro > 0 ? $equipeModel->buscarPorId($equipeIdFiltro) : null;
$jogadores = [];
if ($equipeIdFiltro > 0) {
    $stmtJog = $db->prepare("SELECT * FROM jogadores WHERE equipe_id = :eq ORDER BY numero_camisa ASC, nome ASC");
    $stmtJog->execute([':eq' => $equipeIdFiltro]);
    $jogadores = $stmtJog->fetchAll();
}
$edicaoEncerrada = ($equipeAtual['edicao_status'] ?? '') === 'encerrada';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="h3 fw-bold dynamo-heading mb-1">
            <i class="bi bi-people-fill text-dynamo-orange me-2"></i>Gestão de Atletas (RN05: 7–14)
        </h2>
        <p class="text-body-secondary mb-0">Cada equipe necessita de 7 a 14 atletas aptos com número de camisa exclusivo.</p>
    </div>

    <form method="GET" action="<?= $baseUrl ?>/admin/jogadores.php" class="d-flex align-items-center gap-2">
        <label class="form-label mb-0 small fw-semibold text-body-secondary">Equipe:</label>
        <select name="equipe_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <?php foreach ($equipes as $eq): ?>
                <option value="<?= (int)$eq['id'] ?>" <?= (int)$eq['id'] === $equipeIdFiltro ? 'selected' : '' ?>>
                    <?= htmlspecialchars($eq['nome'], ENT_QUOTES, 'UTF-8') ?> (<?= (int)$eq['ano'] ?>) — <?= (int)$eq['aptos'] ?> atletas
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<?php if ($edicaoEncerrada): ?>
    <div class="alert alert-warning mb-4">
        <i class="bi bi-lock-fill me-2"></i>Esta equipe pertence a uma edição <strong>encerrada</strong>. Alterações estão bloqueadas.
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="dynamo-card p-4">
            <h5 class="dynamo-heading fw-bold mb-3">Inscrever Atleta</h5>
            <form method="POST" action="<?= $baseUrl ?>/admin/jogadores.php">
                <input type="hidden" name="acao" value="cadastrar">
                <input type="hidden" name="equipe_id" value="<?= $equipeIdFiltro ?>">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nome Completo</label>
                    <input type="text" name="nome" class="form-control" <?= $edicaoEncerrada ? 'disabled' : 'required' ?>>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">RM</label>
                        <input type="text" name="rm" class="form-control" <?= $edicaoEncerrada ? 'disabled' : 'required' ?>>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Camisa (1–99)</label>
                        <input type="number" name="numero_camisa" class="form-control" min="1" max="99" <?= $edicaoEncerrada ? 'disabled' : 'required' ?>>
                    </div>
                </div>
                <button type="submit" class="btn btn-dynamo w-100" <?= $edicaoEncerrada ? 'disabled' : '' ?>>
                    <i class="bi bi-person-plus-fill me-1"></i>Inscrever Atleta
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="dynamo-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="dynamo-heading fw-bold mb-0">
                    Elenco: <?= htmlspecialchars($equipeAtual['nome'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                </h5>
                <?php $aptos = (int)($equipeAtual['total_jogadores_aptos'] ?? 0); ?>
                <span class="badge <?= ($aptos >= 7 && $aptos <= 14) ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?>">
                    <?= $aptos ?> / 14 aptos (mín. 7)
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Camisa</th>
                            <th>Nome</th>
                            <th>RM</th>
                            <th>Situação</th>
                            <th class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($jogadores as $j): ?>
                            <tr>
                                <td class="fw-bold text-dynamo-orange">#<?= (int)$j['numero_camisa'] ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($j['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-body-secondary"><?= htmlspecialchars($j['rm'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="badge <?= $j['situacao'] === 'ativo' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-body-secondary' ?>">
                                        <?= htmlspecialchars(ucfirst($j['situacao']), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <?php if (!$edicaoEncerrada): ?>
                                        <form method="POST" action="<?= $baseUrl ?>/admin/jogadores.php" class="d-inline">
                                            <input type="hidden" name="acao" value="alternar_situacao">
                                            <input type="hidden" name="equipe_id" value="<?= $equipeIdFiltro ?>">
                                            <input type="hidden" name="jogador_id" value="<?= (int)$j['id'] ?>">
                                            <input type="hidden" name="situacao" value="<?= $j['situacao'] === 'ativo' ? 'inativo' : 'ativo' ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                <?= $j['situacao'] === 'ativo' ? 'Inativar' : 'Ativar' ?>
                                            </button>
                                        </form>
                                        <form method="POST" action="<?= $baseUrl ?>/admin/jogadores.php" class="d-inline" onsubmit="return confirm('Remover atleta?');">
                                            <input type="hidden" name="acao" value="excluir">
                                            <input type="hidden" name="equipe_id" value="<?= $equipeIdFiltro ?>">
                                            <input type="hidden" name="jogador_id" value="<?= (int)$j['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

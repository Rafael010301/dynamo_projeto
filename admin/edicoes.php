<?php
/**
 * admin/edicoes.php
 * Gestão de Edições do Torneio (Criar, Encerrar, Reabrir)
 * Projeto: Copa Interclasse Handebol ("Dynamo")
 */

require_once __DIR__ . '/../includes/protege.php';
require_once __DIR__ . '/../core/bootstrap.php';

$db = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    try {
        if ($acao === 'cadastrar') {
            $ano  = (int)($_POST['ano'] ?? 0);
            $nome = trim((string)($_POST['nome'] ?? ''));

            if ($ano < 2000 || $ano > 2100 || $nome === '') {
                throw new InvalidArgumentException('Informe um ano válido e o nome da edição.');
            }

            $stmt = $db->prepare("INSERT INTO edicoes (ano, nome, status) VALUES (:ano, :nome, 'andamento')");
            $stmt->execute([':ano' => $ano, ':nome' => $nome]);
            AuthMiddleware::setFlash('sucesso', 'Edição cadastrada com sucesso!');
        } elseif ($acao === 'alterar_status') {
            $id     = (int)($_POST['id'] ?? 0);
            $status = ($_POST['status'] ?? '') === 'encerrada' ? 'encerrada' : 'andamento';

            $stmt = $db->prepare("UPDATE edicoes SET status = :status WHERE id = :id");
            $stmt->execute([':status' => $status, ':id' => $id]);
            AuthMiddleware::setFlash('sucesso', 'Status da edição atualizado.');
        }
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            AuthMiddleware::setFlash('erro', 'Já existe uma edição cadastrada para este ano.');
        } else {
            AuthMiddleware::setFlash('erro', 'Erro no banco de dados: ' . $e->getMessage());
        }
    } catch (Throwable $e) {
        AuthMiddleware::setFlash('erro', $e->getMessage());
    }

    header('Location: ' . AuthMiddleware::getBaseUrl() . '/admin/edicoes.php');
    exit;
}

$tituloPagina = 'Gestão de Edições';
require_once __DIR__ . '/../includes/header.php';

$edicoes = $db->query("
    SELECT ed.*,
           (SELECT COUNT(*) FROM equipes eq WHERE eq.edicao_id = ed.id) AS total_equipes,
           (SELECT COUNT(*) FROM partidas p WHERE p.edicao_id = ed.id) AS total_partidas
    FROM edicoes ed
    ORDER BY ed.ano DESC
")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="h3 fw-bold dynamo-heading mb-1">
            <i class="bi bi-award-fill text-dynamo-orange me-2"></i>Edições do Torneio
        </h2>
        <p class="text-body-secondary mb-0">Edições encerradas ficam bloqueadas contra alterações em equipes, atletas e súmulas.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="dynamo-card p-4">
            <h5 class="dynamo-heading fw-bold mb-3">Nova Edição</h5>
            <form method="POST" action="<?= $baseUrl ?>/admin/edicoes.php">
                <input type="hidden" name="acao" value="cadastrar">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Ano</label>
                    <input type="number" name="ano" class="form-control" min="2020" max="2099" value="<?= date('Y') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nome Oficial</label>
                    <input type="text" name="nome" class="form-control" placeholder="Ex.: Copa Interclasse Handebol <?= date('Y') ?>" required>
                </div>
                <button type="submit" class="btn btn-dynamo w-100">
                    <i class="bi bi-plus-circle me-1"></i>Criar Edição
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="dynamo-card p-4">
            <h5 class="dynamo-heading fw-bold mb-3">Edições Cadastradas</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Ano</th>
                            <th>Nome</th>
                            <th class="text-center">Equipes</th>
                            <th class="text-center">Jogos</th>
                            <th>Status</th>
                            <th class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($edicoes as $ed): ?>
                            <tr>
                                <td class="fw-bold text-dynamo-orange"><?= (int)$ed['ano'] ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($ed['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-center"><?= (int)$ed['total_equipes'] ?></td>
                                <td class="text-center"><?= (int)$ed['total_partidas'] ?></td>
                                <td>
                                    <span class="badge <?= $ed['status'] === 'andamento' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-body-secondary' ?>">
                                        <?= $ed['status'] === 'andamento' ? 'Em andamento' : 'Encerrada' ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <form method="POST" action="<?= $baseUrl ?>/admin/edicoes.php" class="d-inline">
                                        <input type="hidden" name="acao" value="alterar_status">
                                        <input type="hidden" name="id" value="<?= (int)$ed['id'] ?>">
                                        <?php if ($ed['status'] === 'andamento'): ?>
                                            <input type="hidden" name="status" value="encerrada">
                                            <button type="submit" class="btn btn-sm btn-outline-warning" onclick="return confirm('Encerrar esta edição? Alterações futuras serão bloqueadas.')">
                                                <i class="bi bi-lock-fill me-1"></i>Encerrar
                                            </button>
                                        <?php else: ?>
                                            <input type="hidden" name="status" value="andamento">
                                            <button type="submit" class="btn btn-sm btn-outline-info">
                                                <i class="bi bi-unlock me-1"></i>Reabrir
                                            </button>
                                        <?php endif; ?>
                                    </form>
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

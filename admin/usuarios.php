<?php
/**
 * admin/usuarios.php
 * Gestão de Usuários do Sistema (Organizador / Mesário)
 * Projeto: Copa Interclasse Handebol ("Dynamo")
 */

require_once __DIR__ . '/../includes/protege.php';
require_once __DIR__ . '/../core/bootstrap.php';

$usuarioModel = new UsuarioModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    try {
        if ($acao === 'cadastrar') {
            $usuarioModel->cadastrar([
                'nome'   => $_POST['nome'] ?? '',
                'email'  => $_POST['email'] ?? '',
                'senha'  => $_POST['senha'] ?? '',
                'perfil' => $_POST['perfil'] ?? UsuarioModel::PERFIL_MESARIO,
            ]);
            AuthMiddleware::setFlash('sucesso', 'Usuário cadastrado com sucesso!');
        } elseif ($acao === 'alternar_situacao') {
            $id = (int)($_POST['id'] ?? 0);
            $atual = $usuarioModel->buscarPorId($id);
            if (!$atual) {
                throw new RuntimeException('Usuário não encontrado.');
            }
            $nova = $atual['situacao'] === 'ativo' ? 'inativo' : 'ativo';
            $usuarioModel->atualizar($id, [
                'nome'     => $atual['nome'],
                'email'    => $atual['email'],
                'perfil'   => $atual['perfil'],
                'situacao' => $nova,
            ]);
            AuthMiddleware::setFlash('sucesso', 'Situação do usuário atualizada.');
        }
    } catch (Throwable $e) {
        AuthMiddleware::setFlash('erro', $e->getMessage());
    }

    header('Location: ' . AuthMiddleware::getBaseUrl() . '/admin/usuarios.php');
    exit;
}

$tituloPagina = 'Usuários do Sistema';
require_once __DIR__ . '/../includes/header.php';

$usuarios = $usuarioModel->listarTodos();
?>

<div class="mb-4">
    <h2 class="h3 fw-bold dynamo-heading mb-1">
        <i class="bi bi-person-badge-fill text-dynamo-orange me-2"></i>Usuários do Sistema
    </h2>
    <p class="text-body-secondary mb-0">Controle de acesso para Organizadores e Mesários com senhas criptografadas.</p>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="dynamo-card p-4">
            <h5 class="dynamo-heading fw-bold mb-3">Novo Usuário</h5>
            <form method="POST" action="<?= $baseUrl ?>/admin/usuarios.php">
                <input type="hidden" name="acao" value="cadastrar">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nome</label>
                    <input type="text" name="nome" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">E-mail</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Senha</label>
                    <input type="password" name="senha" class="form-control" minlength="6" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Perfil</label>
                    <select name="perfil" class="form-select" required>
                        <option value="mesario">Mesário</option>
                        <option value="organizador">Organizador</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-dynamo w-100">
                    <i class="bi bi-person-plus me-1"></i>Cadastrar Usuário
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="dynamo-card p-4">
            <h5 class="dynamo-heading fw-bold mb-3">Contas Cadastradas</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>E-mail</th>
                            <th>Perfil</th>
                            <th>Situação</th>
                            <th class="text-end">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): ?>
                            <tr>
                                <td class="fw-semibold"><?= htmlspecialchars($u['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-body-secondary"><?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="badge <?= $u['perfil'] === 'organizador' ? 'bg-danger-subtle text-danger' : 'bg-info-subtle text-info' ?>">
                                        <?= htmlspecialchars(ucfirst($u['perfil']), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?= $u['situacao'] === 'ativo' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-body-secondary' ?>">
                                        <?= htmlspecialchars(ucfirst($u['situacao']), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <form method="POST" action="<?= $baseUrl ?>/admin/usuarios.php" class="d-inline">
                                        <input type="hidden" name="acao" value="alternar_situacao">
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                                            <?= $u['situacao'] === 'ativo' ? 'Inativar' : 'Ativar' ?>
                                        </button>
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

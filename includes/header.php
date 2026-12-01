<?php
/**
 * includes/header.php
 * Cabeçalho unificado Dynamo SaaS (Bootstrap 5.3 Dark-Navy + Sidebar Offcanvas)
 * Projeto: Copa Interclasse Handebol ("Dynamo")
 */

if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../core/AuthMiddleware.php';
AuthMiddleware::initSession();

$baseUrl      = AuthMiddleware::getBaseUrl();
$isLogged     = AuthMiddleware::isAuthenticated();
$currentUser  = AuthMiddleware::getUser();
$userPerfil   = AuthMiddleware::getPerfil();
$paginaTitulo = isset($tituloPagina) ? htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8') . ' | Dynamo Handebol' : 'Dynamo | Copa Interclasse Handebol';
$scriptAtual  = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$isAreaInterna = str_contains($scriptAtual, '/admin/') || str_contains($scriptAtual, '/mesario/');
?>
<!DOCTYPE html>
<html lang="pt-BR" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?= $paginaTitulo ?></title>

    <!-- Google Fonts: Plus Jakarta Sans + Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS via CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

    <!-- Bootstrap Icons via CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Design System Dynamo -->
    <link rel="stylesheet" href="<?= $baseUrl ?>/css/dynamo-tokens.css">
</head>
<body class="d-flex flex-column min-vh-100">

    <!-- Barra de Navegação Superior -->
    <nav class="navbar navbar-expand-lg dynamo-navbar sticky-top">
        <div class="<?= $isAreaInterna ? 'container-fluid px-lg-4' : 'container' ?>">
            <?php if ($isAreaInterna): ?>
                <button class="btn btn-outline-secondary btn-sm d-lg-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#dynamoSidebar" aria-controls="dynamoSidebar" aria-label="Menu Lateral">
                    <i class="bi bi-layout-sidebar-inset"></i>
                </button>
            <?php endif; ?>

            <a class="navbar-brand fw-bold d-flex align-items-center" href="<?= $baseUrl ?>/index.php">
                <i class="bi bi-trophy-fill text-dynamo-orange fs-4 me-2"></i>
                <span class="dynamo-heading">Dynamo <span class="badge bg-info-subtle text-info border border-info-subtle fs-6 ms-1">Handebol</span></span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarConteudo" aria-controls="navbarConteudo" aria-expanded="false" aria-label="Alternar navegação">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarConteudo">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?= (str_ends_with($scriptAtual, '/index.php') && !$isAreaInterna) ? 'active fw-semibold text-dynamo-orange' : '' ?>" href="<?= $baseUrl ?>/index.php">
                            <i class="bi bi-house-door me-1"></i>Início
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= str_ends_with($scriptAtual, '/classificacao.php') ? 'active fw-semibold text-dynamo-orange' : '' ?>" href="<?= $baseUrl ?>/classificacao.php">
                            <i class="bi bi-bar-chart-line me-1"></i>Classificação
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= str_ends_with($scriptAtual, '/chave.php') ? 'active fw-semibold text-dynamo-orange' : '' ?>" href="<?= $baseUrl ?>/chave.php">
                            <i class="bi bi-diagram-3 me-1"></i>Chaveamento
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= (str_ends_with($scriptAtual, '/partidas.php') || str_ends_with($scriptAtual, '/jogos.php') || str_ends_with($scriptAtual, '/partida.php')) ? 'active fw-semibold text-dynamo-orange' : '' ?>" href="<?= $baseUrl ?>/jogos.php">
                            <i class="bi bi-calendar-event me-1"></i>Jogos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= (str_ends_with($scriptAtual, '/equipes.php') || str_ends_with($scriptAtual, '/equipe.php')) && !$isAreaInterna ? 'active fw-semibold text-dynamo-orange' : '' ?>" href="<?= $baseUrl ?>/equipes.php">
                            <i class="bi bi-shield-shaded me-1"></i>Equipes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= str_ends_with($scriptAtual, '/artilharia.php') ? 'active fw-semibold text-dynamo-orange' : '' ?>" href="<?= $baseUrl ?>/artilharia.php">
                            <i class="bi bi-fire me-1"></i>Artilharia
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= str_ends_with($scriptAtual, '/historico.php') ? 'active fw-semibold text-dynamo-orange' : '' ?>" href="<?= $baseUrl ?>/historico.php">
                            <i class="bi bi-clock-history me-1"></i>Histórico
                        </a>
                    </li>

                    <?php if (AuthMiddleware::isOrganizador()): ?>
                        <li class="nav-item ms-lg-2">
                            <a class="nav-link text-dynamo-orange fw-semibold <?= str_contains($scriptAtual, '/admin/') ? 'active' : '' ?>" href="<?= $baseUrl ?>/admin/painel.php">
                                <i class="bi bi-speedometer2 me-1"></i>Painel Admin
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if (AuthMiddleware::isMesario()): ?>
                        <li class="nav-item ms-lg-1">
                            <a class="nav-link text-dynamo-cyan fw-semibold <?= str_contains($scriptAtual, '/mesario/') ? 'active' : '' ?>" href="<?= $baseUrl ?>/mesario/painel.php">
                                <i class="bi bi-stopwatch-fill me-1"></i>Mesa / Súmula
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <?php if ($isLogged): ?>
                        <div class="d-flex align-items-center me-2">
                            <?php if ($userPerfil === AuthMiddleware::PERFIL_ORGANIZADOR): ?>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle me-2">
                                    <i class="bi bi-shield-lock-fill me-1"></i>Organizador
                                </span>
                            <?php elseif ($userPerfil === AuthMiddleware::PERFIL_MESARIO): ?>
                                <span class="badge bg-info-subtle text-info border border-info-subtle me-2">
                                    <i class="bi bi-stopwatch-fill me-1"></i>Mesário
                                </span>
                            <?php endif; ?>
                            <span class="small fw-semibold">
                                <i class="bi bi-person-circle me-1"></i>
                                <?= htmlspecialchars($currentUser['nome'] ?? 'Usuário', ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                        <a href="<?= $baseUrl ?>/logout.php" class="btn btn-outline-secondary btn-sm" title="Encerrar Sessão">
                            <i class="bi bi-box-arrow-right me-1"></i>Sair
                        </a>
                    <?php else: ?>
                        <a href="<?= $baseUrl ?>/login.php" class="btn btn-dynamo btn-sm shadow-sm">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Acesso Restrito
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

<?php if ($isAreaInterna): ?>
    <div class="d-flex flex-grow-1">
        <!-- Sidebar Responsiva (.offcanvas-lg) -->
        <aside class="offcanvas-lg offcanvas-start dynamo-sidebar p-3" tabindex="-1" id="dynamoSidebar" aria-labelledby="dynamoSidebarLabel">
            <div class="offcanvas-header d-lg-none border-bottom pb-2 mb-3">
                <h5 class="offcanvas-title dynamo-heading" id="dynamoSidebarLabel">Navegação</h5>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#dynamoSidebar" aria-label="Fechar"></button>
            </div>
            <div class="offcanvas-body flex-column p-0">
                <?php if (AuthMiddleware::isOrganizador()): ?>
                    <div class="small text-uppercase fw-bold text-body-secondary mb-2 px-2">Organizador</div>
                    <nav class="nav flex-column gap-1 mb-4">
                        <a class="nav-link <?= str_ends_with($scriptAtual, '/admin/painel.php') || str_ends_with($scriptAtual, '/admin/index.php') ? 'active' : '' ?>" href="<?= $baseUrl ?>/admin/painel.php"><i class="bi bi-speedometer2 me-2"></i>Painel Geral</a>
                        <a class="nav-link <?= str_ends_with($scriptAtual, '/admin/edicoes.php') ? 'active' : '' ?>" href="<?= $baseUrl ?>/admin/edicoes.php"><i class="bi bi-award me-2"></i>Edições</a>
                        <a class="nav-link <?= str_ends_with($scriptAtual, '/admin/equipes.php') ? 'active' : '' ?>" href="<?= $baseUrl ?>/admin/equipes.php"><i class="bi bi-shield-shaded me-2"></i>Equipes</a>
                        <a class="nav-link <?= str_ends_with($scriptAtual, '/admin/jogadores.php') ? 'active' : '' ?>" href="<?= $baseUrl ?>/admin/jogadores.php"><i class="bi bi-people me-2"></i>Atletas (7–14)</a>
                        <a class="nav-link <?= str_ends_with($scriptAtual, '/admin/partidas.php') ? 'active' : '' ?>" href="<?= $baseUrl ?>/admin/partidas.php"><i class="bi bi-calendar2-week me-2"></i>Partidas</a>
                        <a class="nav-link <?= str_ends_with($scriptAtual, '/admin/fases.php') ? 'active' : '' ?>" href="<?= $baseUrl ?>/admin/fases.php"><i class="bi bi-diagram-3 me-2"></i>Fases & Mata-Mata</a>
                        <a class="nav-link <?= str_ends_with($scriptAtual, '/admin/usuarios.php') ? 'active' : '' ?>" href="<?= $baseUrl ?>/admin/usuarios.php"><i class="bi bi-person-badge me-2"></i>Usuários</a>
                    </nav>
                <?php endif; ?>

                <?php if (AuthMiddleware::isMesario()): ?>
                    <div class="small text-uppercase fw-bold text-body-secondary mb-2 px-2">Mesa / Arbitragem</div>
                    <nav class="nav flex-column gap-1">
                        <a class="nav-link <?= str_ends_with($scriptAtual, '/mesario/painel.php') || str_ends_with($scriptAtual, '/mesario/index.php') ? 'active' : '' ?>" href="<?= $baseUrl ?>/mesario/painel.php"><i class="bi bi-clipboard-check me-2"></i>Painel do Mesário</a>
                        <a class="nav-link <?= str_ends_with($scriptAtual, '/mesario/sumula.php') ? 'active' : '' ?>" href="<?= $baseUrl ?>/mesario/painel.php"><i class="bi bi-stopwatch me-2"></i>Súmula Eletrônica</a>
                    </nav>
                <?php endif; ?>
            </div>
        </aside>

        <main class="flex-grow-1 p-3 p-lg-4 overflow-x-hidden">
<?php else: ?>
    <main class="container py-4 flex-grow-1">
<?php endif; ?>

        <!-- Exibição de Mensagens Flash do Sistema -->
        <?php foreach (['sucesso' => 'success', 'erro' => 'danger', 'aviso' => 'warning', 'info' => 'info'] as $tipo => $classeBootstrap): ?>
            <?php $mensagemFlash = AuthMiddleware::getFlash($tipo); ?>
            <?php if ($mensagemFlash !== null): ?>
                <div class="alert alert-<?= $classeBootstrap ?> alert-dismissible fade show shadow-sm mb-4" role="alert">
                    <i class="bi <?= match($tipo) {
                        'sucesso' => 'bi-check-circle-fill',
                        'erro'    => 'bi-exclamation-triangle-fill',
                        'aviso'   => 'bi-exclamation-circle-fill',
                        'info'    => 'bi-info-circle-fill',
                    } ?> me-2"></i>
                    <?= htmlspecialchars($mensagemFlash, ENT_QUOTES, 'UTF-8') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

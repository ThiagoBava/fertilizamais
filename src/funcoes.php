<?php

declare(strict_types=1);

use FertilizaMais\Banco;
use FertilizaMais\Sessao;
use FertilizaMais\Usuarios;

/** Escapa texto para HTML. */
function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Formata um número no padrão brasileiro, sem zeros à direita desnecessários. */
function numero(?float $valor, int $casas = 2): string
{
    if ($valor === null) {
        return '–';
    }
    $texto = number_format($valor, $casas, ',', '.');

    return str_contains($texto, ',') ? rtrim(rtrim($texto, '0'), ',') : $texto;
}

function data_br(?string $data): string
{
    $objeto = $data ? DateTimeImmutable::createFromFormat('!Y-m-d', $data) : false;

    return $objeto ? $objeto->format('d/m/Y') : '–';
}

function redirecionar(string $destino): never
{
    header('Location: ' . $destino, true, 303);
    exit;
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(Sessao::tokenCsrf()) . '">';
}

/** Renderiza uma view dentro do layout. */
function pagina(string $view, string $titulo, array $variaveis = []): never
{
    $conteudo = (static function () use ($view, $variaveis): string {
        extract($variaveis, EXTR_SKIP);
        ob_start();
        require __DIR__ . "/../views/{$view}.php";

        return (string) ob_get_clean();
    })();
    $usuario = Sessao::usuario();
    $avisos = Sessao::consumirAvisos();
    require __DIR__ . "/../views/layout.php";
    exit;
}

function nao_encontrado(string $mensagem): never
{
    http_response_code(404);
    pagina('erro', 'Não encontrado', ['mensagem' => $mensagem]);
}

/** Exige login (e senha já trocada, quando for o caso) e devolve o usuário atual. */
function exigir_login(bool $permitirSenhaFraca = false): array
{
    $sessao = Sessao::usuario();
    // Consulta o banco para que uma conta excluída perca o acesso na hora.
    $usuario = $sessao ? (new Usuarios(Banco::conexao()))->porId($sessao['id']) : null;
    if (!$usuario) {
        Sessao::sair();
        redirecionar('login.php');
    }
    if (Sessao::deveTrocarSenha() && !$permitirSenhaFraca) {
        redirecionar('senha.php');
    }

    return $usuario;
}

function exigir_admin(): array
{
    $usuario = exigir_login();
    if ($usuario['perfil'] !== 'admin') {
        http_response_code(403);
        pagina('erro', 'Acesso negado', ['mensagem' => 'Somente administradores podem acessar esta página.']);
    }

    return $usuario;
}

/** Verdadeiro em um POST com token válido; encerra a requisição se o token for inválido. */
function recebeu_post(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    if (!Sessao::csrfValido($_POST['csrf'] ?? null)) {
        http_response_code(403);
        pagina('erro', 'Sessão expirada', ['mensagem' => 'O formulário expirou. Volte, atualize a página e envie de novo.']);
    }

    return true;
}

/** Lê um campo textual do POST, ignorando valores que não sejam texto. */
function post(string $campo): string
{
    $valor = $_POST[$campo] ?? '';

    return is_string($valor) ? trim($valor) : '';
}

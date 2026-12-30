<?php

declare(strict_types=1);

namespace FertilizaMais;

final class Sessao
{
    public static function iniciar(): void
    {
        session_name('fertilizamais');
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();
    }

    public static function entrar(array $usuario, bool $trocarSenha): void
    {
        session_regenerate_id(true);
        $_SESSION = [
            'usuario' => ['id' => (int) $usuario['id'], 'usuario' => $usuario['usuario'], 'perfil' => $usuario['perfil']],
            'trocar_senha' => $trocarSenha,
        ];
    }

    public static function sair(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    /** @return array{id:int,usuario:string,perfil:string}|null */
    public static function usuario(): ?array
    {
        return $_SESSION['usuario'] ?? null;
    }

    public static function deveTrocarSenha(): bool
    {
        return !empty($_SESSION['trocar_senha']);
    }

    public static function senhaTrocada(): void
    {
        session_regenerate_id(true);
        $_SESSION['trocar_senha'] = false;
    }

    public static function tokenCsrf(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function csrfValido(mixed $token): bool
    {
        return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }

    public static function avisar(string $mensagem, string $tipo = 'success'): void
    {
        $_SESSION['avisos'][] = ['mensagem' => $mensagem, 'tipo' => $tipo];
    }

    public static function consumirAvisos(): array
    {
        $avisos = $_SESSION['avisos'] ?? [];
        unset($_SESSION['avisos']);

        return $avisos;
    }
}

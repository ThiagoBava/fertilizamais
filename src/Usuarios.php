<?php

declare(strict_types=1);

namespace FertilizaMais;

use DomainException;
use PDO;

final class Usuarios
{
    public const SENHA_MINIMA = 8;
    private const MAX_TENTATIVAS = 5;
    private const JANELA_SEGUNDOS = 900;

    public function __construct(private PDO $pdo)
    {
    }

    public function existeAlgum(): bool
    {
        return (bool) $this->pdo->query('SELECT EXISTS (SELECT 1 FROM usuarios)')->fetchColumn();
    }

    public function todos(): array
    {
        return $this->pdo->query('SELECT u.id, u.usuario, u.perfil,
            (SELECT COUNT(*) FROM analises a WHERE a.usuario = u.usuario) AS analises
            FROM usuarios u ORDER BY u.usuario')->fetchAll();
    }

    public function porId(int $id): ?array
    {
        $consulta = $this->pdo->prepare('SELECT id, usuario, perfil FROM usuarios WHERE id = ?');
        $consulta->execute([$id]);

        return $consulta->fetch() ?: null;
    }

    public function criar(string $usuario, string $senha, string $perfil = 'usuario'): int
    {
        if (!preg_match('/^[\p{L}\p{N}._-]{3,40}$/u', $usuario)) {
            throw new DomainException('O usuário deve ter de 3 a 40 letras, números, pontos, hífens ou sublinhados.');
        }
        if (!in_array($perfil, ['admin', 'usuario'], true)) {
            throw new DomainException('Perfil inválido.');
        }
        self::validarSenha($senha);
        $consulta = $this->pdo->prepare('INSERT OR IGNORE INTO usuarios (usuario, senha, perfil) VALUES (?, ?, ?)');
        $consulta->execute([$usuario, password_hash($senha, PASSWORD_DEFAULT), $perfil]);
        if ($consulta->rowCount() === 0) {
            throw new DomainException('Já existe um usuário com esse nome.');
        }

        return (int) $this->pdo->lastInsertId();
    }

    /** Devolve o usuário se a senha estiver correta. Bloqueia após tentativas seguidas. */
    public function autenticar(string $usuario, string $senha, string $ip): ?array
    {
        $chave = hash('sha256', mb_strtolower($usuario) . '|' . $ip);
        $inicio = time() - self::JANELA_SEGUNDOS;
        $this->pdo->prepare('DELETE FROM tentativas_login WHERE momento < ?')->execute([$inicio]);
        $consulta = $this->pdo->prepare('SELECT COUNT(*) FROM tentativas_login WHERE chave = ?');
        $consulta->execute([$chave]);
        if ((int) $consulta->fetchColumn() >= self::MAX_TENTATIVAS) {
            throw new DomainException('Muitas tentativas de login. Aguarde 15 minutos e tente de novo.');
        }

        $consulta = $this->pdo->prepare('SELECT * FROM usuarios WHERE usuario = ?');
        $consulta->execute([$usuario]);
        $registro = $consulta->fetch() ?: null;
        if ($registro) {
            $confere = password_verify($senha, $registro['senha']);
        } else {
            // Gasta o mesmo tempo sem usuário, para a resposta não revelar quais contas existem.
            password_hash($senha, PASSWORD_DEFAULT);
            $confere = false;
        }
        if (!$confere) {
            $this->pdo->prepare('INSERT INTO tentativas_login (chave, momento) VALUES (?, ?)')->execute([$chave, time()]);

            return null;
        }
        $this->pdo->prepare('DELETE FROM tentativas_login WHERE chave = ?')->execute([$chave]);

        return $registro;
    }

    public function trocarSenha(int $id, string $atual, string $nova): void
    {
        $consulta = $this->pdo->prepare('SELECT senha FROM usuarios WHERE id = ?');
        $consulta->execute([$id]);
        if (!password_verify($atual, (string) $consulta->fetchColumn())) {
            throw new DomainException('A senha atual não confere.');
        }
        self::validarSenha($nova);
        if ($atual === $nova) {
            throw new DomainException('A nova senha precisa ser diferente da atual.');
        }
        $this->pdo->prepare('UPDATE usuarios SET senha = ? WHERE id = ?')
            ->execute([password_hash($nova, PASSWORD_DEFAULT), $id]);
    }

    public function excluir(int $id, int $idAtual): void
    {
        if ($id === $idAtual) {
            throw new DomainException('Você não pode excluir a própria conta.');
        }
        // As análises pertencem ao nome do usuário; sem esta trava, uma conta nova com o mesmo nome as herdaria.
        $consulta = $this->pdo->prepare('DELETE FROM usuarios WHERE id = ?
            AND NOT EXISTS (SELECT 1 FROM analises a WHERE a.usuario = usuarios.usuario)');
        $consulta->execute([$id]);
        if ($consulta->rowCount() === 0) {
            throw new DomainException('Usuário não encontrado ou com análises cadastradas.');
        }
    }

    public static function senhaFraca(string $senha): bool
    {
        return mb_strlen($senha) < self::SENHA_MINIMA;
    }

    private static function validarSenha(string $senha): void
    {
        if (self::senhaFraca($senha)) {
            throw new DomainException('A senha deve ter pelo menos ' . self::SENHA_MINIMA . ' caracteres.');
        }
        if (strlen($senha) > 72) {
            throw new DomainException('A senha deve ter no máximo 72 bytes.');
        }
    }
}

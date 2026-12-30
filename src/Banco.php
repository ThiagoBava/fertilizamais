<?php

declare(strict_types=1);

namespace FertilizaMais;

use PDO;

/** Conexão SQLite e criação/atualização automática do esquema. */
final class Banco
{
    private const VERSAO = 1;

    private static ?PDO $conexao = null;

    public static function conexao(): PDO
    {
        return self::$conexao ??= self::abrir(self::localizar());
    }

    public static function abrir(string $arquivo): PDO
    {
        $pdo = new PDO('sqlite:' . $arquivo, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA busy_timeout = 5000');
        self::migrar($pdo);

        return $pdo;
    }

    private static function localizar(): string
    {
        $configurado = getenv('FERTILIZAMAIS_DB');
        if ($configurado) {
            return $configurado;
        }
        $raiz = dirname(__DIR__);
        $arquivo = $raiz . '/data/fertilizamais.db';
        // Aproveita o banco da versão 1.0, que ficava na raiz do projeto.
        $antigo = $raiz . '/fertilizaMais.db';
        if (!is_file($arquivo) && is_file($antigo)) {
            copy($antigo, $arquivo);
        }

        return $arquivo;
    }

    private static function migrar(PDO $pdo): void
    {
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() >= self::VERSAO) {
            return;
        }
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $pdo->exec('CREATE TABLE IF NOT EXISTS usuarios (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                usuario TEXT NOT NULL UNIQUE,
                senha TEXT NOT NULL
            )');
            if (self::adicionarColunas($pdo, 'usuarios', ['perfil' => "TEXT NOT NULL DEFAULT 'usuario'"])) {
                // Bancos da versão 1.0 não tinham perfis: "admin", ou a conta mais antiga, vira administrador.
                $pdo->exec("UPDATE usuarios SET perfil = 'admin'
                    WHERE id = (SELECT id FROM usuarios ORDER BY usuario = 'admin' DESC, id LIMIT 1)");
            }
            $pdo->exec('CREATE TABLE IF NOT EXISTS analises (id INTEGER PRIMARY KEY AUTOINCREMENT, usuario TEXT)');
            self::adicionarColunas($pdo, 'analises', Analise::colunas());
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_analises_usuario ON analises (usuario, id)');
            $pdo->exec('CREATE TABLE IF NOT EXISTS tentativas_login (chave TEXT NOT NULL, momento INTEGER NOT NULL)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_tentativas ON tentativas_login (chave, momento)');
            $pdo->exec('PRAGMA user_version = ' . self::VERSAO);
            $pdo->exec('COMMIT');
        } catch (\Throwable $erro) {
            $pdo->exec('ROLLBACK');
            throw $erro;
        }
    }

    /** @param array<string,string> $colunas */
    private static function adicionarColunas(PDO $pdo, string $tabela, array $colunas): bool
    {
        $existentes = array_column($pdo->query("PRAGMA table_info($tabela)")->fetchAll(PDO::FETCH_ASSOC), 'name');
        $novas = array_diff_key($colunas, array_flip($existentes));
        foreach ($novas as $nome => $tipo) {
            $pdo->exec("ALTER TABLE $tabela ADD COLUMN $nome $tipo");
        }

        return $novas !== [];
    }
}

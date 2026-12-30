<?php

declare(strict_types=1);

namespace FertilizaMais;

use PDO;

/** Acesso às análises. Todas as consultas são restritas ao dono. */
final class Analises
{
    public const POR_PAGINA = 20;

    public function __construct(private PDO $pdo, private string $usuario)
    {
    }

    /** @return array{itens:array,total:int} */
    public function listar(string $busca = '', int $pagina = 1): array
    {
        $filtro = 'usuario = :usuario';
        $valores = ['usuario' => $this->usuario];
        if ($busca !== '') {
            $filtro .= " AND (talhao || ' ' || COALESCE(tipoCultura, '') || ' ' || periodo || ' ' || anoAgricola) LIKE :busca ESCAPE '\\'";
            $valores['busca'] = '%' . addcslashes($busca, '\\%_') . '%';
        }
        $contagem = $this->pdo->prepare("SELECT COUNT(*) FROM analises WHERE $filtro");
        $contagem->execute($valores);

        $consulta = $this->pdo->prepare("SELECT id, periodo, anoAgricola, talhao, grid, dataAnalise, tipoCultura, tipoTratamento
            FROM analises WHERE $filtro ORDER BY dataAnalise DESC, id DESC LIMIT :limite OFFSET :inicio");
        foreach ($valores as $nome => $valor) {
            $consulta->bindValue($nome, $valor);
        }
        $consulta->bindValue('limite', self::POR_PAGINA, PDO::PARAM_INT);
        $consulta->bindValue('inicio', (max(1, $pagina) - 1) * self::POR_PAGINA, PDO::PARAM_INT);
        $consulta->execute();

        return ['itens' => $consulta->fetchAll(), 'total' => (int) $contagem->fetchColumn()];
    }

    public function buscar(int $id): ?array
    {
        $consulta = $this->pdo->prepare('SELECT * FROM analises WHERE id = ? AND usuario = ?');
        $consulta->execute([$id, $this->usuario]);

        return $consulta->fetch() ?: null;
    }

    /** Insere ou, se houver id, atualiza. Devolve o id. */
    public function salvar(array $dados, ?int $id = null): int
    {
        // Os nomes de coluna vêm sempre do catálogo, nunca da requisição.
        $colunas = array_keys(Analise::colunas());
        $valores = array_map(static fn (string $coluna) => $dados[$coluna] ?? null, $colunas);
        if ($id === null) {
            $sql = 'INSERT INTO analises (' . implode(', ', $colunas) . ', usuario) VALUES ('
                . implode(', ', array_fill(0, count($colunas) + 1, '?')) . ')';
            $this->pdo->prepare($sql)->execute([...$valores, $this->usuario]);

            return (int) $this->pdo->lastInsertId();
        }
        $sql = 'UPDATE analises SET ' . implode(' = ?, ', $colunas) . ' = ? WHERE id = ? AND usuario = ?';
        $this->pdo->prepare($sql)->execute([...$valores, $id, $this->usuario]);

        return $id;
    }

    public function excluir(int $id): bool
    {
        $consulta = $this->pdo->prepare('DELETE FROM analises WHERE id = ? AND usuario = ?');
        $consulta->execute([$id, $this->usuario]);

        return $consulta->rowCount() > 0;
    }
}

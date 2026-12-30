<?php

declare(strict_types=1);

namespace FertilizaMais\Tests;

use DomainException;
use FertilizaMais\Analise;
use FertilizaMais\Analises;
use FertilizaMais\Banco;
use FertilizaMais\Usuarios;
use PDO;
use PHPUnit\Framework\TestCase;

final class BancoTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = Banco::abrir(':memory:');
    }

    public function testMigraBancoDaVersaoAntigaSemPerderDados(): void
    {
        $arquivo = tempnam(sys_get_temp_dir(), 'fm');
        try {
            $antigo = new PDO('sqlite:' . $arquivo);
            $antigo->exec('CREATE TABLE usuarios (id INTEGER PRIMARY KEY AUTOINCREMENT, usuario TEXT NOT NULL UNIQUE, senha TEXT NOT NULL)');
            $antigo->exec("INSERT INTO usuarios (usuario, senha) VALUES ('ana', 'x'), ('admin', 'x')");
            $antigo->exec('CREATE TABLE analises (id INTEGER PRIMARY KEY AUTOINCREMENT, usuario TEXT, talhao TEXT, pAntes TEXT)');
            $antigo->exec("INSERT INTO analises (usuario, talhao, pAntes) VALUES ('ana', '7', '12.5')");
            $antigo = null;

            $novo = Banco::abrir($arquivo);
            Banco::abrir($arquivo); // Abrir de novo não pode repetir a migração.
            self::assertSame(['admin' => 'admin', 'ana' => 'usuario'], array_column((new Usuarios($novo))->todos(), 'perfil', 'usuario'));
            $analise = (new Analises($novo, 'ana'))->buscar(1);
            self::assertSame('7', $analise['talhao']);
            self::assertSame(12.5, Analise::amostra($analise, 'Antes')['p']);
        } finally {
            unlink($arquivo);
        }
    }

    public function testAnaliseSoEhVisivelParaODono(): void
    {
        [$dados] = Analise::validar(AnaliseTest::VALIDA);
        $ana = new Analises($this->pdo, 'ana');
        $bia = new Analises($this->pdo, 'bia');
        $id = $ana->salvar($dados);

        self::assertNull($bia->buscar($id));
        self::assertFalse($bia->excluir($id));
        $bia->salvar(['talhao' => 'invadido'] + $dados, $id);
        self::assertSame('4', $ana->buscar($id)['talhao']);

        $ana->salvar(['talhao' => '9'] + $dados, $id);
        self::assertSame('9', $ana->buscar($id)['talhao']);
        self::assertSame(1, $ana->listar()['total']);
        self::assertTrue($ana->excluir($id));
    }

    public function testBuscaTrataCuringasComoTexto(): void
    {
        [$dados] = Analise::validar(AnaliseTest::VALIDA);
        $analises = new Analises($this->pdo, 'ana');
        $analises->salvar($dados);
        self::assertSame(1, $analises->listar('soja')['total']);
        self::assertSame(0, $analises->listar('%')['total']);
    }

    public function testLoginBloqueiaDepoisDeCincoErros(): void
    {
        $usuarios = new Usuarios($this->pdo);
        $usuarios->criar('ana', 'senha-segura');
        self::assertSame('ana', $usuarios->autenticar('ana', 'senha-segura', 'ip')['usuario']);
        for ($i = 0; $i < 5; $i++) {
            self::assertNull($usuarios->autenticar('ana', 'errada', 'ip'));
        }
        self::assertNotNull($usuarios->autenticar('ana', 'senha-segura', 'outro-ip'));
        $this->expectException(DomainException::class);
        $usuarios->autenticar('ana', 'senha-segura', 'ip');
    }

    public function testRegrasDeUsuario(): void
    {
        $usuarios = new Usuarios($this->pdo);
        $ana = $usuarios->criar('ana', 'senha-segura', 'admin');
        $bia = $usuarios->criar('bia', 'senha-segura');
        [$dados] = Analise::validar(AnaliseTest::VALIDA);
        $analises = new Analises($this->pdo, 'bia');
        $id = $analises->salvar($dados);

        foreach ([
            static fn () => $usuarios->criar('ana', 'senha-segura'),
            static fn () => $usuarios->criar('caio', '1234'),
            static fn () => $usuarios->excluir($ana, $ana),
            static fn () => $usuarios->excluir($bia, $ana),
            static fn () => $usuarios->trocarSenha($ana, 'errada', 'outra-senha'),
        ] as $acao) {
            try {
                $acao();
                self::fail('A regra deveria ter bloqueado a ação.');
            } catch (DomainException) {
                $this->addToAssertionCount(1);
            }
        }
        $analises->excluir($id);
        $usuarios->excluir($bia, $ana);
        self::assertNull($usuarios->porId($bia));
        $usuarios->trocarSenha($ana, 'senha-segura', 'outra-senha');
        self::assertNotNull($usuarios->autenticar('ana', 'outra-senha', 'ip'));
    }
}

# FertilizaMais

Sistema web para registrar, interpretar e comparar análises de solo. Nasceu como Trabalho de Conclusão de Curso em Ciência da Computação na Unochapecó.

## O que faz

- Registra o laudo de antes e depois do tratamento, com 22 parâmetros.
- Classifica os nutrientes e indica se cada um melhorou ou piorou.
- Recomenda calagem pelo índice SMP e adubação para soja e milho.
- Compara de 2 a 4 análises, como NPK e composto orgânico.
- Gera a legenda do experimento, com tratamentos, doses e parcelas.
- Imprime o relatório ou salva em PDF pelo navegador.

As recomendações valem para grãos de sequeiro no RS e em SC. As tabelas e as escolhas estão em [docs/fontes-agronomicas.md](docs/fontes-agronomicas.md). O sistema apoia a decisão e não substitui um engenheiro agrônomo.

## Como instalar

Você precisa do PHP 8.1 ou mais novo, com as extensões `pdo_sqlite` e `mbstring`. O XAMPP atual já traz as duas.

**No XAMPP:** copie a pasta para `htdocs/fertilizamais` e abra <http://localhost/fertilizamais/>.

**Sem XAMPP:** rode `php -S localhost:8000 -t public` e abra <http://localhost:8000>.

No primeiro acesso, o sistema pede para criar a conta do administrador. O banco SQLite é criado sozinho em `data/`.

Ao publicar em um servidor, aponte a raiz do site para a pasta `public/`, use HTTPS e crie a conta do administrador logo em seguida.

### Quem já usava a versão 1.0

Guarde uma cópia do `fertilizaMais.db` **antes** de atualizar, porque o arquivo saiu do repositório e o `git pull` o apaga. Depois, coloque a cópia na raiz do projeto. No primeiro acesso, os dados são levados para `data/fertilizamais.db`. Senhas com menos de 8 caracteres precisam ser trocadas no login.

## Organização

| Pasta | Conteúdo |
|---|---|
| `public/` | Páginas e arquivos estáticos; a única pasta que deve ser servida |
| `src/` | Regras, validação, sessão e acesso ao banco |
| `views/` | HTML das telas |
| `data/` | Banco SQLite, fora do Git |
| `tests/` | Testes automatizados |

Para incluir um parâmetro do laudo, acrescente-o em `src/Parametros.php` e aumente `Banco::VERSAO`. O formulário, a validação, o banco e o relatório se ajustam.

## Testes

```
composer install
composer test
```

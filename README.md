# Rhythm Game

Rhythm Game é um jogo de ritmo web para navegador com cinco pistas e quatro níveis de dificuldade. O projeto permite cadastrar usuários, reproduzir músicas, criar e editar charts, iniciar partidas, calcular pontuação e consultar o histórico de resultados.

## Recursos

- Cadastro e autenticação de usuários.
- Proteção de formulários e operações sensíveis com token CSRF.
- Catálogo de músicas com charts publicados.
- Modo de jogo em cinco pistas com as teclas `A`, `S`, `D`, `J` e `K`.
- Notas simples e notas sustentadas.
- Julgamentos Perfect, Great, Good e Miss.
- Pontuação, multiplicador, combo máximo e precisão.
- Histórico e detalhe das partidas.
- Editor de charts exclusivo para administradores.
- Autocharter para gerar charts a partir de arquivos MP3 ou OGG.
- Armazenamento de usuários, músicas, charts, eventos e partidas em MySQL.

## Tecnologias

- PHP puro com orientação a objetos.
- MySQL e PDO.
- JavaScript no navegador.
- Bootstrap 5.3.3 via CDN.
- HTML e CSS.
- Arquitetura MVC.

Não utiliza Composer nem bibliotecas PHP externas.

## Estrutura do projeto

```text
rhythm_game/
├── auth/                    # Sessões e autenticação
├── config/                  # Conexão PDO
├── controllers/             # Coordenação das requisições
├── db/estrutura.sql         # Estrutura do banco de dados
├── models/                  # Usuários, músicas, charts e partidas
├── public/                  # Arquivos acessados pelo navegador
│   ├── css/
│   ├── js/
│   └── uploads/musicas/
└── views/templates/         # Cabeçalho, mensagens e rodapé
```

## Requisitos

- Laragon, XAMPP ou outro ambiente local com Apache.
- PHP com suporte a:
  - PDO MySQL.
  - Sessões.
  - Upload de arquivos.
  - `password_hash` e `password_verify`.
- MySQL ou MariaDB.
- Navegador com suporte a HTML5 Audio e JavaScript.

## Instalação no Laragon

1. Coloque o projeto em um diretório acessível pelo Laragon, por exemplo:

```text
C:\laragon\www\rhythm_game
```

2. Inicie os serviços Apache e MySQL pelo Laragon.

3. Importe o arquivo `db/estrutura.sql` pelo HeidiSQL ou pelo terminal MySQL:

```powershell
mysql -u root -p < "C:\laragon\www\rhythm_game\db\estrutura.sql"
```

O script cria o banco `rhythm_game` e todas as tabelas necessárias.

4. Copie o arquivo de exemplo de configuração:

```powershell
Copy-Item ".env.example" ".env"
```

5. Preencha o arquivo `.env` com os dados do seu banco:

```ini
DB_HOST=localhost
DB_NAME=rhythm_game
DB_USER=root
DB_PASS=
```

6. Confirme que o diretório `public/uploads/musicas` existe e pode receber arquivos:

```text
public/uploads/musicas
```

7. Configure o Apache para servir o diretório `public` como raiz do projeto. Com o Virtual Host automático do Laragon, o projeto normalmente fica disponível em:

```text
http://rhythm-game.test
```

Se o projeto estiver instalado em `C:\laragon\www\rhythm_game`, também é possível acessar os arquivos diretamente pela URL gerada pelo Laragon para a pasta.

## Uso

### Jogador

1. Crie uma conta pela página **Cadastro**.
2. Entre com o e-mail e a senha cadastrados.
3. Escolha uma música disponível no catálogo.
4. Selecione uma dificuldade.
5. Inicie a partida.
6. Use `A`, `S`, `D`, `J` e `K` para acertar as notas das cinco pistas.
7. Consulte o resultado final e o histórico de partidas.

### Administrador

Usuários recém-cadastrados são criados com o tipo `jogador`. Para liberar o Editor de Charts e o Autocharter, altere o tipo do usuário no banco:

```sql
UPDATE usuario
SET tipo_usuario = 'administrador'
WHERE email = 'seu-email@example.com';
```

Após alterar o perfil, encerre a sessão e faça login novamente.

Os administradores podem:

- Criar, selecionar e editar charts.
- Alterar status e conteúdo das dificuldades.
- Fazer upload de áudio MP3 ou OGG.
- Gerar automaticamente charts das quatro dificuldades.

Os uploads são limitados a 20 MB e ficam armazenados em `public/uploads/musicas`.

## Banco de dados

O esquema principal contém as seguintes entidades:

- `usuario`: contas e perfis.
- `musica`: catálogo e arquivos de áudio.
- `chart`: dificuldades associadas às músicas.
- `evento_chart`: momentos em que as notas devem ser executadas.
- `nota_evento`: pista, tipo e duração de cada nota.
- `partida`: pontuação, precisão, combo e julgamentos.

A estrutura completa está em [`db/estrutura.sql`](db/estrutura.sql).

## Segurança

- Consultas com valores variáveis utilizam PDO e prepared statements.
- Senhas são armazenadas com `password_hash`.
- Sessões usam cookies HTTP-only e SameSite Lax.
- Formulários e endpoints sensíveis validam tokens CSRF.
- Dados exibidos em HTML são escapados com `htmlspecialchars`.
- Uploads são validados por tamanho, tipo MIME e extensão permitida.
- Operações administrativas exigem autenticação e perfil de administrador.

## Desenvolvimento

O projeto utiliza PHP puro e não possui processo de build. As alterações em PHP, JavaScript e CSS podem ser testadas diretamente pelo servidor local após atualizar os arquivos.

Principais áreas do código:

- Entradas públicas: [`public/`](public/)
- Regras de aplicação: [`controllers/`](controllers/)
- Acesso e entidades: [`models/`](models/)
- Interface: [`views/templates/`](views/templates/)
- Configuração do banco: [`config/conexao.php`](config/conexao.php)

## Licença

Defina neste projeto a licença que deseja utilizar antes da distribuição pública.

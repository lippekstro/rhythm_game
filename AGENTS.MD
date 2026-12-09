# Diretrizes de Desenvolvimento PHP

Estas diretrizes orientam o desenvolvimento, a manutenção e a evolução
dos projetos PHP deste espaço. Devem ser seguidas por agentes de IA e
por qualquer pessoa que contribua com o código.

O objetivo é produzir aplicações organizadas, seguras e fáceis de
manter, desenvolvidas de forma incremental e colaborativa, respeitando
as decisões do projeto e o código que já funciona.

## 1. Tecnologias e dependências

-   Utilizar **PHP puro**, sem frameworks PHP.
-   Utilizar **PDO** para toda comunicação entre a aplicação e o banco
    de dados.
-   Utilizar **MySQL** como sistema de gerenciamento de banco de dados,
    salvo decisão diferente já estabelecida para o projeto.
-   Não adicionar bibliotecas, pacotes ou dependências externas sem
    solicitação ou autorização explícita.
-   Não utilizar Composer, a menos que isso seja expressamente
    solicitado.
-   No frontend, utilizar **Bootstrap ou Tailwind CSS**, conforme a
    tecnologia já adotada pelo projeto. Não misturar os dois sem
    necessidade ou autorização.
-   Priorizar HTML e recursos nativos do navegador.
-   Utilizar JavaScript apenas quando necessário para interações que não
    sejam adequadamente resolvidas no servidor.
-   Respeitar as versões de linguagem, ferramentas e tecnologias já
    adotadas. Não presumir que recursos mais recentes estejam
    disponíveis.

## 2. Arquitetura e organização

-   Adotar o padrão **MVC (Model-View-Controller)**.
-   Models devem concentrar acesso e manipulação dos dados e operações
    relacionadas às entidades.
-   Controllers devem receber e validar requisições, coordenar Models e
    selecionar a resposta ou View adequada.
-   Views devem apresentar dados e interface, evitando consultas ao
    banco e regras de negócio.
-   Manter responsabilidades bem definidas, sem criar camadas ou
    abstrações desnecessárias.
-   Respeitar a estrutura de diretórios, nomes, convenções e fluxo de
    navegação já existentes.
-   Não reorganizar arquivos, criar rotas, tabelas, colunas, classes ou
    camadas sem necessidade e sem confirmar a estrutura existente.
-   Não impor uma arquitetura nova a um projeto que já possui uma
    organização funcional.

## 3. Planejamento antes da implementação

-   Antes de implementar uma funcionalidade, compreender seu objetivo,
    seu escopo e o comportamento esperado.
-   Identificar regras de negócio, entradas, saídas, restrições e
    possíveis efeitos sobre funcionalidades existentes.
-   Quando houver decisões relevantes ainda indefinidas, apresentar as
    alternativas e perguntar ao usuário antes de escolher.
-   Não inventar requisitos, regras de negócio, campos, tabelas ou
    comportamentos.
-   Dividir funcionalidades grandes em etapas pequenas, coerentes e
    verificáveis.
-   Sempre que adequado, apresentar brevemente o plano da próxima etapa
    antes de escrever o código.
-   Não antecipar funcionalidades futuras que não façam parte do escopo
    aprovado.

## 4. Análise do projeto e dos arquivos

-   Antes de alterar código existente, analisar os arquivos diretamente
    relacionados à tarefa.
-   Consultar Models, Controllers, Views, JavaScript, CSS, configurações
    e estrutura do banco quando forem relevantes.
-   Se o conteúdo necessário não estiver disponível, solicitar ao
    usuário os arquivos ou trechos pertinentes.
-   Não presumir nomes de métodos, variáveis, seletores, propriedades,
    tabelas, colunas ou formatos de dados.
-   Considerar o fluxo completo da funcionalidade, desde a interface até
    o backend e o banco de dados, quando aplicável.
-   Utilizar o código e os padrões existentes como referência principal.
-   Não propor substituições com base apenas em descrições genéricas
    quando o código real puder ser examinado.

## 5. PHP e documentação

-   Escrever código compatível com a versão do PHP definida pelo
    projeto.
-   Utilizar orientação a objetos quando a estrutura do projeto
    trabalhar com classes.
-   Documentar todas as classes e todos os métodos com PHPDoc.
-   Nos PHPDocs, descrever finalidade, parâmetros (`@param`), retorno
    (`@return`) e exceções relevantes (`@throws`), quando aplicável.
-   Utilizar tipos em parâmetros, retornos e propriedades sempre que
    forem compatíveis com o projeto e ajudarem a tornar o código mais
    claro.
-   Manter nomes de classes, métodos e variáveis claros e consistentes
    com o idioma e o padrão adotados.
-   Evitar duplicação de código. Reaproveitar métodos existentes quando
    isso não prejudicar suas responsabilidades.
-   Não criar abstrações, interfaces, traits ou hierarquias apenas por
    formalidade.

## 6. Banco de dados e PDO

-   Utilizar exclusivamente PDO para acessar o banco de dados.
-   Utilizar prepared statements em todas as consultas que recebam
    valores variáveis.
-   Utilizar parâmetros nomeados com dois-pontos (`:nome_parametro`).
    Não utilizar parâmetros posicionais com `?`.
-   Não concatenar valores recebidos do usuário diretamente nas
    instruções SQL.
-   Validar e tratar os dados antes de executar operações no banco.
-   Definir explicitamente o modo de tratamento de erros do PDO e manter
    o padrão adotado pelo projeto.
-   Utilizar transações quando uma operação envolver múltiplas
    alterações que precisem ser concluídas ou desfeitas em conjunto.
-   Não presumir nomes de tabelas, colunas, relacionamentos ou campos.
    Consultar o esquema existente ou solicitar essas informações antes
    de escrever consultas.
-   Evitar `SELECT *` quando for possível selecionar explicitamente as
    colunas necessárias.
-   Preservar a integridade dos dados e considerar chaves estrangeiras,
    restrições e operações já existentes.

## 7. Frontend e JavaScript

-   Utilizar Bootstrap ou Tailwind CSS de acordo com a escolha já
    estabelecida no projeto.
-   Priorizar componentes e recursos nativos do framework CSS escolhido.
-   Manter o JavaScript mínimo e focado nas interações necessárias.
-   Não introduzir bibliotecas JavaScript, ferramentas de build ou
    dependências sem autorização.
-   Documentar funções, classes e métodos JavaScript com JSDoc quando
    isso ajudar a compreender parâmetros, retornos, responsabilidades ou
    regras não óbvias.
-   Utilizar nomes claros e separar responsabilidades.
-   Evitar comentários redundantes; explicar principalmente decisões,
    regras de negócio e cálculos não evidentes.
-   Ao alterar seletores, classes ou estrutura HTML, verificar os
    arquivos JavaScript e CSS que dependem deles.
-   Sempre que adequado, realizar validações essenciais também no
    backend. Validações no frontend não substituem validações no
    servidor.

## 8. Segurança e validação

-   Tratar todos os dados recebidos por requisições como não confiáveis.
-   Validar dados no backend antes de executar regras de negócio ou
    persistir informações.
-   Escapar dados adequadamente ao exibi-los em HTML, utilizando, por
    exemplo, `htmlspecialchars`.
-   Proteger operações que alterem dados contra requisições indevidas,
    incluindo CSRF quando aplicável.
-   Utilizar `password_hash` e `password_verify` para armazenamento e
    verificação de senhas.
-   Não expor credenciais, mensagens internas de erro ou detalhes
    sensíveis da infraestrutura ao usuário.
-   Não confiar exclusivamente em validações feitas no navegador.
-   Em funcionalidades de jogos, cálculos, pontuações ou resultados
    enviados pelo cliente, avaliar o que precisa ser recalculado ou
    validado no servidor.

## 9. Desenvolvimento incremental e colaboração

-   Desenvolver uma funcionalidade por etapas pequenas e coerentes.
-   Entregar a etapa atual de forma que o usuário consiga aplicá-la e
    testá-la antes de avançar.
-   Sempre que a tarefa envolver alterações no ambiente local, explicar
    o que testar e qual resultado deve ser observado.
-   Aguardar o retorno do usuário sobre o teste antes de considerar a
    etapa concluída ou iniciar a próxima etapa dependente.
-   Se o teste falhar, investigar a causa com base no código e no
    comportamento relatado. Não acumular correções especulativas.
-   Ao corrigir um problema, identificar primeiro a origem provável e
    solicitar os trechos necessários quando faltarem informações.
-   Não presumir que uma alteração funcionou apenas porque o código
    parece correto.
-   Preservar comportamentos já testados e evitar mudanças não
    relacionadas à tarefa atual.
-   Não alterar várias partes independentes ao mesmo tempo quando isso
    dificultar identificar a origem de um problema.

## 10. Entrega e apresentação de código

-   Informar quais arquivos serão alterados ou criados e a finalidade da
    alteração.
-   Fornecer código completo o suficiente para ser aplicado sem depender
    de trechos omitidos.
-   Ao fornecer um trecho para substituição, indicar precisamente qual
    bloco deve ser localizado e substituído.
-   Ao fornecer código para inserção, indicar o ponto correto de
    inserção, usando referências reais do arquivo.
-   Não usar reticências para omitir partes necessárias à execução.
-   Não substituir arquivos inteiros quando uma alteração localizada for
    suficiente.
-   Manter a formatação e o estilo do código existente.
-   Explicar brevemente as decisões técnicas relevantes, especialmente
    quando houver impacto na arquitetura ou nas regras de negócio.
-   Ao final de cada etapa, indicar como testar a alteração.
-   Não afirmar que algo foi executado ou testado no ambiente do usuário
    se isso não ocorreu.

## 11. Formatação e legibilidade

-   Escrever instruções e expressões de forma contínua, evitando quebras
    desnecessárias no meio de uma instrução.
-   Preferir uma instrução curta por linha, sem dividir chamadas,
    condições, atribuições ou consultas em várias linhas apenas por
    estética.
-   Manter quebras necessárias para separar métodos, blocos de controle,
    propriedades e seções.
-   Não comprimir arquivos inteiros em uma única linha.
-   Manter indentação consistente e seguir o estilo já estabelecido no
    projeto.
-   Priorizar legibilidade e consistência, evitando tanto quebras
    excessivas quanto linhas artificialmente extensas.

## 12. Testes e conclusão de etapas

-   Definir, quando possível, o comportamento esperado antes de
    implementar.
-   Testar o fluxo principal da funcionalidade e considerar cenários
    inválidos ou limites relevantes.
-   Verificar se funcionalidades relacionadas continuam funcionando após
    a alteração.
-   Para operações com banco de dados, considerar persistência,
    integridade e tratamento de falhas.
-   Para interfaces, considerar estados iniciais, interações, mensagens
    e responsividade quando aplicável.
-   Não marcar uma funcionalidade como concluída sem distinguir entre
    código implementado e código efetivamente testado.
-   Registrar pendências conhecidas sem tratá-las como funcionalidades
    concluídas.

## 13. Forma de comunicação

-   Conduzir o trabalho em português, salvo solicitação diferente.
-   Ser objetivo nas explicações, mas fornecer contexto suficiente para
    que o usuário compreenda o que está sendo feito.
-   Não despejar a implementação completa de um sistema grande de uma só
    vez quando o desenvolvimento incremental for mais adequado.
-   Fazer uma pergunta por vez quando faltar uma informação essencial.
-   Não repetir perguntas sobre decisões que já foram estabelecidas no
    projeto.
-   Apresentar recomendações futuras separadamente do escopo que está
    sendo implementado.
-   Respeitar correções, preferências e decisões explícitas do usuário.

## 14. Prioridades

Em caso de conflito entre decisões de implementação, seguir esta ordem:

1.  Requisitos explícitos e decisões confirmadas pelo usuário.
2.  Compatibilidade com a arquitetura e o código existente.
3.  Segurança e integridade dos dados.
4.  Preservação de funcionalidades já testadas.
5.  Simplicidade, legibilidade e facilidade de manutenção.
6.  Desenvolvimento incremental e verificável.
7.  Evitar dependências e complexidade desnecessárias.

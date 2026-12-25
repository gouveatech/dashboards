# GT-FRAMEWORK-064-DASHBOARDS-P1

> **Retomada:** contratos P1 e verificações locais passaram; o commit inicial está no remoto, e a correção da suíte de Frame está pronta e testada localmente.
> **Decisões:** UI e Assets obrigatórios; UI Live opcional; sem consultas, integrações de negócio, dependências JavaScript de build ou alteração de pacote estável.
> **Bloqueio atual:** nenhum; a CI precisa ser repetida após a correção do harness de navegador.
> **Próximo passo:** commitar os arquivos corretivos nomeados, enviar por fast-forward normal e confirmar os 17 jobs.

## Escopo implementado

Foi criado o candidato `gouveatech/dashboards` para a Onda 2, Raia 2C, com:

- `Dashboard`, `KpiCard`, `OperationBand`, `OperationMetric`, `MetricTone`, `CompactTimeline`, `TimelineEntry`, `ContextualAssistant` e `DashboardWidget` imutáveis e limitados;
- `DashboardRenderer` e `KpiCardRenderer`, compondo `gouveatech/ui` em um `RenderScope` por página;
- `WidgetRendererInterface`, `LinkWidgetRenderer` padrão e `UiLiveFrameWidgetRenderer` opcional, com um Frame por widget, URL local validada e link comum de fallback;
- `DashboardAssets` para CSS externo e `UiLiveDashboardAssets` para o controlador externo de visibilidade;
- estilos responsivos baseados em tokens semânticos do Design System, disclosures nativos, estados vazios, foco visível e respeito a movimento reduzido.

O package não calcula métricas, executa consultas, resolve tenant, decide autorização, faz polling ou contém serviço de IA. O app fornece valores já formatados. `gouveatech/ui` 0.1.1 tem `Card` genérico e não oferece hoje classe pública `KpiCard`; o wrapper P1 compõe esse `Card` sem modificar a biblioteca estável. DataLayer, DataGrid, Charts e Calendar permanecem na rota de cada widget e não se tornam dependências obrigatórias.

## Arquitetura e contratos

As dependências runtime são `gouveatech/ui:^0.1.1` e `gouveatech/assets:^0.1.0`; `gouveatech/ui-live:^0.1.0` aparece somente em `require-dev` e `suggest`. A instalação `--no-dev` deve renderizar links normais sem carregar UI Live.

Os conjuntos são listas tipadas e limitados: 12 KPIs, 8 faixas, 4 timelines com 25 entradas cada, 8 disclosures e 12 widgets; cada faixa contém 1–12 métricas. Texto requer UTF-8 válido e respeita limites por campo. IDs de widget são exclusivos por dashboard. Links de widget e ajuda aceitam apenas paths absolutos de mesma origem, sem scheme, URL protocol-relative, fragment, controles, espaços ou barras invertidas.

Ver [arquitetura e contratos](../ARCHITECTURE.md), [integração](../INTEGRATION.md), [threat model](../THREAT-MODEL.md) e [acessibilidade](../ACCESSIBILITY.md).

## Evidências locais

Ambiente local: PHP 8.5.13, Composer 2.9.5, Chrome headless real. As dependências foram resolvidas do Packagist; o lock fixa UI 0.1.1, Assets 0.1.0 e UI Live 0.1.0 como dependência de desenvolvimento.

- `composer validate --strict`: aprovado.
- `composer validate --strict` e `composer check`: lint de 32 arquivos PHP, 16 testes / 36 asserções, PHPStan máximo e `composer audit --locked` online sem advisories; o exemplo sintético renderizou 3966 bytes.
- `composer dump-autoload --classmap-authoritative` gerou classmap otimizado autoritativo de 1790 classes; `composer test` passou novamente nesse modo (16/36).
- `composer install --no-dev` removeu UI Live e as ferramentas de desenvolvimento; `composer minimal-runtime` renderizou o painel e o link local sem UI Live. Depois, `composer install` restaurou as dependências de desenvolvimento.
- `composer browser` passou em Chrome real: sete larguras (1920, 1440, 1366, 1280, 1024, 768 e 390), sem overflow; faixa operacional dentro de 1440×900; foco e 18 amostras de contraste em temas claro e escuro; Frame permaneceu adiado até aproximar-se da viewport e então carregou; link HTTP e disclosure nativo funcionaram com JavaScript desativado.
- A primeira CI pública `51801436944` (commit inicial `8a0a83c`) terminou em 15/17: os dois jobs de navegador falharam. Os logs mostraram que, sob `--virtual-time-budget`, Chrome moveu a página e atualizou a geometria, mas não emitiu evento nativo de scroll nem callback do observador. O controlador agora mantém caminhos de ativação pelo observador e por scroll/resize; o teste mede a geometria real, usa evento nativo quando disponível e dispara um evento sintético de controle somente quando o relógio virtual omite esse evento. Ele também confirma clique único e conteúdo carregado. A suíte completa local voltou a passar; essa alteração ainda aguarda CI pública.
- Code Audit local `scan . --fail-on low`: 49 arquivos, zero achados. A checagem de metadados Git ocorre depois do primeiro commit.

A suíte declara apenas as verificações listadas; não prova uso de leitor de tela ou conformidade WCAG integral.

## GitHub e CI

O repositório canônico `https://github.com/gouveatech/dashboards` foi criado pelo Claudinho, está público e vazio no início desta missão. Não houve nova tentativa de criação. O commit inicial `8a0a83c7871195c007c8ee4f73d808a7d57a3593` já foi enviado normalmente ao `main`, com autoria aprovada pelo git-meta. A CI pública inicial `51801436944` terminou 15/17 pelos dois jobs de navegador descritos acima; o commit corretivo está pendente. O workflow `.github/workflows/ci.yml` declara 17 jobs: 10 combinações PHP 8.1–8.5 em Ubuntu/Windows, dois jobs de navegador real, quatro de runtime mínimo e um de Code Audit/git-meta.

Não foi criada tag, GitHub Release nem registro Packagist, conforme o escopo P1.

## Limitações

- A versão local provada é PHP 8.5.13 em Windows; PHP 8.1–8.4 e os runners Ubuntu/Windows serão provados pela matriz CI pública.
- A suíte de navegador usa Chrome local com dados sintéticos; não inclui dispositivos físicos ou tecnologias assistivas.
- Cada endpoint widget é responsável por autenticação, autorização e isolamento de tenant, e precisa responder com o ID de Frame correspondente quando solicitado.

## Encerramento

O SHA funcional aprovado, SHA do commit inicial, commits documentais, resultado e link da CI serão registrados aqui depois do primeiro push e da aprovação integral da CI. A missão não cria versão pública nem Packagist.

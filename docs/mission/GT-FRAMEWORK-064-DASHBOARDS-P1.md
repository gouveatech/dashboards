# GT-FRAMEWORK-064-DASHBOARDS-P1

> **Retomada:** P1, Composer, navegador, runtime mínimo e CIs 51803285546, 51803704064 e 51804042237 passaram em 17/17; commits `8a0a83c`, `bf252f3`, `c4e5ffa` e `86362d3` estão no `main`.
> **Decisões:** UI e Assets obrigatórios; UI Live opcional; sem consultas, integrações de negócio, dependências JavaScript de build ou alteração de pacote estável.
> **Bloqueio atual:** nenhum.
> **Próximo passo:** liberar as reservas da missão e remover somente os temporários próprios.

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

- `composer validate --strict` e `composer check`: lint de 35 arquivos PHP, 16 testes / 36 asserções, PHPStan máximo e `composer audit --locked` online sem advisories; o exemplo sintético renderizou 3966 bytes.
- `composer dump-autoload --classmap-authoritative` gerou classmap otimizado autoritativo de 1790 classes; `composer test` passou novamente nesse modo (16/36).
- `composer install --no-dev` removeu UI Live e as ferramentas de desenvolvimento; `composer minimal-runtime` renderizou o painel e o link local sem UI Live. Depois, `composer install` restaurou as dependências de desenvolvimento.
- `composer browser` passou em Chrome real: sete larguras (1920, 1440, 1366, 1280, 1024, 768 e 390), sem overflow; faixa operacional dentro de 1440×900; foco e 18 amostras de contraste em temas claro e escuro; Frame permaneceu adiado até aproximar-se da viewport e então carregou; link HTTP e disclosure nativo funcionaram com JavaScript desativado.
- Com `--virtual-time-budget`, Chrome alterou a posição e a geometria, mas omitiu o evento nativo de scroll. O teste registra esse caso, usa o evento nativo quando presente e dispara um evento sintético de controle somente quando o relógio virtual o omite; o teste ainda confirma posição real, clique único e resposta real do Frame. Isso é uma limitação do relógio virtual do harness, não uma afirmação de teste físico de rolagem.
- A primeira CI pública [51801436944](https://github.com/gouveatech/dashboards/actions/runs/51801436944), no commit inicial, terminou 15/17: os dois jobs de navegador encontraram essa omissão do relógio virtual. O controlador passou a usar `IntersectionObserver` e fallback passivo de scroll/resize, e a regressão passou a exercitar o fallback sem ocultar a geometria. A CI corrigida [51803285546](https://github.com/gouveatech/dashboards/actions/runs/51803285546), no commit `bf252f35919c9c87400236c42911cdc7596efa17`, concluiu **17/17 jobs aprovados**.
- Code Audit local `scan . --fail-on low`: 49 arquivos, zero achados; scans finais `--changed` também sem achados. `git-meta` aprovou os quatro commits publicados, sem achados de autoria.

A suíte declara apenas as verificações listadas; não prova uso de leitor de tela ou conformidade WCAG integral.

## GitHub e CI

O repositório canônico `https://github.com/gouveatech/dashboards` foi criado pelo Claudinho, está público e vazio no início desta missão. Não houve nova tentativa de criação. O commit inicial `8a0a83c7871195c007c8ee4f73d808a7d57a3593`, a correção `bf252f35919c9c87400236c42911cdc7596efa17` e os commits documentais `c4e5ffa29c6691ab72d343ffc6bfbc2cfa1ce53b` e `86362d37f5ebc25ef11fc3b619da7b80951d42fa` foram enviados normalmente ao `main`, com autoria aprovada pelo git-meta. A CI inicial `51801436944` ficou 15/17 pelo harness virtual; as CIs `51803285546`, `51803704064` e `51804042237` passaram em 17/17. O workflow `.github/workflows/ci.yml` declara 17 jobs: 10 combinações PHP 8.1–8.5 em Ubuntu/Windows, dois jobs de navegador real, quatro de runtime mínimo e um de Code Audit/git-meta.

Não foi criada tag, GitHub Release nem registro Packagist, conforme o escopo P1.

## Catálogo ADM

A seção 32 foi adicionada em `docs/inventario/CATALOGO-APLICATIVOS-GOUVEATECH.md` e publicada no repositório ADM pelo commit `ab3cc5e39d07bdc81c0c6e78e7461f2ff7e2877b`. O catálogo mantém os 41 pacotes públicos Packagist; Dashboards ainda não foi tagueado nem publicado. O GitHub não reportou workflow ou status check para esse commit documental do ADM.

## Limitações

- Localmente, a prova foi feita em PHP 8.5.13/Windows; a CI pública cobriu PHP 8.1–8.5 em Ubuntu e Windows.
- A suíte de navegador usa Chrome local com dados sintéticos; não inclui dispositivos físicos ou tecnologias assistivas.
- Cada endpoint widget é responsável por autenticação, autorização e isolamento de tenant, e precisa responder com o ID de Frame correspondente quando solicitado.

## Encerramento

SHA funcional P1: `bf252f35919c9c87400236c42911cdc7596efa17`. HEAD final: `86362d37f5ebc25ef11fc3b619da7b80951d42fa`. CI funcional: `51803285546` (17/17); CIs documentais: `51803704064` e `51804042237` (ambas 17/17). O relatório e a seção 32 do catálogo ADM foram publicados por push normal. Veredito: **DASHBOARDS P1 IMPLEMENTADA E HOMOLOGADA NO GITHUB**. Tag, Release e Packagist permanecem para P3/P4.

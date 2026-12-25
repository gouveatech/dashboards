# GT-FRAMEWORK-066 — Dashboards v0.1.0: release e homologação pública (P3/P4)

> **Retomada**
> **Feito e provado:** `gouveatech/dashboards` v0.1.0 publicado. A tag anotada `e125c12` aponta para `5a0fac3`, que difere de `fee3593` (P2) só em documentação. A GitHub Release 497655452 foi gerada por workflow. No Packagist, source e dist apontam para `5a0fac3`, a marca auto-updated está ativa e o hook 729830639 é único. A regressão do pacote publicado passou em 16/16 jobs.
> **Decisões fechadas:** nenhum código funcional mudou. A regressão pública inclui Chrome real e o runtime mínimo, além da suíte unitária.
> **Bloqueio:** nenhum.
> **Próximo passo:** nenhum nesta raia. O catálogo ADM passa a registrar 42 pacotes.

Data: 25/12/2026. Agente: Claudinho (Claude Code). Repositório: https://github.com/gouveatech/dashboards

## 1. SHAs e diff de conformidade

| Item | Valor |
|---|---|
| SHA funcional aprovado na P2 (GT-FRAMEWORK-065) | `fee3593f4bc0dafda8a48e214a94db5915fbaea5` |
| Commit publicado (alvo da tag) | `5a0fac3dd6ee6bd3d1154285a56ae7faab2e5ff5`, `chore(release): prepare Dashboards 0.1.0` |
| Objeto da tag anotada `v0.1.0` | `e125c127433a173e59c044247145cea426f16cd8` (tipo `tag`, tagger Angelo Gouvea) |
| Workflow de Release | `dd8e0b0aefbda665cd1eff44dc78c1617ace643a` |
| Workflow de regressão pública | `66af8735d3f54df48e5665c8310b9756cc8e7389` (HEAD do código) |

`git diff fee3593 5a0fac3 -- composer.json composer.lock src resources examples tests scripts phpunit.xml.dist phpstan.neon.dist .gitattributes` sai vazio. Entre os dois commits mudaram apenas `CHANGELOG.md`, `README.md`, `SECURITY.md`, `docs/RELEASE-NOTES-v0.1.0.md` (novo) e o relatório 065. O `release.yml` repete essa mesma prova na CI antes de publicar e recusa a publicação se a tag não for anotada ou não apontar para o SHA esperado.

Os contratos foram mantidos: `php >=8.1 <8.6`, `gouveatech/ui ^0.1.1` e `gouveatech/assets ^0.1.0` obrigatórios, `gouveatech/ui-live ^0.1.0` apenas em `require-dev` e `suggest`. O pacote não tem Node, React nem build JavaScript.

## 2. Preparação documental (P3)

- `CHANGELOG.md`: a seção `0.1.0 — 2026-12-25` lista as funcionalidades e as nove correções da auditoria.
- `docs/RELEASE-NOTES-v0.1.0.md`: destaques, garantias e limites, verificação (D1–D9) e requisitos. É o texto da GitHub Release.
- `README.md`: descreve a versão 0.1.0, aponta para as notas e registra que os textos da interface estão fixos em pt-BR.
- `SECURITY.md`: tabela de versões suportadas (0.1.x) e o custo de renderização limitado (~200 KB no pior caso).
- ARCHITECTURE, INTEGRATION, ACCESSIBILITY e THREAT-MODEL já refletiam as correções da 065 e não foram alterados. As menções a "P1" nesses textos descrevem o escopo da fase e continuam corretas.

## 3. Tag e GitHub Release

- **Release:** https://github.com/gouveatech/dashboards/releases/tag/v0.1.0 (id 497655452, estável: draft=false, prerelease=false, publicada em 2026-12-25T19:33:51Z).
- **Geração:** workflow `Stable release`, run 51837144721, disparado pela CI verde 51836922550 de `dd8e0b0`.
  - O workflow conferiu a tag anotada, o alvo `5a0fac3` e o diff vazio contra `fee3593`.
  - Gerou o ZIP por `git archive` do alvo.
  - Publicou uma única vez com o token do repositório.
- **Segunda execução** (run 51838035256, sobre `66af873`): encontrou a Release existente e terminou sem alterar nada.

| Artefato | Bytes | SHA-256 |
|---|---|---|
| `gouveatech-dashboards-v0.1.0.zip` | 33.879 | `23be8b0832d75ca51bf7512ab7476aa06910f410bc5abdfa10e1ecc2c214797f` |
| `gouveatech-dashboards-v0.1.0.zip.sha256` | 99 | contém o hash acima; conferido com `sha256sum` sobre o ZIP baixado |
| Dist do Packagist (`api.github.com/.../zipball/5a0fac3…`) | 33.963 | `a73f2122b34c87628cf34a3eb526ab33bb84a7c5fb8936b0b5b240dd8e4a3899` |

Os dois ZIPs diferem em bytes porque o prefixo de pasta e os metadados de compressão não são iguais. O conteúdo é idêntico, conforme a seção 6.

## 4. Packagist (as seis evidências P4)

1. **Cadastro público.** Feito pela sessão autenticada do proprietário, sem token novo: https://packagist.org/packages/gouveatech/dashboards. O formulário avisou de nomes parecidos (`croogo/dashboards`, `sanatorium/dashboards`). Não se trata de fork: o nome vem do `composer.json` do repositório canônico.
2. **Versão e SHA corretos.** `repo.packagist.org/p2/gouveatech/dashboards.json` mostra `v0.1.0` com `source.reference` e `dist.reference` iguais a `5a0fac3dd6ee6bd3d1154285a56ae7faab2e5ff5` e `require` = `php >=8.1 <8.6`, `gouveatech/assets ^0.1.0`, `gouveatech/ui ^0.1.1`. Não há versões duplicadas: só `v0.1.0` e `dev-main`.
3. **Auto-update ativo.** A página do pacote exibe "This package is auto-updated" sem aviso de falha. A marca sozinha não basta como prova (lição da 055), por isso valem os itens 4 e 5.
4. **Webhook funcional.**
   - Depois do submit, rodei o `trigger-github-sync` do Packagist.
   - Em `/settings/hooks` há um único hook, id 729830639, `https://packagist.org/api/github` (push e repository_advisory), com "Last delivery was successful".
   - Sincronização observada: o push de `66af873` às 19:39:16 UTC fez o `dev-main` do Packagist passar de `dd8e0b0` para `66af873` às 19:39:34 UTC, sem nenhuma atualização manual. Isso confere com o `git ls-remote` do `main`.
   - A lista detalhada de entregas respondeu 401, porque exige o modo sudo do GitHub (código do proprietário). Não tentei contornar e usei a sincronização observável como evidência independente.
5. **Instalação pública pelo Composer.**
   - Num diretório vazio, sem repositório path, alias, VCS ou versão dev, rodei `composer require gouveatech/dashboards:0.1.0`. Resolveu dashboards 0.1.0, ui 0.1.1, assets 0.1.0 e design-system 0.1.0, todos estáveis do Packagist.
   - Sem UI Live, Node ou React. `composer audit --locked` não apontou vulnerabilidades, e um render simples passou.
   - Nesse consumidor, `composer validate --strict` só acusou o aviso de licença do `composer.json` que eu mesmo gerei com `composer init`. Os consumidores da seção 5 e da CI declaram licença e passam no modo estrito.
6. **Integridade da distribuição.** Ver a seção 6: tag, Release, dist do Packagist e vendor são idênticos arquivo por arquivo.

## 5. Regressão do pacote distribuído

### Local (Windows, PHP 8.5, scratchpad)

- **Consumidor com `gouveatech/dashboards: 0.1.0` do Packagist:**
  - suíte da tag com `--fail-on-skipped`: **OK, 36 testes, 88 asserções**;
  - de novo com classmap autoritativo: OK;
  - `composer validate --strict` e `composer audit --locked`: aprovados.
- **Navegador:** `scripts/browser-check.php` da tag, com `resources/` copiado do vendor (igual ao da tag pelo `diff -r`) e o UI Live público: **134 PASS, 0 FAIL, exit 0**. Os defeitos corrigidos na P2 foram confirmados no pacote publicado:
  - **D1:** o painel de ajuda fica dentro da viewport (left=0, right=375 em 390 px; right=426 nas larguras maiores).
  - **D2:** um Frame divergente no carregamento automático não navega a página (path=/). O link continua, aparece o rótulo de erro e o Frame não fica marcado como ocupado.
  - **D3:** o widget dentro de contêiner oculto continua adiado e carrega quando o contêiner aparece.
  - **D4:** a hierarquia de títulos não pula níveis (1,2,3,3,3,3,2,3,2,2,3).
  - **D5/D6/D7:** cobertos pelos testes unitários `AuditRegressionTest` executados contra o vendor.
  - **D8:** o fallback sem JavaScript usa link HTTP e disclosure nativo.
  - **D9:** largura real de 390 px (clientWidth 375) e carregamento por roda do mouse real, com 5 eventos wheel e 6 eventos scroll confiáveis e nenhum evento sintético, tanto pelo IntersectionObserver quanto pelo fallback de rolagem passiva.
  - Também passaram: tema escuro, contraste amostrado ≥ 4,5, foco visível e ausência de rolagem horizontal em 7 larguras.
- **Runtime mínimo:** só `gouveatech/dashboards: 0.1.0` instalado (assets, dashboards, design-system, ui). `minimal-runtime-check.php` passou com autoload padrão e com classmap autoritativo.

### CI pública: `.github/workflows/published.yml`, run 51837803276, 16/16

- `published-suite`, 10 jobs (PHP 8.1–8.5 × Ubuntu e Windows):
  - instala do Packagist e confere que a tag é anotada e aponta para `5a0fac3`;
  - confere no `composer.lock` a versão `v0.1.0` com source e dist em `5a0fac3`;
  - compara o vendor com o `git archive` da tag usando `diff -r`;
  - roda a suíte da tag com `--fail-on-skipped`, nos autoloads padrão e autoritativo.
- `published-browser`, 2 jobs (Ubuntu e Windows): Chrome real com o harness CDP da tag e `resources/` vindo do vendor.
- `published-minimal`, 4 jobs (PHP 8.1 e 8.5 × Ubuntu e Windows): confere a ausência de UI Live, `package.json` e `node_modules`, e passa no modo estrito, no audit e no runtime mínimo com os dois autoloads.

Nenhum job usa o código local: cada um instala do Packagist e só copia da tag os testes e os scripts, que são export-ignore no pacote.

## 6. Integridade (comparação por conteúdo)

São 33 arquivos e 64.959 bytes descomprimidos. O SHA-256 de cada arquivo é idêntico nas quatro fontes: `git archive v0.1.0`, ZIP da Release, zipball do Packagist e `vendor/gouveatech/dashboards`. Não há arquivo a mais nem a menos. A CI repete a comparação vendor × tag em todos os jobs da `published-suite`.

| Bytes | SHA-256 | Arquivo |
|---:|---|---|
| 111 | `e441f7254eaf2ab9ecaa5a570d8f3e63b770678808d886f59c0b099b7a8277d8` | ARCHITECTURE.md |
| 1358 | `45e77393620d60a3ec991e284542b8622974594851950a01bd1a1df6cc195b60` | CHANGELOG.md |
| 1070 | `6e898432116d4a0001a6d02d0977b952a0abe3f3303b55e1a70e3511a4de1a73` | LICENSE |
| 4407 | `4b94e94bc5a5648c6664355563b566a2410784335adb77ee858c22657944afd4` | README.md |
| 907 | `bcc8b7207eed25b12f454d5de1c026ba42ff3be65ee560b6352bc7b94c172baf` | SECURITY.md |
| 1956 | `313ad92e1e422738a0937ba25bcb83dd3bd295f4e02e2390ddac5d4c57072a6c` | composer.json |
| 1518 | `b24ce0b986b3c5e3649d213393f644f38b3e26e0cf049c3ae12cd9849f78bd5b` | docs/ACCESSIBILITY.md |
| 3826 | `269cb5ccf07d5223ceaf005da75d6acf8671ad337edbc379c08ab3c1dbda3087` | docs/ARCHITECTURE.md |
| 2074 | `34e37f3e627c411d9180c8ad27f953e5befdef0a5fe3dc3c946b09ad0b1ffa37` | docs/INTEGRATION.md |
| 4037 | `1395655e42285fb13a732a5f6a5343685d695514d04fbffa16c9006dffcc787b` | docs/RELEASE-NOTES-v0.1.0.md |
| 2576 | `ae4e60622147f1b59f29604ac877269d3ad8ef66e9363d4cbc253242350f083e` | docs/THREAT-MODEL.md |
| 2250 | `1e7bcc18f5aec3fd4d69838e7f656183ce5171f4d7327e682824bdd622c6fd60` | examples/basic.php |
| 427 | `b5942b8bb8ae8eb9f99ce8684d35b1a664f366d8fccb60b8e9184dd7bd0f5950` | llms.txt |
| 4681 | `59d88b32c29b2b4292d41f17d0ba12756b323b99c2c4005437d0a1beae660f3f` | resources/dashboard-widgets.mjs |
| 7422 | `82bc43243fad890534551d04907d5433a08e9bae4ff83d8023919b03519a05e4` | resources/dashboard.css |
| 707 | `dbb25cb6eaec647069a56fa68d24b1144c377c308adf0963c183c9352e38230f` | src/CompactTimeline.php |
| 1000 | `62f2154735408be5a44fb2192bb6b521aa8697ff4ac25e77b0b8d5150a85ee7f` | src/ContextualAssistant.php |
| 2532 | `d88d86593f66772d5d21976a7d4da6d3b5b7d765fad94c44c42ff8e66073cee3` | src/Dashboard.php |
| 9328 | `cfb2e7193fb347503896ff70b4daa02bf0de35243f7e4de75f902120127d7138` | src/DashboardRenderer.php |
| 581 | `fcd7ba26b133c4a5c33336ef3f2a168dc24eba5aa4314d850afbbce5a41f2d60` | src/DashboardResources.php |
| 1526 | `2804e89484b8f5ebb922c51e06483085c7e292573d55aa21b19e07b1c6b78721` | src/DashboardWidget.php |
| 1171 | `e7da9638317c1f033a8b90f5b103bca6c646120766db025689cfe1c0c6170bd3` | src/Integration/Assets/DashboardAssets.php |
| 1183 | `a0bc4a7156490cc626d94b7ee362458ad240d4327135596bb919a7c04dd85313` | src/Integration/UiLive/UiLiveDashboardAssets.php |
| 1534 | `4bcbe8b6315b98f4f37e4cd762f9d3d8484db58590266b1cd39eb718809af486` | src/Integration/UiLive/UiLiveFrameWidgetRenderer.php |
| 1579 | `e538885c9cf7aae9290496ff5972673033a363f8f85ab767307025cf4a740a77` | src/Internal/DashboardText.php |
| 643 | `aeb9d5a8c85ea48ba4b1a49fd2525b56248384db4f4da6f7b8e6bc40d34d3b54` | src/KpiCard.php |
| 941 | `646e6268a3a2e819882cd47b3208f41a5a1758ebd3b729e43b2ffefa0da10f43` | src/KpiCardRenderer.php |
| 640 | `a545276f431192c055c710adec71c4a5e8eac765ba0aa3a0a5173373b2f190ce` | src/LinkWidgetRenderer.php |
| 304 | `2e5504bc1db7968aa8119839a31561252ce190cf7ccd930ac215049ccbf3bc22` | src/MetricTone.php |
| 857 | `4f1348631210358b7855df06dad0905bd8895cd3b43bca4edcbc17b7ea810533` | src/OperationBand.php |
| 536 | `9db72fb574d8bf3f8d9f7b0b57561e06fd1a4c2b87316624b41b79367edf7353` | src/OperationMetric.php |
| 942 | `a421e02e0f1c49c7d507050719bdb1cd18254d1e60ec78d4f19d0af551f6cb71` | src/TimelineEntry.php |
| 335 | `4be8c30ff2abbd537b88913ed44bf4f5a7641075f01f1fd74147e89c3d224298` | src/WidgetRendererInterface.php |

## 7. Qualidade e CI

| Commit | CI | Outros workflows |
|---|---|---|
| `5a0fac3` (alvo da tag) | 51836532972, 17/17 | — |
| `dd8e0b0` | 51836922550, 17/17 | Stable release 51837144721, sucesso (publicou) |
| `66af873` | 51837803195, 17/17 | Published package regression 51837803276, 16/16; Stable release 51838035256, sucesso (sem efeito) |

- **`composer check` local no HEAD:** validate --strict, lint, 36 testes / 88 asserções, PHPStan nível máximo sem erros, audit limpo e exemplo de 4.076 bytes.
- **Code Audit:** `gtaudit scan` sem achados em cada arquivo alterado.
- **git-meta:** `--range origin/main..HEAD` com a política do git-guard sem achados antes de cada push, inclusive o da tag. Todos os commits usam a identidade Angelo Gouvea e não têm coautoria de IA.
- **Logs dos jobs:** o `gh` não está disponível neste ambiente, então os logs não foram baixados. A evidência é o status de cada job pela API pública do GitHub. Os mesmos comandos rodaram localmente com o resultado registrado na seção 5.

## 8. Limitações remanescentes (sem mudança desde a P2)

- Não há certificação nem declaração de conformidade WCAG, nem teste com leitor de tela ou em aparelho físico. As medições foram feitas só no Chrome.
- Os textos da interface estão fixos em pt-BR. Registrado como sugestão de evolução, não como defeito.
- Caracteres de inversão bidirecional são aceitos (com escape) e podem reordenar visualmente um rótulo.
- Com 12 KPIs em 1440×900, a faixa de operação termina cerca de 110 px abaixo da dobra.
- Os IDs de widget precisam ser únicos no documento inteiro, porque escopos com prefixos diferentes não detectam a colisão (documentado).
- O detalhe das entregas do webhook exige sudo do proprietário. Ficou substituído pela sincronização observada do `dev-main`.
- O proprietário NTFS dos arquivos criados localmente não foi verificado.

## 9. Encerramento

Não houve alteração em produção nem em outras bibliotecas, e nenhuma tag existente foi movida. As reservas foram liberadas, e os temporários do scratchpad e a aba do Chrome foram encerrados.

**Veredito: DASHBOARDS v0.1.0 PUBLICADO E HOMOLOGADO NO PACKAGIST.**

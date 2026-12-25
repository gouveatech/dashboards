# GT-FRAMEWORK-065-DASHBOARDS-AUDIT

> **Retomada:** auditoria P2 concluída. Nove defeitos reproduzidos e corrigidos no commit funcional `fee3593f4bc0dafda8a48e214a94db5915fbaea5` (CI 51813801127, 17/17).
> **Decisões:** contratos públicos preservados; o carregamento automático busca o Frame sem clicar no link; o harness de navegador usa o DevTools Protocol em tempo real; strings fixas em pt-BR ficam como limitação, não como defeito.
> **Bloqueio atual:** nenhum.
> **Próximo passo:** P3/P4 (tag v0.1.0, GitHub Release, Packagist), quando autorizadas.

## Escopo auditado

- **Commits:** SHA funcional da P1 `bf252f35919c9c87400236c42911cdc7596efa17`; HEAD auditado `1602669a537014a816df85a71503175a02a0ceae`. Os commits entre eles são documentais (`git diff bf252f3 1602669 -- src resources` vazio).
- **Código:** as 16 classes públicas, o controlador `dashboard-widgets.mjs`, a folha `dashboard.css`, o fixture e o harness de navegador.
- **Documentos:** ROADMAP, SEQUENCIA-TECNICA, ARCHITECTURE, INTEGRATION, THREAT-MODEL e ACCESSIBILITY.

A auditoria não repetiu os testes da P1. Construiu casos adversos próprios em PHP, num fixture separado no Chrome real (extensão, com roda do mouse real) e num harness novo de navegador. Os casos de recurso usaram todos os limites preenchidos ao mesmo tempo.

## Conferência de arquitetura (sem defeito)

- Os objetos são `final` com propriedades `readonly`. As coleções são listas tipadas com contagem máxima e preservam a ordem recebida. Não há estado global.
- `Dashboard` não consulta dados, não calcula métricas, não resolve tenant e não decide autorização.
- `RenderScope` compartilhado recusa ID de Frame repetido (`DuplicateIdException`).
- Duas renderizações consecutivas com escopos novos produzem saída idêntica.
- O escaping contextual cobre todos os campos: um payload com `<script>`, `<img onerror>`, aspas e `&amp;` sai só como texto.
- **Política de URL:** recusa scheme, `//host`, barra invertida, fragmento, espaço e controles. Sequências codificadas como `/%2F%2Fevil.com`, `/%5C` e `/%0d%0a` continuam sendo caminho local, porque o navegador não as decodifica em host. A documentação já dizia que URL local não é autorização.
- UI 0.1.1 e Assets 0.1.0 são as dependências de runtime; UI Live 0.1.0 é opcional. Não há Node nem React.

## Defeitos e correções

Cada defeito tem regressão que falha no código da P1. A prova foi feita com a árvore `bf252f3` extraída e os testes novos copiados para ela:
- `AuditRegressionTest`: 16 falhas em 20 testes. Os 4 testes que passam são de cobertura (limites, renderizações consecutivas, anos de fronteira e texto com espaços nas bordas);
- verificação de navegador: falharam o painel de ajuda, o Frame com ID errado e o widget oculto.

| # | Gravidade | Defeito | Reprodução na P1 | Correção |
|---|---|---|---|---|
| D1 | **Alta** | O painel de ajuda aberto saía da tela pela esquerda e ficava ilegível. Era ancorado em `inset-inline-end` do próprio `details`, que fica na borda esquerda. Painéis abertos também se sobrepunham. | Borda esquerda do painel: −284 px (390), −378 px (768 a 1366) no Chrome real; −201 px (390) e −269 px (1440) no harness. Captura: só os finais das linhas ("vras.") apareciam. | Painel ancorado em `inset-inline-start` dentro do contêiner `.gt-dashboard__assistants`, com largura máxima de `min(28rem, 100%)`. Os `details` de um painel formam um grupo exclusivo (`name` gerado pelo escopo). |
| D2 | **Média** | O carregamento automático clicava o link, herdando a regra do UI Live para clique do usuário. Com resposta GET 200 sem o Frame correspondente, ou com `X-GT-Visit`, a página inteira navegava só por causa da rolagem. | Chrome real: rolar até o widget `wrongid` levou a página para `/w/wrongid`, e o painel sumiu. | O controlador busca o Frame com os cabeçalhos do UI Live (`X-GT-Frame`, `mode: same-origin`, `no-store`), sanitiza a resposta e aplica `morph()` do UI Live. Frame ausente, `X-GT-Visit`, status 5xx, tipo não HTML ou erro de rede deixam o link no lugar e mostram o rótulo de erro localizado do Frame. Desconectar o widget ou iniciar uma visita do UI Live aborta a requisição. |
| D3 | Baixa | Widget dentro de contêiner oculto carregava na hora: o retângulo zerado passava na checagem de proximidade. | Chrome real: widget em `<div hidden>` carregado com altura 0. | `checkVisibility()`, com `getClientRects()` como alternativa, antes da checagem de proximidade. Ao revelar o contêiner, o `IntersectionObserver` dispara o carregamento. |
| D4 | Baixa | Títulos saltavam de nível: os KPIs (h3) vinham logo após o h1. | Sequência de títulos `1,3,2,3,2,3`. | Título h2 "Indicadores" com `gt-visually-hidden` (Design System), e a seção passa a ser rotulada por ele (`aria-labelledby`). |
| D5 | Baixa | Controles C1 (U+0080 a U+009F) eram aceitos em texto e em URL, contra o contrato documentado ("sem controles"). | `KpiCard("a\u{85}b")` e `/a\u{85}b` aceitos. | Rejeição de `\x{80}-\x{9f}` nos dois validadores. |
| D6 | Baixa | Texto obrigatório só com espaços ou caracteres invisíveis gerava títulos e regiões sem nome acessível. | Título `'   '` aceito. | Texto obrigatório precisa de ao menos um caractere visível. |
| D7 | Baixa | Instante fora dos anos 0001 a 9999 gerava `datetime` inválido em HTML. | Atributos `-0001-01-01T…` e `0000-06-01T…`. | `TimelineEntry` recusa anos fora de 0001 a 9999. |
| D8 | Baixa | Sem o runtime, o texto do placeholder prometia um carregamento automático que nunca acontecia. | No modo sem JavaScript, "O conteúdo será carregado quando este widget aparecer na tela" aparecia mesmo assim. | `:root:not(.gt-live-js) .gt-dashboard__widget-placeholder { display: none }`. O link continua visível. |
| D9 | Média (evidência) | O harness de navegador não provava o que afirmava. | Em "390 px", o Chrome headless renderizava 485 px CSS (largura mínima da janela). Sob `--virtual-time-budget`, nem o `IntersectionObserver` nem o scroll nativo disparavam: o carregamento da P1 dependia do evento sintético. | Novo `scripts/browser-cdp.php`: cliente DevTools Protocol mínimo em PHP, sem dependências e fora da distribuição. Executa em tempo real, com `Emulation.setDeviceMetricsOverride` (390 exatos) e rolagem por `Input.dispatchMouseEvent mouseWheel`. A verificação exige eventos de roda e de scroll confiáveis (`isTrusted`) e não dispara nenhum evento sintético. |

Lacuna documental corrigida: `frameId()` (`gt-dashboard-<id>`) não leva o prefixo do escopo, porque o endpoint precisa responder com o mesmo ID. A documentação agora diz que os IDs de widget devem ser únicos no documento inteiro quando vários painéis dividem uma página. Escopos com prefixos diferentes não detectam a colisão; um escopo compartilhado recusa.

Documentos atualizados por causa dos achados: CHANGELOG, README, ARCHITECTURE, INTEGRATION, ACCESSIBILITY e THREAT-MODEL. O único teste da P1 alterado é a asserção que fixava o HTML exato do `<details>`, que agora tem `name`.

## Limites e recursos

Todos os limites foram preenchidos ao mesmo tempo, cada campo no limite de bytes: 12 KPIs, 8 faixas com 12 métricas cada, 4 timelines com 25 entradas cada, 8 disclosures com links de 2.047 bytes e 12 widgets. Ambiente: PHP 8.5.13, Windows 11.

| Caso | HTML | Tempo | Pico de memória |
|---|---|---|---|
| Texto simples no máximo | 202.423 bytes | 13,2 ms | 3,0 MB |
| Texto que só se escapa (`<` e `"`), subconjunto KPIs + ajuda | 178.636 bytes | 2,8 ms | 3,3 MB |

A saída cresce de forma linear com a entrada: o escaping multiplica cada byte por no máximo 6. Não há laços aninhados sobre dados do chamador. A regressão `testEveryDocumentedLimitAcceptsItsMaximumAndRejectsOneMore` fixa o teto de 512 KB e recusa um item a mais em cada coleção.

Na faixa de operação em 1440×900 com 12 KPIs, a seção começa em 676 px, visível. A faixa com 5 métricas termina em 1011 px, o que exige cerca de 110 px de rolagem. Com 4 KPIs, a faixa inteira cabe nos 900 px (verificado pelo harness). Registro como medição: o roadmap pede visibilidade "sem rolagem excessiva".

## Navegador

**Harness CDP, `composer browser`, Chrome headless em tempo real: 134 verificações aprovadas, nenhuma falha.**
- **Larguras:** 1920, 1440, 1366, 1280, 1024, 768 e 390 no tema claro; 390 e 1440 no escuro.
- **Em cada largura:** sem overflow horizontal; painel de ajuda dentro da viewport (em 390: 0 a 375 px); títulos sem salto (`1,2,3,3,3,3,2,3,2,2,3`); foco visível com contorno de ao menos 3 px; 18 amostras de contraste ≥ 4,5:1.
- **Adiamento com roda nativa:**
  - pelo `IntersectionObserver`: 5 eventos de roda e 6 de scroll confiáveis; o widget ficou adiado até se aproximar e carregou sem sair do documento;
  - pelo caminho alternativo de scroll, com `IntersectionObserver` removido: o mesmo resultado.
- **Frame com ID errado:** a página ficou em `/`, o link continuou, apareceu o rótulo de erro e o Frame não ficou `aria-busy`.
- **Widget oculto:** adiado enquanto oculto; carregou ao ser revelado.
- **Sem JavaScript:** link HTTP e `details` nativo funcionando, sem scripts de módulo.

**Chrome real, extensão, janela de 1360 px, roda do mouse real:**
- **Antes da correção (P1):** com um widget, carregou uma vez, com um clique e 3 listeners adicionados e 3 removidos. Com três widgets, cada um carregou só ao se aproximar (o terceiro só com a roda), com 9 listeners adicionados e 9 removidos. Remover o widget do DOM liberou 3 de 3 listeners.
- **Depois da correção:** o Frame com ID errado e a resposta 500 ficaram na página, com "Não foi possível atualizar este conteúdo." e o link "Carregar widget". O painel ficou em 0–448 px.
- **Teclado:** a ordem de foco segue a ordem visual (resumo da ajuda → Enter abre → link do painel → link do widget). Não há armadilha de foco.

**CI pública:** os jobs "Real browser" em Ubuntu e Windows executam o harness CDP. Os logs desses jobs não foram baixados, porque o `gh` não estava disponível neste ambiente; a evidência é o status `success` dos dois jobs, e o script sai com erro em qualquer verificação que falhe.

## Composer e compatibilidade

- **Local:**
  - `composer check`: validate strict, lint, PHPUnit 36 testes / 88 asserções, PHPStan máximo sem erros, audit online sem advisories e exemplo (4.076 bytes);
  - classmap autoritativo: 36/88;
  - `composer install --no-dev`: só UI, Assets e Design System; `composer minimal-runtime` renderizou sem UI Live. O lock não mudou.
- **Consumidor descartável:**
  - `gouveatech/dashboards` do GitHub público em `fee3593`; UI 0.1.1, Assets 0.1.0 e Design System 0.1.0 do Packagist;
  - instalação sem UI Live, sem Node e sem `package.json`; `composer audit` sem advisories;
  - o smoke passou com autoload padrão e autoritativo, sem e com `gouveatech/ui-live:^0.1.0` público: título oculto, grupo dos `details`, link local, Frame só com UI Live e rejeição de C1.
- **CI do commit funcional:** [51813801127](https://github.com/gouveatech/dashboards/actions/runs/51813801127), 17/17: PHP 8.1–8.5 × Ubuntu/Windows, navegador real Ubuntu/Windows, runtime mínimo PHP 8.1/8.5 × Ubuntu/Windows e Code Audit/git-meta.
- **Code Audit `scan --changed`:** 19 arquivos, zero achados. **git-meta** de `fee3593`: zero achados.

## Limitações remanescentes

- **Limitações de teste:**
  - não houve teste com leitor de tela nem em dispositivo físico, e não declaro conformidade WCAG;
  - o harness CDP cobre apenas Chrome; Firefox e Safari não foram testados;
  - o grupo exclusivo de `details` (`name`) depende de suporte do navegador; sem ele, painéis podem se sobrepor, mas cada um continua dentro da viewport.
- **Fora do escopo da P1:** as strings fixas da interface ("Indicadores", "Abrir widget", "Carregar widget", "Ajuda contextual") estão em pt-BR e não há opção de idioma. É uma sugestão de evolução, não um defeito.
- **Comportamento aceito:** caracteres bidirecionais (U+202E) são aceitos porque texto da direita para a esquerda precisa deles. Podem reordenar a aparência de um rótulo, mas não alteram a marcação (mesma decisão do Calendar).
- **Medição:** com 12 KPIs, a faixa de operação em 1440×900 começa visível, mas termina cerca de 110 px abaixo da dobra.
- **Responsabilidade do app:** cada endpoint de widget continua responsável por autenticação, autorização, tenant e por responder com o ID de Frame correto.

## Encerramento

- **SHA funcional aprovado:** `fee3593f4bc0dafda8a48e214a94db5915fbaea5`.
- **CI funcional:** 51813801127, 17/17.
- **Escopo preservado:** sem tag, sem GitHub Release, sem Packagist, sem alteração em produção ou em bibliotecas homologadas. A contagem de pacotes no Packagist permanece em 41.

Veredito: **DASHBOARDS P2 APROVADO PARA RELEASE**.

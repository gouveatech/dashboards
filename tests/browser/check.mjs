const output = document.createElement('output');
output.id = 'dashboard-browser-result';
output.setAttribute('aria-live', 'polite');
document.body.append(output);

const checks = [];
const check = (name, passed, detail = '') => {
  checks.push(`${passed ? 'PASS' : 'FAIL'} ${name}${detail === '' ? '' : ` (${detail})`}`);
  if (!passed) throw new Error(name);
};
const sleep = (milliseconds) => new Promise((resolve) => setTimeout(resolve, milliseconds));

function color(value) {
  const parts = value.match(/[\d.]+/g)?.map(Number) ?? [];
  if (parts.length < 3) return null;
  return [parts[0], parts[1], parts[2], parts.length > 3 ? parts[3] : 1];
}

function effectiveBackground(element) {
  let current = element;
  while (current) {
    const parsed = color(getComputedStyle(current).backgroundColor);
    if (parsed && parsed[3] > 0) return parsed;
    current = current.parentElement;
  }
  return [255, 255, 255, 1];
}

function luminance(rgb) {
  const channels = rgb.slice(0, 3).map((value) => {
    const channel = value / 255;
    return channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4;
  });
  return channels[0] * 0.2126 + channels[1] * 0.7152 + channels[2] * 0.0722;
}

function contrast(foreground, background) {
  const alpha = foreground[3];
  const composited = foreground.slice(0, 3).map((value, index) => value * alpha + background[index] * (1 - alpha));
  const first = luminance(composited);
  const second = luminance(background);
  return (Math.max(first, second) + 0.05) / (Math.min(first, second) + 0.05);
}

async function run() {
  await sleep(100);
  const mode = new URLSearchParams(location.search).get('mode') ?? 'layout';
  const root = document.querySelector('.gt-dashboard');
  check('server-rendered dashboard exists', Boolean(root));
  check('Dashboard stylesheet loaded', Array.from(document.styleSheets).some((sheet) => sheet.href?.endsWith('/dashboard.css')));

  const frame = document.querySelector('[data-gt-frame="gt-dashboard-orders"]');
  const frameLink = frame?.querySelector('a[data-gt-dashboard-load][href]');
  const waitFor = async (condition, milliseconds) => {
    const deadline = Date.now() + milliseconds;
    while (!condition() && Date.now() < deadline) await sleep(50);
    return condition();
  };
  const isLoaded = () => Boolean(frame?.querySelector('[data-widget-loaded="true"]'));

  if (mode === 'lazy' || mode === 'lazy-fallback') {
    check('widget frame and fallback link exist', Boolean(frameLink));
    check('UI Live runtime and controller are active', document.documentElement.classList.contains('gt-live-js')
      && document.querySelector('[data-gt-controller~="dashboard-widget"]') !== null);
    check(mode === 'lazy' ? 'IntersectionObserver is available' : 'IntersectionObserver removed for the fallback path',
      (typeof IntersectionObserver === 'function') === (mode === 'lazy'));
    await sleep(250);
    check('widget remains deferred before approaching viewport', !isLoaded());
    check('frame fallback link is keyboard-focusable', frameLink.tabIndex === 0);
    let scrollEvents = 0;
    let trustedWheel = 0;
    window.addEventListener('scroll', (event) => { if (event.isTrusted) scrollEvents++; }, { passive: true });
    window.addEventListener('wheel', (event) => { if (event.isTrusted) trustedWheel++; }, { passive: true });
    // The harness now turns the real mouse wheel through the DevTools input domain; nothing here scrolls.
    output.dataset.ready = 'scroll';
    const inView = () => {
      const rect = frame.getBoundingClientRect();
      return rect.bottom >= 0 && rect.top <= innerHeight;
    };
    check('native mouse wheel brings the widget into the viewport', await waitFor(inView, 15000), `trusted wheel events=${trustedWheel}; scrollY=${Math.round(scrollY)}`);
    const loaded = await waitFor(isLoaded, 8500);
    check(mode === 'lazy' ? 'IntersectionObserver loads the widget' : 'passive scroll fallback loads the widget',
      loaded, `trusted wheel events=${trustedWheel}; trusted scroll events=${scrollEvents}; state=${frame.getAttribute('data-gt-state')}`);
    check('no synthetic event was involved', trustedWheel > 0 && scrollEvents > 0);
    check('widget stays in the dashboard document', location.pathname === '/');
  } else if (mode === 'missing') {
    const settled = await waitFor(() => document.querySelector('[data-gt-dashboard-state="unavailable"]') !== null, 8500);
    check('automatic load of a mismatched frame does not navigate the page', location.pathname === '/' && settled, `path=${location.pathname}`);
    check('ordinary widget link remains available', Boolean(frame?.querySelector('a[data-gt-dashboard-load][href="/widgets/missing"]')));
    check('unavailable state uses the frame error label', frame?.querySelector('.gt-dashboard__widget-placeholder')?.textContent === frame?.getAttribute('data-gt-error-label'));
    check('frame is not left busy', !frame?.hasAttribute('aria-busy'));
  } else if (mode === 'hidden') {
    await sleep(1500);
    check('hidden dashboard keeps its widget deferred', Boolean(frameLink) && !isLoaded() && frame.getClientRects().length === 0);
    document.getElementById('hidden-dashboard').hidden = false;
    const loaded = await waitFor(isLoaded, 8500);
    check('widget loads after its container is revealed', loaded);
  } else {
    check('no horizontal overflow', document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1);
    if (innerWidth >= 1440) {
      check('operation band is visible at 1440x900', document.querySelector('.gt-dashboard__operations').getBoundingClientRect().bottom <= 900);
    }
    const widgetsHeading = document.querySelector('.gt-dashboard__widgets > h2');
    const firstWidget = document.querySelector('.gt-dashboard__widget');
    if (widgetsHeading && firstWidget) {
      check('widget heading precedes widget cards', widgetsHeading.getBoundingClientRect().bottom <= firstWidget.getBoundingClientRect().top + 1);
    }
    check('context help uses native disclosure', document.querySelector('.gt-dashboard__assistant > summary')?.tabIndex === 0);
    check('widget fallback link is keyboard-focusable', document.querySelector('.gt-dashboard__widget-link')?.tabIndex === 0);
    const summary = document.querySelector('.gt-dashboard__assistant > summary');
    summary.focus({ focusVisible: true });
    check('context help accepts browser focus', document.activeElement === summary);
    check('focus indicator is visible', summary.matches(':focus-visible') && Number.parseFloat(getComputedStyle(summary).outlineWidth) >= 3);
    summary.parentElement.open = true;
    const panel = summary.parentElement.querySelector('.gt-dashboard__assistant-body').getBoundingClientRect();
    check('context help panel stays inside the viewport', panel.left >= 0 && panel.right <= document.documentElement.clientWidth + 1, `left=${Math.round(panel.left)} right=${Math.round(panel.right)} width=${document.documentElement.clientWidth}`);
    const levels = Array.from(root.querySelectorAll('h1, h2, h3, h4, h5, h6')).map((heading) => Number(heading.localName.slice(1)));
    check('heading levels never skip', levels.every((level, index) => index === 0 || level <= levels[index - 1] + 1), levels.join(','));
    const checksForContrast = document.querySelectorAll('.gt-dashboard__kpi-value, .gt-dashboard__kpi-context, .gt-dashboard__metric, .gt-dashboard__timeline-time, .gt-dashboard__timeline-label, .gt-dashboard__timeline-detail, .gt-dashboard__assistant > summary, .gt-dashboard__widget-link, .gt-dashboard__widget-description');
    const assistantBody = document.querySelector('.gt-dashboard__assistant-body');
    const assistantText = assistantBody?.querySelectorAll('p, a') ?? [];
    const contrastFailures = [];
    for (const element of [...checksForContrast, ...assistantText]) {
      const foreground = color(getComputedStyle(element).color);
      const background = effectiveBackground(element);
      const ratio = foreground ? contrast(foreground, background) : 0;
      if (ratio < 4.5) contrastFailures.push(`${element.className || element.localName}: ${ratio.toFixed(2)} fg=${getComputedStyle(element).color} bg=${background.slice(0, 3).join(',')}`);
    }
    check(`sampled text contrast >= 4.5 (${checksForContrast.length + assistantText.length} elements)`, contrastFailures.length === 0, contrastFailures.join(', '));
  }

  output.textContent = checks.join('; ');
  output.dataset.browserStatus = 'pass';
}

run().catch((error) => {
  output.textContent = `${checks.join('; ')}; FAIL ${error instanceof Error ? error.message : 'browser assertion'}`;
  output.dataset.browserStatus = 'fail';
});

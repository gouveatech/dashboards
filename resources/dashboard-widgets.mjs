import { Controller, morph, register, sanitize } from 'gouveatech-ui-live/ui-live.mjs';

const FRAME_ID = /^gt-dashboard-[a-z][a-z0-9_-]{0,47}$/;
const sameOrigin = (url) => url.origin === location.origin && (url.protocol === 'http:' || url.protocol === 'https:');
const rendered = (element) => (typeof element.checkVisibility === 'function'
  ? element.checkVisibility()
  : element.getClientRects().length > 0);

/**
 * Load the widget's same-origin frame once it is rendered and approaches the viewport.
 * The automatic load never navigates the page: a missing frame, a redirect request or an error
 * leaves the ordinary link in place, and only a person's click follows UI Live's full navigation rules.
 */
class DashboardWidgetController extends Controller {
  connect() {
    const frameId = this.element.getAttribute('data-gt-dashboard-frame') || '';
    if (!FRAME_ID.test(frameId)) return;
    const frame = document.getElementById(frameId);
    if (!frame || !this.element.contains(frame)) return;
    const link = frame.querySelector('a[data-gt-dashboard-load][href]');
    if (!link) return;

    this.loaded = false;
    this.activate = () => {
      if (this.loaded || !link.isConnected || !frame.isConnected || !rendered(frame)) return;
      const bounds = frame.getBoundingClientRect();
      if (bounds.bottom < -120 || bounds.top > window.innerHeight + 120) return;

      this.loaded = true;
      this.stopWatching();
      this.load(frame, link);
    };

    this.listen(frame, 'gt:frame-start', () => this.abortRequest());
    this.listen(window, 'scroll', this.activate, { passive: true });
    this.listen(window, 'resize', this.activate, { passive: true });
    this.listen(document, 'scroll', this.activate, { capture: true, passive: true });
    if (typeof IntersectionObserver === 'function') {
      this.observer = new IntersectionObserver((entries) => {
        if (this.activate && entries.some((entry) => entry.target === frame && entry.isIntersecting)) this.activate();
      }, { rootMargin: '120px' });
      this.observer.observe(frame);
    }
    this.activate();
  }

  disconnect() {
    this.stopWatching();
    this.abortRequest();
  }

  async load(frame, link) {
    let url;
    try { url = new URL(link.href, document.baseURI); } catch { return; }
    if (!sameOrigin(url)) return;
    const request = new AbortController();
    this.request = request;
    frame.setAttribute('aria-busy', 'true');
    try {
      const response = await fetch(url.href, {
        headers: { Accept: 'text/html, application/xhtml+xml', 'X-Requested-With': 'gt-ui-live', 'X-GT-Frame': frame.id },
        credentials: 'same-origin',
        mode: 'same-origin',
        redirect: 'follow',
        cache: 'no-store',
        signal: request.signal,
      });
      const final = new URL(response.url || url.href);
      const type = response.headers.get('Content-Type') || '';
      if (!sameOrigin(final) || response.headers.has('X-GT-Visit') || response.status >= 500 || !type.includes('text/html')) {
        throw new Error('widget unavailable');
      }
      const html = await response.text();
      if (request.signal.aborted || !frame.isConnected) return;
      const body = sanitize(new DOMParser().parseFromString(html, 'text/html').body);
      const next = body.querySelector(`[data-gt-frame="${CSS.escape(frame.id)}"]`);
      if (!next) throw new Error('widget frame missing');
      morph(frame, next);
      frame.dispatchEvent(new CustomEvent('gt:frame-load', { bubbles: true, detail: { url: final.href, status: response.status } }));
    } catch {
      if (!request.signal.aborted && frame.isConnected) this.unavailable(frame);
    } finally {
      if (this.request === request) {
        this.request = null;
        frame.removeAttribute('aria-busy');
      }
    }
  }

  unavailable(frame) {
    this.element.setAttribute('data-gt-dashboard-state', 'unavailable');
    const message = frame.querySelector('.gt-dashboard__widget-placeholder');
    if (message) message.textContent = frame.getAttribute('data-gt-error-label') || message.textContent;
    frame.dispatchEvent(new CustomEvent('gt:frame-error', { bubbles: true }));
  }

  abortRequest() {
    if (this.request) this.request.abort();
    this.request = null;
  }

  stopWatching() {
    if (this.observer) this.observer.disconnect();
    this.observer = null;
    if (this.activate) {
      window.removeEventListener('scroll', this.activate);
      window.removeEventListener('resize', this.activate);
      document.removeEventListener('scroll', this.activate, true);
    }
    this.activate = null;
  }
}

register('dashboard-widget', DashboardWidgetController);

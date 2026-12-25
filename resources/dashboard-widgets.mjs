import { Controller, register } from 'gouveatech-ui-live/ui-live.mjs';

const FRAME_ID = /^gt-dashboard-[a-z][a-z0-9_-]{0,47}$/;

/** Load the widget's ordinary same-origin frame link once it approaches the viewport. */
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
      if (this.loaded || !link.isConnected || !frame.isConnected) return;
      const bounds = frame.getBoundingClientRect();
      if (bounds.bottom < -120 || bounds.top > window.innerHeight + 120) return;

      this.loaded = true;
      this.stopWatching();
      link.click();
    };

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

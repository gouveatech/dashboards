import { Controller, register } from 'gouveatech-ui-live/ui-live.mjs';

const FRAME_ID = /^gt-dashboard-[a-z][a-z0-9_-]{0,47}$/;

/** Load the widget's ordinary same-origin frame link once it approaches the viewport. */
class DashboardWidgetController extends Controller {
  connect() {
    const frameId = this.element.getAttribute('data-gt-dashboard-frame') || '';
    if (!FRAME_ID.test(frameId) || typeof IntersectionObserver !== 'function') return;
    const frame = document.getElementById(frameId);
    if (!frame || !this.element.contains(frame)) return;
    const link = frame.querySelector('a[data-gt-dashboard-load][href]');
    if (!link) return;

    this.observer = new IntersectionObserver((entries) => {
      if (!entries.some((entry) => entry.target === frame && entry.isIntersecting)) return;
      this.observer.disconnect();
      this.observer = null;
      if (link.isConnected && frame.isConnected) link.click();
    }, { rootMargin: '120px' });
    this.observer.observe(frame);
  }

  disconnect() {
    if (this.observer) this.observer.disconnect();
    this.observer = null;
  }
}

register('dashboard-widget', DashboardWidgetController);

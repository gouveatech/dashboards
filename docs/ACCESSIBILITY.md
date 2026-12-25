# Accessibility notes

Dashboard markup uses labelled sections, ordered event lists, native `time` elements and native `details`/`summary` disclosures. These controls retain ordinary HTML behavior without JavaScript. The widget link is a no-JavaScript fallback; the optional frame is a named region.

The stylesheet provides visible keyboard focus, semantic Design System status pairs, narrow-container stacking, text wrapping and reduced-motion handling. The browser suite checks horizontal overflow at 1920, 1440, 1366, 1280, 1024, 768 and 390 CSS pixels, verifies configured text contrast for rendered states, and checks keyboard-focusable summaries and links. These checks are package-level evidence, not a full WCAG conformance audit or assistive-technology certification.

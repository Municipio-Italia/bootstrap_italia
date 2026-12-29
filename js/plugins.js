/**
 * @file
 * Initializes the Bootstrap Italia JS plugins on Drupal-attached content.
 *
 * Most library plugins use event delegation on `document` (collapse, alert,
 * chip, dropdown, modal, notification, …) and work on any markup, including
 * content added later. Tab is only half delegated: click works everywhere,
 * but arrow keys and the roving tabindex need an instance per tab, which the
 * library creates on window load only. A few plugins instead look for their elements once: when the
 * script loads (ProgressDonut, Masonry, NavScroll, VideoPlayer), on window
 * load (Carousel, ScrollSpy) or on the first scroll (Sticky, HeaderSticky,
 * BackToTop). Elements added afterwards (AJAX, Views pagers, Layout Builder,
 * BigPipe) stay inert. Tooltip and Popover are never initialized by the
 * library (opt-in, as in Bootstrap): they are registered here so that every
 * `[data-bs-toggle="tooltip|popover"]` works, AJAX content included; dispose
 * on unload also removes a tooltip or popover still open on replaced markup.
 * Input, InputNumber and InputPassword (floating label, number buttons,
 * show/hide password) are initialized by the library on DOMContentLoaded
 * only, so fields in forms rebuilt or loaded via AJAX would stay inert; they
 * are registered here with selectors that mirror the library exclusions.
 * Input skips every `[data-bs-input]` field (password and number, handled by
 * their own plugins), time and autocomplete fields: the library keeps one
 * instance per element, and a password shown as text must not be matched
 * again by Input on a later attach. InputPassword in particular is initialized by the
 * library on the first password field of the page only
 * (`SelectorEngine.findOne`): the selector here matches every field.
 * Transfer is created by the library on the first click on a checkbox: until
 * then its buttons are plain `href="#"` links that would scroll to the top.
 * AcceptOverlay is not registered by default: it needs
 * a per-element config (`service`) that a generic call cannot pass.
 *
 * NavScroll stops 10 pixels above the section reached, so a sticky header
 * covers its title: here the distance also includes what stays visible of the
 * header (`.it-header-sticky`). `data-bs-scroll-padding` on the nav sets a
 * fixed distance instead.
 *
 * HeaderSticky copies brand, search and user menu into the reduced header. The
 * library looks for the sticky element inside `.it-header-sticky` only: the
 * selector registered here also matches a header that is both.
 *
 * Sticky elements stay below the fixed bars at the top of the page, such as
 * the administration ones of Drupal (`[data-offset-top]`, as for
 * `Drupal.displace()`), instead of covering them.
 *
 * This behavior calls `getOrCreateInstance()` for every element matching a
 * registered selector inside the attached context. It is idempotent: `once()`
 * skips elements already processed by Drupal, and `getOrCreateInstance()`
 * reuses an instance the library already created. On detach with the
 * `unload` trigger the instances are disposed, so replaced markup does not
 * leave scroll or resize listeners behind.
 *
 * Settings (drupalSettings.bootstrapItalia.plugins): map of library plugin
 * name (a key of `window.bootstrap`) to CSS selector. A falsy selector
 * disables the plugin.
 *
 * A sub-theme can:
 *   - disable the behavior: `libraries-override: bootstrap_italia/plugins:
 *     false`;
 *   - replace this file through libraries-override;
 *   - add, change or disable plugins with hook_js_settings_alter().
 */
((Drupal, drupalSettings, once) => {
  const onceId = (name) => `bootstrap-italia-${name}`;

  const registry = () => {
    const bi = window.bootstrap;
    const plugins = drupalSettings.bootstrapItalia?.plugins ?? {};
    if (!bi) {
      return [];
    }
    return Object.entries(plugins).filter(
      ([name, selector]) =>
        selector && typeof bi[name]?.getOrCreateInstance === 'function',
    );
  };

  /**
   * Height taken by the fixed bars at the top of the viewport.
   *
   * Not `Drupal.displace.offsets.top`: it also counts bars that scroll away
   * with the page, as the ones of the administration on small screens.
   */
  const fixedBarsHeight = () =>
    Math.max(
      0,
      ...[...document.querySelectorAll('[data-offset-top]')]
        .filter((bar) => getComputedStyle(bar).position === 'fixed')
        .map((bar) => bar.getBoundingClientRect().bottom),
    );

  /**
   * Moves the sticky elements below the fixed bars.
   *
   * The library sets `top` as if the viewport were free. The first element
   * takes the distance, the stackable ones already sticky follow it; those
   * that become sticky later add up its `top` by themselves.
   */
  const stickBelowBars = () => {
    const first = document.querySelector('.bs-is-fixed, .bs-is-sticky');
    if (!first) {
      return;
    }
    const top = fixedBarsHeight() + Number(first.dataset.bsPaddingTop ?? 0);
    const shift = top - parseFloat(first.style.top || 0);
    if (shift === 0) {
      return;
    }
    new Set([
      first,
      ...document.querySelectorAll('.bs-is-sticky[data-bs-stackable="true"]'),
    ]).forEach((element) => {
      element.style.top = `${parseFloat(element.style.top || 0) + shift}px`;
    });
  };
  document.addEventListener('on.bs.sticky', stickBelowBars);
  window.addEventListener('resize', stickBelowBars);

  /**
   * Distance between the top of the viewport and the section reached.
   *
   * The part of the header that stays visible is its sticky trigger
   * (`data-bs-target`, e.g. the navigation bar), or the whole element. It is
   * measured on each call: it changes with the viewport, and a click at the
   * top of the page comes before the header is sticky.
   *
   * The library compares the scroll with the `offsetTop` of the sections,
   * which starts from their nearest positioned ancestor and not from the page:
   * the difference is taken off here. Drupal adds such an ancestor to logged-in
   * users, the entity with contextual links (`.contextual-region`).
   */
  const scrollPadding = () => {
    const section = document.querySelector('.it-page-section');
    const missing = section
      ? section.getBoundingClientRect().top + window.scrollY - section.offsetTop
      : 0;
    // 10 is the default of the library, which does not expose it.
    const base = 10 + fixedBarsHeight();
    const header = document.querySelector(
      '.it-header-sticky[data-bs-toggle="sticky"], .it-header-sticky [data-bs-toggle="sticky"]',
    );
    if (!header) {
      return base - missing;
    }
    const target = header.dataset.bsTarget;
    const visible = (target && header.querySelector(target)) || header;
    // On large screens the reduced header also holds the brand, copied by
    // HeaderSticky, whose logo can be taller than the navigation bar.
    const toggler = header.querySelector('.custom-navbar-toggler');
    const logo = toggler?.offsetParent
      ? null
      : header.querySelector('.it-brand-wrapper .icon');
    const height = Math.max(visible.offsetHeight, logo?.offsetHeight ?? 0);
    return height + base + 10 - missing;
  };

  const setup = {
    HeaderSticky(instance, element) {
      // The copies keep the ids of the original elements.
      const removeIds = () =>
        element
          .querySelectorAll('.cloned-element[id], .cloned-element [id]')
          .forEach((copy) => copy.removeAttribute('id'));
      removeIds();
      element.addEventListener('on.bs.sticky', removeIds);
    },
    NavScroll(instance, element) {
      if (!element.hasAttribute('data-bs-scroll-padding')) {
        instance.setScrollPadding(scrollPadding);
      }
      // The panel of small screens opens above the page, but inside a sticky
      // element it cannot rise above the header, which would cover its back
      // button: the element is not sticky while the panel is open.
      const sticky = element.closest('[data-bs-toggle="sticky"]');
      sticky?.addEventListener('show.bs.navbarcollapsible', () => {
        sticky.classList.remove('bs-is-sticky');
      });
      sticky?.addEventListener('hidden.bs.navbarcollapsible', () => {
        // The library sets `top` only as long as the element is sticky.
        sticky.classList.toggle('bs-is-sticky', sticky.style.top !== '');
      });
    },
  };

  Drupal.behaviors.bootstrapItaliaPlugins = {
    attach(context) {
      registry().forEach(([name, selector]) => {
        once(onceId(name), selector, context).forEach((element) => {
          const instance = window.bootstrap[name].getOrCreateInstance(element);
          setup[name]?.(instance, element);
        });
      });
    },
    detach(context, settings, trigger) {
      if (trigger !== 'unload') {
        return;
      }
      registry().forEach(([name, selector]) => {
        once.remove(onceId(name), selector, context).forEach((element) => {
          // HeaderSticky has no `getInstance()`: Sticky disposes it.
          window.bootstrap[name].getInstance?.(element)?.dispose();
        });
      });
    },
  };
})(Drupal, drupalSettings, once);

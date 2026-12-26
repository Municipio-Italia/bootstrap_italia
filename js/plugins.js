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

  Drupal.behaviors.bootstrapItaliaPlugins = {
    attach(context) {
      registry().forEach(([name, selector]) => {
        once(onceId(name), selector, context).forEach((element) => {
          window.bootstrap[name].getOrCreateInstance(element);
        });
      });
    },
    detach(context, settings, trigger) {
      if (trigger !== 'unload') {
        return;
      }
      registry().forEach(([name, selector]) => {
        once.remove(onceId(name), selector, context).forEach((element) => {
          window.bootstrap[name].getInstance(element)?.dispose();
        });
      });
    },
  };
})(Drupal, drupalSettings, once);

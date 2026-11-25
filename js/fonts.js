/**
 * @file
 * Loads the Bootstrap Italia web fonts.
 *
 * The library CSS uses Titillium, Lora and Roboto Mono but ships no
 * @font-face rules: they are injected at runtime by bootstrap.loadFonts(),
 * pointing at the fonts folder of the library.
 *
 * Settings (drupalSettings.bootstrapItalia.fonts):
 *   - path: URL of the fonts folder. Defaults to the library folder under
 *     the site base path.
 *   - titillium: 'web' | 'sans-pro'.
 *   - fonts: families to load, any of 'titillium', 'lora', 'roboto-mono'.
 *
 * A sub-theme can:
 *   - disable the loading: `libraries-override: bootstrap_italia/fonts: false`
 *     (for example when it serves its own @font-face rules);
 *   - replace this file through libraries-override;
 *   - change the settings with hook_js_settings_alter().
 */
((drupalSettings) => {
  const bi = window.bootstrap;
  if (!bi || typeof bi.loadFonts !== 'function') {
    return;
  }
  const settings = drupalSettings.bootstrapItalia?.fonts ?? {};
  const baseUrl = drupalSettings.path?.baseUrl ?? '/';
  const path =
    settings.path || `${baseUrl}libraries/italia.bootstrap-italia/fonts`;
  bi.loadFonts(path, {
    titillium: settings.titillium || 'web',
    fonts: settings.fonts || ['titillium', 'lora', 'roboto-mono'],
  });
})(drupalSettings);

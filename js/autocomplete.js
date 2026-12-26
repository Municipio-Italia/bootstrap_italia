/**
 * @file
 * Initializes the `autocomplete` component on Drupal-attached content.
 *
 * The library `SelectAutocomplete` plugin builds its own input and needs a
 * configuration (id, name, values) for each element, so it cannot go through
 * the generic map of js/plugins.js. The component writes the configuration as
 * JSON in `data-bootstrap-italia-autocomplete`; the plain input it prints, which
 * works without JavaScript, is removed before the plugin adds its own with the
 * same id and name.
 *
 * The help text is prepended to the hint announced on focus: the plugin manages
 * `aria-describedby` by itself and would drop a reference to another element.
 *
 * A sub-theme can disable it with
 * `libraries-override: bootstrap_italia/autocomplete: false`.
 */
((Drupal, once) => {
  Drupal.behaviors.bootstrapItaliaAutocomplete = {
    attach(context) {
      if (!window.bootstrap?.SelectAutocomplete) {
        return;
      }
      once(
        'bootstrap-italia-autocomplete',
        '[data-bootstrap-italia-autocomplete]',
        context,
      ).forEach((element) => {
        const { description, ...config } = JSON.parse(
          element.dataset.bootstrapItaliaAutocomplete,
        );
        const hint = Drupal.t(
          'When results are available, use the up and down arrows to review them and Enter to select. On touch devices, explore by touch or with swipe gestures.',
          {},
          { context: 'Bootstrap Italia autocomplete' },
        );
        // The current value wins: the user may have typed before this script
        // ran, or the browser may have restored it.
        const input = element.querySelector('input');
        if (input) {
          config.defaultValue = input.value;
        }
        element.replaceChildren();
        new window.bootstrap.SelectAutocomplete(element, {
          ...config,
          tAssistiveHint: () => (description ? `${description} ${hint}` : hint),
        });
      });
    },
  };
})(Drupal, once);

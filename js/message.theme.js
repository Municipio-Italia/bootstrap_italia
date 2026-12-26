/**
 * @file
 * Prints the messages of `Drupal.Message` with the markup of the Alert
 * component, like templates/base/status-messages.html.twig: keep them aligned.
 *
 * A sub-theme can go back to the markup of Drupal core with
 * `libraries-override: bootstrap_italia/messages: false`.
 */
((Drupal, drupalSettings) => {
  const types = {
    status: { color: 'success', icon: 'it-check-circle' },
    warning: { color: 'warning', icon: 'it-warning-circle' },
    error: { color: 'danger', icon: 'it-error' },
    info: { color: 'secondary', icon: 'it-info-circle' },
  };

  /**
   * Overrides the message theme function of Drupal core.
   *
   * @param {object} message
   *   The message object.
   * @param {string} message.text
   *   The message text: HTML, as in Drupal core.
   * @param {object} options
   *   The message context.
   * @param {string} options.type
   *   The message type.
   * @param {string} options.id
   *   ID of the message, for reference.
   *
   * @return {HTMLElement}
   *   A DOM Node.
   */
  Drupal.theme.message = ({ text }, { type, id }) => {
    const { color, icon } = types[type] || types.info;
    const label = Drupal.Message.getMessageTypeLabels()[type];
    const sprites = `${drupalSettings.path.baseUrl}libraries/italia.bootstrap-italia/svg/sprites.svg`;
    const wrapper = document.createElement('div');

    wrapper.className = `alert alert-${color} mb-3`;
    wrapper.setAttribute(
      'role',
      type === 'error' || type === 'warning' ? 'alert' : 'status',
    );
    wrapper.setAttribute('aria-label', label);
    wrapper.setAttribute('data-drupal-message-id', id);
    wrapper.setAttribute('data-drupal-message-type', type);
    wrapper.innerHTML = `<h2 class="visually-hidden">${label}</h2><div class="d-flex align-items-start"><svg class="icon alert-icon flex-shrink-0" role="presentation" aria-hidden="true"><use href="${sprites}#${icon}"></use></svg><div>${text}</div></div>`;

    return wrapper;
  };
})(Drupal, drupalSettings);

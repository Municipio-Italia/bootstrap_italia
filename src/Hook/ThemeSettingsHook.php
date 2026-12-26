<?php

declare(strict_types=1);

namespace Drupal\bootstrap_italia\Hook;

use Drupal\Core\Extension\ThemeSettingsProvider;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Impostazioni del tema Bootstrap Italia.
 */
class ThemeSettingsHook {

  use StringTranslationTrait;

  public function __construct(
    protected readonly ThemeSettingsProvider $themeSettings,
  ) {}

  /**
   * Implements hook_form_system_theme_settings_alter().
   *
   * @param array<string, mixed> $form
   *   Il modulo delle impostazioni.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   Lo stato del modulo.
   */
  #[Hook('form_system_theme_settings_alter')]
  public function formSystemThemeSettingsAlter(array &$form, FormStateInterface $form_state): void {
    // Il modulo può essere quello di un sottotema: vale il tema modificato.
    $theme = $form_state->getBuildInfo()['args'][0] ?? 'bootstrap_italia';

    $form['font_choice'] = [
      '#type' => 'radios',
      '#title' => $this->t('Font principale del sito'),
      '#description' => $this->t('Titillium Sans Pro è il font del design system Italia 3; Titillium Web è quello delle versioni precedenti.'),
      '#options' => [
        'titillium_sans_pro' => $this->t('Titillium Sans Pro (design system Italia 3)'),
        'titillium_web' => $this->t('Titillium Web (versioni precedenti)'),
      ],
      '#default_value' => $this->themeSettings->getSetting('font_choice', $theme) ?? 'titillium_sans_pro',
    ];
  }

}

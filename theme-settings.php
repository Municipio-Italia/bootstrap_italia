<?php

/**
 * @file
 * Impostazioni del tema Bootstrap Italia.
 */

declare(strict_types=1);

use Drupal\Core\Extension\ThemeSettingsProvider;
use Drupal\Core\Form\FormStateInterface;

/**
 * Implements hook_form_system_theme_settings_alter().
 */
function bootstrap_italia_form_system_theme_settings_alter(array &$form, FormStateInterface $form_state): void {
  $theme = $form_state->getBuildInfo()['args'][0] ?? 'bootstrap_italia';

  $form['font_choice'] = [
    '#type' => 'radios',
    '#title' => t('Font principale del sito'),
    '#description' => t('Titillium Sans Pro è il font del design system Italia 3; Titillium Web è quello delle versioni precedenti.'),
    '#options' => [
      'titillium_sans_pro' => t('Titillium Sans Pro (design system Italia 3)'),
      'titillium_web' => t('Titillium Web (versioni precedenti)'),
    ],
    '#default_value' => \Drupal::service(ThemeSettingsProvider::class)->getSetting('font_choice', $theme) ?? 'titillium_sans_pro',
  ];
}

<?php

declare(strict_types=1);

namespace Drupal\bootstrap_italia\Hook;

use Drupal\Core\Extension\ThemeSettingsProvider;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Applica la variante di font scelta nelle impostazioni del tema.
 */
class FontHook {

  public function __construct(
    protected readonly ThemeSettingsProvider $themeSettings,
  ) {}

  /**
   * Implements hook_preprocess_html().
   *
   * Con Titillium Web aggiunge al body la classe che css/fonts.css usa per
   * invertire l'ordine delle famiglie. Titillium Sans Pro è il default.
   *
   * @param array{attributes: array<string, mixed>&array{class?: list<string>}} $variables
   *   Le variabili del template html.
   */
  #[Hook('preprocess_html')]
  public function preprocessHtml(array &$variables): void {
    if (($this->themeSettings->getSetting('font_choice') ?? 'titillium_sans_pro') === 'titillium_web') {
      $variables['attributes']['class'][] = 'font-titillium-web';
    }
  }

}

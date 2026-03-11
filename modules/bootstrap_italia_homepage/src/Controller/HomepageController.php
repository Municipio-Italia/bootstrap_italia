<?php

declare(strict_types=1);

namespace Drupal\bootstrap_italia_homepage\Controller;

use Drupal\Core\Controller\ControllerBase;

/**
 * Controller for the default homepage of the Bootstrap Italia theme.
 *
 * Returns empty markup: page content is managed entirely
 * by the theme's block layout.
 */
class HomepageController extends ControllerBase {

  /**
   * Renders the homepage.
   *
   * @return array
   *   Render array with empty markup.
   */
  public function content(): array {
    return ['#markup' => ''];
  }

}

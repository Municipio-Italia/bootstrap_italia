<?php

declare(strict_types=1);

namespace Drupal\Tests\bootstrap_italia\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\Core\Extension\ThemeInstallerInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Theme\ThemeInitializationInterface;
use Drupal\Core\Theme\ThemeManagerInterface;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the dropdown component.
 */
#[Group('bootstrap_italia')]
#[RunTestsInSeparateProcesses]
class DropdownTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'sdc'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->container->get(ThemeInstallerInterface::class)->install(['bootstrap_italia']);
    $this->container->get(ThemeManagerInterface::class)->setActiveTheme(
      $this->container->get(ThemeInitializationInterface::class)->initTheme('bootstrap_italia')
    );
  }

  /**
   * Renders the component.
   *
   * @param array<string, mixed> $props
   *   The component props.
   *
   * @return string
   *   The rendered HTML.
   */
  private function renderDropdown(array $props): string {
    $build = [
      '#type' => 'component',
      '#component' => 'bootstrap_italia:dropdown',
      '#props' => $props,
    ];
    return trim((string) $this->container->get(RendererInterface::class)->renderRoot($build));
  }

  /**
   * The leading icon comes before the label; without it only the expand icon.
   */
  public function testLeadingIcon(): void {
    $props = [
      'label' => 'Share',
      'id' => 'share',
      'items' => [['label' => 'Print', 'url' => '#']],
    ];
    $button = '//button[@id="share"]';
    $svg = $button . '/*[local-name()="svg"]';

    $x = new \DOMXPath(Html::load($this->renderDropdown($props)));
    $this->assertSame(1, $this->countNodes($x, $svg));

    $x = new \DOMXPath(Html::load($this->renderDropdown($props + ['icon' => ['name' => 'it-share']])));
    $this->assertSame(2, $this->countNodes($x, $svg));
    $leading = $svg . '[1][@aria-hidden="true" and contains(@class, "icon-sm") and contains(@class, "icon-primary")]';
    $this->assertSame(1, $this->countNodes($x, $leading));
    $this->assertSame(1, $this->countNodes($x, $leading . '/following-sibling::span[normalize-space()="Share"]'));
  }

  /**
   * Counts the nodes found.
   */
  private function countNodes(\DOMXPath $x, string $query): int {
    $count = $x->evaluate('count(' . $query . ')');
    $this->assertIsFloat($count);
    return (int) $count;
  }

}

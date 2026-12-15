<?php

declare(strict_types=1);

namespace Drupal\Tests\bootstrap_italia\Kernel;

use Drupal\Core\Extension\ThemeInstallerInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Theme\ThemeInitializationInterface;
use Drupal\Core\Theme\ThemeManagerInterface;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the page shell components (header, footer, search modal, back to top).
 */
#[Group('bootstrap_italia')]
#[RunTestsInSeparateProcesses]
class ShellComponentsTest extends KernelTestBase {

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
   * Renders a component with the given props and slots.
   */
  private function renderComponent(string $component, array $props = [], array $slots = []): string {
    $build = [
      '#type' => 'component',
      '#component' => 'bootstrap_italia:' . $component,
      '#props' => $props,
      '#slots' => $slots,
    ];
    return (string) $this->container->get(RendererInterface::class)->renderRoot($build);
  }

  /**
   * Back to top: AGID markup, hidden from assistive technologies.
   */
  public function testBackToTop(): void {
    $html = $this->renderComponent('back-to-top', ['shadow' => TRUE]);
    $this->assertMatchesRegularExpression('#<a [^>]*class="back-to-top shadow"#', $html);
    $this->assertStringContainsString('data-bs-toggle="backtotop"', $html);
    $this->assertStringContainsString('aria-hidden="true"', $html);
    $this->assertStringContainsString('tabindex="-1"', $html);
    $this->assertStringContainsString('icon-inverse', $html);
    $this->assertStringContainsString('#it-arrow-up', $html);
    $this->assertStringContainsString('Back to top', $html);

    $html = $this->renderComponent('back-to-top', ['dark' => TRUE, 'small' => TRUE, 'shadow' => FALSE, 'label' => 'Su']);
    $this->assertStringContainsString('class="back-to-top dark back-to-top-small"', $html);
    $this->assertStringContainsString('icon-primary', $html);
    $this->assertStringContainsString('>Su<', $html);
  }

}

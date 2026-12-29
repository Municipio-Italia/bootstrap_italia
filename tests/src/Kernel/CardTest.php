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
 * Tests the card component.
 */
#[Group('bootstrap_italia')]
#[RunTestsInSeparateProcesses]
class CardTest extends KernelTestBase {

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
   * The title link is not underlined, in every layout.
   */
  public function testTitleLink(): void {
    $titles = [
      '' => 'it-card-title',
      'inline' => 'it-card-title',
      'profile' => 'it-card-profile-name',
    ];
    foreach ($titles as $layout => $class) {
      $build = [
        '#type' => 'component',
        '#component' => 'bootstrap_italia:card',
        '#props' => ['layout' => $layout, 'title' => 'Titolo', 'url' => '/pagina'],
      ];
      $html = (string) $this->container->get(RendererInterface::class)->renderRoot($build);
      $links = (new \DOMXPath(Html::load($html)))->query('//article/descendant::h3[contains(@class, "' . $class . '")]/a');
      $this->assertInstanceOf(\DOMNodeList::class, $links);
      $link = $links->item(0);
      $this->assertInstanceOf(\DOMElement::class, $link, "Layout: $layout");
      $this->assertSame('/pagina', $link->getAttribute('href'));
      $this->assertSame('text-decoration-none', $link->getAttribute('class'));
      $this->assertSame('Titolo', trim($link->textContent));
    }
  }

}

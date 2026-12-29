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
 * Tests the navscroll component (page index).
 */
#[Group('bootstrap_italia')]
#[RunTestsInSeparateProcesses]
class NavscrollTest extends KernelTestBase {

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
  private function renderNavscroll(array $props): string {
    $build = [
      '#type' => 'component',
      '#component' => 'bootstrap_italia:navscroll',
      '#props' => $props,
    ];
    return trim((string) $this->container->get(RendererInterface::class)->renderRoot($build));
  }

  /**
   * Parses the rendered component.
   *
   * @param array<string, mixed> $props
   *   The component props.
   *
   * @return \DOMXPath
   *   XPath on the rendered HTML.
   */
  private function xpathOf(array $props): \DOMXPath {
    return new \DOMXPath(Html::load($this->renderNavscroll($props)));
  }

  /**
   * AGID markup, the toggler controls the collapsible container.
   */
  public function testMarkup(): void {
    $x = $this->xpathOf([
      'id' => 'indice',
      'items' => [
        ['label' => 'Uno', 'url' => '#uno'],
        ['label' => 'Due', 'url' => '#due'],
      ],
    ]);
    $class = 'navbar it-navscroll-wrapper navbar-expand-lg it-bottom-navscroll it-left-side';
    // Inside a sticky element that stacks below the header.
    $this->assertSame(1, $this->countNodes($x, '//div[@data-bs-toggle="sticky" and @data-bs-stackable="true"]/nav[@data-bs-navscroll and @class="' . $class . '" and @aria-label="Page index"]'));
    $this->assertSame(1, $this->countNodes($x, '//nav/button[@data-bs-toggle="navbarcollapsible" and @data-bs-target="#indice" and @aria-controls="indice"]'));
    $this->assertSame('Uno', $this->textOf($x, '//nav/button'));
    $this->assertSame(1, $this->countNodes($x, '//div[@id="indice" and @class="navbar-collapsable"]//div[@class="menu-wrapper"]'));
    $this->assertSame('Page index', $this->textOf($x, '//h3[@class="it-navscroll-heading"]'));
    $this->assertSame(0, $this->countNodes($x, '//*[@role="progressbar"]'));
    // The first entry is active until the plugin marks another one.
    $this->assertSame(['#uno'], $this->hrefs($x, '//a[@class="nav-link active"]'));
    $this->assertSame(['#uno', '#due'], $this->hrefs($x, '//a'));
  }

  /**
   * Options: side, position, progress bar, heading, active entry, attributes.
   */
  public function testOptions(): void {
    $x = $this->xpathOf([
      'items' => [
        ['label' => 'Uno', 'url' => '#uno'],
        ['label' => 'Due', 'url' => '#due', 'active' => TRUE],
      ],
      'heading' => 'Indice',
      'heading_level' => 2,
      'mobile_position' => 'top',
      'side' => 'right',
      'affix' => FALSE,
      'progress' => TRUE,
      'dark_mobile' => TRUE,
      'labels' => ['progress' => 'Letto'],
    ]);
    $class = 'navbar it-navscroll-wrapper navbar-expand-lg it-top-navscroll it-right-side theme-dark-mobile';
    $this->assertSame(1, $this->countNodes($x, '//nav[@class="' . $class . '" and @aria-label="Indice"]'));
    // Without affix no sticky wrapper.
    $this->assertSame(0, $this->countNodes($x, '//*[@data-bs-toggle="sticky"]'));
    $this->assertSame(1, $this->countNodes($x, '//h2[@class="it-navscroll-heading"]'));
    // One bar in the mobile toolbar and one in the panel.
    $this->assertSame(2, $this->countNodes($x, '//*[@role="progressbar" and @aria-label="Letto"]'));
    $this->assertSame(['#due'], $this->hrefs($x, '//a[@class="nav-link active"]'));
    $this->assertSame('Due', $this->textOf($x, '//nav/button'));
  }

  /**
   * Nested entries have the AGID classes; without entries nothing is rendered.
   */
  public function testNestedAndEmpty(): void {
    $x = $this->xpathOf([
      'items' => [
        [
          'label' => 'Uno',
          'url' => '#uno',
          'items' => [
            [
              'label' => 'Uno uno',
              'url' => '#uno-uno',
              'items' => [['label' => 'Uno uno uno', 'url' => '#uno-uno-uno']],
            ],
          ],
        ],
      ],
    ]);
    $this->assertSame(['#uno-uno'], $this->hrefs($x, '//li[@class="nav-item active"]/ul[@class="link-list"]/li[@class="nav-link"]/a'));
    $this->assertSame(['#uno-uno-uno'], $this->hrefs($x, '//ul[@class="tertiary link-list"]/li/a'));

    $this->assertSame('', $this->renderNavscroll(['items' => []]));
  }

  /**
   * Counts the nodes found.
   */
  private function countNodes(\DOMXPath $x, string $query): int {
    $count = $x->evaluate('count(' . $query . ')');
    $this->assertIsFloat($count);
    return (int) $count;
  }

  /**
   * Returns the trimmed text of the first node found.
   */
  private function textOf(\DOMXPath $x, string $query): string {
    $text = $x->evaluate('normalize-space((' . $query . ')[1])');
    $this->assertIsString($text);
    return $text;
  }

  /**
   * Returns the href of each element found.
   *
   * @return list<string>
   *   The href values.
   */
  private function hrefs(\DOMXPath $x, string $query): array {
    $hrefs = [];
    foreach ($x->query($query) ?: [] as $element) {
      if ($element instanceof \DOMElement) {
        $hrefs[] = $element->getAttribute('href');
      }
    }
    return $hrefs;
  }

}

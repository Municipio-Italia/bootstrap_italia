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
 * Tests the skiplinks, sidebar and toolbar components.
 */
#[Group('bootstrap_italia')]
#[RunTestsInSeparateProcesses]
class NavigationComponentsTest extends KernelTestBase {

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
    $theme = $this->container->get(ThemeInitializationInterface::class)->initTheme('bootstrap_italia');
    $this->container->get(ThemeManagerInterface::class)->setActiveTheme($theme);
  }

  /**
   * Skiplinks: both layouts, and nothing without items.
   */
  public function testSkiplinks(): void {
    $items = [
      ['label' => 'Contenuto', 'url' => '#main-content'],
      ['label' => 'Piede', 'url' => '#footer'],
    ];
    $xpath = $this->renderComponent('skiplinks', ['items' => $items]);
    $this->assertSame(2, $this->countNodes($xpath, '//div[@class="skiplinks"]/a[@class="visually-hidden-focusable"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//a[@href="#main-content" and .="Contenuto"]'));

    $xpath = $this->renderComponent('skiplinks', ['items' => $items, 'layout' => 'list']);
    $this->assertSame(2, $this->countNodes($xpath, '//nav[@class="skiplinks" and @aria-label="Skip links"]/ul/li[@class="visually-hidden-focusable"]/a'));

    $this->assertSame(0, $this->countNodes($this->renderComponent('skiplinks', ['items' => []]), '//body/*'));
  }

  /**
   * Sidebar: heading, distinct nav names, states and modifiers.
   */
  public function testSidebar(): void {
    $xpath = $this->renderComponent('sidebar', [
      'heading' => 'Section',
      'line' => 'right',
      'dark' => TRUE,
      'lists' => [
        [
          'items' => [
            ['label' => 'One', 'url' => '/one', 'active' => TRUE, 'icon' => ['name' => 'it-star-outline']],
            ['label' => 'Two', 'url' => '/two', 'disabled' => TRUE],
          ],
        ],
        ['secondary' => TRUE, 'items' => [['label' => 'Three', 'url' => '/three']]],
        ['items' => []],
      ],
    ]);
    $this->assertSame(1, $this->countNodes($xpath, '//div[@class="sidebar-wrapper it-line-right-side theme-dark"]/h3[.="Section"]'));
    $this->assertSame(2, $this->countNodes($xpath, '//nav'));
    $this->assertSame(1, $this->countNodes($xpath, '//div[@class="sidebar-linklist-wrapper"]/nav[@aria-label="Section pages"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//div[@class="sidebar-linklist-wrapper linklist-secondary"]/nav[@aria-label="Secondary links"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//a[@class="list-item medium active" and @href="/one"]/*[name()="svg" and contains(@class, "icon-inverse")]'));
    $this->assertSame('One active', $this->textOf($xpath, '//a[@href="/one"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//a[@class="list-item medium disabled" and @aria-disabled="true" and @tabindex="-1"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//a[@class="list-item" and @href="/three"]'));

    $this->assertSame(0, $this->countNodes($this->renderComponent('sidebar', ['heading' => 'Section', 'lists' => []]), '//body/*'));
  }

  /**
   * Nested sidebar lists: toggles, ids and the initially open list.
   */
  public function testNestedSidebar(): void {
    $xpath = $this->renderComponent('sidebar', [
      'id' => 'menu',
      'heading' => 'Section',
      'heading_level' => 2,
      'complementary' => TRUE,
      'lists' => [
        [
          'items' => [
            ['label' => 'Closed', 'items' => [['label' => 'A', 'url' => '/a']]],
            ['label' => 'Current', 'items' => [['label' => 'B', 'url' => '/b', 'active' => TRUE]]],
          ],
        ],
      ],
    ]);
    $this->assertSame(1, $this->countNodes($xpath, '//aside[@aria-labelledby="menu-heading"]/h2[@id="menu-heading"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//a[@href="#menu-1-1" and @role="button" and @aria-expanded="false" and @aria-controls="menu-1-1"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//ul[@id="menu-1-1" and @class="link-sublist collapse"]/li/a[@href="/a"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//a[@href="#menu-1-2" and @aria-expanded="true"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//ul[@id="menu-1-2" and @class="link-sublist collapse show"]/li/a[@class="list-item active"]'));
  }

  /**
   * Toolbar: links, actions, dropdowns, badges and dividers.
   */
  public function testToolbar(): void {
    $items = [
      [
        'label' => 'Messages',
        'url' => '/messages',
        'icon' => ['name' => 'it-comment'],
        'badge' => ['value' => '2', 'label' => '2 new messages'],
      ],
      ['divider' => TRUE],
      ['label' => 'Print', 'icon' => ['name' => 'it-print'], 'disabled' => TRUE],
      [
        'label' => 'Documents',
        'icon' => ['name' => 'it-file'],
        'items' => [['label' => 'Upload', 'url' => '/upload'], ['divider' => TRUE]],
      ],
      ['label' => 'Privacy', 'url' => '/privacy', 'icon' => ['name' => 'it-locked'], 'disabled' => TRUE],
    ];
    $xpath = $this->renderComponent('toolbar', ['id' => 'bar', 'items' => $items]);
    $this->assertSame(5, $this->countNodes($xpath, '//nav[@class="toolbar" and @aria-label="Toolbar"]/ul/li'));
    $this->assertSame('2', $this->textOf($xpath, '//a[@href="/messages"]/div[@class="badge-wrapper"]/span[@class="toolbar-badge"]'));
    $this->assertSame('Messages 2 new messages', $this->textOf($xpath, '//a[@href="/messages"]/span[@class="toolbar-label"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//li[@class="toolbar-divider" and @role="separator" and @aria-orientation="vertical"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//li/button[@type="button" and @disabled and contains(@class, "btn-dropdown")]'));
    $this->assertSame(1, $this->countNodes($xpath, '//a[@href="/privacy" and @aria-disabled="true" and @tabindex="-1"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//div[@class="dropdown"]/button[@id="bar-4" and @data-bs-toggle="dropdown" and @aria-expanded="false"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//div[@class="dropdown-menu" and @aria-labelledby="bar-4"]//a[@href="/upload" and contains(@class, "dropdown-item")]'));
    $this->assertSame(1, $this->countNodes($xpath, '//ul[@class="link-list"]/li/span[@class="divider"]'));
    $this->assertSame(0, $this->countNodes($xpath, '//button//div'));

    $xpath = $this->renderComponent('toolbar', ['items' => $items, 'size' => 'small', 'vertical' => TRUE]);
    $this->assertSame(1, $this->countNodes($xpath, '//nav[@class="toolbar toolbar-small toolbar-vertical"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//li[@aria-orientation="horizontal"]'));
    $this->assertSame(0, $this->countNodes($xpath, '//span[@class="toolbar-label"]'));
    $this->assertSame('', $this->textOf($xpath, '//span[@class="toolbar-badge"]'));
    $this->assertSame('Messages 2 new messages', $this->textOf($xpath, '//a[@href="/messages"]'));
  }

  /**
   * Renders a component of the theme.
   *
   * @param string $name
   *   The component name, without the provider.
   * @param array<string, mixed> $props
   *   The component props.
   *
   * @return \DOMXPath
   *   The rendered markup.
   */
  private function renderComponent(string $name, array $props): \DOMXPath {
    $build = [
      '#type' => 'component',
      '#component' => 'bootstrap_italia:' . $name,
      '#props' => $props,
    ];
    $html = (string) $this->container->get(RendererInterface::class)->renderRoot($build);
    return new \DOMXPath(Html::load($html));
  }

  /**
   * Counts the nodes matching an expression.
   */
  private function countNodes(\DOMXPath $xpath, string $expression): int {
    $count = $xpath->evaluate('count(' . $expression . ')');
    $this->assertIsFloat($count);
    return (int) $count;
  }

  /**
   * Returns the normalized text of the first matching node.
   */
  private function textOf(\DOMXPath $xpath, string $expression): string {
    $text = $xpath->evaluate('normalize-space((' . $expression . ')[1])');
    $this->assertIsString($text);
    return $text;
  }

}

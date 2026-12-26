<?php

declare(strict_types=1);

namespace Drupal\Tests\bootstrap_italia\Kernel;

use Drupal\Core\Extension\ThemeInstallerInterface;
use Drupal\Core\Render\Markup;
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
   *
   * @param string $component
   *   The component name, without the theme prefix.
   * @param array<string, mixed> $props
   *   The component props.
   * @param array<string, string> $slots
   *   The HTML of each slot, keyed by slot name.
   *
   * @return string
   *   The rendered HTML.
   */
  private function renderComponent(string $component, array $props = [], array $slots = []): string {
    $build = [
      '#type' => 'component',
      '#component' => 'bootstrap_italia:' . $component,
      '#props' => $props,
      '#slots' => array_map(static fn (string $html): array => ['#markup' => Markup::create($html)], $slots),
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

  /**
   * Search modal: dialog with a name, close button and the form in the slot.
   */
  public function testSearchModal(): void {
    $html = $this->renderComponent('search-modal', [], ['search_form' => '<form class="cerca">q</form>']);
    $this->assertStringContainsString('id="modal-header-center-search"', $html);
    $this->assertStringContainsString('role="dialog"', $html);
    $this->assertStringContainsString('aria-label="Search the site"', $html);
    $this->assertStringContainsString('aria-label="Close search window"', $html);
    $this->assertStringContainsString('modal-fullscreen', $html);
    $this->assertStringContainsString('data-bs-dismiss="modal"', $html);
    $this->assertStringContainsString('<form class="cerca">q</form>', $html);

    $html = $this->renderComponent('search-modal', [
      'id' => 'cerca',
      'modal_size' => 'lg',
      'label' => 'Ricerca',
      'close_label' => 'Chiudi',
    ]);
    $this->assertStringContainsString('id="cerca"', $html);
    $this->assertStringContainsString('modal-lg', $html);
    $this->assertStringContainsString('aria-label="Ricerca"', $html);
    $this->assertStringContainsString('aria-label="Chiudi"', $html);
  }

  /**
   * Header slim: renders nothing when empty, keeps the site data-element.
   */
  public function testHeaderSlim(): void {
    $this->assertSame('', trim($this->renderComponent('header-slim')));

    $html = $this->renderComponent('header-slim', [
      'entity' => ['name' => 'Region', 'url' => 'https://region.example'],
      'login' => ['url' => '/user/login', 'icon' => TRUE, 'data_element' => 'personal-area-login'],
    ], ['menu' => '<ul class="slim">m</ul>']);
    $this->assertStringContainsString('it-header-slim-wrapper', $html);
    $this->assertStringContainsString('href="https://region.example"', $html);
    $this->assertStringContainsString('aria-label="Go to Region - External link - New window"', $html);
    // With a menu the organization link is hidden below lg.
    $this->assertStringContainsString('class="d-none d-lg-block navbar-brand"', $html);
    $this->assertStringContainsString('<ul class="slim">m</ul>', $html);
    $this->assertMatchesRegularExpression('#<a class="btn btn-primary btn-sm btn-icon btn-full" href="/user/login" data-element="personal-area-login">#', $html);
    $this->assertStringContainsString('#it-user', $html);
    $this->assertStringContainsString('Log in to the personal area', $html);

    // No data-element unless the site gives one; no icon unless asked.
    $html = $this->renderComponent('header-slim', ['login' => ['url' => '/user/login']]);
    $this->assertStringNotContainsString('data-element', $html);
    $this->assertStringNotContainsString('it-user', $html);

    // The action slot replaces the login button.
    $html = $this->renderComponent('header-slim', ['login' => ['url' => '/user/login']], ['action' => '<a href="/user">me</a>']);
    $this->assertStringNotContainsString('btn-primary', $html);
    $this->assertStringContainsString('<a href="/user">me</a>', $html);
  }

  /**
   * Header center: brand, social links, search modal trigger or search page.
   */
  public function testHeaderCenter(): void {
    $this->assertSame('', trim($this->renderComponent('header-center')));

    $socials = [['name' => 'Facebook', 'url' => 'https://social.example', 'icon' => 'it-facebook']];
    $html = $this->renderComponent('header-center', ['socials' => $socials, 'show_search' => TRUE], ['brand' => '<a href="/">Logo</a>']);
    $this->assertStringContainsString('it-brand-wrapper', $html);
    $this->assertStringContainsString('<a href="/">Logo</a>', $html);
    $this->assertStringContainsString('it-socials', $html);
    $this->assertStringContainsString('aria-label="Facebook"', $html);
    $this->assertStringNotContainsString('target="_blank"', $html);
    $this->assertStringContainsString('icon-inverse', $html);
    $this->assertStringContainsString('Follow us on', $html);
    // The trigger points to the modal of the search-modal component.
    $this->assertStringContainsString('data-bs-target="#modal-header-center-search"', $html);
    $this->assertStringContainsString('aria-haspopup="dialog"', $html);
    $this->assertStringNotContainsString('aria-pressed', $html);

    $html = $this->renderComponent('header-center', [
      'socials' => $socials,
      'social_new_window' => TRUE,
      'theme_light' => TRUE,
      'show_search' => TRUE,
      'search_url' => '/search',
      'search_modal_id' => 'm',
    ]);
    $this->assertStringContainsString('aria-label="Facebook - External link - New window"', $html);
    $this->assertStringContainsString('target="_blank" rel="noopener noreferrer"', $html);
    $this->assertStringContainsString('theme-light', $html);
    $this->assertStringContainsString('icon-primary', $html);
    // A search page replaces the modal.
    $this->assertStringContainsString('href="/search"', $html);
    $this->assertStringNotContainsString('data-bs-toggle="modal"', $html);

    $html = $this->renderComponent('header-center', ['show_search' => TRUE, 'search_modal_id' => 'm']);
    $this->assertStringContainsString('aria-controls="m"', $html);
  }

  /**
   * Header navbar: renders nothing without menu, ids match the toggler.
   */
  public function testHeaderNavbar(): void {
    $this->assertSame('', trim($this->renderComponent('header-navbar')));

    $html = $this->renderComponent('header-navbar', [], ['menu' => '<ul class="navbar-nav"><li>Voce</li></ul>']);
    $this->assertStringContainsString('id="header-nav-wrapper"', $html);
    $this->assertStringContainsString('it-header-navbar-wrapper', $html);
    $this->assertStringContainsString('navbar navbar-expand-lg has-megamenu theme-dark-mobile', $html);
    $this->assertStringContainsString('aria-label="Main navigation"', $html);
    $this->assertStringContainsString('aria-controls="nav-main-menu"', $html);
    $this->assertStringContainsString('data-bs-target="#nav-main-menu"', $html);
    $this->assertStringContainsString('id="nav-main-menu"', $html);
    $this->assertStringContainsString('data-bs-toggle="navbarcollapsible"', $html);
    $this->assertStringContainsString('<ul class="navbar-nav"><li>Voce</li></ul>', $html);
    $this->assertStringContainsString('#it-burger', $html);

    $html = $this->renderComponent('header-navbar', [
      'id' => 'nav-b',
      'collapse_id' => 'menu-b',
      'expand_breakpoint' => 'xl',
      'theme_light_desktop' => TRUE,
      'theme_dark_mobile' => FALSE,
    ], ['menu' => '<ul class="navbar-nav"></ul>']);
    $this->assertStringContainsString('id="nav-b"', $html);
    $this->assertStringContainsString('theme-light-desk', $html);
    $this->assertStringContainsString('navbar-expand-xl has-megamenu"', $html);
    $this->assertStringContainsString('aria-controls="menu-b"', $html);
  }

  /**
   * Il footer emette solo le parti con contenuto.
   */
  public function testFooter(): void {
    $this->assertSame('', trim(strip_tags($this->renderComponent('footer'), '<footer>')));

    $html = $this->renderComponent('footer', [], ['brand' => '<a href="/">Sito</a>']);
    $this->assertStringContainsString('id="footer"', $html);
    $this->assertStringContainsString('it-footer d-print-none', $html);
    $this->assertStringContainsString('aria-label="Logo and distinctive elements"', $html);
    $this->assertStringNotContainsString('Footer menu', $html);
    $this->assertStringNotContainsString('row py-4', $html);
    $this->assertStringNotContainsString('social', $html);

    $html = $this->renderComponent('footer', [
      'id' => 'piede',
      'container_type' => 'container-fluid',
      'social_new_window' => TRUE,
      'socials' => [
        ['name' => 'Facebook', 'url' => 'https://example.org/fb', 'icon' => 'it-facebook'],
      ],
      'labels' => ['follow_us' => 'Seguici su', 'menu_section' => 'Menu del footer'],
    ], [
      'menu' => '<ul><li>voce</li></ul>',
      'second' => '<p>seconda</p>',
      'small_prints' => '<p>note</p>',
    ]);
    $this->assertStringContainsString('id="piede"', $html);
    $this->assertStringContainsString('class="container-fluid"', $html);
    $this->assertStringContainsString('aria-label="Menu del footer"', $html);
    $this->assertStringContainsString('col-md-6', $html);
    $this->assertStringNotContainsString('col-md-3', $html);
    $this->assertStringContainsString('Seguici su', $html);
    $this->assertStringContainsString('aria-label="Facebook - External link - New window"', $html);
    $this->assertStringContainsString('target="_blank"', $html);
    $this->assertStringContainsString('#it-facebook', $html);
    $this->assertStringContainsString('border-white border-top mt-4 pt-4', $html);
  }

  /**
   * Il template del pager mappa gli elementi del core sul componente.
   */
  public function testTemplatePager(): void {
    $build = [
      '#type' => 'inline_template',
      '#template' => "{% include '@bootstrap_italia/navigation/pager.html.twig' %}",
      '#context' => [
        'current' => 2,
        'ellipses' => ['previous' => FALSE, 'next' => TRUE],
        'items' => [
          'next' => ['href' => '?page=2'],
          'pages' => [
            1 => ['href' => '?page=0'],
            2 => ['href' => '?page=1'],
            3 => ['href' => '?page=2'],
          ],
        ],
      ],
    ];
    $html = (string) $this->container->get('renderer')->renderRoot($build);
    $this->assertStringContainsString('pagination-wrapper', $html);
    $this->assertStringContainsString('aria-current="page"', $html);
    $this->assertStringContainsString('href="?page=0"', $html);
    $this->assertStringContainsString('href="?page=2"', $html);
    $this->assertSame(1, substr_count($html, '<span class="page-link">...</span>'));
    // Sulla prima voce manca il precedente: il componente lo disabilita.
    $this->assertSame(1, substr_count($html, 'page-item disabled'));
    // L'AJAX delle Views aggancia `.js-pager__items a`: devono esserci tutti
    // i link veri, non il precedente disabilitato (href="#").
    $document = new \DOMDocument();
    @$document->loadHTML($html);
    $xpath = new \DOMXPath($document);
    $hrefs = [];
    $links = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " js-pager__items ")]//a');
    $this->assertInstanceOf(\DOMNodeList::class, $links);
    foreach ($links as $link) {
      $this->assertInstanceOf(\DOMElement::class, $link);
      $hrefs[] = $link->getAttribute('href');
    }
    $this->assertSame(['?page=0', '?page=1', '?page=2', '?page=2'], $hrefs);
  }

}

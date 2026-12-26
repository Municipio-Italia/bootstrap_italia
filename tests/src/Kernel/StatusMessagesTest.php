<?php

declare(strict_types=1);

namespace Drupal\Tests\bootstrap_italia\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\Core\Asset\LibraryDiscoveryInterface;
use Drupal\Core\Extension\ThemeInstallerInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Theme\ThemeInitializationInterface;
use Drupal\Core\Theme\ThemeManagerInterface;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the status messages, printed with the alert component.
 */
#[Group('bootstrap_italia')]
#[RunTestsInSeparateProcesses]
class StatusMessagesTest extends KernelTestBase {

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
   * One alert per message, with the color, icon and role of its type.
   */
  public function testMessages(): void {
    $messenger = $this->container->get(MessengerInterface::class);
    $messenger->addStatus('Saved <em>x</em>');
    $messenger->addWarning('Careful');
    $messenger->addError('First');
    $messenger->addError(Markup::create('<ul><li>Second</li></ul>'));
    $messenger->addMessage('Custom', 'other');

    $build = ['#type' => 'status_messages'];
    $html = (string) $this->container->get(RendererInterface::class)->renderInIsolation($build);
    $xpath = new \DOMXPath(Html::load($html));
    $count = static function (string $query) use ($xpath): int {
      $nodes = $xpath->query($query);
      return $nodes === FALSE ? -1 : $nodes->length;
    };

    $this->assertSame(1, $count('//div[@data-drupal-messages]'));
    $this->assertSame(5, $count('//div[contains(@class, "alert ")]'));
    foreach ([
      ['status', 'success', 'it-check-circle', 'Status message', 1],
      ['alert', 'warning', 'it-warning-circle', 'Warning message', 1],
      ['alert', 'danger', 'it-error', 'Error message', 2],
    ] as [$role, $color, $icon, $heading, $number]) {
      $group = "//div[@data-drupal-messages]/div[@role='$role' and @aria-label='$heading' and h2[@class='visually-hidden' and .='$heading']]";
      $alert = "$group/div[@role='none' and contains(@class, 'alert alert-$color')]";
      $this->assertSame($number, $count($alert), $heading);
      $this->assertSame($number, $count("$alert//*[contains(@class, 'alert-icon') and @aria-hidden='true']/*[contains(@href, '#$icon')]"), $heading);
    }
    // An unknown type is an informative message.
    $this->assertSame(1, $count('//div[@role="status"]/div[contains(@class, "alert-secondary")]/div/div[.="Custom"]'));
    // Plain text stays escaped; markup can hold block elements.
    $this->assertStringContainsString('Saved &lt;em&gt;x&lt;/em&gt;', $html);
    $this->assertSame(1, $count('//div[contains(@class, "alert-danger")]//div/ul/li[.="Second"]'));
  }

  /**
   * The messages added by JavaScript use the script of the theme.
   */
  public function testJavascriptMessages(): void {
    $library = $this->container->get(LibraryDiscoveryInterface::class)->getLibraryByName('core', 'drupal.message');
    $this->assertIsArray($library);
    $files = array_column($library['js'], 'data');
    $this->assertSame(['message.js', 'message.theme.js'], array_map(basename(...), $files));
    $this->assertContains('core/drupalSettings', $library['dependencies']);
  }

}

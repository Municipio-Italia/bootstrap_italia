<?php

declare(strict_types=1);

namespace Drupal\Tests\bootstrap_italia\Kernel;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ThemeInstallerInterface;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\system\Form\ThemeSettingsForm;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the settings that the theme adds to the theme settings form.
 */
#[Group('bootstrap_italia')]
#[RunTestsInSeparateProcesses]
class ThemeSettingsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'sdc'];

  /**
   * The form offers the font choice, with the saved value as default.
   */
  public function testFontChoice(): void {
    $this->container->get(ThemeInstallerInterface::class)->install(['bootstrap_italia']);
    $form = $this->container->get(FormBuilderInterface::class)->getForm(ThemeSettingsForm::class, 'bootstrap_italia');
    $this->assertSame(['titillium_sans_pro', 'titillium_web'], array_keys($form['font_choice']['#options']));
    $this->assertSame('titillium_sans_pro', $form['font_choice']['#default_value']);

    $this->container->get(ConfigFactoryInterface::class)->getEditable('bootstrap_italia.settings')
      ->set('font_choice', 'titillium_web')
      ->save();
    $form = $this->container->get(FormBuilderInterface::class)->getForm(ThemeSettingsForm::class, 'bootstrap_italia');
    $this->assertSame('titillium_web', $form['font_choice']['#default_value']);
  }

  /**
   * The theme-settings.php file is deprecated since Drupal 11.5.
   */
  public function testNoThemeSettingsFile(): void {
    $this->assertFileDoesNotExist(dirname(__DIR__, 3) . '/theme-settings.php');
  }

}

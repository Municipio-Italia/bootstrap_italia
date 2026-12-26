<?php

declare(strict_types=1);

namespace Drupal\Tests\bootstrap_italia\Kernel;

use Drupal\breakpoint\BreakpointManagerInterface;
use Drupal\Core\Extension\ThemeInstallerInterface;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the breakpoint group used by the responsive image styles of the sites.
 */
#[Group('bootstrap_italia')]
#[RunTestsInSeparateProcesses]
class BreakpointsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'breakpoint'];

  /**
   * The ids are those of the 2.x theme, from the smallest to the largest.
   */
  public function testGroup(): void {
    $this->container->get(ThemeInstallerInterface::class)->install(['bootstrap_italia']);

    $breakpoints = $this->container->get(BreakpointManagerInterface::class)->getBreakpointsByGroup('bootstrap_italia');

    $this->assertSame([
      'bootstrap_italia.extra_small',
      'bootstrap_italia.small',
      'bootstrap_italia.medium',
      'bootstrap_italia.large',
      'bootstrap_italia.extra_large',
      'bootstrap_italia.extra_extra_large',
      'bootstrap_italia.full_hd',
      'bootstrap_italia.4k',
    ], array_keys($breakpoints));
  }

}

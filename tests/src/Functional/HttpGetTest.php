<?php

namespace Drupal\Tests\butils\Functional;

use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the HTTP helper with a real request.
 */
#[Group('butils')]
#[RunTestsInSeparateProcesses]
class HttpGetTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['butils'];

  /**
   * Tests a file, a missing file and an unreachable server.
   */
  public function testHttpGet(): void {
    file_put_contents('public://items.txt', 'content');
    $url = \Drupal::service('file_url_generator')->generateAbsoluteString('public://items.txt');
    $butils = \Drupal::service('butils');
    $this->assertSame(['code' => 200, 'text' => 'content'], $butils->httpGet($url));
    $this->assertNotEquals(200, $butils->httpGet($url . '.missing')['code']);
    $this->assertSame(['code' => '408', 'text' => FALSE], $butils->httpGet('http://127.0.0.1:1/', 1));
  }

}

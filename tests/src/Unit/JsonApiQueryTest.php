<?php

namespace Drupal\Tests\butils\Unit;

use Drupal\butils\JsonApiTrait;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the JSON:API query helper without a network.
 */
#[Group('butils')]
class JsonApiQueryTest extends UnitTestCase {

  /**
   * Tests the requested URL and the response handling.
   *
   * The caller encodes the values.
   */
  public function testQuery(): void {
    $client = new class() {
      use JsonApiTrait;

      /**
       * The requested URLs.
       */
      public array $requests = [];

      /**
       * The next response.
       */
      public array $response = ['code' => 200, 'text' => '{"data":[{"id":"1"}]}'];

      /**
       * Records the request.
       */
      public function httpGet($url, $timeout = 5) {
        $this->requests[] = [$url, $timeout];
        return $this->response;
      }

    };
    $this->assertSame([['id' => '1']], $client->jsonApiQuery('https://example.com/jsonapi'));
    $client->jsonApiQuery('https://example.com/jsonapi', ['status' => 1, 'title' => 'a%20b'], 9);
    $client->jsonApiQuery('https://example.com/jsonapi?sort=id', ['status' => 1]);
    $this->assertSame([
      ['https://example.com/jsonapi', 5],
      ['https://example.com/jsonapi?filter[status]=1&filter[title]=a%20b', 9],
      ['https://example.com/jsonapi?sort=id&filter[status]=1', 5],
    ], $client->requests);

    foreach ([[500, ''], [200, 'no json'], [200, '{"data":[]}']] as [$code, $text]) {
      $client->response = ['code' => $code, 'text' => $text];
      $this->assertSame([], $client->jsonApiQuery('https://example.com/jsonapi'));
    }
  }

}

<?php

namespace Drupal\Tests\butils\Kernel;

use Drupal\butils\BUtils;
use Drupal\Core\Routing\RouteObjectInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\file\FileInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Route;

/**
 * Base class for tests of the butils service.
 */
abstract class HelpersTestBase extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'butils',
    'datetime',
    'entity_test',
    'field',
    'file',
    'filter',
    'image',
    'node',
    'system',
    'taxonomy',
    'text',
    'user',
    'views',
  ];

  /**
   * The service under test.
   */
  protected BUtils $butils;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    foreach (['user', 'node', 'file', 'taxonomy_term', 'entity_test'] as $type) {
      $this->installEntitySchema($type);
    }
    $this->installSchema('file', 'file_usage');
    $this->installSchema('node', 'node_access');
    $this->installConfig(['system', 'field', 'filter', 'node', 'image', 'user']);
    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
    $this->butils = $this->container->get('butils');
  }

  /**
   * Creates a field and shows it in the default view mode.
   */
  protected function createField(string $name, string $type, array $settings = [], string $entity_type = 'node', string $bundle = 'page'): void {
    FieldStorageConfig::create([
      'field_name' => $name,
      'entity_type' => $entity_type,
      'type' => $type,
      'cardinality' => $type === 'json_metadata' ? 1 : -1,
      'settings' => $settings,
    ])->save();
    FieldConfig::create([
      'field_name' => $name,
      'entity_type' => $entity_type,
      'bundle' => $bundle,
      'label' => "Label of $name",
      'description' => "Description of $name",
    ])->save();
    $this->container->get('entity_display.repository')
      ->getViewDisplay($entity_type, $bundle)
      ->setComponent($name)
      ->save();
  }

  /**
   * Creates a page node.
   */
  protected function createPage(array $values = []): NodeInterface {
    $node = Node::create($values + ['type' => 'page', 'title' => 'Page', 'uid' => 0]);
    $node->save();
    return $node;
  }

  /**
   * Creates a file entity.
   */
  protected function createFile(string $uri, string $content = 'content'): FileInterface {
    file_put_contents($uri, $content);
    $file = File::create(['uri' => $uri, 'status' => 1]);
    $file->save();
    return $file;
  }

  /**
   * Creates an image file entity.
   */
  protected function createImage(string $uri): FileInterface {
    return $this->createFile($uri, file_get_contents($this->root . '/core/tests/fixtures/files/image-test.png'));
  }

  /**
   * Makes a request the current one.
   */
  protected function setRequest(string $uri, string $route_name, string $path, array $parameters = []): Request {
    $request = Request::create($uri);
    $request->setSession(new Session(new MockArraySessionStorage()));
    $request->attributes->add($parameters + [
      RouteObjectInterface::ROUTE_NAME => $route_name,
      RouteObjectInterface::ROUTE_OBJECT => new Route($path),
    ]);
    $this->container->get('request_stack')->push($request);
    return $request;
  }

}

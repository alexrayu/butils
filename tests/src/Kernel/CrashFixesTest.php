<?php

namespace Drupal\Tests\butils\Kernel;

use Drupal\entity_test\Entity\EntityTest;
use Drupal\media\Entity\Media;
use Drupal\node\Entity\Node;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\Tests\media\Traits\MediaTypeCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests calls that failed with an error up to version 4.0.0.
 *
 * The other tests describe results that must stay the same for existing sites.
 */
#[Group('butils')]
#[RunTestsInSeparateProcesses]
class CrashFixesTest extends HelpersTestBase {

  use MediaTypeCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['media'];

  /**
   * Tests mapXmlValues() with a single text value.
   */
  public function testMapXmlValuesSingle(): void {
    $data = ['item' => ['name' => ' One ']];
    $this->assertSame(['One'], $this->butils->mapXmlValues('item.name', $data));
    $this->assertSame('One', $this->butils->mapXmlValues('item.name', $data, ['force_array' => FALSE]));
    $this->assertSame([' One '], $this->butils->mapXmlValues('item.name', $data, ['trim' => FALSE]));
  }

  /**
   * Tests strToDate() with a date string.
   */
  public function testStrToDateString(): void {
    $this->assertSame('2026-12-16T09:00:00', $this->butils->strToDate('2026-12-16 10:00', 'Europe/Berlin'));
    $this->assertNull($this->butils->strToDate('no date'));
  }

  /**
   * Tests dateToStamp() without a target time zone.
   */
  public function testDateToStampDefault(): void {
    $this->assertSame(1797415200, $this->butils->dateToStamp('2026-12-16T10:00:00'));
  }

  /**
   * Tests toHierarchicalTerms().
   */
  public function testHierarchicalTerms(): void {
    Vocabulary::create(['vid' => 'places', 'name' => 'Places'])->save();
    $city = $this->butils->toHierarchicalTerms(['Europe', 'Germany', 'Bonn'], 'places');
    $this->assertSame('Bonn', Term::load($city)->label());
    $this->assertSame($city, $this->butils->toHierarchicalTerms(['Europe', 'Germany', 'Bonn'], 'places'));
    $country = Term::load($this->butils->getTermParent($city));
    $this->assertSame('Germany', $country->label());
    $this->assertSame('Europe', Term::load($this->butils->getTermParent($country->id()))->label());
  }

  /**
   * Tests mapTerm() with a term hierarchy.
   */
  public function testMapTermHierarchy(): void {
    Vocabulary::create(['vid' => 'places', 'name' => 'Places'])->save();
    $this->createField('field_places', 'entity_reference', ['target_type' => 'taxonomy_term']);
    $node = Node::create(['type' => 'page', 'title' => 'Page']);
    $this->assertTrue($this->butils->mapTerm($node, 'field_places', 'places', [['Europe', 'Bonn']]));
    $this->assertSame('Bonn', $node->get('field_places')->entity->label());
  }

  /**
   * Tests rendering a base field.
   */
  public function testRenderBaseField(): void {
    $node = $this->createPage(['title' => 'Title']);
    $this->assertSame('Title', $this->butils->renderField($node, 'title'));
  }

  /**
   * Tests rendering a missing field, which raised a warning.
   */
  public function testRenderMissingField(): void {
    $this->assertSame('', $this->butils->renderField($this->createPage(), 'field_missing'));
  }

  /**
   * Tests deref() with a deleted target.
   */
  public function testDerefDeletedTarget(): void {
    $this->createField('field_ref', 'entity_reference', ['target_type' => 'node']);
    $node = $this->createPage(['field_ref' => [999]]);
    $this->assertSame('', $this->butils->deref('field_ref.0.title', $node));
  }

  /**
   * Tests mediaFile() without a file.
   */
  public function testMediaWithoutFile(): void {
    $this->installEntitySchema('media');
    $media = Media::create(['bundle' => $this->createMediaType('image')->id(), 'name' => 'Empty']);
    $this->assertNull($this->butils->mediaFile($media));
    $this->assertNull($this->butils->mediaFileUrl($media));
  }

  /**
   * Tests the JSON metadata of an entity type without a changed date.
   */
  public function testMetadataWithoutChangedDate(): void {
    $this->createField('field_json_metadata', 'json_metadata', [], 'entity_test', 'entity_test');
    $entity = EntityTest::create(['name' => 'Test']);
    $this->assertTrue($this->butils->setEntityMeta($entity, ['a' => 1]));
    $this->assertSame(1, $this->butils->getEntityMetaItem($entity, 'a'));
  }

  /**
   * Tests the sample values of the JSON metadata field.
   */
  public function testMetadataSampleValue(): void {
    $this->createField('field_json_metadata', 'json_metadata');
    $node = $this->createPage();
    $node->get('field_json_metadata')->generateSampleItems();
    $node->save();
    $this->assertArrayHasKey('test', $this->butils->getEntityMeta($node));
  }

}

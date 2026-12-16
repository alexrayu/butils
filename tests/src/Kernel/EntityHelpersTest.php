<?php

namespace Drupal\Tests\butils\Kernel;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\node\Entity\Node;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the entity, field and JSON metadata helpers.
 */
#[Group('butils')]
#[RunTestsInSeparateProcesses]
class EntityHelpersTest extends HelpersTestBase {

  /**
   * Tests loading, creating and checking entities.
   */
  public function testLoading(): void {
    $values = ['type' => 'page', 'title' => 'A-100'];
    $node = $this->butils->toEntity('node', $values);
    $this->assertSame('A-100', $node->label());
    $this->assertFalse($node->isNew());
    $this->assertSame($node->id(), $this->butils->toEntity('node', $values)->id());

    $other = $this->createPage();
    $this->assertSame($node->id(), $this->butils->entityLoad('node', $node->id())->id());
    $this->assertSame([1, 2], array_keys($this->butils->entityLoad('node', [$node->id(), $other->id()])));
    $this->assertEquals(2, $this->butils->entityQuery('node')->accessCheck(FALSE)->count()->execute());

    $this->assertTrue($this->butils->entityTypeExists('node'));
    $this->assertFalse($this->butils->entityTypeExists('missing'));
    $this->assertTrue($this->butils->entityExists('node', $node->id()));
    $this->assertFalse($this->butils->entityExists('node', 999));
    $this->assertFalse($this->butils->entityExists('missing', 1));
  }

  /**
   * Tests deref().
   */
  public function testDeref(): void {
    $this->createField('field_text', 'string');
    $this->createField('field_list', 'string');
    $this->createField('field_ref', 'entity_reference', ['target_type' => 'node']);
    $this->createField('field_file', 'file');
    $file = $this->createFile('public://a.txt');
    $child = $this->createPage(['title' => 'Child', 'field_text' => 'Deep']);
    $node = $this->createPage([
      'title' => 'Parent',
      'field_text' => 'Text',
      'field_list' => ['a', 'b'],
      'field_ref' => [$child->id()],
      'field_file' => $file->id(),
    ]);

    $this->assertSame('Parent', $this->butils->deref('title', $node));
    $this->assertSame('Text', $this->butils->deref('field_text', $node));
    $this->assertSame(['a', 'b'], $this->butils->deref('field_list', $node));
    $this->assertSame('Deep', $this->butils->deref('field_ref.field_text', $node));
    $this->assertSame('Deep', $this->butils->deref('field_ref.0.field_text', $node));
    $this->assertSame('a.txt', $this->butils->deref('field_file.0.filename', $node));
    // A path has to end with a field, not with a reference.
    $this->assertSame('', $this->butils->deref('field_ref.0', $node));
    $this->assertSame('', $this->butils->deref('field_file', $node));
    // Missing fields and items.
    $this->assertSame('', $this->butils->deref('field_missing', $node));
    $this->assertSame('', $this->butils->deref('field_ref.5.title', $node));
    $this->assertSame('', $this->butils->deref('field_ref.title', $child));
  }

  /**
   * Tests deref() with a webform submission.
   */
  public function testDerefSubmission(): void {
    $submission = $this->createStub(SubmissionInterface::class);
    $submission->method('getEntityTypeId')->willReturn('webform_submission');
    $submission->method('hasField')->willReturn(FALSE);
    $submission->method('getData')->willReturn(['name' => 'Jane', 'address' => ['city' => 'Bonn']]);
    $this->assertSame('Jane', $this->butils->deref('name', $submission));
    $this->assertSame('Bonn', $this->butils->deref('address.city', $submission));
    $this->assertSame('', $this->butils->deref('missing', $submission));
  }

  /**
   * Tests the view modes and rendering an entity.
   */
  public function testRendering(): void {
    $this->createField('field_text', 'string');
    $node = $this->createPage(['title' => 'Title', 'field_text' => 'Some shown words']);

    $this->assertArrayHasKey('teaser', $this->butils->getViewModes('node'));
    $modes = $this->butils->getViewModes('node', 'page', FALSE);
    $this->assertArrayHasKey('display', $modes['default']);

    $this->assertArrayHasKey('field_text', $this->butils->entityBuild($node));
    $this->assertStringContainsString('Some shown words', (string) $this->butils->entityRender($node));
    $this->assertGreaterThanOrEqual(3, $this->butils->entityCountWords($node));
  }

  /**
   * Tests mapping values to fields.
   */
  public function testMapping(): void {
    Vocabulary::create(['vid' => 'tags', 'name' => 'Tags'])->save();
    $this->createField('field_text', 'string');
    $this->createField('field_long', 'text_long');
    $this->createField('field_bool', 'boolean');
    $this->createField('field_num', 'float');
    $this->createField('field_tags', 'entity_reference', ['target_type' => 'taxonomy_term']);
    $node = Node::create(['type' => 'page', 'title' => 'Page']);

    $this->assertTrue($this->butils->mapString($node, 'field_text', 'Text'));
    $this->assertSame('Text', $node->get('field_text')->value);
    $this->assertTrue($this->butils->mapString($node, 'field_long', '<p>x</p>', 'plain_text'));
    $this->assertSame('plain_text', $node->get('field_long')->format);
    $this->assertTrue($this->butils->mapValue($node, 'field_text', ['a', 'b']));
    $this->assertCount(2, $node->get('field_text'));
    $this->assertTrue($this->butils->mapBool($node, 'field_bool', ' 1 '));
    $this->assertNotEmpty($node->get('field_bool')->value);
    $this->assertTrue($this->butils->mapNum($node, 'field_num', ' 1.5 '));
    $this->assertEquals(1.5, $node->get('field_num')->value);
    $this->assertTrue($this->butils->mapTerm($node, 'field_tags', 'tags', ['News', 'Press']));
    $this->assertSame(['News', 'Press'], array_map(fn($term) => $term->label(), $node->get('field_tags')->referencedEntities()));
    $this->assertTrue($node->isNew());

    // Empty values empty the field.
    $functions = [
      'mapString' => 'field_text',
      'mapValue' => 'field_long',
      'mapBool' => 'field_bool',
      'mapNum' => 'field_num',
    ];
    foreach ($functions as $function => $field) {
      $this->assertTrue($this->butils->$function($node, $field, '0'));
      $this->assertTrue($node->get($field)->isEmpty(), $field);
      $this->assertFalse($this->butils->$function($node, 'field_missing', 'x'));
    }
    $this->assertTrue($this->butils->mapTerm($node, 'field_tags', 'tags', NULL));
    $this->assertTrue($node->get('field_tags')->isEmpty());
    $this->assertFalse($this->butils->mapTerm($node, 'field_missing', 'tags', 'News'));
  }

  /**
   * Tests mapKeyValues().
   */
  public function testMapKeyValues(): void {
    $entity = $this->createMock(ContentEntityInterface::class);
    $entity->expects($this->once())->method('set')->with('field_pairs', [
      0 => ['key' => 'a', 'value' => 1],
      2 => ['key' => 'c', 'value' => NULL],
    ]);
    $this->assertTrue($this->butils->mapKeyValues($entity, 'field_pairs', ['a', '', 'c'], [1, 2]));
  }

  /**
   * Tests the field definitions.
   */
  public function testFieldDefinitions(): void {
    $this->createField('field_ref', 'entity_reference', ['target_type' => 'node']);
    $this->container->get('entity_display.repository')->getFormDisplay('node', 'page')->save();
    $definitions = $this->butils->getFieldDefinitions('node', 'page');
    $details = $definitions['field_ref']['details'];
    $this->assertSame('Label of field_ref', $details['label']);
    $this->assertSame('Description of field_ref', $details['description']);
    $this->assertSame('entity_reference', $details['field_type']);
    $this->assertSame('node', $details['ref_target_type']);
    // Base fields have their label as the description.
    $this->assertEquals('Authored on', $definitions['created']['details']['label']);
    $this->assertSame('Authored on', $definitions['created']['details']['description']);

    $this->assertTrue($this->butils->bundleHasField('field_ref', 'node', 'page'));
    $this->assertTrue($this->butils->bundleHasField('name', 'user'));
    $this->assertFalse($this->butils->bundleHasField('field_missing', 'node', 'page'));
  }

  /**
   * Tests rendering fields.
   */
  public function testRenderField(): void {
    $this->createField('field_long', 'text_long');
    $node = $this->createPage([
      'title' => 'Title',
      'field_long' => [
        ['value' => 'First', 'format' => 'plain_text'],
        ['value' => 'Second', 'format' => 'plain_text'],
      ],
    ]);
    $build = $this->butils->viewField($node, 'field_long');
    $this->assertSame('hidden', $build['#label_display']);
    $this->assertArrayHasKey(1, $build);
    $this->assertArrayNotHasKey(1, $this->butils->viewField($node, 'field_long', ['multiple' => FALSE]));
    $this->assertSame([], $this->butils->viewField($node, 'field_missing'));

    $this->assertSame('First', trim($this->butils->renderField($node, 'field_long', ['multiple' => FALSE])));
    $this->assertStringContainsString('<p>First</p>', $this->butils->renderField($node, 'field_long', ['full_html' => TRUE]));
  }

  /**
   * Tests emptying fields and reading them from the database.
   */
  public function testFieldValues(): void {
    $this->createField('field_text', 'string');
    $node = $this->createPage(['title' => 'Title', 'field_text' => ['a', 'b']]);
    $this->assertSame('a', $this->butils->getFieldValueByIds($node->id(), 'field_text'));
    $this->assertSame('b', $this->butils->getFieldValueByIds($node->id(), 'field_text', 'node', 1));
    $this->assertSame('Title', $this->butils->getFieldValueByIds($node->id(), 'title'));

    $this->butils->emptyField($node, 'field_text', FALSE);
    $this->assertTrue($node->get('field_text')->isEmpty());
    $this->assertFalse($this->reload($node)->get('field_text')->isEmpty());
    $node = $this->reload($node);
    $this->butils->emptyField($node, 'field_text');
    $this->assertTrue($this->reload($node)->get('field_text')->isEmpty());

    $node = $this->createPage(['field_text' => ['a', 'b']]);
    $this->assertSame(2, $this->butils->emptyFieldDb($node->id(), 'field_text'));
    $this->assertTrue($this->reload($node)->get('field_text')->isEmpty());
    $this->expectExceptionMessage('base fields');
    $this->butils->emptyFieldDb($node->id(), 'title');
  }

  /**
   * Tests removing references.
   */
  public function testRemoveReference(): void {
    $this->createField('field_ref', 'entity_reference', ['target_type' => 'node']);
    $ids = [];
    for ($i = 0; $i < 4; $i++) {
      $ids[] = $this->createPage()->id();
    }
    $parent = $this->createPage(['field_ref' => $ids]);
    $targets = fn() => array_column($this->reload($parent)->get('field_ref')->getValue(), 'target_id');

    $this->assertSame(3, $this->butils->fieldRemoveReferenceRevision($parent, 'field_ref', $ids[1]));
    $this->assertEquals([$ids[0], $ids[2], $ids[3]], $targets());
    $this->assertSame(3, $this->butils->fieldRemoveReferenceRevision($parent, 'field_ref', 999));
    // Does not remove the target. Existing sites depend on this result.
    $this->assertSame(3, $this->butils->fieldRemoveRerence($parent, 'field_ref', $ids[0]));
    $this->assertEquals([$ids[0], $ids[2], $ids[3]], $targets());
  }

  /**
   * Tests the JSON metadata helpers.
   */
  public function testJsonMetadata(): void {
    $this->createField('field_json_metadata', 'json_metadata');
    $node = $this->createPage(['changed' => 1000]);
    $revision = $node->getRevisionId();
    $this->assertSame([], $this->butils->getEntityMeta($node));
    $this->assertNull($this->butils->getEntityMetaItem($node, 'a'));

    $this->assertTrue($this->butils->setEntityMeta($node, ['a' => 1]));
    $this->assertTrue($this->butils->setEntityMetaItem($node, 'b', ['x' => 'ä']));
    $node = $this->reload($node);
    $this->assertSame(['a' => 1, 'b' => ['x' => 'ä']], $this->butils->getEntityMeta($node));
    $this->assertSame(['x' => 'ä'], $this->butils->getEntityMetaItem($node, 'b'));
    $this->assertEquals(1000, $node->getChangedTime());
    $this->assertSame($revision, $node->getRevisionId());

    $this->butils->setEntityMetaItem($node, 'c', 3, '', FALSE);
    $this->assertSame(3, $this->butils->getEntityMetaItem($node, 'c'));
    $this->assertNull($this->butils->getEntityMetaItem($this->reload($node), 'c'));

    $term = Term::create(['vid' => 'tags', 'name' => 'News']);
    $this->assertFalse($this->butils->setEntityMeta($term, ['a' => 1]));
    $this->assertSame([], $this->butils->getEntityMeta($term));
  }

  /**
   * Loads an entity from the database.
   */
  protected function reload(ContentEntityInterface $entity): ContentEntityInterface {
    $storage = $this->container->get('entity_type.manager')->getStorage($entity->getEntityTypeId());
    assert($storage instanceof EntityStorageInterface);
    $storage->resetCache();
    return $storage->load($entity->id());
  }

}

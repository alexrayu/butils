<?php

namespace Drupal\Tests\butils\Kernel;

use Drupal\butils\BUtils;
use Drupal\Core\Form\FormState;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the service, the Twig extension, the node hook and the field plugins.
 */
#[Group('butils')]
#[RunTestsInSeparateProcesses]
class IntegrationTest extends HelpersTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['butils_test'];

  /**
   * Tests that the service is available by its class name.
   */
  public function testAutowiring(): void {
    $this->assertSame($this->butils, $this->container->get(BUtils::class));
  }

  /**
   * Tests the Twig function and filters.
   */
  public function testTwig(): void {
    $this->createField('field_text', 'string');
    $node = $this->createPage(['field_text' => 'Shown']);
    $render = function (string $template, array $context = []) {
      $build = ['#type' => 'inline_template', '#template' => $template, '#context' => $context];
      return (string) $this->container->get('renderer')->renderRoot($build);
    };
    $this->assertStringContainsString('Shown', $render("{{ entityBuild(node, 'default') }}", ['node' => $node]));
    $this->assertSame('/contact', $render("{{ 'internal:/contact'|uriToString }}"));
    foreach ([[['a'], 'yes'], [[], 'no'], [['', NULL], 'no'], ['x', 'yes'], ['', 'no']] as [$value, $expected]) {
      $this->assertSame($expected, $render("{{ value|not_empty ? 'yes' : 'no' }}", ['value' => $value]));
    }
  }

  /**
   * Tests that the deprecated filter keeps its result and names the new one.
   */
  #[IgnoreDeprecations]
  public function testDeprecatedEmptyFilter(): void {
    $this->expectUserDeprecationMessageMatches('/Since drupal\/butils 5\.1\.0: Twig Filter "empty" is deprecated; use "not_empty" instead/');
    foreach ([[['a'], 'yes'], [['', NULL], 'no'], ['', 'no']] as [$value, $expected]) {
      $build = [
        '#type' => 'inline_template',
        '#template' => "{{ value|empty ? 'yes' : 'no' }}",
        '#context' => ['value' => $value],
      ];
      $this->assertSame($expected, (string) $this->container->get('renderer')->renderRoot($build));
    }
  }

  /**
   * Tests that hook_node_save() runs for new and updated nodes.
   */
  public function testNodeSaveHook(): void {
    $node = $this->createPage(['title' => 'New']);
    $node->setTitle('Updated')->save();
    $this->assertSame(['New', 'Updated'], $this->butils->getState('butils_test.saved'));
  }

  /**
   * Tests the JSON metadata field type, formatter and widgets.
   */
  public function testJsonMetadataField(): void {
    $this->createField('field_json_metadata', 'json_metadata');
    $node = $this->createPage(['field_json_metadata' => '{"a":1}']);
    $field = $node->get('field_json_metadata');
    $build = $field->view();
    $this->assertStringContainsString('<code>{"a":1}</code>', (string) $this->container->get('renderer')->renderRoot($build));

    $display = $this->container->get('entity_display.repository')->getFormDisplay('node', 'page');
    $build_form = function (string $widget) use ($display, $node) {
      $form = ['#parents' => []];
      $display->setComponent('field_json_metadata', ['type' => $widget])->buildForm($node, $form, new FormState());
      return $form['field_json_metadata']['widget'][0]['value'];
    };
    $this->assertSame('{"a":1}', $build_form('json_metadata')['#default_value']);
    $this->assertSame('<code>{"a":1}</code>', $build_form('json_metadata_preview')['container']['value']['#markup']);
    $field->setValue(NULL);
    $this->assertTrue($field->isEmpty());
  }

}

<?php

namespace Drupal\Tests\butils\Kernel;

use Drupal\Core\Extension\ExtensionDiscovery;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\profile\Entity\Profile;
use Drupal\profile\Entity\ProfileType;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the helpers for contributed modules, where these are available.
 */
#[Group('butils')]
#[RunTestsInSeparateProcesses]
class ContribHelpersTest extends HelpersTestBase {

  /**
   * Tests the paragraphs helpers.
   */
  public function testParagraphs(): void {
    $this->enableContrib('entity_reference_revisions', 'paragraphs');
    $this->installEntitySchema('paragraph');
    ParagraphsType::create(['id' => 'text', 'label' => 'Text'])->save();
    $settings = ['target_type' => 'paragraph'];
    $this->createField('field_content', 'entity_reference_revisions', $settings);
    $this->createField('field_nested', 'entity_reference_revisions', $settings, 'paragraph', 'text');

    $child = Paragraph::create(['type' => 'text']);
    $parent = Paragraph::create(['type' => 'text', 'field_nested' => [$child]]);
    $other = Paragraph::create(['type' => 'text']);
    $node = $this->createPage(['field_content' => [$parent, $other]]);

    $this->assertSame($node->id(), $this->butils->paragraphParentNode(Paragraph::load($child->id()))->id());
    $this->assertSame($node, $this->butils->paragraphParentNode($node));
    $this->assertNull($this->butils->paragraphParentNode(NULL));

    $this->butils->deleteParagraphsRecurively([['target_id' => $parent->id()], ['target_id' => 999]]);
    $this->assertEquals([$other->id()], array_keys(Paragraph::loadMultiple()));
  }

  /**
   * Tests redirectToEntity().
   */
  public function testRedirects(): void {
    $this->enableContrib('link', 'path_alias', 'redirect');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('redirect');
    $this->installConfig(['redirect']);
    $node = $this->createPage();
    $this->butils->redirectToEntity('old-page', $node);
    $this->butils->redirectToEntity('old-page', $node);
    $redirects = $this->container->get('entity_type.manager')->getStorage('redirect')->loadMultiple();
    $this->assertCount(1, $redirects);
    $redirect = reset($redirects);
    $this->assertSame('old-page', $redirect->getSource()['path']);
    $this->assertSame('entity:node/' . $node->id(), $redirect->getRedirect()['uri']);
    $this->assertEquals(301, $redirect->getStatusCode());
  }

  /**
   * Tests getProfile().
   */
  public function testProfile(): void {
    $this->enableContrib('entity', 'profile');
    $this->installEntitySchema('profile');
    ProfileType::create(['id' => 'main', 'label' => 'Main'])->save();
    $user = User::create(['name' => 'jane']);
    $user->save();
    $profile = Profile::create(['type' => 'main', 'uid' => $user->id()]);
    $profile->save();
    $this->assertSame($profile->id(), $this->butils->getProfile($user->id(), 'main')->id());
    $this->assertNull($this->butils->getProfile($user->id(), 'other'));
  }

  /**
   * Enables modules, or skips the test if one is not in the code base.
   */
  protected function enableContrib(string ...$modules): void {
    $available = (new ExtensionDiscovery($this->root))->scan('module');
    foreach ($modules as $module) {
      if (!isset($available[$module])) {
        $this->markTestSkipped("The $module module is not available.");
      }
    }
    $this->enableModules($modules);
    $this->butils = $this->container->get('butils');
  }

}

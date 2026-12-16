<?php

namespace Drupal\Tests\butils\Kernel;

use Drupal\butils\EventSubscriber\DebugLog;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Session\UserSession;
use Drupal\entity_test\Entity\EntityTest;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use Drupal\views\Entity\View;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * Tests the current page, taxonomy, menu, user, views and state helpers.
 */
#[Group('butils')]
#[RunTestsInSeparateProcesses]
class SiteHelpersTest extends HelpersTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['link', 'menu_link_content'];

  /**
   * Tests that currentEntity() respects the type on every call.
   */
  public function testCurrentEntity(): void {
    $this->assertNull($this->butils->currentEntity());
    $user = User::create(['name' => 'jane']);
    $user->save();
    $entity = EntityTest::create(['name' => 'Test']);
    $entity->save();
    $this->setRequest('/test', 'test', '/test/{user}/{entity_test}', ['user' => $user, 'entity_test' => $entity]);

    $this->assertNull($this->butils->currentEntity('node'));
    $this->assertSame($entity, $this->butils->currentEntity('entity_test'));
    $this->assertSame($user, $this->butils->currentEntity('user'));
    $this->assertSame($user, $this->butils->currentEntity());
    $this->assertSame($user, butils_page_entity());
    $this->assertSame(['user' => $user, 'entity_test' => $entity], $this->butils->currentEntities());
  }

  /**
   * Tests currentEntity() on a node preview page.
   */
  public function testCurrentEntityPreview(): void {
    $node = $this->createPage();
    $this->setRequest('/test', 'entity.node.preview', '/test/{node_preview}', ['node_preview' => $node]);
    $this->assertSame($node, $this->butils->currentEntity());
    $this->assertSame($node, $this->butils->currentEntity('node'));
    $this->assertNull($this->butils->currentEntity('user'));
  }

  /**
   * Tests that route parameters that are not upcast are loaded.
   */
  public function testCurrentEntityById(): void {
    $node = $this->createPage();
    $this->setRequest('/test', 'test', '/test/{node}', ['node' => $node->id()]);
    $this->assertSame($node->id(), $this->butils->currentEntity('node')->id());
  }

  /**
   * Tests the other helpers for the current page.
   */
  public function testCurrent(): void {
    $request = $this->setRequest('/shop/item?page=2', 'layout_builder.defaults.node.view', '/shop/item');
    $this->assertSame('en', $this->butils->currentLanguage()->getId());
    $this->assertSame($request, $this->butils->currentRequest());
    $this->assertSame('layout_builder.defaults.node.view', $this->butils->currentRoute()->getRouteName());
    $this->assertTrue($this->butils->currentUser()->isAnonymous());
    $this->assertSame('/shop/item?page=2', $this->butils->currentPath());
    $this->assertSame(['shop', 'item?page=2'], $this->butils->arg());
    $this->assertSame('shop', $this->butils->arg(0));
    $this->assertNull($this->butils->arg(5));
    $this->assertTrue($this->butils->isBuilder());
    $this->setRequest('/user/login', 'user.login', '/user/login');
    $this->assertFalse($this->butils->isBuilder());
  }

  /**
   * Tests isFrontPage().
   */
  public function testFrontPage(): void {
    $this->config('system.site')->set('page.front', '/user/login')->save();
    $this->setRequest('/user/login', 'user.login', '/user/login');
    $this->assertTrue($this->butils->isFrontPage());
  }

  /**
   * Tests that another page is not the front page.
   */
  public function testNotFrontPage(): void {
    $this->config('system.site')->set('page.front', '/user/login')->save();
    $this->setRequest('/user/password', 'user.pass', '/user/password');
    $this->assertFalse($this->butils->isFrontPage());
  }

  /**
   * Tests the debug log.
   */
  public function testDebugLog(): void {
    $this->assertSame([], $this->butils->getDebugLog());
    $channel = $this->createMock(LoggerChannelInterface::class);
    $channel->expects($this->once())->method('debug')->with($this->logicalAnd(
      $this->stringContains('CHANNEL: import'),
      $this->stringContains(': Start'),
      $this->stringContains(': Done'),
    ));
    $factory = $this->createStub(LoggerChannelFactoryInterface::class);
    $factory->method('get')->willReturn($channel);
    $subscriber = new DebugLog($factory, $this->butils);
    $event = new TerminateEvent($this->createStub(HttpKernelInterface::class), new Request(), new Response());

    $subscriber->onTerminate($event);
    $this->butils->debugLog('import', 'Start');
    $this->butils->debugLog('import', 'Done');
    $this->assertSame(['Start', 'Done'], array_column($this->butils->getDebugLog()['import'], 'message'));
    $subscriber->onTerminate($event);
  }

  /**
   * Tests the state, query and URI helpers.
   */
  public function testStateQueryUri(): void {
    $this->butils->setState('butils.test', ['a' => 1]);
    $this->assertSame(['a' => 1], $this->butils->getState('butils.test'));
    $this->butils->delState('butils.test');
    $this->assertNull($this->butils->getState('butils.test'));

    $query = $this->container->get('database')->select('users', 'u')->fields('u', ['uid'])->condition('uid', 5);
    $sql = $this->butils->sqlQueryToString($query);
    $this->assertStringContainsString('"5"', $sql);
    $this->assertStringNotContainsString(':db_condition', $sql);
    $this->assertStringNotContainsString('{', $sql);

    $node = $this->createPage();
    $this->assertSame('/contact', $this->butils->uriToString('internal:/contact'));
    $this->assertSame($node->toUrl()->setAbsolute()->toString(), $this->butils->uriToString('entity:node/' . $node->id()));
    $this->assertStringEndsWith('/taxonomy/term/5', $this->butils->uriToString('entity:taxonomy_term/5'));
    $this->assertSame('https://example.com/a', $this->butils->uriToString('https://example.com/a'));
    $this->assertSame('', $this->butils->uriToString(''));
  }

  /**
   * Tests the taxonomy helpers.
   */
  public function testTaxonomy(): void {
    Vocabulary::create(['vid' => 'places', 'name' => 'Places'])->save();
    $tid = $this->butils->toTerm(' <b>Europe</b> ', 'places');
    $this->assertSame('Europe', Term::load($tid)->label());
    $this->assertSame($tid, $this->butils->toTerm('Europe', 'places'));
    $this->assertFalse($this->butils->toTerm('', 'places'));
    $this->assertCount(2, $tids = $this->butils->toTerms(['Europe', 'Asia'], 'places'));
    $this->assertSame($tid, $tids[0]);

    $country = $tid;
    foreach (['Germany', 'Bonn'] as $name) {
      $term = Term::create(['vid' => 'places', 'name' => $name, 'parent' => $country]);
      $term->save();
      [$city, $country] = [$term->id(), $term->id()];
    }
    $country = $this->butils->getTermParent($city);
    $this->assertSame('Germany', Term::load($country)->label());
    $this->assertEquals($tid, $this->butils->getTermParent($country));
    $this->assertEmpty($this->butils->getTermParent($tid));

    $names = fn(array $tree) => array_column($tree, 'name');
    $this->assertSame(['Germany', 'Bonn'], $names($this->butils->getTermChildren($tid)));
    $this->assertSame(['Germany'], $names($this->butils->getTermChildren(Term::load($tid), 1)));
    $this->assertSame([], $this->butils->getTermChildren(999));
    $this->assertSame(['Asia', 'Europe', 'Germany', 'Bonn'], $names($this->butils->termsTree('places')));
    $this->assertSame(['Asia', 'Europe'], $names($this->butils->termsTree('places', 0, 1)));
    $this->assertSame(['Asia', 'Europe', 'Germany', 'Bonn'], array_values($this->butils->getTermsList('places')));
    $this->assertSame(['Asia', 'Europe', '- Germany', '-- Bonn'], array_values($this->butils->getTermsList('places', TRUE)));

    $this->assertEquals([$city], array_keys($this->butils->termsByName('Bonn')));
    $this->assertSame([], $this->butils->termsByName('Bonn', 'other'));

    $children = [];
    foreach ([0, 1, 2] as $weight) {
      $term = Term::create(['vid' => 'places', 'name' => "W$weight", 'weight' => $weight, 'parent' => $city]);
      $term->save();
      $children[] = $term->id();
    }
    $this->assertEqualsCanonicalizing([$children[0], $children[1]], array_values($this->butils->getTermYoungerSiblings($children[2])));
  }

  /**
   * Tests the menu helpers.
   */
  public function testMenu(): void {
    $this->installEntitySchema('menu_link_content');
    $link = MenuLinkContent::create(['menu_name' => 'main', 'title' => 'Parent', 'link' => 'https://example.com/a']);
    $link->save();
    MenuLinkContent::create([
      'menu_name' => 'main',
      'title' => 'Child',
      'link' => 'https://example.com/b',
      'parent' => $link->getPluginId(),
    ])->save();
    MenuLinkContent::create([
      'menu_name' => 'main',
      'title' => 'Disabled',
      'link' => 'https://example.com/c',
      'enabled' => FALSE,
    ])->save();

    $this->assertSame([
      [
        'href' => 'https://example.com/a',
        'label' => 'Parent',
        'children' => [['href' => 'https://example.com/b', 'label' => 'Child']],
      ],
    ], $this->butils->menuTreeLinks('main'));
    $this->assertCount(1, $this->butils->menuTree('main'));
    $this->assertCount(1, $this->butils->menuBuild('main')['#items']);
    $this->assertSame([], $this->butils->menuTreeLinks('missing'));
  }

  /**
   * Tests the role checks.
   */
  public function testUserRoles(): void {
    Role::create(['id' => 'administrator', 'label' => 'Administrator'])->save();
    Role::create(['id' => 'editor', 'label' => 'Editor'])->save();
    foreach (['first' => [], 'plain' => [], 'editor' => ['editor'], 'admin' => ['administrator']] as $name => $roles) {
      User::create(['name' => $name, 'roles' => $roles])->save();
    }
    $access = fn(array $rids) => array_map(fn($uid) => $this->butils->userAccessRoles($uid, $rids), [1, 2, 3, 4, 999]);
    $this->assertSame([TRUE, FALSE, TRUE, TRUE, FALSE], $access(['editor']));
    $this->assertSame([TRUE, FALSE, FALSE, TRUE, FALSE], $access([]));
    $this->assertTrue($this->butils->userAccessRoles(new UserSession(['uid' => 1])));
    $this->assertTrue($this->butils->userAccessRoles(User::load(3), ['editor']));

    $this->assertFalse($this->butils->isAdmin());
    $this->assertFalse($this->butils->isAdmin(3));
    $this->container->get('current_user')->setAccount(User::load(4));
    $this->assertTrue($this->butils->isAdmin());
  }

  /**
   * Tests composeUsername() and getProfile() without the Profile module.
   */
  public function testUserNames(): void {
    $this->assertSame('jane.doe', $this->butils->composeUsername('Jane', "D'oe"));
    foreach (['jane.doe', 'jane.doe.1'] as $name) {
      User::create(['name' => $name])->save();
    }
    $this->assertSame('jane.doe.2', $this->butils->composeUsername('Jane', 'Doe'));
    $this->assertSame('maximilian.mustermann', $this->butils->composeUsername('Maximiliane', 'Mustermanns'));
    $this->assertNull($this->butils->getProfile(1, 'main'));
  }

  /**
   * Tests viewsExposedForm().
   */
  public function testViewsExposedForm(): void {
    View::create([
      'id' => 'pages',
      'label' => 'Pages',
      'base_table' => 'node_field_data',
      'base_field' => 'nid',
      'display' => [
        'default' => [
          'id' => 'default',
          'display_plugin' => 'default',
          'display_title' => 'Default',
          'position' => 0,
          'display_options' => [
            'exposed_form' => ['type' => 'basic'],
            'filters' => [
              'title' => [
                'id' => 'title',
                'table' => 'node_field_data',
                'field' => 'title',
                'plugin_id' => 'string',
                'operator' => 'contains',
                'exposed' => TRUE,
                'expose' => [
                  'identifier' => 'title',
                  'label' => 'Title',
                  'operator' => 'title_op',
                  'operator_id' => 'title_op',
                ],
              ],
            ],
          ],
        ],
      ],
    ])->save();
    $this->setRequest('/test', 'user.login', '/user/login');
    $form = $this->butils->viewsExposedForm('pages');
    $this->assertSame('textfield', $form['title']['#type']);
  }

}

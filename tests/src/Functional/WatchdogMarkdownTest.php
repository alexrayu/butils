<?php

namespace Drupal\Tests\butils\Functional;

use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the Markdown download of a watchdog entry.
 */
#[Group('butils')]
#[RunTestsInSeparateProcesses]
class WatchdogMarkdownTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['butils', 'dblog'];

  /**
   * Tests the icon, the file contents and the access.
   */
  public function testDownload(): void {
    $user = $this->drupalCreateUser(['access site reports']);
    $wid = $this->createEntry([
      'uid' => $user->id(),
      'message' => '%type: @message in <em>code</em> @backtrace_string.',
      'variables' => serialize([
        '%type' => 'Error',
        '@message' => "Bad <b>tag</b> & `tick`",
        '@query' => "SELECT 1\nFROM ```t```",
        '@flag' => FALSE,
        '@backtrace_string' => '#0 index.php(19): handle()',
      ]),
    ]);
    $path = 'admin/reports/dblog/event/' . $wid;

    $this->drupalGet($path . '/markdown');
    $this->assertSession()->statusCodeEquals(403);

    $this->drupalLogin($user);
    $this->drupalGet($path);
    $this->assertSession()->elementExists('css', 'a.butils-watchdog-download[title="Download as Markdown"] svg');
    $this->clickLink('Download as Markdown');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->responseHeaderEquals('Content-Type', 'text/markdown; charset=UTF-8');
    $this->assertSession()->responseHeaderEquals('Content-Disposition', "attachment; filename=watchdog-$wid-page-not-found.md");

    $name = $user->getAccountName();
    $date = \Drupal::service('date.formatter')->format(1700000000, 'custom', 'c');
    $expected = <<<MD
# Watchdog entry $wid: page not found

- wid: `$wid`
- uid: `{$user->id()} ($name)`
- type: `page not found`
- severity: `3 (Error)`
- link: (empty)
- location: `https://example.com/a?b=c`
- referer: (empty)
- hostname: `192.0.2.1`
- timestamp: `1700000000 ($date)`

## Message

```
Error: Bad <b>tag</b> & `tick` in code [see Backtrace].
```

## Message template

```
%type: @message in <em>code</em> @backtrace_string.
```

## Placeholders

- %type: `Error`
- @message: `` Bad <b>tag</b> & `tick` ``
- @query:

  ````
  SELECT 1
  FROM ```t```
  ````

- @flag: `false`

## Backtrace

```
#0 index.php(19): handle()
```
MD;
    $this->assertSame($expected, $this->getSession()->getPage()->getContent());

    foreach (['999999', '99999999999999999999'] as $unknown) {
      $this->drupalGet("admin/reports/dblog/event/$unknown/markdown");
      $this->assertSession()->statusCodeEquals(404);
    }
  }

  /**
   * Tests entries without placeholders and with unreadable placeholder data.
   */
  public function testUnusualVariables(): void {
    $this->drupalLogin($this->drupalCreateUser(['access site reports']));

    $wid = $this->createEntry(['message' => 'Plain', 'variables' => serialize(NULL)]);
    $this->drupalGet("admin/reports/dblog/event/$wid/markdown");
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->responseContains("- uid: `0 (anonymous)`");
    $this->assertSession()->responseNotContains('## Placeholders');
    $this->assertSession()->responseNotContains('## Backtrace');

    $wid = $this->createEntry(['message' => 'Broken', 'variables' => 'a:1:{oops', 'uid' => 4711]);
    $this->drupalGet("admin/reports/dblog/event/$wid/markdown");
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->responseContains("- uid: `4711 (deleted user)`");
    $this->assertSession()->responseContains("- corrupted data: `a:1:{oops`");
  }

  /**
   * Tests line breaks, multibyte characters and file names.
   */
  public function testFormatting(): void {
    $this->drupalLogin($this->drupalCreateUser(['access site reports']));
    $wid = $this->createEntry([
      'type' => 'Foo/Bar 50%',
      'message' => 'One<br />Two',
      'variables' => serialize(['@a' => 'хорошо Å', '@b' => "x\r# y\r\nz"]),
    ]);
    $this->drupalGet("admin/reports/dblog/event/$wid/markdown");
    $this->assertSession()->responseHeaderEquals('Content-Disposition', "attachment; filename=watchdog-$wid-foo-bar-50.md");
    $this->assertSession()->responseContains("```\nOne\nTwo\n```");
    // Some letters contain the byte of a Unicode line break.
    $this->assertSession()->responseContains('- @a: `хорошо Å`');
    $this->assertSession()->responseContains("- @b:\n\n  ```\n  x\n  # y\n  z\n  ```");

    $wid = $this->createEntry(['type' => '', 'message' => 'x', 'variables' => serialize([])]);
    $this->drupalGet("admin/reports/dblog/event/$wid/markdown");
    $this->assertSession()->responseHeaderEquals('Content-Disposition', "attachment; filename=watchdog-$wid.md");
  }

  /**
   * Creates a watchdog entry.
   *
   * @param array $fields
   *   Column values overriding the defaults.
   *
   * @return int
   *   Watchdog entry ID.
   */
  protected function createEntry(array $fields): int {
    return (int) \Drupal::database()->insert('watchdog')
      ->fields($fields + [
        'uid' => 0,
        'type' => 'page not found',
        'severity' => 3,
        'link' => '',
        'location' => 'https://example.com/a?b=c',
        'referer' => '',
        'hostname' => '192.0.2.1',
        'timestamp' => 1700000000,
      ])
      ->execute();
  }

}

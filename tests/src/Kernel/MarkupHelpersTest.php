<?php

namespace Drupal\Tests\butils\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the HTML and DOM helpers.
 */
#[Group('butils')]
#[RunTestsInSeparateProcesses]
class MarkupHelpersTest extends HelpersTestBase {

  /**
   * Tests cleaning and converting HTML.
   */
  public function testCleanHtml(): void {
    $this->assertSame('<p>a b</p><br />c', $this->butils->cleanHtml("<p >a   b</p><!-- x\ny --><br>c"));
    $this->assertSame('a<br /><br />b', $this->butils->cleanHtml('a<br><br/><br />b'));
    $this->assertStringContainsString('* One', $this->butils->htmlToText('<ul><li>One</li></ul>'));
    $this->assertSame(3, $this->butils->countWords('<p>One <b>two</b> three</p>'));
  }

  /**
   * Tests removing and replacing tags.
   */
  public function testTags(): void {
    $html = '<a href="#">x</a><p class="q"><b>y</b></p>';
    foreach (['a,p', ['a', 'p']] as $tags) {
      $this->assertSame('x<b>y</b>', $this->butils->stripTags($html, $tags));
    }
    // A tag after a space is kept. Existing sites depend on this result.
    $this->assertSame('x<p class="q"><b>y</b></p>', $this->butils->stripTags($html, 'a, p'));
    $this->assertNull($this->butils->stripTags('', 'a'));
    $this->assertSame($html, $this->butils->stripTags($html, ''));
    $this->assertSame('x<p class="q"><b>y</b></p>', $this->butils->stripLinks($html));
    $this->assertSame('<a href="#">x</a><div><b>y</b></div>', $this->butils->replaceTag($html, 'p', 'div'));
    $this->assertSame('<p>y</p>', $this->butils->stripEmptyTags('<p> </p><div><p class="a">&nbsp;</p></div><p>y</p>', 'p, div'));
  }

  /**
   * Tests truncateHtml().
   */
  public function testTruncateHtml(): void {
    $html = '<p>one <b>two</b> three four</p>';
    $this->assertSame('<p>one <b>two…</b></p>', $this->butils->truncateHtml($html, 'words', 2, TRUE, FALSE));
    $this->assertSame('<p>one…</p>', $this->butils->truncateHtml($html, 'chars', 3, TRUE, FALSE));
    $this->assertSame('<p>one</p>', $this->butils->truncateHtml('<p>one two three</p>', 'chars', 8, FALSE));
    $this->assertSame('', $this->butils->truncateHtml(''));
  }

  /**
   * Tests finding and removing elements by selector.
   *
   * Of several attributes only the last one counts, and an attribute without a
   * value matches elements that do not have it. Existing sites depend on these
   * results.
   */
  public function testDomSelectors(): void {
    $html = '<a class="btn big" id="first" href="/x">X</a><a class="btn" href="/y">Y</a><a class="link">Z</a>';
    $find = fn(string $selector) => $this->butils->domFindAll($html, $selector, TRUE);
    $this->assertSame(['X', 'Y'], $find('a.btn'));
    $this->assertSame(['X'], $find('.btn.big'));
    $this->assertSame(['X'], $find('#first'));
    $this->assertSame(['Y'], $find('a[href="/y"]'));
    $this->assertSame(['Y'], $find('a.link[href="/y"]'));
    $this->assertSame(['Z'], $find('a[href]'));
    $this->assertSame([], $find('p'));

    $this->assertSame('<a class="link">Z</a>', $this->butils->domFind($html, '.link'));
    $this->assertSame('Z', $this->butils->domFind($this->butils->loadHtml($html), '.link', TRUE));
    $this->assertNull($this->butils->domFind($html, 'p'));
    $this->assertNull($this->butils->domFind('', 'a'));

    $this->assertSame('<a class="btn big" id="first" href="/x">X</a><a class="link">Z</a>', $this->butils->domDelAll($html, 'a[href="/y"]'));
    $this->assertSame(['a', ['class' => ['b', 'c'], 'id' => 'd', 'e' => 'f']], $this->butils->parseQuerySelector('a.b.c#d[e="f"]'));
    $this->assertSame(['*', []], $this->butils->parseQuerySelector(''));
  }

  /**
   * Tests the helpers for DOM documents.
   */
  public function testDomDocument(): void {
    $dom = $this->butils->loadHtml('<div class="card">A</div><p id="two">B <b>C</b></p><i>D</i>');
    $this->assertSame(['class' => 'card'], $this->butils->domGetAttributes($dom));
    $this->assertSame([], $this->butils->domGetAttributes(''));
    $this->assertSame('B <b>C</b>', $this->butils->domNodeInnerHtml($dom->getElementsByTagName('p')->item(0)));
    $this->butils->domDelByClass($dom, 'card');
    $this->assertSame('<p id="two">B <b>C</b></p><i>D</i>', $this->butils->domGetBodyHtml($dom));
    $this->butils->domDelById($dom, 'two');
    $this->assertSame('<i>D</i>', $this->butils->domGetBodyHtml($dom));
    // Partial names match too. Existing sites depend on this result.
    $dom = $this->butils->loadHtml('<p class="cardinal">A</p><p id="two-b">B</p><p>C</p>');
    $this->butils->domDelByClass($dom, 'card');
    $this->butils->domDelById($dom, 'two');
    $this->assertSame('<p>C</p>', $this->butils->domGetBodyHtml($dom));
    $this->assertSame('<p>A</p>', $this->butils->domGetBodyHtml($this->butils->loadHtml('<html><body><p>A</p></body></html>')));
  }

}

<?php

namespace Drupal\Tests\butils\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the array, CSV, XML, date, string and size helpers.
 */
#[Group('butils')]
#[RunTestsInSeparateProcesses]
class DataHelpersTest extends HelpersTestBase {

  /**
   * Tests arrayMap().
   */
  public function testArrayMap(): void {
    $data = ['user' => ['name' => 'Jane', 'age' => 0], 'id' => 5];
    $this->assertSame('Jane', $this->butils->arrayMap('user.name', $data));
    $this->assertSame(5, $this->butils->arrayMap(['profile.name', 'id', 'user.name'], $data));
    $this->assertFalse($this->butils->arrayMap('user.age', $data));
    $this->assertFalse($this->butils->arrayMap('user.mail', $data));
  }

  /**
   * Tests arrayDiff().
   */
  public function testArrayDiff(): void {
    $old = ['same' => 1, 'changed' => 2, 'removed' => 3, 'deep' => ['a' => 1, 'b' => 2]];
    $new = ['same' => 1, 'changed' => 5, 'added' => 4, 'deep' => ['a' => 1, 'b' => 3]];
    $this->assertEquals([
      'changed' => 5,
      'removed' => NULL,
      'added' => 4,
      'deep' => ['b' => 3],
    ], $this->butils->arrayDiff($old, $new));
    $this->assertSame([], $this->butils->arrayDiff($old, $old));
  }

  /**
   * Tests arraySlice().
   */
  #[DataProvider('sliceProvider')]
  public function testArraySlice(string $format, array $expected): void {
    $this->assertSame($expected, array_values($this->butils->arraySlice(['a', 'b', 'c', 'd'], $format)));
  }

  /**
   * Provides slice expressions.
   */
  public static function sliceProvider(): array {
    return [
      ['', ['a', 'b', 'c', 'd']],
      ['[:]', ['a', 'b', 'c', 'd']],
      ['[1:]', ['b', 'c', 'd']],
      ['[:2]', ['a', 'b']],
      ['[0:3]', ['a', 'b', 'c']],
      ['[2:9]', ['c', 'd']],
      ['[3:1]', []],
      ['[1:0]', []],
      ['[-1:]', ['d']],
      ['[:-1]', ['a', 'b', 'c']],
      ['[-3:-1]', ['b', 'c']],
      ['[-9:2]', ['a', 'b']],
      ['[0, 2]', ['a', 'c']],
      ['[3, 9]', ['d']],
    ];
  }

  /**
   * Tests arrayInsertAfterKey().
   */
  public function testArrayInsertAfterKey(): void {
    $data = ['one' => 1, 'three' => 3];
    $this->assertTrue($this->butils->arrayInsertAfterKey($data, 'one', 'two', 2));
    $this->assertSame(['one' => 1, 'two' => 2, 'three' => 3], $data);
    $this->assertTrue($this->butils->arrayInsertAfterKey($data, 'three', 'one', 4));
    $this->assertSame(['one' => 1, 'two' => 2, 'three' => 3, '_one' => 4], $data);
    $this->assertFalse($this->butils->arrayInsertAfterKey($data, 'missing', 'x', 5));
    $this->assertCount(4, $data);
  }

  /**
   * Tests loading and saving CSV files.
   */
  public function testCsv(): void {
    $path = 'public://export/items.csv';
    $this->assertTrue($this->butils->saveCsv($path, [['A-1', 'One, "1"'], ['A-2', 'Two']], ['sku', 'name']));
    $this->assertSame(',', $this->butils->detectCsvDelimiter($path));
    $this->assertSame([
      'header' => ['sku', 'name'],
      'data' => [
        'A-1' => ['sku' => 'A-1', 'name' => 'One, "1"'],
        'A-2' => ['sku' => 'A-2', 'name' => 'Two'],
      ],
    ], $this->butils->loadCsv($path, 'sku'));

    foreach ([';', "\t", '|'] as $delimiter) {
      file_put_contents('public://items.csv', "sku{$delimiter}name\nA-1{$delimiter}One\n");
      $this->assertSame($delimiter, $this->butils->detectCsvDelimiter('public://items.csv'));
      $this->assertSame([
        'header' => ['csv_uuid', 'sku', 'name'],
        'data' => [['csv_uuid' => 0, 'sku' => 'A-1', 'name' => 'One']],
      ], $this->butils->loadCsv('public://items.csv'));
    }
  }

  /**
   * Tests loading and cleaning XML.
   */
  public function testXmlFile(): void {
    file_put_contents('public://items.xml', '<items><item><name>One</name></item><item><name>Two</name></item></items>');
    $data = $this->butils->loadXmlFile('public://items.xml');
    $this->assertSame(['One', 'Two'], $this->butils->mapXmlValues('item.name', $data));
    $this->assertSame([], $this->butils->loadXmlFile('public://missing.xml'));
    // En and em dash in the Windows and in the Mac encoding.
    $this->assertSame('a&#8211;b&#8212;c', $this->butils->cleanXml('a&#150;b&#151;c'));
    $this->assertSame('a&#8211;b&#8212;c', $this->butils->cleanXml('a&#208;b&#209;c'));
    $this->assertSame('&#8220;c&#8221;&#8230;', $this->butils->cleanXml('&#147;c&#148;&#133;'));
  }

  /**
   * Tests mapXmlValues().
   */
  public function testMapXmlValues(): void {
    $single = ['title' => ' T ', 'item' => ['name' => ' One ']];
    $multiple = ['item' => [['name' => ' One '], ['name' => 'Two']]];
    $this->assertSame(['T'], $this->butils->mapXmlValues('title', $single));
    $this->assertSame('T', $this->butils->mapXmlValues('title', $single, ['force_array' => FALSE]));
    $this->assertSame(['One', 'Two'], $this->butils->mapXmlValues('item.name', $multiple));
    $this->assertSame([['id' => '1']], $this->butils->mapXmlValues('item.name', ['item' => ['name' => ['id' => '1']]]));
    $this->assertSame(['a', 'b'], $this->butils->mapXmlValues('item.name', ['item' => ['name' => ['a', 'b']]]));
    $this->assertSame([], $this->butils->mapXmlValues('missing.name', $single));
  }

  /**
   * Tests the date conversions.
   */
  public function testDates(): void {
    $this->assertSame(1797411600, $this->butils->strToStamp('2026-12-16 10:00', 'Europe/Berlin'));
    $this->assertSame(1797415200, $this->butils->strToStamp('2026-12-16T10:00:00Z'));
    $this->assertSame(0, $this->butils->strToStamp('no date'));
    $this->assertSame(0, $this->butils->strToStamp(''));

    $this->assertNotSame('UTC', date_default_timezone_get());
    $this->assertSame('2023-11-14T22:13:20', $this->butils->strToDate('1700000000'));
    $this->assertSame('2023-11-14T22:13:20', $this->butils->strToDate('1700000000', date_default_timezone_get()));
    $this->assertNull($this->butils->strToDate(''));

    $this->assertSame(1797415200, $this->butils->dateToStamp('2026-12-16T10:00:00', 'UTC', 'UTC'));
    $this->assertSame(1797411600, $this->butils->dateToStamp('2026-12-16T10:00:00', 'Europe/Berlin', 'UTC'));
    $this->assertSame(0, $this->butils->dateToStamp('no date', 'UTC', 'UTC'));

    $expected = $this->container->get('date.formatter')->format(1797415200, 'medium');
    $this->assertSame($expected, $this->butils->dateToFormat('2026-12-16T10:00:00', 'medium'));
    $this->assertNull($this->butils->dateToFormat('', 'medium'));
  }

  /**
   * Tests the string and size helpers.
   */
  public function testStrings(): void {
    $this->assertSame("a b\n\nc", $this->butils->cleanString(" a\x01b\n\n\n\nc&#10; "));
    $this->assertTrue($this->butils->inStr(['x', 'FOO'], ['bar', 'a foo b']));
    $this->assertFalse($this->butils->inStr('x', ['bar', 'foo']));
    $this->assertFalse($this->butils->inStr('', 'foo'));
    $this->assertTrue($this->butils->validateEmail('jane@example.com'));
    foreach (['jane@localhost', 'jane', 'jane@example..com', 'jane@example.c'] as $email) {
      $this->assertFalse($this->butils->validateEmail($email), $email);
    }
    $this->assertSame('0 B', $this->butils->formatBytes(0));
    $this->assertSame('1.5 KB', $this->butils->formatBytes(1536, 1));
    $this->assertSame('3 GB', $this->butils->formatBytes(3 * 1024 ** 3));
  }

}

<?php

namespace Drupal\Tests\butils\Kernel;

use Drupal\image\Entity\ImageStyle;
use Drupal\media\Entity\Media;
use Drupal\Tests\media\Traits\MediaTypeCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the file, image style and media helpers.
 */
#[Group('butils')]
#[RunTestsInSeparateProcesses]
class FileHelpersTest extends HelpersTestBase {

  use MediaTypeCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['media'];

  /**
   * Tests the file helpers.
   */
  public function testFiles(): void {
    $file = $this->createFile('public://a.txt');
    $generator = $this->container->get('file_url_generator');
    $relative = $generator->generateString('public://a.txt');
    $absolute = $generator->generateAbsoluteString('public://a.txt');
    $this->assertSame($relative, $this->butils->fileRelativeUrl($file));
    $this->assertSame($relative, $this->butils->uriToRelative('public://a.txt'));
    $this->assertSame($absolute, $this->butils->fileAbsoluteUrl($file));
    $this->assertSame($absolute, $this->butils->uriToAbsolute('public://a.txt'));
    $this->assertNull($this->butils->fileRelativeUrl(NULL));
    $this->assertNull($this->butils->fileAbsoluteUrl(NULL));
    $this->assertSame($this->container->get('file_system')->realpath('public://a.txt'), $this->butils->fileRealPath('public://a.txt'));
  }

  /**
   * Tests findFilesRecurive().
   */
  public function testFindFiles(): void {
    mkdir('public://find/sub', 0777, TRUE);
    foreach (['find/a.jpg', 'find/b.txt', 'find/sub/c.JPG', 'find/sub/d.png'] as $name) {
      file_put_contents("public://$name", 'x');
    }
    $find = function (array $extensions, string $start = '') {
      $names = array_map('basename', $this->butils->findFilesRecurive(['public://find', 'public://missing'], $extensions, $start));
      sort($names);
      return $names;
    };
    $this->assertSame(['a.jpg', 'c.JPG', 'd.png'], $find(['jpg', 'png']));
    $this->assertSame(['d.png'], $find(['png'], 'd'));
    $this->assertSame([], $find(['png'], 'other.png'));
  }

  /**
   * Tests the image style helpers.
   */
  public function testImageStyles(): void {
    $file = $this->createImage('public://a.png');
    $other = $this->createImage('public://b.png');
    $style = ImageStyle::load('thumbnail');
    $styles = ImageStyle::loadMultiple(['thumbnail', 'medium']);
    $exists = fn($image) => array_map(fn($style) => file_exists($style->buildUri($image->getFileUri())), $styles);
    $derivatives = fn() => [$exists($file), $exists($other)];
    $reset = function () use ($file, $other) {
      $this->butils->rebuildImageStyles($file);
      $this->butils->rebuildImageStyles($other);
    };
    $state = fn(bool ...$exists) => [
      ['medium' => $exists[0], 'thumbnail' => $exists[1]],
      ['medium' => $exists[2], 'thumbnail' => $exists[3]],
    ];

    $this->assertSame($style->buildUrl('public://a.png'), $this->butils->imageStyleUrl('public://a.png', 'thumbnail'));
    $this->assertSame($style->buildUri('public://a.png'), $this->butils->imageStyleUrl('public://a.png', 'thumbnail', 'uri'));
    $this->assertNull($this->butils->imageStyleUrl('public://a.png', 'missing'));
    $this->assertSame($style->buildUrl('public://a.png'), $this->butils->fileUrlImageStyle($file));
    $this->assertSame($style->buildUrl('public://a.png'), $this->butils->fileUrlImageStyle($file->id(), 'thumbnail'));
    $this->assertNull($this->butils->fileUrlImageStyle(999));

    $this->assertTrue($this->butils->rebuildImageStyles($file, ['thumbnail', 'missing']));
    $this->assertEquals($state(FALSE, TRUE, FALSE, FALSE), $derivatives());
    $reset();
    $this->assertEquals($state(TRUE, TRUE, TRUE, TRUE), $derivatives());
    $this->assertTrue($this->butils->flushFileImageStyle($file, 'thumbnail'));
    $this->assertEquals($state(TRUE, FALSE, TRUE, TRUE), $derivatives());
    $reset();
    $this->assertTrue($this->butils->flushFileAllImageStyles($file));
    $this->assertEquals($state(FALSE, FALSE, TRUE, TRUE), $derivatives());
    $reset();
    $this->assertTrue($this->butils->flushImageStyle('thumbnail'));
    $this->assertEquals($state(TRUE, FALSE, TRUE, FALSE), $derivatives());
    $reset();
    $this->assertTrue($this->butils->flushAllImageStyles());
    $this->assertEquals($state(FALSE, FALSE, FALSE, FALSE), $derivatives());
    $this->assertFalse($this->butils->flushImageStyle('missing'));
    $this->assertFalse($this->butils->flushFileImageStyle($file, 'missing'));
  }

  /**
   * Tests the media helpers.
   */
  public function testMedia(): void {
    $this->installEntitySchema('media');
    $this->installConfig(['media']);
    $type = $this->createMediaType('image');
    $field = $type->getSource()->getSourceFieldDefinition($type)->getName();
    $file = $this->createImage('public://a.png');
    $media = Media::create(['bundle' => $type->id(), 'name' => 'Image', $field => $file->id()]);
    $media->save();

    $this->assertSame($file->id(), $this->butils->mediaFile($media)->id());
    $this->assertSame($file->id(), $this->butils->mediaFile($media->id())->id());
    $this->assertNull($this->butils->mediaFile(999));
    $this->assertSame($this->butils->fileRelativeUrl($file), $this->butils->mediaFileUrl($media));
    $this->assertSame($this->butils->fileAbsoluteUrl($file), $this->butils->mediaFileUrl($media, TRUE));
    $this->assertNull($this->butils->mediaFileUrl(NULL));
    $this->assertSame($this->butils->fileUrlImageStyle($file, 'medium'), $this->butils->mediaFileUrlImageStyle($media, 'medium'));
    $this->assertSame($this->butils->fileUrlImageStyle($file), $this->butils->mediaFileUrlImageStyle($media->id()));
    $this->assertEquals(40, $this->butils->mediaMetadata($media)['width']);
    $this->assertSame([], $this->butils->mediaMetadata(NULL));
    $this->assertEquals([$media->id()], array_values($this->butils->mediaByFid($field, $file->id())));
    $this->assertEquals([$media->id()], array_values($this->butils->mediaByUri('public://a.png', $field)));
    $this->assertSame([], $this->butils->mediaByUri('public://missing.png', $field));
  }

}

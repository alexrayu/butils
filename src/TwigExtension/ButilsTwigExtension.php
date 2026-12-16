<?php

namespace Drupal\butils\TwigExtension;

use Drupal\Core\Entity\EntityInterface;
use Twig\DeprecatedCallableInfo;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * SV Twig extensions.
 */
class ButilsTwigExtension extends AbstractExtension {

  /**
   * {@inheritdoc}
   */
  public function getFunctions(): array {
    return [
      new TwigFunction('entityBuild', [$this, 'entityBuild']),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getFilters(): array {
    return [
      new TwigFilter('not_empty', [$this, 'checkEmpty']),
      // The name says the opposite of the result.
      new TwigFilter('empty', [$this, 'checkEmpty'], [
        'deprecation_info' => new DeprecatedCallableInfo('drupal/butils', '5.1.0', 'not_empty'),
      ]),
      new TwigFilter('uriToString', [$this, 'uriToString']),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getName() {
    return 'butils.twig_extension';
  }

  /**
   * Checks that a variable is not empty. Can check 2-level arrays.
   *
   * @param mixed $value
   *   Value to check.
   *
   * @return bool
   *   TRUE if the value is not empty.
   */
  public static function checkEmpty($value) {
    if (is_array($value)) {
      $value = array_filter($value);
    }
    return !empty($value);
  }

  /**
   * Returns entity's build array. Wraps Butils::entityBuild().
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   Entity to build.
   * @param string $view_mode
   *   Entity view mode.
   *
   * @return array
   *   Entity build array.
   */
  public static function entityBuild(EntityInterface $entity, $view_mode = 'default') {
    return \Drupal::service('butils')->entityBuild($entity, $view_mode);
  }

  /**
   * Converts uri to url string. Wraps Butils::uriToString().
   *
   * @param string $uri
   *   Uri to convert to url string.
   *
   * @return array
   *   Entity build array.
   */
  public static function uriToString($uri) {
    return \Drupal::service('butils')->uriToString($uri);
  }

}

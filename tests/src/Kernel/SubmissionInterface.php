<?php

namespace Drupal\Tests\butils\Kernel;

use Drupal\Core\Entity\ContentEntityInterface;

/**
 * The part of a webform submission that the helpers use.
 */
interface SubmissionInterface extends ContentEntityInterface {

  /**
   * Gets the submitted values.
   */
  public function getData(): array;

}

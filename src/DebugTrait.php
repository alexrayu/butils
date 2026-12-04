<?php

namespace Drupal\butils;

/**
 * Trait DebugTrait.
 *
 * Debugging utils.
 */
trait DebugTrait {

  /**
   * Writes a record to debug log.
   *
   * @param string $channel
   *   Channel id.
   * @param string $message
   *   Message.
   */
  public function debugLog($channel, $message) {
    $log = $this->getDebugLog();
    $log[$channel][] = [
      'micros' => microtime(TRUE),
      'message' => $message,
    ];
    \Drupal::cache('memory')->set('butils.debug_log', $log);
  }

  /**
   * Returns the debug log records collected during the request.
   *
   * @return array
   *   Records keyed by channel.
   */
  public function getDebugLog(): array {
    return \Drupal::cache('memory')->get('butils.debug_log')->data ?? [];
  }

}

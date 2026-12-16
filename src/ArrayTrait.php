<?php

namespace Drupal\butils;

/**
 * Trait Array.
 *
 * Array handling helper functions.
 */
trait ArrayTrait {

  /**
   * Get a key from array by paths, trying one after another.
   *
   * @param string|array $paths
   *   Key identifiers, like "key.key2.key3". If array, it will try map one
   *   by one.
   * @param array $data
   *   Data array.
   *
   * @return bool|mixed
   *   Result if any.
   */
  public function arrayMap($paths, array $data) {
    $paths = (array) $paths;
    foreach ($paths as $path) {
      $keys = explode('.', $path);
      $temp_data = $data;
      foreach ($keys as $key) {
        if (!empty($temp_data[$key])) {
          $temp_data = $temp_data[$key];
        }
        else {
          $temp_data = '';
          break;
        }
      }
      if (!empty($temp_data)) {
        return $temp_data;
      }
    }

    return FALSE;
  }

  /**
   * Generates a diff between two arrays.
   *
   * @param array $array1
   *   First array.
   * @param array $array2
   *   Second array.
   *
   * @return array
   *   The diff.
   */
  public function arrayDiff(array $array1, array $array2) {
    $result = [];

    foreach ($array1 as $key => $val) {
      if (is_array($val) && isset($array2[$key])) {
        $tmp = $this->arrayDiff($val, $array2[$key]);
        if ($tmp) {
          $result[$key] = $tmp;
        }
      }
      elseif (!isset($array2[$key])) {
        $result[$key] = NULL;
      }
      elseif ($val !== $array2[$key]) {
        $result[$key] = $array2[$key];
      }
      if (isset($array2[$key])) {
        unset($array2[$key]);
      }
    }
    $result = array_merge($result, $array2);

    return $result;
  }
  
  /**
   * Apply python-line array slicing syntax for a numeric keys array.
   *
   * Supported options:
   * [:], [0:3], [1:], [-2:], [0, 1, 2]
   *
   * @param array $data
   *   Source array.
   * @param string $format
   *   Formatting string, like [1:4].
   *
   * @return array
   *   Resulting array.
   */
  public function arraySlice(array $data, $format = '') {
    if (empty($format)) {
      return $data;
    }
    $data = array_values($data);
    $format = str_replace(['[', ']'], '', $format);

    // Colon notation.
    if (strpos($format, ':') !== FALSE) {
      $count = count($data);
      [$start, $end] = array_map('trim', explode(':', $format));
      $start = (int) $start;
      $end = $end === '' ? $count : (int) $end;

      // Negative positions count from the end.
      $start = $start < 0 ? max(0, $count + $start) : $start;
      $end = $end < 0 ? $count + $end : $end;

      return array_slice($data, $start, max(0, $end - $start), TRUE);
    }

    // Simple notation.
    $res = [];
    $parts = explode(',', $format);
    foreach ($parts as $part) {
      $part = trim($part);
      if (strlen($part)) {
        $part = intval($part);
        if (isset($data[$part])) {
          $res[] = $data[$part];
        }
      }
    }

    return $res;
  }

  /**
   * Inserts a new item into an associative array after a specified key.
   *
   * @param array $array
   *   The original associative array.
   * @param string $after_key
   *   The key after which the new item should be inserted.
   * @param string $new_key
   *   The key for the new item.
   * @param mixed $new_value
   *   The value for the new item.
   *
   * @return bool
   *   True if item was inserted.
   */
  public function arrayInsertAfterKey(array &$array, string $after_key, string $new_key, $new_value): bool {
    $new_array = [];
    $is_inserted = FALSE;
    foreach ($array as $key => $value) {
      $new_array[$key] = $value;
      if ((string) $key === (string) $after_key) {

        // Don't allow overriding existing values here.
        if (isset($array[$new_key])) {
          $new_key = '_' . $new_key;
        }
        $new_array[$new_key] = $new_value;
        $is_inserted = TRUE;
      }
    }
    if ($is_inserted) {
      $array = $new_array;
    }

    return $is_inserted;
  }

}

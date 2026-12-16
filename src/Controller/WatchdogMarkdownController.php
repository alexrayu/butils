<?php

namespace Drupal\butils\Controller;

use Drupal\Component\Utility\Html;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\DependencyInjection\ClassResolverInterface;
use Drupal\Core\Logger\RfcLogLevel;
use Drupal\dblog\Controller\DbLogController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Exports a watchdog entry as a Markdown file.
 */
class WatchdogMarkdownController extends ControllerBase {

  public function __construct(
    protected Connection $database,
    protected DateFormatterInterface $dateFormatter,
    protected ClassResolverInterface $classResolver,
  ) {}

  /**
   * Downloads a watchdog entry.
   *
   * @param int $event_id
   *   Watchdog entry ID.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   Markdown file response.
   */
  public function download(int $event_id): Response {
    $entry = $this->database->select('watchdog', 'w')
      ->fields('w')
      ->condition('w.wid', $event_id)
      ->execute()
      ->fetchObject();
    if (!$entry) {
      throw new NotFoundHttpException();
    }

    // The header only accepts ASCII file names.
    $type = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($entry->type)), '-');
    $filename = implode('-', array_filter(['watchdog', $entry->wid, $type])) . '.md';
    return new Response($this->toMarkdown($entry), Response::HTTP_OK, [
      'Content-Type' => 'text/markdown; charset=UTF-8',
      'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $filename),
    ]);
  }

  /**
   * Converts a watchdog entry to Markdown.
   *
   * @param object $entry
   *   Watchdog table record.
   *
   * @return string
   *   Markdown text.
   */
  protected function toMarkdown(object $entry): string {
    // Every table column, so that columns added later are exported too.
    $fields = [];
    foreach (array_diff_key((array) $entry, ['message' => 1, 'variables' => 1]) as $column => $value) {
      $fields[] = $this->listItem($column, match ($column) {
        'uid' => $value . ' (' . $this->userName((int) $value) . ')',
        'severity' => $value . ' (' . (RfcLogLevel::getLevels()[$value] ?? 'unknown') . ')',
        'timestamp' => $value . ' (' . $this->dateFormatter->format($value, 'custom', 'c') . ')',
        default => (string) $value,
      });
    }

    // The backtrace gets its own section instead of repeating in the others.
    // Unrestricted like in core, loggers may store any stringable object.
    // phpcs:ignore DrupalPractice.FunctionCalls.InsecureUnserialize
    $variables = @unserialize($entry->variables);
    $backtrace = NULL;
    $placeholders = [];
    if (is_array($variables)) {
      $backtrace = $variables['@backtrace_string'] ?? NULL;
      unset($variables['@backtrace_string']);
      foreach ($variables as $name => $value) {
        $placeholders[] = $this->listItem($name, $this->toString($value));
      }
    }
    elseif ($variables !== NULL) {
      $placeholders[] = $this->listItem('corrupted data', $entry->variables);
    }

    $formatted = clone $entry;
    if ($backtrace !== NULL) {
      $formatted->message = str_replace('@backtrace_string', '[see Backtrace]', $entry->message);
    }
    $message = $this->classResolver->getInstanceFromDefinition(DbLogController::class)->formatMessage($formatted);

    $sections = [
      '# Watchdog entry ' . $entry->wid . ': ' . $entry->type,
      implode("\n", $fields),
      '## Message',
      $this->codeBlock(Html::decodeEntities(strip_tags(preg_replace('/<br\s*\/?>[\r\n]*/i', "\n", $message)))),
      '## Message template',
      $this->codeBlock($entry->message),
    ];
    if ($placeholders) {
      array_push($sections, '## Placeholders', implode("\n", $placeholders));
    }
    if ($backtrace !== NULL) {
      array_push($sections, '## Backtrace', $this->codeBlock($this->toString($backtrace)));
    }
    return implode("\n\n", $sections) . "\n";
  }

  /**
   * Gets the account name of a user.
   */
  protected function userName(int $uid): string {
    if (!$uid) {
      return 'anonymous';
    }
    return $this->entityTypeManager()->getStorage('user')->load($uid)?->getAccountName() ?? 'deleted user';
  }

  /**
   * Converts a placeholder value to a string.
   */
  protected function toString(mixed $value): string {
    return is_string($value) || $value instanceof \Stringable
      ? (string) $value
      : json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
  }

  /**
   * Formats a label and its value as a list item.
   */
  protected function listItem(string $label, string $value): string {
    if (trim($value) === '') {
      return "- $label: (empty)";
    }
    // Multiline values go into a code block that belongs to the item.
    if (strpbrk($value, "\r\n") !== FALSE) {
      return "- $label:\n\n" . preg_replace('/^/m', '  ', $this->codeBlock($value)) . "\n";
    }
    $fence = $this->fence($value, 1);
    // A backtick next to the delimiter has to be separated by a space.
    $pad = str_starts_with($value, '`') || str_ends_with($value, '`') ? ' ' : '';
    return "- $label: $fence$pad$value$pad$fence";
  }

  /**
   * Wraps text in a code block.
   */
  protected function codeBlock(string $text): string {
    // A lone carriage return is a line break in Markdown too.
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $fence = $this->fence($text, 3);
    return "$fence\n$text\n$fence";
  }

  /**
   * Gets a code delimiter longer than any backtick run in the text.
   */
  protected function fence(string $text, int $minimum): string {
    preg_match_all('/`+/', $text, $runs);
    return str_repeat('`', max([$minimum, ...array_map(fn(string $run) => strlen($run) + 1, $runs[0])]));
  }

}

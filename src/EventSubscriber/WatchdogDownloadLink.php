<?php

namespace Drupal\butils\EventSubscriber;

use Drupal\Core\Routing\RouteObjectInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Adds the Markdown download icon to the watchdog entry page.
 */
class WatchdogDownloadLink implements EventSubscriberInterface {

  use StringTranslationTrait;

  /**
   * Adds the icon above the entry details.
   *
   * @param \Symfony\Component\HttpKernel\Event\ViewEvent $event
   *   The event holding the render array of the page.
   */
  public function onView(ViewEvent $event): void {
    $attributes = $event->getRequest()->attributes;
    $build = $event->getControllerResult();
    if ($attributes->get(RouteObjectInterface::ROUTE_NAME) !== 'dblog.event' || !is_array($build)) {
      return;
    }

    $label = $this->t('Download as Markdown');
    $build['butils_watchdog_download'] = [
      '#type' => 'link',
      // Inline SVG, so that the icon follows the link color of any admin theme.
      '#title' => [
        '#type' => 'inline_template',
        '#template' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3v12m-5-5 5 5 5-5M4 20h16"/></svg><span class="visually-hidden">{{ label }}</span>',
        '#context' => ['label' => $label],
      ],
      '#url' => Url::fromRoute('butils.watchdog_markdown', [
        'event_id' => $attributes->get('event_id'),
      ]),
      '#attributes' => [
        'class' => ['butils-watchdog-download'],
        'title' => $label,
      ],
      '#attached' => ['library' => ['butils/watchdog_download']],
      '#weight' => -10,
    ];
    $event->setControllerResult($build);
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Before MainContentViewSubscriber turns the render array into a response.
    return [KernelEvents::VIEW => ['onView', 100]];
  }

}

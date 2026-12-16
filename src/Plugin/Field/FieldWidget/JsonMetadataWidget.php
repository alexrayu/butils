<?php

namespace Drupal\butils\Plugin\Field\FieldWidget;

use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines the 'json_metadata' field widget.
 */
#[FieldWidget(
  id: 'json_metadata',
  label: new TranslatableMarkup('JSON Metadata'),
  field_types: ['json_metadata'],
)]
class JsonMetadataWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state): array {

    $element['value'] = $element + [
      '#type' => 'textarea',
      '#default_value' => $items[0]->value ?? NULL,
    ];

    return $element;
  }

}

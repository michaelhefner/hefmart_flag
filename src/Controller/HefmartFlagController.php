<?php
namespace Drupal\hefmart_flag\Controller;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;

class HefmartFlagController extends ControllerBase {

public function main() {
    return [
      '#markup' => '<p>' . $this->t('Welcome to the Hefmart Feature Flags administration page. Use the link below to manage paragraph version flags.') . '</p>',
      '#attached' => [
        'library' => [
          'hefmart_flag/hefmart_flag_admin',
        ],
      ],
    ];
  }
  /**
   * Display a listing of the Hefmart Flag entities.
   *
   * @return array
   *   A render array for the listing page.
   */
  public function index() {
    $build = [];

    // Add intro text and link to manage paragraph versions.
    $build['intro'] = [
      '#markup' => '<p>' . $this->t('Manage feature flags for your Drupal installation.') . '</p>',
    ];

    $build['manage_link'] = [
      '#type' => 'link',
      '#title' => $this->t('Manage Paragraph Version Flags'),
      '#url' => Url::fromRoute('hefmart_flag.paragraph_versions'),
      '#attributes' => ['class' => ['button', 'button--primary']],
    ];

    // Display paragraph types and their version numbers.
    $header = [
      'type_id' => $this->t('Paragraph Type'),
      'label' => $this->t('Display Name'),
      'version' => $this->t('Version Number'),
      'operations' => $this->t('Operations'),
    ];

    $rows = [];
    
    // Get all paragraph types.
    try {
      $paragraph_types = \Drupal::entityTypeManager()
        ->getStorage('paragraphs_type')
        ->loadMultiple();

      $connection = \Drupal::database();

      foreach ($paragraph_types as $type_id => $paragraph_type) {
        // Get the version for this type.
        $version = $connection->query(
          'SELECT version FROM {hefmart_paragraph_version_flags} WHERE paragraph_type = :type',
          [':type' => $type_id]
        )->fetchField();

        $version = $version ? (int) $version : 1;

        $rows[] = [
          'type_id' => $type_id,
          'label' => $paragraph_type->label(),
          'version' => $version,
          'operations' => [
            'data' => [
              '#type' => 'link',
              '#title' => $this->t('Edit Version'),
              '#url' => Url::fromRoute('hefmart_flag.paragraph_versions', ['paragraph_type' => $type_id]),
            ],
          ],
        ];
      }
    }
    catch (\Exception $e) {
      $build['error'] = [
        '#markup' => '<p class="error">' . $this->t('Error loading paragraph types: @message', ['@message' => $e->getMessage()]) . '</p>',
      ];
    }

    $build['paragraph_versions'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#empty' => $this->t('No paragraph types found.'),
      '#caption' => $this->t('Paragraph Type Version Flags'),
    ];

    return $build;
  }

}
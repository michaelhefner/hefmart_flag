<?php
namespace Drupal\hefmart_flag\Controller;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\hefmart_flag\Service\FeatureToggleService;
use Symfony\Component\DependencyInjection\ContainerInterface;

class HefmartFlagController extends ControllerBase {

  /**
   * The feature toggle service.
   *
   * @var \Drupal\hefmart_flag\Service\FeatureToggleService
   */
  protected $featureToggleService;

  /**
   * HefmartFlagController constructor.
   *
   * @param \Drupal\hefmart_flag\Service\FeatureToggleService $featureToggleService
   *   The feature toggle service.
   */
  public function __construct(FeatureToggleService $featureToggleService) {
    $this->featureToggleService = $featureToggleService;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('hefmart_flag.feature_toggle_service')
    );
  }

public function main() {
    return [
      '#markup' => '<p>' . $this->t('Welcome to the Hefmart Feature Flags administration page. Use the links below to manage paragraph version flags and feature toggles.') . '</p>',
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

    // Add links to main sections
    $build['action_links'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['admin-action-links']],
    ];

    $build['action_links']['paragraph_versions'] = [
      '#type' => 'link',
      '#title' => $this->t('Manage Paragraph Version Flags'),
      '#url' => Url::fromRoute('hefmart_flag.paragraph_versions'),
      '#attributes' => ['class' => ['button', 'button--primary']],
    ];

    $build['action_links']['feature_toggles'] = [
      '#type' => 'link',
      '#title' => $this->t('Manage Feature Toggles'),
      '#url' => Url::fromRoute('hefmart_flag.feature_toggles'),
      '#attributes' => ['class' => ['button', 'button--primary']],
    ];

    // Display paragraph types and their active versions.
    $header = [
      'type_id' => $this->t('Paragraph Type'),
      'label' => $this->t('Display Name'),
      'version' => $this->t('Active Version'),
      'operations' => $this->t('Operations'),
    ];

    $rows = [];
    
    // Get all paragraph types.
    try {
      $paragraph_types = \Drupal::entityTypeManager()
        ->getStorage('paragraphs_type')
        ->loadMultiple();

      $connection = \Drupal::database();
      $version_service = \Drupal::service('hefmart_flag.paragraph_version_service');

      foreach ($paragraph_types as $type_id => $paragraph_type) {
        // Determine which version is active
        $active_version = 'Released'; // default
        
        if ($version_service->isBetaActive($type_id)) {
          $active_version = 'Beta';
        } elseif ($version_service->isPreviousVersionActive($type_id)) {
          $active_version = 'Previous Version';
        } elseif ($version_service->isReleaseActive($type_id)) {
          $active_version = 'Released';
        }

        $rows[] = [
          'type_id' => $type_id,
          'label' => $paragraph_type->label(),
          'version' => $active_version,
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

  /**
   * Display a listing of feature toggles.
   *
   * @return array
   *   A render array for the feature toggles listing page.
   */
  public function featureToggles() {
    $build = [];

    $featureToggleService = \Drupal::service('hefmart_flag.feature_toggle_service');

    $build['intro'] = [
      '#markup' => '<p>' . $this->t('Manage feature toggles for your Drupal installation. Feature toggles allow you to enable or disable features without code changes.') . '</p>',
    ];

    $build['create_link'] = [
      '#type' => 'link',
      '#title' => $this->t('+ Create New Feature Toggle'),
      '#url' => Url::fromRoute('hefmart_flag.feature_toggles.create'),
      '#attributes' => ['class' => ['button', 'button--primary']],
    ];

    // Get all feature toggles
    try {
      $toggles = $featureToggleService->getAllToggles();

      $header = [
        'title' => $this->t('Title'),
        'toggle_key' => $this->t('Machine Name'),
        'description' => $this->t('Description'),
        'paragraph_types' => $this->t('Paragraph Types'),
        'state' => $this->t('Status'),
        'created' => $this->t('Created'),
        'operations' => $this->t('Operations'),
      ];

      $rows = [];

      foreach ($toggles as $toggle) {
        $state_text = $toggle['state'] ? $this->t('On') : $this->t('Off');
        $state_class = $toggle['state'] ? 'toggle-on' : 'toggle-off';
        $created = \Drupal::service('date.formatter')->format($toggle['created'], 'short');

        // Get associated paragraph types.
        $paragraph_types = $this->featureToggleService->getParagraphTypes($toggle['id']);
        $paragraph_types_display = !empty($paragraph_types) ? implode(', ', $paragraph_types) : $this->t('(Global)');

        $operations = [];
        $operations['edit'] = [
          'title' => $this->t('Edit'),
          'url' => Url::fromRoute('hefmart_flag.feature_toggles.edit', ['toggle_id' => $toggle['id']]),
        ];
        $operations['toggle'] = [
          'title' => $toggle['state'] ? $this->t('Disable') : $this->t('Enable'),
          'url' => Url::fromRoute('hefmart_flag.feature_toggles.toggle_state', ['toggle_id' => $toggle['id']]),
        ];
        $operations['delete'] = [
          'title' => $this->t('Delete'),
          'url' => Url::fromRoute('hefmart_flag.feature_toggles.delete', ['toggle_id' => $toggle['id']]),
        ];

        $rows[] = [
          'title' => $toggle['title'],
          'toggle_key' => $toggle['toggle_key'],
          'description' => substr($toggle['description'], 0, 100) . (strlen($toggle['description']) > 100 ? '...' : ''),
          'paragraph_types' => $paragraph_types_display,
          'state' => [
            'data' => [
              '#markup' => '<span class="' . $state_class . '">' . $state_text . '</span>',
            ],
          ],
          'created' => $created,
          'operations' => [
            'data' => [
              '#type' => 'operations',
              '#links' => $operations,
            ],
          ],
        ];
      }

      if (empty($rows)) {
        $build['no_toggles'] = [
          '#markup' => '<p>' . $this->t('No feature toggles have been created yet. ') . $this->t('Create one now.') . '</p>',
        ];
      } else {
        $build['toggles'] = [
          '#type' => 'table',
          '#header' => $header,
          '#rows' => $rows,
          '#empty' => $this->t('No feature toggles found.'),
          '#caption' => $this->t('Feature Toggles'),
        ];
      }
    }
    catch (\Exception $e) {
      $build['error'] = [
        '#markup' => '<p class="error">' . $this->t('Error loading feature toggles: @message', ['@message' => $e->getMessage()]) . '</p>',
      ];
    }

    return $build;
  }

  /**
   * Toggle the state of a feature toggle.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   A redirect response.
   */
  public function toggleFeatureState() {
    $route_match = \Drupal::routeMatch();
    $toggle_id = $route_match->getParameter('toggle_id');

    $featureToggleService = \Drupal::service('hefmart_flag.feature_toggle_service');
    $toggle = $featureToggleService->getToggle($toggle_id);

    if (!$toggle) {
      $this->messenger()->addError($this->t('Feature toggle not found.'));
      return $this->redirect('hefmart_flag.feature_toggles');
    }

    $new_state = $featureToggleService->toggleState($toggle_id);

    if ($new_state !== FALSE) {
      $state_text = $new_state ? $this->t('enabled') : $this->t('disabled');
      $this->messenger()->addMessage(
        $this->t('Feature toggle "@title" has been @state.', [
          '@title' => $toggle['title'],
          '@state' => $state_text,
        ])
      );
    } else {
      $this->messenger()->addError($this->t('Failed to toggle feature state.'));
    }

    return $this->redirect('hefmart_flag.feature_toggles');
  }

}

<?php

namespace Drupal\hefmart_flag\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\hefmart_flag\Service\FeatureToggleService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form to create/edit feature toggles.
 */
class FeatureToggleForm extends FormBase {

  /**
   * The feature toggle service.
   *
   * @var \Drupal\hefmart_flag\Service\FeatureToggleService
   */
  protected $featureToggleService;

  /**
   * FeatureToggleForm constructor.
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

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'hefmart_flag_feature_toggle_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $route_match = \Drupal::routeMatch();
    $toggle_id = $route_match->getParameter('toggle_id');

    $toggle = NULL;
    $is_edit = FALSE;

    if ($toggle_id) {
      $toggle = $this->featureToggleService->getToggle($toggle_id);
      if (!$toggle) {
        $this->messenger()->addError($this->t('Feature toggle not found.'));
        return [];
      }
      $is_edit = TRUE;
      $form['#title'] = $this->t('Edit Feature Toggle: @title', ['@title' => $toggle['title']]);
    } else {
      $form['#title'] = $this->t('Create New Feature Toggle');
    }

    $form['toggle_key'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Toggle Key (Identifier)'),
      '#description' => $this->t('A unique alphanumeric identifier for this toggle. Auto-generated and cannot be changed after creation.'),
      '#required' => TRUE,
      '#maxlength' => 255,
      '#default_value' => $toggle ? $toggle['toggle_key'] : $this->generateToggleKey(),
      '#disabled' => TRUE,
    ];

    $form['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Title'),
      '#description' => $this->t('A human-readable name for this feature toggle.'),
      '#required' => TRUE,
      '#maxlength' => 255,
      '#default_value' => $toggle ? $toggle['title'] : '',
    ];

    $form['description'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Description'),
      '#description' => $this->t('Describe what this feature toggle controls.'),
      '#default_value' => $toggle ? $toggle['description'] : '',
      '#rows' => 4,
    ];

    $form['state'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable this feature toggle'),
      '#description' => $this->t('Check this box to turn the feature on, uncheck to turn it off.'),
      '#default_value' => $toggle ? $toggle['state'] : 0,
    ];

    // Get all available paragraph types.
    $paragraph_types = [];
    try {
      $paragraph_storage = \Drupal::entityTypeManager()->getStorage('paragraphs_type');
      $types = $paragraph_storage->loadMultiple();
      foreach ($types as $type) {
        $paragraph_types[$type->id()] = $type->label();
      }
    } catch (\Exception $e) {
      // Paragraphs module may not be installed.
      \Drupal::logger('hefmart_flag')->warning('Could not load paragraph types: @message', ['@message' => $e->getMessage()]);
    }

    // Get currently selected paragraph types if editing.
    $selected_types = [];
    if ($toggle_id) {
      $selected_types = $this->featureToggleService->getParagraphTypes($toggle_id);
    }

    $form['paragraph_types'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Associated Paragraph Types'),
      '#description' => $this->t('Select which paragraph types this feature toggle applies to. Leave empty to apply globally.'),
      '#options' => $paragraph_types,
      '#default_value' => $selected_types,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $is_edit ? $this->t('Update Feature Toggle') : $this->t('Create Feature Toggle'),
      '#button_type' => 'primary',
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => \Drupal\Core\Url::fromRoute('hefmart_flag.feature_toggles'),
    ];

    if ($is_edit) {
      $form['actions']['delete'] = [
        '#type' => 'link',
        '#title' => $this->t('Delete'),
        '#url' => \Drupal\Core\Url::fromRoute('hefmart_flag.feature_toggles.delete', ['toggle_id' => $toggle_id]),
        '#attributes' => [
          'class' => ['button', 'button--danger'],
        ],
      ];
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $route_match = \Drupal::routeMatch();
    $toggle_id = $route_match->getParameter('toggle_id');

    $toggle_key = $form_state->getValue('toggle_key');
    $title = $form_state->getValue('title');
    $description = $form_state->getValue('description');
    $state = $form_state->getValue('state') ? 1 : 0;
    $paragraph_types = array_filter($form_state->getValue('paragraph_types'));

    try {
      if ($toggle_id) {
        // Update existing toggle
        $success = $this->featureToggleService->updateToggle($toggle_id, [
          'title' => $title,
          'description' => $description,
          'state' => $state,
        ]);

        if ($success) {
          // Update paragraph type associations.
          $this->featureToggleService->setParagraphTypes($toggle_id, array_values($paragraph_types));

          $this->messenger()->addMessage(
            $this->t('Feature toggle "@title" has been updated.', ['@title' => $title])
          );
        } else {
          $this->messenger()->addError($this->t('Failed to update feature toggle.'));
        }
      } else {
        // Create new toggle
        $id = $this->featureToggleService->createToggle(
          $toggle_key,
          $title,
          $description,
          $state
        );

        if ($id) {
          // Add paragraph type associations.
          $this->featureToggleService->setParagraphTypes($id, array_values($paragraph_types));

          $this->messenger()->addMessage(
            $this->t('Feature toggle "@title" has been created.', ['@title' => $title])
          );
        } else {
          $this->messenger()->addError(
            $this->t('Failed to create feature toggle. The toggle key "@key" may already exist.', ['@key' => $toggle_key])
          );
          $form_state->setRebuild(TRUE);
          return;
        }
      }

      $form_state->setRedirect('hefmart_flag.feature_toggles');
    } catch (\Exception $e) {
      $this->messenger()->addError(
        $this->t('An error occurred: @message', ['@message' => $e->getMessage()])
      );
    }
  }

  /**
   * Generate a unique 12-digit alphanumeric toggle key.
   *
   * @return string
   *   A 12-character alphanumeric string.
   */
  private function generateToggleKey() {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyz';
    $length = 12;
    $key = '';
    
    for ($i = 0; $i < $length; $i++) {
      $key .= $characters[mt_rand(0, strlen($characters) - 1)];
    }
    
    return $key;
  }

}


<?php

namespace Drupal\hefmart_flag\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\hefmart_flag\Service\ParagraphVersionService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form to manage paragraph type version flags.
 */
class ParagraphVersionForm extends FormBase {

  /**
   * The paragraph version service.
   *
   * @var \Drupal\hefmart_flag\Service\ParagraphVersionService
   */
  protected $paragraphVersionService;

  /**
   * ParagraphVersionForm constructor.
   *
   * @param \Drupal\hefmart_flag\Service\ParagraphVersionService $paragraphVersionService
   *   The paragraph version service.
   */
  public function __construct(ParagraphVersionService $paragraphVersionService) {
    $this->paragraphVersionService = $paragraphVersionService;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('hefmart_flag.paragraph_version_service')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'hefmart_flag_paragraph_version_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    // Get paragraph_type from route parameters if available
    $route_match = \Drupal::routeMatch();
    $paragraph_type = $route_match->getParameter('paragraph_type');

    $form['#title'] = $this->t('Manage Paragraph Version Flags');
    $form['#description'] = $this->t('Set version numbers for each paragraph type. These versions can be used to control feature flags globally.');

    $paragraph_versions = $this->paragraphVersionService->getAllParagraphVersions();

    if (empty($paragraph_versions)) {
      $form['no_types'] = [
        '#markup' => '<p>' . $this->t('No paragraph types found.') . '</p>',
      ];
      return $form;
    }

    // If a specific paragraph type is requested, filter to that type only
    if ($paragraph_type && isset($paragraph_versions[$paragraph_type])) {
      $paragraph_versions = [$paragraph_type => $paragraph_versions[$paragraph_type]];
      $form['#title'] = $this->t('Edit Paragraph Version: @label', ['@label' => $paragraph_versions[$paragraph_type]['label']]);
      $form['#description'] = '';
      // Store the paragraph_type for use in submit handler
      $form_state->set('paragraph_type', $paragraph_type);
    }

    if (!$paragraph_type) {
      $form['intro'] = [
        '#markup' => '<p>' . $this->t('Set a version number for each paragraph type. The version number starts at 1 and can be incremented to control feature releases.') . '</p>',
      ];
    }

    $form['versions'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Paragraph Type Versions'),
      '#collapsible' => FALSE,
      '#tree' => TRUE,
    ];

    foreach ($paragraph_versions as $type_id => $data) {
      $form['versions'][$type_id] = [
        '#type' => 'number',
        '#title' => $data['label'] . ' (' . $type_id . ')',
        '#default_value' => $data['version'],
        '#min' => 1,
        '#step' => 1,
        '#required' => TRUE,
        '#description' => $this->t('Current version for this paragraph type'),
      ];
    }

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save Version Numbers'),
      '#button_type' => 'primary',
    ];

    // Only show reset all button if viewing all paragraph types (not filtered)
    if (!$paragraph_type) {
      $form['actions']['reset_all'] = [
        '#type' => 'submit',
        '#value' => $this->t('Reset All to Version 1'),
        '#submit' => ['::submitResetAll'],
      ];
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $versions = $form_state->getValue('versions');
    $paragraph_type = $form_state->get('paragraph_type');

    if ($versions && is_array($versions)) {
      foreach ($versions as $type_id => $version) {
        $this->paragraphVersionService->setVersion($type_id, (int) $version);
      }

      if ($paragraph_type) {
        $this->messenger()->addMessage(
          $this->t('Paragraph version for @label has been saved.', ['@label' => $form['versions'][$paragraph_type]['#title']])
        );
        // Redirect back to dashboard when editing a single paragraph type
        $form_state->setRedirect('hefmart_flag.admin');
      } else {
        $this->messenger()->addMessage(
          $this->t('Paragraph version numbers have been saved.')
        );
        $form_state->setRebuild(TRUE);
      }
    }
  }

  /**
   * Reset all version numbers to 1.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   */
  public function submitResetAll(array &$form, FormStateInterface $form_state) {
    $this->paragraphVersionService->resetAllVersions();
    $this->messenger()->addMessage(
      $this->t('All paragraph version numbers have been reset to 1.')
    );
    $form_state->setRebuild(TRUE);
  }

}

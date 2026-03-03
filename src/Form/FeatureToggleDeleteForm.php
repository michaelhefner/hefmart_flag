<?php

namespace Drupal\hefmart_flag\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\hefmart_flag\Service\FeatureToggleService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form to confirm deletion of a feature toggle.
 */
class FeatureToggleDeleteForm extends ConfirmFormBase {

  /**
   * The feature toggle service.
   *
   * @var \Drupal\hefmart_flag\Service\FeatureToggleService
   */
  protected $featureToggleService;

  /**
   * The toggle ID.
   *
   * @var int
   */
  protected $toggleId;

  /**
   * FeatureToggleDeleteForm constructor.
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
    return 'hefmart_flag_feature_toggle_delete_form';
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    $route_match = \Drupal::routeMatch();
    $this->toggleId = $route_match->getParameter('toggle_id');
    $toggle = $this->featureToggleService->getToggle($this->toggleId);

    if ($toggle) {
      return $this->t('Are you sure you want to delete the feature toggle "@title"?', ['@title' => $toggle['title']]);
    }

    return $this->t('Are you sure you want to delete this feature toggle?');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return new Url('hefmart_flag.feature_toggles');
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $route_match = \Drupal::routeMatch();
    $toggle_id = $route_match->getParameter('toggle_id');
    $toggle = $this->featureToggleService->getToggle($toggle_id);

    if ($toggle && $this->featureToggleService->deleteToggle($toggle_id)) {
      $this->messenger()->addMessage(
        $this->t('Feature toggle "@title" has been deleted.', ['@title' => $toggle['title']])
      );
    } else {
      $this->messenger()->addError($this->t('Failed to delete feature toggle.'));
    }

    $form_state->setRedirect('hefmart_flag.feature_toggles');
  }

}

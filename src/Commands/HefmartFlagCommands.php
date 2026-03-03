<?php

namespace Drupal\hefmart_flag\Commands;

use Drush\Commands\DrushCommands;
use Drupal\hefmart_flag\Service\ParagraphVersionService;
use Drupal\hefmart_flag\Service\FeatureToggleService;

/**
 * Drush commands for Hefmart Flag module.
 */
class HefmartFlagCommands extends DrushCommands {

  /**
   * The paragraph version service.
   *
   * @var \Drupal\hefmart_flag\Service\ParagraphVersionService
   */
  protected $paragraphVersionService;

  /**
   * The feature toggle service.
   *
   * @var \Drupal\hefmart_flag\Service\FeatureToggleService
   */
  protected $featureToggleService;

  /**
   * HefmartFlagCommands constructor.
   *
   * @param \Drupal\hefmart_flag\Service\ParagraphVersionService $paragraphVersionService
   *   The paragraph version service.
   * @param \Drupal\hefmart_flag\Service\FeatureToggleService $featureToggleService
   *   The feature toggle service.
   */
  public function __construct(
    ParagraphVersionService $paragraphVersionService,
    FeatureToggleService $featureToggleService
  ) {
    parent::__construct();
    $this->paragraphVersionService = $paragraphVersionService;
    $this->featureToggleService = $featureToggleService;
  }

  /**
   * Initialize all paragraph types with version flags.
   *
   * @command hefmart_flag:init
   * @description Initialize all paragraph types with version 1
   */
  public function initParagraphVersions() {
    try {
      $paragraph_types = \Drupal::entityTypeManager()
        ->getStorage('paragraphs_type')
        ->loadMultiple();

      if (empty($paragraph_types)) {
        $this->logger()->info('No paragraph types found to initialize.');
        return;
      }

      $count = 0;
      foreach ($paragraph_types as $paragraph_type) {
        $this->paragraphVersionService->setVersion($paragraph_type->id(), 1);
        $count++;
      }

      $this->logger()->success(dt('Initialized @count paragraph type(s) with version 1.', ['@count' => $count]));
    }
    catch (\Exception $e) {
      $this->logger()->error(dt('Error initializing paragraph types: @error', ['@error' => $e->getMessage()]));
    }
  }

  /**
   * Get version information for all paragraph types.
   *
   * @command hefmart_flag:list
   * @description List all paragraph types and their versions
   */
  public function listParagraphVersions() {
    try {
      $versions = $this->paragraphVersionService->getAllParagraphVersions();

      if (empty($versions)) {
        $this->logger()->info('No paragraph types found.');
        return;
      }

      $rows = [];
      foreach ($versions as $data) {
        $rows[] = [
          'type_id' => $data['type_id'],
          'label' => $data['label'],
          'version' => $data['version'],
        ];
      }

      $this->io()->table(['Type ID', 'Label', 'Version'], $rows);
    }
    catch (\Exception $e) {
      $this->logger()->error(dt('Error listing paragraph types: @error', ['@error' => $e->getMessage()]));
    }
  }

  /**
   * List all feature toggles.
   *
   * @command hefmart_flag:toggle-list
   * @description List all feature toggles and their states
   */
  public function listFeatureToggles() {
    try {
      $toggles = $this->featureToggleService->getAllToggles();

      if (empty($toggles)) {
        $this->logger()->info('No feature toggles found.');
        return;
      }

      $rows = [];
      foreach ($toggles as $toggle) {
        $state = $toggle['state'] ? 'On' : 'Off';
        $rows[] = [
          'id' => $toggle['id'],
          'toggle_key' => $toggle['toggle_key'],
          'title' => $toggle['title'],
          'state' => $state,
        ];
      }

      $this->io()->table(['ID', 'Toggle Key', 'Title', 'State'], $rows);
    }
    catch (\Exception $e) {
      $this->logger()->error(dt('Error listing feature toggles: @error', ['@error' => $e->getMessage()]));
    }
  }

  /**
   * Create a new feature toggle.
   *
   * @command hefmart_flag:toggle-create
   * @description Create a new feature toggle
   *
   * @argument toggle_key
   *   The machine name (key) for the toggle
   * @argument title
   *   The human-readable title for the toggle
   *
   * @option description
   *   Description of what the feature toggle controls
   * @option state
   *   Initial state: 1 for on, 0 for off (default: 0)
   *
   * @usage hefmart_flag:toggle-create feature_a "Feature A" --description="This is feature A" --state=1
   */
  public function createFeatureToggle($toggle_key, $title, $options = ['description' => '', 'state' => 0]) {
    try {
      $description = $options['description'];
      $state = (int) $options['state'];

      $id = $this->featureToggleService->createToggle($toggle_key, $title, $description, $state);

      if ($id) {
        $this->logger()->success(dt('Feature toggle "@title" (key: @key) has been created.', [
          '@title' => $title,
          '@key' => $toggle_key,
        ]));
      } else {
        $this->logger()->error(dt('Failed to create feature toggle. The toggle key "@key" may already exist.', [
          '@key' => $toggle_key,
        ]));
      }
    }
    catch (\Exception $e) {
      $this->logger()->error(dt('Error creating feature toggle: @error', ['@error' => $e->getMessage()]));
    }
  }

  /**
   * Toggle the state of a feature toggle.
   *
   * @command hefmart_flag:toggle-state
   * @description Toggle the state of a feature toggle (on/off)
   *
   * @argument toggle_id
   *   The ID of the feature toggle
   *
   * @usage hefmart_flag:toggle-state 1
   */
  public function toggleFeatureState($toggle_id) {
    try {
      $toggle = $this->featureToggleService->getToggle($toggle_id);

      if (!$toggle) {
        $this->logger()->error(dt('Feature toggle with ID @id not found.', ['@id' => $toggle_id]));
        return;
      }

      $new_state = $this->featureToggleService->toggleState($toggle_id);

      if ($new_state !== FALSE) {
        $state_text = $new_state ? 'enabled' : 'disabled';
        $this->logger()->success(dt('Feature toggle "@title" has been @state.', [
          '@title' => $toggle['title'],
          '@state' => $state_text,
        ]));
      } else {
        $this->logger()->error(dt('Failed to toggle feature state.'));
      }
    }
    catch (\Exception $e) {
      $this->logger()->error(dt('Error toggling feature state: @error', ['@error' => $e->getMessage()]));
    }
  }

  /**
   * Enable a feature toggle.
   *
   * @command hefmart_flag:toggle-enable
   * @description Enable a feature toggle
   *
   * @argument toggle_id
   *   The ID of the feature toggle
   *
   * @usage hefmart_flag:toggle-enable 1
   */
  public function enableFeatureToggle($toggle_id) {
    try {
      $toggle = $this->featureToggleService->getToggle($toggle_id);

      if (!$toggle) {
        $this->logger()->error(dt('Feature toggle with ID @id not found.', ['@id' => $toggle_id]));
        return;
      }

      $success = $this->featureToggleService->enable($toggle_id);

      if ($success) {
        $this->logger()->success(dt('Feature toggle "@title" has been enabled.', [
          '@title' => $toggle['title'],
        ]));
      } else {
        $this->logger()->error(dt('Failed to enable feature toggle.'));
      }
    }
    catch (\Exception $e) {
      $this->logger()->error(dt('Error enabling feature toggle: @error', ['@error' => $e->getMessage()]));
    }
  }

  /**
   * Disable a feature toggle.
   *
   * @command hefmart_flag:toggle-disable
   * @description Disable a feature toggle
   *
   * @argument toggle_id
   *   The ID of the feature toggle
   *
   * @usage hefmart_flag:toggle-disable 1
   */
  public function disableFeatureToggle($toggle_id) {
    try {
      $toggle = $this->featureToggleService->getToggle($toggle_id);

      if (!$toggle) {
        $this->logger()->error(dt('Feature toggle with ID @id not found.', ['@id' => $toggle_id]));
        return;
      }

      $success = $this->featureToggleService->disable($toggle_id);

      if ($success) {
        $this->logger()->success(dt('Feature toggle "@title" has been disabled.', [
          '@title' => $toggle['title'],
        ]));
      } else {
        $this->logger()->error(dt('Failed to disable feature toggle.'));
      }
    }
    catch (\Exception $e) {
      $this->logger()->error(dt('Error disabling feature toggle: @error', ['@error' => $e->getMessage()]));
    }
  }

  /**
   * Delete a feature toggle.
   *
   * @command hefmart_flag:toggle-delete
   * @description Delete a feature toggle
   *
   * @argument toggle_id
   *   The ID of the feature toggle
   *
   * @usage hefmart_flag:toggle-delete 1
   */
  public function deleteFeatureToggle($toggle_id) {
    try {
      $toggle = $this->featureToggleService->getToggle($toggle_id);

      if (!$toggle) {
        $this->logger()->error(dt('Feature toggle with ID @id not found.', ['@id' => $toggle_id]));
        return;
      }

      $success = $this->featureToggleService->deleteToggle($toggle_id);

      if ($success) {
        $this->logger()->success(dt('Feature toggle "@title" has been deleted.', [
          '@title' => $toggle['title'],
        ]));
      } else {
        $this->logger()->error(dt('Failed to delete feature toggle.'));
      }
    }
    catch (\Exception $e) {
      $this->logger()->error(dt('Error deleting feature toggle: @error', ['@error' => $e->getMessage()]));
    }
  }

}

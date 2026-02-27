<?php

namespace Drupal\hefmart_flag\Commands;

use Drush\Commands\DrushCommands;
use Drupal\hefmart_flag\Service\ParagraphVersionService;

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
   * HefmartFlagCommands constructor.
   *
   * @param \Drupal\hefmart_flag\Service\ParagraphVersionService $paragraphVersionService
   *   The paragraph version service.
   */
  public function __construct(ParagraphVersionService $paragraphVersionService) {
    parent::__construct();
    $this->paragraphVersionService = $paragraphVersionService;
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

}

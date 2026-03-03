<?php

namespace Drupal\hefmart_flag\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Service to manage version numbers for paragraph types.
 */
class ParagraphVersionService {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $connection;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * ParagraphVersionService constructor.
   *
   * @param \Drupal\Core\Database\Connection $connection
   *   The database connection.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   */
  public function __construct(
    Connection $connection,
    EntityTypeManagerInterface $entityTypeManager
  ) {
    $this->connection = $connection;
    $this->entityTypeManager = $entityTypeManager;
  }

  /**
   * Get all paragraph types with their toggle states.
   *
   * @return array
   *   An associative array with paragraph type IDs as keys and toggle data as values.
   */
  public function getAllParagraphVersions() {
    $paragraph_types = $this->entityTypeManager
      ->getStorage('paragraphs_type')
      ->loadMultiple();

    $versions = [];

    foreach ($paragraph_types as $type_id => $paragraph_type) {
      $beta_active = $this->isBetaActive($type_id);
      $release_active = $this->isReleaseActive($type_id);
      $previous_active = $this->isPreviousVersionActive($type_id);

      // Determine which toggle is currently active
      $active_toggle = 'release'; // default
      if ($beta_active) {
        $active_toggle = 'beta';
      } elseif ($previous_active) {
        $active_toggle = 'previous';
      }

      $versions[$type_id] = [
        'type_id' => $type_id,
        'label' => $paragraph_type->label(),
        'active_toggle' => $active_toggle,
        'beta_toggle' => $beta_active,
        'release_toggle' => $release_active,
        'previous_version_toggle' => $previous_active,
      ];
    }

    return $versions;
  }

  /**
   * Get the version number for a specific paragraph type.
   *
   * @param string $paragraph_type
   *   The machine name of the paragraph type.
   *
   * @return int
   *   The version number, or 1 if not found.
   */
  public function getVersion($paragraph_type) {
    $result = $this->connection->query(
      'SELECT version FROM {hefmart_paragraph_version_flags} WHERE paragraph_type = :type',
      [':type' => $paragraph_type]
    )->fetchField();

    return $result !== FALSE ? (int) $result : 1;
  }

  /**
   * Get the beta version number for a specific paragraph type.
   *
   * @param string $paragraph_type
   *   The machine name of the paragraph type.
   *
   * @return int
   *   The beta version number, or 1 if not found.
   */
  public function getBetaVersion($paragraph_type) {
    $result = $this->connection->query(
      'SELECT beta_version FROM {hefmart_paragraph_version_flags} WHERE paragraph_type = :type',
      [':type' => $paragraph_type]
    )->fetchField();

    return $result !== FALSE ? (int) $result : 1;
  }

  /**
   * Get the release version number for a specific paragraph type.
   *
   * @param string $paragraph_type
   *   The machine name of the paragraph type.
   *
   * @return int
   *   The release version number, or 1 if not found.
   */
  public function getReleaseVersion($paragraph_type) {
    $result = $this->connection->query(
      'SELECT release_version FROM {hefmart_paragraph_version_flags} WHERE paragraph_type = :type',
      [':type' => $paragraph_type]
    )->fetchField();

    return $result !== FALSE ? (int) $result : 1;
  }

  /**
   * Check if beta toggle is active for a paragraph type.
   *
   * @param string $paragraph_type
   *   The machine name of the paragraph type.
   *
   * @return bool
   *   TRUE if beta toggle is active, FALSE otherwise.
   */
  public function isBetaActive($paragraph_type) {
    $result = $this->connection->query(
      'SELECT beta_toggle FROM {hefmart_paragraph_version_flags} WHERE paragraph_type = :type',
      [':type' => $paragraph_type]
    )->fetchField();

    return (bool) $result;
  }

  /**
   * Check if release toggle is active for a paragraph type.
   *
   * @param string $paragraph_type
   *   The machine name of the paragraph type.
   *
   * @return bool
   *   TRUE if release toggle is active, FALSE otherwise.
   */
  public function isReleaseActive($paragraph_type) {
    $result = $this->connection->query(
      'SELECT release_toggle FROM {hefmart_paragraph_version_flags} WHERE paragraph_type = :type',
      [':type' => $paragraph_type]
    )->fetchField();

    return $result !== FALSE ? (bool) $result : TRUE;
  }

  /**
   * Check if previous version toggle is active for a paragraph type.
   *
   * @param string $paragraph_type
   *   The machine name of the paragraph type.
   *
   * @return bool
   *   TRUE if previous version toggle is active, FALSE otherwise.
   */
  public function isPreviousVersionActive($paragraph_type) {
    $result = $this->connection->query(
      'SELECT previous_version_toggle FROM {hefmart_paragraph_version_flags} WHERE paragraph_type = :type',
      [':type' => $paragraph_type]
    )->fetchField();

    return (bool) $result;
  }

  /**
   * Set which version toggle is active (ensures only one is active at a time).
   *
   * @param string $paragraph_type
   *   The machine name of the paragraph type.
   * @param string $active_toggle
   *   Which toggle to activate: 'beta', 'release', or 'previous'.
   *
   * @return bool
   *   TRUE on success, FALSE otherwise.
   */
  public function setActiveToggle($paragraph_type, $active_toggle) {
    // Validate the toggle value
    $valid_toggles = ['beta', 'release', 'previous'];
    if (!in_array($active_toggle, $valid_toggles)) {
      return FALSE;
    }

    // Check if the paragraph type exists
    $exists = $this->connection->query(
      'SELECT id FROM {hefmart_paragraph_version_flags} WHERE paragraph_type = :type',
      [':type' => $paragraph_type]
    )->fetchField();

    $now = \Drupal::time()->getRequestTime();

    // Set all toggles to 0 first
    $fields = [
      'beta_toggle' => 0,
      'release_toggle' => 0,
      'previous_version_toggle' => 0,
      'updated' => $now,
    ];

    // Set the active one to 1
    $fields[$active_toggle . '_toggle'] = 1;

    if ($exists) {
      // Update existing record
      return (bool) $this->connection->update('hefmart_paragraph_version_flags')
        ->fields($fields)
        ->condition('paragraph_type', $paragraph_type)
        ->execute();
    }
    else {
      // Insert new record
      $fields['paragraph_type'] = $paragraph_type;
      $fields['created'] = $now;
      return (bool) $this->connection->insert('hefmart_paragraph_version_flags')
        ->fields($fields)
        ->execute();
    }
  }

  /**
   * Set the version number for a paragraph type.
   *
   * @param string $paragraph_type
   *   The machine name of the paragraph type.
   * @param int $version
   *   The new version number.
   *
   * @return bool
   *   TRUE on success, FALSE otherwise.
   */
  public function setVersion($paragraph_type, $version) {
    // Check if the paragraph type exists.
    $exists = $this->connection->query(
      'SELECT id FROM {hefmart_paragraph_version_flags} WHERE paragraph_type = :type',
      [':type' => $paragraph_type]
    )->fetchField();

    $version = max(1, (int) $version);
    $now = \Drupal::time()->getRequestTime();

    if ($exists) {
      // Update existing record.
      return (bool) $this->connection->update('hefmart_paragraph_version_flags')
        ->fields([
          'version' => $version,
          'updated' => $now,
        ])
        ->condition('paragraph_type', $paragraph_type)
        ->execute();
    }
    else {
      // Insert new record.
      return (bool) $this->connection->insert('hefmart_paragraph_version_flags')
        ->fields([
          'paragraph_type' => $paragraph_type,
          'version' => $version,
          'created' => $now,
          'updated' => $now,
        ])
        ->execute();
    }
  }

  /**
   * Set the beta version number for a paragraph type.
   *
   * @param string $paragraph_type
   *   The machine name of the paragraph type.
   * @param int $version
   *   The new beta version number.
   *
   * @return bool
   *   TRUE on success, FALSE otherwise.
   */
  public function setBetaVersion($paragraph_type, $version) {
    // Check if the paragraph type exists.
    $exists = $this->connection->query(
      'SELECT id FROM {hefmart_paragraph_version_flags} WHERE paragraph_type = :type',
      [':type' => $paragraph_type]
    )->fetchField();

    $version = max(1, (int) $version);
    $now = \Drupal::time()->getRequestTime();

    if ($exists) {
      // Update existing record.
      return (bool) $this->connection->update('hefmart_paragraph_version_flags')
        ->fields([
          'beta_version' => $version,
          'updated' => $now,
        ])
        ->condition('paragraph_type', $paragraph_type)
        ->execute();
    }
    else {
      // Insert new record.
      return (bool) $this->connection->insert('hefmart_paragraph_version_flags')
        ->fields([
          'paragraph_type' => $paragraph_type,
          'beta_version' => $version,
          'created' => $now,
          'updated' => $now,
        ])
        ->execute();
    }
  }

  /**
   * Set the release version number for a paragraph type.
   *
   * @param string $paragraph_type
   *   The machine name of the paragraph type.
   * @param int $version
   *   The new release version number.
   *
   * @return bool
   *   TRUE on success, FALSE otherwise.
   */
  public function setReleaseVersion($paragraph_type, $version) {
    // Check if the paragraph type exists.
    $exists = $this->connection->query(
      'SELECT id FROM {hefmart_paragraph_version_flags} WHERE paragraph_type = :type',
      [':type' => $paragraph_type]
    )->fetchField();

    $version = max(1, (int) $version);
    $now = \Drupal::time()->getRequestTime();

    if ($exists) {
      // Update existing record.
      return (bool) $this->connection->update('hefmart_paragraph_version_flags')
        ->fields([
          'release_version' => $version,
          'updated' => $now,
        ])
        ->condition('paragraph_type', $paragraph_type)
        ->execute();
    }
    else {
      // Insert new record.
      return (bool) $this->connection->insert('hefmart_paragraph_version_flags')
        ->fields([
          'paragraph_type' => $paragraph_type,
          'release_version' => $version,
          'created' => $now,
          'updated' => $now,
        ])
        ->execute();
    }
  }

  /**
   * Increment the version number for a paragraph type.
   *
   * @param string $paragraph_type
   *   The machine name of the paragraph type.
   *
   * @return int
   *   The new version number.
   */
  public function incrementVersion($paragraph_type) {
    $current = $this->getVersion($paragraph_type);
    $new_version = $current + 1;
    $this->setVersion($paragraph_type, $new_version);
    return $new_version;
  }

  /**
   * Reset all paragraph type versions to 1.
   *
   * @return bool
   *   TRUE on success.
   */
  public function resetAllVersions() {
    return (bool) $this->connection->update('hefmart_paragraph_version_flags')
      ->fields([
        'version' => 1,
        'updated' => \Drupal::time()->getRequestTime(),
      ])
      ->execute();
  }

}

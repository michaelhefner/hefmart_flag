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
   * Get all paragraph types with their current version numbers.
   *
   * @return array
   *   An associative array with paragraph type IDs as keys and version data as values.
   */
  public function getAllParagraphVersions() {
    $paragraph_types = $this->entityTypeManager
      ->getStorage('paragraphs_type')
      ->loadMultiple();

    $versions = [];

    foreach ($paragraph_types as $type_id => $paragraph_type) {
      $version = $this->getVersion($type_id);
      $versions[$type_id] = [
        'type_id' => $type_id,
        'label' => $paragraph_type->label(),
        'version' => $version,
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

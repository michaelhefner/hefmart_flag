<?php

namespace Drupal\hefmart_flag\Service;

use Drupal\Core\Database\Connection;

/**
 * Service to manage feature toggles.
 */
class FeatureToggleService {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $connection;

  /**
   * FeatureToggleService constructor.
   *
   * @param \Drupal\Core\Database\Connection $connection
   *   The database connection.
   */
  public function __construct(Connection $connection) {
    $this->connection = $connection;
  }

  /**
   * Get all feature toggles.
   *
   * @return array
   *   An array of feature toggles.
   */
  public function getAllToggles() {
    $query = $this->connection->select('hefmart_feature_toggles', 't')
      ->fields('t')
      ->orderBy('t.created', 'DESC');

    return $query->execute()->fetchAllAssoc('id', \PDO::FETCH_ASSOC);
  }

  /**
   * Get a single feature toggle by ID.
   *
   * @param int $id
   *   The toggle ID.
   *
   * @return array|null
   *   The toggle data or NULL if not found.
   */
  public function getToggle($id) {
    $query = $this->connection->select('hefmart_feature_toggles', 't')
      ->fields('t')
      ->condition('t.id', $id);

    $result = $query->execute()->fetch(\PDO::FETCH_ASSOC);
    return $result ?: NULL;
  }

  /**
   * Get a toggle by its machine key.
   *
   * @param string $toggle_key
   *   The toggle key.
   *
   * @return array|null
   *   The toggle data or NULL if not found.
   */
  public function getToggleByKey($toggle_key) {
    $query = $this->connection->select('hefmart_feature_toggles', 't')
      ->fields('t')
      ->condition('t.toggle_key', $toggle_key);

    $result = $query->execute()->fetch(\PDO::FETCH_ASSOC);
    return $result ?: NULL;
  }

  /**
   * Check if a feature toggle is enabled.
   *
   * @param string $toggle_key
   *   The toggle key.
   *
   * @return bool
   *   TRUE if enabled, FALSE otherwise.
   */
  public function isEnabled($toggle_key) {
    $toggle = $this->getToggleByKey($toggle_key);
    return $toggle ? (bool) $toggle['state'] : FALSE;
  }

  /**
   * Create a new feature toggle.
   *
   * @param string $toggle_key
   *   The machine name for the toggle (must be unique).
   * @param string $title
   *   The human-readable title.
   * @param string $description
   *   The description of the feature.
   * @param int $state
   *   The initial state (1 for on, 0 for off).
   *
   * @return int
   *   The ID of the created toggle, or FALSE on failure.
   */
  public function createToggle($toggle_key, $title, $description = '', $state = 0) {
    // Check if toggle_key already exists
    if ($this->getToggleByKey($toggle_key)) {
      return FALSE;
    }

    $now = \Drupal::time()->getRequestTime();

    return $this->connection->insert('hefmart_feature_toggles')
      ->fields([
        'toggle_key' => $toggle_key,
        'title' => $title,
        'description' => $description,
        'state' => max(0, min(1, (int) $state)),
        'created' => $now,
        'updated' => $now,
      ])
      ->execute();
  }

  /**
   * Update a feature toggle.
   *
   * @param int $id
   *   The toggle ID.
   * @param array $data
   *   An associative array with keys: title, description, state.
   *
   * @return bool
   *   TRUE on success, FALSE otherwise.
   */
  public function updateToggle($id, array $data) {
    $toggle = $this->getToggle($id);
    if (!$toggle) {
      return FALSE;
    }

    $update_data = [];

    if (isset($data['title'])) {
      $update_data['title'] = $data['title'];
    }

    if (isset($data['description'])) {
      $update_data['description'] = $data['description'];
    }

    if (isset($data['state'])) {
      $update_data['state'] = max(0, min(1, (int) $data['state']));
    }

    if (empty($update_data)) {
      return TRUE;
    }

    $update_data['updated'] = \Drupal::time()->getRequestTime();

    return (bool) $this->connection->update('hefmart_feature_toggles')
      ->fields($update_data)
      ->condition('id', $id)
      ->execute();
  }

  /**
   * Toggle the state of a feature toggle.
   *
   * @param int $id
   *   The toggle ID.
   *
   * @return int|bool
   *   The new state (0 or 1), or FALSE if toggle not found.
   */
  public function toggleState($id) {
    $toggle = $this->getToggle($id);
    if (!$toggle) {
      return FALSE;
    }

    $new_state = $toggle['state'] ? 0 : 1;
    $this->updateToggle($id, ['state' => $new_state]);

    return $new_state;
  }

  /**
   * Enable a feature toggle.
   *
   * @param int $id
   *   The toggle ID.
   *
   * @return bool
   *   TRUE on success, FALSE otherwise.
   */
  public function enable($id) {
    return $this->updateToggle($id, ['state' => 1]);
  }

  /**
   * Disable a feature toggle.
   *
   * @param int $id
   *   The toggle ID.
   *
   * @return bool
   *   TRUE on success, FALSE otherwise.
   */
  public function disable($id) {
    return $this->updateToggle($id, ['state' => 0]);
  }

  /**
   * Delete a feature toggle.
   *
   * @param int $id
   *   The toggle ID.
   *
   * @return bool
   *   TRUE on success, FALSE otherwise.
   */
  public function deleteToggle($id) {
    $toggle = $this->getToggle($id);
    if (!$toggle) {
      return FALSE;
    }

    return (bool) $this->connection->delete('hefmart_feature_toggles')
      ->condition('id', $id)
      ->execute();
  }

  /**
   * Attach a paragraph type to a feature toggle.
   *
   * @param int $toggle_id
   *   The toggle ID.
   * @param string $paragraph_type
   *   The machine name of the paragraph type.
   *
   * @return bool
   *   TRUE on success, FALSE otherwise.
   */
  public function attachParagraphType($toggle_id, $paragraph_type) {
    // Verify toggle exists.
    if (!$this->getToggle($toggle_id)) {
      return FALSE;
    }

    try {
      $this->connection->insert('hefmart_feature_toggle_paragraph_types')
        ->fields([
          'toggle_id' => $toggle_id,
          'paragraph_type' => $paragraph_type,
          'created' => \Drupal::time()->getRequestTime(),
        ])
        ->execute();
      return TRUE;
    }
    catch (\Exception $e) {
      // Duplicate entry, which is okay.
      if (strpos($e->getMessage(), 'Duplicate') !== FALSE) {
        return TRUE;
      }
      return FALSE;
    }
  }

  /**
   * Detach a paragraph type from a feature toggle.
   *
   * @param int $toggle_id
   *   The toggle ID.
   * @param string $paragraph_type
   *   The machine name of the paragraph type.
   *
   * @return bool
   *   TRUE on success, FALSE otherwise.
   */
  public function detachParagraphType($toggle_id, $paragraph_type) {
    return (bool) $this->connection->delete('hefmart_feature_toggle_paragraph_types')
      ->condition('toggle_id', $toggle_id)
      ->condition('paragraph_type', $paragraph_type)
      ->execute();
  }

  /**
   * Get all paragraph types associated with a feature toggle.
   *
   * @param int $toggle_id
   *   The toggle ID.
   *
   * @return array
   *   An array of paragraph type machine names.
   */
  public function getParagraphTypes($toggle_id) {
    $query = $this->connection->select('hefmart_feature_toggle_paragraph_types', 'p')
      ->fields('p', ['paragraph_type'])
      ->condition('p.toggle_id', $toggle_id)
      ->orderBy('p.paragraph_type');

    return $query->execute()->fetchCol();
  }

  /**
   * Set paragraph types for a feature toggle (replaces existing associations).
   *
   * @param int $toggle_id
   *   The toggle ID.
   * @param array $paragraph_types
   *   An array of paragraph type machine names.
   *
   * @return bool
   *   TRUE on success, FALSE otherwise.
   */
  public function setParagraphTypes($toggle_id, array $paragraph_types = []) {
    // Verify toggle exists.
    if (!$this->getToggle($toggle_id)) {
      return FALSE;
    }

    // Delete existing associations.
    $this->connection->delete('hefmart_feature_toggle_paragraph_types')
      ->condition('toggle_id', $toggle_id)
      ->execute();

    // Insert new associations.
    foreach ($paragraph_types as $paragraph_type) {
      $this->attachParagraphType($toggle_id, $paragraph_type);
    }

    return TRUE;
  }

  /**
   * Get all feature toggles for a specific paragraph type.
   *
   * @param string $paragraph_type
   *   The machine name of the paragraph type.
   *
   * @return array
   *   An array of toggle IDs.
   */
  public function getTogglesForParagraphType($paragraph_type) {
    $query = $this->connection->select('hefmart_feature_toggle_paragraph_types', 'p')
      ->fields('p', ['toggle_id'])
      ->condition('p.paragraph_type', $paragraph_type)
      ->orderBy('p.toggle_id');

    return $query->execute()->fetchCol();
  }

  /**
   * Check if a feature toggle is enabled for a specific paragraph type.
   *
   * @param string $toggle_key
   *   The toggle key.
   * @param string $paragraph_type
   *   The machine name of the paragraph type.
   *
   * @return bool
   *   TRUE if toggle is enabled for this paragraph type, FALSE otherwise.
   */
  public function isEnabledForParagraphType($toggle_key, $paragraph_type) {
    $toggle = $this->getToggleByKey($toggle_key);
    if (!$toggle || !$toggle['state']) {
      return FALSE;
    }

    // Check if this paragraph type is associated with this toggle.
    $query = $this->connection->select('hefmart_feature_toggle_paragraph_types', 'p')
      ->condition('p.toggle_id', $toggle['id'])
      ->condition('p.paragraph_type', $paragraph_type);

    return (bool) $query->execute()->fetchField();
  }

}


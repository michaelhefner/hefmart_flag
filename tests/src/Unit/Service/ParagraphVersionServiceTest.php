<?php

namespace Drupal\Tests\hefmart_flag\Unit\Service;

use PHPUnit\Framework\TestCase;
use Drupal\hefmart_flag\Service\ParagraphVersionService;

/**
 * Unit tests for ParagraphVersionService.
 *
 * @coversDefaultClass \Drupal\hefmart_flag\Service\ParagraphVersionService
 * @group hefmart_flag
 */
class ParagraphVersionServiceTest extends TestCase {

  /**
   * The service under test.
   *
   * @var \Drupal\hefmart_flag\Service\ParagraphVersionService
   */
  protected $service;

  /**
   * Mock database connection.
   *
   * @var \PHPUnit\Framework\MockObject\MockObject
   */
  protected $database;

  /**
   * Mock entity type manager.
   *
   * @var \PHPUnit\Framework\MockObject\MockObject
   */
  protected $entityTypeManager;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->database = $this->getMockBuilder('Drupal\Core\Database\Connection')
      ->disableOriginalConstructor()
      ->getMock();
    
    $this->entityTypeManager = $this->getMockBuilder('Drupal\Core\Entity\EntityTypeManagerInterface')
      ->getMock();

    $this->service = new ParagraphVersionService(
      $this->database,
      $this->entityTypeManager
    );
  }

  /**
   * Test getVersion returns version when record exists.
   */
  public function testGetVersionReturnsVersionWhenExists(): void {
    $query = $this->getMockBuilder('stdClass')
      ->addMethods(['fetchField'])
      ->getMock();
    $query->method('fetchField')
      ->willReturn('5');

    $this->database->method('query')
      ->willReturn($query);

    $result = $this->service->getVersion('test_type');

    $this->assertEquals(5, $result);
  }

  /**
   * Test getVersion returns 1 as default when no record exists.
   */
  public function testGetVersionReturnsDefaultWhenNotExists(): void {
    $query = $this->getMockBuilder('stdClass')
      ->addMethods(['fetchField'])
      ->getMock();
    $query->method('fetchField')
      ->willReturn(FALSE);

    $this->database->method('query')
      ->willReturn($query);

    $result = $this->service->getVersion('nonexistent_type');

    $this->assertEquals(1, $result);
  }

  /**
   * Test setVersion returns true on success.
   */
  public function testSetVersionReturnsTrue(): void {
    // Mock the query to check if record exists
    $selectQuery = $this->getMockBuilder('stdClass')
      ->addMethods(['fetchField'])
      ->getMock();
    $selectQuery->method('fetchField')
      ->willReturn('1');

    // Mock the update query
    $updateQuery = $this->getMockBuilder('stdClass')
      ->addMethods(['fields', 'condition', 'execute'])
      ->getMock();
    $updateQuery->method('fields')
      ->willReturnSelf();
    $updateQuery->method('condition')
      ->willReturnSelf();
    $updateQuery->method('execute')
      ->willReturn(1);

    $this->database->method('query')
      ->willReturn($selectQuery);
    $this->database->method('update')
      ->willReturn($updateQuery);

    $result = $this->service->setVersion('existing_type', 5);

    $this->assertTrue($result);
  }

  /**
   * Test incrementVersion increases version by 1.
   */
  public function testIncrementVersionIncreasesVersion(): void {
    // First call to getVersion
    $selectQuery = $this->getMockBuilder('stdClass')
      ->addMethods(['fetchField'])
      ->getMock();
    $selectQuery->method('fetchField')
      ->willReturn('3');

    // Update query
    $updateQuery = $this->getMockBuilder('stdClass')
      ->addMethods(['fields', 'condition', 'execute'])
      ->getMock();
    $updateQuery->method('fields')
      ->willReturnSelf();
    $updateQuery->method('condition')
      ->willReturnSelf();
    $updateQuery->method('execute')
      ->willReturn(1);

    $this->database->method('query')
      ->willReturn($selectQuery);
    $this->database->method('update')
      ->willReturn($updateQuery);

    $result = $this->service->incrementVersion('test_type');

    $this->assertEquals(4, $result);
  }

  /**
   * Test resetAllVersions returns true on success.
   */
  public function testResetAllVersions(): void {
    $updateQuery = $this->getMockBuilder('stdClass')
      ->addMethods(['fields', 'execute'])
      ->getMock();
    $updateQuery->method('fields')
      ->willReturnSelf();
    $updateQuery->method('execute')
      ->willReturn(5);

    $this->database->method('update')
      ->willReturn($updateQuery);

    $result = $this->service->resetAllVersions();

    $this->assertTrue($result);
  }

}

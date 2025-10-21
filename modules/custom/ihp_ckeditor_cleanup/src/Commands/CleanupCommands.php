<?php

namespace Drupal\ihp_ckeditor_cleanup\Commands;

use Drush\Commands\DrushCommands;
use Drupal\ihp_ckeditor_cleanup\Service\FileCleanupService;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;

/**
 * Drush commands for IHP CKEditor Cleanup.
 */
class CleanupCommands extends DrushCommands {

  /**
   * The cleanup service.
   *
   * @var \Drupal\ihp_ckeditor_cleanup\Service\FileCleanupService
   */
  protected $cleanupService;

  /**
   * The logger service.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * Constructs a new CleanupCommands.
   *
   * @param \Drupal\ihp_ckeditor_cleanup\Service\FileCleanupService $cleanup_service
   *   The cleanup service.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   */
  public function __construct(FileCleanupService $cleanup_service, LoggerChannelFactoryInterface $logger_factory) {
    $this->cleanupService = $cleanup_service;
    $this->loggerFactory = $logger_factory;
  }

  /**
   * Cleanup a specific file by filename.
   *
   * @command ihp-ckeditor-cleanup:cleanup-file
   * @aliases ihp-cleanup-file
   * @param string $filename
   *   The filename to cleanup.
   * @param string $directory
   *   The directory to search in (default: inline-images).
   * @usage drush ihp-ckeditor-cleanup:cleanup-file example.jpg
   *   Cleanup the file example.jpg from inline-images directory.
   * @usage drush ihp-ckeditor-cleanup:cleanup-file example.jpg pictures
   *   Cleanup the file example.jpg from pictures directory.
   */
  public function cleanupFile($filename, $directory = 'inline-images') {
    if (empty($filename)) {
      $this->output()->writeln('<error>Please provide a filename.</error>');
      return;
    }

    $this->output()->writeln("Cleaning up file: $filename in directory: $directory");

    $success = $this->cleanupService->cleanupDeletedFiles($filename, $directory);

    if ($success) {
      $this->output()->writeln("<info>Successfully cleaned up file: $filename</info>");
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('File cleanup completed via Drush: @filename', ['@filename' => $filename]);
    } else {
      $this->output()->writeln("<comment>No temporary files found for: $filename</comment>");
    }
  }

  /**
   * Cleanup all temporary files.
   *
   * @command ihp-ckeditor-cleanup:cleanup-all
   * @aliases ihp-cleanup-all
   * @usage drush ihp-ckeditor-cleanup:cleanup-all
   *   Cleanup all temporary files older than 5 minutes.
   */
  public function cleanupAll() {
    $this->output()->writeln('Cleaning up all temporary files...');

    $this->cleanupService->cleanupTemporaryFiles();

    $this->output()->writeln('<info>Temporary file cleanup completed.</info>');
  }

  /**
   * Check if a file exists in the database.
   *
   * @command ihp-ckeditor-cleanup:check-file
   * @aliases ihp-check-file
   * @param string $filename
   *   The filename to check.
   * @param string $directory
   *   The directory to search in (default: inline-images).
   * @usage drush ihp-ckeditor-cleanup:check-file example.jpg
   *   Check if example.jpg exists in inline-images directory.
   */
  public function checkFile($filename, $directory = 'inline-images') {
    if (empty($filename)) {
      $this->output()->writeln('<error>Please provide a filename.</error>');
      return;
    }

    $exists = $this->cleanupService->filenameExists($filename, $directory);

    if ($exists) {
      $this->output()->writeln("<comment>File $filename exists in $directory directory.</comment>");
    } else {
      $this->output()->writeln("<info>File $filename does not exist in $directory directory.</info>");
    }
  }

  /**
   * Show performance statistics.
   *
   * @command ihp-ckeditor-cleanup:performance-stats
   * @aliases ihp-performance-stats
   * @usage drush ihp-ckeditor-cleanup:performance-stats
   *   Show performance statistics for the cleanup module.
   */
  public function performanceStats() {
    $performance_monitor = \Drupal::service('ihp_ckeditor_cleanup.performance_monitor');
    $summary = $performance_monitor->getPerformanceSummary();

    $this->output()->writeln('IHP CKEditor Cleanup Performance Statistics');
    $this->output()->writeln('==========================================');
    $this->output()->writeln('');
    
    $this->output()->writeln("Total Cron Runs: {$summary['total_cron_runs']}");
    $this->output()->writeln("Needed Runs: {$summary['needed_runs']}");
    $this->output()->writeln("Skipped Runs: {$summary['skipped_runs']}");
    $this->output()->writeln("Efficiency: {$summary['efficiency_percentage']}%");
    $this->output()->writeln("Resource Savings: {$summary['resource_savings_percentage']}%");
    $this->output()->writeln("Total Files Processed: {$summary['total_files_processed']}");
    $this->output()->writeln("Average Execution Time: {$summary['average_execution_time']} seconds");
    
    $this->output()->writeln('');
    
    if ($summary['efficiency_percentage'] > 50) {
      $this->output()->writeln('<info>✓ Good efficiency - smart cron is working well!</info>');
    } else {
      $this->output()->writeln('<comment>⚠ Low efficiency - consider optimizing cleanup triggers</comment>');
    }
    
    if ($summary['resource_savings_percentage'] > 70) {
      $this->output()->writeln('<info>✓ Excellent resource savings!</info>');
    } elseif ($summary['resource_savings_percentage'] > 50) {
      $this->output()->writeln('<info>✓ Good resource savings</info>');
    } else {
      $this->output()->writeln('<comment>⚠ Consider optimizing cron frequency</comment>');
    }
  }

  /**
   * Reset performance statistics.
   *
   * @command ihp-ckeditor-cleanup:reset-stats
   * @aliases ihp-reset-stats
   * @usage drush ihp-ckeditor-cleanup:reset-stats
   *   Reset performance statistics.
   */
  public function resetStats() {
    $performance_monitor = \Drupal::service('ihp_ckeditor_cleanup.performance_monitor');
    $performance_monitor->resetMetrics();
    
    $this->output()->writeln('<info>Performance statistics have been reset.</info>');
  }

  /**
   * Show statistics about temporary files.
   *
   * @command ihp-ckeditor-cleanup:stats
   * @aliases ihp-cleanup-stats
   * @usage drush ihp-ckeditor-cleanup:stats
   *   Show statistics about temporary files.
   */
  public function stats() {
    $this->output()->writeln('IHP CKEditor Cleanup Statistics');
    $this->output()->writeln('================================');

    // Get count of temporary files
    $query = \Drupal::entityQuery('file')
      ->condition('status', 0);
    $temp_count = count($query->execute());

    // Get count of permanent files
    $query = \Drupal::entityQuery('file')
      ->condition('status', 1);
    $perm_count = count($query->execute());

    $this->output()->writeln("Temporary files: $temp_count");
    $this->output()->writeln("Permanent files: $perm_count");
    $this->output()->writeln("Total files: " . ($temp_count + $perm_count));

    if ($temp_count > 0) {
      $this->output()->writeln('<comment>There are temporary files that may need cleanup.</comment>');
    } else {
      $this->output()->writeln('<info>No temporary files found.</info>');
    }
  }

}

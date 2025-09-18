<?php

declare(strict_types=1);

namespace Drupal\ihp_ckeditor_cleanup\Service;

use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\State\StateInterface;

/**
 * Service for monitoring cleanup performance and efficiency.
 */
class CleanupPerformanceMonitor {

  /**
   * The logger service.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * The state service.
   *
   * @var \Drupal\Core\State\StateInterface
   */
  protected $state;

  /**
   * Constructs a new CleanupPerformanceMonitor.
   *
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   */
  public function __construct(LoggerChannelFactoryInterface $logger_factory, StateInterface $state) {
    $this->loggerFactory = $logger_factory;
    $this->state = $state;
  }

  /**
   * Records cron execution metrics.
   *
   * @param int $files_processed
   *   Number of files processed.
   * @param float $execution_time
   *   Execution time in seconds.
   * @param bool $was_needed
   *   Whether cleanup was actually needed.
   */
  public function recordCronExecution(int $files_processed, float $execution_time, bool $was_needed): void {
    $metrics = $this->getMetrics();
    
    $metrics['cron_runs']++;
    $metrics['total_files_processed'] += $files_processed;
    $metrics['total_execution_time'] += $execution_time;
    
    if ($was_needed) {
      $metrics['needed_runs']++;
    } else {
      $metrics['skipped_runs']++;
    }
    
    // Calculate efficiency ratio
    $metrics['efficiency_ratio'] = $metrics['needed_runs'] / max($metrics['cron_runs'], 1);
    
    // Calculate average processing time
    $metrics['average_execution_time'] = $metrics['total_execution_time'] / max($metrics['cron_runs'], 1);
    
    $this->state->set('ihp_ckeditor_cleanup.metrics', $metrics);
    
    $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Cron execution recorded: @files files in @time seconds (needed: @needed)', [
      '@files' => $files_processed,
      '@time' => round($execution_time, 3),
      '@needed' => $was_needed ? 'yes' : 'no',
    ]);
  }

  /**
   * Gets current performance metrics.
   *
   * @return array
   *   Array of performance metrics.
   */
  public function getMetrics(): array {
    return $this->state->get('ihp_ckeditor_cleanup.metrics', [
      'cron_runs' => 0,
      'needed_runs' => 0,
      'skipped_runs' => 0,
      'total_files_processed' => 0,
      'total_execution_time' => 0.0,
      'efficiency_ratio' => 0.0,
      'average_execution_time' => 0.0,
    ]);
  }

  /**
   * Resets performance metrics.
   */
  public function resetMetrics(): void {
    $this->state->delete('ihp_ckeditor_cleanup.metrics');
    $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Performance metrics reset');
  }

  /**
   * Gets performance summary for reporting.
   *
   * @return array
   *   Performance summary array.
   */
  public function getPerformanceSummary(): array {
    $metrics = $this->getMetrics();
    
    return [
      'total_cron_runs' => $metrics['cron_runs'],
      'needed_runs' => $metrics['needed_runs'],
      'skipped_runs' => $metrics['skipped_runs'],
      'efficiency_percentage' => round($metrics['efficiency_ratio'] * 100, 2),
      'total_files_processed' => $metrics['total_files_processed'],
      'average_execution_time' => round($metrics['average_execution_time'], 3),
      'resource_savings_percentage' => round((1 - $metrics['efficiency_ratio']) * 100, 2),
    ];
  }

}



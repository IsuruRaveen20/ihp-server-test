<?php

declare(strict_types=1);

namespace Drupal\ihp_ckeditor_cleanup\EventSubscriber;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\State\StateInterface;
use Drupal\file\Entity\File;
use Drupal\core_event_dispatcher\Event\Entity\EntityDeleteEvent;
use Drupal\ihp_ckeditor_cleanup\Service\FileCleanupService;
use Drupal\media\Entity\Media;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Event subscriber for file deletion monitoring with smart cron triggering.
 * 
 * Uses Hook Event Dispatcher to convert hooks to proper events.
 */
class FileDeletionEventSubscriber implements EventSubscriberInterface {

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
   * The state service.
   *
   * @var \Drupal\Core\State\StateInterface
   */
  protected $state;

  /**
   * Constructs a new FileDeletionEventSubscriber.
   *
   * @param \Drupal\ihp_ckeditor_cleanup\Service\FileCleanupService $cleanup_service
   *   The cleanup service.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   */
  public function __construct(FileCleanupService $cleanup_service, LoggerChannelFactoryInterface $logger_factory, StateInterface $state) {
    $this->cleanupService = $cleanup_service;
    $this->loggerFactory = $logger_factory;
    $this->state = $state;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      'core_event_dispatcher.entity.delete' => 'onEntityDelete',
      KernelEvents::TERMINATE => 'onKernelTerminate',
    ];
  }

  /**
   * Handles entity deletion events via Hook Event Dispatcher.
   *
   * @param \Drupal\core_event_dispatcher\Event\Entity\EntityDeleteEvent $event
   *   The entity delete event.
   */
  public function onEntityDelete(EntityDeleteEvent $event): void {
    $entity = $event->getEntity();
    
    if ($entity instanceof File) {
      $this->handleFileDeletion($entity);
    }
    
    if ($entity instanceof Media && $entity->bundle() === 'image') {
      $this->handleMediaDeletion($entity);
    }
  }

  /**
   * Handles file deletion.
   *
   * @param \Drupal\file\Entity\File $file
   *   The file entity being deleted.
   */
  public function handleFileDeletion(File $file): void {
    $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('File deleted via Hook Event Dispatcher: @filename', [
      '@filename' => $file->getFilename(),
    ]);

    // If this is a CKEditor file, trigger immediate cleanup
    $uri = $file->getFileUri();
    if (strpos($uri, 'inline-images') !== FALSE) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('CKEditor file deleted via Hook Event Dispatcher, triggering immediate cleanup');
      
      // Mark that cleanup is needed
      $this->markCleanupNeeded();
      
      // Trigger immediate cleanup
      $this->cleanupService->cleanupTemporaryFiles();
      $this->cleanupService->cleanupOrphanedCkeditorFiles();
    }
  }

  /**
   * Handles media deletion.
   *
   * @param \Drupal\media\Entity\Media $media
   *   The media entity being deleted.
   */
  public function handleMediaDeletion(Media $media): void {
    $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Media deleted via Hook Event Dispatcher: @name', [
      '@name' => $media->getName(),
    ]);

    // Get associated files and trigger immediate cleanup
    $files = $this->cleanupService->getAssociatedFiles($media);
    foreach ($files as $file) {
      $this->cleanupService->markFileForImmediateCleanup($file);
    }

    // Mark that cleanup is needed
    $this->markCleanupNeeded();

    // Trigger immediate cleanup
    $this->cleanupService->cleanupTemporaryFiles();
    $this->cleanupService->cleanupOrphanedCkeditorFiles();
  }

  /**
   * Handles kernel terminate event for cleanup scheduling.
   *
   * @param \Symfony\Component\HttpKernel\Event\TerminateEvent $event
   *   The terminate event.
   */
  public function onKernelTerminate(TerminateEvent $event): void {
    // This method can be used for cleanup scheduling if needed
    // Currently, we handle cleanup immediately in the delete events
  }

  /**
   * Marks that cleanup is needed and tracks activity.
   */
  protected function markCleanupNeeded(): void {
    $this->state->set('ihp_ckeditor_cleanup.pending', TRUE);
    $this->state->set('ihp_ckeditor_cleanup.last_activity', time());
    
    $this->loggerFactory->get('ihp_ckeditor_cleanup')->debug('Marked cleanup as needed');
  }

  /**
   * Checks if cleanup is needed based on recent activity.
   *
   * @return bool
   *   TRUE if cleanup is needed, FALSE otherwise.
   */
  public function isCleanupNeeded(): bool {
    $pending = $this->state->get('ihp_ckeditor_cleanup.pending', FALSE);
    $last_activity = $this->state->get('ihp_ckeditor_cleanup.last_activity', 0);
    $threshold = 300; // 5 minutes

    // Cleanup is needed if:
    // 1. There's a pending cleanup flag, OR
    // 2. There was recent activity within the threshold
    return $pending || (time() - $last_activity <= $threshold);
  }

  /**
   * Marks cleanup as completed.
   */
  public function markCleanupCompleted(): void {
    $this->state->set('ihp_ckeditor_cleanup.pending', FALSE);
    $this->loggerFactory->get('ihp_ckeditor_cleanup')->debug('Marked cleanup as completed');
  }

}
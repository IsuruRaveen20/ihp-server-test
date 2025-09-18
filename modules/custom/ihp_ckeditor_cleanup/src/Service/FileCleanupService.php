<?php

namespace Drupal\ihp_ckeditor_cleanup\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * Service for handling file cleanup operations.
 */
class FileCleanupService {

  /**
   * The event dispatcher.
   *
   * @var \Symfony\Component\EventDispatcher\EventDispatcherInterface
   */
  protected $eventDispatcher;

  /**
   * The logger service.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The file system service.
   *
   * @var \Drupal\Core\File\FileSystemInterface
   */
  protected $fileSystem;

  /**
   * Constructs a new FileCleanupService.
   *
   * @param \Symfony\Component\EventDispatcher\EventDispatcherInterface $event_dispatcher
   *   The event dispatcher.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\File\FileSystemInterface $file_system
   *   The file system service.
   */
  public function __construct(EventDispatcherInterface $event_dispatcher, LoggerChannelFactoryInterface $logger_factory, EntityTypeManagerInterface $entity_type_manager, FileSystemInterface $file_system) {
    $this->eventDispatcher = $event_dispatcher;
    $this->loggerFactory = $logger_factory;
    $this->entityTypeManager = $entity_type_manager;
    $this->fileSystem = $file_system;
  }

  /**
   * Cleans up deleted files with matching filename.
   *
   * @param string $filename
   *   The filename to cleanup.
   * @param string $directory
   *   The directory to search in.
   *
   * @return bool
   *   TRUE if cleanup was successful, FALSE otherwise.
   */
  public function cleanupDeletedFiles($filename, $directory = 'inline-images') {
    try {
      // Find file entities with matching filename
      $query = $this->entityTypeManager->getStorage('file')->getQuery()
        ->condition('filename', $filename)
        ->condition('uri', 'public://' . $directory . '%', 'LIKE');

      $fids = $query->execute();

      if (!empty($fids)) {
        $storage = $this->entityTypeManager->getStorage('file');
        $files = $storage->loadMultiple($fids);
        $cleaned_count = 0;
        
        foreach ($files as $file) {
          // Check if the file is actually being used
          $usage = \Drupal::service('file.usage')->listUsage($file);
          
          if (empty($usage)) {
            // File is not being used, safe to delete
            $this->forceCleanup($file);
            $cleaned_count++;
          } else {
            // File is still being used, just mark it as permanent
            $file->setPermanent();
            $file->save();
            
            $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Marked file as permanent (still in use): @filename', [
              '@filename' => $file->getFilename(),
            ]);
          }
        }

        if ($cleaned_count > 0) {
          $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Cleaned up @count files for filename: @filename', [
            '@count' => $cleaned_count,
            '@filename' => $filename,
          ]);

          // Reset file entity cache to ensure fresh state
          \Drupal::entityTypeManager()->getStorage('file')->resetCache($fids);
          return TRUE;
        }
      }

      return FALSE;
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('File cleanup failed for @filename: @message', [
        '@filename' => $filename,
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Marks a file for immediate cleanup.
   *
   * @param \Drupal\file\Entity\File $file
   *   The file entity.
   */
  public function markFileForImmediateCleanup(File $file) {
    try {
      // Mark file as temporary
      $file->setTemporary();
      $file->save();

      $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Marked file for immediate cleanup: @filename', [
        '@filename' => $file->getFilename(),
      ]);

      // Schedule immediate cleanup
      $this->scheduleCleanup($file);
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('Failed to mark file for cleanup: @message', [
        '@message' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Checks if a file is actually deleted from the filesystem.
   *
   * @param \Drupal\file\Entity\File $file
   *   The file entity.
   *
   * @return bool
   *   TRUE if file is deleted, FALSE if it still exists.
   */
  public function isFileActuallyDeleted(File $file) {
    try {
      $file_path = $this->fileSystem->realpath($file->getFileUri());
      return !file_exists($file_path);
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('Error checking file deletion status: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Forces cleanup of a specific file.
   *
   * @param \Drupal\file\Entity\File $file
   *   The file entity.
   */
  public function forceCleanup(File $file) {
    try {
      // Delete the physical file if it exists
      $file_path = $this->fileSystem->realpath($file->getFileUri());
      if (file_exists($file_path)) {
        $this->fileSystem->delete($file_path);
      }

      // Delete the file entity
      $file->delete();

      $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Force cleaned up file: @filename', [
        '@filename' => $file->getFilename(),
      ]);
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('Force cleanup failed: @message', [
        '@message' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Gets associated files from a media entity.
   *
   * @param \Drupal\media\Entity\Media $media
   *   The media entity.
   *
   * @return array
   *   Array of file entities.
   */
  public function getAssociatedFiles(Media $media) {
    $files = [];

    if ($media->hasField('field_media_image') && !$media->get('field_media_image')->isEmpty()) {
      $file = $media->get('field_media_image')->entity;
      if ($file) {
        $files[] = $file;
      }
    }

    return $files;
  }

  /**
   * Cleans up temporary files older than the threshold.
   */
  public function cleanupTemporaryFiles() {
    try {
      // Get files marked as temporary
      $query = $this->entityTypeManager->getStorage('file')->getQuery()
        ->condition('status', 0)
        ->condition('created', time() - 300, '<'); // Older than 5 minutes

      $fids = $query->execute();

      if (!empty($fids)) {
        $storage = $this->entityTypeManager->getStorage('file');
        $files = $storage->loadMultiple($fids);
        
        foreach ($files as $file) {
          $this->forceCleanup($file);
        }

        $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Cleaned up @count temporary files', [
          '@count' => count($fids),
        ]);
      }

      // Also clean up orphaned database records (files that don't exist physically)
      $this->cleanupOrphanedDatabaseRecords();
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('Temporary file cleanup failed: @message', [
        '@message' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Cleans up CKEditor files that are marked as temporary.
   * This method is more aggressive and cleans up temporary files immediately.
   */
  public function cleanupOrphanedCkeditorFiles() {
    try {
      // Get all temporary files in CKEditor directories
      $query = $this->entityTypeManager->getStorage('file')->getQuery()
        ->condition('status', 0)
        ->condition('uri', 'public://inline-images%', 'LIKE');

      $fids = $query->execute();

      if (!empty($fids)) {
        $storage = $this->entityTypeManager->getStorage('file');
        $files = $storage->loadMultiple($fids);
        $cleaned_count = 0;
        
        foreach ($files as $file) {
          // Check if the file is actually being used by any content
          if ($this->validateFileUsage($file)) {
            // File is not being used, safe to delete
            $this->cleanupFileCompletely($file);
            $cleaned_count++;
            
            $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Cleaned up unused CKEditor file: @filename', [
              '@filename' => $file->getFilename(),
            ]);
          } else {
            // File is still being used, just mark it as permanent
            $file->setPermanent();
            $file->save();
            
            $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Marked CKEditor file as permanent (still in use): @filename', [
              '@filename' => $file->getFilename(),
            ]);
          }
        }

        if ($cleaned_count > 0) {
          $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Cleaned up @count unused CKEditor files', [
            '@count' => $cleaned_count,
          ]);
        }
      }
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('CKEditor file cleanup failed: @message', [
        '@message' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Performs complete cleanup of a file entity.
   *
   * @param \Drupal\file\Entity\File $file
   *   The file entity to cleanup completely.
   *
   * @return bool
   *   TRUE if cleanup was successful, FALSE otherwise.
   */
  public function cleanupFileCompletely(File $file): bool {
    try {
      // 1. Ensure there are no real references. If there are file_usage entries
      // but no actual references in content, purge usage entries safely.
      $usage = \Drupal::service('file.usage')->listUsage($file);
      $references = $this->findFileReferences($file);

      if (!empty($usage) && empty($references)) {
        $this->removeAllFileUsage($file, $usage);
        // Recompute usage after purge.
        $usage = \Drupal::service('file.usage')->listUsage($file);
      }

      // If still in use, stop.
      if (!empty($usage) || !empty($references)) {
        $this->loggerFactory->get('ihp_ckeditor_cleanup')->warning('File @filename is still in use, skipping cleanup', [
          '@filename' => $file->getFilename(),
        ]);
        return FALSE;
      }

      // 2. Remove from filesystem
      $this->removeFileFromFilesystem($file);
      
      // 3. Remove from database
      $this->removeFileFromDatabase($file);
      
      // 4. Clear caches
      $this->clearFileCaches($file);
      
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Complete cleanup successful for file: @filename', [
        '@filename' => $file->getFilename(),
      ]);
      
      return TRUE;
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('Complete file cleanup failed: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Validates if a file is safe to delete.
   *
   * @param \Drupal\file\Entity\File $file
   *   The file entity to validate.
   *
   * @return bool
   *   TRUE if file is safe to delete, FALSE otherwise.
   */
  public function validateFileUsage(File $file): bool {
    try {
      // Check file usage
      $usage = \Drupal::service('file.usage')->listUsage($file);
      
      if (!empty($usage)) {
        $this->loggerFactory->get('ihp_ckeditor_cleanup')->debug('File @filename is being used: @usage', [
          '@filename' => $file->getFilename(),
          '@usage' => json_encode($usage),
        ]);
        return FALSE; // File is being used
      }
      
      // Check if file is referenced in any content
      $references = $this->findFileReferences($file);
      
      if (!empty($references)) {
        $this->loggerFactory->get('ihp_ckeditor_cleanup')->debug('File @filename has references: @references', [
          '@filename' => $file->getFilename(),
          '@references' => json_encode($references),
        ]);
        return FALSE;
      }
      
      return TRUE;
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('File usage validation failed: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Removes a file from the filesystem.
   *
   * @param \Drupal\file\Entity\File $file
   *   The file entity.
   *
   * @return bool
   *   TRUE if successful, FALSE otherwise.
   */
  public function removeFileFromFilesystem(File $file): bool {
    try {
      $file_path = $this->fileSystem->realpath($file->getFileUri());
      
      if ($file_path && file_exists($file_path)) {
        $this->fileSystem->delete($file_path);
        
        $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Removed file from filesystem: @filename', [
          '@filename' => $file->getFilename(),
        ]);
        
        return TRUE;
      }
      
      return FALSE;
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('Failed to remove file from filesystem: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Removes a file from the database.
   *
   * @param \Drupal\file\Entity\File $file
   *   The file entity.
   *
   * @return bool
   *   TRUE if successful, FALSE otherwise.
   */
  public function removeFileFromDatabase(File $file): bool {
    try {
      $file->delete();
      
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Removed file from database: @filename', [
        '@filename' => $file->getFilename(),
      ]);
      
      return TRUE;
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('Failed to remove file from database: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Clears file-related caches.
   *
   * @param \Drupal\file\Entity\File $file
   *   The file entity.
   */
  protected function clearFileCaches(File $file): void {
    try {
      // Clear entity cache
      \Drupal::entityTypeManager()->getStorage('file')->resetCache([$file->id()]);
      
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->debug('Cleared caches for file: @filename', [
        '@filename' => $file->getFilename(),
      ]);
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('Failed to clear file caches: @message', [
        '@message' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Removes all file_usage rows for a file when safe to do so.
   *
   * @param \Drupal\file\Entity\File $file
   *   The file entity.
   * @param array $usage
   *   The usage array from file.usage service.
   */
  protected function removeAllFileUsage(File $file, array $usage): void {
    try {
      $fileUsage = \Drupal::service('file.usage');
      foreach ($usage as $module => $moduleUsage) {
        foreach ($moduleUsage as $type => $ids) {
          foreach ($ids as $id => $count) {
            // Remove the recorded usage count for each consumer.
            $fileUsage->delete($file, $module, $type, $id);
          }
        }
      }
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Purged file usage for @filename', [
        '@filename' => $file->getFilename(),
      ]);
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('Failed to purge file usage for @filename: @message', [
        '@filename' => $file->getFilename(),
        '@message' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Finds all references to a file in content.
   *
   * @param \Drupal\file\Entity\File $file
   *   The file entity.
   *
   * @return array
   *   Array of file references.
   */
  protected function findFileReferences(File $file): array {
    $references = [];
    
    try {
      // Check file usage service
      $usage = \Drupal::service('file.usage')->listUsage($file);
      if (!empty($usage)) {
        $references = array_merge($references, $usage);
      }
      
      // Check for direct URI references in text fields
      $query = \Drupal::database()->select('node__body', 'nb')
        ->fields('nb', ['entity_id'])
        ->condition('nb.body_value', $file->getFileUri(), 'LIKE');
      $node_ids = $query->execute()->fetchCol();
      
      if (!empty($node_ids)) {
        foreach ($node_ids as $node_id) {
          $references['node'][$node_id] = [
            'type' => 'node',
            'id' => $node_id,
            'count' => 1,
          ];
        }
      }
      
      // Check for filename references in text fields
      $query = \Drupal::database()->select('node__body', 'nb')
        ->fields('nb', ['entity_id'])
        ->condition('nb.body_value', $file->getFilename(), 'LIKE');
      $node_ids = $query->execute()->fetchCol();
      
      if (!empty($node_ids)) {
        foreach ($node_ids as $node_id) {
          $references['node'][$node_id] = [
            'type' => 'node',
            'id' => $node_id,
            'count' => 1,
          ];
        }
      }
      
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('Failed to find file references: @message', [
        '@message' => $e->getMessage(),
      ]);
    }
    
    return $references;
  }

  /**
   * Removes inline image references from node bodies for a given file.
   *
   * Replaces occurrences of the file URL and filename with an empty string
   * to avoid broken references after deletion.
   *
   * @param \Drupal\file\Entity\File $file
   *   The file entity.
   */
  public function removeReferencesFromNodes(File $file): void {
    try {
      $publicUri = $file->getFileUri();
      $filename = $file->getFilename();
      $publicPath = \Drupal::service('file_system')->realpath($publicUri);
      // Construct likely URL patterns used in content.
      $relativeUrl = str_replace(\Drupal::root(), '', (string) $publicPath);
      $inlineUrl = '/sites/default/files/inline-images/' . $filename;

      // Find nodes containing the URI or filename.
      $ids_by_uri = \Drupal::database()->select('node__body', 'nb')
        ->fields('nb', ['entity_id'])
        ->condition('nb.body_value', $publicUri, 'LIKE')
        ->execute()->fetchCol();
      $ids_by_name = \Drupal::database()->select('node__body', 'nb')
        ->fields('nb', ['entity_id'])
        ->condition('nb.body_value', $filename, 'LIKE')
        ->execute()->fetchCol();
      $ids_by_url = \Drupal::database()->select('node__body', 'nb')
        ->fields('nb', ['entity_id'])
        ->condition('nb.body_value', $inlineUrl, 'LIKE')
        ->execute()->fetchCol();

      $node_ids = array_values(array_unique(array_merge($ids_by_uri, $ids_by_name, $ids_by_url)));
      if (empty($node_ids)) {
        return;
      }

      $storage = \Drupal::entityTypeManager()->getStorage('node');
      $nodes = $storage->loadMultiple($node_ids);

      foreach ($nodes as $node) {
        if ($node->hasField('body') && !$node->get('body')->isEmpty()) {
          $value = (string) $node->get('body')->value;
          // Remove common patterns referencing the file.
          $patterns = [
            preg_quote($publicUri, '/'),
            preg_quote($inlineUrl, '/'),
            preg_quote($filename, '/'),
          ];
          $new = preg_replace('/(' . implode('|', $patterns) . ')/', '', $value);
          if ($new !== NULL && $new !== $value) {
            $node->set('body', [
              'value' => $new,
              'format' => $node->get('body')->format,
            ]);
            $node->save();
          }
        }
      }

      $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Removed inline references to @filename from @count nodes', [
        '@filename' => $filename,
        '@count' => count($node_ids),
      ]);
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('Failed to remove node references for @filename: @message', [
        '@filename' => $file->getFilename(),
        '@message' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Performs cleanup actions after a file entity has been deleted.
   *
   * This should be called from hook_entity_delete or a delete event listener.
   * It will purge usage, remove references from node bodies, and delete the
   * physical file if still present.
   *
   * @param \Drupal\file\Entity\File $file
   *   The deleted file entity (transient object during hook).
   */
  public function cleanupAfterFileEntityDelete(File $file): void {
    try {
      // Remove body references first to avoid stale usage re-creation.
      $this->removeReferencesFromNodes($file);

      // Purge any remaining usage rows.
      $usage = \Drupal::service('file.usage')->listUsage($file);
      if (!empty($usage)) {
        $this->removeAllFileUsage($file, $usage);
      }

      // Remove file from filesystem if present.
      $this->removeFileFromFilesystem($file);

      // Reset file entity cache (even if entity is gone) for safety.
      if ($file->id()) {
        \Drupal::entityTypeManager()->getStorage('file')->resetCache([$file->id()]);
      }
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('Post-delete cleanup failed for @filename: @message', [
        '@filename' => $file->getFilename(),
        '@message' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Cleans up a file with a specific name and directory.
   *
   * @param string $filename
   *   The filename to cleanup.
   * @param string $directory
   *   The directory to search in.
   *
   * @return bool
   *   TRUE if cleanup was successful, FALSE otherwise.
   */
  public function cleanupFileWithName(string $filename, string $directory = 'inline-images'): bool {
    try {
      // Find file entities with matching filename
      $query = $this->entityTypeManager->getStorage('file')->getQuery()
        ->condition('filename', $filename)
        ->condition('uri', 'public://' . $directory . '%', 'LIKE');

      $fids = $query->execute();

      if (!empty($fids)) {
        $storage = $this->entityTypeManager->getStorage('file');
        $files = $storage->loadMultiple($fids);
        $cleaned_count = 0;
        
        foreach ($files as $file) {
          if ($this->cleanupFileCompletely($file)) {
            $cleaned_count++;
          }
        }

        if ($cleaned_count > 0) {
          $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Cleaned up @count files for filename: @filename', [
            '@count' => $cleaned_count,
            '@filename' => $filename,
          ]);

          // Reset file entity cache to ensure fresh state
          \Drupal::entityTypeManager()->getStorage('file')->resetCache($fids);
          return TRUE;
        }
      }

      return FALSE;
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('File cleanup failed for @filename: @message', [
        '@filename' => $filename,
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Schedules cleanup for a file.
   *
   * @param \Drupal\file\Entity\File $file
   *   The file entity.
   */
  protected function scheduleCleanup(File $file) {
    // For now, we'll rely on cron to handle cleanup.
    // In the future, this could be enhanced with queue API.
    $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Scheduled cleanup for file: @filename', [
      '@filename' => $file->getFilename(),
    ]);
  }

  /**
   * Checks if a filename exists in the database or filesystem.
   *
   * @param string $filename
   *   The filename to check.
   * @param string $directory
   *   The directory to search in.
   *
   * @return bool
   *   TRUE if file exists, FALSE otherwise.
   */
  public function filenameExists($filename, $directory = 'inline-images') {
    try {
      // First check database
      $query = $this->entityTypeManager->getStorage('file')->getQuery()
        ->condition('filename', $filename)
        ->condition('uri', 'public://' . $directory . '%', 'LIKE');

      $fids = $query->execute();
      
      if (!empty($fids)) {
        // Found database record(s), now verify physical file exists
        $storage = $this->entityTypeManager->getStorage('file');
        $files = $storage->loadMultiple($fids);
        
        foreach ($files as $file) {
          $file_path = $this->fileSystem->realpath($file->getFileUri());
          if ($file_path && file_exists($file_path)) {
            // File exists both in database and filesystem
            return TRUE;
          }
        }
        
        // Database record exists but physical file doesn't - this is an orphaned record
        $this->loggerFactory->get('ihp_ckeditor_cleanup')->warning('Found orphaned database record for file: @filename', [
          '@filename' => $filename,
        ]);
        
        // Clean up orphaned database records
        foreach ($files as $file) {
          $file_path = $this->fileSystem->realpath($file->getFileUri());
          if (!$file_path || !file_exists($file_path)) {
            $file->delete();
            $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Cleaned up orphaned database record: @filename', [
              '@filename' => $filename,
            ]);
          }
        }
        
        return FALSE; // After cleanup, file no longer exists
      }

      // If not in database, check filesystem
      $file_path = 'public://' . $directory . '/' . $filename;
      $real_path = $this->fileSystem->realpath($file_path);
      
      if ($real_path && file_exists($real_path)) {
        // File exists in filesystem but not in database
        // This is an orphaned file that should be cleaned up
        $this->loggerFactory->get('ihp_ckeditor_cleanup')->warning('Found orphaned file in filesystem: @filename', [
          '@filename' => $filename,
        ]);
        
        // Clean up the orphaned file
        $this->cleanupOrphanedFile($real_path, $filename);
        return FALSE; // After cleanup, file no longer exists
      }

      return FALSE;
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('Error checking filename existence: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Cleans up orphaned files that exist in filesystem but not in database.
   *
   * @param string $real_path
   *   The real filesystem path to the file.
   * @param string $filename
   *   The filename being cleaned up.
   */
  protected function cleanupOrphanedFile($real_path, $filename) {
    try {
      // Delete the physical file
      if (file_exists($real_path)) {
        unlink($real_path);
        
        $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Cleaned up orphaned file: @filename', [
          '@filename' => $filename,
        ]);
      }
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('Failed to cleanup orphaned file @filename: @message', [
        '@filename' => $filename,
        '@message' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Counts temporary files in the database.
   *
   * @return int
   *   Number of temporary files.
   */
  public function countTemporaryFiles(): int {
    try {
      $query = $this->entityTypeManager->getStorage('file')->getQuery()
        ->condition('status', 0);

      $fids = $query->execute();
      return count($fids);
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('Error counting temporary files: @message', [
        '@message' => $e->getMessage(),
      ]);
      return 0;
    }
  }

  /**
   * Cleans up orphaned database records (files that don't exist physically).
   */
  protected function cleanupOrphanedDatabaseRecords() {
    try {
      // Get all temporary files
      $query = $this->entityTypeManager->getStorage('file')->getQuery()
        ->condition('status', 0);

      $fids = $query->execute();

      if (!empty($fids)) {
        $storage = $this->entityTypeManager->getStorage('file');
        $files = $storage->loadMultiple($fids);
        $orphaned_count = 0;
        
        foreach ($files as $file) {
          // Check if physical file exists
          $file_path = $this->fileSystem->realpath($file->getFileUri());
          if (!$file_path || !file_exists($file_path)) {
            // Physical file doesn't exist, remove database record
            $file->delete();
            $orphaned_count++;
            
            $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Cleaned up orphaned database record: @filename', [
              '@filename' => $file->getFilename(),
            ]);
          }
        }

        if ($orphaned_count > 0) {
          $this->loggerFactory->get('ihp_ckeditor_cleanup')->info('Cleaned up @count orphaned database records', [
            '@count' => $orphaned_count,
          ]);
        }
      }
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('ihp_ckeditor_cleanup')->error('Failed to cleanup orphaned database records: @message', [
        '@message' => $e->getMessage(),
      ]);
    }
  }

}

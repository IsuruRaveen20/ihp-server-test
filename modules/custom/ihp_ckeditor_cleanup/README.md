# IHP CKEditor Cleanup

Automatic, event-driven cleanup for CKEditor inline images, enabling safe filename reuse without suffixes (no more `ihp_0.jpg`). Compatible with Drupal 9 and 10.

## Problem the module solves

When editors delete an image from Admin → Content → Files and then re‑upload a file with the same name, Drupal often appends a suffix (for example `name_0.jpg`). This happens because:

- A temporary file entity still exists in `file_managed` or on disk under `public://inline-images/`.
- The file is still referenced in content (CKEditor body) or tracked in `file_usage`.
- Traditional cleanup relies on cron and can take many hours, during which filename conflicts persist.

This module removes those remnants immediately and safely so the original filename can be reused straight away.

## What the module does (in brief)

- Listens for file/media deletion and file status transitions, specifically for `public://inline-images/`.
- Purges usages only when there are no true live references; otherwise it preserves content.
- Removes embedded references from node bodies when the file is deleted from the Files UI to prevent “still in use”.
- Deletes the physical file and the file entity and resets relevant caches.
- Provides cron as a lightweight fallback; primary behaviour is immediate.

## Architecture overview

- `src/EventSubscriber/FileDeletionEventSubscriber.php`
  - Subscribes to entity delete events (via Hook Event Dispatcher) and triggers immediate cleanup.
  - Marks activity for smart‑cron metrics.

- `ihp_ckeditor_cleanup.module`
  - `hook_entity_delete()`: calls the subscriber and enforces full cleanup for inline images.
  - `hook_entity_update()`: when an inline image is set Temporary in the Files UI and has no usage, it is cleaned up immediately.

- `src/Service/FileCleanupService.php`
  - Core cleanup logic: usage validation, reference scanning, purge usage (when safe), remove from filesystem, remove from database, reset caches.
  - Helper methods: `cleanupFileCompletely()`, `removeReferencesFromNodes()`, `removeAllFileUsage()`, `filenameExists()`, etc.

## Event and hook flow

1. Editor deletes an image in Admin → Content → Files.
2. `hook_entity_delete()` receives the `file` entity and triggers subscriber + service cleanup for URIs under `public://inline-images`.
3. Cleanup service:
   - Searches for references in node bodies and removes inline occurrences of the file URL/name.
   - Checks `file_usage`; if usage exists but no live references remain, it purges usage entries safely.
   - Deletes the physical file and then the file entity.
   - Resets the `file` entity storage cache.
4. If a file is merely switched to Temporary (status = 0) in the Files UI, `hook_entity_update()` evaluates it; if unused, it performs full cleanup instantly.
5. Cron remains a safeguard: if recent activity is detected, it cleans any leftover temporary/orphaned files.

## Detailed behaviour

- **Reference detection**: The service scans `node__body` for both the file URI (for example `public://inline-images/name.jpg`) and the filename (for example `name.jpg`).
- **Safe usage purge**: Only when there are no live references, the module purges `file_usage` rows so deletion is unblocked.
- **Filesystem + DB consistency**: Ensures the physical file is removed before deleting the entity. Caches are reset via `entityTypeManager()->getStorage('file')->resetCache()`.
- **Scope**: The automation targets CKEditor inline images under `public://inline-images/`. You can extend the directory scope in the service if needed.

## Installation

1. Place the module in `modules/custom/ihp_ckeditor_cleanup/`.
2. Enable the module:
   ```bash
   drush en ihp_ckeditor_cleanup -y
   drush cr
   ```
3. (Optional) Install Hook Event Dispatcher if not present:
   ```bash
   composer require drupal/hook_event_dispatcher
   drush en hook_event_dispatcher core_event_dispatcher -y
   ```

## Configuration

- No mandatory configuration is required for the default behaviour.
- Cron is used as a fallback; recommended frequency is 5 minutes.

## Usage scenarios

- Delete an inline image from Admin → Content → Files, then re‑upload the same filename in CKEditor. The original filename is reused without a suffix.
- If an inline image shows Status = Temporary and it is unused, it is cleaned up automatically without waiting for cron.

## Drush commands (admin tools)

These commands are optional utilities for administrators and support tasks. They’re safe to run any time.

```bash
# 1) Cleanup a specific filename in inline-images (admin-only)
 drush ihp-ckeditor-cleanup:cleanup-file <filename> [directory]
# Example: drush ihp-ckeditor-cleanup:cleanup-file example.jpg

# 2) Cleanup all temporary files older than the threshold (default 5 minutes)
 drush ihp-ckeditor-cleanup:cleanup-all

# 3) Check if a filename exists in a directory
 drush ihp-ckeditor-cleanup:check-file <filename> [directory]

# 4) Show performance statistics for smart-cron
 drush ihp-ckeditor-cleanup:performance-stats

# 5) Reset performance statistics
 drush ihp-ckeditor-cleanup:reset-stats

# 6) Show summary statistics about temporary/permanent files
 drush ihp-ckeditor-cleanup:stats
```

## Troubleshooting

- If a file still suffixes after delete, check the Files UI “Used in” column. If content truly references the file, the module will not purge usage to preserve content. Remove the embed in the node body, then delete the file.
- Inspect logs at Reports → Recent log messages, filter by type `ihp_ckeditor_cleanup`.

## Security and performance

- The module prefers safe deletion and will not remove a file that is genuinely in use by content.
- Usage purge only occurs after verifying no live references exist.
- Minimal cache operations: only file entity cache is reset.

## Limitations

- Reference scanning currently targets node body fields (typical CKEditor usage). If you embed images in other fields or custom text columns, extend `findFileReferences()` accordingly.

## Author

- Isuru Raveen <isururaveen4520@gmail.com>



#!/bin/bash

# Define an array of modules and their versions
modules=(
  "drupal/anchor_link:^2.7"
  'drupal/backup_migrate:^5.0'
  'drupal/better_exposed_filters:^6.0'
  'drupal/blazy:^3.0'
  'drupal/ckeditor_accordion:^2.2'
  'drupal/content_type_clone:^1.1'
  'drupal/crop:^2.4'
  'drupal/devel:^5.0'
  'drupal/easy_breadcrumb:^2.0'
  'drupal/entity_browser:^2.10'
  'drupal/entity_browser_enhanced:^2.0'
  'drupal/fakeobjects:^1.2'
  'drupal/field_tools:^1.0@alpha'
  'drupal/file_delete:^2.0'
  'drupal/filefield_paths:^1.0@beta'
  'drupal/focal_point:^2.1'
  'drupal/image_slider:^1.3'
  'drupal/inline_entity_form:^3.0@RC'
  'drupal/jquery_ui:^1.7'
  'drupal/jquery_ui_button:^2.1'
  'drupal/jquery_ui_checkboxradio:^2.1'
  'drupal/jquery_ui_controlgroup:^2.1'
  'drupal/jquery_ui_datepicker:^2.0'
  'drupal/jquery_ui_dialog:^2.0'
  'drupal/jquery_ui_draggable:^2.1'
  'drupal/jquery_ui_resizable:^2.1'
  'drupal/jquery_ui_slider:^2.1'
  'drupal/jquery_ui_touch_punch:^1.1'
  'drupal/layout_custom_section_classes:^2.0'
  'drupal/lb_anchor_nav:^1.0'
  'drupal/libraries:^4.0'
  'drupal/media_duplicates:^2.0'
  'drupal/menu_breadcrumb:^2.0@alpha'
  'drupal/migrate_source_csv:^3.6'
  'drupal/migrate_tools:^6.0'
  'drupal/path_redirect_import:^2.0'
  'drupal/pathauto:^1.13'
  'drupal/redirect:^1.10'
  'drupal/serial:^2.0@beta'
  'drupal/slick:^3.0'
  'drupal/slick_views:^3.0'
  'drupal/migrate_tools:^6.0'
  'drupal/social_media:^2.0'
  'drupal/table_of_contents:^2.0'
  'drupal/token:^1.15'
  'drupal/twig_tweak:^3.3'
  'drupal/views_year_filter:^2.1'
)

# Add each module to composer.json without installing (using --no-update)
for module in "${modules[@]}"; do
  echo "Adding $module to composer.json..."
  ddev composer require "$module" --no-update

  # Check if the addition was successful
  if [ $? -ne 0 ]; then
    echo "Error adding $module to composer.json. Exiting."
    exit 1
  fi
done

# Run composer install to install all added dependencies
echo "Installing all dependencies from composer.json..."
ddev composer update
ddev composer install
# Check if composer install was successful
if [ $? -eq 0 ]; then
  echo "All dependencies have been installed successfully!"
else
  echo "Error during composer install. Exiting."
  exit 1
fi


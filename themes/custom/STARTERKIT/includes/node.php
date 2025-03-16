<?php

function STARTERKIT_preprocess_node__vacancy__full(&$variables)
{
    if ($variables['node']->bundle() == 'vacancy') {
        $node = $variables['node'];

        // Get the title
        $variables['title'] = $node->getTitle();

        // Get the created time (timestamp)
        $created_timestamp = $node->getCreatedTime();

        // Format the timestamp into a readable date format
        $variables['created_date'] = \Drupal::service('date.formatter')->format($created_timestamp, 'custom', 'd M Y h:i A');

        // Get the Description
      $job_description_view = $node->get('field_job_description')->view([
        'label' => 'hidden',
        'type' => 'full_html'
      ]);

      $variables['job_description'] = \Drupal::service('renderer')->renderPlain($job_description_view);

      // Get the Employment type
        $variables['employment_type'] = $node->get('field_employement_type')->value;

        // Get the Department
        if ($node->hasField('field_department') && !$node->get('field_department')->isEmpty()) {
          $department_entity = $node->get('field_department')->entity;
          if ($department_entity) {
            $variables['department'] = $department_entity->label();
          } else {
            $variables['department'] = '';
          }
        } else {
          $variables['department'] = ''; // handle empty field gracefully
        }

        $variables['employment_type'] = $node->get('field_employement_type')->value;

        // Get the Webform entity from the field
        if ($node->hasField('field_application_form') && !$node->get('field_application_form')->isEmpty()) {
            $webform = $node->get('field_application_form')->entity;

            if ($webform) {
                $webform_id = $webform->id();

                // Load the Webform entity separately
                $webform_entity = \Drupal::entityTypeManager()->getStorage('webform')->load($webform_id);

                // Generate the render array
                $webform_view = \Drupal::entityTypeManager()->getViewBuilder('webform')->view($webform_entity);

                // Render the Webform
                $variables['application_form'] = \Drupal::service('renderer')->render($webform_view);
            }
        }
    }
}



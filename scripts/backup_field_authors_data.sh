#!/bin/bash

# Get the directory where the script is located
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"

# Define the output file inside the script's directory
OUTPUT_FILE="$SCRIPT_DIR/field_data_backup.json"

# Run the Drush command to extract field data and save it to a JSON file
vdrush php-eval "
\$nodes = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'publications']);
\$data = [];
foreach (\$nodes as \$node) {
    \$data[\$node->id()] = \$node->get('field_authors_')->getValue();
}
file_put_contents('$OUTPUT_FILE', json_encode(\$data));
"

# Check if the command was successful
if [ $? -eq 0 ]; then
    echo "Backup successfully created: $OUTPUT_FILE"
else
    echo "Error: Failed to create backup" >&2
    exit 1
fi

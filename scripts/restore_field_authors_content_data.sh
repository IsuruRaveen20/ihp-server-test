#!/bin/bash

# Get the directory where the script is located
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"

# Define the input file inside the script's directory
INPUT_FILE="$SCRIPT_DIR/field_data_backup.json"

# Check if the backup file exists
if [ ! -f "$INPUT_FILE" ]; then
    echo "Error: Backup file $INPUT_FILE not found!" >&2
    exit 1
fi

# Run the Drush command to restore field data from the JSON file
vdrush php-eval "
\$data = json_decode(file_get_contents('$INPUT_FILE'), TRUE);
if (\$data === NULL) {
    throw new \Exception('Error: Failed to parse JSON from $INPUT_FILE');
}
\$nodes = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'publications']);
foreach (\$nodes as \$node) {
    if (isset(\$data[\$node->id()])) {
        \$node->set('field_authors_content', \$data[\$node->id()]);
        \$node->save();
    }
}
"

# Check if the command was successful
if [ $? -eq 0 ]; then
    echo "Field data successfully restored from $INPUT_FILE"
else
    echo "Error: Failed to restore field data" >&2
    exit 1
fi

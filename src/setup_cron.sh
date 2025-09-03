#!/bin/bash

# Setup CRON job for Task Scheduler
# This script automatically configures a CRON job to run every hour

# Get the current directory path
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CRON_FILE="$SCRIPT_DIR/cron.php"

# Check if cron.php exists
if [ ! -f "$CRON_FILE" ]; then
    echo "Error: cron.php not found in $SCRIPT_DIR"
    exit 1
fi

# Get the PHP executable path
PHP_PATH=$(which php)
if [ -z "$PHP_PATH" ]; then
    echo "Error: PHP not found in PATH"
    exit 1
fi

echo "Setting up CRON job for Task Scheduler..."
echo "Script directory: $SCRIPT_DIR"
echo "PHP path: $PHP_PATH"

# Create the cron command
CRON_COMMAND="0 * * * * $PHP_PATH $CRON_FILE >> $SCRIPT_DIR/cron.log 2>&1"

# Check if the cron job already exists
if crontab -l 2>/dev/null | grep -q "$CRON_FILE"; then
    echo "CRON job already exists for this script."
    echo "Current crontab entries:"
    crontab -l | grep "$CRON_FILE"
else
    # Add the cron job
    (crontab -l 2>/dev/null; echo "$CRON_COMMAND") | crontab -
    
    if [ $? -eq 0 ]; then
        echo "CRON job successfully added!"
        echo "Command: $CRON_COMMAND"
        echo ""
        echo "The cron job will:"
        echo "- Run every hour (at minute 0)"
        echo "- Execute $CRON_FILE"
        echo "- Log output to $SCRIPT_DIR/cron.log"
        echo ""
        echo "To verify the cron job was added, run: crontab -l"
        echo "To remove the cron job later, run: crontab -e"
    else
        echo "Error: Failed to add CRON job"
        exit 1
    fi
fi

# Make cron.php executable
chmod +x "$CRON_FILE"

# Create initial log file
touch "$SCRIPT_DIR/cron.log"
chmod 644 "$SCRIPT_DIR/cron.log"

echo ""
echo "Setup complete!"
echo ""
echo "Manual testing:"
echo "- To test the cron script manually: $PHP_PATH $CRON_FILE"
echo "- To view cron log: tail -f $SCRIPT_DIR/cron.log"
echo "- To list current cron jobs: crontab -l"

# Test the cron script
echo ""
echo "Testing cron script..."
$PHP_PATH "$CRON_FILE"

if [ $? -eq 0 ]; then
    echo "Cron script test successful!"
else
    echo "Warning: Cron script test failed. Check the script for errors."
fi
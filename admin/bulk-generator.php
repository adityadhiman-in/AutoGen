<?php

/**
 * Bulk Alt Text Generator Page
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap aatg-wrap">
    <h1><?php _e('Bulk Alt Text Generator', 'auto-alt-text-generator'); ?></h1>

    <div class="aatg-bulk-generator">
        <!-- Instructions -->
        <div class="aatg-bulk-instructions">
            <p>
                <?php _e('Use this tool to scan and generate alt text for existing images in your media library that are missing alt text.', 'auto-alt-text-generator'); ?>
            </p>
        </div>

        <!-- Action Buttons -->
        <div class="aatg-bulk-actions">
            <button type="button" id="aatg-scan-btn" class="button button-primary">
                <span class="dashicons dashicons-search"></span>
                <?php _e('Scan Images', 'auto-alt-text-generator'); ?>
            </button>

            <button type="button" id="aatg-generate-btn" class="button button-secondary" disabled>
                <span class="dashicons dashicons-admin-generate"></span>
                <?php _e('Generate ALT Text', 'auto-alt-text-generator'); ?>
            </button>

            <button type="button" id="aatg-apply-btn" class="button button-success" disabled>
                <span class="dashicons dashicons-yes"></span>
                <?php _e('Apply Changes', 'auto-alt-text-generator'); ?>
            </button>

            <button type="button" id="aatg-refresh-btn" class="button">
                <span class="dashicons dashicons-update"></span>
                <?php _e('Refresh', 'auto-alt-text-generator'); ?>
            </button>
        </div>

        <!-- Progress Section -->
        <div class="aatg-progress-wrapper" style="display: none;">
            <div class="aatg-progress-bar">
                <div class="aatg-progress-fill"></div>
            </div>
            <p class="aatg-progress-text">0%</p>
            <p class="aatg-progress-status"></p>
        </div>

        <!-- Results Table -->
        <div class="aatg-results-wrapper" style="display: none;">
            <h2><?php _e('Images Without ALT Text', 'auto-alt-text-generator'); ?></h2>
            <p class="aatg-results-count"></p>

            <table class="widefat fixed striped aatg-results-table">
                <thead>
                    <tr>
                        <th class="check-column">
                            <input type="checkbox" id="aatg-select-all" />
                        </th>
                        <th><?php _e('Image', 'auto-alt-text-generator'); ?></th>
                        <th><?php _e('Filename', 'auto-alt-text-generator'); ?></th>
                        <th><?php _e('Current ALT', 'auto-alt-text-generator'); ?></th>
                        <th><?php _e('Generated ALT', 'auto-alt-text-generator'); ?></th>
                        <th><?php _e('Status', 'auto-alt-text-generator'); ?></th>
                    </tr>
                </thead>
                <tbody id="aatg-results-body">
                    <!-- Results will be populated via JavaScript -->
                </tbody>
            </table>

            <div class="aatg-bulk-actions-bottom">
                <button type="button" id="aatg-apply-selected-btn" class="button button-success" disabled>
                    <?php _e('Apply Selected', 'auto-alt-text-generator'); ?>
                </button>
            </div>
        </div>

        <!-- No Results Message -->
        <div class="aatg-no-results" style="display: none;">
            <div class="notice notice-success inline">
                <p>
                    <span class="dashicons dashicons-yes-alt"></span>
                    <?php _e('All images have alt text! No images need processing.', 'auto-alt-text-generator'); ?>
                </p>
            </div>
        </div>

        <!-- Error Message -->
        <div class="aatg-error-message" style="display: none;">
            <div class="notice notice-error inline">
                <p></p>
            </div>
        </div>
    </div>
</div>
<?php

/**
 * Admin Dashboard Page
 * 
 * Displays plugin overview, statistics, and quick actions
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap aatg-wrap">
    <h1><?php _e('Auto Alt Text Generator', 'auto-alt-text-generator'); ?></h1>

    <div class="aatg-dashboard">
        <!-- Statistics Cards -->
        <div class="aatg-stats-row">
            <div class="aatg-stat-card">
                <div class="aatg-stat-icon">
                    <span class="dashicons dashicons-format-image"></span>
                </div>
                <div class="aatg-stat-content">
                    <h3><?php _e('Total Images', 'auto-alt-text-generator'); ?></h3>
                    <div class="aatg-stat-number"><?php echo number_format($stats['total']); ?></div>
                </div>
            </div>

            <div class="aatg-stat-card aatg-stat-success">
                <div class="aatg-stat-icon">
                    <span class="dashicons dashicons-yes-alt"></span>
                </div>
                <div class="aatg-stat-content">
                    <h3><?php _e('With ALT Text', 'auto-alt-text-generator'); ?></h3>
                    <div class="aatg-stat-number"><?php echo number_format($stats['with_alt']); ?></div>
                </div>
            </div>

            <div class="aatg-stat-card aatg-stat-warning">
                <div class="aatg-stat-icon">
                    <span class="dashicons dashicons-warning"></span>
                </div>
                <div class="aatg-stat-content">
                    <h3><?php _e('Missing ALT Text', 'auto-alt-text-generator'); ?></h3>
                    <div class="aatg-stat-number"><?php echo number_format($stats['without_alt']); ?></div>
                </div>
            </div>

            <div class="aatg-stat-card <?php echo $stats['score'] >= 90 ? 'aatg-stat-success' : ($stats['score'] >= 60 ? 'aatg-stat-warning' : 'aatg-stat-danger'); ?>">
                <div class="aatg-stat-icon">
                    <span class="dashicons dashicons-chart-bar"></span>
                </div>
                <div class="aatg-stat-content">
                    <h3><?php _e('SEO Score', 'auto-alt-text-generator'); ?></h3>
                    <div class="aatg-stat-number"><?php echo $stats['score']; ?>%</div>
                </div>
            </div>
        </div>

        <!-- Score Indicator -->
        <div class="aatg-score-indicator">
            <?php
            $score_class = $stats['score'] >= 90 ? 'good' : ($stats['score'] >= 60 ? 'needs-improvement' : 'poor');
            $score_icon = $stats['score'] >= 90 ? '🟢' : ($stats['score'] >= 60 ? '🟡' : '🔴');
            ?>
            <div class="aatg-score-badge <?php echo $score_class; ?>">
                <span class="aatg-score-icon"><?php echo $score_icon; ?></span>
                <span class="aatg-score-text">
                    <?php if ($stats['score'] >= 90): ?>
                        <?php _e('Good - Keep it up!', 'auto-alt-text-generator'); ?>
                    <?php elseif ($stats['score'] >= 60): ?>
                        <?php _e('Needs Improvement', 'auto-alt-text-generator'); ?>
                    <?php else: ?>
                        <?php _e('Poor - Needs attention', 'auto-alt-text-generator'); ?>
                    <?php endif; ?>
                </span>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="aatg-quick-actions">
            <h2><?php _e('Quick Actions', 'auto-alt-text-generator'); ?></h2>
            <div class="aatg-actions-grid">
                <a href="<?php echo admin_url('admin.php?page=auto-alt-text-generator-bulk'); ?>" class="aatg-action-card">
                    <span class="dashicons dashicons-update"></span>
                    <h3><?php _e('Bulk Generator', 'auto-alt-text-generator'); ?></h3>
                    <p><?php _e('Scan and generate alt text for existing images', 'auto-alt-text-generator'); ?></p>
                </a>

                <a href="<?php echo admin_url('admin.php?page=auto-alt-text-generator-settings'); ?>" class="aatg-action-card">
                    <span class="dashicons dashicons-admin-settings"></span>
                    <h3><?php _e('Settings', 'auto-alt-text-generator'); ?></h3>
                    <p><?php _e('Configure plugin options', 'auto-alt-text-generator'); ?></p>
                </a>

                <div class="aatg-action-card aatg-refresh-stats">
                    <span class="dashicons dashicons-refresh"></span>
                    <h3><?php _e('Refresh Stats', 'auto-alt-text-generator'); ?></h3>
                    <p><?php _e('Update dashboard statistics', 'auto-alt-text-generator'); ?></p>
                </div>
            </div>
        </div>

        <!-- Progress Section (Hidden by default, shown when bulk processing) -->
        <div class="aatg-progress-section" style="display: none;">
            <h2><?php _e('Processing', 'auto-alt-text-generator'); ?></h2>
            <div class="aatg-progress-bar">
                <div class="aatg-progress-fill"></div>
            </div>
            <p class="aatg-progress-text">0%</p>
        </div>
    </div>
</div>
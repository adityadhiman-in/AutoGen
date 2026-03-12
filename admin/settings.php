<?php

/**
 * Plugin Settings Page
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap aatg-wrap">
    <h1><?php _e('Auto Alt Text Generator - Settings', 'auto-alt-text-generator'); ?></h1>

    <form method="post" class="aatg-settings-form">
        <?php wp_nonce_field('aatg_settings_nonce'); ?>

        <!-- General Settings -->
        <div class="aatg-settings-section">
            <h2><?php _e('General Settings', 'auto-alt-text-generator'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <?php _e('Auto Generate on Upload', 'auto-alt-text-generator'); ?>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" name="auto_generate" value="1" <?php checked($settings['auto_generate'], 1); ?> />
                            <?php _e('Automatically generate alt text when images are uploaded', 'auto-alt-text-generator'); ?>
                        </label>
                        <p class="description"><?php _e('When enabled, alt text will be generated automatically for new image uploads.', 'auto-alt-text-generator'); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <?php _e('Generation Method', 'auto-alt-text-generator'); ?>
                    </th>
                    <td>
                        <select name="generation_method">
                            <option value="filename" <?php selected($settings['generation_method'], 'filename'); ?>>
                                <?php _e('Filename Based', 'auto-alt-text-generator'); ?>
                            </option>
                            <option value="title" <?php selected($settings['generation_method'], 'title'); ?>>
                                <?php _e('Title Based', 'auto-alt-text-generator'); ?>
                            </option>
                        </select>
                        <p class="description">
                            <?php _e('Filename Based: Converts the image filename into readable text', 'auto-alt-text-generator'); ?><br>
                            <?php _e('Title Based: Uses the WordPress image title if available', 'auto-alt-text-generator'); ?>
                        </p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <?php _e('Max ALT Length', 'auto-alt-text-generator'); ?>
                    </th>
                    <td>
                        <input type="number" name="max_alt_length" value="<?php echo esc_attr($settings['max_alt_length']); ?>" min="50" max="200" class="small-text" />
                        <span><?php _e('characters', 'auto-alt-text-generator'); ?></span>
                        <p class="description"><?php _e('Recommended: 80-120 characters for optimal SEO and accessibility.', 'auto-alt-text-generator'); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Advanced Settings -->
        <div class="aatg-settings-section">
            <h2><?php _e('Advanced Settings', 'auto-alt-text-generator'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <?php _e('Remove Numbers from Filename', 'auto-alt-text-generator'); ?>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" name="remove_numbers" value="1" <?php checked($settings['remove_numbers'], 1); ?> />
                            <?php _e('Remove numbers from filenames when generating alt text', 'auto-alt-text-generator'); ?>
                        </label>
                        <p class="description">
                            <?php _e('Example: blue-shoes-123.jpg → Blue shoes', 'auto-alt-text-generator'); ?>
                        </p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <?php _e('WooCommerce Support', 'auto-alt-text-generator'); ?>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" name="woocommerce_support" value="1" <?php checked($settings['woocommerce_support'], 1); ?> />
                            <?php _e('Enable WooCommerce product image alt text generation', 'auto-alt-text-generator'); ?>
                        </label>
                        <p class="description">
                            <?php _e('When enabled, product images will use the product name and attributes for alt text.', 'auto-alt-text-generator'); ?>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Save Button -->
        <p class="submit">
            <input type="submit" name="aatg_save_settings" class="button button-primary" value="<?php _e('Save Settings', 'auto-alt-text-generator'); ?>" />
        </p>
    </form>

    <!-- Plugin Info -->
    <div class="aatg-plugin-info">
        <h3><?php _e('About This Plugin', 'auto-alt-text-generator'); ?></h3>
        <p>
            <strong><?php _e('Version:', 'auto-alt-text-generator'); ?></strong> <?php echo AATG_VERSION; ?>
        </p>
        <p>
            <?php _e('Auto Alt Text Generator helps you create SEO-optimized alt text for your images automatically, improving both search engine rankings and accessibility.', 'auto-alt-text-generator'); ?>
        </p>
    </div>
</div>
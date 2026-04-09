<?php
if (! defined('ABSPATH')) {
    exit;
}

class DPUM_Manager
{
    private $option_name = 'dpum_disabled_plugins';
    private $core_option = 'dpum_disable_core';
    private $cap = 'manage_options';

    public function __construct()
    {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);

        add_filter('site_transient_update_plugins', [$this, 'filter_plugin_updates']);
        add_filter('pre_site_transient_update_plugins', [$this, 'filter_plugin_updates']);
        add_filter('pre_site_transient_update_core', [$this, 'filter_core_updates']);

        add_action('admin_head', [$this, 'hide_forminator_update_row']);

        add_filter('plugin_action_links_' . plugin_basename(DPUM_PATH . 'disable-plugin-updates-manager.php'), [$this, 'plugin_action_links']);
    }

    public function hide_forminator_update_row()
    {
        $screen = get_current_screen();
        if (! $screen || $screen->id !== 'plugins') {
            return;
        }
        $disabled = get_option($this->option_name, []);
        $forminator_slug = 'forminator/forminator.php';
        if (empty($disabled[$forminator_slug])) {
            return;
        }
?>
        <style>
            tr[data-plugin="<?php echo esc_attr($forminator_slug); ?>"]+tr.plugin-update-tr {
                display: none !important;
            }
        </style>
    <?php
    }



    public function add_admin_menu()
    {
        add_options_page(
            'Disable Plugin Updates',
            'Disable Plugin Updates',
            $this->cap,
            'dpum-settings',
            [$this, 'settings_page']
        );
    }

    public function register_settings()
    {
        register_setting('dpum_group', $this->option_name, [$this, 'sanitize_plugins']);
        register_setting('dpum_group', $this->core_option, ['type' => 'integer', 'sanitize_callback' => 'absint', 'default' => 0]);
    }

    public function enqueue_assets($hook)
    {
        if ($hook === 'settings_page_dpum-settings') {
            wp_enqueue_style('dpum-admin', DPUM_URL . 'assets/css/admin.css', [], DPUM_VERSION);
            wp_enqueue_script('dpum-admin', DPUM_URL . 'assets/js/admin.js', ['jquery'], DPUM_VERSION, true);
        }
    }

    public function sanitize_plugins($input)
    {
        if (! is_array($input)) {
            return [];
        }

        if (! function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $all = get_plugins();
        $out = [];

        foreach ($input as $file => $val) {
            if (isset($all[$file])) {
                $out[$file] = 1;
            }
        }
        return $out;
    }

    public function settings_page()
    {
        if (! current_user_can($this->cap)) {
            wp_die(esc_html__('Insufficient permissions', 'dpum'));
        }

        if (! function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $all_plugins   = get_plugins();
        $disabled      = get_option($this->option_name, []);
        $core_disabled = get_option($this->core_option, 0);
    ?>
        <div class="wrap">
            <h1><?php esc_html_e('Disable Plugin Updates', 'dpum'); ?></h1>
            <form method="post" action="options.php">
                <?php settings_fields('dpum_group'); ?>
                <table class="form-table">
                    <tr valign="top">
                        <th scope="row"><?php esc_html_e('Disable updates for plugins', 'dpum'); ?></th>
                        <td>
                            <fieldset>
                                <?php foreach ($all_plugins as $file => $data) : ?>
                                    <label class="dpum-plugin">
                                        <input type="checkbox" name="<?php echo esc_attr($this->option_name); ?>[<?php echo esc_attr($file); ?>]" value="1" <?php checked(! empty($disabled[$file])); ?> />
                                        <strong><?php echo esc_html($data['Name']); ?></strong>
                                        <span class="version">v<?php echo esc_html($data['Version']); ?></span>
                                    </label><br>
                                <?php endforeach; ?>
                            </fieldset>
                        </td>
                    </tr>
                    <tr valign="top">
                        <th scope="row"><?php esc_html_e('Disable WordPress core updates', 'dpum'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr($this->core_option); ?>" value="1" <?php checked($core_disabled); ?> />
                                <?php esc_html_e('Disable WP core update checks.', 'dpum'); ?>
                            </label>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
<?php
    }

    public function filter_plugin_updates($transient)
    {
        if (empty($transient) || ! is_object($transient)) {
            return $transient;
        }
        $disabled = get_option($this->option_name, []);
        if (! empty($disabled) && is_array($disabled)) {
            foreach ($disabled as $file => $v) {
                unset($transient->response[$file]);
            }
        }
        return $transient;
    }

    public function filter_core_updates($value)
    {
        return get_option($this->core_option, 0) ? null : $value;
    }

    public function plugin_action_links($links)
    {
        $settings_link = '<a href="' . esc_url(admin_url('options-general.php?page=dpum-settings')) . '">' . esc_html__('Settings', 'dpum') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }
}

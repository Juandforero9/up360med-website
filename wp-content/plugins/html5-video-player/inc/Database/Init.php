<?php
namespace H5VP\Database;

use H5VP\Database\Table;

if (!defined('ABSPATH'))
    exit; // Exit if accessed directly

class Init
{

    public static function get_tables()
    {
        return [
            Videos::class
        ];
    }

    public function register()
    {
        self::install();
    }

    /**
     * Install / upgrade every custom table. Hooked to register_activation_hook
     * so the schema work happens once at activation, not on every request.
     */
    public static function install()
    {
        foreach (self::get_tables() as $class) {
            $table = self::instantiate($class);
            if (method_exists($table, 'install')) {
                $table->install();
            }
        }
        if (defined('H5VP_VER')) {
            update_option('h5vp_db_version', H5VP_VER, false);
        }
    }

    /**
     * Activation: on a network-wide activation every site gets its table, not only the main site
     * (front-end pages of the other sites would otherwise query a table that does not exist yet).
     *
     * @param bool $network_wide Whether the plugin is activated for the whole network.
     */
    public static function activate($network_wide = false)
    {
        if (is_multisite() && $network_wide) {
            foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $site_id) {
                switch_to_blog($site_id);
                self::install();
                restore_current_blog();
            }
            return;
        }
        self::install();
    }

    /**
     * A site added to a network where the plugin is active network-wide gets its table too.
     *
     * @param \WP_Site $site New site.
     */
    public static function install_new_site($site)
    {
        if (!function_exists('is_plugin_active_for_network')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        if (!defined('H5VP_PLUGIN_FILE_BASENAME') || !is_plugin_active_for_network(H5VP_PLUGIN_FILE_BASENAME)) {
            return;
        }
        switch_to_blog($site->blog_id);
        self::install();
        restore_current_blog();
    }

    /**
     * Run pending schema upgrades after a plugin update. Cheap no-op once the
     * stored DB version matches the current plugin version. Hooked to
     * admin_init so the front-end never pays for the check.
     */
    public static function maybe_upgrade()
    {
        if (defined('H5VP_VER') && get_option('h5vp_db_version') === H5VP_VER) {
            return;
        }
        self::install();
    }


    private static function instantiate($class)
    {
        return new $class(new Table);
    }
}

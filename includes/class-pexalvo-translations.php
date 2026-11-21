<?php
/**
 * Install the catalogs shipped in the plugin ZIP in WordPress's language directory.
 * The bundled files are installation resources, never a runtime translation path.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PEXALVO_Translations {
    private static $installation_failed = false;

    public static function maybe_install() {
        if ( ! current_user_can( 'install_plugins' ) ) {
            return;
        }
        if ( PEXALVO_VERSION === get_site_option( 'pexalvo_translation_version' ) && wp_normalize_path( WP_LANG_DIR ) === get_site_option( 'pexalvo_translation_directory' ) ) {
            return;
        }
        self::install();
    }

    /** Activation and the first administrator request after an update share this installer. */
    public static function install() {
        global $wp_filesystem, $wp_textdomain_registry;

        require_once ABSPATH . 'wp-admin/includes/file.php';
        self::$installation_failed = true;
        if ( ! $wp_filesystem && ! WP_Filesystem( false, dirname( WP_LANG_DIR ) ) ) {
            return false;
        }

        $source = $wp_filesystem->find_folder( PEXALVO_PATH . 'resources/translations/' );
        $parent = $wp_filesystem->find_folder( dirname( WP_LANG_DIR ) );
        if ( ! $source || ! $parent ) {
            return false;
        }
        $language_directory = trailingslashit( $parent ) . basename( WP_LANG_DIR );
        $destination = $language_directory . '/plugins/';
        foreach ( array( $language_directory, $destination ) as $directory ) {
            if ( ! $wp_filesystem->is_dir( $directory ) && ! $wp_filesystem->mkdir( $directory, FS_CHMOD_DIR ) ) {
                return false;
            }
        }

        // Fixed filenames prevent this installer from touching another plugin's catalogs.
        $files = array( 'pexalvo-side-cart.pot' );
        foreach ( array( 'fr_FR', 'fr_CA', 'en_US' ) as $locale ) {
            foreach ( array( 'po', 'mo', 'l10n.php' ) as $extension ) {
                $files[] = 'pexalvo-side-cart-' . $locale . '.' . $extension;
            }
        }
        foreach ( $files as $file ) {
            if ( ! $wp_filesystem->is_file( $source . $file ) ) {
                return false;
            }
        }
        foreach ( $files as $file ) {
            $target = $destination . $file;
            $temporary = $target . '.pexalvo-tmp';
            if ( ! $wp_filesystem->copy( $source . $file, $temporary, true, FS_CHMOD_FILE ) ) {
                $wp_filesystem->delete( $temporary );
                return false;
            }
            if ( ! $wp_filesystem->move( $temporary, $target, true ) ) {
                $wp_filesystem->delete( $temporary );
                return false;
            }
            if ( str_ends_with( $file, '.php' ) ) {
                wp_opcache_invalidate( WP_LANG_DIR . '/plugins/' . $file, true );
            }
        }

        update_site_option( 'pexalvo_translation_version', PEXALVO_VERSION );
        update_site_option( 'pexalvo_translation_directory', wp_normalize_path( WP_LANG_DIR ) );
        wp_cache_delete( md5( WP_LANG_DIR . '/plugins/' ), 'translation_files' );
        if ( $wp_textdomain_registry && method_exists( $wp_textdomain_registry, 'set_custom_path' ) ) {
            $wp_textdomain_registry->set_custom_path( 'pexalvo-side-cart', WP_LANG_DIR . '/plugins' );
        }
        // Reloadable unloading keeps native file objects in memory on recent WordPress.
        // Discard this domain's old catalog objects after replacing the files on disk.
        if ( class_exists( 'WP_Translation_Controller' ) ) {
            WP_Translation_Controller::get_instance()->unload_textdomain( 'pexalvo-side-cart' );
        }
        unload_textdomain( 'pexalvo-side-cart', true );
        self::$installation_failed = false;
        return true;
    }

    public static function installation_notice() {
        $screen = get_current_screen();
        if ( ! self::$installation_failed || ! current_user_can( 'install_plugins' ) || ! $screen || 'woocommerce_page_pexalvo-side-cart' !== $screen->id ) {
            return;
        }
        echo '<div class="notice notice-warning"><p>' . esc_html( sprintf(
            /* translators: %s: WordPress plugin language directory. */
            __( 'Pexalvo Side Cart could not install its included translations in %s. Check this folder\'s write permissions, then reload this page.', 'pexalvo-side-cart' ),
            WP_LANG_DIR . '/plugins/'
        ) ) . '</p></div>';
    }
}

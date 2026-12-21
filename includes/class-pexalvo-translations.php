<?php
/**
 * Install the catalogs shipped in the plugin ZIP in WordPress's language directory.
 * The bundled files are installation resources, never a runtime translation path.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PEXALVO_Translations {
    private const LOCALES = array( 'fr_FR', 'fr_CA', 'en_US' );
    private static bool $installation_failed = false;

    public static function maybe_install(): void {
        if ( ! current_user_can( 'install_plugins' ) ) {
            return;
        }
        $state = get_site_option( 'pexalvo_translation_state', array() );
        if (
            PEXALVO_VERSION === get_site_option( 'pexalvo_translation_version' ) &&
            wp_normalize_path( WP_LANG_DIR ) === get_site_option( 'pexalvo_translation_directory' ) &&
            ( $state['files'] ?? null ) === self::catalog_snapshot()
        ) {
            return;
        }
        self::install();
    }

    /** @return list<string> */
    private static function catalog_files(): array {
        // Fixed filenames prevent this installer from touching another plugin's catalogs.
        $files = array( 'pexalvo-side-cart.pot' );
        foreach ( self::LOCALES as $locale ) {
            foreach ( array( 'po', 'mo', 'l10n.php' ) as $extension ) {
                $files[] = 'pexalvo-side-cart-' . $locale . '.' . $extension;
            }
        }
        return $files;
    }

    /** @return array<string, array{int|false, int|false}> */
    private static function catalog_snapshot(): array {
        $snapshot = array();
        foreach ( self::catalog_files() as $file ) {
            $path = WP_LANG_DIR . '/plugins/' . $file;
            clearstatcache( true, $path );
            // Missing formats are expected with some external packs. A later change triggers reconciliation.
            if ( is_file( $path ) ) {
                $snapshot[$file] = array( filemtime( $path ), filesize( $path ) );
            }
        }
        return $snapshot;
    }

    /** @return string|false|null */
    private static function catalog_hash( string $path ) {
        global $wp_filesystem;

        if ( ! $wp_filesystem->exists( $path ) ) {
            return null;
        }
        $contents = $wp_filesystem->is_file( $path ) ? $wp_filesystem->get_contents( $path ) : false;
        return is_string( $contents ) ? hash( 'sha256', $contents ) : false;
    }

    /** @param string|null $previous_hash */
    private static function replace_catalog( string $source, string $target, $previous_hash ): bool {
        global $wp_filesystem;

        $temporary = $target . '.' . wp_generate_uuid4() . '.pexalvo-tmp';
        if (
            ! $wp_filesystem->copy( $source, $temporary, false, FS_CHMOD_FILE ) ||
            $previous_hash !== self::catalog_hash( $target ) ||
            ! $wp_filesystem->move( $temporary, $target, null !== $previous_hash )
        ) {
            $wp_filesystem->delete( $temporary );
            return false;
        }
        return true;
    }

    /** Activation and the first administrator request after an update share this installer. */
    public static function install(): bool {
        global $wp_filesystem, $wp_textdomain_registry;

        require_once ABSPATH . 'wp-admin/includes/file.php';
        self::$installation_failed = true;
        if ( ! $wp_filesystem && ! WP_Filesystem( false, dirname( WP_LANG_DIR ) ) ) {
            return false;
        }

        $resources = $wp_filesystem->find_folder( PEXALVO_PATH . 'resources/' );
        $parent = $wp_filesystem->find_folder( dirname( WP_LANG_DIR ) );
        if ( ! $resources || ! $parent ) {
            return false;
        }
        $resources = trailingslashit( $resources );
        $source = $resources . 'translations/';
        $language_directory = trailingslashit( $parent ) . basename( WP_LANG_DIR );
        $destination = $language_directory . '/plugins/';
        foreach ( array( $language_directory, $destination ) as $directory ) {
            if ( ! $wp_filesystem->is_dir( $directory ) && ! $wp_filesystem->mkdir( $directory, FS_CHMOD_DIR ) ) {
                return false;
            }
        }

        $state = get_site_option( 'pexalvo_translation_state', array() );
        $previous = wp_normalize_path( WP_LANG_DIR ) === get_site_option( 'pexalvo_translation_directory' ) ? ( $state['managed'] ?? array() ) : array();
        // The manifest identifies untouched catalogs shipped by earlier releases through 1.17.1.
        $manifest = $wp_filesystem->get_contents( $resources . 'translation-checksums.json' );
        $legacy = is_string( $manifest ) ? json_decode( $manifest, true ) : array();
        $bundled = array();
        $current = array();
        $managed = array();
        foreach ( self::catalog_files() as $file ) {
            $bundled[$file] = self::catalog_hash( $source . $file );
            $existing = self::catalog_hash( $destination . $file );
            if ( ! $bundled[$file] || false === $existing ) {
                return false;
            }
            $current[$file] = $existing;
            $managed[$file] = null !== $current[$file] && (
                $current[$file] === $bundled[$file] ||
                $current[$file] === ( $previous[$file] ?? null ) ||
                in_array( $current[$file], $legacy[$file] ?? array(), true )
            );
        }

        $blocked_php = array();
        foreach ( self::LOCALES as $locale ) {
            $mo = 'pexalvo-side-cart-' . $locale . '.mo';
            $php = 'pexalvo-side-cart-' . $locale . '.l10n.php';
            $external_mo = null !== $current[$mo] && ! $managed[$mo];
            if ( ! $external_mo ) {
                continue;
            }
            // WordPress prefers PHP catalogs. Let a site's external MO take precedence over our copy.
            $blocked_php[$php] = true;
            if ( $managed[$php] ) {
                $target = $destination . $php;
                if ( $current[$php] !== self::catalog_hash( $target ) || ! $wp_filesystem->delete( $target ) ) {
                    return false;
                }
                wp_opcache_invalidate( WP_LANG_DIR . '/plugins/' . $php, true );
            }
        }

        $installed = array();
        foreach ( $bundled as $file => $hash ) {
            if ( isset( $blocked_php[$file] ) || ( null !== $current[$file] && ! $managed[$file] ) ) {
                continue;
            }
            $installed[$file] = $hash;
            if ( $hash === $current[$file] ) {
                continue;
            }
            $target = $destination . $file;
            if ( ! self::replace_catalog( $source . $file, $target, $current[$file] ) ) {
                return false;
            }
            if ( str_ends_with( $file, '.php' ) ) {
                wp_opcache_invalidate( WP_LANG_DIR . '/plugins/' . $file, true );
            }
        }

        update_site_option( 'pexalvo_translation_state', array( 'managed' => $installed, 'files' => self::catalog_snapshot() ) );
        update_site_option( 'pexalvo_translation_version', PEXALVO_VERSION );
        update_site_option( 'pexalvo_translation_directory', wp_normalize_path( WP_LANG_DIR ) );
        wp_cache_delete( md5( WP_LANG_DIR . '/plugins/' ), 'translation_files' );
        if ( is_object( $wp_textdomain_registry ) && method_exists( $wp_textdomain_registry, 'set_custom_path' ) ) {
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

    public static function installation_notice(): void {
        $screen = get_current_screen();
        if ( ! self::$installation_failed || ! current_user_can( 'install_plugins' ) || ! $screen || ! in_array( $screen->id, array( 'toplevel_page_pexalvo-side-cart', 'woocommerce_page_pexalvo-side-cart' ), true ) ) {
            return;
        }
        echo '<div class="notice notice-warning"><p>' . esc_html( sprintf(
            /* translators: %s: WordPress plugin language directory. */
            __( 'Pexalvo Side Cart could not install its included translations in %s. Check this folder\'s write permissions, then reload this page.', 'pexalvo-side-cart' ),
            WP_LANG_DIR . '/plugins/'
        ) ) . '</p></div>';
    }
}

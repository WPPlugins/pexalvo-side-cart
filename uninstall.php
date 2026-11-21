<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) exit;

delete_site_option( 'pexalvo_translation_version' );
delete_site_option( 'pexalvo_translation_directory' );

$pexalvo_delete_site_options = static function() {
    delete_option( 'pexalvo_settings' );
    delete_option( 'pexalvo_version' );
};

if ( is_multisite() ) {
    $pexalvo_site_ids = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
    foreach ( $pexalvo_site_ids as $pexalvo_site_id ) {
        switch_to_blog( (int) $pexalvo_site_id );
        $pexalvo_delete_site_options();
        restore_current_blog();
    }
} else {
    $pexalvo_delete_site_options();
}

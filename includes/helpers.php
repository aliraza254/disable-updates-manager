<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function dpum_log( $msg ) {
    if ( WP_DEBUG === true ) {
        error_log( '[DPUM] ' . print_r( $msg, true ) );
    }
}

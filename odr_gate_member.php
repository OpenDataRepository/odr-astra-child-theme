<?php

/**
 * Member pass for the Apache gate.
 *
 * The Apache gate (BAN_SYSTEM.md in ODR) asks every visitor for a reCAPTCHA, and the pass it gives
 * them is tied to their address -- so iCloud Private Relay users, and phones changing networks,
 * were asked again and again, logged in or not.  Apache can't read WordPress's login cookie, so
 * while a user is logged in this sets a second cookie Apache can check: the member pass, good from
 * any address.  The signing is ODR's docs/server/bot-bans/gate/member_pass.php, which Apache names
 * in odr_gate_dir; on a site without the gate, nothing here does anything.
 *
 *   - logging in sets it;
 *   - any page a logged-in user loads renews it once it's past half its life (member_pass_hours in
 *     the gate's gate.ini, two weeks by default);
 *   - logging out deletes it.
 */


/**
 * The gate's member-pass settings for this request, or null when the site isn't behind the gate.
 *
 * @return array|null
 */
function odr_gm_context() {
    if ( !function_exists( 'odr_gate_member_context' ) ) {
        $dir = (string)( $_SERVER['odr_gate_dir'] ?? $_SERVER['REDIRECT_odr_gate_dir'] ?? '' );
        if ( $dir === '' || !is_file( $dir . '/member_pass.php' ) )
            return null;
        require_once $dir . '/member_pass.php';
    }
    return odr_gate_member_context( $_SERVER );
}


/**
 * Sets a new member pass.
 */
function odr_gm_issue() {
    $context = odr_gm_context();
    if ( $context === null || headers_sent() )
        return;

    list( $name, $value, $options ) = odr_gate_member_issue( $context );
    setcookie( $name, $value, $options );
    // So ODR, embedded in this same request by page-odr.php, sees it and doesn't set it again
    $_COOKIE[ $name ] = $value;
}


// Logging in: is_user_logged_in() isn't true yet during this request, so set it unconditionally
add_action( 'wp_login', 'odr_gm_issue', 10, 0 );

// Any page a logged-in user loads: renew it when it's missing or past half its life
add_action( 'init', function () {
    if ( !is_user_logged_in() )
        return;
    $context = odr_gm_context();
    if ( $context !== null && odr_gate_member_needs_renewal( $context, $_COOKIE ) )
        odr_gm_issue();
}, 20 );

// Logging out (or anything else that clears WordPress's login cookies)
add_action( 'clear_auth_cookie', function () {
    $context = odr_gm_context();
    if ( $context === null || headers_sent() )
        return;

    list( $name, $options ) = odr_gate_member_clear( $context );
    setcookie( $name, '', $options );
    unset( $_COOKIE[ $name ] );
} );

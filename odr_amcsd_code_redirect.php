<?php

/**
 * /odr/amcsd/<AMCSD code> -> the AMCSD record's cached static page.
 *
 * Other sites link to AMCSD records by their database_code_amcsd, e.g.
 * https://www.rruff.net/odr/amcsd/0015851.  ODR treats that as a search (its odr_search_immediate
 * route), which no longer finds the record.  Instead, when the code is a known AMCSD code and the
 * record has a cached page, the visitor is sent straight to that page: a static file, no search.
 *
 * Only a seven-digit code is caught.  Anything else under /odr/amcsd/ -- a mineral name, a code
 * that isn't on the list, a record without a cached page -- goes on to ODR exactly as before.
 *
 * The codes come from ODR's background_services (amcsd_codes.php and amcsd_codes_update.php in
 * <odr web>/uploads/IMA), and are read through the search gate's index (odr_search_gate.php), so
 * the site needs "Use name lists" and the ODR web directory set under Settings -> ODR Search Gate.
 *
 * Runs on init, so the redirect is decided before ODR is loaded.  No reCAPTCHA here: the cached
 * page costs nothing to serve, and the Apache gate has already checked the visitor.
 */

if ( function_exists( 'add_action' ) )
    add_action( 'init', 'odr_amcsd_code_redirect', 1 );

function odr_amcsd_code_redirect() {
    $method = isset( $_SERVER['REQUEST_METHOD'] ) ? (string)$_SERVER['REQUEST_METHOD'] : 'GET';
    if ( $method !== 'GET' && $method !== 'HEAD' )
        return;

    // The path only: a query string doesn't change which record is meant
    $path = (string)parse_url( isset( $_SERVER['REQUEST_URI'] ) ? (string)$_SERVER['REQUEST_URI'] : '', PHP_URL_PATH );
    if ( ! preg_match( '#^/odr/amcsd/(\d{7})/?$#i', $path, $match ) )
        return;

    if ( ! function_exists( 'odr_sg_lookup' ) || ! function_exists( 'odr_sg_cached_page_url' ) )
        return;

    $uuid = odr_sg_lookup( 'amcsd_codes', $match[1] );
    if ( $uuid === null )
        return;

    // A separate folder cache from the IMA pages': AMCSD's are in their own datatype's folder
    $cached = odr_sg_cached_page_url( $uuid, 'odr_sg_static_prefix_amcsd' );
    if ( $cached === null )
        return;

    if ( ! headers_sent() )
        header( 'X-ODR-Gate: amcsd-code' );
    // 302: where a cached page lives can change.  A logged-in visitor is sent on to the live
    //  record by the cached page itself.
    wp_redirect( $cached, 302 );
    exit;
}

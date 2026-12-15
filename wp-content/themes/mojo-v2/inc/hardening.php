<?php
/**
 * Durcissement léger (vérifications du 15/12/2026).
 *
 * - La route REST des comptes (/wp-json/wp/v2/users) ne liste plus les comptes aux
 *   visiteurs non connectés : elle donnait les identifiants des administrateurs.
 *   L'éditeur de blocs (connecté) n'est pas touché.
 * - Pages publiques : interdiction d'être affichées dans un cadre sur un autre site
 *   (X-Frame-Options), et accès caméra / micro / position refusé (Permissions-Policy).
 */

add_filter('rest_endpoints', function ($endpoints) {
    if (is_user_logged_in()) {
        return $endpoints;
    }
    foreach (array_keys($endpoints) as $route) {
        if (strpos($route, '/wp/v2/users') === 0) {
            unset($endpoints[$route]);
        }
    }
    return $endpoints;
});

add_action('send_headers', function () {
    if (is_admin() || headers_sent()) {
        return;
    }
    header('X-Frame-Options: SAMEORIGIN');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
});

<?php
/**
 * llms.txt de Yoast : chaque lien dans la langue de sa page (vérifications du 15/12/2026).
 *
 * Yoast régénère /llms.txt chaque semaine par une tâche planifiée. Hors navigation,
 * WPML calcule toutes les adresses dans la langue par défaut : les pages FR sortaient
 * avec l'adresse de leur version EN (ex. « À propos » → /about-us/).
 *
 * Pendant cette seule tâche, on recalcule le lien (et l'adresse canonique, que Yoast
 * utilise pour ses listes) dans la langue de chaque page. Les filtres sont retirés
 * à la fin de la tâche : rien ne change ailleurs sur le site.
 */

add_action('wpseo_llms_txt_population', 'mojo_llms_txt_add_filters', 1);
add_action('wpseo_llms_txt_population', 'mojo_llms_txt_remove_filters', PHP_INT_MAX);

function mojo_llms_txt_add_filters()
{
    add_filter('page_link', 'mojo_llms_txt_link', PHP_INT_MAX, 2);
    add_filter('post_link', 'mojo_llms_txt_link', PHP_INT_MAX, 2);
    add_filter('post_type_link', 'mojo_llms_txt_link', PHP_INT_MAX, 2);
    add_filter('wpseo_canonical', 'mojo_llms_txt_canonical', PHP_INT_MAX, 2);
}

function mojo_llms_txt_remove_filters()
{
    remove_filter('page_link', 'mojo_llms_txt_link', PHP_INT_MAX);
    remove_filter('post_link', 'mojo_llms_txt_link', PHP_INT_MAX);
    remove_filter('post_type_link', 'mojo_llms_txt_link', PHP_INT_MAX);
    remove_filter('wpseo_canonical', 'mojo_llms_txt_canonical', PHP_INT_MAX);
}

/**
 * Lien d'une page dans sa propre langue, avec le dossier de langue (/fr/).
 */
function mojo_llms_txt_link($link, $post)
{
    static $busy = false;
    if ($busy) {
        return $link;
    }

    $id = is_object($post) ? (int) $post->ID : (int) $post;
    $lang = apply_filters('wpml_element_language_code', null, [
        'element_id' => $id,
        'element_type' => 'post_' . get_post_type($id),
    ]);
    $current = apply_filters('wpml_current_language', null);
    if (!$lang || $lang === $current) {
        return $link;
    }

    // Slug traduit : on recalcule le lien dans la langue de la page.
    $busy = true;
    do_action('wpml_switch_language', $lang);
    $translated = get_permalink($id);
    do_action('wpml_switch_language', $current);
    $busy = false;

    // Hors navigation, WPML n'ajoute pas le dossier de langue : on le remet.
    $path = (string) wp_parse_url($translated, PHP_URL_PATH);
    $default = apply_filters('wpml_default_language', null);
    if ($lang !== $default && strpos($path, '/' . $lang . '/') !== 0) {
        $path = '/' . $lang . $path;
    }

    return untrailingslashit(get_option('home')) . $path;
}

/**
 * Adresse canonique d'un contenu = son lien dans sa langue (voir ci-dessus).
 */
function mojo_llms_txt_canonical($canonical, $presentation = null)
{
    $model = $presentation->model ?? null;
    if ($model && $model->object_type === 'post' && $model->object_id) {
        return get_permalink((int) $model->object_id);
    }
    return $canonical;
}

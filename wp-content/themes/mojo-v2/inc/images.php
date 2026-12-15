<?php
add_image_size('social', 1200, 630, true);

add_image_size('featuredCases--big', 625, 350, true);
add_image_size('featuredCases--big@2x', 625 * 2, 350 * 2, true);

add_image_size('featuredCases--small', 294, 260, true);
add_image_size('featuredCases--small@2x', 294 * 2, 260 * 2, true);

add_image_size('featuredVideo', 625, 625, true);
add_image_size('featuredVideo@2x', 625 * 2, 625 * 2, true);

add_image_size('logo', 9999, 70, false);
add_image_size('logo@2x', 9999 * 2, 70 * 2, false);

add_image_size('teamCard', 405, 405, true);
add_image_size('teamCard@2x', 405 * 2, 405 * 2, true);

add_image_size('caseCard', 625, 500, true);
add_image_size('caseCard@2x', 625 * 2, 500 * 2, true);

add_image_size('caseCardMobile', 345, 274, true);
add_image_size('caseCardMobile@2x', 345 * 2, 274 * 2, true);

//add_image_size('caseLong', 1440, 440, true);

add_image_size('caseFull', 1920, 720, true);

add_image_size('caseFullMobile', 375, 720, true);
add_image_size('caseFullMobile@2x', 375 * 2, 720 * 2, true);

add_image_size('twoImages', 625, 700, true);
add_image_size('twoImages@2x', 625 * 2, 700 * 2, true);
add_image_size('twoImagesMobile', 345 * 2, 387 * 2, true);

add_image_size('textGallery', 625, 9999, false);
add_image_size('textGallery@2x', 625 * 2, 9999 * 2, false);
// mobile : fullImageMobile

add_image_size('fullBlackImage', 9999, 700, false);
add_image_size('fullBlackImageMobile', 9999, 265 * 2, false);

add_image_size('fullImage', 1920, 9999, false);
add_image_size('fullImageMobile', 375 * 2, 9999, false);

add_image_size('wrapperImage', 1285, 9999, false);
// mobile : fullImageMobile



add_image_size('imagesslider', 500, 500, true);
add_image_size('imagesslider@2x', 500 * 2, 500 * 2, true);
add_image_size('imagessliderMobile', 345, 345, true);
add_image_size('imagessliderMobile@2x', 345 * 2, 345 * 2, true);


add_image_size('leadBanner', 1440, 806, true);
add_image_size('leadBanner@2x', 1440 * 2, 806 * 2, true);


add_image_size('storyCardBig', 515, 203, true);
add_image_size('storyCardBig@2x', 515 * 2, 203 * 2, true);

add_image_size('storyCardSmall', 330, 210, true);
add_image_size('storyCardSmall@2x', 330 * 2, 210 * 2, true);

add_image_size('storyArchiveFeatured', 691, 619, true);
add_image_size('storyArchiveFeatured@2x', 691 * 2, 619 * 2, true);

add_image_size('storyHero', 1065, 553, true);
add_image_size('storyHero@2x', 1065 * 2, 553 * 2, true);

// SVG : WordPress n'en connaît pas les dimensions (métadonnées à 0) et le plugin
// svg-support renvoie alors 1×1 → <img width="1" height="1">, donc un carré
// réservé puis un saut de mise en page au chargement. On lit les dimensions
// réelles dans le fichier (width/height ou viewBox) et on les ajuste à la
// taille demandée, comme WordPress le ferait pour une image bitmap.
// Lues une fois, puis gardées dans les métadonnées du média (avec la date du
// fichier : remplacé, il est relu), comme les dimensions des vidéos : sinon le
// fichier était relu sur le disque à chaque page affichée sans cache.
function mojoSvgIntrinsicSize($attachmentId)
{
    static $cache = [];
    if (array_key_exists($attachmentId, $cache)) return $cache[$attachmentId];

    $cache[$attachmentId] = null;
    $file = get_attached_file($attachmentId);
    if (!$file || !is_readable($file)) return null;

    $mtime = (int) filemtime($file);
    $meta  = wp_get_attachment_metadata($attachmentId);
    $meta  = is_array($meta) ? $meta : [];
    if (isset($meta['mojo_svg_size']) && ($meta['mojo_svg_size']['mtime'] ?? 0) === $mtime) {
        return $cache[$attachmentId] = $meta['mojo_svg_size']['size'];
    }

    $size = mojoSvgReadSize($file);
    $meta['mojo_svg_size'] = ['size' => $size, 'mtime' => $mtime];
    wp_update_attachment_metadata($attachmentId, $meta);
    return $cache[$attachmentId] = $size;
}

function mojoSvgReadSize($file)
{
    // La balise <svg> est au début du fichier : inutile de tout lire (16 Ko :
    // les exports Illustrator la font précéder d'un DOCTYPE et d'entités).
    $head = file_get_contents($file, false, null, 0, 16384);
    if (!preg_match('/<svg\b[^>]*>/is', $head, $tag)) return null;

    $attr = function ($name) use ($tag) {
        return preg_match('/\s' . $name . '\s*=\s*["\']([^"\']*)["\']/i', $tag[0], $m) ? trim($m[1]) : null;
    };
    $width  = (float) $attr('width');   // "100%" ou "12em" → ignorés plus bas
    $height = (float) $attr('height');
    $unitless = fn($v) => $v === null || preg_match('/^[\d.]+(px)?$/', $v);

    if (!($width > 0 && $height > 0 && $unitless($attr('width')) && $unitless($attr('height')))) {
        $viewBox = preg_split('/[\s,]+/', (string) $attr('viewBox'));
        if (count($viewBox) !== 4) return null;
        $width  = (float) $viewBox[2];
        $height = (float) $viewBox[3];
    }
    if ($width <= 0 || $height <= 0) return null;

    return [$width, $height];
}

function mojoSvgImageSrc($image, $attachmentId, $size)
{
    if (!$image || get_post_mime_type($attachmentId) !== 'image/svg+xml') return $image;
    if (!($intrinsic = mojoSvgIntrinsicSize($attachmentId))) return $image;
    [$width, $height] = $intrinsic;

    // Boîte de la taille demandée (9999 ou 0 = pas de limite). Même pour une
    // taille recadrée, le fichier servi reste le SVG d'origine : on le fait
    // tenir dans la boîte en gardant son ratio.
    static $sizes = null;
    $box = null;
    if (is_array($size)) {
        $box = ['width' => $size[0], 'height' => $size[1] ?? 0];
    } elseif ($size !== 'full') {
        $sizes ??= wp_get_registered_image_subsizes();
        $box = $sizes[$size] ?? null;
    }

    if ($box) {
        $ratios = [];
        if ($box['width'] && $box['width'] < 9999)   $ratios[] = $box['width'] / $width;
        if ($box['height'] && $box['height'] < 9999) $ratios[] = $box['height'] / $height;
        if ($ratios) {
            $scale  = min($ratios); // un SVG peut être agrandi sans perte
            $width  *= $scale;
            $height *= $scale;
        }
    }

    $image[1] = max(1, (int) round($width));
    $image[2] = max(1, (int) round($height));
    return $image;
}
// Après bodhi_svgs_dimension_fallback (priorité 10) qui force 1×1.
add_filter('wp_get_attachment_image_src', 'mojoSvgImageSrc', 20, 3);

// Pages case : la bannière (sCaseBanner) est toujours au-dessus du contenu.
// WordPress ne mettait aucune image du contenu en lazy, et ajoutait
// fetchpriority="high" à la première, prise à tort pour l'image principale :
// tout partait au chargement (~2,5 Mo sur euractiv-en).
function mojoCaseContentImages($image, $context)
{
    if ($context !== 'the_content' || !is_singular('case')) return $image;
    $image = preg_replace('/\sfetchpriority=(["\'])high\1/i', '', $image);
    if (!preg_match('/\sloading=/i', $image)) {
        $image = preg_replace('/^<img\b/i', '<img loading="lazy"', $image);
    }
    return $image;
}
add_filter('wp_content_img_tag', 'mojoCaseContentImages', 20, 2);

// Bloc vidéo Gutenberg : chargé à l'approche de l'écran par LazyVideos
// (src/js/classes/lazyVideos.js : <video class="lazy" data-sources="[…]">)
// au lieu d'être téléchargé dès l'ouverture de la page. L'autoplay est
// conservé : il démarre une fois la source posée.
// Les dimensions de la vidéo (médiathèque) sont ajoutées en width/height : sans
// source chargée, le navigateur réservait 150 px de haut, puis la page sautait.
// Dimensions d'une vidéo de la médiathèque. Beaucoup n'en ont pas (métadonnées
// vides) : on les lit une fois dans le fichier (en-têtes seulement, via getID3)
// et on les enregistre, les affichages suivants ne relisent plus rien.
function mojoVideoDimensions($attachmentId)
{
    $meta = wp_get_attachment_metadata($attachmentId) ?: [];
    if (!empty($meta['width']) && !empty($meta['height'])) return $meta;
    if (!empty($meta['mojo_no_dimensions'])) return $meta; // déjà tenté, illisible

    $file = get_attached_file($attachmentId);
    if (!$file || !is_readable($file)) return $meta;
    if (!function_exists('wp_read_video_metadata')) require_once ABSPATH . 'wp-admin/includes/media.php';

    $read = wp_read_video_metadata($file) ?: [];
    if (!empty($read['width']) && !empty($read['height'])) {
        $meta = array_merge($read, $meta, ['width' => (int) $read['width'], 'height' => (int) $read['height']]);
    } else {
        $meta['mojo_no_dimensions'] = 1;
    }
    wp_update_attachment_metadata($attachmentId, $meta);
    return $meta;
}

function mojoLazyContentVideo($html, $block = [])
{
    if (is_admin() || wp_is_json_request()) return $html;
    $meta = !empty($block['attrs']['id']) ? mojoVideoDimensions((int) $block['attrs']['id']) : [];
    return preg_replace_callback('/<video\b([^>]*?)\ssrc=(["\'])([^"\']+)\2([^>]*)>/i', function ($m) use ($meta) {
        $attrs = preg_replace('/\spreload=(["\'])[^"\']*\1/i', '', $m[1] . $m[4]);
        if (!empty($meta['width']) && !empty($meta['height']) && !preg_match('/\swidth=/i', $attrs)) {
            $attrs .= ' width="' . (int) $meta['width'] . '" height="' . (int) $meta['height'] . '"';
        }
        $attrs = preg_match('/\sclass=["\']/', $attrs)
            ? preg_replace('/\sclass=(["\'])/', ' class=$1lazy ', $attrs, 1)
            : $attrs . ' class="lazy"';
        $type = preg_match('/\.webm(\?|$)/i', $m[3]) ? 'video/webm' : 'video/mp4';
        // Source gardée dans data-sources (un <source> sans src n'est pas du HTML valide).
        $sources = [['src' => esc_url_raw($m[3]), 'type' => $type]];
        return '<video' . $attrs . ' preload="none" data-sources="' . esc_attr(wp_json_encode($sources, JSON_UNESCAPED_SLASHES)) . '">';
    }, $html);
}
add_filter('render_block_core/video', 'mojoLazyContentVideo', 10, 2);

// Switch to Image Magick
function change_graphic_lib($array)
{
    return array('WP_Image_Editor_GD', 'WP_Image_Editor_Imagick');
}
add_filter('wp_image_editors', 'change_graphic_lib');

// Études de cas : les petites étiquettes au-dessus des parties (« Challenge »,
// « Solution », « Contexte »…) sont saisies en titres h6. Placées juste après le
// h1 ou un h2, elles sautent des niveaux de titre (HTML invalide, plan de page
// faux pour les lecteurs d'écran et Google). Ce sont des étiquettes, pas des
// titres : on les écrit en <p class="h6">, que les styles du thème traitent
// comme un h6 (« h6, .h6 » dans _singleCase.scss).
function mojoCaseLabelHeadings($html, $block = [])
{
    if (is_admin() || wp_is_json_request() || !is_singular('case')) return $html;
    if ((int) ($block['attrs']['level'] ?? 2) !== 6) return $html;
    $html = preg_replace('/<h6\b([^>]*)>/i', '<p$1>', $html, 1);
    $html = preg_replace('/<\/h6>/i', '</p>', $html, 1);
    return preg_match('/^\s*<p\b[^>]*\sclass=(["\'])/i', $html)
        ? preg_replace('/(<p\b[^>]*\sclass=(["\']))/i', '$1h6 ', $html, 1)
        : preg_replace('/<p\b/i', '<p class="h6"', $html, 1);
}
add_filter('render_block_core/heading', 'mojoCaseLabelHeadings', 10, 2);

// Champs image et galerie d'ACF : pour chaque image, ACF calcule l'adresse et
// les dimensions de toutes les tailles déclarées (une cinquantaine), alors que
// le thème n'en lit qu'une partie via $image['sizes'][…]. Sur le site public, on
// limite ce calcul aux tailles lues par le thème (relevées dans le code le
// 12/11/2026) : jusqu'à 180 ms de moins par page hors cache, HTML identique.
// Une nouvelle taille lue via $image['sizes'] doit être ajoutée à cette liste.
// Les tailles passées par getCustomThumbnail() ou wp_get_attachment_image_src()
// ne sont pas concernées.
function mojoAcfImageSizes()
{
    return [
        'medium', 'logo', 'logo@2x', 'featuredVideo', 'featuredVideo@2x',
        'caseCard', 'caseCard@2x', 'caseCardMobile', 'caseCardMobile@2x', 'caseLong',
        'caseFull', 'caseFullMobile', 'caseFullMobile@2x',
        'twoImages', 'twoImages@2x', 'twoImagesMobile', 'textGallery', 'textGallery@2x',
        'fullBlackImage', 'fullBlackImageMobile', 'fullImage', 'fullImageMobile', 'wrapperImage',
        'imagesslider', 'imagesslider@2x', 'imagessliderMobile', 'imagessliderMobile@2x',
        'leadBanner', 'leadBanner@2x',
    ];
}

// ?mojo-acf-sizes=all : comportement d'origine (toutes les tailles), pour mesurer avant / après.
if (!is_admin() && !(defined('REST_REQUEST') && REST_REQUEST) && !(defined('WP_CLI') && WP_CLI) && !isset($_GET['mojo-acf-sizes'])) {
    $GLOBALS['mojoAcfImageDepth'] = 0;
    foreach (['image', 'gallery'] as $mojoAcfType) {
        add_filter("acf/format_value/type=$mojoAcfType", function ($value) { $GLOBALS['mojoAcfImageDepth']++; return $value; }, 0);
        add_filter("acf/format_value/type=$mojoAcfType", function ($value) { $GLOBALS['mojoAcfImageDepth']--; return $value; }, PHP_INT_MAX);
    }
    unset($mojoAcfType);
    add_filter('intermediate_image_sizes', function ($sizes) {
        if ($GLOBALS['mojoAcfImageDepth'] <= 0) return $sizes;
        return array_values(array_intersect($sizes, mojoAcfImageSizes()));
    });
}

/**
 * get_field() allégé pour un répéteur dont les images n'affichent que quelques
 * tailles (logos des carrousels, listes de Our clients). ACF prépare pour chaque
 * image un tableau complet (les 29 tailles ci-dessus, titre, légende, auteur…) :
 * 79 ms pour les 17 logos de l'accueil hors cache, mesuré le 15/12/2026. Ici, la
 * valeur brute (ID des images) est lue, puis seules les tailles demandées sont
 * calculées : 10 ms, même HTML. Le tableau garde la forme de celui d'ACF (ID, id,
 * title, alt, url, width, height, mime_type, sizes[taille], sizes[taille-width],
 * sizes[taille-height]) ; les autres sous-champs passent par le formatage d'ACF.
 * ?mojo-acf-sizes=all revient au get_field() d'origine, pour comparer.
 */
function mojoAcfRows($selector, array $sizes, $postId = false)
{
    if (isset($_GET['mojo-acf-sizes']) || !function_exists('acf_get_field')) {
        return get_field($selector, $postId);
    }
    $rows = get_field($selector, $postId, false);
    if (!is_array($rows) || !$rows) {
        return get_field($selector, $postId);
    }

    $postId = acf_get_valid_post_id($postId);
    $fields = [];
    $images = [];
    foreach ($rows as $row) {
        if (!is_array($row)) continue;
        foreach ($row as $key => $value) {
            $fields[$key] ??= acf_get_field($key);
            $f = $fields[$key];
            if ($f && $f['type'] === 'image' && ($f['return_format'] ?? '') === 'array' && is_numeric($value)) {
                $images[] = (int) $value;
            }
        }
    }
    if ($images) _prime_post_caches(array_unique($images), false, true);

    // Nom complet du répéteur, pour nommer chaque sous-champ comme ACF
    // (« ourclient_logos_3_url ») : ACF garde la valeur formatée sous ce nom, et
    // un nom sans numéro de ligne rendrait la 1re ligne pour toutes les autres.
    $parent = acf_get_field($selector, $postId);
    $prefix = $parent ? $parent['name'] : $selector;

    $out = [];
    foreach (array_values($rows) as $i => $row) {
        if (!is_array($row)) continue;
        $item = [];
        foreach ($row as $key => $value) {
            $f = $fields[$key];
            if (!$f) continue;
            $name = $f['_name'] ?? $f['name'];
            if ($f['type'] === 'image' && ($f['return_format'] ?? '') === 'array') {
                $item[$name] = is_numeric($value) ? mojoAcfLightImage((int) $value, $sizes) : false;
            } else {
                $f['name'] = $prefix . '_' . $i . '_' . $name;
                $item[$name] = acf_format_value($value, $postId, $f);
            }
        }
        $out[] = $item;
    }
    return $out;
}

/** Tableau d'image au format d'ACF, réduit aux tailles demandées. */
function mojoAcfLightImage($id, array $sizes)
{
    $post = get_post($id);
    if (!$post || $post->post_type !== 'attachment') return false;
    // Adresse et dimensions de l'original comme ACF (taille « full » : couvre les SVG).
    $full  = wp_get_attachment_image_src($id, 'full') ?: [wp_get_attachment_url($id), 0, 0];
    $image = [
        'ID'        => $id,
        'id'        => $id,
        'title'     => $post->post_title,
        'alt'       => get_post_meta($id, '_wp_attachment_image_alt', true),
        'url'       => $full[0],
        'width'     => $full[1],
        'height'    => $full[2],
        'mime_type' => $post->post_mime_type,
        'sizes'     => [],
    ];
    foreach ($sizes as $size) {
        $src = wp_get_attachment_image_src($id, $size);
        $image['sizes'][$size]             = $src ? $src[0] : $image['url'];
        $image['sizes'][$size . '-width']  = $src ? $src[1] : $image['width'];
        $image['sizes'][$size . '-height'] = $src ? $src[2] : $image['height'];
    }
    return $image;
}

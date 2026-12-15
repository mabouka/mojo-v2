<?php if ($url) : ?>
    <div class="video">
        <?php
        // Sources posées par LazyVideos (src/js/classes/lazyVideos.js) : gardées dans
        // data-sources, car un <source> sans src n'est pas du HTML valide.
        // Les MP4 sont en HEVC : quand un WebM existe, le MP4 annonce son codec, et
        // un navigateur sans HEVC passe au WebM, comme le bloc du haut de l'accueil
        // (homeVideo.js, même chaîne de codec). Les deux blocs prennent alors le même
        // fichier, que le navigateur ne télécharge qu'une fois. Sans WebM, le MP4
        // reste en « video/mp4 » simple pour ne jamais se retrouver sans source.
        $mobileMedia = 'screen and (max-width: 600px)';
        $hevc = 'video/mp4; codecs="hvc1.1.6.L93.B0"';
        $sources = [];
        if ($urlMobile) $sources[] = ['src' => $urlMobile, 'media' => $mobileMedia, 'type' => $urlMobileWebm ? $hevc : 'video/mp4'];
        if ($urlMobileWebm) $sources[] = ['src' => $urlMobileWebm, 'media' => $mobileMedia, 'type' => 'video/webm'];
        $sources[] = ['src' => $url, 'type' => $urlWebm ? $hevc : 'video/mp4'];
        if ($urlWebm) $sources[] = ['src' => $urlWebm, 'type' => 'video/webm'];
        ?>
        <video class="video__video lazy" loop autoplay playsinline muted data-sources="<?= esc_attr(wp_json_encode($sources, JSON_UNESCAPED_SLASHES)) ?>"></video>
    </div>
<?php endif; ?>
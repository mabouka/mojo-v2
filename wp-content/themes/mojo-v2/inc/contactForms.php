<?php
/**
 * Formulaires de contact (Contact Form 7), vérifications du 15/12/2026.
 *
 * - Pièces jointes : la liste « filetypes: » des formulaires (réglée dans l'admin)
 *   acceptait html, svg et xml, des fichiers qui peuvent contenir du script et
 *   qui arrivent en pièce jointe dans la boîte de l'équipe. L'extension
 *   « Multiline files » (champ [multilinefile]) n'a aucun filtre pour sa liste de
 *   types : on ajoute donc notre propre validation, côté serveur, quel que soit
 *   le réglage du formulaire. Refusés : les extensions de page web, d'image
 *   vectorielle, de script et d'exécutable (MOJO_CF7_BLOCKED_EXT), et tout fichier
 *   dont le contenu réel est de ce genre, même renommé (un .html appelé cv.pdf).
 *   Un PDF ou une image doit aussi en être vraiment un. Les autres types de la
 *   liste (bureautique, images, vidéo, son, archives, fichiers de design) passent.
 * - Champs : aucun n'avait d'attribut autocomplete, le navigateur ne proposait
 *   pas de remplir nom, e-mail, téléphone. On les ajoute au HTML du formulaire,
 *   sans toucher aux formulaires en base, d'après le nom des champs.
 */

// Extensions refusées, en dernière position comme au milieu du nom (cv.php.pdf).
const MOJO_CF7_BLOCKED_EXT = [
    // Pages web et XML (script possible à l'ouverture)
    'html', 'htm', 'xhtml', 'xht', 'shtml', 'shtm', 'mht', 'mhtml', 'hta',
    'xml', 'xsl', 'xslt',
    // Images vectorielles (SVG = XML, script possible)
    'svg', 'svgz',
    // Scripts
    'js', 'mjs', 'cjs', 'jse', 'vbs', 'vbe', 'wsf', 'wsh', 'ps1', 'psm1',
    'sh', 'bash', 'zsh', 'csh', 'ksh', 'command', 'bat', 'cmd',
    'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'pht', 'phar', 'phps',
    'pl', 'pm', 'cgi', 'py', 'pyc', 'rb', 'asp', 'aspx', 'ascx', 'ashx', 'asmx',
    'jsp', 'jspx', 'cfm', 'htaccess', 'htpasswd',
    // Exécutables et installeurs
    'exe', 'com', 'scr', 'pif', 'cpl', 'msi', 'msp', 'dll', 'lnk', 'reg', 'inf',
    'jar', 'class', 'swf', 'app', 'dmg', 'pkg', 'apk', 'deb', 'rpm',
];

// Types réels (lus dans le contenu du fichier) refusés, quelle que soit l'extension.
const MOJO_CF7_BLOCKED_MIME = [
    'text/html', 'application/xhtml+xml', 'image/svg+xml', 'image/svg',
    'text/xml', 'application/xml',
    'application/javascript', 'text/javascript', 'application/x-javascript',
    'text/x-php', 'application/x-php', 'application/x-httpd-php',
    'text/x-shellscript', 'application/x-sh', 'text/x-perl', 'text/x-python',
    'text/x-script.python', 'text/x-msdos-batch', 'application/hta',
    'application/x-executable', 'application/x-dosexec', 'application/x-msdownload',
    'application/vnd.microsoft.portable-executable', 'application/x-mach-binary',
    'application/x-sharedlib', 'application/x-elf', 'application/x-pie-executable',
    'application/java-archive', 'application/x-java-applet',
    'application/x-shockwave-flash',
];

// Le contenu doit correspondre à l'extension (préfixe du type réel attendu).
const MOJO_CF7_EXPECTED_MIME = [
    // PDF précédé d'octets parasites (toléré par les lecteurs) : non reconnu, accepté.
    'pdf' => ['application/pdf', 'application/x-pdf', 'application/octet-stream'],
    'jpg' => ['image/'], 'jpeg' => ['image/'], 'png' => ['image/'],
    'gif' => ['image/'], 'webp' => ['image/'],
];

// Raison du refus d'un fichier (null s'il passe). $name : nom d'origine ou
// nom enregistré ; $path : fichier sur le disque, pour lire son type réel.
function mojoCf7RejectedFile($name, $path = null)
{
    // « _ » final retiré : Contact Form 7 renomme evil.php en evil.php_.txt.
    $parts = array_map(fn($part) => rtrim(strtolower($part), '_'), explode('.', basename((string) $name)));
    array_shift($parts); // le nom avant le premier point
    foreach ($parts as $part) {
        if (in_array($part, MOJO_CF7_BLOCKED_EXT, true)) return 'extension';
    }

    if (!$path || !is_file($path) || !class_exists('finfo')) return null;
    $mime = strtolower((string) (new finfo(FILEINFO_MIME_TYPE))->file($path));
    if ($mime === '') return null;

    if (in_array($mime, MOJO_CF7_BLOCKED_MIME, true)) return 'content';
    // Une image doit être une image matricielle (pas un SVG renommé en .png).
    $ext = end($parts);
    if ($ext !== false && isset(MOJO_CF7_EXPECTED_MIME[$ext])) {
        foreach (MOJO_CF7_EXPECTED_MIME[$ext] as $prefix) {
            if (strpos($mime, $prefix) === 0) return null;
        }
        return 'mismatch';
    }
    return null;
}

// Validation des champs fichier : [multilinefile] (extension « Multiline files »)
// et [file] de Contact Form 7. Priorité 15 : après la validation de l'extension
// (10, qui ne lit que la liste « filetypes: »), avant le report de ses erreurs
// sur le vrai champ dans functions.php (20). Contact Form 7 a déjà déplacé les
// fichiers dans wpcf7_uploads ($args['uploaded_files']) ; formulaire refusé, il
// les supprime lui-même à la fin de l'envoi.
function mojoCf7ValidateFiles($result, $tag, $args = [])
{
    if (!$tag instanceof WPCF7_FormTag) $tag = new WPCF7_FormTag($tag);
    if ($tag->name === '' || !$result->is_valid($tag->name)) return $result;

    // Noms d'origine (tels qu'envoyés) et fichiers enregistrés : les deux sont
    // vérifiés, Contact Form 7 renomme certains fichiers (evil.php → evil.php_.txt).
    $names = $_FILES[$tag->name]['name'] ?? []; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- validation de Contact Form 7
    $names = is_array($names) ? $names : [$names];
    $checks = [];
    array_walk_recursive($names, function ($name) use (&$checks) {
        if ($name !== '') $checks[] = [$name, null];
    });
    foreach ((array) ($args['uploaded_files'] ?? []) as $path) {
        $checks[] = [$path, $path];
    }

    foreach ($checks as [$name, $path]) {
        $reason = mojoCf7RejectedFile($name, $path);
        if ($reason) {
            error_log(sprintf('MOJO formulaire : pièce jointe refusée (%s) « %s » (inc/contactForms.php).', $reason, preg_replace('/[\x00-\x1F\x7F]/', '', wp_basename($name))));
            $result->invalidate($tag, wpcf7_get_message('upload_file_type_invalid'));
            break;
        }
    }
    return $result;
}
foreach (['multilinefile', 'multilinefile*', 'file', 'file*'] as $type) {
    add_filter("wpcf7_validate_{$type}", 'mojoCf7ValidateFiles', 15, 3);
}

// autocomplete d'après le nom des champs (formulaires Contact EN/FR et Lead).
// Un champ qui a déjà l'attribut (option autocomplete: de la balise) est laissé.
const MOJO_CF7_AUTOCOMPLETE = [
    'your-name' => 'name',
    'your-first-name' => 'given-name',
    'your-last-name' => 'family-name',
    'your-organization' => 'organization',
    'your-mail' => 'email',
    'your-email' => 'email',
    'your-phone' => 'tel',
    'your-tel' => 'tel',
];

function mojoCf7Autocomplete($html)
{
    return preg_replace_callback('#<(input|textarea)\b[^>]*>#i', function ($m) {
        $field = $m[0];
        if (preg_match('#\sautocomplete\s*=#i', $field)) return $field;
        if (!preg_match('#\sname\s*=\s*"([^"]+)"#i', $field, $name)) return $field;
        $token = MOJO_CF7_AUTOCOMPLETE[$name[1]] ?? null;
        if (!$token) return $field;
        return substr($field, 0, strlen($m[1]) + 1) . ' autocomplete="' . $token . '"' . substr($field, strlen($m[1]) + 1);
    }, $html);
}
add_filter('wpcf7_form_elements', 'mojoCf7Autocomplete');

<?php
if (!defined('ABSPATH')) { exit; }

function wtf_download_expiry_timestamp($granted) {
    $timestamp=$granted instanceof DateTimeInterface?$granted->getTimestamp():(int)$granted;
    if ($timestamp<=0) { throw new InvalidArgumentException('Brak daty nadania dostępu.'); }
    return (new DateTimeImmutable('@'.$timestamp))->modify('+10 years')->getTimestamp();
}

// Dotyczy wyłącznie nowo nadawanych uprawnień. Nie odnawia dostępu przy logowaniu/pobraniu.
add_filter('woocommerce_downloadable_file_permission',static function ($download) {
    $granted=$download->get_access_granted();
    if ($granted) { $download->set_access_expires(wtf_download_expiry_timestamp($granted)); }
    return $download;
},20);

add_action('woocommerce_product_options_downloads',static function () {
    echo '<p class="form-field">WTF: nowe dostępy do wszystkich plików cyfrowych są ważne 10 lat od nadania. Ta zasada zastępuje termin liczony w&nbsp;dniach. Zmiana produktu nie odnawia istniejących dostępów.</p>';
});

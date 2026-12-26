<?php
/**
 * Plugin Name: StarrySky Widget Loader
 * Plugin URI:  https://github.com/zzfcala/starrysky-widget-loader
 * Description: Carica widget HTML da /widgets/ tramite lo shortcode [starrysky].
 * Version:     1.4.0
 * Author:      Francesco Calabrese
 * Author URI:  https://github.com/zzfcala
 */

if (!defined('ABSPATH')) {
    exit;
}

function ss_sanitize_css_size($value) {
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    if (preg_match('/^\d+(\.\d+)?$/', $value)) {
        return $value . 'px';
    }
    if (preg_match('/^\d+(\.\d+)?(px|%|vw|vh|em|rem)$/i', $value) || in_array(strtolower($value), ['auto', 'fit-content'], true)) {
        return $value;
    }
    return '';
}

function ss_print_wrapper_base_style_once() {
    static $printed = false;
    if ($printed) {
        return '';
    }
    $printed = true;
    return '<style id="ss-wrapper-guard">.starrysky-widget,.starrysky-widget *,.starrysky-widget *::before,.starrysky-widget *::after{box-sizing:border-box}.starrysky-widget{max-width:100%;overflow-x:clip}</style>';
}

function ss_starrysky_shortcode($atts) {
    $atts = shortcode_atts([
        'file'       => '',
        'width'      => '',
        'height'     => '',
        'max_width'  => '',
        'align'      => 'center', // center | left | right | full
        'fullscreen' => '0',      // '1' per pulsante schermo intero interno al box
        'standalone' => '1',      // '1' (default) mostra il link a /widgets/nome_file.html in nuova scheda
    ], $atts, 'starrysky');

    if (empty($atts['file'])) {
        return current_user_can('edit_posts')
            ? '<p><em>[starrysky]: specifica l\'attributo <code>file</code>.</em></p>'
            : '';
    }

    $raw_name  = pathinfo($atts['file'], PATHINFO_FILENAME);
    $safe_name = sanitize_file_name($raw_name);

    if ($safe_name === '' || $safe_name !== $raw_name) {
        return current_user_can('edit_posts')
            ? '<p><em>[starrysky]: nome file non valido.</em></p>'
            : '';
    }

    $base_dir = realpath(ABSPATH . 'widgets');
    if ($base_dir === false) {
        return current_user_can('edit_posts')
            ? '<p><em>[starrysky]: cartella <code>/widgets/</code> non trovata.</em></p>'
            : '';
    }

    $target_file = realpath($base_dir . DIRECTORY_SEPARATOR . $safe_name . '.html');

    if (
        $target_file === false ||
        strpos($target_file, $base_dir . DIRECTORY_SEPARATOR) !== 0 ||
        !is_file($target_file) ||
        !is_readable($target_file)
    ) {
        return current_user_can('edit_posts')
            ? '<p><em>[starrysky]: file "' . esc_html($safe_name) . '.html" non trovato.</em></p>'
            : '';
    }

    $mtime     = filemtime($target_file);
    $cache_key = 'ss_html_' . md5($target_file . '|' . $mtime);
    $html      = get_transient($cache_key);

    if ($html === false) {
        $raw_html = file_get_contents($target_file);
        if ($raw_html === false) {
            return '';
        }

        if (preg_match('/<body[^>]*>(.*?)<\/body>/is', $raw_html, $matches)) {
            $html = $matches[1];
        } else {
            $html = preg_replace('/<!doctype[^>]*>|<\/?(?:html|head|body)[^>]*>/i', '', $raw_html);
        }

        $html = trim($html);
        set_transient($cache_key, $html, HOUR_IN_SECONDS);
    }

    $styles = [
        'box-sizing:border-box;',
        'max-width:100%;',
    ];

    $w  = ss_sanitize_css_size($atts['width']);
    $h  = ss_sanitize_css_size($atts['height']);
    $mw = ss_sanitize_css_size($atts['max_width']);

    switch ($atts['align']) {
        case 'left':
            $styles[] = 'margin:0 auto 0 0;';
            break;
        case 'right':
            $styles[] = 'margin:0 0 0 auto;';
            break;
        case 'full':
            $styles[] = 'width:100%;max-width:100%;margin:0 auto;';
            break;
        case 'center':
        default:
            $styles[] = 'margin:0 auto;';
            break;
    }

    if ($w !== '') {
        $styles[] = 'width:' . esc_attr($w) . ';';
    } elseif ($atts['align'] !== 'full') {
        $styles[] = 'width:100%;';
    }

    if ($mw !== '') {
        $styles[] = 'max-width:' . esc_attr($mw) . ';';
    }

    if ($h !== '') {
        $styles[] = 'height:' . esc_attr($h) . ';overflow:auto;';
    }

    $wrap_id        = 'ss-box-' . wp_unique_id();
    $top_bar        = '';
    $standalone_url = home_url('/widgets/' . rawurlencode($safe_name) . '.html');
    $show_link      = ($atts['standalone'] === '1');
    $show_fs        = ($atts['fullscreen'] === '1');

    if ($show_link || $show_fs) {
        $buttons = [];
        if ($show_link) {
            $buttons[] = sprintf(
                '<a href="%s" target="_blank" rel="noopener noreferrer" style="display:inline-block;text-decoration:none;padding:5px 11px;border-radius:8px;border:1px solid #d9c9a7;background:#fffaf0;color:#285d50;font-size:13px;font-weight:600;">↗ Apri in nuova scheda</a>',
                esc_url($standalone_url)
            );
        }
        if ($show_fs) {
            $buttons[] = sprintf(
                '<button type="button" onclick="(function(el){if(!document.fullscreenElement){el.requestFullscreen&&el.requestFullscreen();}else{document.exitFullscreen&&document.exitFullscreen();}})(document.getElementById(\'%s\'))" style="cursor:pointer;padding:5px 11px;border-radius:8px;border:1px solid #d9c9a7;background:#fffaf0;color:#285d50;font-size:13px;">⛶ Schermo intero</button>',
                esc_attr($wrap_id)
            );
        }
        $top_bar = '<div style="display:flex;justify-content:flex-end;gap:6px;margin-bottom:8px;">' . implode('', $buttons) . '</div>';
    }

    $guard_css = ss_print_wrapper_base_style_once();

    return sprintf(
        '%s<div id="%s" class="starrysky-widget" data-widget="%s" style="%s">%s%s</div>',
        $guard_css,
        esc_attr($wrap_id),
        esc_attr($safe_name),
        esc_attr(implode('', $styles)),
        $top_bar,
        $html
    );
}
add_shortcode('starrysky', 'ss_starrysky_shortcode');

function ss_plugin_row_meta($links, $file) {
    if (plugin_basename(__FILE__) === $file) {
        $links[] = '<button type="button" class="button-link ss-open-info-modal">Info funzionamento</button>';
    }
    return $links;
}
add_filter('plugin_row_meta', 'ss_plugin_row_meta', 10, 2);

function ss_admin_info_popup() {
    global $pagenow;
    if ($pagenow !== 'plugins.php') {
        return;
    }

    $widgets_dir = ABSPATH . 'widgets';
    $exists_txt  = is_dir($widgets_dir) ? 'Trovata' : 'Non trovata (crearla nella root del sito)';
    ?>
    <style>
      #ss-info-backdrop{display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:100000;align-items:center;justify-content:center;padding:16px}
      #ss-info-backdrop.open{display:flex}
      #ss-info-modal{background:#fff;color:#1d2327;max-width:560px;width:100%;border-radius:10px;box-shadow:0 12px 32px rgba(0,0,0,.28);overflow:hidden;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif}
      #ss-info-head{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;background:#1d2327;color:#fff}
      #ss-info-head h2{margin:0;font-size:16px;color:#fff}
      #ss-info-close{background:none;border:0;color:#fff;font-size:20px;line-height:1;cursor:pointer;padding:2px 6px}
      #ss-info-body{padding:18px;line-height:1.5;font-size:14px}
      #ss-info-body pre{background:#f6f7f7;border:1px solid #dcdcde;padding:10px 12px;border-radius:6px;margin:8px 0;white-space:pre-wrap;font-size:13px}
      #ss-info-body code{background:#f0f0f1;padding:2px 5px;border-radius:4px}
      #ss-info-foot{padding:12px 18px;background:#f6f7f7;text-align:right;border-top:1px solid #dcdcde}
    </style>
    <div id="ss-info-backdrop" role="dialog" aria-modal="true" aria-labelledby="ss-info-title">
      <div id="ss-info-modal">
        <div id="ss-info-head">
          <h2 id="ss-info-title">StarrySky Widget Loader – Come funziona</h2>
          <button type="button" id="ss-info-close" aria-label="Chiudi">&times;</button>
        </div>
        <div id="ss-info-body">
          <p><strong>Autore:</strong> Francesco Calabrese</p>
          <p><strong>Cartella widget:</strong> <code>/widgets/</code> — Stato: <strong><?php echo esc_html($exists_txt); ?></strong></p>
          <p><strong>Uso base:</strong> inserisci in un articolo o pagina lo shortcode (senza <code>.html</code>).</p>
          <pre>[starrysky file="nome_file"]</pre>
          <p><strong>Parametri opzionali:</strong></p>
          <pre>width
height
max_width
align (center, left, right, full)
fullscreen="1"
standalone="0" (nasconde il link di apertura diretta in nuova scheda)</pre>
          <p>Ogni nuovo file <code>.html</code> caricato in <code>/widgets/</code> viene riconosciuto automaticamente.</p>
        </div>
        <div id="ss-info-foot">
          <button type="button" class="button button-primary" id="ss-info-ok">Chiudi</button>
        </div>
      </div>
    </div>
    <script>
    (function(){
      var backdrop = document.getElementById('ss-info-backdrop');
      var closeBtn = document.getElementById('ss-info-close');
      var okBtn = document.getElementById('ss-info-ok');
      if (!backdrop) return;

      document.addEventListener('click', function(e){
        if (e.target && e.target.closest('.ss-open-info-modal')) {
          e.preventDefault();
          backdrop.classList.add('open');
        }
      });

      function closeModal(){ backdrop.classList.remove('open'); }
      if (closeBtn) closeBtn.addEventListener('click', closeModal);
      if (okBtn) okBtn.addEventListener('click', closeModal);
      backdrop.addEventListener('click', function(e){ if (e.target === backdrop) closeModal(); });
      document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeModal(); });
    })();
    </script>
    <?php
}
add_action('admin_footer', 'ss_admin_info_popup');
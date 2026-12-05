<?php
/**
 * Infinite Rhythms — barra di formattazione completa in tutti i riquadri di testo del pannello
 * (grassetto, corsivo, sottolineato, carattere, dimensione, colore, allineamento a sinistra/centro/destra/giustificato, elenchi…).
 */
if (!defined('ABSPATH')) exit;

function ir_rich_screen() {
    if (!is_admin() || !function_exists('get_current_screen')) return false;
    $sc = get_current_screen();
    if (!$sc) return false;
    return in_array($sc->post_type, ['ir_brano', 'ir_artista', 'ir_pillola'], true) || strpos((string) $sc->id, 'ir-impostazioni') !== false;
}
function ir_rich_settings() {
    return [
        'toolbar1' => 'formatselect,fontselect,fontsizeselect,forecolor,bold,italic,underline,strikethrough,removeformat',
        'toolbar2' => 'alignleft,aligncenter,alignright,alignjustify,bullist,numlist,outdent,indent,blockquote,hr,link,unlink,charmap,undo,redo',
        'toolbar3' => '', 'toolbar4' => '',
        'block_formats' => 'Paragrafo=p;Titolo=h3;Sottotitolo=h4',
        'font_formats' => 'Carattere del sito=inherit;Arial=arial,helvetica,sans-serif;Georgia=georgia,serif;Times New Roman=times new roman,times,serif;Verdana=verdana,geneva,sans-serif;Trebuchet=trebuchet ms,sans-serif;Courier New=courier new,courier,monospace;Impact=impact,sans-serif;Comic Sans=comic sans ms,cursive',
        'fontsize_formats' => '12px 14px 16px 18px 20px 24px 28px 32px 40px',
        'wordpress_adv_hidden' => false,
    ];
}
add_filter('tiny_mce_before_init', function ($in) { return ir_rich_screen() ? array_merge($in, ir_rich_settings()) : $in; }, 99);
add_filter('teeny_mce_before_init', function ($in) { return ir_rich_screen() ? array_merge($in, ir_rich_settings()) : $in; }, 99);
add_filter('mce_buttons', function ($b) { return ir_rich_screen() ? explode(',', ir_rich_settings()['toolbar1']) : $b; }, 99);
add_filter('mce_buttons_2', function ($b) { return ir_rich_screen() ? explode(',', ir_rich_settings()['toolbar2']) : $b; }, 99);

/* i riquadri con classe "ir-rich" diventano editor quando li apri (così la pagina resta veloce anche con molti anni) */
add_action('admin_enqueue_scripts', function () {
    if (!ir_rich_screen()) return;
    wp_enqueue_editor();
    $cfg = ir_rich_settings();
    $js = 'jQuery(function($){
  var cfg = ' . wp_json_encode($cfg) . ';
  function init(t){
    if (!t || t._irRich || !window.wp || !wp.editor) return; t._irRich = 1;
    wp.editor.initialize(t.id, { mediaButtons: false, quicktags: { buttons: "strong,em,ul,ol,li,link" },
      tinymce: $.extend({ wpautop: true, height: Math.max(140, (t.rows || 5) * 26), plugins: "charmap,colorpicker,hr,lists,paste,tabfocus,textcolor,wordpress,wpautoresize,wplink,wptextpattern",
        content_style: "body{font-family:-apple-system,Segoe UI,Roboto,sans-serif;font-size:15px;line-height:1.6}" }, cfg) });
  }
  var list = document.querySelectorAll("textarea.ir-rich");
  if ("IntersectionObserver" in window) {
    var io = new IntersectionObserver(function(es){ es.forEach(function(e){ if (e.isIntersecting) { io.unobserve(e.target); init(e.target); } }); }, { rootMargin: "200px" });
    list.forEach(function(t){ if (t.id) io.observe(t); });
  } else list.forEach(function(t){ if (t.id) init(t); });
  $(document).on("submit", "form", function(){ if (window.tinymce) tinymce.triggerSave(); });
});';
    wp_add_inline_script('editor', $js);
});

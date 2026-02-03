<?php
/**
 * Plugin Name: Haber RSS
 * Description: NTV ve CNN Türk RSS kaynaklarından haber başlıklarını kayan şekilde gösteren eklenti
 * Version: 1.0.0
 * Author: Ahmet Burak Çaylak
 * Text Domain: haber-rss
 */

if ( ! defined('ABSPATH') ) exit;

/* -------------------------------------------------
 * Sabitler
 * ------------------------------------------------- */
if ( ! defined('HABER_RSS_VERSION') ) define('HABER_RSS_VERSION', '1.0.0');
if ( ! defined('HABER_RSS_PATH') )    define('HABER_RSS_PATH', plugin_dir_path(__FILE__));
if ( ! defined('HABER_RSS_URL') )     define('HABER_RSS_URL',  plugin_dir_url(__FILE__));
if ( ! defined('HABER_RSS_FILE') )    define('HABER_RSS_FILE', __FILE__);

/* -------------------------------------------------
 * RSS Kaynakları
 * ------------------------------------------------- */
if ( ! defined('HABER_RSS_NTV_URL') )    define('HABER_RSS_NTV_URL', 'https://www.ntv.com.tr/son-dakika.rss');
if ( ! defined('HABER_RSS_CNN_URL') )    define('HABER_RSS_CNN_URL', 'https://www.cnnturk.com/feed/rss/all/news');

/* -------------------------------------------------
 * Dil dosyası
 * ------------------------------------------------- */
add_action('plugins_loaded', function () {
	load_plugin_textdomain(
		'haber-rss',
		false,
		dirname(plugin_basename(__FILE__)) . '/languages'
	);
});

/* -------------------------------------------------
 * Modüller
 * ------------------------------------------------- */
require_once HABER_RSS_PATH . 'inc/shortcode.php';
require_once HABER_RSS_PATH . 'admin/menu.php';
require_once HABER_RSS_PATH . 'admin/settings.php';

/* -------------------------------------------------
 * Aktivasyon Hook
 * ------------------------------------------------- */
register_activation_hook(__FILE__, 'haber_rss_activate');
function haber_rss_activate() {
	// Varsayılan ayarları kaydet
	if ( false === get_option('haber_rss_kaynak') ) {
		update_option('haber_rss_kaynak', 'karisik');
	}
	if ( false === get_option('haber_rss_haber_sayisi') ) {
		update_option('haber_rss_haber_sayisi', 10);
	}
	if ( false === get_option('haber_rss_animasyon_hizi') ) {
		update_option('haber_rss_animasyon_hizi', 30);
	}
	if ( false === get_option('haber_rss_cache_suresi') ) {
		update_option('haber_rss_cache_suresi', 30); // Varsayılan cache süresi 30 dakika
	}
	// Yükseklik varsayılanı
	update_option('haber_rss_yukseklik', 120);
}

/* -------------------------------------------------
 * Yükseklik düzeltme (eski değerleri güncelle)
 * ------------------------------------------------- */
add_action('init', function() {
	$yukseklik = get_option('haber_rss_yukseklik');
	if ( $yukseklik === false || $yukseklik == 180 || $yukseklik == 300 ) {
		update_option('haber_rss_yukseklik', 120);
	}
});

/* -------------------------------------------------
 * FRONTEND asset'ler
 * ------------------------------------------------- */
add_action('wp_enqueue_scripts', function () {
	// Frontend CSS
	wp_enqueue_style(
		'haber-rss-frontend',
		HABER_RSS_URL . 'assets/css/frontend.css',
		array(),
		HABER_RSS_VERSION . '.' . time()
	);

	// Frontend JavaScript
	wp_enqueue_script(
		'haber-rss-frontend',
		HABER_RSS_URL . 'assets/js/frontend.js',
		array('jquery'),
		HABER_RSS_VERSION,
		true
	);

	// AJAX için lokalizasyon
	wp_localize_script('haber-rss-frontend', 'haberRss', array(
		'ajax_url' => admin_url('admin-ajax.php'),
		'nonce' => wp_create_nonce('haber_rss_nonce'),
	));
});

/* -------------------------------------------------
 * RSS Haberleri Çekme Fonksiyonu
 * ------------------------------------------------- */
function haber_rss_get_news($kaynak = null, $limit = null) {
	// Ayarları al
	if ( $kaynak === null ) {
		$kaynak = get_option('haber_rss_kaynak', 'karisik');
	}
	if ( $limit === null ) {
		$limit = intval(get_option('haber_rss_haber_sayisi', 10));
	}
	
	// Cache süresini artır - varsayılan 30 dakika (performans için)
	$cache_suresi = intval(get_option('haber_rss_cache_suresi', 30)) * MINUTE_IN_SECONDS;
	$cache_key = 'haber_rss_cache_' . $kaynak . '_' . $limit;
	
	// Cache kontrolü
	$cached = get_transient($cache_key);
	if ( $cached !== false ) {
		return $cached;
	}
	
	$news = array();
	$urls = array();
	
	// Kaynak URL'lerini belirle
	switch ( $kaynak ) {
		case 'ntv':
			$urls['ntv'] = HABER_RSS_NTV_URL;
			break;
		case 'cnn':
			$urls['cnn'] = HABER_RSS_CNN_URL;
			break;
		case 'karisik':
		default:
			$urls['ntv'] = HABER_RSS_NTV_URL;
			$urls['cnn'] = HABER_RSS_CNN_URL;
			break;
	}
	
	// RSS'leri çek
	foreach ( $urls as $source => $url ) {
		$rss_items = haber_rss_fetch_feed($url, $source);
		if ( ! empty($rss_items) ) {
			$news = array_merge($news, $rss_items);
		}
	}
	
	// Tarihe göre sırala (en yeni en üstte)
	if ( ! empty($news) ) {
		usort($news, function($a, $b) {
			return strtotime($b['date']) - strtotime($a['date']);
		});
	}
	
	// Limitle
	$news = array_slice($news, 0, $limit);
	
	// Cache'le
	if ( ! empty($news) ) {
		set_transient($cache_key, $news, $cache_suresi);
	}
	
	return $news;
}

/* -------------------------------------------------
 * RSS Feed Çekme
 * ------------------------------------------------- */
function haber_rss_fetch_feed($url, $source) {
	$items = array();
	
	// SimplePie kullan
	include_once(ABSPATH . WPINC . '/feed.php');
	
	// WordPress fetch_feed fonksiyonuna timeout eklemek için filter kullan
	$timeout_filter = function($timeout) {
		return 5; // 5 saniye timeout
	};
	add_filter('http_request_timeout', $timeout_filter, 10, 1);
	
	// Feed cache süresini artır (12 saat)
	$cache_filter = function($lifetime) {
		return 12 * HOUR_IN_SECONDS;
	};
	add_filter('wp_feed_cache_transient_lifetime', $cache_filter, 10, 1);
	
	// SimplePie timeout ayarla
	$feed_options_action = function($feed) {
		$feed->set_timeout(5); // 5 saniye timeout
	};
	add_action('wp_feed_options', $feed_options_action, 10, 1);
	
	// RSS feed'i çek
	$rss = fetch_feed($url);
	
	// Filter'ları ve action'ı kaldır
	remove_filter('http_request_timeout', $timeout_filter);
	remove_filter('wp_feed_cache_transient_lifetime', $cache_filter);
	remove_action('wp_feed_options', $feed_options_action);
	
	if ( is_wp_error($rss) ) {
		return $items;
	}
	
	$maxitems = $rss->get_item_quantity(20);
	$rss_items = $rss->get_items(0, $maxitems);
	
	if ( empty($rss_items) ) {
		return $items;
	}
	
	foreach ( $rss_items as $item ) {
		$items[] = array(
			'title' => $item->get_title(),
			'link' => $item->get_permalink(),
			'date' => $item->get_date('Y-m-d H:i:s'),
			'source' => $source,
		);
	}
	
	return $items;
}

/* -------------------------------------------------
 * Cache Temizleme (Ayar değiştiğinde)
 * ------------------------------------------------- */
function haber_rss_clear_cache() {
	global $wpdb;
	
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			'_transient_haber_rss_cache_%'
		)
	);
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			'_transient_timeout_haber_rss_cache_%'
		)
	);
}

/* -------------------------------------------------
 * AJAX - Haberleri Yenile
 * ------------------------------------------------- */
add_action('wp_ajax_haber_rss_refresh', 'haber_rss_ajax_refresh');
add_action('wp_ajax_nopriv_haber_rss_refresh', 'haber_rss_ajax_refresh');

function haber_rss_ajax_refresh() {
	check_ajax_referer('haber_rss_nonce', 'nonce');
	
	// Cache'i temizle ve yeni haberleri al
	haber_rss_clear_cache();
	$news = haber_rss_get_news();
	
	if ( empty($news) ) {
		wp_send_json_error(array('message' => __('Haberler yüklenemedi', 'haber-rss')));
	}
	
	wp_send_json_success(array('news' => $news));
}


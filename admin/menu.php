<?php
/**
 * Admin Menü
 *
 * @package Haber_RSS
 */

if ( ! defined('ABSPATH') ) exit;

/* -------------------------------------------------
 * Admin Menü Ekle
 * ------------------------------------------------- */
add_action('admin_menu', 'haber_rss_admin_menu');

function haber_rss_admin_menu() {
	add_menu_page(
		__('Haber RSS', 'haber-rss'),
		__('Haber RSS', 'haber-rss'),
		'manage_options',
		'haber-rss',
		'haber_rss_settings_page',
		'dashicons-rss',
		80
	);
	
	add_submenu_page(
		'haber-rss',
		__('Ayarlar', 'haber-rss'),
		__('Ayarlar', 'haber-rss'),
		'manage_options',
		'haber-rss',
		'haber_rss_settings_page'
	);
}

/* -------------------------------------------------
 * Admin Stilleri
 * ------------------------------------------------- */
add_action('admin_enqueue_scripts', 'haber_rss_admin_styles');

function haber_rss_admin_styles($hook) {
	if ( strpos($hook, 'haber-rss') === false ) {
		return;
	}
	
	wp_enqueue_style(
		'haber-rss-admin',
		HABER_RSS_URL . 'assets/css/admin.css',
		array(),
		HABER_RSS_VERSION
	);
}


<?php
/**
 * Shortcode - Haber RSS Embed
 *
 * @package Haber_RSS
 */

if ( ! defined('ABSPATH') ) exit;

/* -------------------------------------------------
 * Shortcode: [haber_rss]
 * ------------------------------------------------- */
add_shortcode('haber_rss', 'haber_rss_shortcode');

function haber_rss_shortcode($atts) {
	$atts = shortcode_atts(array(
		'kaynak' => null,     // ntv, cnn, karisik
		'limit' => null,      // Haber sayısı
		'yukseklik' => null,  // Yükseklik (px)
		'hiz' => null,        // Animasyon hızı (saniye)
	), $atts, 'haber_rss');
	
	// Ayarları al (shortcode parametreleri öncelikli)
	$kaynak = $atts['kaynak'] ?? get_option('haber_rss_kaynak', 'karisik');
	$limit = $atts['limit'] ?? get_option('haber_rss_haber_sayisi', 10);
	$yukseklik = intval($atts['yukseklik'] ?? get_option('haber_rss_yukseklik', 120));
	if ( $yukseklik < 100 || $yukseklik > 800 ) {
		$yukseklik = 120;
	}
	$hiz = $atts['hiz'] ?? get_option('haber_rss_animasyon_hizi', 30);
	
	// Haberleri al
	$news = haber_rss_get_news($kaynak, intval($limit));
	
	if ( empty($news) ) {
		return '<div class="haber-rss-error">' . __('Haberler yüklenemedi', 'haber-rss') . '</div>';
	}
	
	// Benzersiz ID oluştur
	$widget_id = 'haber-rss-' . wp_rand(1000, 9999);
	
	// CSS değişkenleri için inline stil
	$inline_style = sprintf(
		'--haber-rss-height: %dpx; --haber-rss-duration: %ds;',
		intval($yukseklik),
		intval($hiz)
	);
	
	ob_start();
	?>
	<div id="<?php echo esc_attr($widget_id); ?>" 
		 class="haber-rss-container" 
		 style="<?php echo esc_attr($inline_style); ?>"
		 data-kaynak="<?php echo esc_attr($kaynak); ?>">
		
		<div class="haber-rss-header">
			<span class="haber-rss-icon">
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="20" height="20">
					<path d="M4.5 2A2.5 2.5 0 0 0 2 4.5v15A2.5 2.5 0 0 0 4.5 22h15a2.5 2.5 0 0 0 2.5-2.5V8l-6-6H4.5zM14 3.5L20.5 10H14V3.5zM6 12h12v2H6v-2zm0 4h12v2H6v-2z"/>
				</svg>
			</span>
			<span class="haber-rss-title"><?php _e('Son Dakika Türkiye Gündem', 'haber-rss'); ?></span>
		</div>
		
		<div class="haber-rss-viewport">
			<div class="haber-rss-ticker">
				<?php foreach ( $news as $item ) : ?>
					<a href="<?php echo esc_url($item['link']); ?>" 
					   target="_blank" 
					   rel="noopener noreferrer" 
					   class="haber-rss-item">
						<span class="haber-rss-item-title"><?php echo esc_html($item['title']); ?></span>
						<span class="haber-rss-item-time">
							<?php echo esc_html(haber_rss_time_ago($item['date'])); ?>
						</span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
		
		<div class="haber-rss-footer">
			<span class="haber-rss-live-indicator">
				<span class="pulse"></span>
				<?php _e('Canlı', 'haber-rss'); ?>
			</span>
			<span class="haber-rss-update-time">
				<?php printf(__('Son güncelleme: %s', 'haber-rss'), date_i18n('H:i')); ?>
			</span>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/* -------------------------------------------------
 * Zaman Farkı Hesaplama
 * ------------------------------------------------- */
function haber_rss_time_ago($datetime) {
	$now = new DateTime();
	$ago = new DateTime($datetime);
	$diff = $now->diff($ago);
	
	if ( $diff->d > 0 ) {
		if ( $diff->d == 1 ) {
			return __('1 gün önce', 'haber-rss');
		}
		return sprintf(__('%d gün önce', 'haber-rss'), $diff->d);
	}
	
	if ( $diff->h > 0 ) {
		if ( $diff->h == 1 ) {
			return __('1 saat önce', 'haber-rss');
		}
		return sprintf(__('%d saat önce', 'haber-rss'), $diff->h);
	}
	
	if ( $diff->i > 0 ) {
		if ( $diff->i == 1 ) {
			return __('1 dakika önce', 'haber-rss');
		}
		return sprintf(__('%d dakika önce', 'haber-rss'), $diff->i);
	}
	
	return __('Az önce', 'haber-rss');
}


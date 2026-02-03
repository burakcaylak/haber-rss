<?php
/**
 * Admin Ayarlar Sayfası
 *
 * @package Haber_RSS
 */

if ( ! defined('ABSPATH') ) exit;

/* -------------------------------------------------
 * Ayarları Kaydet
 * ------------------------------------------------- */
add_action('admin_init', 'haber_rss_register_settings');

function haber_rss_register_settings() {
	register_setting('haber_rss_settings', 'haber_rss_kaynak', array(
		'type' => 'string',
		'sanitize_callback' => 'sanitize_text_field',
		'default' => 'karisik',
	));
	
	register_setting('haber_rss_settings', 'haber_rss_haber_sayisi', array(
		'type' => 'integer',
		'sanitize_callback' => 'absint',
		'default' => 10,
	));
	
	register_setting('haber_rss_settings', 'haber_rss_animasyon_hizi', array(
		'type' => 'integer',
		'sanitize_callback' => 'absint',
		'default' => 30,
	));
	
	register_setting('haber_rss_settings', 'haber_rss_cache_suresi', array(
		'type' => 'integer',
		'sanitize_callback' => 'absint',
		'default' => 15,
	));
	
	register_setting('haber_rss_settings', 'haber_rss_yukseklik', array(
		'type' => 'integer',
		'sanitize_callback' => 'absint',
		'default' => 120,
	));
}

/* -------------------------------------------------
 * Ayarlar Sayfası Render
 * ------------------------------------------------- */
function haber_rss_settings_page() {
	// Ayar kaydedildiğinde cache'i temizle
	if ( isset($_GET['settings-updated']) && $_GET['settings-updated'] ) {
		haber_rss_clear_cache();
	}
	
	$kaynak = get_option('haber_rss_kaynak', 'karisik');
	$haber_sayisi = get_option('haber_rss_haber_sayisi', 10);
	$animasyon_hizi = get_option('haber_rss_animasyon_hizi', 30);
	$cache_suresi = get_option('haber_rss_cache_suresi', 15);
	$yukseklik = get_option('haber_rss_yukseklik', 120);
	
	?>
	<div class="wrap haber-rss-admin">
		<h1><?php _e('Haber RSS Ayarları', 'haber-rss'); ?></h1>
		
		<form method="post" action="options.php">
			<?php settings_fields('haber_rss_settings'); ?>
			
			<div class="haber-rss-card">
				<h2><?php _e('Haber Kaynağı', 'haber-rss'); ?></h2>
				<table class="form-table">
					<tr>
						<th scope="row"><?php _e('Kaynak Seçimi', 'haber-rss'); ?></th>
						<td>
							<fieldset>
								<label>
									<input type="radio" name="haber_rss_kaynak" value="ntv" <?php checked($kaynak, 'ntv'); ?>>
									<span class="kaynak-label ntv">NTV</span>
									<span class="kaynak-url"><?php echo esc_html(HABER_RSS_NTV_URL); ?></span>
								</label>
								<br><br>
								<label>
									<input type="radio" name="haber_rss_kaynak" value="cnn" <?php checked($kaynak, 'cnn'); ?>>
									<span class="kaynak-label cnn">CNN Türk</span>
									<span class="kaynak-url"><?php echo esc_html(HABER_RSS_CNN_URL); ?></span>
								</label>
								<br><br>
								<label>
									<input type="radio" name="haber_rss_kaynak" value="karisik" <?php checked($kaynak, 'karisik'); ?>>
									<span class="kaynak-label karisik">Karışık (Her İkisi)</span>
									<span class="kaynak-desc"><?php _e('Her iki kaynaktan haberleri birleştirir ve tarihe göre sıralar', 'haber-rss'); ?></span>
								</label>
							</fieldset>
						</td>
					</tr>
				</table>
			</div>
			
			<div class="haber-rss-card">
				<h2><?php _e('Görünüm Ayarları', 'haber-rss'); ?></h2>
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="haber_rss_haber_sayisi"><?php _e('Haber Sayısı', 'haber-rss'); ?></label>
						</th>
						<td>
							<input type="number" 
								   id="haber_rss_haber_sayisi" 
								   name="haber_rss_haber_sayisi" 
								   value="<?php echo esc_attr($haber_sayisi); ?>" 
								   min="5" 
								   max="50" 
								   class="small-text">
							<p class="description"><?php _e('Gösterilecek maksimum haber sayısı (5-50)', 'haber-rss'); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="haber_rss_yukseklik"><?php _e('Widget Yüksekliği', 'haber-rss'); ?></label>
						</th>
						<td>
							<input type="number" 
								   id="haber_rss_yukseklik" 
								   name="haber_rss_yukseklik" 
								   value="<?php echo esc_attr($yukseklik); ?>" 
								   min="150" 
								   max="800" 
								   class="small-text"> px
							<p class="description"><?php _e('Haber widget\'ının piksel cinsinden yüksekliği (150-800)', 'haber-rss'); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="haber_rss_animasyon_hizi"><?php _e('Animasyon Hızı', 'haber-rss'); ?></label>
						</th>
						<td>
							<input type="number" 
								   id="haber_rss_animasyon_hizi" 
								   name="haber_rss_animasyon_hizi" 
								   value="<?php echo esc_attr($animasyon_hizi); ?>" 
								   min="10" 
								   max="120" 
								   class="small-text"> <?php _e('saniye', 'haber-rss'); ?>
							<p class="description"><?php _e('Haberlerin tamamen kayması için geçen süre (10-120 saniye)', 'haber-rss'); ?></p>
						</td>
					</tr>
				</table>
			</div>
			
			<div class="haber-rss-card">
				<h2><?php _e('Önbellek Ayarları', 'haber-rss'); ?></h2>
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="haber_rss_cache_suresi"><?php _e('Önbellek Süresi', 'haber-rss'); ?></label>
						</th>
						<td>
							<input type="number" 
								   id="haber_rss_cache_suresi" 
								   name="haber_rss_cache_suresi" 
								   value="<?php echo esc_attr($cache_suresi); ?>" 
								   min="5" 
								   max="60" 
								   class="small-text"> <?php _e('dakika', 'haber-rss'); ?>
							<p class="description"><?php _e('Haberlerin ne sıklıkla yenileneceği (5-60 dakika)', 'haber-rss'); ?></p>
						</td>
					</tr>
				</table>
			</div>
			
			<?php submit_button(__('Ayarları Kaydet', 'haber-rss')); ?>
		</form>
		
		<div class="haber-rss-card">
			<h2><?php _e('Kullanım', 'haber-rss'); ?></h2>
			<p><?php _e('Haber akışını sayfanıza eklemek için aşağıdaki shortcode\'u kullanın:', 'haber-rss'); ?></p>
			<code class="shortcode-example">[haber_rss]</code>
			
			<h3><?php _e('Shortcode Parametreleri (Opsiyonel)', 'haber-rss'); ?></h3>
			<table class="widefat shortcode-params">
				<thead>
					<tr>
						<th><?php _e('Parametre', 'haber-rss'); ?></th>
						<th><?php _e('Açıklama', 'haber-rss'); ?></th>
						<th><?php _e('Varsayılan', 'haber-rss'); ?></th>
						<th><?php _e('Örnek', 'haber-rss'); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><code>kaynak</code></td>
						<td><?php _e('Haber kaynağı (ntv, cnn, karisik)', 'haber-rss'); ?></td>
						<td><?php _e('Ayarlardaki değer', 'haber-rss'); ?></td>
						<td><code>[haber_rss kaynak="ntv"]</code></td>
					</tr>
					<tr>
						<td><code>limit</code></td>
						<td><?php _e('Gösterilecek haber sayısı', 'haber-rss'); ?></td>
						<td><?php _e('Ayarlardaki değer', 'haber-rss'); ?></td>
						<td><code>[haber_rss limit="15"]</code></td>
					</tr>
					<tr>
						<td><code>yukseklik</code></td>
						<td><?php _e('Widget yüksekliği (px)', 'haber-rss'); ?></td>
						<td><?php _e('Ayarlardaki değer', 'haber-rss'); ?></td>
						<td><code>[haber_rss yukseklik="400"]</code></td>
					</tr>
					<tr>
						<td><code>hiz</code></td>
						<td><?php _e('Animasyon hızı (saniye)', 'haber-rss'); ?></td>
						<td><?php _e('Ayarlardaki değer', 'haber-rss'); ?></td>
						<td><code>[haber_rss hiz="20"]</code></td>
					</tr>
				</tbody>
			</table>
		</div>
		
		<div class="haber-rss-card preview-card">
			<h2><?php _e('Önizleme', 'haber-rss'); ?></h2>
			<div class="haber-rss-preview">
				<?php echo do_shortcode('[haber_rss]'); ?>
			</div>
		</div>
	</div>
	<?php
}


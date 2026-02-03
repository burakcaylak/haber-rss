/**
 * Haber RSS - Frontend JavaScript
 * Kayan haber ticker işlevselliği
 */

(function($) {
    'use strict';

    // DOM hazır olduğunda
    $(document).ready(function() {
        initHaberRss();
    });

    /**
     * Haber RSS Widget'larını başlat
     */
    function initHaberRss() {
        $('.haber-rss-container').each(function() {
            var $container = $(this);
            var $ticker = $container.find('.haber-rss-ticker');
            var $viewport = $container.find('.haber-rss-viewport');
            
            // Duplicate content for seamless loop
            duplicateContent($ticker);
            
            // Hover durumunu işle
            handleHover($container, $ticker);
            
            // Viewport yüksekliğini ayarla
            adjustViewport($container, $viewport);
        });
    }

    /**
     * İçeriği çoğalt (sonsuz kaydırma için)
     */
    function duplicateContent($ticker) {
        var $items = $ticker.children().clone();
        $ticker.append($items);
    }

    /**
     * Hover durumunu işle
     */
    function handleHover($container, $ticker) {
        var isPaused = false;
        
        $container.on('mouseenter', function() {
            isPaused = true;
            $ticker.css('animation-play-state', 'paused');
        });
        
        $container.on('mouseleave', function() {
            isPaused = false;
            $ticker.css('animation-play-state', 'running');
        });
    }

    /**
     * Viewport yüksekliğini ayarla
     */
    function adjustViewport($container, $viewport) {
        var height = $container.css('--haber-rss-height');
        if (height) {
            $viewport.css('height', height);
        }
    }

    /**
     * Haberleri AJAX ile yenile
     */
    window.haberRssRefresh = function(containerId) {
        var $container = $('#' + containerId);
        if (!$container.length) return;
        
        var kaynak = $container.data('kaynak');
        
        $.ajax({
            url: haberRss.ajax_url,
            type: 'POST',
            data: {
                action: 'haber_rss_refresh',
                nonce: haberRss.nonce,
                kaynak: kaynak
            },
            beforeSend: function() {
                $container.addClass('loading');
            },
            success: function(response) {
                if (response.success && response.data.news) {
                    updateNewsItems($container, response.data.news);
                }
            },
            error: function() {
                console.error('Haber RSS: Haberler yenilenirken hata oluştu');
            },
            complete: function() {
                $container.removeClass('loading');
            }
        });
    };

    /**
     * Haber öğelerini güncelle
     */
    function updateNewsItems($container, news) {
        var $ticker = $container.find('.haber-rss-ticker');
        var html = '';
        
        $.each(news, function(index, item) {
            html += '<a href="' + escapeHtml(item.link) + '" target="_blank" rel="noopener noreferrer" class="haber-rss-item">';
            html += '<span class="haber-rss-item-title">' + escapeHtml(item.title) + '</span>';
            html += '<span class="haber-rss-item-time">' + timeAgo(item.date) + '</span>';
            html += '</a>';
        });
        
        // İçeriği güncelle ve tekrar çoğalt
        $ticker.html(html);
        duplicateContent($ticker);
        
        // Güncelleme zamanını güncelle
        var now = new Date();
        var timeStr = now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString().padStart(2, '0');
        $container.find('.haber-rss-update-time').text('Son güncelleme: ' + timeStr);
    }

    /**
     * HTML karakterlerini escape et
     */
    function escapeHtml(text) {
        if (!text) return '';
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Zaman farkı hesapla
     */
    function timeAgo(dateString) {
        var now = new Date();
        var date = new Date(dateString);
        var diff = Math.floor((now - date) / 1000);
        
        if (diff < 60) {
            return 'Az önce';
        } else if (diff < 3600) {
            var mins = Math.floor(diff / 60);
            return mins === 1 ? '1 dakika önce' : mins + ' dakika önce';
        } else if (diff < 86400) {
            var hours = Math.floor(diff / 3600);
            return hours === 1 ? '1 saat önce' : hours + ' saat önce';
        } else {
            var days = Math.floor(diff / 86400);
            return days === 1 ? '1 gün önce' : days + ' gün önce';
        }
    }

})(jQuery);


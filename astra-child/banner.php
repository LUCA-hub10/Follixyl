<?php
// banner.php - Bannière promo globale

if ( ! defined( 'ABSPATH' ) ) exit; // Sécurité

function custom_global_banner() {
    ?>
    <div id="custom-notice">
        <div class="notice-text">
            🚀 Rediscover stronger, thicker, and more radiant hair full of vitality !
        </div>
    </div>
    <?php
}
add_action('wp_body_open', 'custom_global_banner');
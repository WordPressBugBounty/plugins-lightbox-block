<?php
/**
 * Plugin Name: All In One Lightbox – show any media in beautiful popups
 * Plugin URI: https://bplugins.com/products/lightbox-block/
 * Description: Lightbox block is an excellent choice for your WordPress Lightbox Block.
 * Version: 1.4.0
 * Requires at least: 6.5
 * Requires PHP: 7.1
 * Author: bPlugins
 * Author URI: https://bplugins.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: lightbox-block
 */

// ABS PATH
if (!defined('ABSPATH')) {exit;}

    // Constant
    define('BPLLB_VERSION', '1.4.0');
    
    define('BPLLB_ASSETS_DIR', plugin_dir_url(__FILE__) . 'assets/');
    define('BPLLB_DIR_URL', plugin_dir_url(__FILE__));
    define('BPLLB_DIR_PATH', plugin_dir_path(__FILE__));
    
    // Lightbox Block Pro looks for this function to tell that the free plugin is loaded. It does nothing else.
    if (!function_exists('lbb_fs')) {
        function lbb_fs() // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Name kept: Lightbox Block Pro checks for it.
        {
            return null;
        }
    }

    // Light Box
    if (!class_exists('BPLLB_Plugin')) {
        class BPLLB_Plugin
        {
            public function __construct(){ 
                $this->load_classes();
                add_action('init', [$this, 'onInit']);
                add_action('enqueue_block_assets', [$this, 'enqueueBlockAssets'], 10);
                add_action('wp_ajax_bpllb_get_image_id', [$this, 'bpllb_get_image_id']);
                add_filter( 'plugin_action_links', [$this, 'plugin_action_links'], 10, 2 ); 
            }

            function onInit(){
                register_block_type( __DIR__ . '/build' );
            }

            public function enqueueBlockAssets(){
                wp_register_style( 'bpllb-font-awesome', BPLLB_ASSETS_DIR . 'css/font-awesome.min.css', [], '7.3.1' ); // Icon — enqueued via block.json when block is present
                
                wp_register_style('bpllb-shortcode', BPLLB_ASSETS_DIR . 'css/shortcode.css', [], BPLLB_VERSION);

                wp_register_style('bpllb-plyr-style', BPLLB_ASSETS_DIR . 'css/plyr.min.css', [], BPLLB_VERSION);

                wp_register_script('bpllb-plyr-script', BPLLB_ASSETS_DIR . 'js/plyr.min.js', [], BPLLB_VERSION, true);
                wp_register_script('bpllb-shortcode', BPLLB_ASSETS_DIR . 'js/shortcode.js', [], BPLLB_VERSION, true);

                wp_localize_script('bpllb-plyr-script', 'bpllbMediaUrlId', [
                    'ajaxUrl' => admin_url('admin-ajax.php'),
                    'nonce' => wp_create_nonce('bpllb_get_image_id'),
                    'assetsUrl' => BPLLB_ASSETS_DIR,
                ]);
            }

            //Class loaded
            public function load_classes () {
                 
                require_once plugin_dir_path(__FILE__) . '/inc/AdminMenu.php';
                require_once plugin_dir_path(__FILE__) . '/inc/custom-shortcode.php';
                require_once plugin_dir_path(__FILE__) . '/inc/WebP.php';
                require_once plugin_dir_path(__FILE__) . '/inc/LazyConflicts.php';
                require_once plugin_dir_path(__FILE__) . '/inc/AutoLightbox.php';
                require_once plugin_dir_path(__FILE__) . '/inc/ImageProtection.php';
            }

            public function bpllb_get_image_id(){

                check_ajax_referer("bpllb_get_image_id", "nonce" );

                if ( ! current_user_can( 'edit_posts' ) ) {
                    wp_send_json_error( ['message' => 'Insufficient permissions'] );
                }

                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON is decoded first, then each field is sanitized individually below.
                $raw_items = isset($_POST['items']) ? wp_unslash($_POST['items']) : '';
                $decoded_items = json_decode($raw_items, true);

                if (!is_array($decoded_items)) {
                    wp_send_json_error(['message' => 'Invalid data']);
                }

                $response = [];

                foreach ($decoded_items as $item) {
                    $type = isset($item['type']) ? sanitize_text_field($item['type']) : '';

                    if ( 'image' === $type ) {
                        $content = isset($item['content']) ? esc_url_raw($item['content']) : '';
                    } else {
                        $content = isset($item['thumbnail']) ? esc_url_raw($item['thumbnail']) : '';
                    }

                    $attachment_id = attachment_url_to_postid($content);
                    $item['type'] = $type;
                    $item['id'] = $attachment_id;
                    $response[] = $item;
                }
                wp_send_json_success($response);
            }

            public function plugin_action_links($links, $file) {
            
            if( plugin_basename( __FILE__ ) == $file ) {

                $dashboardLink = admin_url( 'edit.php?post_type=lbb&page=lightbox-block' );

                $links['dashboard'] = sprintf( '<a href="%s">%s</a>', esc_url( $dashboardLink ), esc_html__( 'Dashboard', 'lightbox-block' ) );
            }
 
            return $links;
        }
        }
        new BPLLB_Plugin;
    }

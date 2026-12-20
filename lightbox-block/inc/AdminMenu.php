<?php
if (!defined('ABSPATH')) {exit;}
if(!class_exists('BPLLB_Admin_Menu')) {
    class BPLLB_Admin_Menu{

        // "Delete data on uninstall" (Settings → Uninstall), read by uninstall.php
        const OPTIONS_KEY = 'bpllb_options';
        const UNINSTALL_ACTION = 'bpllb_save_uninstall_option';

        public function __construct(){
            add_action( 'admin_enqueue_scripts', [$this, 'adminEnqueueScripts'] );
            add_action('admin_menu', [$this, 'adminMenu']);
            add_action( 'wp_ajax_' . self::UNINSTALL_ACTION, [ $this, 'saveUninstallOption' ] );
            add_filter( 'default_content', [ $this, 'starterContent' ], 10, 2 );
            add_filter( 'default_title', [ $this, 'starterTitle' ], 10, 2 );
        }

        public static function deleteDataOnUninstall() {
            return ! empty( ( (array) get_option( self::OPTIONS_KEY, [] ) )['delete_data_on_uninstall'] );
        }

        // Saves the "Delete data on uninstall" switch. Administrators only.
        public function saveUninstallOption() {
            check_ajax_referer( self::UNINSTALL_ACTION, 'nonce' );

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( __( 'Permission denied.', 'lightbox-block' ), 403 );
            }

            $enabled = isset( $_POST['enabled'] ) && 'true' === sanitize_text_field( wp_unslash( $_POST['enabled'] ) );

            $options = (array) get_option( self::OPTIONS_KEY, [] );
            $options['delete_data_on_uninstall'] = $enabled;
            update_option( self::OPTIONS_KEY, $options, false );

            wp_send_json_success( [
                'enabled' => $enabled,
                'message' => $enabled
                    ? __( 'All plugin data will be deleted when uninstalled.', 'lightbox-block' )
                    : __( 'Plugin data will be preserved when uninstalled.', 'lightbox-block' ),
            ] );
        }

        // "Try it in a new page" (Settings → Lazy Load): new page opens with a Lightbox gallery block
        private function isStarter( $post ) {
            return isset( $_GET['bpllb_starter'] ) && 'page' === ( $post->post_type ?? '' ) && current_user_can( 'edit_pages' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only fills a new draft
        }

        public function starterContent( $content, $post ) {
            return $this->isStarter( $post ) && '' === $content ? '<!-- wp:lbb/lightbox {"lightboxType":"gallery"} /-->' : $content;
        }

        public function starterTitle( $title, $post ) {
            return $this->isStarter( $post ) && '' === $title ? __( 'Lightbox Gallery', 'lightbox-block' ) : $title;
        }

        public function adminMenu(){

            $menuIcon = "<svg xmlns='http://www.w3.org/2000/svg' width='32px' height='32px' viewBox='0 0 32 32'>
            <path fill='#fff' d='M28,4H10A2.0059,2.0059,0,0,0,8,6V20a2.0059,2.0059,0,0,0,2,2H28a2.0059,2.0059,0,0,0,2-2V6A2.0059,2.0059,0,0,0,28,4Zm0,16H10V6H28Z' /><path fill='#fff' d='M18,26H4V16H6V14H4a2.0059,2.0059,0,0,0-2,2V26a2.0059,2.0059,0,0,0,2,2H18a2.0059,2.0059,0,0,0,2-2V24H18Z' /></svg>";
            
                // Settings page: Auto Lightbox, Protection and Lazy Load
                add_submenu_page(
                    'edit.php?post_type=lbb',
                    __('Settings', 'lightbox-block'),
                    __('Settings', 'lightbox-block'),
                    'manage_options',
                    'lightbox-block-settings',
                    [$this, 'settingsPage']
                );

                add_submenu_page(
                    'edit.php?post_type=lbb',
                    __('Demo & Help', 'lightbox-block'),
                    __('Demo & Help', 'lightbox-block'),
                    'manage_options',
                    'lightbox-block',
                    [$this, 'helpPage']
                );
        }

        function adminEnqueueScripts( $hook ) {

            if( strpos( $hook, 'lightbox-block' ) ){
                wp_enqueue_style( 'bpllb-admin-dashboard', BPLLB_DIR_URL . 'build/admin-dashboard.css', [], BPLLB_VERSION );
                $asset = include BPLLB_DIR_PATH . 'build/admin-dashboard.asset.php';
                $deps = array_unique( array_merge( $asset['dependencies'] ?? [], [ 'react', 'react-dom', 'wp-data', 'wp-api', 'wp-util', 'wp-i18n' ] ) );
                wp_enqueue_script( 'bpllb-admin-dashboard', BPLLB_DIR_URL . 'build/admin-dashboard.js', $deps, $asset['version'] ?? BPLLB_VERSION, true );
                wp_set_script_translations( 'bpllb-admin-dashboard', 'lightbox-block', BPLLB_DIR_PATH . 'languages' );
            }

            $screen = get_current_screen();
            if ( $screen && $screen->post_type === 'lbb' ) {
                wp_enqueue_style( 'bpllb-shortcode', BPLLB_ASSETS_DIR . 'css/shortcode.css', [], BPLLB_VERSION );
                wp_enqueue_script( 'bpllb-shortcode', BPLLB_ASSETS_DIR . 'js/shortcode.js', [], BPLLB_VERSION, true );
            }
	    }

        public function settingsPage() {
            $this->helpPage( 'settings/auto-lightbox' );
        }

        public function helpPage( $initialRoute = '' )
        {?>
            <div
                id='bpllbDashboard'
                data-info='<?php echo esc_attr( wp_json_encode( [
                    'initialRoute' => is_string( $initialRoute ) ? $initialRoute : '',
                    'version' => BPLLB_VERSION,
                    'adminUrl' => admin_url(),
                    'imagesUrl' => BPLLB_ASSETS_DIR . 'img/',
                    'autoLightbox' => class_exists( 'BPLLB_Auto_Lightbox' ) ? BPLLB_Auto_Lightbox::get() : [],
                    'protection' => class_exists( 'BPLLB_Image_Protection' ) ? BPLLB_Image_Protection::get() : [],
                    'wooActive' => class_exists( 'WooCommerce' ),
                    'deleteDataOnUninstall' => self::deleteDataOnUninstall(),
                    'uninstallNonce' => wp_create_nonce( self::UNINSTALL_ACTION ),
                ] ) ); ?>'
            >
            </div>
        <?php } 
    }
    new BPLLB_Admin_Menu();
}
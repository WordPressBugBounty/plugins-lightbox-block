<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Image Protection (Lightbox → Settings → Protection, Free).
 * A deterrent, not a lock: blocks right-click, drag and long-press saving on images in our blocks, their lightbox
 * and Auto Lightbox images. Screenshots and browser developer tools still work.
 * The site settings are every gallery's defaults; a block's Protection panel overrides them per key.
 * Keep in sync with Pro's inc/ImageProtection.php (Pro also hides its Download buttons and adds the Watermark).
 */
if ( ! class_exists( 'BPLLB_Image_Protection' ) ) {
    class BPLLB_Image_Protection {

        const OPTION = 'lbb_protection';
        const HANDLE = 'bpllb-protection';

        private static $settings = null;

        public function __construct() {
            add_action( 'init', [ $this, 'register' ] );
            add_action( 'update_option_' . self::OPTION, [ __CLASS__, 'flush' ] );
            add_action( 'enqueue_block_editor_assets', [ $this, 'editorDefaults' ] );
        }

        public static function defaults() {
            return [
                'enabled'    => false, // off by default: an update never changes a live site on its own
                'rightClick' => true,  // no "Save image" menu on any device: right-click, and long-press on phones (Android contextmenu, iOS callout)
            ];
        }

        public static function get() {
            if ( null === self::$settings ) {
                self::$settings = self::sanitize( get_option( self::OPTION, [] ) );
            }

            return self::$settings;
        }

        public static function flush() {
            self::$settings = null;
        }

        public static function sanitize( $value ) {
            $value = wp_parse_args( is_array( $value ) ? $value : [], self::defaults() );
            $clean = [];
            foreach ( array_keys( self::defaults() ) as $key ) {
                $clean[ $key ] = rest_sanitize_boolean( $value[ $key ] );
            }

            return $clean;
        }

        // A block's own protection values: only the keys it sets
        public static function sanitizeOverrides( $value ) {
            if ( ! is_array( $value ) || ! $value ) {
                return [];
            }

            return array_map( 'rest_sanitize_boolean', array_intersect_key( $value, self::defaults() ) );
        }

        // Saved through /wp/v2/settings from the dashboard page (manage_options)
        public function register() {
            $properties = [];
            foreach ( array_keys( self::defaults() ) as $key ) {
                $properties[ $key ] = [ 'type' => 'boolean' ];
            }
            register_setting( 'bpllb_settings', self::OPTION, [
                'type'              => 'object',
                'default'           => self::defaults(),
                'sanitize_callback' => [ __CLASS__, 'sanitize' ],
                'show_in_rest'      => [
                    'schema' => [
                        'type'                 => 'object',
                        'additionalProperties' => false,
                        'properties'           => $properties,
                    ],
                ],
            ] );
        }

        // Editor panel shows the site values until a block overrides them
        public function editorDefaults() {
            $script = 'window.bpllbProtectionDefaults = ' . wp_json_encode( self::get() ) . ';';
            $script .= 'window.bpllbProtectionSettingsUrl = ' . wp_json_encode( admin_url( 'edit.php?post_type=lbb&page=lightbox-block-settings#/settings/protection' ) ) . ';';
            wp_add_inline_script( 'lbb-lightbox-editor-script', $script, 'before' );
        }

        /**
         * What the front end applies: { protect: {…} } when on. Empty array = nothing to do.
         * $protect: the block's overrides, or null for the site settings alone (Auto Lightbox).
         * Filter bpllb_protection_enabled turns protection off for a page view, e.g. for logged-in editors.
         * The old name lbb_protection_enabled still runs, as deprecated.
         */
        private static function guard( $protect = null ) {
            $guard = [];
            $settings = array_merge( self::get(), self::sanitizeOverrides( $protect ) );
            // Drag is always blocked while protection is on (no setting: in the lightbox a drag only slides)
            $on = $settings['enabled'];
            $enabled = apply_filters_deprecated( 'lbb_protection_enabled', [ $on && ! is_admin(), $settings ], '1.4.0', 'bpllb_protection_enabled' );
            if ( apply_filters( 'bpllb_protection_enabled', $enabled, $settings ) ) {
                unset( $settings['enabled'] );
                $guard['protect'] = $settings;
            }

            return $guard;
        }

        /**
         * Our block (src/render.php): the script loaded when protected.
         * Returns [ $attributes, $guard ]; $guard goes to the block's data-lbb-guard.
         */
        public static function forBlock( $attributes ) {
            $guard = self::guard( $attributes['protection'] ?? [] );
            if ( $guard ) {
                self::enqueue();
            }

            return [ $attributes, $guard ];
        }

        // Auto Lightbox images follow the site settings
        public static function forAutoLightbox() {
            if ( self::guard() ) {
                self::enqueue();
            }
        }

        // Loaded only on pages that have a protected gallery or Auto Lightbox image
        private static function enqueue() {
            if ( wp_script_is( self::HANDLE, 'enqueued' ) ) {
                return;
            }
            $dir = plugin_dir_path( __DIR__ ) . 'build/';
            if ( ! file_exists( $dir . 'protection.asset.php' ) ) {
                return;
            }
            $asset = include $dir . 'protection.asset.php';
            $url = plugin_dir_url( __DIR__ ) . 'build/';

            wp_enqueue_script( self::HANDLE, $url . 'protection.js', $asset['dependencies'], $asset['version'], [ 'in_footer' => true, 'strategy' => 'defer' ] );
            // Site settings, for Auto Lightbox images (blocks carry their own in data-lbb-guard)
            wp_add_inline_script( self::HANDLE, 'window.bpllbGuard = ' . wp_json_encode( (object) self::guard() ) . ';', 'before' );
            if ( file_exists( $dir . 'protection.css' ) ) {
                wp_enqueue_style( self::HANDLE, $url . 'protection.css', [], $asset['version'] );
            }
        }
    }
    new BPLLB_Image_Protection();
}

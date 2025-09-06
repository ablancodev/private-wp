<?php
/*
Plugin Name: Private
Plugin URI: https://example.com/private
Description: Plugin sencillo para forzar login con opciones fáciles de personalización: URL personalizada, logo y CSS del login.
Version: 1.0.0
Author: ablancodev
License: GPL v2 or later
Text Domain: private
*/

if (!defined('ABSPATH')) {
    exit;
}

class Private_Plugin {
    
    private $options;
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'settings_init'));
        add_action('login_enqueue_scripts', array($this, 'custom_login_styles'));
        add_filter('login_headerurl', array($this, 'custom_login_logo_url'));
        add_action('login_head', array($this, 'custom_login_head'));
        
        $this->options = get_option('private_options', array());
    }
    
    public function init() {
        if (!is_user_logged_in() && !$this->is_login_page() && !$this->is_excluded_page()) {
            $this->redirect_to_login();
        }
    }
    
    private function is_login_page() {
        $login_url = $this->get_login_url();
        $current_url = (is_ssl() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        
        return (
            $GLOBALS['pagenow'] === 'wp-login.php' ||
            strpos($current_url, $login_url) !== false ||
            strpos($_SERVER['REQUEST_URI'], 'wp-login.php') !== false
        );
    }
    
    private function is_excluded_page() {
        $excluded = array(
            'wp-admin/admin-ajax.php',
            'wp-cron.php',
            'xmlrpc.php'
        );
        
        foreach ($excluded as $page) {
            if (strpos($_SERVER['REQUEST_URI'], $page) !== false) {
                return true;
            }
        }
        
        return false;
    }
    
    private function redirect_to_login() {
        $login_url = $this->get_login_url();
        $redirect_to = (is_ssl() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        
        wp_redirect($login_url . '?redirect_to=' . urlencode($redirect_to));
        exit;
    }
    
    private function get_login_url() {
        $custom_url = isset($this->options['custom_login_url']) ? $this->options['custom_login_url'] : '';
        
        if (!empty($custom_url)) {
            return home_url($custom_url);
        }
        
        return wp_login_url();
    }
    
    public function custom_login_styles() {
        $logo_url = isset($this->options['login_logo_url']) ? $this->options['login_logo_url'] : '';
        $custom_css = isset($this->options['login_custom_css']) ? $this->options['login_custom_css'] : '';
        
        if (!empty($logo_url) || !empty($custom_css)) {
            echo '<style type="text/css">';
            
            if (!empty($logo_url)) {
                echo '
                .login h1 a {
                    background-image: url(' . esc_url($logo_url) . ') !important;
                    background-size: contain !important;
                    background-repeat: no-repeat !important;
                    background-position: center !important;
                    width: 100% !important;
                    height: 80px !important;
                }';
            }
            
            if (!empty($custom_css)) {
                echo $custom_css;
            }
            
            echo '</style>';
        }
    }
    
    public function custom_login_logo_url() {
        return home_url();
    }
    
    public function custom_login_head() {
        $logo_title = isset($this->options['login_logo_title']) ? $this->options['login_logo_title'] : get_bloginfo('name');
        
        if (!empty($logo_title)) {
            echo '<script type="text/javascript">
                document.addEventListener("DOMContentLoaded", function() {
                    var logo = document.querySelector(".login h1 a");
                    if (logo) {
                        logo.title = "' . esc_js($logo_title) . '";
                    }
                });
            </script>';
        }
    }
    
    public function add_admin_menu() {
        add_options_page(
            'Private',
            'Private',
            'manage_options',
            'private',
            array($this, 'options_page')
        );
    }
    
    public function settings_init() {
        register_setting('private', 'private_options');
        
        add_settings_section(
            'private_general_section',
            __('Configuración General', 'private'),
            null,
            'private'
        );
        
        add_settings_field(
            'custom_login_url',
            __('URL de Login Personalizada', 'private'),
            array($this, 'custom_login_url_render'),
            'private',
            'private_general_section'
        );
        
        add_settings_field(
            'login_logo_url',
            __('URL del Logo', 'private'),
            array($this, 'login_logo_url_render'),
            'private',
            'private_general_section'
        );
        
        add_settings_field(
            'login_logo_title',
            __('Título del Logo', 'private'),
            array($this, 'login_logo_title_render'),
            'private',
            'private_general_section'
        );
        
        add_settings_field(
            'login_custom_css',
            __('CSS Personalizado', 'private'),
            array($this, 'login_custom_css_render'),
            'private',
            'private_general_section'
        );
    }
    
    public function custom_login_url_render() {
        $value = isset($this->options['custom_login_url']) ? $this->options['custom_login_url'] : '';
        echo '<input type="text" name="private_options[custom_login_url]" value="' . esc_attr($value) . '" class="regular-text" />';
        echo '<p class="description">Ejemplo: /mi-login (deja vacío para usar wp-login.php)</p>';
    }
    
    public function login_logo_url_render() {
        $value = isset($this->options['login_logo_url']) ? $this->options['login_logo_url'] : '';
        echo '<input type="url" name="private_options[login_logo_url]" value="' . esc_attr($value) . '" class="regular-text" />';
        echo '<p class="description">URL completa del logo para la página de login</p>';
    }
    
    public function login_logo_title_render() {
        $value = isset($this->options['login_logo_title']) ? $this->options['login_logo_title'] : '';
        echo '<input type="text" name="private_options[login_logo_title]" value="' . esc_attr($value) . '" class="regular-text" />';
        echo '<p class="description">Texto que aparece al pasar el mouse sobre el logo</p>';
    }
    
    public function login_custom_css_render() {
        $value = isset($this->options['login_custom_css']) ? $this->options['login_custom_css'] : '';
        echo '<textarea name="private_options[login_custom_css]" rows="10" cols="50" class="large-text">' . esc_textarea($value) . '</textarea>';
        echo '<p class="description">CSS personalizado para la página de login</p>';
    }
    
    public function options_page() {
        ?>
        <div class="wrap">
            <h1>Private</h1>
            <form action="options.php" method="post">
                <?php
                settings_fields('private');
                do_settings_sections('private');
                submit_button();
                ?>
            </form>
            
            <div class="card" style="margin-top: 20px;">
                <h3>Instrucciones</h3>
                <ul>
                    <li><strong>URL de Login Personalizada:</strong> Si quieres usar una URL diferente a wp-login.php, ingresa la ruta relativa (ej: /mi-login)</li>
                    <li><strong>URL del Logo:</strong> Ingresa la URL completa de tu logo personalizado</li>
                    <li><strong>Título del Logo:</strong> Texto que aparece al hacer hover sobre el logo</li>
                    <li><strong>CSS Personalizado:</strong> Agrega tu CSS personalizado para estilizar la página de login</li>
                </ul>
            </div>
        </div>
        <?php
    }
}

new Private_Plugin();
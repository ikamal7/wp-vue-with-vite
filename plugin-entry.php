<?php

/**
 * Plugin Name: Advanced Author Box
 * Plugin URI: http://wpminers.com/
 * Description: A sample WordPress plugin to implement Vue with tailwind.
 * Author: Hasanuzzaman Shamim
 * Author URI: http://hasanuzzaman.com/
 * Version: 1.0.6
 * Text Domain: advanced-author-box
 */
define('ADVANCEDAUTHORBOX_URL', plugin_dir_url(__FILE__));
define('ADVANCEDAUTHORBOX_DIR', plugin_dir_path(__FILE__));

define('ADVANCEDAUTHORBOX_VERSION', '1.0.5');

// This will automatically update, when you run dev or production
define('ADVANCEDAUTHORBOX_DEVELOPMENT', 'yes');

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
	ob_start();
	require_once __DIR__ . '/vendor/autoload.php';
	ob_end_clean();
}

class advancedAuthorBox {
	public function boot()
	{
		$this->loadClasses();
		//$this->disableUpdateNag();
		$this->registerShortCodes();
		$this->registerEntities();
		$this->renderMenu();
		$this->loadTextDomain();
	}

	public function loadClasses()
	{
		require_once ADVANCEDAUTHORBOX_DIR . 'routes/web.php';
	}

	public function renderMenu()
	{
		add_action('admin_menu', function () {
			if (!current_user_can('manage_options')) {
				return;
			}
			global $submenu;
			add_menu_page(
				'advancedAuthorBox',
				'Advanced Author Box',
				'manage_options',
				'advanced-author-box.php',
				array($this, 'renderAdminPage'),
				'dashicons-editor-code',
				25
			);
			$submenu['advanced-author-box.php']['dashboard'] = array(
				'Dashboard',
				'manage_options',
				'admin.php?page=advanced-author-box.php#/',
			);
			$submenu['advanced-author-box.php']['contact'] = array(
				'Contact',
				'manage_options',
				'admin.php?page=advanced-author-box.php#/contact',
			);
		});
	}

	/**
	 * Main admin Page where the Vue app will be rendered
	 * For translatable string localization you may use like this
	 * 
	 *      add_filter('advancedauthorbox/frontend_translatable_strings', function($translatable){
	 *          $translatable['world'] = __('World', 'advanced-author-box');
	 *          return $translatable;
	 *      }, 10, 1);
	 */
	public function renderAdminPage()
	{
		$loadAssets = new \advancedAuthorBox\Foundation\LoadAssets();
		$loadAssets->admin();

		$translatable = apply_filters('advancedauthorbox/frontend_translatable_strings', array(
			'hello' => __('Hello', 'advanced-author-box'),
		));

		$advancedauthorbox = apply_filters('advancedauthorbox/admin_app_vars', array(
			'assets_url' => ADVANCEDAUTHORBOX_URL . 'assets/',
			'ajaxurl' => admin_url('admin-ajax.php'),
			'i18n' => $translatable
		));

		wp_localize_script('advancedauthorbox-script-boot', 'advancedauthorboxAdmin', $advancedauthorbox);

		echo '<div class="advancedauthorbox-admin-page" id="advancedauthorbox_app">
			<div class="main-menu text-white-200 bg-wheat-600 p-4">
				<router-link to="/">
					Home
				</router-link> |
				<router-link to="/contact" >
					Contacts
				</router-link>
			</div>
			<hr/>
			<router-view></router-view>
		</div>';
	}

	/*
	* NB: text-domain should match exact same as plugin directory name (Plugin Name)
	* WordPress plugin convention: if plugin name is "My Plugin", then text-domain should be "my-plugin"
	* 
	* For PHP you can use __() or _e() function to translate text like this __('My Text', 'advanced-author-box')
	* For Vue you can use $t('My Text') to translate text, You must have to localize "My Text" in PHP first
	* Check example in "renderAdminPage" function, how to localize text for Vue in i18n array
	*/
	public function loadTextDomain()
	{
		load_plugin_textdomain('advanced-author-box', false, basename(dirname(__FILE__)) . '/languages');
	}


	/**
	 * Disable update nag for the dashboard area
	 */
	public function disableUpdateNag()
	{
		add_action('admin_init', function () {
			$disablePages = [
				'advanced-author-box.php',
			];

			if (isset($_GET['page']) && in_array($_GET['page'], $disablePages)) {
				remove_all_actions('admin_notices');
			}
		}, 20);
	}


	/**
	 * Activate plugin
	 * Migrate DB tables if needed
	 */
	public static function activate($newWorkWide)
	{
		require_once ADVANCEDAUTHORBOX_DIR . 'app/Foundation/Activator.php';
		$activator = new \advancedAuthorBox\Foundation\Activator($newWorkWide);
		$activator->boot();
	}

	/**
	 * Register ShortCodes here
	 */
	public function registerShortCodes()
	{
		// Use add_shortcode('shortcode_name', 'function_name') to register shortcode
	}

	/**
	 * Register all post types and taxonomies during activation.
	 */
	public function registerEntities(): void
	{
		$directory = ADVANCEDAUTHORBOX_DIR . 'app/RegistrableEntity';
		$namespace = 'advancedAuthorBox\\RegistrableEntity\\';

		$classes = [];

		foreach (glob($directory . '/*.php') as $file) {
			$className = $namespace . basename($file, '.php');

			if (!class_exists($className)) {
				continue;
			}

			$reflection = new \ReflectionClass($className);

			if (
				$reflection->isSubclassOf(\advancedAuthorBox\Foundation\RegistrableEntity::class)
				&& !$reflection->isAbstract()
			) {
				$classes[] = $className;
			}
		}

		usort($classes, function ($a, $b) {
			return is_subclass_of($a, 'advancedAuthorBox\Foundation\RegistrableEntity\Taxonomy') ? -1 : 1;
		});

		foreach ($classes as $class) {
			(new $class)->boot();
		}
	}

}

(new advancedAuthorBox())->boot();

register_activation_hook(__FILE__, ['advancedAuthorBox', 'activate']);
<?php
/**
 * Plugin Name: Craft Recipe Cards
 * Plugin URI: https://github.com/TABARC-Code/
 * Description: Show off what you make. Craft recipe cards for cooking, resin, etching, soap, ceramics, yarn and more, with amounts, scaling, timings, safety notes and shop links.
 * Version: 1.4.0
 * Author: TABARC-Code
 * Author URI: https://github.com/TABARC-Code/
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: craft-recipe-cards
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Plugin constants.
 */
define( 'CRC_VERSION', '1.4.0' );
define( 'CRC_FILE', __FILE__ );
define( 'CRC_DIR', plugin_dir_path( __FILE__ ) );
define( 'CRC_URL', plugin_dir_url( __FILE__ ) );

require_once CRC_DIR . 'includes/class-crc-crafts.php';
require_once CRC_DIR . 'includes/class-crc-safety.php';
require_once CRC_DIR . 'includes/class-crc-plugin.php';
require_once CRC_DIR . 'includes/class-crc-cpt.php';
require_once CRC_DIR . 'includes/class-crc-meta.php';
require_once CRC_DIR . 'includes/class-crc-renderer.php';
require_once CRC_DIR . 'includes/class-crc-schema.php';
require_once CRC_DIR . 'includes/class-crc-listing.php';
require_once CRC_DIR . 'includes/class-crc-block.php';
require_once CRC_DIR . 'includes/class-crc-taxonomies.php';
require_once CRC_DIR . 'includes/class-crc-stock.php';
require_once CRC_DIR . 'includes/class-crc-token.php';
require_once CRC_DIR . 'includes/class-crc-material-library.php';
require_once CRC_DIR . 'includes/class-crc-equivalents.php';
require_once CRC_DIR . 'includes/class-crc-collection.php';

// Must sit at top level. Added inside plugins_loaded these never fire.
register_activation_hook( __FILE__, array( '\\CraftRecipeCards\\CRC_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( '\\CraftRecipeCards\\CRC_Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', static function () {
	\CraftRecipeCards\CRC_Plugin::instance();
}, 1 );

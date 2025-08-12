<?php
/**
 * Plugin Name: RS-PrayBox+
 * Plugin URI: https://www.radioservers.com/store
 * Description: This is a premium plugin containing advanced features that facilitates intercessory prayer by allowing visitors to post prayer requests and/or respond to prayer requests that have been posted by clicking on a button indicating that the prayer request has been prayed for. At the end of each day, visitors who have submitted prayer requests receive an email that tells them how many times they have been prayed for that day.
 * Version: 1.0.1
 * Author: RadioServers
 * Author URI: https://www.radioservers.com/store
 * Text Domain: rs-praybox
 * Domain Path: /lang/
 * License: Commercial.
 * Requires PHP: 7.4
 * Requires at least: 6.0
 * Tested up to: 6.3
 * Stable tag: trunk

 * @category   Plugin
 * @package    WordPress
 * @subpackage PrayBoxPuls
 * @author     Bob Thonton | https://www.radioservers.com/store
 */
defined( 'ABSPATH' ) or die('Silence');

define( 'PBX_FILE', __FILE__ );
require_once dirname( PBX_FILE ) . '/includes/class-wp-prayboxplus.php';

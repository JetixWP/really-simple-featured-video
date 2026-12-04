<?php
/**
 * Options management.
 *
 * @package RSFV
 */

namespace RSFV;

defined( 'ABSPATH' ) || exit;

/**
 * RSFV options registration and management.
 */
class Options {
	/**
	 * Class instance.
	 *
	 * @var $instace
	 */
	protected static $instance;

	/**
	 * Options key.
	 */
	const OPTION_KEY = 'rsfv_options';

	/**
	 * Get an instance of class.
	 *
	 * @return Options
	 */
	public static function get_instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Checks whether or not a value is set for the given option.
	 *
	 * @param string $option Option name.
	 * @return bool True if value set, false otherwise.
	 */
	public function has( $option ) {
		$options = get_option( self::OPTION_KEY );

		/**
		 * Filters whether a value is set for an option when it is read.
		 *
		 * Read-only: never used when settings are saved.
		 *
		 * @since 2.0.0
		 *
		 * @param bool   $has    Whether a value is stored.
		 * @param string $option Option name.
		 */
		return (bool) apply_filters( 'rsfv_option_has', isset( $options[ $option ] ), $option );
	}

	/**
	 * Get a single option, or all if no key is provided.
	 *
	 * @param string|array|bool $key Option key.
	 * @param mixed             $default Default value.
	 * @return array|string|bool
	 */
	public function get( $key = false, $default = false ) {
		$options = get_option( self::OPTION_KEY );

		if ( ! $options || ! is_array( $options ) ) {
			$options = array();
		}

		if ( false !== $key ) {
			$value = isset( $options[ $key ] ) ? $options[ $key ] : $default;

			/**
			 * Filters a single option value when it is read.
			 *
			 * Read-only: set() reads the stored options without this filter, so a
			 * filtered value is never written back.
			 *
			 * @since 2.0.0
			 *
			 * @param mixed  $value   Stored value, or the default.
			 * @param string $key     Option key.
			 * @param mixed  $default Default passed by the caller.
			 */
			return apply_filters( 'rsfv_option_value', $value, $key, $default );
		}

		return $options;
	}

	/**
	 * Update a single option.
	 *
	 * @param string $key Option key.
	 * @param mixed  $value Option value.
	 * @return void
	 */
	public function set( $key, $value ) {
		$options         = $this->get();
		$options[ $key ] = $value;
		update_option( self::OPTION_KEY, $options );
	}

	/**
	 * Delete a single option.
	 *
	 * @param string $key Option key.
	 * @return void
	 */
	public function delete( $key ) {
		$options = $this->get();
		if ( ! isset( $options[ $key ] ) ) {
			return;
		}

		unset( $options[ $key ] );
		update_option( self::OPTION_KEY, $options );
	}
}

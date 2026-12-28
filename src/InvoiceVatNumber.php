<?php
/**
 * @package Daan\EDD\BetterAccount
 * @author  Daan van den Bergh
 * @url https://daan.dev
 * @license MIT
 */

namespace Daan\EDD\BetterAccount;

use EDD\Pro\Taxes\VAT\Order as VAT;

/**
 * Shows the customer's VAT number once on the invoice.
 *
 * The invoice has two VAT number fields: "Tax/VAT", which the customer can fill in themselves for the invoice (it
 * doesn't change the order), and EDD Pro's "VAT Details" block with the VAT number from the checkout (the one that's
 * validated and decides the reverse charge). If both hold the same number, it's printed twice. This hides the "Tax/VAT"
 * line in that case. A different number stays visible.
 */
class InvoiceVatNumber {
	/**
	 * The order meta key of the "Tax/VAT" field. @see edd_invoices_get_custom_order_meta()
	 */
	const META_KEY = 'invoices_vat';

	/**
	 * The order the invoice is rendered for.
	 *
	 * @var int
	 */
	private $order_id = 0;

	/**
	 * Build class.
	 */
	public function __construct() {
		// Around the "Invoice From" and "Invoice To" columns, which EDD Pro renders at priority 10.
		add_action( 'edd_invoices_invoice_contacts', [ $this, 'start' ], 1 );
		add_action( 'edd_invoices_invoice_contacts', [ $this, 'stop' ], 999 );
	}

	/**
	 * @param \EDD\Orders\Order $order
	 *
	 * @return void
	 */
	public function start( $order ) {
		if ( ! class_exists( VAT::class ) ) {
			return;
		}

		$this->order_id = (int) $order->id;

		add_filter( 'get_edd_order_metadata', [ $this, 'maybe_hide' ], 10, 3 );
	}

	/**
	 * @return void
	 */
	public function stop() {
		remove_filter( 'get_edd_order_metadata', [ $this, 'maybe_hide' ] );

		$this->order_id = 0;
	}

	/**
	 * Returns an empty "Tax/VAT" field if the "VAT Details" block shows the same number.
	 *
	 * @param mixed  $value
	 * @param int    $order_id
	 * @param string $meta_key
	 *
	 * @return mixed
	 */
	public function maybe_hide( $value, $order_id, $meta_key ) {
		if ( self::META_KEY !== $meta_key || (int) $order_id !== $this->order_id ) {
			return $value;
		}

		// Read the real value without this filter.
		remove_filter( 'get_edd_order_metadata', [ $this, 'maybe_hide' ] );
		$invoice_vat = edd_get_order_meta( $order_id, self::META_KEY, true );
		add_filter( 'get_edd_order_metadata', [ $this, 'maybe_hide' ], 10, 3 );

		$vat = VAT::get( $order_id );

		// EDD Pro only shows "VAT Details" for EU orders with a VAT number. @see \EDD\Pro\Taxes\VAT\Invoices::add_customer_vat()
		if ( ! $vat->is_eu_payment || empty( $vat->vat_number ) ) {
			return $value;
		}

		$checkout_vat = $this->normalize( $vat->vat_number );
		$prefixes     = $this->get_prefixes( $checkout_vat );

		if ( $this->strip_prefix( $this->normalize( $invoice_vat ), $prefixes ) !== $this->strip_prefix( $checkout_vat, $prefixes ) ) {
			return $value;
		}

		return [ '' ];
	}

	/**
	 * "DE 123.456.789" and "de123456789" are the same number.
	 *
	 * @param string $number
	 *
	 * @return string
	 */
	private function normalize( $number ) {
		return strtoupper( preg_replace( '/[^a-z0-9]/i', '', (string) $number ) );
	}

	/**
	 * The country prefix of the checkout VAT number, which always has one. Greece's is EL or GR.
	 *
	 * @param string $checkout_vat A normalized VAT number.
	 *
	 * @return string[]
	 */
	private function get_prefixes( $checkout_vat ) {
		$prefix = substr( $checkout_vat, 0, 2 );

		return in_array( $prefix, [ 'EL', 'GR' ], true ) ? [ 'EL', 'GR' ] : [ $prefix ];
	}

	/**
	 * Customers don't always type the country prefix, so "DE123456789" and "123456789" are the same number. Only that
	 * country's prefix is removed: letters which belong to the number itself stay, e.g. the key in French VAT number
	 * "FRAB123456789".
	 *
	 * @param string   $number   A normalized VAT number.
	 * @param string[] $prefixes
	 *
	 * @return string
	 */
	private function strip_prefix( $number, $prefixes ) {
		foreach ( $prefixes as $prefix ) {
			if ( strpos( $number, $prefix ) === 0 ) {
				return substr( $number, 2 );
			}
		}

		return $number;
	}
}

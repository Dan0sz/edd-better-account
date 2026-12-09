<?php
/**
 * @package Daan\EDD\BetterAccount
 * @author  Daan van den Bergh
 * @url https://daan.dev
 * @license MIT
 */

namespace Daan\EDD\BetterAccount;

/**
 * Software Licensing refuses downloads (e.g. from Your Files) when the purchase's license key is expired, and tells the
 * customer to renew it. This turns "Renew your license key" into a link that puts the renewal in the cart, so they can go
 * straight to the checkout.
 */
class ExpiredDownload {
	private $text_domain = 'edd-better-account';

	/**
	 * Build class.
	 */
	public function __construct() {
		add_filter( 'edd_sl_license_can_download', [ $this, 'add_renewal_link' ], 10, 2 );
	}

	/**
	 * Same check as EDD_Software_Licensing::license_can_download(): one license for this download in this order, and it's
	 * expired.
	 *
	 * @param array $can_download
	 * @param array $args The arguments of a verified download link, empty on the receipt.
	 *
	 * @return array
	 */
	public function add_renewal_link( $can_download, $args ) {
		if ( ! empty( $can_download['success'] ) || empty( $args['download'] ) || empty( $args['payment'] ) ) {
			return $can_download;
		}

		$query    = new \EDD\SoftwareLicensing\Database\Queries\License();
		$licenses = $query->query(
			[
				'download_id' => (int) $args['download'],
				'payment_id'  => (int) $args['payment'],
			]
		);

		if ( count( $licenses ) !== 1 || $licenses[0]->status !== 'expired' ) {
			return $can_download;
		}

		$license     = edd_software_licensing()->get_license( $licenses[0]->id );
		$renewal_url = $license ? $license->get_renewal_url() : '';

		// E.g. renewals are disabled, or the order isn't complete.
		if ( ! $renewal_url ) {
			return $can_download;
		}

		$can_download['message'] = sprintf(
			/* translators: %s: URL that adds the license renewal to the cart. */
			__( 'Your license key for this purchase is expired. <a href="%s">Renew your license key</a> and you will be allowed to download your files again.', $this->text_domain ),
			esc_url( $renewal_url )
		);

		return $can_download;
	}
}

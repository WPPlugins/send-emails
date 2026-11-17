<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Get a contact.
 *
 * Since 2.7.0 contacts live only in the custom tables, so this returns a
 * Contact model (the v1.x CPT is gone).
 *
 * @param mixed $data Contact ID, email address or Contact model.
 *
 * @since 1.0.0
 * @return \SendEmails\Models\Contact|false The contact, or false if not found.
 */
function sende_get_contact( $data ) {
	if ( $data instanceof \SendEmails\Models\Contact ) {
		return $data;
	}

	if ( is_numeric( $data ) ) {
		$contact = \SendEmails\Models\Contact::find( $data );
	} elseif ( is_string( $data ) && is_email( $data ) ) {
		$contact = \SendEmails\Models\Contact::find_by_email( $data );
	} else {
		$contact = null;
	}

	return $contact ? $contact : false;
}

/**
 * Get contacts.
 *
 * Since 2.7.0 this queries the custom contacts table and accepts the Model
 * query args (search, status, per_page, page, orderby, order, …).
 *
 * @param array $args Query args.
 * @param bool  $count Whether to return a count.
 *
 * @since 1.0.0
 * @return \SendEmails\Models\Contact[]|int The contacts or their count.
 */
function sende_get_contacts( $args = array(), $count = false ) {
	$args = wp_parse_args(
		$args,
		array(
			'orderby'  => 'id',
			'order'    => 'ASC',
			'per_page' => -1, // v1.x returned every contact; pass per_page/page to paginate.
		)
	);

	if ( $count ) {
		return \SendEmails\Models\Contact::count( $args );
	}

	return \SendEmails\Models\Contact::results( $args );
}

/**
 * Get settings option.
 *
 * @param string $option Option name.
 * @param mixed  $default_value Default value.
 *
 * @since 1.0.0
 * @retun mixed|null
 */
function sende_get_settings( $option, $default_value = null ) {
	$options = get_option( 'sende_settings', array() );

	return isset( $options[ $option ] ) ? $options[ $option ] : $default_value;
}

/**
 * Get countries.
 *
 * @since 1.0.0
 * @return array An array of country codes and names.
 */
function sende_get_countries() {
	return apply_filters(
		'sende_countries_list',
		array(
			'AF' => __( 'Afghanistan', 'send-emails' ),
			'AX' => __( 'Åland Islands', 'send-emails' ),
			'AL' => __( 'Albania', 'send-emails' ),
			'DZ' => __( 'Algeria', 'send-emails' ),
			'AS' => __( 'American Samoa', 'send-emails' ),
			'AD' => __( 'Andorra', 'send-emails' ),
			'AO' => __( 'Angola', 'send-emails' ),
			'AI' => __( 'Anguilla', 'send-emails' ),
			'AQ' => __( 'Antarctica', 'send-emails' ),
			'AG' => __( 'Antigua and Barbuda', 'send-emails' ),
			'AR' => __( 'Argentina', 'send-emails' ),
			'AM' => __( 'Armenia', 'send-emails' ),
			'AW' => __( 'Aruba', 'send-emails' ),
			'AU' => __( 'Australia', 'send-emails' ),
			'AT' => __( 'Austria', 'send-emails' ),
			'AZ' => __( 'Azerbaijan', 'send-emails' ),
			'BS' => __( 'Bahamas', 'send-emails' ),
			'BH' => __( 'Bahrain', 'send-emails' ),
			'BD' => __( 'Bangladesh', 'send-emails' ),
			'BB' => __( 'Barbados', 'send-emails' ),
			'BY' => __( 'Belarus', 'send-emails' ),
			'BE' => __( 'Belgium', 'send-emails' ),
			'BZ' => __( 'Belize', 'send-emails' ),
			'BJ' => __( 'Benin', 'send-emails' ),
			'BM' => __( 'Bermuda', 'send-emails' ),
			'BT' => __( 'Bhutan', 'send-emails' ),
			'BO' => __( 'Bolivia', 'send-emails' ),
			'BQ' => __( 'Bonaire, Sint Eustatius and Saba', 'send-emails' ),
			'BA' => __( 'Bosnia and Herzegovina', 'send-emails' ),
			'BW' => __( 'Botswana', 'send-emails' ),
			'BV' => __( 'Bouvet Island', 'send-emails' ),
			'BR' => __( 'Brazil', 'send-emails' ),
			'IO' => __( 'British Indian Ocean Territory', 'send-emails' ),
			'BN' => __( 'Brunei', 'send-emails' ),
			'BG' => __( 'Bulgaria', 'send-emails' ),
			'BF' => __( 'Burkina Faso', 'send-emails' ),
			'BI' => __( 'Burundi', 'send-emails' ),
			'CV' => __( 'Cabo Verde', 'send-emails' ),
			'KH' => __( 'Cambodia', 'send-emails' ),
			'CM' => __( 'Cameroon', 'send-emails' ),
			'CA' => __( 'Canada', 'send-emails' ),
			'KY' => __( 'Cayman Islands', 'send-emails' ),
			'CF' => __( 'Central African Republic', 'send-emails' ),
			'TD' => __( 'Chad', 'send-emails' ),
			'CL' => __( 'Chile', 'send-emails' ),
			'CN' => __( 'China', 'send-emails' ),
			'CX' => __( 'Christmas Island', 'send-emails' ),
			'CC' => __( 'Cocos (Keeling) Islands', 'send-emails' ),
			'CO' => __( 'Colombia', 'send-emails' ),
			'KM' => __( 'Comoros', 'send-emails' ),
			'CG' => __( 'Congo', 'send-emails' ),
			'CD' => __( 'Congo (Democratic Republic)', 'send-emails' ),
			'CK' => __( 'Cook Islands', 'send-emails' ),
			'CR' => __( 'Costa Rica', 'send-emails' ),
			'CI' => __( "Côte d'Ivoire", 'send-emails' ),
			'HR' => __( 'Croatia', 'send-emails' ),
			'CU' => __( 'Cuba', 'send-emails' ),
			'CW' => __( 'Curaçao', 'send-emails' ),
			'CY' => __( 'Cyprus', 'send-emails' ),
			'CZ' => __( 'Czechia', 'send-emails' ),
			'DK' => __( 'Denmark', 'send-emails' ),
			'DJ' => __( 'Djibouti', 'send-emails' ),
			'DM' => __( 'Dominica', 'send-emails' ),
			'DO' => __( 'Dominican Republic', 'send-emails' ),
			'EC' => __( 'Ecuador', 'send-emails' ),
			'EG' => __( 'Egypt', 'send-emails' ),
			'SV' => __( 'El Salvador', 'send-emails' ),
			'GQ' => __( 'Equatorial Guinea', 'send-emails' ),
			'ER' => __( 'Eritrea', 'send-emails' ),
			'EE' => __( 'Estonia', 'send-emails' ),
			'SZ' => __( 'Eswatini', 'send-emails' ),
			'ET' => __( 'Ethiopia', 'send-emails' ),
			'FK' => __( 'Falkland Islands', 'send-emails' ),
			'FO' => __( 'Faroe Islands', 'send-emails' ),
			'FJ' => __( 'Fiji', 'send-emails' ),
			'FI' => __( 'Finland', 'send-emails' ),
			'FR' => __( 'France', 'send-emails' ),
			'GF' => __( 'French Guiana', 'send-emails' ),
			'PF' => __( 'French Polynesia', 'send-emails' ),
			'TF' => __( 'French Southern Territories', 'send-emails' ),
			'GA' => __( 'Gabon', 'send-emails' ),
			'GM' => __( 'Gambia', 'send-emails' ),
			'GE' => __( 'Georgia', 'send-emails' ),
			'DE' => __( 'Germany', 'send-emails' ),
			'GH' => __( 'Ghana', 'send-emails' ),
			'GI' => __( 'Gibraltar', 'send-emails' ),
			'GR' => __( 'Greece', 'send-emails' ),
			'GL' => __( 'Greenland', 'send-emails' ),
			'GD' => __( 'Grenada', 'send-emails' ),
			'GP' => __( 'Guadeloupe', 'send-emails' ),
			'GU' => __( 'Guam', 'send-emails' ),
			'GT' => __( 'Guatemala', 'send-emails' ),
			'GG' => __( 'Guernsey', 'send-emails' ),
			'GN' => __( 'Guinea', 'send-emails' ),
			'GW' => __( 'Guinea-Bissau', 'send-emails' ),
			'GY' => __( 'Guyana', 'send-emails' ),
			'HT' => __( 'Haiti', 'send-emails' ),
			'HM' => __( 'Heard Island and McDonald Islands', 'send-emails' ),
			'VA' => __( 'Holy See', 'send-emails' ),
			'HN' => __( 'Honduras', 'send-emails' ),
			'HK' => __( 'Hong Kong', 'send-emails' ),
			'HU' => __( 'Hungary', 'send-emails' ),
			'IS' => __( 'Iceland', 'send-emails' ),
			'IN' => __( 'India', 'send-emails' ),
			'ID' => __( 'Indonesia', 'send-emails' ),
			'IR' => __( 'Iran', 'send-emails' ),
			'IQ' => __( 'Iraq', 'send-emails' ),
			'IE' => __( 'Ireland', 'send-emails' ),
			'IM' => __( 'Isle of Man', 'send-emails' ),
			'IL' => __( 'Israel', 'send-emails' ),
			'IT' => __( 'Italy', 'send-emails' ),
			'JM' => __( 'Jamaica', 'send-emails' ),
			'JP' => __( 'Japan', 'send-emails' ),
			'JE' => __( 'Jersey', 'send-emails' ),
			'JO' => __( 'Jordan', 'send-emails' ),
			'KZ' => __( 'Kazakhstan', 'send-emails' ),
			'KE' => __( 'Kenya', 'send-emails' ),
			'KI' => __( 'Kiribati', 'send-emails' ),
			'KP' => __( 'Korea (Democratic People\'s Republic)', 'send-emails' ),
			'KR' => __( 'Korea (Republic)', 'send-emails' ),
			'KW' => __( 'Kuwait', 'send-emails' ),
			'KG' => __( 'Kyrgyzstan', 'send-emails' ),
			'LA' => __( 'Lao People\'s Democratic Republic', 'send-emails' ),
			'LV' => __( 'Latvia', 'send-emails' ),
			'LB' => __( 'Lebanon', 'send-emails' ),
			'LS' => __( 'Lesotho', 'send-emails' ),
			'LR' => __( 'Liberia', 'send-emails' ),
			'LY' => __( 'Libya', 'send-emails' ),
			'LI' => __( 'Liechtenstein', 'send-emails' ),
			'LT' => __( 'Lithuania', 'send-emails' ),
			'LU' => __( 'Luxembourg', 'send-emails' ),
			'MO' => __( 'Macao', 'send-emails' ),
			'MG' => __( 'Madagascar', 'send-emails' ),
			'MW' => __( 'Malawi', 'send-emails' ),
			'MY' => __( 'Malaysia', 'send-emails' ),
			'MV' => __( 'Maldives', 'send-emails' ),
			'ML' => __( 'Mali', 'send-emails' ),
			'MT' => __( 'Malta', 'send-emails' ),
			'MH' => __( 'Marshall Islands', 'send-emails' ),
			'MQ' => __( 'Martinique', 'send-emails' ),
			'MR' => __( 'Mauritania', 'send-emails' ),
			'MU' => __( 'Mauritius', 'send-emails' ),
			'YT' => __( 'Mayotte', 'send-emails' ),
			'MX' => __( 'Mexico', 'send-emails' ),
			'FM' => __( 'Micronesia', 'send-emails' ),
			'MD' => __( 'Moldova', 'send-emails' ),
			'MC' => __( 'Monaco', 'send-emails' ),
			'MN' => __( 'Mongolia', 'send-emails' ),
			'ME' => __( 'Montenegro', 'send-emails' ),
			'MS' => __( 'Montserrat', 'send-emails' ),
			'MA' => __( 'Morocco', 'send-emails' ),
			'MZ' => __( 'Mozambique', 'send-emails' ),
			'MM' => __( 'Myanmar', 'send-emails' ),
			'NA' => __( 'Namibia', 'send-emails' ),
			'NR' => __( 'Nauru', 'send-emails' ),
			'NP' => __( 'Nepal', 'send-emails' ),
			'NL' => __( 'Netherlands', 'send-emails' ),
			'NC' => __( 'New Caledonia', 'send-emails' ),
			'NZ' => __( 'New Zealand', 'send-emails' ),
			'NI' => __( 'Nicaragua', 'send-emails' ),
			'NE' => __( 'Niger', 'send-emails' ),
			'NG' => __( 'Nigeria', 'send-emails' ),
			'NU' => __( 'Niue', 'send-emails' ),
			'NF' => __( 'Norfolk Island', 'send-emails' ),
			'MK' => __( 'North Macedonia', 'send-emails' ),
			'MP' => __( 'Northern Mariana Islands', 'send-emails' ),
			'NO' => __( 'Norway', 'send-emails' ),
			'OM' => __( 'Oman', 'send-emails' ),
			'PK' => __( 'Pakistan', 'send-emails' ),
			'PW' => __( 'Palau', 'send-emails' ),
			'PS' => __( 'Palestine, State of', 'send-emails' ),
			'PA' => __( 'Panama', 'send-emails' ),
			'PG' => __( 'Papua New Guinea', 'send-emails' ),
			'PY' => __( 'Paraguay', 'send-emails' ),
			'PE' => __( 'Peru', 'send-emails' ),
			'PH' => __( 'Philippines', 'send-emails' ),
			'PN' => __( 'Pitcairn', 'send-emails' ),
			'PL' => __( 'Poland', 'send-emails' ),
			'PT' => __( 'Portugal', 'send-emails' ),
			'PR' => __( 'Puerto Rico', 'send-emails' ),
			'QA' => __( 'Qatar', 'send-emails' ),
			'RE' => __( 'Réunion', 'send-emails' ),
			'RO' => __( 'Romania', 'send-emails' ),
			'RU' => __( 'Russian Federation', 'send-emails' ),
			'RW' => __( 'Rwanda', 'send-emails' ),
			'BL' => __( 'Saint Barthélemy', 'send-emails' ),
			'SH' => __( 'Saint Helena, Ascension and Tristan da Cunha', 'send-emails' ),
			'KN' => __( 'Saint Kitts and Nevis', 'send-emails' ),
			'LC' => __( 'Saint Lucia', 'send-emails' ),
			'MF' => __( 'Saint Martin (French part)', 'send-emails' ),
			'PM' => __( 'Saint Pierre and Miquelon', 'send-emails' ),
			'VC' => __( 'Saint Vincent and the Grenadines', 'send-emails' ),
			'WS' => __( 'Samoa', 'send-emails' ),
			'SM' => __( 'San Marino', 'send-emails' ),
			'ST' => __( 'Sao Tome and Principe', 'send-emails' ),
			'SA' => __( 'Saudi Arabia', 'send-emails' ),
			'SN' => __( 'Senegal', 'send-emails' ),
			'RS' => __( 'Serbia', 'send-emails' ),
			'SC' => __( 'Seychelles', 'send-emails' ),
			'SL' => __( 'Sierra Leone', 'send-emails' ),
			'SG' => __( 'Singapore', 'send-emails' ),
			'SX' => __( 'Sint Maarten (Dutch part)', 'send-emails' ),
			'SK' => __( 'Slovakia', 'send-emails' ),
			'SI' => __( 'Slovenia', 'send-emails' ),
			'SB' => __( 'Solomon Islands', 'send-emails' ),
			'SO' => __( 'Somalia', 'send-emails' ),
			'ZA' => __( 'South Africa', 'send-emails' ),
			'GS' => __( 'South Georgia and the South Sandwich Islands', 'send-emails' ),
			'SS' => __( 'South Sudan', 'send-emails' ),
			'ES' => __( 'Spain', 'send-emails' ),
			'LK' => __( 'Sri Lanka', 'send-emails' ),
			'SD' => __( 'Sudan', 'send-emails' ),
			'SR' => __( 'Suriname', 'send-emails' ),
			'SJ' => __( 'Svalbard and Jan Mayen', 'send-emails' ),
			'SE' => __( 'Sweden', 'send-emails' ),
			'CH' => __( 'Switzerland', 'send-emails' ),
			'SY' => __( 'Syrian Arab Republic', 'send-emails' ),
			'TW' => __( 'Taiwan', 'send-emails' ),
			'TJ' => __( 'Tajikistan', 'send-emails' ),
			'TZ' => __( 'Tanzania', 'send-emails' ),
			'TH' => __( 'Thailand', 'send-emails' ),
			'TL' => __( 'Timor-Leste', 'send-emails' ),
			'TG' => __( 'Togo', 'send-emails' ),
			'TK' => __( 'Tokelau', 'send-emails' ),
			'TO' => __( 'Tonga', 'send-emails' ),
			'TT' => __( 'Trinidad and Tobago', 'send-emails' ),
			'TN' => __( 'Tunisia', 'send-emails' ),
			'TR' => __( 'Turkey', 'send-emails' ),
			'TM' => __( 'Turkmenistan', 'send-emails' ),
			'TC' => __( 'Turks and Caicos Islands', 'send-emails' ),
			'TV' => __( 'Tuvalu', 'send-emails' ),
			'UG' => __( 'Uganda', 'send-emails' ),
			'UA' => __( 'Ukraine', 'send-emails' ),
			'AE' => __( 'United Arab Emirates', 'send-emails' ),
			'GB' => __( 'United Kingdom', 'send-emails' ),
			'US' => __( 'United States', 'send-emails' ),
			'UM' => __( 'United States Minor Outlying Islands', 'send-emails' ),
			'UY' => __( 'Uruguay', 'send-emails' ),
			'UZ' => __( 'Uzbekistan', 'send-emails' ),
			'VU' => __( 'Vanuatu', 'send-emails' ),
			'VE' => __( 'Venezuela', 'send-emails' ),
			'VN' => __( 'Vietnam', 'send-emails' ),
			'VG' => __( 'Virgin Islands (British)', 'send-emails' ),
			'VI' => __( 'Virgin Islands (U.S.)', 'send-emails' ),
			'WF' => __( 'Wallis and Futuna', 'send-emails' ),
			'EH' => __( 'Western Sahara', 'send-emails' ),
			'YE' => __( 'Yemen', 'send-emails' ),
			'ZM' => __( 'Zambia', 'send-emails' ),
			'ZW' => __( 'Zimbabwe', 'send-emails' ),
		)
	);
}

/**
 * Get the capability required to manage the plugin.
 *
 * Filterable so the Pro add-on can grant access to marketing roles
 * without manage_options.
 *
 * @since 2.0.0
 * @return string
 */
function sende_get_capability() {
	return apply_filters( 'sende_manager_capability', 'manage_options' );
}

/**
 * Record a purchase on a contact: aggregate meta, revenue attribution and
 * the trigger context.
 *
 * Shared by the WooCommerce and EDD integrations. Aggregates live in
 * sende_contactmeta: _sende_orders_count, _sende_total_spent,
 * _sende_last_order_date, _sende_product_ids.
 *
 * @param SendEmails\Models\Contact $contact The contact.
 * @param float                     $total Order/payment total.
 * @param int[]                     $product_ids Purchased product IDs.
 * @param string                    $source "woocommerce" or "edd".
 *
 * @since 2.5.0
 * @return array Purchase context { source, total, product_ids, first }.
 */
function sende_record_purchase( $contact, $total, $product_ids, $source ) {
	$count = (int) $contact->get_meta( '_sende_orders_count' );
	$first = 0 === $count;

	$contact->update_meta( '_sende_orders_count', $count + 1 );
	$contact->update_meta( '_sende_total_spent', round( (float) $contact->get_meta( '_sende_total_spent' ) + $total, 2 ) );
	$contact->update_meta( '_sende_last_order_date', current_time( 'mysql' ) );

	$known = array_map( 'intval', (array) $contact->get_meta( '_sende_product_ids' ) );
	$contact->update_meta( '_sende_product_ids', array_values( array_unique( array_merge( $known, wp_parse_id_list( $product_ids ) ) ) ) );

	// Revenue attribution: count the order when the contact clicked a
	// tracked email within the attribution window.
	$clicked = SendEmails\Models\Email::results(
		array(
			'contact_id' => $contact->get_id(),
			'status'     => 'clicked',
			'orderby'    => 'updated_at',
			'order'      => 'DESC',
			'per_page'   => 1,
		)
	);

	if ( ! empty( $clicked ) ) {
		/**
		 * Filter the click-to-purchase attribution window in days.
		 *
		 * @param int $days Default 7.
		 *
		 * @since 2.5.0
		 */
		$window = max( 1, (int) apply_filters( 'sende_attribution_window', 7 ) );
		$since  = gmdate( 'Y-m-d H:i:s', strtotime( current_time( 'mysql' ) ) - $window * DAY_IN_SECONDS );

		if ( $clicked[0]->updated_at && $clicked[0]->updated_at >= $since ) {
			$revenue = (float) get_option( 'sende_attributed_revenue', 0 );
			update_option( 'sende_attributed_revenue', round( $revenue + $total, 2 ), false );
		}
	}

	return array(
		'source'      => $source,
		'total'       => (float) $total,
		'product_ids' => wp_parse_id_list( $product_ids ),
		'first'       => $first,
	);
}

/**
 * Send an email using the plugin settings and filters.
 *
 * Thin wrapper around the logged Mailer — the single choke point used by
 * the REST API and the legacy admin-post handler.
 *
 * @param array $args Email args: to, cc, bcc, subject, message, headers, attachments.
 * @param array $files Optional uploaded files in $_FILES format (key "attachments").
 *
 * @since 2.0.0
 * @return true|WP_Error
 */
function sende_send_email( $args, $files = array() ) {
	$result = \SendEmails\Emails\Mailer::send( $args, $files );

	return is_wp_error( $result ) ? $result : true;
}

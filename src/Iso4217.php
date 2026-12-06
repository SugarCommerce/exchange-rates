<?php
/**
 * ISO 4217
 *
 * @package   SugarCommerce\ExchangeRates
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\ExchangeRates;

/**
 * Class Iso4217
 *
 * The money people are paid in today: ISO 4217's active currencies, 155 of
 * them, each with its English name and the country whose flag stands for
 * it. What to ask a provider for when "every currency" is meant --
 * `Rates::fetch( $base, Iso4217::codes(), $providers )` -- since the free
 * dataset also carries crypto coins, precious metals and currencies long
 * gone (the franc, the mark), and none of those is a currency to show a
 * price in.
 *
 * Left out of ISO's own list: the funds and units of account (BOV, CLF,
 * COU, MXV, USN, UYI, UYW, CHE, CHW, XDR, XSU, XUA and the bond units),
 * the metals (XAU, XAG, XPD, XPT), the testing codes (XTS, XXX) and
 * currencies withdrawn -- the Bulgarian lev (the euro since 2026), the
 * Netherlands Antillean guilder (ANG, XCG since 2025), the old leone (SLL,
 * SLE now), the Zimbabwe dollar (ZWL, ZWG now), the Croatian kuna.
 *
 * A currency shared by many countries is flagged by one of them, as
 * sugarcommerce/money does: the euro by the union's, the CFA francs by
 * Cameroon and Senegal, the East Caribbean dollar by Antigua, the CFP franc
 * by French Polynesia, the Caribbean guilder by Curaçao.
 *
 * @since 1.0.0
 */
final class Iso4217 {

	/**
	 * Each currency's English name and its flag's country, by code.
	 *
	 * In code order, but for the bolívar: VES, the one prices are in,
	 * before VED, so it is the one issued_by() gives for Venezuela.
	 *
	 * @var array<string, array{0: string, 1: string}>
	 */
	private const array CURRENCIES = array(
		'AED' => array( 'United Arab Emirates Dirham', 'AE' ),
		'AFN' => array( 'Afghan Afghani', 'AF' ),
		'ALL' => array( 'Albanian Lek', 'AL' ),
		'AMD' => array( 'Armenian Dram', 'AM' ),
		'AOA' => array( 'Angolan Kwanza', 'AO' ),
		'ARS' => array( 'Argentine Peso', 'AR' ),
		'AUD' => array( 'Australian Dollar', 'AU' ),
		'AWG' => array( 'Aruban Florin', 'AW' ),
		'AZN' => array( 'Azerbaijani Manat', 'AZ' ),
		'BAM' => array( 'Bosnia-Herzegovina Convertible Mark', 'BA' ),
		'BBD' => array( 'Barbadian Dollar', 'BB' ),
		'BDT' => array( 'Bangladeshi Taka', 'BD' ),
		'BHD' => array( 'Bahraini Dinar', 'BH' ),
		'BIF' => array( 'Burundian Franc', 'BI' ),
		'BMD' => array( 'Bermudan Dollar', 'BM' ),
		'BND' => array( 'Brunei Dollar', 'BN' ),
		'BOB' => array( 'Bolivian Boliviano', 'BO' ),
		'BRL' => array( 'Brazilian Real', 'BR' ),
		'BSD' => array( 'Bahamian Dollar', 'BS' ),
		'BTN' => array( 'Bhutanese Ngultrum', 'BT' ),
		'BWP' => array( 'Botswanan Pula', 'BW' ),
		'BYN' => array( 'Belarusian Ruble', 'BY' ),
		'BZD' => array( 'Belize Dollar', 'BZ' ),
		'CAD' => array( 'Canadian Dollar', 'CA' ),
		'CDF' => array( 'Congolese Franc', 'CD' ),
		'CHF' => array( 'Swiss Franc', 'CH' ),
		'CLP' => array( 'Chilean Peso', 'CL' ),
		'CNY' => array( 'Chinese Yuan', 'CN' ),
		'COP' => array( 'Colombian Peso', 'CO' ),
		'CRC' => array( 'Costa Rican Colón', 'CR' ),
		'CUP' => array( 'Cuban Peso', 'CU' ),
		'CVE' => array( 'Cape Verdean Escudo', 'CV' ),
		'CZK' => array( 'Czech Koruna', 'CZ' ),
		'DJF' => array( 'Djiboutian Franc', 'DJ' ),
		'DKK' => array( 'Danish Krone', 'DK' ),
		'DOP' => array( 'Dominican Peso', 'DO' ),
		'DZD' => array( 'Algerian Dinar', 'DZ' ),
		'EGP' => array( 'Egyptian Pound', 'EG' ),
		'ERN' => array( 'Eritrean Nakfa', 'ER' ),
		'ETB' => array( 'Ethiopian Birr', 'ET' ),
		'EUR' => array( 'Euro', 'EU' ),
		'FJD' => array( 'Fijian Dollar', 'FJ' ),
		'FKP' => array( 'Falkland Islands Pound', 'FK' ),
		'GBP' => array( 'British Pound', 'GB' ),
		'GEL' => array( 'Georgian Lari', 'GE' ),
		'GHS' => array( 'Ghanaian Cedi', 'GH' ),
		'GIP' => array( 'Gibraltar Pound', 'GI' ),
		'GMD' => array( 'Gambian Dalasi', 'GM' ),
		'GNF' => array( 'Guinean Franc', 'GN' ),
		'GTQ' => array( 'Guatemalan Quetzal', 'GT' ),
		'GYD' => array( 'Guyanaese Dollar', 'GY' ),
		'HKD' => array( 'Hong Kong Dollar', 'HK' ),
		'HNL' => array( 'Honduran Lempira', 'HN' ),
		'HTG' => array( 'Haitian Gourde', 'HT' ),
		'HUF' => array( 'Hungarian Forint', 'HU' ),
		'IDR' => array( 'Indonesian Rupiah', 'ID' ),
		'ILS' => array( 'Israeli New Shekel', 'IL' ),
		'INR' => array( 'Indian Rupee', 'IN' ),
		'IQD' => array( 'Iraqi Dinar', 'IQ' ),
		'IRR' => array( 'Iranian Rial', 'IR' ),
		'ISK' => array( 'Icelandic Króna', 'IS' ),
		'JMD' => array( 'Jamaican Dollar', 'JM' ),
		'JOD' => array( 'Jordanian Dinar', 'JO' ),
		'JPY' => array( 'Japanese Yen', 'JP' ),
		'KES' => array( 'Kenyan Shilling', 'KE' ),
		'KGS' => array( 'Kyrgystani Som', 'KG' ),
		'KHR' => array( 'Cambodian Riel', 'KH' ),
		'KMF' => array( 'Comorian Franc', 'KM' ),
		'KPW' => array( 'North Korean Won', 'KP' ),
		'KRW' => array( 'South Korean Won', 'KR' ),
		'KWD' => array( 'Kuwaiti Dinar', 'KW' ),
		'KYD' => array( 'Cayman Islands Dollar', 'KY' ),
		'KZT' => array( 'Kazakhstani Tenge', 'KZ' ),
		'LAK' => array( 'Laotian Kip', 'LA' ),
		'LBP' => array( 'Lebanese Pound', 'LB' ),
		'LKR' => array( 'Sri Lankan Rupee', 'LK' ),
		'LRD' => array( 'Liberian Dollar', 'LR' ),
		'LSL' => array( 'Lesotho Loti', 'LS' ),
		'LYD' => array( 'Libyan Dinar', 'LY' ),
		'MAD' => array( 'Moroccan Dirham', 'MA' ),
		'MDL' => array( 'Moldovan Leu', 'MD' ),
		'MGA' => array( 'Malagasy Ariary', 'MG' ),
		'MKD' => array( 'Macedonian Denar', 'MK' ),
		'MMK' => array( 'Myanmar Kyat', 'MM' ),
		'MNT' => array( 'Mongolian Tugrik', 'MN' ),
		'MOP' => array( 'Macanese Pataca', 'MO' ),
		'MRU' => array( 'Mauritanian Ouguiya', 'MR' ),
		'MUR' => array( 'Mauritian Rupee', 'MU' ),
		'MVR' => array( 'Maldivian Rufiyaa', 'MV' ),
		'MWK' => array( 'Malawian Kwacha', 'MW' ),
		'MXN' => array( 'Mexican Peso', 'MX' ),
		'MYR' => array( 'Malaysian Ringgit', 'MY' ),
		'MZN' => array( 'Mozambican Metical', 'MZ' ),
		'NAD' => array( 'Namibian Dollar', 'NA' ),
		'NGN' => array( 'Nigerian Naira', 'NG' ),
		'NIO' => array( 'Nicaraguan Córdoba', 'NI' ),
		'NOK' => array( 'Norwegian Krone', 'NO' ),
		'NPR' => array( 'Nepalese Rupee', 'NP' ),
		'NZD' => array( 'New Zealand Dollar', 'NZ' ),
		'OMR' => array( 'Omani Rial', 'OM' ),
		'PAB' => array( 'Panamanian Balboa', 'PA' ),
		'PEN' => array( 'Peruvian Sol', 'PE' ),
		'PGK' => array( 'Papua New Guinean Kina', 'PG' ),
		'PHP' => array( 'Philippine Peso', 'PH' ),
		'PKR' => array( 'Pakistani Rupee', 'PK' ),
		'PLN' => array( 'Polish Zloty', 'PL' ),
		'PYG' => array( 'Paraguayan Guarani', 'PY' ),
		'QAR' => array( 'Qatari Riyal', 'QA' ),
		'RON' => array( 'Romanian Leu', 'RO' ),
		'RSD' => array( 'Serbian Dinar', 'RS' ),
		'RUB' => array( 'Russian Ruble', 'RU' ),
		'RWF' => array( 'Rwandan Franc', 'RW' ),
		'SAR' => array( 'Saudi Riyal', 'SA' ),
		'SBD' => array( 'Solomon Islands Dollar', 'SB' ),
		'SCR' => array( 'Seychellois Rupee', 'SC' ),
		'SDG' => array( 'Sudanese Pound', 'SD' ),
		'SEK' => array( 'Swedish Krona', 'SE' ),
		'SGD' => array( 'Singapore Dollar', 'SG' ),
		'SHP' => array( 'St. Helena Pound', 'SH' ),
		'SLE' => array( 'Sierra Leonean Leone', 'SL' ),
		'SOS' => array( 'Somali Shilling', 'SO' ),
		'SRD' => array( 'Surinamese Dollar', 'SR' ),
		'SSP' => array( 'South Sudanese Pound', 'SS' ),
		'STN' => array( 'São Tomé & Príncipe Dobra', 'ST' ),
		'SVC' => array( 'Salvadoran Colón', 'SV' ),
		'SYP' => array( 'Syrian Pound', 'SY' ),
		'SZL' => array( 'Swazi Lilangeni', 'SZ' ),
		'THB' => array( 'Thai Baht', 'TH' ),
		'TJS' => array( 'Tajikistani Somoni', 'TJ' ),
		'TMT' => array( 'Turkmenistani Manat', 'TM' ),
		'TND' => array( 'Tunisian Dinar', 'TN' ),
		'TOP' => array( 'Tongan Paʻanga', 'TO' ),
		'TRY' => array( 'Turkish Lira', 'TR' ),
		'TTD' => array( 'Trinidad & Tobago Dollar', 'TT' ),
		'TWD' => array( 'New Taiwan Dollar', 'TW' ),
		'TZS' => array( 'Tanzanian Shilling', 'TZ' ),
		'UAH' => array( 'Ukrainian Hryvnia', 'UA' ),
		'UGX' => array( 'Ugandan Shilling', 'UG' ),
		'USD' => array( 'US Dollar', 'US' ),
		'UYU' => array( 'Uruguayan Peso', 'UY' ),
		'UZS' => array( 'Uzbekistani Som', 'UZ' ),
		'VES' => array( 'Venezuelan Bolívar', 'VE' ),
		'VED' => array( 'Venezuelan Digital Bolívar', 'VE' ),
		'VND' => array( 'Vietnamese Dong', 'VN' ),
		'VUV' => array( 'Vanuatu Vatu', 'VU' ),
		'WST' => array( 'Samoan Tala', 'WS' ),
		'XAF' => array( 'Central African CFA Franc', 'CM' ),
		'XCD' => array( 'East Caribbean Dollar', 'AG' ),
		'XCG' => array( 'Caribbean Guilder', 'CW' ),
		'XOF' => array( 'West African CFA Franc', 'SN' ),
		'XPF' => array( 'CFP Franc', 'PF' ),
		'YER' => array( 'Yemeni Rial', 'YE' ),
		'ZAR' => array( 'South African Rand', 'ZA' ),
		'ZMW' => array( 'Zambian Kwacha', 'ZM' ),
		'ZWG' => array( 'Zimbabwe Gold', 'ZW' ),
	);

	/**
	 * Every active currency's code.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Upper-case codes.
	 */
	public static function codes(): array {
		return array_keys( self::CURRENCIES );
	}

	/**
	 * Whether a code is an active currency.
	 *
	 * @since 1.0.0
	 *
	 * @param string $code Any case.
	 *
	 * @return bool False for a coin, a metal, a fund or one withdrawn.
	 */
	public static function has( string $code ): bool {
		return isset( self::CURRENCIES[ strtoupper( trim( $code ) ) ] );
	}

	/**
	 * Only the active currencies among some codes.
	 *
	 * @since 1.0.0
	 *
	 * @param array $codes Codes, any case.
	 *
	 * @return string[] Upper-case, each once, in the order given.
	 */
	public static function only( array $codes ): array {
		$kept = array();

		foreach ( $codes as $code ) {
			$code = strtoupper( trim( (string) $code ) );

			if ( isset( self::CURRENCIES[ $code ] ) ) {
				$kept[ $code ] = true;
			}
		}

		return array_keys( $kept );
	}

	/**
	 * A currency's English name.
	 *
	 * @since 1.0.0
	 *
	 * @param string $code Any case.
	 *
	 * @return string "Brazilian Real"; the code itself for one not active.
	 */
	public static function name( string $code ): string {
		$code = strtoupper( trim( $code ) );

		return self::CURRENCIES[ $code ][0] ?? $code;
	}

	/**
	 * The country whose flag stands for a currency.
	 *
	 * @since 1.0.0
	 *
	 * @param string $code Any case.
	 *
	 * @return string ISO 3166-1 alpha-2 -- `EU` for the euro -- or '' for
	 *                one not active.
	 */
	public static function country( string $code ): string {
		return self::CURRENCIES[ strtoupper( trim( $code ) ) ][1] ?? '';
	}

	/**
	 * The currency a country issues.
	 *
	 * Its own, not what is spent there: Ecuador issues none (it spends the
	 * dollar), and the euro area's members are each `EU`'s. For "what does
	 * somebody there pay in", ask sugarcommerce/money's
	 * `Currencies::paid_in()` first and this for what it does not know.
	 *
	 * @since 1.0.0
	 *
	 * @param string $country ISO 3166-1 alpha-2, any case.
	 *
	 * @return string The code, or '' for a country that issues none here.
	 */
	public static function issued_by( string $country ): string {
		$country = strtoupper( trim( $country ) );

		foreach ( self::CURRENCIES as $code => [ , $issuer ] ) {
			if ( $issuer === $country ) {
				return $code;
			}
		}

		return '';
	}
}

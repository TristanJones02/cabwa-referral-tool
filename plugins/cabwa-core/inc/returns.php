<?php
/**
 * CABWA's annual report groupings, so the tool's numbers can sit beside them.
 *
 *  - Statistical returns: the 13 categories and their lettered items from the
 *    annual report ("Statistical Returns Explanatory Detail"). Every legal
 *    area and topic is filed under one, with a default below that CABWA can
 *    change on the topic's edit screen ("Annual report category").
 *  - Branches: the offices on CABWA's own listing, chosen in the workspace
 *    (inc/offices.php), so workspace use can be reported by branch.
 *  - Interview or telephone: chosen in the workspace (inc/analytics.php keeps
 *    it with each outcome).
 *
 * Keys are stored, never labels, so wording can change without breaking
 * old records.
 */

defined( 'ABSPATH' ) || exit;

/**
 * The categories and items, in the annual report's order.
 *
 * @return array<string, array{label:string, items:array<string,string>}>
 */
function cabwa_returns(): array {
	return array(
		'family'     => array( 'label' => 'Family & Personal', 'items' => array( 'divorce' => 'Divorce', 'children' => 'Children’s matters', 'property' => 'Property settlement', 'child_support' => 'Child support', 'court' => 'Court processes', 'dv' => 'Domestic violence' ) ),
		'money'      => array( 'label' => 'Money Matters', 'items' => array( 'hardship' => 'Financial hardship', 'bankruptcy' => 'Bankruptcy', 'loans' => 'Mortgage and loans', 'tax' => 'Taxation', 'super' => 'Investment and superannuation', 'nils' => 'NILS' ) ),
		'housing'    => array( 'label' => 'Housing & Property', 'items' => array( 'neighbour' => 'Neighbour dispute', 'tenant' => 'Tenancy (tenant)', 'landlord' => 'Tenancy (landlord)', 'strata' => 'Strata matters', 'building' => 'Real estate and building', 'homeless' => 'Homelessness' ) ),
		'complaints' => array( 'label' => 'Complaints & Ombudsman', 'items' => array( 'financial' => 'Financial institution', 'telco' => 'Telco', 'medical' => 'Medical', 'legal' => 'Legal service', 'government' => 'Government department', 'education' => 'Education', 'other' => 'Other' ) ),
		'law'        => array( 'label' => 'Law', 'items' => array( 'consumer' => 'Consumer issues', 'restraining' => 'Restraining orders', 'traffic' => 'Traffic offences', 'criminal' => 'Criminal and spent convictions', 'contract' => 'Contract dispute', 'employment' => 'Employment', 'claims' => 'Small and general claim', 'other' => 'Other' ) ),
		'government' => array( 'label' => 'Government', 'items' => array( 'centrelink' => 'Centrelink', 'concession' => 'Concession cards', 'jp' => 'Justice of the Peace', 'council' => 'Local councils', 'passports' => 'Passports and ID', 'migration' => 'Migration and visa' ) ),
		'insurance'  => array( 'label' => 'Insurance', 'items' => array( 'medical' => 'Medical', 'injury' => 'Personal injury', 'property' => 'Property damage', 'workers' => 'Workers compensation', 'dispute' => 'Insurance dispute' ) ),
		'estate'     => array( 'label' => 'Estate Planning', 'items' => array( 'will' => 'Making a Will', 'challenge' => 'Challenging a Will', 'probate' => 'Applying for Probate', 'loa' => 'Applying for Letters of Administration', 'epa' => 'Enduring Power of Attorney', 'epg' => 'Enduring Power of Guardianship' ) ),
		'elder'      => array( 'label' => 'Elder Matters', 'items' => array( 'villages' => 'Retirement villages', 'nursing' => 'Nursing homes', 'ahd' => 'Advanced Health Directive', 'abuse' => 'Elder abuse', 'carer' => 'Carer', 'home' => 'At home services' ) ),
		'cab'        => array( 'label' => 'CAB Services', 'items' => array( 'info' => 'CAB information', 'legal' => 'Legal service query', 'cancel' => 'Cancel appointment', 'status' => 'Document status', 'kits' => 'Purchase kits', 'cic' => 'Criminal injury compensation' ) ),
		'mediation'  => array( 'label' => 'Mediation', 'items' => array( 'family' => 'Family', 'community' => 'Community', 'commercial' => 'Commercial', 'general' => 'General query' ) ),
		'support'    => array( 'label' => 'Support & Counselling', 'items' => array( 'mental' => 'Mental health issue', 'grief' => 'Grief', 'isolation' => 'Social isolation', 'drugs' => 'Drug, alcohol and gambling', 'food' => 'Food and accommodation' ) ),
		'local'      => array( 'label' => 'Local & General Information', 'items' => array( 'general' => 'General' ) ),
	);
}

/**
 * Where each built-in area and topic goes, as "category.item". A category
 * on its own ("support.") means no item fits; it is counted as "Other or not
 * specified" in that category. An area's own entry is used when no topic was
 * chosen.
 */
function cabwa_default_returns(): array {
	return array(
		'family-law'                => 'family.',
		'child-protection'          => 'family.children',
		'child-support'             => 'family.child_support',
		'family-court'              => 'family.court',
		'family-mediation'          => 'mediation.family',
		'grandparents'              => 'family.children',
		'parenting'                 => 'family.children',
		'property-settlement'       => 'family.property',
		'recovery-orders'           => 'family.children',
		'separation-divorce'        => 'family.divorce',

		'tenancy-housing'           => 'housing.tenant',
		'boarding-lodging'          => 'housing.tenant',
		'bond'                      => 'housing.tenant',
		'residential-park'          => 'housing.tenant',
		'community-housing'         => 'housing.tenant',
		'eviction'                  => 'housing.tenant',
		'homelessness'              => 'housing.homeless',
		'public-housing'            => 'housing.tenant',
		'private-rental'            => 'housing.tenant',
		'repairs'                   => 'housing.tenant',

		'criminal'                  => 'law.criminal',
		'charged-court'             => 'law.criminal',
		'police-complaints'         => 'complaints.government',
		'criminal-injuries'         => 'cab.cic',
		'prisoners'                 => 'law.criminal',

		'family-violence'           => 'family.dv',
		'responding-allegations'    => 'law.restraining',
		'restraining-orders'        => 'law.restraining',
		'safety-planning'           => 'family.dv',
		'fv-support'                => 'family.dv',

		'youth'                     => 'law.other',

		'wills-estates'             => 'estate.',
		'advance-health-directive'  => 'elder.ahd',
		'elder-abuse'               => 'elder.abuse',
		'power-of-attorney'         => 'estate.epa',
		'guardianship'              => 'estate.epg',
		'letters-of-administration' => 'estate.loa',
		'wills'                     => 'estate.will',
		'probate'                   => 'estate.probate',

		'neighbourhood-strata'      => 'housing.neighbour',
		'community-mediation'       => 'mediation.community',
		'fences-trees-noise'        => 'housing.neighbour',
		'strata'                    => 'housing.strata',

		'community-support'         => 'support.',
		'disability-advocacy'       => 'support.',
		'financial-counselling'     => 'money.hardship',
		'justice-of-peace'          => 'government.jp',
		'nils'                      => 'money.nils',
		'tax-help'                  => 'money.tax',

		'immigration'               => 'government.migration',
		'citizenship'               => 'government.migration',
		'family-reunification'      => 'government.migration',
		'protection-visas'          => 'government.migration',

		'environment-animal'        => 'local.general',
		'planning-environment'      => 'government.council',
		'wildlife'                  => 'local.general',

		'traffic'                   => 'law.traffic',
		'fines'                     => 'law.traffic',
		'licence'                   => 'law.traffic',
		'accidents'                 => 'insurance.property',

		'consumer-debt'             => 'money.',
		'consumer-lease'            => 'law.consumer',
		'credit-banking'            => 'complaints.financial',
		'debt-collectors'           => 'money.hardship',
		'faulty-goods'              => 'law.consumer',
		'insurance'                 => 'insurance.dispute',
		'payday-loans'              => 'money.loans',
		'telco'                     => 'complaints.telco',
		'unpaid-tax'                => 'money.tax',

		'employment-discrimination' => 'law.employment',
		'bullying'                  => 'law.employment',
		'discrimination'            => 'law.employment',
		'dismissal'                 => 'law.employment',
		'human-rights'              => 'law.other',
		'wages'                     => 'law.employment',
		'sexual-harassment'         => 'law.employment',

		'mental-health-disability'  => 'support.mental',
		'mental-health-act'         => 'support.mental',

		'other'                     => 'law.other',
		'defamation'                => 'law.other',
		'redress'                   => 'law.other',
	);
}

/** A stored "category.item" if it names a real category (and item, when there is one), else ''. */
function cabwa_valid_return( string $key ): string {
	list( $cat, $item ) = array_pad( explode( '.', $key, 2 ), 2, '' );
	$all                = cabwa_returns();
	return isset( $all[ $cat ] ) && ( '' === $item || isset( $all[ $cat ]['items'][ $item ] ) ) ? "$cat.$item" : '';
}

/** The category for one legal area or topic slug: its own setting, else the default, else ''. */
function cabwa_term_return( string $slug ): string {
	static $cache = array();
	if ( ! isset( $cache[ $slug ] ) ) {
		$term           = $slug ? get_term_by( 'slug', $slug, 'cabwa_area' ) : null;
		$saved          = $term ? (string) get_term_meta( $term->term_id, 'cabwa_return', true ) : '';
		$cache[ $slug ] = cabwa_valid_return( $saved ?: ( cabwa_default_returns()[ $slug ] ?? '' ) );
	}
	return $cache[ $slug ];
}

/** Where one recorded problem goes: the topic's category, else the area's. */
function cabwa_return_of( string $area, string $topic ): string {
	return ( $topic ? cabwa_term_return( $topic ) : '' ) ?: cabwa_term_return( $area );
}

/** [ category, item ] labels for a returns key, for the CSV. */
function cabwa_return_parts( string $key ): array {
	list( $cat, $item ) = explode( '.', $key ?: '.', 2 ) + array( '', '' );
	$c                  = cabwa_returns()[ $cat ] ?? null;
	return $c ? array( $c['label'], $c['items'][ $item ] ?? 'Other or not specified' ) : array( 'Not sure', '' );
}

/** "Housing & Property: Tenancy (tenant)" for a key. */
function cabwa_return_label( string $key ): string {
	return implode( ': ', array_filter( cabwa_return_parts( $key ) ) );
}

/** Whether the workspace asks "in person or phone" (Settings, Referral tool; off by default). */
function cabwa_track_channel(): bool {
	return (bool) cabwa_settings()['ask_channel'];
}

function cabwa_channels(): array {
	return array( 'interview' => 'Interview', 'phone' => 'Telephone' );
}

/* ---------- wp-admin: the category on each legal area and topic ---------- */

function cabwa_return_select( string $current, string $default ): void {
	echo '<select name="cabwa_return" id="cabwa-return">';
	printf( '<option value="">%s</option>', esc_html( $default ? 'As built in: ' . cabwa_return_label( $default ) : 'Choose a category' ) );
	foreach ( cabwa_returns() as $cat => $c ) {
		printf( '<optgroup label="%s">', esc_attr( $c['label'] ) );
		foreach ( $c['items'] as $item => $label ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( "$cat.$item" ), selected( $current, "$cat.$item", false ), esc_html( $label ) );
		}
		printf( '<option value="%1$s"%2$s>Other or not specified</option>', esc_attr( "$cat." ), selected( $current, "$cat.", false ) );
		echo '</optgroup>';
	}
	echo '</select>';
}

add_action(
	'cabwa_area_edit_form_fields',
	static function ( WP_Term $term ): void {
		$saved = cabwa_valid_return( (string) get_term_meta( $term->term_id, 'cabwa_return', true ) );
		?>
		<tr class="form-field">
			<th scope="row"><label for="cabwa-return">Annual report category</label></th>
			<td>
				<?php cabwa_return_select( $saved, cabwa_valid_return( cabwa_default_returns()[ $term->slug ] ?? '' ) ); ?>
				<p class="description">Where this is counted in Reports, under the Statistical Returns categories.</p>
			</td>
		</tr>
		<?php
	}
);

add_action(
	'cabwa_area_add_form_fields',
	static function (): void {
		?>
		<div class="form-field">
			<label for="cabwa-return">Annual report category</label>
			<?php cabwa_return_select( '', '' ); ?>
			<p>Where this is counted in Reports. A topic left empty uses its legal area's.</p>
		</div>
		<?php
	}
);

/** Saves the category. WordPress has already checked the nonce and edit_terms. */
function cabwa_save_term_return( int $term_id ): void {
	if ( ! isset( $_POST['cabwa_return'] ) || ! current_user_can( 'edit_term', $term_id ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$key = cabwa_valid_return( sanitize_text_field( wp_unslash( $_POST['cabwa_return'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( $key ) {
		update_term_meta( $term_id, 'cabwa_return', $key );
	} else {
		delete_term_meta( $term_id, 'cabwa_return' );
	}
}
add_action( 'edited_cabwa_area', 'cabwa_save_term_return' );
add_action( 'created_cabwa_area', 'cabwa_save_term_return' );

<?php
/**
 * The fixed lists the finder is built on: legal areas and their topics, WA
 * regions and the eligibility questions. Areas and topics seed the
 * cabwa_area taxonomy once; after that staff edit them as terms. Regions and
 * the built-in questions stay in code because their answers are more than yes
 * or no. CABWA adds yes/no questions of its own in wp-admin (criteria.php).
 */

defined( 'ABSPATH' ) || exit;

/**
 * Legal areas (top-level cabwa_area terms) and their topics (child terms).
 * Follows the decision tree from CABWA, plus three areas the CLC Chart needs.
 *
 * @return array<string, array{label:string, hint:string, topics:array<string,string>}>
 */
function cabwa_area_vocab(): array {
	return array(
		'family-law'                => array(
			'label'  => 'Family law',
			'hint'   => 'Separation, children, property',
			'topics' => array(
				'separation-divorce'  => 'Separation or divorce',
				'parenting'           => 'Parenting arrangements',
				'child-support'       => 'Child support',
				'property-settlement' => 'Property settlement',
				'grandparents'        => 'Grandparents and family contact',
				'recovery-orders'     => 'Recovery orders, passports and travel',
				'family-court'        => 'Family Court applications',
				'family-mediation'    => 'Family mediation',
				'child-protection'    => 'Child protection',
			),
		),
		'tenancy-housing'           => array(
			'label'  => 'Tenancy and housing',
			'hint'   => 'Renting, eviction, bonds',
			'topics' => array(
				'private-rental'    => 'Renting a private home',
				'public-housing'    => 'Public housing',
				'community-housing' => 'Community housing',
				'residential-park'  => 'Caravan or residential park',
				'boarding-lodging'  => 'Boarding or lodging',
				'bond'              => 'Bond dispute',
				'eviction'          => 'Eviction or termination',
				'repairs'           => 'Repairs',
				'homelessness'      => 'Homelessness',
				'landlord'          => 'I am a landlord or property owner',
			),
		),
		'criminal'                  => array(
			'label'  => 'Criminal law',
			'hint'   => 'Charges, court, police',
			'topics' => array(
				'charged-court'     => 'Charged or going to court',
				'prisoners'         => 'In prison or custody',
				'police-complaints' => 'Complaints about police',
				'criminal-injuries' => 'Criminal injuries compensation',
			),
		),
		'family-violence'           => array(
			'label'  => 'Family and domestic violence',
			'hint'   => 'Restraining orders, safety',
			'topics' => array(
				'restraining-orders'     => 'Restraining orders',
				'fv-support'             => 'Support for victims',
				'safety-planning'        => 'Safety planning',
				'responding-allegations' => 'Responding to allegations',
			),
		),
		'youth'                     => array(
			'label'  => 'Young people',
			'hint'   => 'Legal help for under 25s',
			'topics' => array(),
		),
		'wills-estates'             => array(
			'label'  => 'Wills, estates and guardianship',
			'hint'   => 'Wills, probate, attorney',
			'topics' => array(
				'wills'                     => 'Making a will',
				'probate'                   => 'Probate',
				'letters-of-administration' => 'Letters of administration',
				'power-of-attorney'         => 'Enduring power of attorney',
				'guardianship'              => 'Guardianship and administration',
				'advance-health-directive'  => 'Advance health directive',
				'elder-abuse'               => 'Elder abuse',
			),
		),
		'neighbourhood-strata'      => array(
			'label'  => 'Neighbours, property and strata',
			'hint'   => 'Fences, trees, noise',
			'topics' => array(
				'fences-trees-noise'  => 'Fences, trees or noise',
				'strata'              => 'Strata',
				'community-mediation' => 'Community mediation',
			),
		),
		'community-support'         => array(
			'label'  => 'Community support',
			'hint'   => 'Money help, JPs, advocacy',
			'topics' => array(
				'financial-counselling' => 'Financial counselling',
				'nils'                  => 'No interest loans',
				'tax-help'              => 'Tax help',
				'justice-of-peace'      => 'Justice of the Peace',
				'disability-advocacy'   => 'Disability advocacy',
			),
		),
		'immigration'               => array(
			'label'  => 'Immigration and citizenship',
			'hint'   => 'Visas, family reunion',
			'topics' => array(
				'protection-visas'     => 'Protection visas',
				'family-reunification' => 'Family reunification',
				'citizenship'          => 'Citizenship',
			),
		),
		'environment-animal'        => array(
			'label'  => 'Environment and animals',
			'hint'   => 'Planning, wildlife',
			'topics' => array(
				'planning-environment' => 'Planning and environment',
				'wildlife'             => 'Wildlife and animals',
			),
		),
		'traffic'                   => array(
			'label'  => 'Motor vehicles and traffic',
			'hint'   => 'Accidents, licences, fines',
			'topics' => array(
				'accidents' => 'Motor vehicle accident',
				'licence'   => 'Licence suspension or extraordinary licence',
				'fines'     => 'Fines and infringements',
			),
		),
		'consumer-debt'             => array(
			'label'  => 'Consumer, debt and money',
			'hint'   => 'Faulty goods, debts, banks',
			'topics' => array(
				'faulty-goods'    => 'Faulty goods or services',
				'telco'           => 'Phone and internet',
				'debt-collectors' => 'Debt collectors',
				'credit-banking'  => 'Credit cards and banking',
				'payday-loans'    => 'Payday loans',
				'insurance'       => 'Insurance',
				'consumer-lease'  => 'Consumer lease',
				'unpaid-tax'      => 'Unpaid tax',
			),
		),
		'employment-discrimination' => array(
			'label'  => 'Work and discrimination',
			'hint'   => 'Dismissal, pay, harassment',
			'topics' => array(
				'dismissal'          => 'Dismissal or redundancy',
				'wages'              => 'Pay and conditions',
				'discrimination'     => 'Discrimination',
				'sexual-harassment'  => 'Sexual harassment',
				'bullying'           => 'Bullying',
				'human-rights'       => 'Human rights',
			),
		),
		'mental-health-disability'  => array(
			'label'  => 'Mental health and disability',
			'hint'   => 'Mental Health Act, advocacy',
			'topics' => array(
				'mental-health-act' => 'Mental Health Act matters',
			),
		),
		'other'                     => array(
			'label'  => 'Something else',
			'hint'   => 'Defamation, redress and more',
			'topics' => array(
				'defamation' => 'Defamation',
				'redress'    => 'Redress schemes',
			),
		),
	);
}

/** WA development regions. Keys match the rules in the provider data. */
function cabwa_regions(): array {
	return array(
		'perth-metro'          => 'Perth metro',
		'peel'                 => 'Peel (Mandurah)',
		'south-west'           => 'South West (Bunbury, Busselton)',
		'great-southern'       => 'Great Southern (Albany)',
		'wheatbelt'            => 'Wheatbelt (Northam)',
		'mid-west'             => 'Mid West (Geraldton)',
		'gascoyne'             => 'Gascoyne (Carnarvon)',
		'pilbara'              => 'Pilbara (Port Hedland, Karratha)',
		'kimberley'            => 'Kimberley (Broome, Kununurra)',
		'goldfields-esperance' => 'Goldfields-Esperance (Kalgoorlie)',
	);
}

/**
 * Eligibility questions. Each one is asked only when a provider in the
 * current results has the matching rule, so people never answer a question
 * that changes nothing. Every question has a way not to answer.
 *
 * rule: the provider rule this answers. match: answer values that meet it.
 */
function cabwa_questions(): array {
	$q = cabwa_standard_questions();
	// Wording CABWA changed on the Eligibility screen (inc/criteria.php).
	foreach ( cabwa_standard_wording() as $key => $w ) {
		foreach ( array( 'label', 'ask' ) as $f ) {
			if ( isset( $q[ $key ] ) && ! empty( $w[ $f ] ) ) {
				$q[ $key ][ $f ] = $w[ $f ];
			}
		}
	}
	return $q + cabwa_custom_questions();
}

/** The standard questions with their original wording. */
function cabwa_standard_questions(): array {
	return array(
		'region'          => array(
			'label'   => 'Where do you live?',
			'short'   => 'Where they live', // staff workspace label
			'ask'     => 'Where does the client live?', // staff workspace question
			'rule'    => 'regions',
			'options' => cabwa_regions() + array( 'skip' => 'Prefer not to say' ),
		),
		'aboriginal'      => array(
			'label'   => 'Do you identify as Aboriginal and/or Torres Strait Islander?',
			'short'   => 'Aboriginal or Torres Strait Islander', // staff workspace label
			'ask'     => 'Is the client Aboriginal or Torres Strait Islander?', // staff workspace question
			'rule'    => 'aboriginal',
			'options' => array( 'yes' => 'Yes', 'no' => 'No', 'skip' => 'Prefer not to say' ),
			'match'   => array( 'yes' ),
		),
		'gender'          => array(
			'label'   => 'How do you describe your gender?',
			'short'   => 'Gender', // staff workspace label
			'ask'     => 'How does the client describe their gender?', // staff workspace question
			'rule'    => 'women',
			'options' => array( 'female' => 'Female', 'male' => 'Male', 'non-binary' => 'Non-binary', 'skip' => 'Prefer not to say' ),
			'match'   => array( 'female' ),
		),
		'family_violence' => array(
			'label'   => 'Is family or domestic violence part of your situation?',
			'short'   => 'Family or domestic violence', // staff workspace label
			'ask'     => 'Is family or domestic violence part of it?', // staff workspace question
			'rule'    => 'family_violence',
			'options' => array( 'yes' => 'Yes', 'no' => 'No', 'skip' => 'Prefer not to answer' ),
			'match'   => array( 'yes' ),
		),
		'disability'      => array(
			'label'   => 'Do you live with disability?',
			'short'   => 'Lives with disability', // staff workspace label
			'ask'     => 'Does the client live with disability?', // staff workspace question
			'rule'    => 'disability',
			'options' => array( 'yes' => 'Yes', 'no' => 'No', 'skip' => 'Prefer not to say' ),
			'match'   => array( 'yes' ),
		),
		'age'             => array(
			'label'   => 'Which age group are you in?',
			'short'   => 'Age', // staff workspace label
			'ask'     => 'How old is the client?', // staff workspace question
			'rule'    => 'age',
			'options' => cabwa_age_options() + array( 'skip' => 'Prefer not to say' ),
		),
		'low_income'      => array(
			'label'   => 'Are you on a low income or a Centrelink payment?',
			'short'   => 'Low income or Centrelink', // staff workspace label
			'ask'     => 'Is the client on a low income or a Centrelink payment?', // staff workspace question
			'rule'    => 'low_income',
			'options' => array( 'yes' => 'Yes', 'no' => 'No', 'skip' => 'Prefer not to say' ),
			'match'   => array( 'yes' ),
		),
	);
}

/**
 * Age groups as [min, max] years, worked out from the ages each group starts
 * at (set on the Eligibility screen, 18, 25 and 60 to begin with). Keys read
 * like "under-18", "18-24" and "60-plus". Listings store their own youngest
 * and oldest ages, so changing the groups never needs a listing changed.
 */
function cabwa_age_bands(): array {
	$starts = cabwa_age_starts();
	$out    = array( 'under-' . $starts[0] => array( 0, $starts[0] - 1 ) );
	foreach ( $starts as $i => $from ) {
		$next = $starts[ $i + 1 ] ?? null;
		$out[ null === $next ? $from . '-plus' : $from . '-' . ( $next - 1 ) ] = array( $from, $next ? $next - 1 : 120 );
	}
	return $out;
}

/** Age group => what people pick, e.g. "18 to 24". */
function cabwa_age_options(): array {
	$out = array();
	foreach ( cabwa_age_bands() as $key => [ $lo, $hi ] ) {
		$out[ $key ] = 0 === $lo ? 'Under ' . ( $hi + 1 ) : ( 120 === $hi ? $lo . ' or over' : ( $lo === $hi ? (string) $lo : $lo . ' to ' . $hi ) );
	}
	return $out;
}

/** The age group a given age falls in. */
function cabwa_age_band_of( int $age ): string {
	foreach ( cabwa_age_bands() as $key => [ $lo, $hi ] ) {
		if ( $age >= $lo && $age <= $hi ) {
			return $key;
		}
	}
	return array_key_last( cabwa_age_bands() );
}

/** Capacity statuses a partner can set on its own listing. */
function cabwa_statuses(): array {
	return array(
		'open'    => array( 'label' => 'Taking referrals', 'public' => '' ),
		'limited' => array( 'label' => 'Limited capacity', 'public' => 'Limited capacity right now' ),
		'full'    => array( 'label' => 'Not taking new clients', 'public' => 'Not taking new clients right now' ),
		'closed'  => array( 'label' => 'Closed until a date', 'public' => 'Closed' ),
	);
}

<?php
/**
 * The one renderer for an organisation. The finder and workspace embed these
 * cards in the page and only reorder them, so the organisation page, the
 * results, the printout and the no-JavaScript list all show the same markup.
 * Compact variants hide parts with CSS; nothing is rendered twice.
 */

defined( 'ABSPATH' ) || exit;

/** Hours rows as a small table: label (when any row has one), days, times. */
function cabwa_hours_html( array $rows ): string {
	if ( ! $rows ) {
		return '';
	}
	$labels = (bool) array_filter( array_column( $rows, 'label' ) );
	$out    = '<table class="cab-hours"><tbody>';
	foreach ( $rows as $r ) {
		$out .= '<tr>' . ( $labels ? '<th scope="row">' . esc_html( $r['label'] ) . '</th>' : '' ) . '<td>' . esc_html( $r['days'] ) . '</td><td>' . esc_html( $r['times'] ) . '</td></tr>';
	}
	return $out . '</tbody></table>';
}

/** Phone rows as the card's phone list. $first marks the lead number. */
function cabwa_phones_html( array $phones, bool $first = true, string $class = '' ): string {
	if ( ! $phones ) {
		return '';
	}
	$out = '<ul class="cab-phones' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '">';
	foreach ( $phones as $i => $p ) {
		$cls  = 0 === $i && $first ? 'is-first' : ( $i > 2 ? 'is-extra' : '' );
		$num  = $p['tel'] ? '<a href="tel:' . esc_attr( $p['tel'] ) . '">' . esc_html( $p['number'] ) . '</a>' : esc_html( $p['number'] );
		$out .= '<li class="' . $cls . '">' . ( $p['label'] ? '<span class="cab-phone__label">' . esc_html( $p['label'] ) . '</span>' : '' ) . '<span class="cab-phone__num">' . $num . '</span></li>';
	}
	return $out . '</ul>';
}

/** One office or visited place as a row: where (name, address, note), then phones and hours when the table has those columns. */
function cabwa_place_html( array $loc, bool $phones = true, bool $hours = true ): string {
	$addr = cabwa_address_lines( $loc );
	$town = ( ! $addr && $loc['town'] && $loc['town'] !== $loc['name'] ) ? $loc['town'] : '';
	$out  = '<div class="cab-place" role="row"><div class="cab-place__where" role="cell">';
	$out .= '<p class="cab-place__name">' . esc_html( $loc['name'] ) . ( $town ? ' <span>' . esc_html( $town ) . '</span>' : '' ) . '</p>';
	if ( $addr ) {
		$out .= '<p class="cab-place__addr">' . implode( '<br>', array_map( 'esc_html', $addr ) ) . '</p>';
	}
	if ( $loc['note'] ) {
		$out .= '<p class="cab-place__note">' . esc_html( $loc['note'] ) . '</p>';
	}
	$out .= '</div>';
	if ( $phones ) {
		$out .= '<div class="cab-place__phones" role="cell">' . cabwa_phones_html( $loc['phones'], false ) . '</div>';
	}
	if ( $hours ) {
		$out .= '<div class="cab-place__hours" role="cell">' . cabwa_hours_html( $loc['hours'] ) . '</div>';
	}
	return $out . '</div>';
}

/** Offices or visited places as a table: one row each, stacked on narrow screens. */
function cabwa_places_html( array $locs, string $title, string $first, string $class = '' ): string {
	// A column only when some row fills it, so cells never slide into the wrong column.
	$phones = (bool) array_filter( array_column( $locs, 'phones' ) );
	$hours  = (bool) array_filter( array_column( $locs, 'hours' ) );
	$cols   = 1 + (int) $phones + (int) $hours;
	$out    = '<section class="cab-places cab-fact--more' . ( $class ? ' ' . $class : '' ) . '"><h4>' . esc_html( $title ) . '</h4>';
	$out   .= '<div class="cab-places__table cab-places--' . $cols . ( $phones ? '' : ' cab-places--no-phone' ) . '" role="table" aria-label="' . esc_attr( $title ) . '">';
	$out   .= '<div class="cab-places__head" role="row"><span role="columnheader">' . esc_html( $first ) . '</span>' . ( $phones ? '<span role="columnheader">Phone</span>' : '' ) . ( $hours ? '<span role="columnheader">Hours</span>' : '' ) . '</div>';
	foreach ( $locs as $l ) {
		$out .= cabwa_place_html( $l, $phones, $hours );
	}
	return $out . '</div></section>';
}

/**
 * @param array $org  cabwa_org_data()
 * @param array $opts heading: h2|h3, link: link the name to the page,
 *                    cards: the organisation's own page, contact details as Call / Email / Visit cards
 */
function cabwa_render_org( array $org, array $opts = array() ): string {
	$opts  = wp_parse_args( $opts, array( 'heading' => 'h3', 'link' => true, 'cards' => false ) );
	$cards = (bool) $opts['cards'];
	$h     = in_array( $opts['heading'], array( 'h1', 'h2', 'h3' ), true ) ? $opts['heading'] : 'h3';
	$staff = array_key_exists( 'staffNotes', $org );

	// One office: its details sit with the rest of the contact details.
	// Several: each gets a block of its own. Visited places with any detail
	// (an address, a number, hours, a note) get blocks; bare towns are a list.
	$offices      = array_values( array_filter( $org['locations'], static fn( $l ) => 'office' === $l['kind'] ) );
	$visits       = array_values( array_filter( $org['locations'], static fn( $l ) => 'outreach' === $l['kind'] ) );
	$one          = 1 === count( $offices ) ? $offices[0] : null;
	$top          = array_merge( $org['phones'], $one ? $one['phones'] : array() );
	$hours        = array_merge( $org['hours'], $one ? $one['hours'] : array() );
	$visit_detail = (bool) array_filter( $visits, static fn( $v ) => $v['street'] || $v['phones'] || $v['hours'] );
	ob_start();
	?>
	<article class="cab-org" data-org="<?php echo (int) $org['id']; ?>" data-status="<?php echo esc_attr( $org['status']['key'] ); ?>">
		<header class="cab-org__head">
			<<?php echo $h; ?> class="cab-org__name">
				<?php if ( $opts['link'] ) : ?>
					<a href="<?php echo esc_url( $org['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $org['name'] ); ?><span class="screen-reader-text"> (opens in a new tab)</span></a>
				<?php else : ?>
					<?php echo esc_html( $org['name'] ); ?>
				<?php endif; ?>
			</<?php echo $h; ?>>
			<?php if ( $org['formerly'] ) : ?>
				<p class="cab-org__formerly"><?php echo esc_html( $org['formerly'] ); ?></p>
			<?php endif; ?>
			<div class="cab-org__fit" data-slot="fit"></div>
		</header>

		<?php if ( 'open' !== $org['status']['key'] ) : ?>
			<p class="cab-status" data-status="<?php echo esc_attr( $org['status']['key'] ); ?>">
				<?php echo cabwa_icon( 'alert' ); // phpcs:ignore ?>
				<span><strong><?php echo esc_html( $org['status']['label'] ); ?></strong>
				<?php echo $org['status']['note'] ? ' ' . esc_html( $org['status']['note'] ) : ''; ?></span>
			</p>
		<?php endif; ?>

		<?php if ( $org['summary'] ) : ?>
			<p class="cab-org__summary"><?php echo esc_html( $org['summary'] ); ?></p>
		<?php endif; ?>

		<div class="cab-org__check" data-slot="check"></div>

		<?php if ( $cards ) : ?>
			<?php echo cabwa_contact_cards( $org, $staff, $hours ); // phpcs:ignore ?>
		<?php else : ?>
		<div class="cab-org__contact">
			<?php if ( $org['referralOnly'] ) : ?>
				<p class="cab-referral-only"><?php echo cabwa_icon( 'info' ); // phpcs:ignore ?><span><?php echo esc_html( $org['referralOnly'] ); ?></span></p>
			<?php endif; ?>
			<?php echo cabwa_phones_html( $top ); // phpcs:ignore ?>
			<?php if ( ! $top && count( $offices ) > 1 ) : // compact cards show each office's main number instead of the office blocks ?>
				<?php echo cabwa_phones_html( array_map( static fn( $o ) => array( 'label' => $o['name'] ) + $o['phones'][0], array_values( array_filter( $offices, static fn( $o ) => $o['phones'] ) ) ), true, 'cab-phones--offices' ); // phpcs:ignore ?>
			<?php endif; ?>
			<?php if ( $org['contactNote'] ) : ?>
				<p class="cab-org__how"><?php echo esc_html( $org['contactNote'] ); ?></p>
			<?php endif; ?>
			<?php if ( $staff && $org['staffPhone'] ) : ?>
				<p class="cab-staff-line"><?php echo cabwa_icon( 'lock' ); // phpcs:ignore ?><span><span class="cab-phone__label">Direct referral line, staff only</span> <?php echo esc_html( $org['staffPhone'] ); ?></span></p>
			<?php endif; ?>
			<?php if ( $org['websites'] || $org['emails'] || $org['intakeForm'] ) : ?>
				<ul class="cab-links">
					<?php foreach ( $org['websites'] as $w ) : ?>
						<li><?php echo cabwa_icon( 'web' ); // phpcs:ignore ?><a href="<?php echo esc_url( cabwa_web_url( $w ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $w ); ?><span class="screen-reader-text"> (opens in a new tab)</span></a></li>
					<?php endforeach; ?>
					<?php foreach ( $org['emails'] as $m ) : ?>
						<li><?php echo cabwa_icon( 'mail' ); // phpcs:ignore ?><a href="mailto:<?php echo esc_attr( $m ); ?>"><?php echo esc_html( $m ); ?></a></li>
					<?php endforeach; ?>
					<?php if ( $org['intakeForm'] ) : ?>
						<li><?php echo cabwa_icon( 'doc' ); // phpcs:ignore ?><a href="<?php echo esc_url( $org['intakeForm'] ); ?>" target="_blank" rel="noopener">Ask them to contact you (online form)<span class="screen-reader-text"> (opens in a new tab)</span></a></li>
					<?php endif; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<?php if ( ! $cards ) : // on the page, cost and hours are cards too ?>
		<dl class="cab-facts">
			<?php if ( $org['fees'] ) : ?>
				<div class="cab-fact cab-fact--fees<?php echo strlen( $org['fees'] ) > 90 ? ' cab-fact--wide' : ''; ?>"><?php echo cabwa_icon( 'doc' ); // phpcs:ignore ?><dt>Cost</dt><dd><?php echo esc_html( $org['fees'] ); ?></dd></div>
			<?php endif; ?>
			<?php if ( $cards ) : // the Visit card has the address and the places visited ?>
			<?php elseif ( $one && cabwa_address_lines( $one ) ) : ?>
				<div class="cab-fact cab-fact--more"><?php echo cabwa_icon( 'pin' ); // phpcs:ignore ?><dt>Address</dt><dd><?php echo implode( '<br>', array_map( 'esc_html', cabwa_address_lines( $one ) ) ); // phpcs:ignore ?><?php echo $one['note'] ? '<span class="cab-place__note">' . esc_html( $one['note'] ) . '</span>' : ''; ?></dd></div>
			<?php elseif ( $one && $one['note'] ) : ?>
				<div class="cab-fact cab-fact--more"><?php echo cabwa_icon( 'info' ); // phpcs:ignore ?><dt>Note</dt><dd><?php echo esc_html( $one['note'] ); ?></dd></div>
			<?php endif; ?>
			<?php if ( $hours ) : ?>
				<div class="cab-fact cab-fact--more"><?php echo cabwa_icon( 'clock' ); // phpcs:ignore ?><dt>Hours</dt><dd><?php echo cabwa_hours_html( $hours ); // phpcs:ignore ?></dd></div>
			<?php endif; ?>
			<?php if ( $visits && ! $visit_detail && ! $cards ) : ?>
				<div class="cab-fact cab-fact--more"><?php echo cabwa_icon( 'pin' ); // phpcs:ignore ?><dt>Also visits</dt><dd><?php echo esc_html( implode( ', ', array_map( static fn( $v ) => $v['name'] . ( $v['note'] ? ' (' . $v['note'] . ')' : '' ), $visits ) ) ); ?></dd></div>
			<?php endif; ?>
		</dl>
		<?php endif; ?>

		<?php
		if ( count( $offices ) > 1 ) {
			echo str_replace( '<section class="cab-places', '<section id="offices" class="cab-places', cabwa_places_html( $offices, 'Offices', 'Office' ) ); // phpcs:ignore
		}
		if ( $visit_detail ) {
			echo cabwa_places_html( $visits, 'Other locations', 'Where', 'cab-places--visits' ); // phpcs:ignore
		}
		?>

		<?php if ( $org['excludes'] ) : ?>
			<p class="cab-excludes"><strong>Please note:</strong> <?php echo esc_html( implode( ' ', $org['excludes'] ) ); ?></p>
		<?php endif; ?>

		<div class="cab-org__more">
			<?php if ( $org['eligibility'] ) : ?>
				<div class="cab-who"><h4>Who they help</h4><p><?php echo nl2br( esc_html( $org['eligibility'] ) ); // phpcs:ignore ?></p></div>
			<?php endif; ?>
			<?php if ( $org['services'] ) : ?>
				<div class="cab-services"><h4>What they help with</h4>
					<?php foreach ( $org['services'] as $g ) : ?>
						<?php if ( $g['heading'] ) : ?><p class="cab-services__head"><?php echo esc_html( $g['heading'] ); ?></p><?php endif; ?>
						<?php if ( $g['items'] ) : ?><ul><?php foreach ( $g['items'] as $item ) : ?><li><?php echo esc_html( $item ); ?></li><?php endforeach; ?></ul><?php endif; ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( $org['comments'] ) : ?>
				<p class="cab-comments"><?php echo nl2br( esc_html( $org['comments'] ) ); // phpcs:ignore ?></p>
			<?php endif; ?>
		</div>

		<?php if ( $staff && $org['staffNotes'] ) : ?>
			<div class="cab-staff-notes"><?php echo cabwa_icon( 'lock' ); // phpcs:ignore ?><div><strong>Notes for staff</strong><p><?php echo nl2br( esc_html( $org['staffNotes'] ) ); // phpcs:ignore ?></p></div></div>
		<?php endif; ?>
		<?php if ( $staff ) : ?>
			<p class="cab-org__checked">
				<?php echo $org['reviewedOn'] ? 'Details last checked ' . esc_html( $org['reviewedOn'] ) . '.' : 'Details not checked with the organisation yet.'; ?>
				<?php if ( $org['editUrl'] ) : ?> <a href="<?php echo esc_url( $org['editUrl'] ); ?>" target="_blank" rel="noopener">Edit<span class="screen-reader-text"> (opens in a new tab)</span></a><?php endif; ?>
			</p>
		<?php endif; ?>
		<div class="cab-org__actions" data-slot="actions"></div>
	</article>
	<?php
	return (string) ob_get_clean();
}

/**
 * The organisation page's contact details as cards: Call (every number, each
 * office's named), Email and web, Visit (offices and places they go), Hours,
 * Cost. A card shows only when it has something in it.
 */
function cabwa_contact_cards( array $org, bool $staff, array $hours = array() ): string {
	$offices = array_values( array_filter( $org['locations'], static fn( $l ) => 'office' === $l['kind'] ) );
	$visits  = array_values( array_filter( $org['locations'], static fn( $l ) => 'outreach' === $l['kind'] ) );
	$many    = count( $offices ) > 1;
	$phones  = $org['phones'];
	foreach ( $offices as $o ) {
		foreach ( $o['phones'] as $p ) {
			$phones[] = array( 'label' => $many ? trim( $o['name'] . ( $p['label'] ? ', ' . $p['label'] : '' ) ) : $p['label'] ) + $p;
		}
	}
	$cards = array();
	if ( $phones || ( $staff && $org['staffPhone'] ) ) {
		$body = cabwa_phones_html( $phones );
		if ( $staff && $org['staffPhone'] ) {
			$body .= '<p class="cab-staff-line">' . cabwa_icon( 'lock' ) . '<span><span class="cab-phone__label">Direct referral line, staff only</span> ' . esc_html( $org['staffPhone'] ) . '</span></p>';
		}
		$cards[] = array( 'phone', 'Call', $body );
	}
	if ( $org['emails'] || $org['websites'] || $org['intakeForm'] ) {
		$body = '<ul class="cab-links">';
		foreach ( $org['emails'] as $m ) {
			$body .= '<li>' . cabwa_icon( 'mail' ) . '<a href="mailto:' . esc_attr( $m ) . '">' . esc_html( $m ) . '</a></li>';
		}
		foreach ( $org['websites'] as $w ) {
			$body .= '<li>' . cabwa_icon( 'web' ) . '<a href="' . esc_url( cabwa_web_url( $w ) ) . '" target="_blank" rel="noopener">' . esc_html( $w ) . '<span class="screen-reader-text"> (opens in a new tab)</span></a></li>';
		}
		if ( $org['intakeForm'] ) {
			$body .= '<li>' . cabwa_icon( 'doc' ) . '<a href="' . esc_url( $org['intakeForm'] ) . '" target="_blank" rel="noopener">Ask them to contact you (online form)<span class="screen-reader-text"> (opens in a new tab)</span></a></li>';
		}
		$cards[] = array( 'mail', 'Email and web', $body . '</ul>' );
	}
	if ( $offices || $visits ) {
		$body = '';
		if ( $many ) {
			$body .= '<ul class="cab-card-list">' . implode( '', array_map( static fn( $o ) => '<li><strong>' . esc_html( $o['name'] ) . '</strong>' . ( cabwa_address_lines( $o ) ? '<br>' . esc_html( implode( ', ', cabwa_address_lines( $o ) ) ) : '' ) . '</li>', $offices ) ) . '</ul>';
			$body .= '<p><a href="#offices">Hours for each office</a></p>';
		} elseif ( $offices ) {
			$o     = $offices[0];
			$addr  = cabwa_address_lines( $o );
			$body .= $addr ? '<p>' . implode( '<br>', array_map( 'esc_html', $addr ) ) . '</p>' : '<p>' . esc_html( $o['town'] ?: $o['name'] ) . '</p>';
			$body .= $o['note'] ? '<p class="cab-place__note">' . esc_html( $o['note'] ) . '</p>' : '';
		}
		if ( $visits ) {
			$body .= '<p><span class="cab-phone__label">Also visits</span> ' . esc_html( implode( ', ', array_column( $visits, 'name' ) ) ) . '</p>';
		}
		$cards[] = array( 'pin', $offices ? ( $many ? 'Offices' : 'Office' ) : 'Places they visit', $body );
	}
	// With several offices their hours are in the table below, so only the organisation's own show here.
	if ( $hours ) {
		$cards[] = array( 'clock', 'Hours', cabwa_hours_html( $hours ) );
	}
	if ( $org['fees'] ) {
		$cards[] = array( 'doc', 'Cost', '<p>' . esc_html( $org['fees'] ) . '</p>' );
	}
	$out = '<section class="cab-ways" aria-label="How to get in touch">';
	if ( $org['referralOnly'] ) {
		$out .= '<p class="cab-referral-only">' . cabwa_icon( 'info' ) . '<span>' . esc_html( $org['referralOnly'] ) . '</span></p>';
	}
	if ( $cards ) {
		$out .= '<div class="cab-ways__cards">';
		foreach ( $cards as [ $icon, $title, $body ] ) {
			$out .= '<div class="cab-way"><h2 class="cab-way__h">' . cabwa_icon( $icon ) . esc_html( $title ) . '</h2>' . $body . '</div>';
		}
		$out .= '</div>';
	}
	if ( $org['contactNote'] ) {
		$out .= '<p class="cab-org__how">' . esc_html( $org['contactNote'] ) . '</p>';
	}
	return $out . '</section>';
}

/**
 * All organisations as <template> cards plus their data, for the finder and
 * the workspace to place. One JSON blob, one template per organisation.
 */
function cabwa_render_org_templates( array $orgs ): string {
	$out = '<div class="cab-org-templates" hidden>';
	foreach ( $orgs as $org ) {
		$out .= '<template id="cab-org-' . (int) $org['id'] . '">' . cabwa_render_org( $org ) . '</template>';
	}
	return $out . '</div>';
}

/** Plain A to Z list: what people see without JavaScript. */
function cabwa_render_org_az( array $orgs ): string {
	$out = '<ul class="cab-az">';
	foreach ( $orgs as $org ) {
		$phone = $org['lead'];
		$out  .= '<li><a href="' . esc_url( $org['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $org['name'] ) . '<span class="screen-reader-text"> (opens in a new tab)</span></a>';
		if ( $phone ) {
			$out .= ' <span>' . esc_html( $phone['number'] ) . '</span>';
		}
		$out .= '</li>';
	}
	return $out . '</ul>';
}

<?php
/**
 * The CLC Chart, rebuilt from the listings: the same seven columns as the
 * Word document CABWA kept by hand. The workspace makes the PDF from the same
 * rows (/chart/?format=json). Because it reads the listings, it is never out
 * of step with the finder.
 *
 * /chart/ is open to anyone signed in to the workspace. It only shows public
 * details, never staff notes or direct lines.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', static fn() => add_rewrite_rule( '^chart/?$', 'index.php?cabwa_chart=1', 'top' ) );
add_filter( 'query_vars', static fn( array $v ) => array_merge( $v, array( 'cabwa_chart' ) ) );

add_filter(
	'template_include',
	static function ( string $template ) {
		if ( ! get_query_var( 'cabwa_chart' ) ) {
			return $template;
		}
		if ( ! cabwa_is_staff() ) {
			wp_safe_redirect( cabwa_workspace_url() );
			exit;
		}
		if ( isset( $_GET['format'] ) && 'json' === $_GET['format'] ) { // phpcs:ignore WordPress.Security.NonceVerification -- read only, staff only
			// A versioned address never changes, so the browser can keep it; without one, always fetch fresh.
			if ( isset( $_GET['v'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				header( 'Cache-Control: private, max-age=31536000, immutable' );
			} else {
				nocache_headers();
			}
			$rows = cabwa_chart_rows( cabwa_all_orgs() );
			wp_send_json(
				array(
					'version' => cabwa_chart_version( $rows ),
					'title'   => cabwa_chart_title(),
					'date'    => wp_date( 'd/m/Y' ),
					'columns' => cabwa_chart_columns(),
					'rows'    => $rows,
					'html'    => cabwa_chart_table_html( $rows ), // the workspace shows this and searches it
				)
			);
		}
		status_header( 200 );
		nocache_headers();
		return locate_block_template( $template, 'page-chart', array( 'page-chart', 'page' ) ) ?: $template;
	}
);
add_filter(
	'pre_get_document_title',
	static fn( string $t ) => get_query_var( 'cabwa_chart' ) ? cabwa_chart_title() : $t
);

add_action( 'init', static fn() => register_block_type( 'cabwa/chart', array( 'render_callback' => 'cabwa_render_chart' ) ) );

/** The chart's seven column headings, shared by the page and the PDF. */
function cabwa_chart_columns(): array {
	return array( 'Organisation', 'Catchment areas / Eligibility criteria', 'Services', 'Fees', 'Contact / Website', 'Address / Locations', 'Comments' );
}

/**
 * The chart as data: one row per organisation, seven cells, each cell a list
 * of blocks { t, text }. t is name | sub | em (organisation cell), p, h
 * (a small heading), li (a list item) or x (does not help with). The /chart/
 * page draws these as HTML and the workspace turns the same rows into the
 * PDF (assets/pdf.js), so the two never drift apart.
 */
function cabwa_chart_rows( array $orgs ): array {
	$b    = static fn( string $t, string $text ) => array( 't' => $t, 'text' => $text );
	$rows = array();
	foreach ( $orgs as $o ) {
		$name = array( $b( 'name', $o['name'] ) );
		if ( $o['formerly'] ) {
			$name[] = $b( 'sub', $o['formerly'] );
		}
		if ( 'open' !== $o['status']['key'] ) {
			$name[] = $b( 'em', $o['status']['label'] );
		}

		$services = array();
		foreach ( $o['services'] as $g ) {
			if ( $g['heading'] ) {
				$services[] = $b( 'h', $g['heading'] . ':' );
			}
			foreach ( $g['items'] as $i ) {
				$services[] = $b( 'li', $i );
			}
		}
		foreach ( $o['excludes'] as $x ) {
			$services[] = $b( 'x', $x );
		}

		$many    = count( $o['locations'] ) > 1;
		$contact = array();
		foreach ( array_merge( $o['websites'], $o['emails'] ) as $w ) {
			$contact[] = $b( 'p', $w );
		}
		foreach ( $o['phones'] as $p ) {
			$contact[] = $b( 'p', ( $p['label'] ? $p['label'] . ' - ' : '' ) . $p['number'] );
		}
		foreach ( $o['locations'] as $l ) {
			foreach ( $l['phones'] as $p ) {
				$label     = implode( ' ', array_filter( array( $many ? $l['name'] : '', $p['label'] ) ) );
				$contact[] = $b( 'p', ( $label ? $label . ' - ' : '' ) . $p['number'] );
			}
		}
		if ( $o['referralOnly'] ) {
			$contact[] = $b( 'p', $o['referralOnly'] );
		}

		$where = $o['contactNote'] ? array( $b( 'p', $o['contactNote'] ) ) : array();
		$visits = array();
		foreach ( $o['locations'] as $l ) {
			if ( 'office' === $l['kind'] ) {
				$where[] = $b( 'p', implode( "\n", cabwa_address_lines( $l ) ?: array( $l['name'] ) ) );
				if ( $l['note'] ) {
					$where[] = $b( 'p', $l['note'] );
				}
			} else {
				$visits[] = $b( 'li', implode( ', ', array_filter( array_merge( array( $l['name'] ), cabwa_location_text_lines( $l, false ) ) ) ) );
			}
		}
		if ( $visits ) {
			$where = array_merge( $where, array( $b( 'h', 'Outreach locations:' ) ), $visits );
		}

		$comments = array_map( static fn( $line ) => $b( 'p', $line ), cabwa_lines( $o['comments'] ) );
		$hours    = cabwa_hours_lines( $o['hours'] );
		$offices  = array_filter( $o['locations'], static fn( $l ) => 'office' === $l['kind'] && $l['hours'] );
		foreach ( $offices as $l ) {
			if ( count( $offices ) > 1 ) {
				$hours[] = $l['name'] . ':';
			}
			$hours = array_merge( $hours, cabwa_hours_lines( $l['hours'] ) );
		}
		if ( $hours ) {
			$comments[] = $b( 'h', 'Office hours:' );
			$comments[] = $b( 'p', implode( "\n", $hours ) );
		}

		$rows[] = array(
			$name,
			array_map( static fn( $line ) => $b( 'p', $line ), cabwa_lines( $o['eligibility'] ) ),
			$services,
			$o['fees'] ? array( $b( 'p', $o['fees'] ) ) : array(),
			$contact,
			$where,
			$comments,
		);
	}
	return $rows;
}

/** One chart cell as HTML: list items are grouped into lists. */
function cabwa_chart_cell_html( array $blocks ): string {
	$out  = '';
	$list = false;
	foreach ( $blocks as $bl ) {
		if ( 'li' === $bl['t'] && ! $list ) {
			$out .= '<ul>';
			$list = true;
		} elseif ( 'li' !== $bl['t'] && $list ) {
			$out .= '</ul>';
			$list = false;
		}
		$text = nl2br( esc_html( $bl['text'] ) );
		$out .= match ( $bl['t'] ) {
			'li'   => '<li>' . $text . '</li>',
			'h'    => '<p class="h">' . $text . '</p>',
			'x'    => '<p class="x">' . $text . '</p>',
			'name' => $text,
			'sub'  => '<span>' . $text . '</span>',
			'em'   => '<em>' . $text . '</em>',
			default => '<p>' . $text . '</p>',
		};
	}
	return $out . ( $list ? '</ul>' : '' );
}

/**
 * A short fingerprint of what the chart says. The workspace keeps a copy of
 * the chart and its PDF on the device and only rebuilds them when this changes,
 * i.e. when a listing (or the month in the title) changes.
 */
function cabwa_chart_version( array $rows ): string {
	return substr( md5( (string) wp_json_encode( array( cabwa_chart_title(), $rows ) ) ), 0, 12 );
}

/** The chart table, shared by /chart/ and the workspace's chart window. */
function cabwa_chart_table_html( array $rows ): string {
	ob_start();
	?>
	<table>
		<caption><?php echo esc_html( cabwa_chart_title() ); ?></caption>
		<thead><tr><?php foreach ( cabwa_chart_columns() as $c ) : ?><th scope="col"><?php echo esc_html( $c ); ?></th><?php endforeach; ?></tr></thead>
		<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<th scope="row"><?php echo cabwa_chart_cell_html( $row[0] ); // phpcs:ignore ?></th>
					<?php foreach ( array_slice( $row, 1 ) as $cell ) : ?><td><?php echo cabwa_chart_cell_html( $cell ); // phpcs:ignore ?></td><?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
	return (string) ob_get_clean();
}

function cabwa_chart_title(): string {
	return 'List of WA Community Legal Centres ' . wp_date( 'F Y' );
}

function cabwa_render_chart(): string {
	wp_enqueue_style( 'cabwa-chart' );
	$orgs = cabwa_all_orgs();
	ob_start();
	?>
	<div class="cab-chart">
		<div class="cab-chart__bar">
			<a href="<?php echo esc_url( cabwa_workspace_url() ); ?>">Back to the workspace</a>
			<p><?php echo esc_html( count( $orgs ) ); ?> organisations, built from the listings on <?php echo esc_html( wp_date( 'd/m/Y' ) ); ?>.</p>
		</div>
		<?php echo cabwa_chart_table_html( cabwa_chart_rows( $orgs ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

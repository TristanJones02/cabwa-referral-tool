<?php
/**
 * The wp-admin home page for running the referral tool.
 *
 * WordPress's own dashboard is a set of draggable boxes (news, quick draft,
 * activity) that have nothing to do with CABWA's work, so anyone who manages
 * listings lands here instead:
 *
 *   a welcome band with the three things people open most
 *   this month in numbers, against the same days last month
 *   people by day, listings due for a check, capacity right now
 *   commonest legal types, most referred to, recent listing changes
 *
 * Numbers come from inc/reports.php and match the Reports page. The styles
 * are assets/admin.css, shared with Reports.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	static function () {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		add_menu_page( 'Home', 'Home', 'edit_posts', 'cabwa-home', 'cabwa_render_home', 'dashicons-admin-home', 2 );
		remove_menu_page( 'index.php' );
		// WordPress's Updates screen lived under Dashboard; keep it for the people who run updates.
		if ( current_user_can( 'update_core' ) ) {
			add_submenu_page( 'cabwa-home', 'Home', 'Home', 'edit_posts', 'cabwa-home' );
			add_submenu_page( 'cabwa-home', 'Updates', 'Updates', 'update_core', 'update-core.php' );
		}
	}
);

// The old dashboard address (and signing in, which goes there) opens Home.
add_action(
	'load-index.php',
	static function () {
		if ( current_user_can( 'edit_posts' ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=cabwa-home' ) );
			exit;
		}
	}
);

function cabwa_render_home(): void {
	$user  = wp_get_current_user();
	$name  = $user->first_name ?: $user->display_name;
	$hour  = (int) wp_date( 'G' );
	$greet = $hour < 12 ? 'Good morning' : ( $hour < 17 ? 'Good afternoon' : 'Good evening' );

	$f    = cabwa_report_filters( array( 'range' => 'this_month' ) );
	$rows = cabwa_report_rows( $f['where'] );
	$now  = cabwa_report_summary( $rows );
	$was  = cabwa_report_summary( cabwa_report_rows( $f['prev_where'] ) );
	$rep  = static fn( array $args = array() ) => admin_url( 'admin.php?' . http_build_query( array( 'page' => 'cabwa-reports', 'range' => 'this_month' ) + $args ) );
	?>
	<div class="wrap cab-a">
		<div class="cab-a-hello">
			<div>
				<h1><?php echo esc_html( $greet . ( $name ? ', ' . $name : '' ) ); ?></h1>
				<p><?php echo esc_html( wp_date( 'l d/m/Y' ) ); ?></p>
			</div>
			<div class="cab-a-hello__actions">
				<a class="cab-a-btn cab-a-btn--yellow" href="<?php echo esc_url( cabwa_workspace_url() ); ?>">Open the workspace</a>
				<a class="cab-a-btn cab-a-btn--ghost" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=cabwa_org' ) ); ?>">Add an organisation</a>
				<a class="cab-a-btn cab-a-btn--ghost" href="<?php echo esc_url( home_url( '/chart/' ) ); ?>">CLC chart</a>
			</div>
		</div>

		<div class="cab-a-sec">
			<h2>This month</h2>
			<a href="<?php echo esc_url( $rep() ); ?>">Open reports</a>
		</div>
		<div class="cab-a-tiles">
			<?php foreach ( array( array( 'People', 'people' ), array( 'Referrals', 'org' ), array( 'Information only', 'info' ), array( 'No referral', 'none' ) ) as list( $label, $k ) ) : ?>
				<div class="cab-a-tile">
					<span class="cab-a-tile__label"><?php echo esc_html( $label ); ?></span>
					<span class="cab-a-tile__row">
						<strong><?php echo esc_html( number_format_i18n( $now[ $k ] ) ); ?></strong>
						<?php echo cabwa_report_change( $now[ $k ], $was[ $k ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
					</span>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="cab-a-sec"></div>
		<div class="cab-a-grid cab-a-grid--2">
			<?php cabwa_report_chart( cabwa_report_series( $rows, $f['from'], $f['to'] ), false ); ?>
			<div class="cab-a-grid">
				<?php cabwa_home_due(); ?>
				<?php cabwa_home_capacity(); ?>
			</div>
		</div>

		<div class="cab-a-sec"></div>
		<div class="cab-a-grid cab-a-grid--3">
			<?php
			$types = cabwa_report_counts( $now['problems'], 'cabwa_type_label' );
			if ( $types ) {
				cabwa_report_table( 'Commonest legal types', $types, 5, $rep() );
			} else {
				echo '<section class="cab-a-card"><h2>Commonest legal types</h2><p class="cab-a-empty">Nothing yet this month.</p></section>';
			}
			cabwa_home_top_orgs( $rows, $rep );
			cabwa_home_recent();
			?>
		</div>
	</div>
	<?php
}

function cabwa_home_due(): void {
	$due = cabwa_due_ids();
	$all = admin_url( 'edit.php?post_type=cabwa_org&post_status=publish&cabwa_view=due&orderby=cabwa_check&order=asc' );
	?>
	<section class="cab-a-card">
		<h2>Due for a check<?php echo $due ? '<a href="' . esc_url( $all ) . '">See all</a>' : ''; ?></h2>
		<?php if ( ! $due ) : ?>
			<p class="cab-a-empty">Every listing is up to date.</p>
		<?php else : ?>
			<p class="cab-a-big"><strong><?php echo esc_html( number_format_i18n( count( $due ) ) ); ?></strong><span class="cab-a__muted">of <?php echo esc_html( (string) wp_count_posts( 'cabwa_org' )->publish ); ?> listings</span></p>
			<ul class="cab-a-list">
				<?php foreach ( array_slice( $due, 0, 4 ) as $id ) : ?>
					<?php $last = cabwa_last_check( $id ); ?>
					<li><a href="<?php echo esc_url( (string) get_edit_post_link( $id ) ); ?>"><?php echo esc_html( cabwa_org_name( $id ) ); ?></a><span><?php echo esc_html( $last ? cabwa_date( $last ) : 'Never' ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
	<?php
}

function cabwa_home_capacity(): void {
	$list = array();
	$ids  = get_posts(
		array(
			'post_type'      => 'cabwa_org',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'title',
			'order'          => 'ASC',
			'meta_query'     => array( array( 'key' => 'status', 'value' => 'open', 'compare' => '!=' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery -- tens of listings
		)
	);
	foreach ( $ids as $id ) {
		$s = cabwa_effective_status( $id );
		if ( 'open' !== $s['key'] ) {
			$list[ $id ] = $s;
		}
	}
	?>
	<section class="cab-a-card">
		<h2>Not taking referrals as usual</h2>
		<?php if ( ! $list ) : ?>
			<p class="cab-a-empty">Every listing is taking referrals.</p>
		<?php else : ?>
			<ul class="cab-a-list cab-a-list--stack">
				<?php foreach ( $list as $id => $s ) : ?>
					<li><a href="<?php echo esc_url( (string) get_edit_post_link( $id ) ); ?>"><?php echo esc_html( cabwa_org_name( $id ) ); ?></a><span class="cab-a-badge is-<?php echo esc_attr( $s['key'] ); ?>"><?php echo esc_html( cabwa_statuses()[ $s['key'] ]['label'] . ( $s['until'] ? ' to ' . cabwa_date( $s['until'] ) : '' ) ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
	<?php
}

function cabwa_home_top_orgs( array $rows, callable $rep ): void {
	$orgs = array();
	foreach ( $rows as $r ) {
		if ( 'org' === $r['result'] && $r['org_id'] ) {
			$orgs[ (int) $r['org_id'] ] = ( $orgs[ (int) $r['org_id'] ] ?? 0 ) + 1;
		}
	}
	arsort( $orgs );
	?>
	<section class="cab-a-card">
		<h2>Most referred to</h2>
		<?php if ( ! $orgs ) : ?>
			<p class="cab-a-empty">No referrals yet this month.</p>
		<?php else : ?>
			<ul class="cab-a-list">
				<?php foreach ( array_slice( $orgs, 0, 5, true ) as $id => $n ) : ?>
					<li><a href="<?php echo esc_url( $rep( array( 'org' => $id ) ) ); ?>"><?php echo esc_html( cabwa_org_name( $id ) ); ?></a><span><?php echo esc_html( number_format_i18n( $n ) ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
	<?php
}

function cabwa_home_recent(): void {
	$ids = get_posts( array( 'post_type' => cabwa_post_types(), 'post_status' => 'any', 'posts_per_page' => 5, 'fields' => 'ids', 'meta_key' => '_cabwa_last_change', 'orderby' => 'meta_value_num', 'order' => 'DESC' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	?>
	<section class="cab-a-card">
		<h2>Recent changes</h2>
		<?php if ( ! $ids ) : ?>
			<p class="cab-a-empty">No listing changes yet.</p>
		<?php else : ?>
			<ul class="cab-a-list">
				<?php
				foreach ( $ids as $id ) :
					$e = cabwa_history( $id )[0] ?? null;
					if ( ! $e ) {
						continue;
					}
					?>
					<li><a href="<?php echo esc_url( get_edit_post_link( $id ) . '#cabwa-history' ); ?>"><?php echo esc_html( cabwa_org_name( $id ) ); ?></a><span><?php echo esc_html( wp_date( 'd/m/Y', (int) $e['at'] ) . ', ' . $e['who'] ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
	<?php
}

// No WordPress credit line or version under CABWA's own screens.
add_action(
	'current_screen',
	static function ( WP_Screen $screen ) {
		if ( in_array( $screen->id, array( 'toplevel_page_cabwa-home', 'toplevel_page_cabwa-reports' ), true ) ) {
			add_filter( 'admin_footer_text', '__return_empty_string' );
			add_filter( 'update_footer', '__return_empty_string', 11 );
		}
	}
);

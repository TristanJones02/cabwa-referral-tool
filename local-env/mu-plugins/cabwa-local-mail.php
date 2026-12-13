<?php
/**
 * Local only: emails are written to wp-content/mail-log/ instead of sent,
 * so update links and results can be read during testing. Never deployed.
 */
add_filter(
	'pre_wp_mail',
	static function ( $null, array $atts ) {
		$dir = WP_CONTENT_DIR . '/mail-log';
		wp_mkdir_p( $dir );
		$to = is_array( $atts['to'] ) ? implode( ', ', $atts['to'] ) : $atts['to'];
		file_put_contents( $dir . '/' . gmdate( 'Ymd-His' ) . '-' . substr( md5( wp_rand() ), 0, 6 ) . '.txt', "To: $to\nSubject: {$atts['subject']}\n\n{$atts['message']}" );
		return true;
	},
	10,
	2
);

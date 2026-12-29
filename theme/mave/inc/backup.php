<?php
/**
 * المزيد ← الاستضافة المجانية والنسخ: what the free host asks for, a reminder to open the store,
 * what to do if it stops, and a backup of everything in one file.
 *
 * The backup is a plain .zip sent straight to the browser (nothing is written on the server,
 * which limits file sizes): database.sql.gz + uploads/. deploy/build_package.py turns it back into a store.
 */

defined( 'ABSPATH' ) || exit;

const MAVE_BACKUP_LAST  = 'mave_backup_last';
const MAVE_VISIT_DAYS   = 'mave_visit_days';  // array( 'Y-m', array( days the manager opened the store ) )
const MAVE_VISIT_PUSHED = 'mave_visit_pushed'; // the month the phone reminder went out
const MAVE_VISIT_MIN    = 3;

/* ---------- Visits this month ---------- */
function mave_visit_days() {
	$v = get_option( MAVE_VISIT_DAYS );
	return is_array( $v ) && wp_date( 'Y-m' ) === ( $v[0] ?? '' ) ? (array) $v[1] : array();
}
function mave_visit_note() {
	$days  = mave_visit_days();
	$today = (int) wp_date( 'j' );
	if ( ! in_array( $today, $days, true ) ) {
		$days[] = $today;
		update_option( MAVE_VISIT_DAYS, array( wp_date( 'Y-m' ), $days ), false );
	}
}
// Looking at the store itself while signed in counts too
add_action( 'template_redirect', function () {
	if ( ! get_query_var( 'mave_manage' ) && current_user_can( 'manage_woocommerce' ) ) {
		mave_visit_note();
	}
} );
function mave_visit_due() {
	return (int) wp_date( 'j' ) >= 15 && count( mave_visit_days() ) < MAVE_VISIT_MIN;
}
function mave_backup_due() {
	return time() - (int) get_option( MAVE_BACKUP_LAST, 0 ) > 30 * DAY_IN_SECONDS;
}

// Mid-month phone notification, once a month, sent by whichever visit comes first from the 15th on
add_action( 'template_redirect', function () {
	if ( get_query_var( 'mave_manage' ) || ! mave_visit_due() || wp_date( 'Y-m' ) === get_option( MAVE_VISIT_PUSHED ) || ! mave_push_subs() ) {
		return;
	}
	update_option( MAVE_VISIT_PUSHED, wp_date( 'Y-m' ), false );
	mave_push_send( 'تذكير نص الشهر 🤍', 'افتحي المتجر ' . MAVE_VISIT_MIN . ' مرات بالشهر عالأقل، عشان ما توقفه الاستضافة المجانية.', mave_manage_url( 'free' ), 'visit' );
}, 20 );

/** On the panel's home page, only when something is due. */
function mave_m_free_nudge() {
	$n = count( mave_visit_days() );
	if ( mave_visit_due() ) {
		$t = array( 'calendar', 'تذكير نص الشهر', 'فتحتي المتجر ' . $n . ' من ' . MAVE_VISIT_MIN . ' أيام هالشهر. ارجعي افتحيها بيوم تاني عشان ما يوقف الموقع' );
	} elseif ( mave_backup_due() && wc_get_products( array( 'limit' => 1, 'return' => 'ids' ) ) ) {
		$t = array( 'download', 'نزّلي نسخة احتياطية', get_option( MAVE_BACKUP_LAST ) ? 'مرّ أكتر من شهر على آخر نسخة' : 'لسا ما في نسخة من المنتجات والطلبات' );
	} else {
		return;
	}
	printf( '<a class="m-card m-nudge" href="%s">%s<span><strong>%s</strong>%s</span>%s</a>', esc_url( mave_manage_url( 'free' ) ), mave_mi( $t[0] ), esc_html( $t[1] ), esc_html( $t[2] ), mave_mi( 'next', 18 ) ); // phpcs:ignore
}

/* ---------- Reminder in the phone's own calendar: works even when the store is stopped ---------- */
function mave_free_steps() {
	return array(
		'افتحي dash.infinityfree.com وادخلي بإيميلك وكلمة السر.',
		'من Accounts اختاري حساب المتجر. إذا واقف بسبب قلة الزوار، بيكون مكتوب إنه متوقف.',
		'اضغطي زر Reactivate، واستني شوي وافتحي المتجر من جديد.',
		'إذا ما لقيتي الزر أو ما رجع المتجر، احكي مع اللي عملتلك الموقع بنفس اليوم. التأخير ممكن يحذف الموقع نهائياً.',
	);
}
function mave_free_event() {
	$tz    = wp_timezone();
	$start = new DateTime( 'today 18:00', $tz );
	while ( ! in_array( (int) $start->format( 'j' ), array( 5, 15, 25 ), true ) || $start->getTimestamp() < time() ) {
		$start->modify( '+1 day' );
	}
	$steps = '';
	foreach ( mave_free_steps() as $i => $s ) {
		$steps .= "\n" . ( $i + 1 ) . '. ' . $s;
	}
	return array(
		'title' => 'افتحي متجر MAVE',
		'text'  => 'افتحي المتجر عشان ما توقفه الاستضافة المجانية: ' . home_url( '/' ) . "\n\nإذا لقيتيه واقف:" . $steps,
		'start' => $start->format( 'Ymd\THis' ),
		'end'   => $start->modify( '+15 minutes' )->format( 'Ymd\THis' ),
		'rule'  => 'RRULE:FREQ=MONTHLY;BYMONTHDAY=5,15,25',
	);
}
function mave_free_google_url() {
	$e = mave_free_event();
	return 'https://calendar.google.com/calendar/render?' . http_build_query( array( 'action' => 'TEMPLATE', 'text' => $e['title'], 'details' => $e['text'], 'dates' => $e['start'] . '/' . $e['end'], 'recur' => $e['rule'] ), '', '&', PHP_QUERY_RFC3986 );
}
function mave_free_ics() {
	$e     = mave_free_event();
	$esc   = fn( $s ) => str_replace( array( '\\', ';', ',', "\n" ), array( '\\\\', '\;', '\,', '\n' ), $s );
	$lines = array( 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//MAVE//Store//AR', 'BEGIN:VEVENT', 'UID:visit@' . wp_parse_url( home_url(), PHP_URL_HOST ), 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ), 'DTSTART:' . $e['start'], 'DTEND:' . $e['end'], $e['rule'], 'SUMMARY:' . $esc( $e['title'] ), 'DESCRIPTION:' . $esc( $e['text'] ), 'URL:' . home_url( '/' ), 'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:' . $esc( $e['title'] ), 'TRIGGER:PT0M', 'END:VALARM', 'END:VEVENT', 'END:VCALENDAR' );
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: inline; filename="mave.ics"' );
	foreach ( $lines as $l ) { // long lines are folded, never inside a letter
		while ( strlen( $l ) > 73 ) {
			$part = mb_strcut( $l, 0, 73, 'UTF-8' );
			echo $part, "\r\n "; // phpcs:ignore
			$l = substr( $l, strlen( $part ) );
		}
		echo $l, "\r\n"; // phpcs:ignore
	}
}

/* ---------- Backup ---------- */
/** Left out: saved passwords and phone keys (useless on another server), sign-ins, caches. */
function mave_backup_skip_row( $table, $row ) {
	global $wpdb;
	if ( $table === $wpdb->options ) {
		return in_array( $row['option_name'], array( MAVE_VAULT, MAVE_MAIL_OPTION, MAVE_PUSH_KEYS, MAVE_PUSH_SUBS, 'cron' ), true ) || preg_match( '/^_(site_)?transient_/', $row['option_name'] );
	}
	return $table === $wpdb->usermeta && 'session_tokens' === $row['meta_key'];
}
function mave_backup_value( $v ) {
	if ( null === $v ) {
		return 'NULL';
	}
	$v = (string) $v;
	if ( ! mb_check_encoding( $v, 'UTF-8' ) ) {
		return '0x' . bin2hex( $v );
	}
	return "'" . strtr( $v, array( '\\' => '\\\\', "'" => "\\'", '"' => '\\"', "\0" => '\\0', "\n" => '\\n', "\r" => '\\r', "\x1a" => '\\Z' ) ) . "'";
}
/** The whole database, gzipped. '' if anything could not be read. */
function mave_backup_sql() {
	global $wpdb;
	$z   = deflate_init( ZLIB_ENCODING_GZIP, array( 'level' => 6 ) );
	$out = deflate_add( $z, "-- MAVE backup\n", ZLIB_NO_FLUSH );
	$pre = $wpdb->prefix;
	foreach ( $wpdb->get_col( 'SHOW TABLES' ) as $t ) {
		if ( 0 !== strpos( $t, $pre ) ) {
			continue;
		}
		$make = $wpdb->get_row( "SHOW CREATE TABLE `$t`", ARRAY_N ); // phpcs:ignore
		if ( empty( $make[1] ) ) {
			return '';
		}
		$out .= deflate_add( $z, "DROP TABLE IF EXISTS `$t`;\n" . $make[1] . ";\n", ZLIB_NO_FLUSH );
		if ( preg_match( '/^' . preg_quote( $pre, '/' ) . '(mailpoet_|gla_|actionscheduler_|woocommerce_sessions$)/', $t ) ) {
			continue; // rebuilt by the plugins themselves
		}
		$keys = array();
		foreach ( $wpdb->get_results( "SHOW KEYS FROM `$t`", ARRAY_A ) as $k ) { // phpcs:ignore
			if ( 'PRIMARY' === $k['Key_name'] ) {
				$keys[] = '`' . $k['Column_name'] . '`';
			}
		}
		$order = $keys ? ' ORDER BY ' . implode( ',', $keys ) : '';
		for ( $at = 0; ; $at += 300 ) {
			$rows = $wpdb->get_results( "SELECT * FROM `$t`$order LIMIT $at, 300", ARRAY_A ); // phpcs:ignore
			if ( $wpdb->last_error ) {
				return '';
			}
			foreach ( $rows as $r ) {
				if ( ! mave_backup_skip_row( $t, $r ) ) {
					$out .= deflate_add( $z, "INSERT INTO `$t` (`" . implode( '`,`', array_keys( $r ) ) . '`) VALUES (' . implode( ',', array_map( 'mave_backup_value', $r ) ) . ");\n", ZLIB_NO_FLUSH );
				}
			}
			if ( count( $rows ) < 300 ) {
				break;
			}
		}
	}
	return $out . deflate_add( $z, "-- end\n", ZLIB_FINISH );
}
/** Every photo: name inside the zip => path. */
function mave_backup_files() {
	$base = wp_normalize_path( wp_get_upload_dir()['basedir'] );
	$out  = array();
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $base, FilesystemIterator::SKIP_DOTS ) ) as $f ) {
		$rel = substr( wp_normalize_path( $f->getPathname() ), strlen( $base ) + 1 );
		if ( $f->isFile() && ! preg_match( '#^(wc-logs|mailpoet|cache)/#', $rel ) ) {
			$out[ 'uploads/' . $rel ] = $f->getPathname();
		}
	}
	ksort( $out );
	return $out;
}
function mave_backup_send() {
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['k'] ?? '' ) ), 'mave_backup' ) ) {
		mave_manage_done( 'free', array(), 'انتهت صلاحية الصفحة، جرّبي كمان مرة.', true );
	}
	@set_time_limit( 0 ); // phpcs:ignore
	wp_raise_memory_limit( 'admin' );
	$sql = mave_backup_sql();
	if ( '' === $sql ) {
		mave_manage_done( 'free', array(), 'ما قدرت أعمل النسخة. جرّبي كمان مرة بعد شوي.', true );
	}
	$list = array( array( 'database.sql.gz', null, strlen( $sql ), crc32( $sql ) ) );
	foreach ( mave_backup_files() as $name => $path ) {
		$list[] = array( $name, $path, filesize( $path ), hexdec( hash_file( 'crc32b', $path ) ) );
	}
	$total = 22;
	foreach ( $list as $f ) {
		$total += 76 + 2 * strlen( $f[0] ) + $f[2];
	}
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="mave-backup-' . wp_date( 'Y-m-d' ) . '.zip"' );
	header( 'Content-Length: ' . $total );
	header( 'Content-Encoding: identity' );
	[ $y, $m, $d, $h, $i ] = array_map( 'intval', explode( ' ', wp_date( 'Y n j G i' ) ) );
	$when = pack( 'vv', $h << 11 | $i << 5, ( $y - 1980 ) << 9 | $m << 5 | $d );
	$at   = 0;
	$dir  = '';
	foreach ( $list as [ $name, $path, $size, $crc ] ) { // stored as is: photos do not get smaller
		$meta = pack( 'vvv', 20, 0x0800, 0 ) . $when . pack( 'VVVvv', $crc, $size, $size, strlen( $name ), 0 );
		$dir .= "PK\x01\x02" . pack( 'v', 20 ) . $meta . pack( 'vvvVV', 0, 0, 0, 0, $at ) . $name;
		echo "PK\x03\x04" . $meta . $name; // phpcs:ignore
		null === $path ? print( $sql ) : readfile( $path ); // phpcs:ignore
		flush();
		$at += 30 + strlen( $name ) + $size;
	}
	echo $dir . "PK\x05\x06" . pack( 'vvvvVVv', 0, 0, count( $list ), count( $list ), strlen( $dir ), $at, 0 ); // phpcs:ignore
	flush();
	if ( ! connection_aborted() ) {
		update_option( MAVE_BACKUP_LAST, time(), false );
	}
}

/* ---------- The page ---------- */
function mave_m_view_free() {
	mave_m_head( 'الاستضافة المجانية والنسخ', mave_manage_url( 'more' ) );
	$n    = count( mave_visit_days() );
	$last = (int) get_option( MAVE_BACKUP_LAST, 0 );
	?>
	<section class="m-card">
		<h2 class="m-name">شرط الاستضافة المجانية</h2>
		<p>لازم الموقع يضل يدخله زوار. إذا ضل حوالي شهر بدون زوار تقريباً، الاستضافة <strong>بتوقفه</strong>، وإذا ما رجّعتيه خلال أسبوعين تلاتة ممكن <strong>ينحذف نهائياً</strong>.</p>
		<p><strong>المطلوب منك:</strong> افتحي المتجر <?php echo (int) MAVE_VISIT_MIN; ?> مرات بالشهر عالأقل، وبأيام مختلفة.</p>
		<p class="m-label">هالشهر</p>
		<div class="m-bar"><span style="width:<?php echo (int) min( 100, round( $n / MAVE_VISIT_MIN * 100 ) ); ?>%"></span></div>
		<p class="m-hint"><?php echo $n >= MAVE_VISIT_MIN ? 'فتحتي المتجر ' . (int) $n . ' أيام هالشهر، تمام ✓' : 'فتحتي المتجر ' . (int) $n . ' من ' . (int) MAVE_VISIT_MIN . ' أيام هالشهر'; ?></p>
	</section>
	<section class="m-card">
		<h2 class="m-name">تذكير على جوالك</h2>
		<p>بيضيف لتقويم الجوال تذكير بيوم 5 و15 و25 من كل شهر. وبيشتغل حتى لو الموقع واقف.</p>
		<a class="m-btn is-primary is-block" href="<?php echo esc_url( mave_manage_url( 'calendar' ) ); ?>"><?php echo mave_mi( 'calendar', 20 ); // phpcs:ignore ?> آيفون: أضيفي التذكير</a>
		<a class="m-btn is-block m-gap" href="<?php echo esc_url( mave_free_google_url() ); ?>" target="_blank" rel="noopener"><?php echo mave_mi( 'calendar', 20 ); // phpcs:ignore ?> أندرويد: أضيفي التذكير</a>
		<p class="m-hint">بعد ما يفتح التقويم، اضغطي «إضافة» أو «حفظ».</p>
	</section>
	<section class="m-card">
		<h2 class="m-name">إذا وقف الموقع، شو تعملي؟</h2>
		<ol class="m-ol">
			<?php foreach ( mave_free_steps() as $s ) : ?>
				<li><?php echo esc_html( $s ); ?></li>
			<?php endforeach; ?>
		</ol>
		<p class="m-note" data-copy-text hidden><?php echo esc_html( "إذا وقف متجر MAVE:\n• " . implode( "\n• ", mave_free_steps() ) ); ?></p>
		<button type="button" class="m-btn is-block" data-copy>نسخ الخطوات</button>
		<p class="m-hint">احفظيها بجوالك، لأنه إذا وقف الموقع ما بتفتح هاي الصفحة. وتابعي إيميلك: الاستضافة بتبعت تنبيه لما توقف الموقع.</p>
	</section>
	<section class="m-card">
		<h2 class="m-name">نسخة احتياطية</h2>
		<p>ملف واحد فيه المنتجات والصور والأقسام والطلبات والكتابات. إذا انحذف الموقع، منه بيرجع المتجر.</p>
		<p class="m-hint"><?php echo $last ? 'آخر نسخة: ' . esc_html( wp_date( 'j/n/Y', $last ) ) : 'لسا ما نزّلتي ولا نسخة.'; ?></p>
		<a class="m-btn is-primary is-block" href="<?php echo esc_url( mave_manage_url( 'backup', array( 'k' => wp_create_nonce( 'mave_backup' ) ) ) ); ?>"><?php echo mave_mi( 'download', 20 ); // phpcs:ignore ?> تنزيل نسخة احتياطية</a>
		<ul class="m-ul">
			<li>نزّليها مرة بالشهر، وبعد ما تضيفي منتجات كتير. الأسهل من الكمبيوتر.</li>
			<li>خلّي آخر نسختين بمكان خاص، وما تبعتيهم لحدا: فيهم أسماء الزباين وأرقامهم.</li>
			<li>كلمات سر الاستضافة وإيميل المتجر مش محفوظين فيها.</li>
		</ul>
	</section>
	<?php
}

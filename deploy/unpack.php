<?php
/**
 * One-time installer on the free host. upload.py puts it in htdocs under a random name
 * with the parts and the database; opening it in the browser unpacks one part per page
 * load, imports the database, then deletes the parts, the database file and itself.
 */
@set_time_limit( 300 );
@ini_set( 'memory_limit', '256M' );
header( 'Content-Type: text/html; charset=utf-8' );
$dir   = __DIR__;
$self  = basename( __FILE__ );
$parts = glob( $dir . '/part-*.zip' );
sort( $parts );

function mave_page( $title, $body, $next = '' ) {
	echo '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width">';
	if ( $next ) {
		echo '<meta http-equiv="refresh" content="1;url=' . htmlspecialchars( $next ) . '">';
	}
	echo '<title>MAVE</title><style>body{font-family:system-ui,Tahoma;background:#F8F5F0;color:#2f241c;max-width:560px;margin:40px auto;padding:0 18px;line-height:1.7}h1{font-size:22px}.e{color:#a33}</style></head><body>';
	echo '<h1>' . $title . '</h1>' . $body . '</body></html>';
	exit;
}

// 1. One zip per page load (keeps each request short on the free host)
if ( $parts ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		mave_page( 'ما بقدر أفك الملفات', '<p class="e">الاستضافة ما فيها ZipArchive.</p>' );
	}
	$zip = new ZipArchive();
	if ( true !== $zip->open( $parts[0] ) || ! $zip->extractTo( $dir ) ) {
		mave_page( 'صار خطأ', '<p class="e">ما قدرت أفك ' . htmlspecialchars( basename( $parts[0] ) ) . '.</p>' );
	}
	$zip->close();
	unlink( $parts[0] );
	$left = count( $parts ) - 1;
	mave_page( 'عم ينقل المتجر…', '<p>فكّيت ' . htmlspecialchars( basename( $parts[0] ) ) . '. ضايل ' . $left . ' أجزاء، ثم قاعدة البيانات. لا تسكّري الصفحة.</p>', $self . '?t=' . time() );
}

// 2. Database
$gz = $dir . '/database.sql.gz';
if ( file_exists( $gz ) ) {
	$config = file_get_contents( $dir . '/wp-config.php' );
	$c      = array();
	foreach ( array( 'DB_NAME', 'DB_USER', 'DB_PASSWORD', 'DB_HOST' ) as $k ) {
		preg_match( "/define\(\s*'" . $k . "',\s*'((?:[^'\\\\]|\\\\.)*)'\s*\)/", $config, $m );
		$c[ $k ] = isset( $m[1] ) ? stripcslashes( $m[1] ) : '';
	}
	mysqli_report( MYSQLI_REPORT_OFF );
	$db = @new mysqli( $c['DB_HOST'], $c['DB_USER'], $c['DB_PASSWORD'], $c['DB_NAME'] );
	if ( $db->connect_errno ) {
		mave_page( 'ما قدرت أتصل بقاعدة البيانات', '<p class="e">' . htmlspecialchars( $db->connect_error ) . '</p><p>غالباً كلمة السر أو اسم القاعدة غلط. شغّلي أداة الرفع كمان مرة.</p>' );
	}
	$db->set_charset( 'utf8mb4' );
	$db->query( 'SET FOREIGN_KEY_CHECKS=0' );
	$db->query( "SET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO'" );
	$sql = gzdecode( file_get_contents( $gz ) );

	// Split on ; outside quotes, back-ticks and comments
	$len = strlen( $sql );
	$buf = '';
	$q   = '';
	$ok  = 0;
	$bad = array();
	for ( $i = 0; $i < $len; $i++ ) {
		$ch = $sql[ $i ];
		if ( '' === $q ) {
			if ( "'" === $ch || '"' === $ch || '`' === $ch ) {
				$q = $ch;
			} elseif ( '-' === $ch && '-' === ( $sql[ $i + 1 ] ?? '' ) && '' === trim( $buf ) ) {
				$e = strpos( $sql, "\n", $i );
				$i = false === $e ? $len : $e;
				continue;
			} elseif ( ';' === $ch ) {
				if ( '' !== trim( $buf ) ) {
					if ( $db->query( $buf ) ) {
						$ok++;
					} elseif ( count( $bad ) < 8 ) {
						$bad[] = $db->error . ' — ' . substr( trim( $buf ), 0, 80 );
					}
				}
				$buf = '';
				continue;
			}
		} elseif ( '\\' === $ch && '`' !== $q ) {
			$buf .= $ch . ( $sql[ $i + 1 ] ?? '' );
			$i++;
			continue;
		} elseif ( $ch === $q ) {
			$q = '';
		}
		$buf .= $ch;
	}
	if ( '' !== trim( $buf ) && $db->query( $buf ) ) {
		$ok++;
	}
	if ( $bad ) {
		mave_page( 'قاعدة البيانات فيها أخطاء', '<p>انفّذ ' . $ok . ' أمر. أول الأخطاء:</p><pre class="e" dir="ltr" style="white-space:pre-wrap">' . htmlspecialchars( implode( "\n", $bad ) ) . '</pre><p>صوّري هاي الصفحة.</p>' );
	}
	unlink( $gz );
}

// 3. Done: remove the installer
@unlink( __FILE__ );
mave_page( 'المتجر انتقل ✓', '<p>كل الملفات وقاعدة البيانات صاروا على الاستضافة، وأداة النقل حذفت حالها.</p><p><a href="/">افتحي المتجر</a> · <a href="/manage/">لوحة الإدارة</a></p>' );

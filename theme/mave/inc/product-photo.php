<?php
/**
 * Product photos on the MAVE background, automatically.
 *
 * When a photo is uploaded to a product (product image, gallery, or the CSV product import),
 * a plain white / light-grey studio background is replaced by the store's ivory background,
 * and the product is centred at the same size in every photo, with a soft shadow under it.
 * Every other photo (hands, people, collages) stays exactly as uploaded: nothing is cut.
 *
 * No AI and no outside service: plain PHP image functions (GD).
 * To upload a photo as it is, put "-raw" in its file name (e.g. bag-raw.jpg).
 * The untouched upload is kept next to the result as "<name>-original.<ext>".
 */

defined( 'ABSPATH' ) || exit;

const MAVE_PHOTO_SIZE = 1200;   // result is a square of this size
const MAVE_PHOTO_FILL = 0.74;   // product takes this share of the longest side
const MAVE_PHOTO_TOL  = 26;     // how close a pixel must be to the background colour (0-255)
const MAVE_PHOTO_WORK = 1000;   // photos are analysed at most at this size (speed)

/** Is this upload a product photo? */
function mave_photo_is_product_upload() {
	$post_id = isset( $_REQUEST['post_id'] ) ? (int) $_REQUEST['post_id'] : 0;
	if ( $post_id && 'product' === get_post_type( $post_id ) ) {
		return true;
	}
	if ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && 'woocommerce_do_ajax_product_import' === $_REQUEST['action'] ) {
		return true;
	}
	return (bool) apply_filters( 'mave_photo_auto', false );
}

function mave_photo_on_upload( $upload ) {
	if ( empty( $upload['file'] ) || ! empty( $upload['error'] ) ) {
		return $upload;
	}
	if ( ! in_array( $upload['type'] ?? '', array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
		return $upload;
	}
	if ( false !== stripos( wp_basename( $upload['file'] ), '-raw' ) || ! mave_photo_is_product_upload() ) {
		return $upload;
	}
	$info     = pathinfo( $upload['file'] );
	$original = $info['dirname'] . '/' . $info['filename'] . '-original.' . $info['extension'];
	if ( @copy( $upload['file'], $original ) && 'ivory' !== mave_photo_process( $upload['file'] ) ) {
		wp_delete_file( $original ); // nothing was changed
	}
	return $upload;
}
add_filter( 'wp_handle_upload', 'mave_photo_on_upload' );
add_filter( 'wp_handle_sideload', 'mave_photo_on_upload' );

// Deleting the photo from the media library also deletes the kept original
add_action( 'delete_attachment', function ( $id ) {
	$file = get_attached_file( $id );
	if ( $file ) {
		$info = pathinfo( $file );
		wp_delete_file( $info['dirname'] . '/' . $info['filename'] . '-original.' . ( $info['extension'] ?? '' ) );
	}
} );

/**
 * Process one image file in place. Returns 'ivory' (changed), 'kept' (left as it is) or false.
 */
function mave_photo_process( $file ) {
	if ( ! function_exists( 'imagecreatefromstring' ) ) {
		return false;
	}
	$src = @imagecreatefromstring( file_get_contents( $file ) );
	if ( ! $src ) {
		return false;
	}
	imagepalettetotruecolor( $src );
	// phone photos are often stored lying down, with a note saying how to turn them
	$turn = function_exists( 'exif_read_data' ) ? (int) ( @exif_read_data( $file )['Orientation'] ?? 1 ) : 1;
	if ( in_array( $turn, array( 3, 6, 8 ), true ) ) {
		$src = imagerotate( $src, array( 3 => 180, 6 => 270, 8 => 90 )[ $turn ], 0 );
	}
	$w = imagesx( $src );
	$h = imagesy( $src );
	if ( max( $w, $h ) > MAVE_PHOTO_WORK ) {
		$k   = MAVE_PHOTO_WORK / max( $w, $h );
		$src = imagescale( $src, (int) round( $w * $k ), (int) round( $h * $k ), IMG_BICUBIC );
		$w   = imagesx( $src );
		$h   = imagesy( $src );
	}

	// pixels as 0xRRGGBB
	$px = array();
	for ( $y = 0; $y < $h; $y++ ) {
		for ( $x = 0; $x < $w; $x++ ) {
			$px[] = imagecolorat( $src, $x, $y ) & 0xFFFFFF;
		}
	}

	// background colour = median of the photo edges; is it one plain light colour?
	$edge = array();
	for ( $x = 0; $x < $w; $x++ ) {
		$edge[] = $x;
		$edge[] = ( $h - 1 ) * $w + $x;
	}
	for ( $y = 1; $y < $h - 1; $y++ ) {
		$edge[] = $y * $w;
		$edge[] = $y * $w + $w - 1;
	}
	$ch = array( array(), array(), array() );
	foreach ( $edge as $i ) {
		$ch[0][] = ( $px[ $i ] >> 16 ) & 255;
		$ch[1][] = ( $px[ $i ] >> 8 ) & 255;
		$ch[2][] = $px[ $i ] & 255;
	}
	$bg = array();
	foreach ( $ch as $c ) {
		sort( $c );
		$bg[] = $c[ intdiv( count( $c ), 2 ) ];
	}
	$dist = function ( $p ) use ( $bg ) {
		return max( abs( ( ( $p >> 16 ) & 255 ) - $bg[0] ), abs( ( ( $p >> 8 ) & 255 ) - $bg[1] ), abs( ( $p & 255 ) - $bg[2] ) );
	};
	$close = 0;
	foreach ( $edge as $i ) {
		if ( $dist( $px[ $i ] ) < MAVE_PHOTO_TOL ) {
			$close++;
		}
	}
	// only plain white / light-grey backgrounds are replaced (a tinted one, e.g. pink, would leak into light parts of the product)
	if ( $close / count( $edge ) < 0.9 || min( $bg ) <= 200 || max( $bg ) - min( $bg ) >= 15 ) {
		return 'kept';
	}

	// background = plain pixels connected to the edge (flood fill)
	$n     = $w * $h;
	$isbg  = str_repeat( "\0", $n );
	$queue = array();
	foreach ( $edge as $i ) {
		if ( "\0" === $isbg[ $i ] && $dist( $px[ $i ] ) < MAVE_PHOTO_TOL ) {
			$isbg[ $i ] = "\1";
			$queue[]    = $i;
		}
	}
	for ( $q = 0; $q < count( $queue ); $q++ ) {
		$i = $queue[ $q ];
		$x = $i % $w;
		foreach ( array( $x > 0 ? $i - 1 : -1, $x < $w - 1 ? $i + 1 : -1, $i - $w, $i + $w ) as $j ) {
			if ( $j >= 0 && $j < $n && "\0" === $isbg[ $j ] && $dist( $px[ $j ] ) < MAVE_PHOTO_TOL ) {
				$isbg[ $j ] = "\1";
				$queue[]    = $j;
			}
		}
	}
	unset( $queue );

	// product bounds
	$x0 = $w; $y0 = $h; $x1 = -1; $y1 = -1;
	for ( $i = 0; $i < $n; $i++ ) {
		if ( "\0" === $isbg[ $i ] ) {
			$x = $i % $w;
			$y = intdiv( $i, $w );
			$x0 = min( $x0, $x ); $x1 = max( $x1, $x );
			$y0 = min( $y0, $y ); $y1 = max( $y1, $y );
		}
	}
	if ( $x1 < 0 ) {
		return false;
	}
	$cw = $x1 - $x0 + 1;
	$chh = $y1 - $y0 + 1;

	// product cut out, with softened edges
	$fg = imagecreatetruecolor( $cw, $chh );
	imagealphablending( $fg, false );
	imagesavealpha( $fg, true );
	for ( $y = $y0; $y <= $y1; $y++ ) {
		for ( $x = $x0; $x <= $x1; $x++ ) {
			$i = $y * $w + $x;
			$p = $px[ $i ];
			if ( "\1" === $isbg[ $i ] ) {
				$a = 127;
			} else {
				$edgepx = ( $x > 0 && "\1" === $isbg[ $i - 1 ] ) || ( $x < $w - 1 && "\1" === $isbg[ $i + 1 ] )
					|| ( $y > 0 && "\1" === $isbg[ $i - $w ] ) || ( $y < $h - 1 && "\1" === $isbg[ $i + $w ] );
				$a = $edgepx ? (int) round( 127 * ( 1 - min( 1, max( 0.25, ( $dist( $p ) - MAVE_PHOTO_TOL ) / ( 2 * MAVE_PHOTO_TOL ) ) ) ) ) : 0;
			}
			imagesetpixel( $fg, $x - $x0, $y - $y0, ( $a << 24 ) | $p );
		}
	}

	$size   = MAVE_PHOTO_SIZE;
	$canvas = mave_photo_ivory( $size );
	$k      = $size * MAVE_PHOTO_FILL / max( $cw, $chh );
	$nw     = max( 1, (int) round( $cw * $k ) );
	$nh     = max( 1, (int) round( $chh * $k ) );
	$dx     = intdiv( $size - $nw, 2 );
	$dy     = intdiv( $size - $nh, 2 ) + (int) round( $size * 0.02 );

	// soft contact shadow under the product
	$cx = $size / 2;
	$cy = $dy + $nh;
	$sx = $nw * 0.48;
	$sy = 26;
	for ( $y = (int) max( 0, $cy - 3 * $sy ); $y < min( $size, $cy + 3 * $sy ); $y++ ) {
		for ( $x = (int) max( 0, $cx - 1.3 * $sx ); $x < min( $size, $cx + 1.3 * $sx ); $x++ ) {
			$s = 0.2 * exp( -( ( ( $x - $cx ) / $sx ) ** 2 + ( ( $y - $cy ) / $sy ) ** 2 ) * 2 );
			if ( $s < 0.004 ) {
				continue;
			}
			$c = imagecolorat( $canvas, $x, $y );
			$r = ( $c >> 16 ) & 255; $g = ( $c >> 8 ) & 255; $b = $c & 255;
			imagesetpixel( $canvas, $x, $y, ( (int) ( $r + ( 150 - $r ) * $s ) << 16 ) | ( (int) ( $g + ( 128 - $g ) * $s ) << 8 ) | (int) ( $b + ( 108 - $b ) * $s ) );
		}
	}

	imagealphablending( $canvas, true );
	imagecopyresampled( $canvas, $fg, $dx, $dy, 0, 0, $nw, $nh, $cw, $chh );
	mave_photo_save( $canvas, $file );
	return 'ivory';
}

/** Ivory background with the soft gradient of the design's photos (light at the top). */
function mave_photo_ivory( $size ) {
	$top    = array( 248, 243, 237 );
	$bottom = array( 232, 223, 212 );
	$canvas = imagecreatetruecolor( $size, $size );
	$step   = 4; // gradient drawn in 4px strips (invisible at this size)
	for ( $y = 0; $y < $size; $y++ ) {
		for ( $x = 0; $x < $size; $x += $step ) {
			$t = min( 1, ( 0.65 * $y + 0.35 * $x ) / $size );
			$c = 0;
			foreach ( array( 0, 1, 2 ) as $k ) {
				$c = ( $c << 8 ) | (int) round( $top[ $k ] + ( $bottom[ $k ] - $top[ $k ] ) * $t );
			}
			imagefilledrectangle( $canvas, $x, $y, $x + $step - 1, $y, $c );
		}
	}
	return $canvas;
}

/** Save in the file's own format, so WordPress sees the type it expects. */
function mave_photo_save( $img, $file ) {
	$ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
	if ( 'png' === $ext ) {
		imagepng( $img, $file, 6 );
	} elseif ( 'webp' === $ext ) {
		imagewebp( $img, $file, 86 );
	} else {
		imagejpeg( $img, $file, 86 );
	}
}

/* ---------- Photos keep their own shape everywhere: smaller copies are never cut ---------- */
foreach ( array( 'thumbnail', 'gallery_thumbnail' ) as $mave_size ) {
	add_filter( 'woocommerce_get_image_size_' . $mave_size, function () use ( $mave_size ) {
		$w = 'thumbnail' === $mave_size ? 800 : 240;
		return array( 'width' => $w, 'height' => 9999, 'crop' => 0 ); // a number, not '': WordPress stops with an error on '' for photos that aren't square
	} );
}
// A phone photo can be 4000 px wide: 1600 is plenty for the store and saves space
add_filter( 'big_image_size_threshold', fn() => 1600 );

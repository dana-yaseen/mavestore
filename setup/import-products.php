<?php
/**
 * Import products from content/products-batch-*.json, with their photos.
 *
 * Copy the JSON to wp-content/mave-products.json and the photos to wp-content/mave-photos/, then:
 *   wp eval-file wp-content/import-products.php
 *
 * - Products with colours become "variable" products: one colour = one option with its own photo,
 *   price and stock. Choosing a colour on the product page shows its photo.
 * - Photos are uploaded to the product, so the theme puts them on the MAVE background automatically.
 * - Safe to re-run: a product whose SKU already exists is skipped.
 * - Removes the test products (SKU SAMPLE-*) and their photos.
 */

require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$data   = json_decode( file_get_contents( WP_CONTENT_DIR . '/mave-products.json' ), true );
$photos = WP_CONTENT_DIR . '/mave-photos/';

// 1. remove the test products from the theme work
foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'any', 'return' => 'objects' ) ) as $p ) {
	if ( 0 === strpos( (string) $p->get_sku(), 'SAMPLE-' ) ) {
		foreach ( array_merge( array( $p->get_image_id() ), $p->get_gallery_image_ids() ) as $img ) {
			if ( $img ) {
				wp_delete_attachment( $img, true );
			}
		}
		echo 'removed test product ', $p->get_sku(), "\n";
		$p->delete( true );
	}
}

/** Upload one photo to a product (goes through the automatic MAVE background). */
function mave_import_photo( $file, $product_id, $title ) {
	$_REQUEST['post_id'] = $product_id; // marks the upload as a product photo
	$tmp = wp_tempnam( $file );
	copy( $file, $tmp );
	$ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
	$id  = media_handle_sideload( array( 'name' => sanitize_title( $title ) . '.' . $ext, 'tmp_name' => $tmp ), $product_id, $title );
	unset( $_REQUEST['post_id'] );
	if ( is_wp_error( $id ) ) {
		echo '  photo failed: ', $id->get_error_message(), "\n";
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	return $id;
}

$order = 0;
foreach ( $data['products'] as $it ) {
	$order++;
	if ( wc_get_product_id_by_sku( $it['sku'] ) ) {
		echo 'exists ', $it['sku'], "\n";
		continue;
	}
	$cat = get_term_by( 'slug', $it['category'], 'product_cat' );
	$has_colours = ! empty( $it['colours'] );
	$p = $has_colours ? new WC_Product_Variable() : new WC_Product_Simple();
	$p->set_name( $it['name'] );
	$p->set_slug( $it['slug'] );
	$p->set_sku( $it['sku'] );
	$p->set_short_description( $it['short'] );
	$p->set_description( $it['description'] );
	$p->set_menu_order( $order );
	if ( $cat ) {
		$p->set_category_ids( array( $cat->term_id ) );
	}
	if ( ! $has_colours ) {
		$p->set_regular_price( (string) $it['price'] );
		$p->set_manage_stock( true );
		$p->set_stock_quantity( $it['stock'] );
	} else {
		$attr = new WC_Product_Attribute();
		$attr->set_name( 'اللون' );
		$attr->set_options( array_column( $it['colours'], 'name' ) );
		$attr->set_visible( true );
		$attr->set_variation( true );
		$p->set_attributes( array( $attr ) );
	}
	$id = $p->save();

	// photos
	$gallery = array();
	$main    = 0;
	if ( $has_colours ) {
		foreach ( $it['colours'] as $c ) {
			$img = mave_import_photo( $photos . $c['photo'], $id, $it['name'] . ' - ' . $c['name'] );
			$v   = new WC_Product_Variation();
			$v->set_parent_id( $id );
			$v->set_attributes( array( sanitize_title( 'اللون' ) => $c['name'] ) );
			$v->set_regular_price( (string) $it['price'] );
			$v->set_manage_stock( true );
			$v->set_stock_quantity( $it['stock'] );
			$v->set_image_id( $img );
			$v->save();
			if ( ! $main ) {
				$main = $img;
			} else {
				$gallery[] = $img;
			}
		}
	} else {
		$main = mave_import_photo( $photos . $it['photo'], $id, $it['name'] );
	}
	foreach ( $it['gallery'] as $i => $g ) {
		$gallery[] = mave_import_photo( $photos . $g, $id, $it['name'] . ' ' . ( $i + 2 ) );
	}
	$p = wc_get_product( $id );
	$p->set_image_id( $main );
	$p->set_gallery_image_ids( array_filter( $gallery ) );
	if ( $has_colours ) {
		$p->set_default_attributes( array( sanitize_title( 'اللون' ) => $it['colours'][0]['name'] ) );
	}
	$p->save();
	if ( $has_colours ) {
		WC_Product_Variable::sync( $id );
	}
	echo 'created ', $it['sku'], ' ', $it['name'], ( $has_colours ? ' (' . count( $it['colours'] ) . ' colours)' : '' ), "\n";
}
echo "done\n";

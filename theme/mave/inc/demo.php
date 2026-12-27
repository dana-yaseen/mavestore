<?php
/**
 * Trial products and orders for filming a video (المزيد ← بيانات للتصوير).
 * Everything it adds is written down in one option, so deleting removes exactly that and nothing else.
 * It works in short steps, because the free host stops long requests.
 */

defined( 'ABSPATH' ) || exit;

const MAVE_DEMO = 'mave_demo';

function mave_demo_products() { // name, category, price, sale price, stock, picture in the theme, short text, details
	return array(
		array( 'شنطة يد ميرا', 'bags', 165, '', 6, 'category-bags', 'شنطة يد كلاسيك بلون بني دافي وقفل ذهبي.', 'المقاس: 29 × 21 سم. بتوقف لحالها، وفيها جيب داخلي.' ),
		array( 'حلق إيلان الذهبي', 'accessories', 45, '', 12, 'product-elan-earrings', 'حلق دائري بحركة ناعمة، خفيف طول اليوم.', 'القطر: 2.5 سم. لون ذهبي.' ),
		array( 'شال سولاس', 'shawls-scarves', 60, '', 9, 'product-solace-shawl', 'شال دافي بلون بيج وأطراف مشرشبة.', 'المقاس: 190 × 70 سم. ملمس ناعم وخفيف.' ),
		array( 'وشاح أوريليا ساتان', 'shawls-scarves', 55, 40, 10, 'product-aurelia-scarf', 'وشاح ساتان عاجي بلمعة هادية.', 'المقاس: 90 × 90 سم.' ),
		array( 'كوب مارا سيراميك', 'cups-drinkware', 35, '', 15, 'product-mara-cup', 'كوب سيراميك بشكل يدوي لقهوتك الصباحية.', 'السعة: 300 مل.' ),
		array( 'طقم أكواب الصباح', 'cups-drinkware', 65, '', 5, 'category-cups', 'كوبين سيراميك، إلك وللي بتحبيه.', 'كوبين، سعة الواحد 300 مل.' ),
		array( 'طقم الهدية الصغير', 'lifestyle-gifts', 90, 75, 7, 'product-little-gift-set', 'هدية جاهزة: علبة، شمعة، وكيس ساتان.', 'بتوصل مغلّفة وجاهزة للإهداء.' ),
		array( 'بوكس لحظات هادية', 'lifestyle-gifts', 120, '', 4, 'category-lifestyle', 'بوكس هدية مع شمعة وصحن ذهبي.', 'بوكس، شمعة، صحن إكسسوارات، وكيس ساتان.' ),
	);
}

function mave_demo_orders() { // customer, city, address, hours ago, status, products (place in the list above => how many). Oldest first.
	return array(
		array( 'رنا خليل', 'نابلس', 'رفيديا، قرب الدوار', 290, 'completed', array( 0 => 1 ) ),
		array( 'هبة ناصر', 'رام الله', 'الماصيون، عمارة 12', 264, 'completed', array( 2 => 1, 4 => 2 ) ),
		array( 'دعاء عمر', 'جنين', 'شارع حيفا', 238, 'completed', array( 6 => 1 ) ),
		array( 'ليان حداد', 'بيت لحم', 'شارع المهد', 214, 'cancelled', array( 1 => 1 ) ),
		array( 'مرام صالح', 'طولكرم', 'الحي الشرقي', 190, 'completed', array( 3 => 2 ) ),
		array( 'آية منصور', 'الخليل', 'عين سارة', 166, 'completed', array( 7 => 1 ) ),
		array( 'سجى يوسف', 'رام الله', 'الطيرة، قرب المدرسة', 121, 'completed', array( 0 => 1, 1 => 1 ) ),
		array( 'نور عيسى', 'قلقيلية', 'شارع نابلس', 97, 'completed', array( 5 => 1 ) ),
		array( 'لينا سمير', 'نابلس', 'شارع فيصل', 52, 'shipping', array( 6 => 1, 1 => 1 ) ),
		array( 'شهد فارس', 'سلفيت', 'وسط البلد', 45, 'shipping', array( 2 => 1 ) ),
		array( 'جنى رامي', 'رام الله', 'البيرة، شارع القدس', 29, 'shipping', array( 0 => 1, 3 => 1 ) ),
		array( 'تالا وليد', 'بيت لحم', 'بيت جالا', 5, 'processing', array( 4 => 1, 1 => 1 ) ),
		array( 'ريم جابر', 'نابلس', 'المخفية', 2, 'processing', array( 6 => 1 ) ),
		array( 'فرح نادر', 'جنين', 'شارع الناصرة', 0.6, 'processing', array( 0 => 1, 3 => 1 ) ),
	);
}

function mave_demo_state() {
	$s = get_option( MAVE_DEMO );
	return is_array( $s ) ? $s : null;
}

/** One request's share of the work. */
function mave_demo_handle( $do ) {
	$s = mave_demo_state();
	if ( 'demo_fill' === $do && ! $s ) {
		$s = array( 'mode' => 'fill', 'time' => time(), 'products' => array(), 'files' => array(), 'orders' => array(), 'next' => 0, 'onext' => 0, 'terms' => array_map( 'intval', get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'ids' ) ) ) );
		update_option( MAVE_DEMO, $s, false );
	} elseif ( 'demo_clear' === $do && $s ) {
		$extra      = mave_demo_since( $s );
		$tick       = fn( $k ) => array_values( array_intersect( array_map( 'absint', (array) ( $_POST[ $k ] ?? array() ) ), array_keys( $extra[ $k ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification -- checked by the router
		$s['more']  = array( 'products' => $tick( 'products' ), 'orders' => $tick( 'orders' ), 'cats' => $tick( 'cats' ) );
		$s['mode']  = 'clear';
		update_option( MAVE_DEMO, $s, false );
	}
	if ( ! $s || 'full' === $s['mode'] ) {
		mave_manage_done( 'demo' );
	}
	if ( get_transient( 'mave_demo_busy' ) ) {
		mave_manage_done( 'demo' ); // the page asks again by itself
	}
	set_transient( 'mave_demo_busy', 1, 40 );
	add_filter( 'pre_wp_mail', '__return_true' ); // no e-mails about trial orders
	$end  = microtime( true ) + 8;
	$done = 'fill' === $s['mode'] ? mave_demo_fill( $s, $end ) : mave_demo_clear( $s, $end );
	delete_transient( 'mave_demo_busy' );
	if ( $done && function_exists( 'mave_cache_clear' ) ) {
		mave_cache_clear();
	}
	if ( $done && 'clear' === $s['mode'] ) {
		mave_manage_done( 'more', array(), 'انحذفت كل بيانات التصوير ✓' );
	}
	mave_manage_done( 'demo', array(), $done ? 'المتجر جاهز للتصوير ✓' : '' );
}

function mave_demo_fill( &$s, $end ) {
	mave_manage_media_includes();
	$list = mave_demo_products();
	while ( $s['next'] < count( $list ) ) {
		if ( microtime( true ) > $end ) {
			return false;
		}
		[ $name, $cat, $price, $sale, $stock, $img, $short, $long ] = $list[ $s['next'] ];
		$term = get_term_by( 'slug', $cat, 'product_cat' );
		$p    = new WC_Product_Simple();
		$p->set_name( $name );
		$p->set_regular_price( $price );
		$p->set_sale_price( $sale );
		$p->set_manage_stock( true );
		$p->set_stock_quantity( $stock + 6 ); // the trial orders take some
		$p->set_short_description( $short );
		$p->set_description( $long );
		if ( $term ) {
			$p->set_category_ids( array( $term->term_id ) );
		}
		$s['products'][ $s['next'] ] = $p->save();
		$s['next']++;
		update_option( MAVE_DEMO, $s, false );

		$up = wp_upload_bits( 'mave-demo-' . $img . '.webp', null, file_get_contents( get_template_directory() . '/assets/img/' . $img . '.webp' ) );
		if ( empty( $up['error'] ) ) {
			$ed = str_starts_with( $img, 'category-' ) ? wp_get_image_editor( $up['file'] ) : null; // tall pictures: square like the rest
			if ( $ed && ! is_wp_error( $ed ) ) {
				$z = $ed->get_size();
				$ed->crop( 0, (int) ( $z['height'] * 0.17 ), $z['width'], $z['width'] );
				$ed->save( $up['file'], 'image/webp' );
			}
			$att = wp_insert_attachment( array( 'post_mime_type' => 'image/webp', 'post_title' => $name, 'post_status' => 'inherit' ), $up['file'], $p->get_id() );
			$s['files'][] = $att;
			update_option( MAVE_DEMO, $s, false );
			wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $up['file'] ) );
			$p->set_image_id( $att );
			$p->save();
		}
	}
	$rows    = mave_demo_orders();
	$methods = array_values( mave_manage_delivery_methods() );
	while ( $s['onext'] < count( $rows ) ) {
		if ( microtime( true ) > $end ) {
			return false;
		}
		[ $name, $city, $street, $hours, $status, $items ] = $rows[ $s['onext'] ];
		$o = new WC_Order();
		foreach ( $items as $i => $n ) {
			$p = wc_get_product( $s['products'][ $i ] ?? 0 );
			if ( $p ) {
				$o->add_product( $p, $n );
			}
		}
		$who = array( 'first_name' => $name, 'phone' => sprintf( '0590000%03d', $s['onext'] + 1 ), 'country' => 'PS', 'city' => $city, 'address_1' => $street ); // numbers nobody has
		$o->set_address( $who, 'billing' );
		$o->set_address( $who, 'shipping' );
		if ( $methods ) {
			$ship = new WC_Order_Item_Shipping();
			$ship->set_method_title( $methods[0]->get_title() );
			$ship->set_method_id( 'flat_rate' );
			$ship->set_total( (float) $methods[0]->get_option( 'cost' ) );
			$o->add_item( $ship );
		}
		$o->set_payment_method( 'cod' );
		$o->set_payment_method_title( 'الدفع عند الاستلام' );
		$o->set_date_created( time() - (int) ( $hours * HOUR_IN_SECONDS ) );
		$o->update_meta_data( '_mave_pushed', 'demo' );
		$o->calculate_totals();
		$s['orders'][] = $o->save();
		$s['onext']++;
		update_option( MAVE_DEMO, $s, false );
		$o->set_status( $status );
		$o->save();
	}
	$s['mode'] = 'full';
	update_option( MAVE_DEMO, $s, false );
	return true;
}

/** What was added by hand after the trial data (the products and orders made while filming). */
function mave_demo_since( $s ) {
	$out = array( 'products' => array(), 'orders' => array(), 'cats' => array() );
	foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft', 'private' ), 'date_created' => '>=' . $s['time'] ) ) as $p ) {
		if ( ! in_array( $p->get_id(), $s['products'], true ) ) {
			$out['products'][ $p->get_id() ] = $p->get_name();
		}
	}
	foreach ( wc_get_orders( array( 'limit' => -1, 'type' => 'shop_order', 'date_created' => '>=' . $s['time'] ) ) as $o ) {
		if ( ! in_array( $o->get_id(), $s['orders'], true ) ) {
			$out['orders'][ $o->get_id() ] = '#' . $o->get_order_number() . ' ' . $o->get_billing_first_name() . ' · ' . $o->get_billing_phone();
		}
	}
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'exclude' => $s['terms'] ) ) as $t ) {
		$out['cats'][ $t->term_id ] = $t->name;
	}
	return $out;
}

function mave_demo_clear( &$s, $end ) {
	$save = fn() => update_option( MAVE_DEMO, $s, false );
	$late = fn() => microtime( true ) > $end;
	while ( $s['orders'] || $s['more']['orders'] ) { // orders first: their pieces go back to stock
		if ( $late() ) {
			return false;
		}
		$k  = $s['orders'] ? 'orders' : 'more';
		$id = 'orders' === $k ? end( $s['orders'] ) : end( $s['more']['orders'] );
		$o  = wc_get_order( $id );
		if ( $o ) {
			if ( $o->get_data_store()->get_stock_reduced( $id ) ) {
				wc_increase_stock_levels( $o );
			}
			$o->delete( true );
		}
		if ( 'orders' === $k ) {
			array_pop( $s['orders'] );
		} else {
			array_pop( $s['more']['orders'] );
		}
		$save();
	}
	while ( $s['products'] || $s['more']['products'] ) {
		if ( $late() ) {
			return false;
		}
		$own = (bool) $s['products'];
		$p   = wc_get_product( $own ? end( $s['products'] ) : end( $s['more']['products'] ) );
		if ( $p ) {
			if ( ! $own ) { // her filming product: also the photos she uploaded for it
				$pics = array_merge( array( $p->get_image_id() ), $p->get_gallery_image_ids(), array_map( fn( $c ) => (int) get_post_thumbnail_id( $c ), $p->get_children() ) );
				foreach ( array_filter( array_unique( array_map( 'intval', $pics ) ) ) as $a ) {
					if ( (int) get_post_time( 'U', true, $a ) >= $s['time'] ) {
						$s['files'][] = $a;
					}
				}
			}
			$p->delete( true );
		}
		if ( $own ) {
			array_pop( $s['products'] );
		} else {
			array_pop( $s['more']['products'] );
		}
		$save();
	}
	while ( $s['files'] ) {
		if ( $late() ) {
			return false;
		}
		wp_delete_attachment( array_pop( $s['files'] ), true );
		$save();
	}
	foreach ( $s['more']['cats'] as $t ) {
		$pic = (int) get_term_meta( $t, 'thumbnail_id', true );
		if ( $pic && (int) get_post_time( 'U', true, $pic ) >= $s['time'] ) {
			wp_delete_attachment( $pic, true );
		}
		wp_delete_term( $t, 'product_cat' );
	}
	wc_delete_shop_order_transients();
	delete_option( MAVE_DEMO );
	update_option( 'mave_demo_done', 1, false ); // the row leaves the menu
	return true;
}

function mave_m_view_demo() {
	mave_m_head( 'بيانات للتصوير', mave_manage_url( 'more' ) );
	$s = mave_demo_state();
	if ( $s && 'full' !== $s['mode'] ) :
		$fill = 'fill' === $s['mode'];
		?>
		<section class="m-card">
			<h2 class="m-name"><?php echo $fill ? 'عم نعبّي المتجر…' : 'عم نحذف…'; ?></h2>
			<p><?php echo $fill ? esc_html( ( $s['next'] + $s['onext'] ) . ' من ' . ( count( mave_demo_products() ) + count( mave_demo_orders() ) ) ) : 'ضل شوي.'; ?> لا تسكّري الصفحة.</p>
			<form method="post" id="m-demo-go"><?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="demo_go"><button class="m-btn is-block">كمّلي</button></form>
			<script>setTimeout(function () { document.getElementById('m-demo-go').submit(); }, 900);</script>
		</section>
		<?php
		return;
	endif;
	if ( ! $s ) :
		?>
		<section class="m-card">
			<p>بيعبّي المتجر بـ<strong><?php echo count( mave_demo_products() ); ?> منتجات</strong> و<strong><?php echo count( mave_demo_orders() ); ?> طلب</strong> وهميين، عشان يبين شغّال بالفيديو. الأسماء والأرقام مش لناس حقيقيين.</p>
			<p class="m-hint">منتجاتك وطلباتك الموجودة ما بيصير عليها إشي. وبعد التصوير بترجعي لهون وبتحذفيهم بضغطة.</p>
			<form method="post"><?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="demo_fill"><button class="m-btn is-primary is-block" data-saving="عم يعبّي…">عبّي المتجر</button></form>
		</section>
		<?php
		return;
	endif;
	$extra = mave_demo_since( $s );
	$names = array( 'products' => 'منتجات', 'orders' => 'طلبات', 'cats' => 'أقسام' );
	?>
	<section class="m-card">
		<p class="m-done"><?php echo mave_mi( 'check', 18 ); // phpcs:ignore ?> المتجر معبّى وجاهز للتصوير</p>
		<p class="m-hint">المتجر مفتوح للناس، فاحذفي البيانات أول ما تخلصي تصوير.</p>
	</section>
	<form method="post" class="m-form" data-confirm="أكيد خلصتي تصوير؟ الحذف نهائي وما بيرجع.">
		<?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="demo_clear">
		<?php if ( array_filter( $extra ) ) : ?>
			<section class="m-card">
				<h2 class="m-name">انضافوا بعد التعبئة</h2>
				<p class="m-hint">علّمي بس اللي ضفتيه للتصوير. <strong>إذا في طلب من زبونة حقيقية، لا تعلّميه.</strong></p>
				<?php foreach ( $names as $k => $label ) : ?>
					<?php if ( $extra[ $k ] ) : ?>
						<p class="m-label"><?php echo esc_html( $label ); ?></p>
						<?php foreach ( $extra[ $k ] as $id => $n ) : ?>
							<label class="m-check"><input type="checkbox" name="<?php echo esc_attr( $k ); ?>[]" value="<?php echo (int) $id; ?>"> <?php echo esc_html( $n ); ?></label>
						<?php endforeach; ?>
					<?php endif; ?>
				<?php endforeach; ?>
			</section>
		<?php endif; ?>
		<button class="m-btn is-block" data-saving="عم يحذف…"><?php echo mave_mi( 'trash', 18 ); // phpcs:ignore ?> خلصت تصوير، احذفي البيانات</button>
	</form>
	<?php
}

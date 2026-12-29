<?php
/**
 * Screens of the phone panel (/manage). See inc/manager.php for routing and saving.
 */

defined( 'ABSPATH' ) || exit;

function mave_mi( $name, $size = 22 ) {
	$p = array(
		'home'     => '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
		'orders'   => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 17.5v-11"/>',
		'products' => '<path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/><path d="M12 22V12"/><path d="m3.3 7 7.703 4.734a2 2 0 0 0 1.994 0L20.7 7"/><path d="m7.5 4.27 9 5.15"/>',
		'cats'     => '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>',
		'more'     => '<circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/>',
		'phone'    => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
		'chat'     => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
		'heart'    => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
		'mail'     => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
		'server'   => '<rect width="20" height="8" x="2" y="2" rx="2"/><rect width="20" height="8" x="2" y="14" rx="2"/><path d="M6 6h.01"/><path d="M6 18h.01"/>',
		'back'     => '<path d="m9 18 6-6-6-6"/>',
		'next'     => '<path d="m15 18-6-6 6-6"/>',
		'truck'    => '<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>',
		'check'    => '<path d="M20 6 9 17l-5-5"/>',
		'camera'   => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/>',
		'trash'    => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
		'store'    => '<path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/>',
		'logout'   => '<path d="m16 17 5-5-5-5"/><path d="M21 12H9"/><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>',
		'user'     => '<circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/>',
		'bell'     => '<path d="M10.268 21a2 2 0 0 0 3.464 0"/><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"/>',
		'page'     => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M16 13H8"/><path d="M16 17H8"/>',
		'monitor'  => '<rect width="20" height="14" x="2" y="3" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/>',
		'plus'     => '<path d="M5 12h14"/><path d="M12 5v14"/>',
		'search'   => '<path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/>',
		'pin'      => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
		'lock'     => '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
		'calendar' => '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>',
		'download' => '<path d="M12 15V3"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/>',
		'x'        => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
	);
	return '<svg class="mi" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $p[ $name ] ?? '' ) . '</svg>';
}

function mave_m_money( $v ) {
	return wp_strip_all_tags( wc_price( $v ) );
}

function mave_m_nonce() {
	return '<input type="hidden" name="_mave" value="' . esc_attr( wp_create_nonce( 'mave_manage' ) ) . '">';
}

function mave_m_ago( $date ) {
	if ( ! $date ) {
		return '';
	}
	$diff = time() - $date->getTimestamp();
	if ( $diff < 3600 ) {
		return 'قبل ' . max( 1, (int) round( $diff / 60 ) ) . ' دقيقة';
	}
	if ( $diff < 86400 ) {
		$h = (int) round( $diff / 3600 );
		return 1 === $h ? 'قبل ساعة' : 'قبل ' . $h . ' ساعات';
	}
	return $date->date_i18n( 'j/n' );
}

function mave_m_status_chip( $status ) {
	$label = wc_get_order_status_name( $status );
	return '<span class="m-chip is-' . esc_attr( $status ) . '">' . esc_html( $label ) . '</span>';
}

function mave_m_order_card( WC_Order $o ) {
	$area = mave_order_area( $o );
	?>
	<a class="m-row" href="<?php echo esc_url( mave_manage_url( 'order', array( 'id' => $o->get_id() ) ) ); ?>">
		<div class="m-row-main">
			<strong><?php echo esc_html( $o->get_billing_first_name() ?: 'بدون اسم' ); ?> <span class="m-num">#<?php echo esc_html( $o->get_order_number() ); ?></span></strong>
			<span><?php echo esc_html( implode( ' · ', array_filter( array( $o->get_billing_city(), $area ) ) ) ); ?></span>
		</div>
		<div class="m-row-side">
			<b><?php echo esc_html( mave_m_money( $o->get_total() ) ); ?></b>
			<?php echo mave_m_status_chip( $o->get_status() ); // phpcs:ignore ?>
			<small><?php echo esc_html( mave_m_ago( $o->get_date_created() ) ); ?></small>
		</div>
	</a>
	<?php
}

function mave_m_stock_text( WC_Product $p ) {
	if ( 'publish' !== $p->get_status() ) {
		return array( 'مخفي', 'is-hidden' );
	}
	if ( $p->is_type( 'variable' ) ) {
		$total = 0;
		$out   = 0;
		foreach ( $p->get_children() as $c ) {
			$v = wc_get_product( $c );
			if ( $v ) {
				$q      = (int) $v->get_stock_quantity();
				$total += max( 0, $q );
				$out   += $q <= 0 ? 1 : 0;
			}
		}
		$n = count( $p->get_children() );
		if ( ! $total ) {
			return array( 'خلص', 'is-out' );
		}
		return array( $total . ' قطعة · ' . $n . ' ألوان' . ( $out ? ' (' . $out . ' خلص)' : '' ), $out ? 'is-low' : '' );
	}
	$q = (int) $p->get_stock_quantity();
	if ( $q <= 0 ) {
		return array( 'خلص', 'is-out' );
	}
	return array( $q . ' قطعة', $q <= 2 ? 'is-low' : '' );
}

/* ================= Page shell ================= */
function mave_manage_render() {
	$v    = sanitize_key( $_GET['v'] ?? 'home' );
	$tabs = array(
		'home'     => array( 'الرئيسية', 'home', array( 'home' ) ),
		'orders'   => array( 'الطلبات', 'orders', array( 'orders', 'order' ) ),
		'products' => array( 'المنتجات', 'products', array( 'products', 'product' ) ),
		'cats'     => array( 'الأقسام', 'cats', array( 'cats', 'cat' ) ),
		'more'     => array( 'المزيد', 'more', array( 'more', 'delivery', 'account', 'site', 'pages', 'page', 'picks', 'notify', 'mail', 'hosting', 'vault', 'demo', 'free' ) ),
	);
	$views = array( 'home', 'orders', 'order', 'products', 'product', 'cats', 'cat', 'more', 'delivery', 'account', 'site', 'pages', 'page', 'picks', 'notify', 'mail', 'hosting', 'vault', 'demo', 'free' );
	if ( ! in_array( $v, $views, true ) ) {
		$v = 'home';
	}
	$new = mave_admin_count( 'processing' );
	$msg = mave_manage_take_msg();
	$uri = get_template_directory_uri();
	$ver = fn( $f ) => (string) filemtime( get_template_directory() . '/' . $f );
	?><!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#F8F5F0">
<meta name="robots" content="noindex">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="MAVE">
<title>إدارة المتجر — MAVE</title>
<link rel="manifest" crossorigin="use-credentials" href="<?php echo esc_url( $uri . '/assets/app/panel.css' ); // a plain file the host does not block, see assets/app/.htaccess ?>">
<link rel="icon" sizes="192x192" href="<?php echo esc_url( mave_img( 'mave-app-192.png' ) ); ?>">
<link rel="apple-touch-icon" href="<?php echo esc_url( mave_img( 'mave-app-180.png' ) ); ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=El+Messiri:wght@500;600&family=Tajawal:wght@400;500;700&display=swap">
<link rel="stylesheet" href="<?php echo esc_url( $uri . '/assets/manage.css?v=' . $ver( 'assets/manage.css' ) ); ?>">
</head>
<body class="m-view-<?php echo esc_attr( $v ); ?>" data-url="<?php echo esc_url( mave_manage_url() ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'mave_manage' ) ); ?>"<?php echo 'done' === get_option( MAVE_PHOTO_FIX ) ? '' : ' data-photo-fix'; ?>>
<header class="m-top">
	<a class="m-logo" href="<?php echo esc_url( mave_manage_url() ); ?>" aria-label="الرئيسية"><img src="<?php echo esc_url( mave_logo_url() ); ?>" alt="MAVE" width="96" height="42"></a>
	<a class="m-top-link" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo mave_mi( 'store', 18 ); // phpcs:ignore ?> عرض المتجر</a>
</header>
<?php if ( $msg ) : ?>
	<div class="m-toast<?php echo $msg[1] ? ' is-bad' : ''; ?>" role="status"><?php echo esc_html( $msg[0] ); ?></div>
<?php endif; ?>
<main class="m-main">
	<?php call_user_func( 'mave_m_view_' . $v ); ?>
</main>
<nav class="m-tabs" aria-label="أقسام الإدارة">
	<?php foreach ( $tabs as $key => $t ) : ?>
		<a href="<?php echo esc_url( mave_manage_url( 'home' === $key ? '' : $key ) ); ?>" class="<?php echo in_array( $v, $t[2], true ) ? 'is-on' : ''; ?>"<?php echo in_array( $v, $t[2], true ) ? ' aria-current="page"' : ''; ?>>
			<?php echo mave_mi( $t[1] ); // phpcs:ignore ?>
			<span><?php echo esc_html( $t[0] ); ?></span>
			<?php if ( 'orders' === $key && $new ) : ?><em class="m-badge"><?php echo (int) $new; ?></em><?php endif; ?>
		</a>
	<?php endforeach; ?>
</nav>
<script src="<?php echo esc_url( $uri . '/assets/manage.js?v=' . $ver( 'assets/manage.js' ) ); ?>" defer></script>
</body>
</html>
	<?php
}

function mave_m_head( $title, $back = '', $action = '' ) {
	echo '<div class="m-head">';
	if ( $back ) {
		echo '<a class="m-back" href="' . esc_url( $back ) . '" aria-label="رجوع">' . mave_mi( 'back' ) . '</a>'; // phpcs:ignore
	}
	echo '<h1>' . esc_html( $title ) . '</h1>';
	echo $action; // phpcs:ignore -- built by the caller with escaping
	echo '</div>';
}

/* ================= الرئيسية ================= */
function mave_m_view_home() {
	$tz          = wp_timezone();
	[ $sd, $nd ] = mave_admin_sales( ( new DateTime( 'today', $tz ) )->getTimestamp() );
	[ $sm, $nm ] = mave_admin_sales( ( new DateTime( 'first day of this month 00:00', $tz ) )->getTimestamp() );
	$new         = mave_admin_count( 'processing' );
	$shipping    = mave_admin_count( 'shipping' );
	$out         = wc_get_products( array( 'limit' => -1, 'return' => 'ids', 'stock_status' => 'outofstock', 'status' => 'publish' ) );
	$user        = wp_get_current_user();
	$hour        = (int) wp_date( 'G' );
	$hello       = $hour < 12 ? 'صباح الخير' : 'مساء الخير';
	?>
	<section class="m-hello">
		<p><?php echo esc_html( $hello ); ?> 🤍</p>
		<h1>متجر MAVE</h1>
	</section>

	<a class="m-hero" href="<?php echo esc_url( mave_manage_url( 'orders' ) ); ?>">
		<span>طلبات جديدة</span>
		<b><?php echo (int) $new; ?></b>
		<small><?php echo $new ? 'بحاجة تأكيد مع الزبونة' : 'ما في طلبات بتستنى'; ?></small>
		<?php echo mave_mi( 'next', 20 ); // phpcs:ignore ?>
	</a>

	<div class="m-stats">
		<div><span>مبيعات اليوم</span><b><?php echo esc_html( mave_m_money( $sd ) ); ?></b><small><?php echo (int) $nd; ?> طلب</small></div>
		<div><span>مبيعات الشهر</span><b><?php echo esc_html( mave_m_money( $sm ) ); ?></b><small><?php echo (int) $nm; ?> طلب</small></div>
		<a href="<?php echo esc_url( mave_manage_url( 'orders', array( 's' => 'shipping' ) ) ); ?>"><span>قيد التوصيل</span><b><?php echo (int) $shipping; ?></b><small>طرد</small></a>
		<a href="<?php echo esc_url( mave_manage_url( 'products', array( 'f' => 'out' ) ) ); ?>"><span>خلصوا</span><b><?php echo count( $out ); ?></b><small>منتج</small></a>
	</div>

	<a class="m-btn is-primary is-block" href="<?php echo esc_url( mave_manage_url( 'product', array( 'new' => 1 ) ) ); ?>"><?php echo mave_mi( 'plus', 20 ); // phpcs:ignore ?> إضافة منتج جديد</a>

	<?php mave_m_free_nudge(); ?>
	<a class="m-card m-nudge" href="<?php echo esc_url( mave_manage_url( 'notify' ) ); ?>" data-push-nudge hidden><?php echo mave_mi( 'bell' ); // phpcs:ignore ?><span><strong>فعّلي إشعارات الطلبات</strong>عشان يوصلك كل طلب على هالجوال</span><?php echo mave_mi( 'next', 18 ); // phpcs:ignore ?></a>

	<h2 class="m-h2">آخر الطلبات <a href="<?php echo esc_url( mave_manage_url( 'orders', array( 's' => 'all' ) ) ); ?>">الكل</a></h2>
	<?php
	$latest = wc_get_orders( array( 'limit' => 5, 'orderby' => 'date', 'order' => 'DESC', 'status' => array_keys( wc_get_order_statuses() ) ) );
	if ( $latest ) {
		echo '<div class="m-list">';
		foreach ( $latest as $o ) {
			mave_m_order_card( $o );
		}
		echo '</div>';
	} else {
		echo '<p class="m-empty">لسا ما في طلبات. أول ما تيجي بتطلع هون.</p>';
	}
}

/* ================= الطلبات ================= */
function mave_m_view_orders() {
	$s     = sanitize_key( $_GET['s'] ?? 'processing' );
	$tabs  = array(
		'processing' => 'جديدة',
		'shipping'   => 'قيد التوصيل',
		'completed'  => 'تم التسليم',
		'all'        => 'الكل',
	);
	$s     = isset( $tabs[ $s ] ) ? $s : 'processing';
	$page  = max( 1, absint( $_GET['p'] ?? 1 ) );
	$per   = 20;
	mave_m_head( 'الطلبات' );
	echo '<div class="m-seg" role="tablist">';
	foreach ( $tabs as $key => $label ) {
		$count = 'all' === $key ? '' : ' <em>' . mave_admin_count( $key ) . '</em>';
		printf( '<a role="tab" href="%s" class="%s">%s%s</a>', esc_url( mave_manage_url( 'orders', array( 's' => $key ) ) ), $key === $s ? 'is-on' : '', esc_html( $label ), $count ); // phpcs:ignore
	}
	echo '</div>';
	$status = 'all' === $s ? array_keys( wc_get_order_statuses() ) : array( 'wc-' . $s );
	$res    = wc_get_orders( array( 'status' => $status, 'limit' => $per, 'paged' => $page, 'paginate' => true, 'orderby' => 'date', 'order' => 'DESC' ) );
	if ( ! $res->orders ) {
		$empty = array(
			'processing' => 'ما في طلبات جديدة. ✓',
			'shipping'   => 'ما في طرود بالطريق.',
			'completed'  => 'لسا ما في طلبات مسلّمة.',
			'all'        => 'لسا ما في طلبات.',
		);
		echo '<p class="m-empty">' . esc_html( $empty[ $s ] ) . '</p>';
		return;
	}
	echo '<div class="m-list">';
	foreach ( $res->orders as $o ) {
		mave_m_order_card( $o );
	}
	echo '</div>';
	if ( $res->max_num_pages > $page ) {
		printf( '<a class="m-btn is-block" href="%s">طلبات أقدم</a>', esc_url( mave_manage_url( 'orders', array( 's' => $s, 'p' => $page + 1 ) ) ) );
	}
}

function mave_m_view_order() {
	$o = wc_get_order( absint( $_GET['id'] ?? 0 ) );
	if ( ! $o || $o instanceof WC_Order_Refund ) {
		mave_m_head( 'الطلب', mave_manage_url( 'orders' ) );
		echo '<p class="m-empty">ما لقيت هاد الطلب.</p>';
		return;
	}
	$status = $o->get_status();
	$phone  = $o->get_billing_phone();
	$area   = mave_order_area( $o );
	$wa     = 'https://wa.me/' . mave_manage_wa_number( $phone ) . '?text=' . rawurlencode( 'مرحبا ' . $o->get_billing_first_name() . '، معك MAVE بخصوص طلبك #' . $o->get_order_number() . ' 🤍' );
	mave_m_head( 'طلب #' . $o->get_order_number(), mave_manage_url( 'orders', array( 's' => in_array( $status, array( 'processing', 'shipping', 'completed' ), true ) ? $status : 'all' ) ), mave_m_status_chip( $status ) );
	?>
	<section class="m-card">
		<p class="m-label">الزبونة</p>
		<h2 class="m-name"><?php echo esc_html( $o->get_billing_first_name() ); ?></h2>
		<p class="m-line" dir="ltr"><?php echo esc_html( $phone ); ?></p>
		<div class="m-two">
			<a class="m-btn" href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $phone ) ); ?>"><?php echo mave_mi( 'phone', 18 ); // phpcs:ignore ?> اتصال</a>
			<a class="m-btn" href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener"><?php echo mave_mi( 'chat', 18 ); // phpcs:ignore ?> واتساب</a>
		</div>
		<p class="m-label">العنوان</p>
		<p class="m-line"><?php echo mave_mi( 'pin', 16 ); // phpcs:ignore ?> <?php echo esc_html( implode( '، ', array_filter( array( $area, $o->get_billing_city(), $o->get_billing_address_1() ) ) ) ); ?></p>
		<?php if ( $o->get_customer_note() ) : ?>
			<p class="m-label">ملاحظة الزبونة</p>
			<p class="m-note"><?php echo esc_html( $o->get_customer_note() ); ?></p>
		<?php endif; ?>
	</section>

	<section class="m-card">
		<p class="m-label">المنتجات</p>
		<ul class="m-items">
			<?php
			foreach ( $o->get_items() as $item ) :
				$p    = $item->get_product();
				$img  = $p ? wp_get_attachment_image_url( $p->get_image_id() ?: ( $p->get_parent_id() ? wc_get_product( $p->get_parent_id() )->get_image_id() : 0 ), 'medium' ) : '';
				$meta = array();
				foreach ( $item->get_formatted_meta_data() as $m ) {
					$meta[] = wp_strip_all_tags( $m->display_value );
				}
				?>
				<li>
					<?php if ( $img ) : ?><img src="<?php echo esc_url( $img ); ?>" alt="" width="56" height="56" loading="lazy"><?php else : ?><span class="m-noimg"></span><?php endif; ?>
					<div><strong><?php echo esc_html( wp_strip_all_tags( $item->get_name() ) ); ?></strong><?php if ( $meta ) : ?><span>اللون: <?php echo esc_html( implode( '، ', $meta ) ); ?></span><?php endif; ?></div>
					<b>× <?php echo (int) $item->get_quantity(); ?><small><?php echo esc_html( mave_m_money( $item->get_total() ) ); ?></small></b>
				</li>
			<?php endforeach; ?>
		</ul>
		<dl class="m-sum">
			<div><dt>المنتجات</dt><dd><?php echo esc_html( mave_m_money( $o->get_subtotal() ) ); ?></dd></div>
			<div><dt><?php echo esc_html( $o->get_shipping_method() ?: 'التوصيل' ); ?></dt><dd><?php echo esc_html( mave_m_money( $o->get_shipping_total() ) ); ?></dd></div>
			<div class="is-total"><dt>المجموع (عند الاستلام)</dt><dd><?php echo esc_html( mave_m_money( $o->get_total() ) ); ?></dd></div>
		</dl>
	</section>

	<section class="m-card m-steps">
		<?php
		$steps = array(
			'processing' => array( array( 'shipping', 'تأكدت وانبعت ← قيد التوصيل', 'truck', 'is-primary' ) ),
			'shipping'   => array( array( 'completed', 'وصل وتم الدفع ← تم التسليم', 'check', 'is-primary' ) ),
			'completed'  => array(),
			'cancelled'  => array( array( 'processing', 'رجّعي الطلب لـ«جديد»', 'orders', '' ) ),
		);
		$own  = $steps[ $status ] ?? array( array( 'processing', 'رجّعي الطلب لـ«جديد»', 'orders', '' ) );
		if ( 'completed' === $status ) {
			echo '<p class="m-done">' . mave_mi( 'check', 18 ) . ' انسلّم الطلب وانحسب بالمبيعات.</p>'; // phpcs:ignore
		}
		foreach ( $own as $st ) :
			?>
			<form method="post"><?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="order_status"><input type="hidden" name="id" value="<?php echo (int) $o->get_id(); ?>"><input type="hidden" name="status" value="<?php echo esc_attr( $st[0] ); ?>">
				<button class="m-btn is-block <?php echo esc_attr( $st[3] ); ?>"><?php echo mave_mi( $st[2], 20 ); // phpcs:ignore ?> <?php echo esc_html( $st[1] ); ?></button>
			</form>
		<?php endforeach; ?>
		<?php if ( in_array( $status, array( 'processing', 'shipping' ), true ) ) : ?>
			<form method="post" data-confirm="أكيد بدك تلغي الطلب؟ القطع بترجع للمخزون."><?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="order_status"><input type="hidden" name="id" value="<?php echo (int) $o->get_id(); ?>"><input type="hidden" name="status" value="cancelled">
				<button class="m-btn is-block is-quiet"><?php echo mave_mi( 'x', 18 ); // phpcs:ignore ?> إلغاء الطلب</button>
			</form>
		<?php endif; ?>
		<?php if ( 'completed' === $status ) : ?>
			<form method="post"><?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="order_status"><input type="hidden" name="id" value="<?php echo (int) $o->get_id(); ?>"><input type="hidden" name="status" value="shipping">
				<button class="m-btn is-block is-quiet">رجّعيه لـ«قيد التوصيل»</button>
			</form>
		<?php endif; ?>
	</section>

	<section class="m-card">
		<p class="m-label">ملاحظات (إلك بس)</p>
		<?php
		foreach ( wc_get_order_notes( array( 'order_id' => $o->get_id(), 'type' => 'internal' ) ) as $n ) {
			if ( ! $n->added_by || 'system' === $n->added_by ) {
				continue;
			}
			echo '<p class="m-note">' . esc_html( wp_strip_all_tags( $n->content ) ) . '<small>' . esc_html( $n->date_created->date_i18n( 'j/n g:i' ) ) . '</small></p>';
		}
		?>
		<form method="post" class="m-form"><?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="order_note"><input type="hidden" name="id" value="<?php echo (int) $o->get_id(); ?>">
			<textarea name="note" rows="2" placeholder="مثلاً: بدها التوصيل بعد الساعة 5"></textarea>
			<button class="m-btn is-block">حفظ الملاحظة</button>
		</form>
	</section>
	<p class="m-meta">انطلب <?php echo esc_html( $o->get_date_created() ? $o->get_date_created()->date_i18n( 'j F Y، g:i a' ) : '' ); ?></p>
	<?php
}

/* ================= المنتجات ================= */
function mave_m_view_products() {
	$q    = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) );
	$cat  = absint( $_GET['cat'] ?? 0 );
	$f    = sanitize_key( $_GET['f'] ?? '' );
	$args = array( 'limit' => -1, 'status' => array( 'publish', 'draft', 'pending', 'private' ), 'orderby' => 'date', 'order' => 'DESC' );
	if ( $q ) {
		$args['s'] = $q;
	}
	if ( $cat ) {
		$term             = get_term( $cat, 'product_cat' );
		$args['category'] = $term && ! is_wp_error( $term ) ? array( $term->slug ) : array();
	}
	if ( 'out' === $f ) {
		$args['stock_status'] = 'outofstock';
	}
	$products = wc_get_products( $args );
	mave_m_head( 'المنتجات', '', '<a class="m-head-btn" href="' . esc_url( mave_manage_url( 'product', array( 'new' => 1 ) ) ) . '">' . mave_mi( 'plus', 18 ) . ' منتج</a>' );
	?>
	<form class="m-search" method="get" action="<?php echo esc_url( mave_manage_url() ); ?>">
		<input type="hidden" name="v" value="products">
		<?php echo mave_mi( 'search', 18 ); // phpcs:ignore ?>
		<input type="search" name="q" value="<?php echo esc_attr( $q ); ?>" placeholder="ابحثي عن منتج" aria-label="بحث">
	</form>
	<div class="m-chips">
		<a href="<?php echo esc_url( mave_manage_url( 'products' ) ); ?>" class="<?php echo ! $cat && ! $f ? 'is-on' : ''; ?>">الكل</a>
		<a href="<?php echo esc_url( mave_manage_url( 'products', array( 'f' => 'out' ) ) ); ?>" class="<?php echo 'out' === $f ? 'is-on' : ''; ?>">خلصوا</a>
		<?php foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) ) as $t ) : ?>
			<a href="<?php echo esc_url( mave_manage_url( 'products', array( 'cat' => $t->term_id ) ) ); ?>" class="<?php echo $cat === $t->term_id ? 'is-on' : ''; ?>"><?php echo esc_html( $t->name ); ?></a>
		<?php endforeach; ?>
	</div>
	<?php
	if ( ! $products ) {
		echo '<p class="m-empty">' . ( $q ? 'ما لقيت منتج بهالاسم.' : 'ما في منتجات هون.' ) . '</p>';
		return;
	}
	echo '<p class="m-count">' . count( $products ) . ' منتج</p><div class="m-list">';
	foreach ( $products as $p ) {
		[ $stock, $cls ] = mave_m_stock_text( $p );
		$img             = wp_get_attachment_image_url( $p->get_image_id(), 'medium' );
		?>
		<a class="m-row m-prod" href="<?php echo esc_url( mave_manage_url( 'product', array( 'id' => $p->get_id() ) ) ); ?>">
			<?php if ( $img ) : ?><img src="<?php echo esc_url( $img ); ?>" alt="" width="60" height="60" loading="lazy"><?php else : ?><span class="m-noimg"><?php echo mave_mi( 'camera', 20 ); // phpcs:ignore ?></span><?php endif; ?>
			<div class="m-row-main">
				<strong><?php echo esc_html( $p->get_name() ); ?></strong>
				<span class="m-stock <?php echo esc_attr( $cls ); ?>"><?php echo esc_html( $stock ); ?></span>
			</div>
			<div class="m-row-side"><b><?php echo wp_kses_post( wp_strip_all_tags( $p->get_price_html() ) ); ?></b></div>
		</a>
		<?php
	}
	echo '</div>';
}

function mave_m_view_product() {
	$new = ! empty( $_GET['new'] );
	$p   = $new ? null : wc_get_product( absint( $_GET['id'] ?? 0 ) );
	if ( ! $new && ( ! $p || $p->is_type( 'variation' ) ) ) {
		mave_m_head( 'منتج', mave_manage_url( 'products' ) );
		echo '<p class="m-empty">ما لقيت هاد المنتج.</p>';
		return;
	}
	$is_var  = $p && $p->is_type( 'variable' );
	$cats    = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
	$cur_cat = $p ? ( $p->get_category_ids()[0] ?? 0 ) : absint( $_GET['cat'] ?? 0 );
	$price   = $p ? ( $is_var ? (string) ( wc_get_product( $p->get_children()[0] ?? 0 ) ? wc_get_product( $p->get_children()[0] )->get_regular_price() : '' ) : $p->get_regular_price() ) : '';
	$sale    = $p ? ( $is_var ? (string) ( wc_get_product( $p->get_children()[0] ?? 0 ) ? wc_get_product( $p->get_children()[0] )->get_sale_price() : '' ) : $p->get_sale_price() ) : '';
	$main    = $p ? wp_get_attachment_image_url( $p->get_image_id(), 'medium_large' ) : '';
	mave_m_head( $new ? 'منتج جديد' : 'تعديل المنتج', mave_manage_url( 'products' ), $p && 'publish' === $p->get_status() ? '<a class="m-head-btn" href="' . esc_url( get_permalink( $p->get_id() ) ) . '" target="_blank" rel="noopener">بالمتجر</a>' : '' );
	?>
	<form method="post" enctype="multipart/form-data" class="m-form m-product-form">
		<?php echo mave_m_nonce(); // phpcs:ignore ?>
		<input type="hidden" name="do" value="product_save">
		<input type="hidden" name="id" value="<?php echo $p ? (int) $p->get_id() : 0; ?>">

		<section class="m-card">
			<p class="m-label">الصورة الرئيسية</p>
			<label class="m-photo">
				<?php if ( $main ) : ?><img src="<?php echo esc_url( $main ); ?>" alt="" data-preview><?php else : ?><img alt="" data-preview hidden><span class="m-photo-empty"><?php echo mave_mi( 'camera', 28 ); // phpcs:ignore ?>اختاري صورة</span><?php endif; ?>
				<input type="file" name="main_photo" accept="image/*" data-preview-input>
				<span class="m-photo-btn"><?php echo mave_mi( 'camera', 16 ); // phpcs:ignore ?> <?php echo $main ? 'تغيير الصورة' : 'إضافة صورة'; ?></span>
			</label>
			<p class="m-hint">الصورة بتطلع كاملة زي ما هي، بدون قص. وإذا خلفيتها بيضا بتصير لحالها على خلفية MAVE.</p>

			<p class="m-label">صور إضافية</p>
			<div class="m-gallery">
				<?php
				foreach ( $p ? $p->get_gallery_image_ids() : array() as $gid ) :
					$g = wp_get_attachment_image_url( $gid, 'medium' );
					if ( ! $g ) {
						continue;
					}
					?>
					<label class="m-g"><img src="<?php echo esc_url( $g ); ?>" alt=""><input type="checkbox" name="gallery_remove[]" value="<?php echo (int) $gid; ?>"><span class="m-g-x" title="شيليها"><?php echo mave_mi( 'x', 14 ); // phpcs:ignore ?></span></label>
				<?php endforeach; ?>
				<label class="m-g m-g-add"><?php echo mave_mi( 'plus', 22 ); // phpcs:ignore ?><input type="file" name="gallery[]" accept="image/*" multiple data-count-input><span data-count></span></label>
			</div>
		</section>

		<section class="m-card">
			<label class="m-field"><span>اسم المنتج</span><input type="text" name="name" required value="<?php echo esc_attr( $p ? $p->get_name() : '' ); ?>" placeholder="مثلاً: شنطة كتف جلد"></label>
			<div class="m-two">
				<label class="m-field"><span>السعر (₪)</span><input type="text" name="price" inputmode="decimal" value="<?php echo esc_attr( $price ); ?>" placeholder="0"></label>
				<label class="m-field"><span>سعر التخفيض</span><input type="text" name="sale" inputmode="decimal" value="<?php echo esc_attr( $sale ); ?>" placeholder="اختياري"></label>
			</div>
			<label class="m-field"><span>القسم</span>
				<select name="cat">
					<?php foreach ( $cats as $t ) : ?>
						<option value="<?php echo (int) $t->term_id; ?>" <?php selected( $cur_cat, $t->term_id ); ?>><?php echo esc_html( $t->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label class="m-field" data-simple-only<?php echo $is_var ? ' hidden' : ''; ?>><span>الكمية بالمخزون</span><input type="number" name="qty" min="0" inputmode="numeric" value="<?php echo $p && ! $is_var ? (int) $p->get_stock_quantity() : 1; ?>"></label>
			<label class="m-switch"><input type="checkbox" name="visible" value="1" <?php checked( ! $p || 'publish' === $p->get_status() ); ?>><span></span> ظاهر بالمتجر</label>
		</section>

		<section class="m-card">
			<p class="m-label">الألوان <small>(إذا المنتج إله أكتر من لون)</small></p>
			<div class="m-colours" data-colours>
				<?php
				if ( $is_var ) :
					$key = 'attribute_' . sanitize_title( MAVE_COLOUR );
					foreach ( $p->get_children() as $vid ) :
						$v = wc_get_product( $vid );
						if ( ! $v ) {
							continue;
						}
						$vimg  = wp_get_attachment_image_url( $v->get_image_id(), 'medium' );
						$vname = $v->get_attributes()[ sanitize_title( MAVE_COLOUR ) ] ?? '';
						$own   = $v->get_regular_price() !== $price ? $v->get_regular_price() : '';
						?>
						<div class="m-colour">
							<label class="m-colour-img"><?php if ( $vimg ) : ?><img src="<?php echo esc_url( $vimg ); ?>" alt="" data-preview><?php else : ?><img alt="" data-preview hidden><?php echo mave_mi( 'camera', 18 ); // phpcs:ignore ?><?php endif; ?><input type="file" name="colour_photo[<?php echo (int) $vid; ?>]" accept="image/*" data-preview-input></label>
							<div class="m-colour-fields">
								<input type="text" name="colours[<?php echo (int) $vid; ?>][name]" value="<?php echo esc_attr( $vname ); ?>" placeholder="اسم اللون" aria-label="اسم اللون">
								<div class="m-two">
									<label><span>الكمية</span><input type="number" min="0" inputmode="numeric" name="colours[<?php echo (int) $vid; ?>][qty]" value="<?php echo (int) $v->get_stock_quantity(); ?>"></label>
									<label><span>سعر مختلف؟</span><input type="text" inputmode="decimal" name="colours[<?php echo (int) $vid; ?>][price]" value="<?php echo esc_attr( $own ); ?>" placeholder="نفس السعر"></label>
								</div>
							</div>
							<label class="m-colour-del" title="احذفي اللون"><input type="checkbox" name="colours[<?php echo (int) $vid; ?>][remove]" value="1"><?php echo mave_mi( 'trash', 18 ); // phpcs:ignore ?></label>
						</div>
						<?php
					endforeach;
				endif;
				?>
			</div>
			<template data-colour-template>
				<div class="m-colour is-new">
					<label class="m-colour-img"><img alt="" data-preview hidden><?php echo mave_mi( 'camera', 18 ); // phpcs:ignore ?><input type="file" name="new_colour_photo[__i__]" accept="image/*" data-preview-input></label>
					<div class="m-colour-fields">
						<input type="text" name="new_colours[__i__][name]" placeholder="اسم اللون" aria-label="اسم اللون">
						<div class="m-two">
							<label><span>الكمية</span><input type="number" min="0" inputmode="numeric" name="new_colours[__i__][qty]" value="1"></label>
							<label><span>سعر مختلف؟</span><input type="text" inputmode="decimal" name="new_colours[__i__][price]" placeholder="نفس السعر"></label>
						</div>
					</div>
					<button type="button" class="m-colour-del" data-remove-new title="شيلي"><?php echo mave_mi( 'x', 18 ); // phpcs:ignore ?></button>
				</div>
			</template>
			<button type="button" class="m-btn is-block is-dashed" data-add-colour><?php echo mave_mi( 'plus', 18 ); // phpcs:ignore ?> إضافة لون</button>
		</section>

		<section class="m-card">
			<label class="m-field"><span>وصف قصير <small>(بيطلع جنب السعر)</small></span><textarea name="short" rows="2"><?php echo esc_textarea( $p ? wp_strip_all_tags( $p->get_short_description() ) : '' ); ?></textarea></label>
			<label class="m-field"><span>التفاصيل <small>(المقاس، الخامة، Copy One…)</small></span><textarea name="desc" rows="4"><?php echo esc_textarea( $p ? wp_strip_all_tags( $p->get_description() ) : '' ); ?></textarea></label>
		</section>

		<div class="m-savebar"><button class="m-btn is-primary is-block" data-saving="عم يحفظ…">حفظ المنتج</button></div>
	</form>

	<?php if ( $p ) : ?>
		<form method="post" class="m-danger" data-confirm="أكيد بدك تحذفي المنتج؟ بيضل بسلة المهملات 30 يوم.">
			<?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="product_trash"><input type="hidden" name="id" value="<?php echo (int) $p->get_id(); ?>">
			<button class="m-btn is-block is-quiet"><?php echo mave_mi( 'trash', 18 ); // phpcs:ignore ?> حذف المنتج</button>
		</form>
	<?php endif; ?>
	<?php
}

/* ================= الأقسام ================= */
function mave_m_view_cats() {
	mave_m_head( 'الأقسام', '', '<a class="m-head-btn" href="' . esc_url( mave_manage_url( 'cat', array( 'new' => 1 ) ) ) . '">' . mave_mi( 'plus', 18 ) . ' قسم</a>' );
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
	echo '<div class="m-cats">';
	foreach ( $terms as $t ) {
		printf(
			'<a class="m-cat" href="%s"><img src="%s" alt="" loading="lazy"><strong>%s</strong><span>%d منتج</span></a>',
			esc_url( mave_manage_url( 'cat', array( 'id' => $t->term_id ) ) ),
			esc_url( mave_category_image( $t ) ),
			esc_html( $t->name ),
			(int) $t->count
		);
	}
	echo '</div>';
}

function mave_m_view_cat() {
	$new = ! empty( $_GET['new'] );
	$t   = $new ? null : get_term( absint( $_GET['id'] ?? 0 ), 'product_cat' );
	if ( ! $new && ( ! $t || is_wp_error( $t ) ) ) {
		mave_m_head( 'قسم', mave_manage_url( 'cats' ) );
		echo '<p class="m-empty">ما لقيت هاد القسم.</p>';
		return;
	}
	mave_m_head( $new ? 'قسم جديد' : 'تعديل القسم', mave_manage_url( 'cats' ) );
	?>
	<form method="post" enctype="multipart/form-data" class="m-form">
		<?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="cat_save"><input type="hidden" name="id" value="<?php echo $t ? (int) $t->term_id : 0; ?>">
		<section class="m-card">
			<label class="m-photo">
				<?php if ( $t ) : ?><img src="<?php echo esc_url( mave_category_image( $t ) ); ?>" alt="" data-preview><?php else : ?><img alt="" data-preview hidden><span class="m-photo-empty"><?php echo mave_mi( 'camera', 28 ); // phpcs:ignore ?>صورة القسم</span><?php endif; ?>
				<input type="file" name="photo" accept="image/*" data-preview-input>
				<span class="m-photo-btn"><?php echo mave_mi( 'camera', 16 ); // phpcs:ignore ?> <?php echo $t ? 'تغيير الصورة' : 'إضافة صورة'; ?></span>
			</label>
			<p class="m-hint m-intro"><strong>الصورة لازم تكون مربعة</strong> (الطول = العرض)، عشان ما ينقص منها إشي.</p>
			<label class="m-field"><span>اسم القسم</span><input type="text" name="name" required value="<?php echo esc_attr( $t ? $t->name : '' ); ?>"></label>
		</section>
		<div class="m-savebar"><button class="m-btn is-primary is-block" data-saving="عم يحفظ…">حفظ القسم</button></div>
	</form>
	<?php if ( $t ) : ?>
		<a class="m-btn is-block" href="<?php echo esc_url( mave_manage_url( 'products', array( 'cat' => $t->term_id ) ) ); ?>">منتجات هاد القسم (<?php echo (int) $t->count; ?>)</a>
		<form method="post" class="m-danger" data-confirm="أكيد بدك تحذفي القسم؟ المنتجات اللي فيه ما بتنحذف.">
			<?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="cat_delete"><input type="hidden" name="id" value="<?php echo (int) $t->term_id; ?>">
			<button class="m-btn is-block is-quiet"><?php echo mave_mi( 'trash', 18 ); // phpcs:ignore ?> حذف القسم</button>
		</form>
	<?php endif; ?>
	<?php
}

/* ================= الصفحة الرئيسية والكتابات ================= */
function mave_m_view_site() {
	mave_m_head( 'الصفحة الرئيسية والكتابات', mave_manage_url( 'more' ) );
	$saved = mave_site_saved();
	$open  = sanitize_key( $_GET['open'] ?? 'hero' );
	$cats  = mave_categories();
	?>
	<p class="m-hint m-intro">افتحي القسم اللي بدك تغيّريه، عدّلي واضغطي حفظ. الخانة اللي بتفضّيها بترجع للكتابة الأصلية.</p>
	<form method="post" enctype="multipart/form-data" class="m-form">
		<?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="site_save"><input type="hidden" name="open" value="<?php echo esc_attr( $open ); ?>" data-open-field>
		<?php foreach ( mave_site_fields() as $gkey => $group ) : ?>
			<details class="m-card m-fold" data-group="<?php echo esc_attr( $gkey ); ?>" <?php echo $gkey === $open ? 'open' : ''; ?>>
				<summary><?php echo esc_html( $group[0] ); ?><?php echo mave_mi( 'next', 18 ); // phpcs:ignore ?></summary>
				<?php foreach ( $group[1] as $key => $f ) : ?>
					<?php if ( 'img' === $f[0] ) : ?>
						<div class="m-field"><span><?php echo esc_html( $f[1] ); ?></span>
							<label class="m-photo is-wide">
								<img src="<?php echo esc_url( mave_site_img( $key ) ); ?>" alt="" data-preview>
								<input type="file" name="site_img_<?php echo esc_attr( $key ); ?>" accept="image/*" data-preview-input>
								<span class="m-photo-btn"><?php echo mave_mi( 'camera', 16 ); // phpcs:ignore ?> تغيير الصورة</span>
							</label>
							<?php if ( ! empty( $saved[ $key ] ) ) : ?>
								<label class="m-check"><input type="checkbox" name="site_reset[<?php echo esc_attr( $key ); ?>]" value="1"> رجّعي الصورة الأصلية</label>
							<?php endif; ?>
						</div>
					<?php elseif ( 'cat' === $f[0] ) : ?>
						<label class="m-field"><span><?php echo esc_html( $f[1] ); ?></span>
							<select name="site[<?php echo esc_attr( $key ); ?>]">
								<?php foreach ( $cats as $c ) : ?>
									<option value="<?php echo esc_attr( $c->slug ); ?>" <?php selected( mave_t( $key ), $c->slug ); ?>><?php echo esc_html( $c->name ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					<?php elseif ( 'area' === $f[0] ) : ?>
						<label class="m-field"><span><?php echo esc_html( $f[1] ); ?></span><textarea name="site[<?php echo esc_attr( $key ); ?>]" rows="3" placeholder="<?php echo esc_attr( $f[2] ); ?>"><?php echo esc_textarea( mave_t( $key ) ); ?></textarea></label>
					<?php else : ?>
						<label class="m-field"><span><?php echo esc_html( $f[1] ); ?></span><input type="text" name="site[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( mave_t( $key ) ); ?>" placeholder="<?php echo esc_attr( $f[2] ); ?>" <?php echo 'whatsapp' === $key ? 'inputmode="tel" dir="ltr"' : ( 'instagram' === $key ? 'dir="ltr"' : '' ); ?>></label>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php if ( 'new' === $gkey || 'best' === $gkey ) : ?><a class="m-btn is-block" href="<?php echo esc_url( mave_manage_url( 'picks', array( 'which' => $gkey ) ) ); ?>"><?php echo mave_mi( 'heart', 18 ); // phpcs:ignore ?> اختيار المنتجات</a><?php endif; ?>
				<?php if ( 'hero' === $gkey ) : ?><p class="m-hint">أحسن صورة طولية، والقطع على خلفية فاتحة.</p><?php endif; ?>
			</details>
		<?php endforeach; ?>
		<div class="m-savebar"><button class="m-btn is-primary is-block" data-saving="عم يحفظ…">حفظ</button></div>
	</form>
	<a class="m-btn is-block" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php echo mave_mi( 'store', 18 ); // phpcs:ignore ?> شوفي الصفحة الرئيسية</a>
	<?php
}

/* ================= صفحات المتجر ================= */
function mave_m_view_pages() {
	mave_m_head( 'صفحات المتجر', mave_manage_url( 'more' ) );
	echo '<div class="m-list">';
	foreach ( mave_editable_pages() as $p ) {
		$text = wp_trim_words( preg_replace( '/^\s*(##|-)\s*/m', '', wp_strip_all_tags( mave_page_to_text( $p->post_content ) ) ), 9, '…' );
		printf( '<a class="m-row m-link" href="%s">%s<div class="m-row-main"><strong>%s</strong><span>%s</span></div>%s</a>', esc_url( mave_manage_url( 'page', array( 'id' => $p->ID ) ) ), mave_mi( 'page' ), esc_html( $p->post_title ), esc_html( $text ?: 'فاضية' ), mave_mi( 'next', 18 ) ); // phpcs:ignore
	}
	echo '</div>';
	$skip    = array_filter( array_map( 'wc_get_page_id', array( 'cart', 'checkout', 'myaccount', 'shop' ) ) );
	$deleted = get_posts( array( 'post_type' => 'page', 'post_status' => 'trash', 'numberposts' => 20, 'exclude' => $skip ) );
	$deleted = array_filter( $deleted, function ( $p ) { return 0 !== strpos( $p->post_name, 'sample-page' ); } ); // WordPress's own example
	if ( $deleted ) {
		echo '<h2 class="m-h2">صفحات محذوفة</h2><div class="m-list">';
		foreach ( $deleted as $p ) {
			printf( '<form method="post" class="m-row">%s<input type="hidden" name="do" value="page_restore"><input type="hidden" name="id" value="%d"><div class="m-row-main"><strong>%s</strong></div><button class="m-head-btn is-quiet">رجّعيها</button></form>', mave_m_nonce(), (int) $p->ID, esc_html( $p->post_title ) ); // phpcs:ignore
		}
		echo '</div>';
	}
}

function mave_m_view_page() {
	$p = get_post( absint( $_GET['id'] ?? 0 ) );
	if ( ! $p || 'page' !== $p->post_type ) {
		mave_m_head( 'صفحة', mave_manage_url( 'pages' ) );
		echo '<p class="m-empty">ما لقيت هاي الصفحة.</p>';
		return;
	}
	$view = '<a class="m-head-btn is-quiet" href="' . esc_url( get_permalink( $p ) ) . '" target="_blank" rel="noopener">عرض</a>';
	mave_m_head( $p->post_title, mave_manage_url( 'pages' ), $view );
	?>
	<form method="post" class="m-form">
		<?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="page_save"><input type="hidden" name="id" value="<?php echo (int) $p->ID; ?>">
		<section class="m-card">
			<label class="m-field"><span>عنوان الصفحة</span><input type="text" name="title" required value="<?php echo esc_attr( $p->post_title ); ?>"></label>
			<label class="m-field"><span>الكتابة</span><textarea name="body" rows="16" class="m-pagetext"><?php echo esc_textarea( mave_page_to_text( $p->post_content ) ); ?></textarea></label>
			<div class="m-hint m-howto">
				<p><strong>## </strong>بأول السطر = عنوان صغير</p>
				<p><strong>- </strong>بأول السطر = نقطة بقائمة</p>
				<p>سطر فاضي = فقرة جديدة</p>
				<p><strong dir="rtl">[أسعار_التوصيل]</strong> لحالها بسطر = أسعار التوصيل الحالية، بتتحدّث لحالها لما تغيّري السعر</p>
				<p>رابط: الكلمة وبعدها الرابط بين قوسين، مثلاً <span dir="ltr">واتساب (https://wa.me/972…)</span></p>
			</div>
		</section>
		<div class="m-savebar"><button class="m-btn is-primary is-block" data-saving="عم يحفظ…">حفظ الصفحة</button></div>
	</form>
	<form method="post" class="m-danger" data-confirm="أكيد بدك تحذفي هاي الصفحة؟ بتقدري ترجّعيها خلال 30 يوم.">
		<?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="page_trash"><input type="hidden" name="id" value="<?php echo (int) $p->ID; ?>">
		<button class="m-btn is-block is-quiet"><?php echo mave_mi( 'trash', 18 ); // phpcs:ignore ?> حذف الصفحة</button>
	</form>
	<?php
}

/* ================= المزيد ================= */
function mave_m_view_more() {
	mave_m_head( 'المزيد' );
	$links = array(
		array( 'truck', 'التوصيل وأسعاره', 'الضفة، القدس، الداخل: السعر وتشغيل وإطفاء', mave_manage_url( 'delivery' ) ),
		array( 'bell', 'إشعارات الطلبات', 'إشعار على جوالك مع كل طلب، ومن مين', mave_manage_url( 'notify' ) ),
		array( 'heart', 'منتجات الواجهة', 'اختاري شو يطلع بـ«الأكثر حبّاً» و«وصل حديثاً»', mave_manage_url( 'picks' ) ),
		array( 'home', 'الصفحة الرئيسية والكتابات', 'صور وكتابات الواجهة، أسفل الموقع، رقم الواتساب', mave_manage_url( 'site' ) ),
		array( 'page', 'صفحات المتجر', 'من نحن، سياسة الإرجاع، الأسئلة، تواصل معنا', mave_manage_url( 'pages' ) ),
		array( 'user', 'حسابي وكلمة السر', 'اسمك، إيميلك وتغيير كلمة السر', mave_manage_url( 'account' ) ),
		array( 'mail', 'إيميل المتجر', 'عشان «نسيت كلمة السر» توصلك', mave_manage_url( 'mail' ) ),
		array( 'calendar', 'الاستضافة المجانية والنسخ', 'شروطها، تذكير بالزيارة، ونسخة احتياطية', mave_manage_url( 'free' ) ),
		array( 'server', 'ترقية الاستضافة', 'إذا المساحة المجانية ما عادت تكفّي', mave_manage_url( 'hosting' ) ),
		array( 'lock', 'كلمات سر الاستضافة', 'محفوظين ومقفولين بكلمة سر المتجر', mave_manage_url( 'vault' ) ),
	);
	if ( mave_demo_state() || ! get_option( 'mave_demo_done' ) ) {
		$links[] = array( 'camera', 'بيانات للتصوير', 'منتجات وطلبات وهمية للفيديو، وبتنحذف بضغطة', mave_manage_url( 'demo' ) );
	}
	echo '<div class="m-list">';
	foreach ( $links as $l ) {
		printf( '<a class="m-row m-link" href="%s">%s<div class="m-row-main"><strong>%s</strong><span>%s</span></div>%s</a>', esc_url( $l[3] ), mave_mi( $l[0] ), esc_html( $l[1] ), esc_html( $l[2] ), mave_mi( 'next', 18 ) ); // phpcs:ignore
	}
	echo '</div>';
	?>
	<div class="m-card m-install">
		<p class="m-label">افتحيها زي التطبيق</p>
		<p>من متصفح الجوال: <strong>مشاركة</strong> (آيفون) أو <strong>⋮</strong> (أندرويد) ← <strong>إضافة إلى الشاشة الرئيسية</strong>. بتصير أيقونة MAVE على الجوال وبتفتح هاي اللوحة دغري.</p>
	</div>
	<a class="m-btn is-block is-quiet" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php echo mave_mi( 'logout', 18 ); // phpcs:ignore ?> تسجيل الخروج</a>
	<?php
}

function mave_m_view_delivery() {
	mave_m_head( 'التوصيل وأسعاره', mave_manage_url( 'more' ) );
	$methods = mave_manage_delivery_methods();
	?>
	<form method="post" class="m-form">
		<?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="delivery_save">
		<section class="m-card">
			<p class="m-hint">المنطقة المطفية ما بتطلع للزبونة بصفحة الطلب.</p>
			<?php foreach ( $methods as $iid => $m ) : ?>
				<div class="m-deliv">
					<label class="m-switch"><input type="checkbox" name="delivery[<?php echo (int) $iid; ?>][on]" value="1" <?php checked( $m->is_enabled() ); ?>><span></span> <strong><?php echo esc_html( $m->get_title() ); ?></strong></label>
					<label class="m-price"><input type="text" inputmode="decimal" name="delivery[<?php echo (int) $iid; ?>][cost]" value="<?php echo esc_attr( $m->get_option( 'cost' ) ); ?>" aria-label="سعر <?php echo esc_attr( $m->get_title() ); ?>"> ₪</label>
				</div>
			<?php endforeach; ?>
		</section>
		<div class="m-savebar"><button class="m-btn is-primary is-block" data-saving="عم يحفظ…">حفظ</button></div>
	</form>
	<?php
}

function mave_m_view_account() {
	$u = wp_get_current_user();
	mave_m_head( 'حسابي', mave_manage_url( 'more' ) );
	$placeholder = str_ends_with( $u->user_email, '.invalid' );
	?>
	<form method="post" class="m-form" autocomplete="on">
		<?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="account_save">
		<input type="text" name="username" value="<?php echo esc_attr( $u->user_login ); ?>" autocomplete="username" hidden>
		<section class="m-card">
			<p class="m-label">اسم الدخول: <strong dir="ltr"><?php echo esc_html( $u->user_login ); ?></strong></p>
			<label class="m-field"><span>اسمك</span><input type="text" name="display_name" value="<?php echo esc_attr( $u->display_name ); ?>" autocomplete="name"></label>
			<label class="m-field"><span>الإيميل</span><input type="email" name="email" dir="ltr" value="<?php echo esc_attr( $placeholder ? '' : $u->user_email ); ?>" placeholder="<?php echo $placeholder ? 'اكتبي إيميلك' : ''; ?>" autocomplete="email"></label>
			<p class="m-hint">عليه بوصلك رابط استرجاع كلمة السر إذا نسيتيها<?php echo mave_mail_ready() ? '.' : ' (<a href="' . esc_url( mave_manage_url( 'mail' ) ) . '"><strong>اربطي إيميل المتجر</strong></a> أول عشان يوصل).'; // phpcs:ignore ?></p>
		</section>
		<section class="m-card">
			<p class="m-label">تغيير كلمة السر <small>(اختياري)</small></p>
			<label class="m-field"><span>كلمة سر جديدة</span><input type="password" name="pass1" minlength="8" autocomplete="new-password"></label>
			<label class="m-field"><span>اكتبيها مرة تانية</span><input type="password" name="pass2" minlength="8" autocomplete="new-password"></label>
			<p class="m-hint">8 أحرف أو أكتر.</p>
		</section>
		<section class="m-card">
			<label class="m-field"><span>كلمة السر الحالية</span><input type="password" name="current" autocomplete="current-password"></label>
			<p class="m-hint">لازم لتغيير الإيميل أو كلمة السر، للأمان.</p>
		</section>
		<div class="m-savebar"><button class="m-btn is-primary is-block" data-saving="عم يحفظ…">حفظ</button></div>
	</form>
	<?php
}

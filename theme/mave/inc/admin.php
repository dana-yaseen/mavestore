<?php
/**
 * A tidy dashboard for the store owner: a MAVE home with shortcuts to the daily tasks,
 * the MAVE logo on the login page, and the parts the store doesn't use (blog posts,
 * comments, WordPress news) out of the way. Nothing is locked: every setting is still in the menu.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Login page ---------- */
add_action( 'login_enqueue_scripts', function () {
	?>
	<style>
		body.login { background: #F8F5F0; font-family: Tajawal, "Segoe UI", sans-serif; }
		#login h1 a { background-image: url(<?php echo esc_url( mave_logo_url() ); ?>); background-size: contain; width: 220px; height: 136px; }
		.login form { border: 1px solid #e6ddd2; box-shadow: none; border-radius: 0; }
		.wp-core-ui .button-primary { background: #594638; border-color: #594638; border-radius: 0; }
		.wp-core-ui .button-primary:hover { background: #46362a; border-color: #46362a; }
		.login #nav a, .login #backtoblog a { color: #594638; }
	</style>
	<?php
} );
add_filter( 'login_headerurl', fn() => home_url( '/' ) );
add_filter( 'login_headertext', fn() => 'MAVE' );

/* ---------- Dashboard: MAVE home ---------- */
add_action( 'wp_dashboard_setup', function () {
	// clutter the store doesn't need
	foreach ( array(
		array( 'dashboard_primary', 'side' ),         // WordPress news
		array( 'dashboard_quick_press', 'side' ),     // quick draft (blog)
		array( 'dashboard_activity', 'normal' ),
		array( 'dashboard_site_health', 'normal' ),
		array( 'dashboard_right_now', 'normal' ),
		array( 'wc_admin_dashboard_setup', 'normal' ),
		array( 'woocommerce_dashboard_recent_reviews', 'normal' ),
	) as $w ) {
		remove_meta_box( $w[0], 'dashboard', $w[1] );
	}
	wp_add_dashboard_widget( 'mave_home', 'MAVE — لوحة المتجر', 'mave_admin_home' );
	wp_add_dashboard_widget( 'mave_help', 'كيف بعمل…؟', 'mave_admin_help', null, null, 'side' );
} );
remove_action( 'welcome_panel', 'wp_welcome_panel' );

function mave_admin_count( $status ) {
	return function_exists( 'wc_orders_count' ) ? (int) wc_orders_count( $status ) : 0;
}

function mave_admin_home() {
	$new       = mave_admin_count( 'processing' );
	$low_stock = function_exists( 'wc_get_products' ) ? count( wc_get_products( array( 'limit' => -1, 'return' => 'ids', 'stock_status' => 'outofstock' ) ) ) : 0;
	$tiles     = array(
		array( 'طلبات جديدة', $new ? "$new طلب بستنى" : 'ما في طلبات جديدة', admin_url( 'admin.php?page=wc-orders&status=wc-processing' ), $new ? 'is-alert' : '' ),
		array( 'إضافة منتج', 'منتج جديد مع صوره', admin_url( 'post-new.php?post_type=product' ), '' ),
		array( 'كل المنتجات', 'الأسعار والكميات والألوان', admin_url( 'edit.php?post_type=product' ), '' ),
		array( 'نفد من المخزون', $low_stock ? "$low_stock منتج" : 'كله متوفر', admin_url( 'edit.php?post_type=product&stock_status=outofstock' ), $low_stock ? 'is-alert' : '' ),
		array( 'الأقسام', 'أسماء الأقسام وصورها', admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' ), '' ),
		array( 'أسعار التوصيل', 'الضفة، القدس، الداخل: تشغيل وإطفاء', admin_url( 'admin.php?page=wc-settings&tab=shipping' ), '' ),
		array( 'كل الطلبات', 'تغيير حالة الطلب', admin_url( 'admin.php?page=wc-orders' ), '' ),
		array( 'صفحات المتجر', 'من نحن، السياسات، الأسئلة', admin_url( 'edit.php?post_type=page' ), '' ),
		array( 'الزبائن', 'حسابات الزبائن', admin_url( 'users.php?role=customer' ), '' ),
		array( 'إشعارات الطلبات', mave_notify_settings()['enabled'] ? 'شغّالة على الواتساب' : 'مطفية: شغّليها من هون', admin_url( 'admin.php?page=mave-notify' ), mave_notify_settings()['enabled'] ? '' : 'is-alert' ),
	);
	echo '<div class="mave-tiles">';
	foreach ( $tiles as $t ) {
		printf( '<a class="mave-tile %s" href="%s"><strong>%s</strong><span>%s</span></a>', esc_attr( $t[3] ), esc_url( $t[2] ), esc_html( $t[0] ), esc_html( $t[1] ) );
	}
	echo '</div>';
	printf( '<p class="mave-view"><a class="button button-primary" href="%s" target="_blank">عرض المتجر ↗</a></p>', esc_url( home_url( '/' ) ) );
}

function mave_admin_help() {
	?>
	<ul class="mave-help">
		<li><strong>منتج جديد:</strong> المنتجات ← إضافة منتج. الاسم، السعر، القسم، و«صورة المنتج». إذا إله ألوان: «بيانات المنتج» ← «منتج متغير» ← خصائص «اللون» ← التنويعات.</li>
		<li><strong>الصور:</strong> صورة على خلفية بيضا بتصير لحالها على خلفية MAVE. بدك ياها زي ما هي؟ حطي <code>-raw</code> باسم الملف.</li>
		<li><strong>طلب جديد:</strong> اتصلي بالزبون وأكّدي، جهّزي وابعتي، وبعد ما يدفع غيّري الحالة لـ«مكتمل».</li>
		<li><strong>إخفاء منتج مؤقتاً:</strong> بالمنتج غيّري «الحالة» لمسودة، أو خلّي الكمية 0.</li>
		<li><strong>تخفيض:</strong> بالمنتج عبّي «سعر التخفيض». بتطلع كلمة «تخفيض» على الصورة لحالها.</li>
	</ul>
	<?php
}

add_action( 'admin_head-index.php', function () {
	?>
	<style>
		.mave-tiles { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 10px; }
		.mave-tile { display: flex; flex-direction: column; gap: 4px; padding: 16px; border: 1px solid #e6ddd2; background: #F8F5F0; color: #594638; text-decoration: none; transition: border-color .2s, background .2s; }
		.mave-tile:hover { border-color: #594638; background: #fff; color: #594638; }
		.mave-tile strong { font-size: 15px; }
		.mave-tile span { font-size: 12px; color: #8a7a6c; }
		.mave-tile.is-alert { border-color: #b08d63; background: #fff7ec; }
		.mave-view { margin: 14px 0 0; }
		.mave-help li { margin-bottom: 10px; line-height: 1.7; }
		.mave-help code { background: #F8F5F0; }
	</style>
	<?php
} );

/* ---------- Menu: hide what the store doesn't use ---------- */
add_action( 'admin_menu', function () {
	remove_menu_page( 'edit.php' );          // blog posts
	remove_menu_page( 'edit-comments.php' ); // comments
}, 999 );
add_action( 'admin_bar_menu', function ( $bar ) {
	$bar->remove_node( 'comments' );
	$bar->remove_node( 'new-post' );
	$bar->remove_node( 'wp-logo' );
}, 999 );
// no comments anywhere on the site
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );

// Footer text in the dashboard
add_filter( 'admin_footer_text', fn() => 'MAVE — حقائب وجمال' );

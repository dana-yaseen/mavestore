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
		.login .button.button-primary { min-height: 44px; padding: 0 22px; background: #594638 !important; border-color: #594638 !important; color: #F8F5F0 !important; box-shadow: none; }
		.login .button.button-primary:hover { background: #46362a !important; }
		.login input[type=text]:focus, .login input[type=password]:focus { border-color: #594638; box-shadow: 0 0 0 1px #594638; }
		.login .button.wp-hide-pw .dashicons, .login .privacy-policy-page-link a, .login #language-switcher label { color: #594638; }
		.login form .input { font-size: 18px; }
	</style>
	<?php
} );
add_filter( 'login_headerurl', fn() => home_url( '/' ) );
add_filter( 'login_headertext', fn() => 'MAVE' );

/* ---------- Menu: six clear sections on top, everything else under "متقدم" ----------
 * Like the admin of the store we built before: الرئيسية، الطلبات، المنتجات، الأقسام، الزبائن، الإعدادات.
 * Nothing is locked: the full WordPress / WooCommerce menus stay below the "متقدم" line.
 */
const MAVE_ORDERS_SLUG    = 'admin.php?page=wc-orders';
const MAVE_CATS_SLUG      = 'edit-tags.php?taxonomy=product_cat&post_type=product';
const MAVE_CUSTOMERS_SLUG = 'admin.php?page=wc-admin&path=/customers';

function mave_admin_count( $status ) {
	return function_exists( 'wc_orders_count' ) ? (int) wc_orders_count( $status ) : 0;
}

add_action( 'admin_menu', function () {
	global $menu, $submenu;
	$new   = mave_admin_count( 'processing' );
	$badge = $new ? ' <span class="awaiting-mod count-' . $new . '"><span class="pending-count">' . $new . '</span></span>' : '';
	// a menu slug with no page callback is used as a plain link
	add_menu_page( 'الطلبات', 'الطلبات' . $badge, 'edit_shop_orders', MAVE_ORDERS_SLUG, '', 'dashicons-cart', 3 );
	add_menu_page( 'الأقسام', 'الأقسام', 'manage_product_terms', MAVE_CATS_SLUG, '', 'dashicons-category', 5 );
	add_menu_page( 'الزبائن', 'الزبائن', 'view_woocommerce_reports', MAVE_CUSTOMERS_SLUG, '', 'dashicons-groups', 6 );
	add_menu_page( 'إعدادات المتجر', 'الإعدادات', 'manage_woocommerce', 'mave-settings', 'mave_settings_page', 'dashicons-admin-generic', 7 );

	remove_menu_page( 'edit.php' );          // blog posts
	remove_menu_page( 'edit-comments.php' ); // comments
	remove_menu_page( 'woocommerce-marketing' );
	remove_menu_page( 'wc-admin&path=/analytics/overview' ); // still under WooCommerce ← التقارير
	foreach ( (array) $menu as $k => $item ) {
		if ( isset( $item[2] ) && false !== strpos( $item[2], 'PAYMENTS_MENU_ITEM' ) ) {
			unset( $menu[ $k ] ); // payments: in الإعدادات ← طريقة الدفع
		}
		if ( isset( $item[2] ) && 'index.php' === $item[2] ) {
			$menu[ $k ][0] = 'الرئيسية';
		}
		if ( isset( $item[2] ) && 'edit.php?post_type=product' === $item[2] ) {
			$menu[ $k ][0] = 'المنتجات';
		}
		if ( isset( $item[2] ) && 'options-general.php' === $item[2] ) {
			$menu[ $k ][0] = 'إعدادات ووردبريس'; // so it isn't confused with the store's الإعدادات
		}
		if ( isset( $item[2] ) && 'upload.php' === $item[2] ) {
			$menu[ $k ][0] = 'الصور والملفات';
		}
	}
	// Products submenu: only what she uses (brands, tags, reviews out; colours are set per product)
	foreach ( array( 'edit-tags.php?taxonomy=product_brand&amp;post_type=product', 'edit-tags.php?taxonomy=product_brand&post_type=product', 'edit-tags.php?taxonomy=product_tag&amp;post_type=product', 'edit-tags.php?taxonomy=product_tag&post_type=product', 'product-reviews', 'product_attributes' ) as $sub ) {
		remove_submenu_page( 'edit.php?post_type=product', $sub );
	}
	unset( $submenu['index.php'] ); // الرئيسية is one page (updates stay in the top bar)
	// the "متقدم" divider
	$menu['99.5'] = array( '', 'read', 'separator-mave', '', 'wp-menu-separator mave-advanced' );
}, 999 );

add_filter( 'custom_menu_order', '__return_true' );
add_filter( 'menu_order', function () {
	return array(
		'index.php', MAVE_ORDERS_SLUG, 'edit.php?post_type=product', MAVE_CATS_SLUG, MAVE_CUSTOMERS_SLUG, 'mave-settings',
		'separator-mave',
		'edit.php?post_type=page', 'upload.php', 'woocommerce', 'themes.php', 'plugins.php', 'users.php', 'tools.php', 'options-general.php',
	);
}, 999 );

// Highlight the right section on pages it links to
add_filter( 'parent_file', function ( $parent ) {
	global $submenu_file, $taxnow, $pagenow;
	$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
	if ( 'wc-orders' === $page || ( 'post.php' === $pagenow && 'shop_order' === get_post_type() ) ) {
		return MAVE_ORDERS_SLUG;
	}
	if ( 'product_cat' === $taxnow ) {
		$submenu_file = MAVE_CATS_SLUG;
		return MAVE_CATS_SLUG;
	}
	if ( 'wc-admin' === $page && isset( $_GET['path'] ) && '/customers' === $_GET['path'] ) {
		return MAVE_CUSTOMERS_SLUG;
	}
	return $parent;
}, 999 );

// WooCommerce's own pages (orders, customers) insist on highlighting "WooCommerce": point it at our section
add_action( 'admin_footer', function () {
	$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
	$path = isset( $_GET['path'] ) ? sanitize_text_field( wp_unslash( $_GET['path'] ) ) : '';
	$slug = 'wc-orders' === $page ? MAVE_ORDERS_SLUG : ( 'wc-admin' === $page && '/customers' === $path ? MAVE_CUSTOMERS_SLUG : '' );
	if ( ! $slug ) {
		return;
	}
	?>
	<script>
	(function () {
		var mine = document.querySelector('#adminmenu > li > a[href$="<?php echo esc_js( $slug ); ?>"]');
		if (!mine) return;
		document.querySelectorAll('#adminmenu > li.wp-has-current-submenu, #adminmenu > li.current').forEach(function (li) {
			li.classList.remove('wp-has-current-submenu', 'wp-menu-open', 'current');
			li.classList.add('wp-not-current-submenu');
			var a = li.querySelector(':scope > a');
			if (a) { a.classList.remove('wp-has-current-submenu', 'current'); a.classList.add('wp-not-current-submenu'); }
		});
		mine.parentNode.classList.add('current');
		mine.classList.add('current');
		mine.setAttribute('aria-current', 'page');
	})();
	</script>
	<?php
} );

add_action( 'admin_bar_menu', function ( $bar ) {
	$bar->remove_node( 'comments' );
	$bar->remove_node( 'new-post' );
	$bar->remove_node( 'wp-logo' );
}, 999 );

// Products list: only the columns she uses (photo, name, SKU, stock, price, category, date)
add_filter( 'manage_edit-product_columns', function ( $cols ) {
	unset( $cols['taxonomy-product_brand'], $cols['product_brand'], $cols['product_tag'], $cols['featured'], $cols['global_unique_id'] );
	if ( isset( $cols['product_cat'] ) ) {
		$cols['product_cat'] = 'القسم';
	}
	return $cols;
}, 999 );
add_filter( 'woocommerce_products_admin_list_table_filters', function ( $filters ) {
	unset( $filters['product_brand'] );
	return $filters;
} );
add_filter( 'manage_product_posts_columns', function ( $cols ) {
	unset( $cols['taxonomy-product_brand'], $cols['product_brand'] );
	return $cols;
}, 999 );

/* ---------- الرئيسية: numbers, what needs attention, latest orders ---------- */
add_action( 'wp_dashboard_setup', function () {
	global $wp_meta_boxes;
	$wp_meta_boxes['dashboard'] = array(); // only the MAVE home
	wp_add_dashboard_widget( 'mave_home', 'الرئيسية', 'mave_admin_home' );
}, 999 );
remove_action( 'welcome_panel', 'wp_welcome_panel' );

function mave_admin_sales( $since ) {
	$orders = wc_get_orders( array(
		'status'       => array( 'processing', 'shipping', 'completed', 'on-hold' ),
		'date_created' => '>=' . $since,
		'limit'        => -1,
		'return'       => 'objects',
	) );
	$sum = 0;
	foreach ( $orders as $o ) {
		$sum += (float) $o->get_total();
	}
	return array( $sum, count( $orders ) );
}

function mave_admin_home() {
	if ( ! function_exists( 'wc_get_orders' ) ) {
		return;
	}
	$tz              = wp_timezone();
	$today           = ( new DateTime( 'today', $tz ) )->getTimestamp();
	$month           = ( new DateTime( 'first day of this month 00:00', $tz ) )->getTimestamp();
	$new             = mave_admin_count( 'processing' );
	[ $sd, $nd ]     = mave_admin_sales( $today );
	[ $sm, $nm ]     = mave_admin_sales( $month );
	$out             = wc_get_products( array( 'limit' => -1, 'return' => 'ids', 'stock_status' => 'outofstock', 'status' => 'publish' ) );
	$all             = wc_get_products( array( 'limit' => -1, 'return' => 'objects', 'status' => 'publish' ) );
	$no_image        = array_filter( $all, fn( $p ) => ! $p->get_image_id() );
	$money           = fn( $v ) => wp_strip_all_tags( wc_price( $v ) );
	$attention       = array_filter( array(
		$new ? array( $new . ( 1 === $new ? ' طلب جديد' : ' طلبات جديدة' ), 'اتصلي بالزبونة وأكّدي الطلب والعنوان', admin_url( 'admin.php?page=wc-orders&status=wc-processing' ), 'افتحي' ) : null,
		$out ? array( count( $out ) . ' منتج خلص من المخزون', 'بيطلع بالمتجر بس ما بينطلب. زيدي الكمية لما يرجع', admin_url( 'edit.php?post_type=product&stock_status=outofstock' ), 'شوفي' ) : null,
		$no_image ? array( count( $no_image ) . ' منتج بدون صورة', 'المنتج مع صورة بيبيع أكتر', admin_url( 'edit.php?post_type=product' ), 'صوّري' ) : null,
	) );
	$latest = wc_get_orders( array( 'limit' => 6, 'orderby' => 'date', 'order' => 'DESC', 'status' => array_keys( wc_get_order_statuses() ) ) );
	?>
	<div class="mave-home">
		<div class="mave-head">
			<div>
				<h2>أهلاً 👋</h2>
				<p>من هون بتديري المتجر كله: الطلبات، المنتجات، الأقسام والإعدادات. عالجوال أريح من <a href="<?php echo esc_url( mave_manage_url() ); ?>">لوحة الجوال</a>.</p>
			</div>
			<div class="mave-actions">
				<a class="button button-primary button-hero" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>">+ إضافة منتج</a>
				<a class="button button-hero" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank">عرض المتجر ↗</a>
			</div>
		</div>

		<div class="mave-kpis">
			<a class="mave-kpi is-dark" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-orders&status=wc-processing' ) ); ?>"><span>طلبات جديدة</span><b><?php echo (int) $new; ?></b><small>بحاجة تأكيد</small></a>
			<div class="mave-kpi"><span>مبيعات اليوم</span><b><?php echo esc_html( $money( $sd ) ); ?></b><small><?php echo (int) $nd; ?> طلب</small></div>
			<div class="mave-kpi"><span>مبيعات الشهر</span><b><?php echo esc_html( $money( $sm ) ); ?></b><small><?php echo (int) $nm; ?> طلب</small></div>
			<a class="mave-kpi" href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>"><span>المنتجات</span><b><?php echo count( $all ); ?></b><small><?php echo count( $out ); ?> خلصوا</small></a>
		</div>

		<h3>بحاجة انتباهك</h3>
		<?php if ( $attention ) : ?>
			<ul class="mave-attention">
				<?php foreach ( $attention as $a ) : ?>
					<li><div><strong><?php echo esc_html( $a[0] ); ?></strong><span><?php echo esc_html( $a[1] ); ?></span></div><a class="button" href="<?php echo esc_url( $a[2] ); ?>"><?php echo esc_html( $a[3] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p class="mave-ok">✓ كله تمام، ما في إشي بستنى.</p>
		<?php endif; ?>

		<h3>آخر الطلبات <a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-orders' ) ); ?>">كل الطلبات ←</a></h3>
		<?php if ( $latest ) : ?>
			<table class="mave-orders">
				<thead><tr><th>الطلب</th><th>الزبونة</th><th>المجموع</th><th>الحالة</th><th>التاريخ</th></tr></thead>
				<tbody>
				<?php foreach ( $latest as $o ) : ?>
					<tr>
						<td><a href="<?php echo esc_url( $o->get_edit_order_url() ); ?>">#<?php echo esc_html( $o->get_order_number() ); ?></a></td>
						<td><?php echo esc_html( $o->get_billing_first_name() ); ?></td>
						<td><?php echo esc_html( $money( $o->get_total() ) ); ?></td>
						<td><span class="mave-status is-<?php echo esc_attr( $o->get_status() ); ?>"><?php echo esc_html( wc_get_order_status_name( $o->get_status() ) ); ?></span></td>
						<td><?php echo esc_html( $o->get_date_created() ? $o->get_date_created()->date_i18n( 'j/n – g:i' ) : '' ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php else : ?>
			<p class="mave-ok">لسا ما في طلبات.</p>
		<?php endif; ?>

		<details class="mave-help-box">
			<summary>كيف بعمل…؟</summary>
			<?php mave_admin_help(); ?>
		</details>
	</div>
	<?php
}

function mave_admin_help() {
	?>
	<ul class="mave-help">
		<li><strong>منتج جديد:</strong> المنتجات ← إضافة منتج. الاسم، السعر، القسم، و«صورة المنتج». إذا إله ألوان: «بيانات المنتج» ← «منتج متغير» ← خصائص «اللون» ← التنويعات.</li>
		<li><strong>الصور:</strong> صورة على خلفية بيضا بتصير لحالها على خلفية MAVE. بدك ياها زي ما هي؟ حطي <code>-raw</code> باسم الملف.</li>
		<li><strong>طلب جديد:</strong> اتصلي بالزبونة وأكّدي، جهّزي وابعتي، وبعد ما تدفع غيّري الحالة لـ«مكتمل».</li>
		<li><strong>إخفاء منتج مؤقتاً:</strong> بالمنتج غيّري «الحالة» لمسودة، أو خلّي الكمية 0.</li>
		<li><strong>تخفيض:</strong> بالمنتج عبّي «سعر التخفيض». بتطلع كلمة «تخفيض» على الصورة لحالها.</li>
		<li><strong>قسم جديد:</strong> الأقسام ← اكتبي الاسم وحطي صورة.</li>
	</ul>
	<?php
}

/* ---------- الإعدادات: one page with everything she may want to change ---------- */
function mave_settings_page() {
	$cards = array(
		array( 'dashicons-car', 'التوصيل وأسعاره', 'الضفة 20، القدس 30، الداخل 70: الأسعار وتشغيل وإطفاء كل منطقة', admin_url( 'admin.php?page=wc-settings&tab=shipping' ) ),
		array( 'dashicons-money-alt', 'طريقة الدفع', 'الدفع عند الاستلام: الاسم والجملة اللي بتشوفها الزبونة', admin_url( 'admin.php?page=wc-settings&tab=checkout&section=cod' ) ),
		array( 'dashicons-email', 'إيميلات الطلبات', 'الإيميل اللي بيوصلك مع كل طلب جديد، ولمين بيروح', admin_url( 'admin.php?page=wc-settings&tab=email&section=wc_email_new_order' ) ),
		array( 'dashicons-whatsapp', 'إشعار واتساب (اختياري)', 'رسالة واتساب مع كل طلب', admin_url( 'admin.php?page=mave-notify' ) ),
		array( 'dashicons-media-document', 'صفحات المتجر', 'من نحن، سياسة الإرجاع، الأسئلة، تواصل معنا', admin_url( 'edit.php?post_type=page' ) ),
		array( 'dashicons-format-image', 'الصور والملفات', 'كل الصور المرفوعة', admin_url( 'upload.php' ) ),
		array( 'dashicons-store', 'اسم المتجر', 'اسم الموقع والوصف واللغة', admin_url( 'options-general.php' ) ),
		array( 'dashicons-admin-users', 'حسابي وكلمة السر', 'إيميلك، اسمك وتغيير كلمة السر', admin_url( 'profile.php' ) ),
		array( 'dashicons-admin-tools', 'إعدادات المتجر المتقدمة', 'كل إعدادات WooCommerce: المخزون، العملة، الحسابات', admin_url( 'admin.php?page=wc-settings' ) ),
	);
	echo '<div class="wrap mave-settings"><h1>الإعدادات</h1><div class="mave-cards">';
	foreach ( $cards as $c ) {
		printf(
			'<a class="mave-card" href="%s"><span class="dashicons %s" aria-hidden="true"></span><strong>%s</strong><small>%s</small></a>',
			esc_url( $c[3] ), esc_attr( $c[0] ), esc_html( $c[1] ), esc_html( $c[2] )
		);
	}
	echo '</div></div>';
}

/* ---------- MAVE look for the whole dashboard ---------- */
add_action( 'admin_enqueue_scripts', function () {
	wp_enqueue_style( 'mave-admin-font', 'https://fonts.googleapis.com/css2?family=El+Messiri:wght@500;600&family=Tajawal:wght@400;500;700&display=swap', array(), null );
} );
add_action( 'admin_head', function () {
	?>
	<style>
		/* Same look as the store: ivory, soft brown, El Messiri headings, Tajawal text */
		body, #wpadminbar *, .wp-core-ui .button, input, select, textarea { font-family: Tajawal, "Segoe UI", sans-serif; }
		html, body, #wpwrap, #wpcontent, #wpbody-content { background: #F8F5F0; }
		.wrap h1, .wrap h2, .mave-home h2, .mave-home h3, .mave-card strong { font-family: "El Messiri", Tajawal, serif; font-weight: 600; color: #4a3a2e; }
		#wpadminbar { background: #fffdf9; border-bottom: 1px solid #ece3d8; }
		#wpadminbar .ab-item, #wpadminbar a.ab-item, #wpadminbar > #wp-toolbar span.ab-label, #wpadminbar #adminbarsearch:before, #wpadminbar .ab-icon:before, #wpadminbar .ab-item:before { color: #594638 !important; }
		#wpadminbar .ab-top-menu > li:hover > .ab-item, #wpadminbar .ab-top-menu > li.hover > .ab-item { background: #f1e9df !important; color: #3b2e25 !important; }
		#wpadminbar .menupop .ab-sub-wrapper { background: #fffdf9; }
		#adminmenuback, #adminmenuwrap, #adminmenu { background: #f1e9df; }
		#adminmenuback { border-left: 1px solid #e6ddd2; }
		#adminmenu a, #adminmenu div.wp-menu-image:before { color: #594638; }
		#adminmenu .wp-submenu { background: #fffdf9 !important; }
		#adminmenu .wp-submenu a { color: #594638; }
		#adminmenu .wp-submenu a:hover { color: #3b2e25; }
		#adminmenu li.menu-top:hover, #adminmenu li > a.menu-top:focus, #adminmenu li.opensub > a.menu-top { background: #e8ddd0; color: #3b2e25; }
		#adminmenu li.menu-top:hover div.wp-menu-image:before { color: #3b2e25; }
		#adminmenu li.current a.menu-top, #adminmenu li.wp-has-current-submenu a.wp-has-current-submenu, #adminmenu .wp-has-current-submenu .wp-submenu .wp-submenu-head { background: #594638; color: #F8F5F0; }
		#adminmenu li.current div.wp-menu-image:before, #adminmenu li.wp-has-current-submenu div.wp-menu-image:before { color: #F8F5F0; }
		#adminmenu li.wp-has-current-submenu .wp-submenu, #adminmenu .wp-has-current-submenu .wp-submenu { background: #fffdf9 !important; }
		#adminmenu .wp-has-current-submenu .wp-submenu a { color: #594638; }
		#adminmenu .wp-has-current-submenu .wp-submenu li.current a { color: #3b2e25; font-weight: 700; }
		#adminmenu li.current a.menu-top:after, #adminmenu li.wp-has-current-submenu a.wp-has-current-submenu:after { display: none; }
		#adminmenu .awaiting-mod, #adminmenu .update-plugins { background: #c8a27a; color: #fff; }
		#adminmenu li.current .awaiting-mod, #adminmenu li.wp-has-current-submenu .awaiting-mod { background: #F8F5F0; color: #594638; }
		#adminmenu .wp-menu-name { font-size: 14.5px; }
		#adminmenu li.mave-advanced { height: auto; margin: 14px 0 6px; padding: 10px 12px 0; border-top: 1px solid #ddd0c1; }
		#adminmenu li.mave-advanced:after { content: "متقدم"; font-size: 11px; color: #a08f80; }
		#collapse-button, #collapse-button .collapse-button-icon:after { color: #a08f80; }
		.wp-core-ui .button-primary { background: #594638; border-color: #594638; box-shadow: none; }
		.wp-core-ui .button-primary:hover, .wp-core-ui .button-primary:focus { background: #46362a; border-color: #46362a; }
		.wp-core-ui .button, .wp-core-ui .button-secondary { color: #594638; border-color: #cdbdaa; background: #fffdf9; }
		.wp-core-ui .button:hover, .wp-core-ui .button-secondary:hover { color: #3b2e25; border-color: #594638; background: #fff; }
		.wp-core-ui .button.button-primary { background: #594638; border-color: #594638; color: #F8F5F0; }
		.wp-core-ui .button.button-primary:hover, .wp-core-ui .button.button-primary:focus { background: #46362a; border-color: #46362a; color: #fff; }
		a { color: #7a5c45; }
		a:hover, a:active { color: #3b2e25; }
		.postbox, .widefat, .wp-list-table, .stuffbox, .card { border-color: #e6ddd2; }

		/* الرئيسية */
		.index-php .wrap > h1, .index-php #screen-meta-links { display: none; }
		.index-php #dashboard-widgets .postbox-container { width: 100% !important; }
		.index-php #dashboard-widgets #postbox-container-2, .index-php #dashboard-widgets #postbox-container-3, .index-php #dashboard-widgets #postbox-container-4 { display: none; }
		#mave_home { border: 0; background: transparent; box-shadow: none; }
		#mave_home > .postbox-header { display: none; }
		#mave_home .inside { padding: 0; margin: 0; }
		.mave-home { max-width: 1100px; color: #3b2e25; }
		.mave-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; margin: 6px 0 18px; }
		.mave-head h2 { margin: 0 0 4px; padding: 0; font-size: 26px; font-weight: 700; color: #3b2e25; }
		.mave-head p { margin: 0; font-size: 14px; color: #8a7a6c; }
		.mave-actions { display: flex; flex-wrap: wrap; gap: 8px; }
		.mave-kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
		@media (max-width: 900px) { .mave-kpis { grid-template-columns: repeat(2, 1fr); } }
		.mave-kpi { display: flex; flex-direction: column; gap: 2px; padding: 16px; border: 1px solid #e6ddd2; background: #fff; color: #3b2e25; text-decoration: none; }
		a.mave-kpi:hover { border-color: #594638; color: #3b2e25; }
		.mave-kpi span { font-size: 13px; color: #8a7a6c; }
		.mave-kpi b { font-family: "El Messiri", Tajawal, serif; font-size: 28px; font-weight: 600; line-height: 1.3; }
		.mave-kpi small { font-size: 12px; color: #8a7a6c; }
		.mave-kpi.is-dark { background: #594638; border-color: #594638; }
		.mave-kpi.is-dark span, .mave-kpi.is-dark small { color: #e3d6c8; }
		.mave-kpi.is-dark b { color: #F8F5F0; }
		#dashboard-widgets #mave_home .mave-home h3 { display: flex; justify-content: space-between; align-items: baseline; margin: 26px 0 10px; font-size: 17px; color: #3b2e25; }
		#dashboard-widgets #mave_home .mave-home h3 a { font-size: 13px; font-weight: 400; color: #594638; }
		.mave-attention { margin: 0; border: 1px solid #e6ddd2; background: #fff; }
		.mave-attention li { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 0; padding: 14px 16px; border-bottom: 1px solid #f0e9e1; }
		.mave-attention li:last-child { border-bottom: 0; }
		.mave-attention strong { display: block; font-size: 14.5px; }
		.mave-attention span { font-size: 12.5px; color: #8a7a6c; }
		.mave-ok { padding: 14px 16px; border: 1px solid #e6ddd2; background: #fff; color: #5d7a4f; }
		.mave-orders { width: 100%; border-collapse: collapse; border: 1px solid #e6ddd2; background: #fff; }
		.mave-orders th, .mave-orders td { padding: 11px 14px; text-align: right; border-bottom: 1px solid #f0e9e1; font-size: 13.5px; }
		.mave-orders th { font-weight: 500; color: #8a7a6c; background: #faf7f3; }
		.mave-orders a { font-weight: 700; color: #594638; text-decoration: none; }
		.mave-status { display: inline-block; padding: 2px 10px; font-size: 12px; background: #eee6dc; color: #594638; }
		.mave-status.is-processing { background: #f7e7cf; color: #8a5a1c; }
		.mave-status.is-completed { background: #e3efdc; color: #3f6630; }
		.mave-status.is-cancelled, .mave-status.is-failed { background: #f3dede; color: #8a3030; }
		.mave-help-box { margin-top: 26px; padding: 12px 16px; border: 1px solid #e6ddd2; background: #fff; }
		.mave-help-box summary { cursor: pointer; font-weight: 700; }
		.mave-help li { margin: 10px 0; line-height: 1.7; }
		.mave-help code { background: #F8F5F0; }

		/* الإعدادات */
		.mave-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 12px; margin-top: 16px; max-width: 1100px; }
		.mave-card { display: flex; flex-direction: column; gap: 6px; padding: 18px; border: 1px solid #e6ddd2; background: #fff; color: #3b2e25; text-decoration: none; }
		.mave-card:hover { border-color: #594638; color: #3b2e25; }
		.mave-card .dashicons { width: 26px; height: 26px; font-size: 26px; color: #b08d63; }
		.mave-card strong { font-size: 15px; }
		.mave-card small { font-size: 12.5px; color: #8a7a6c; line-height: 1.6; }
	</style>
	<?php
} );

/* ---------- The manager always lands in the dashboard, never the customer "my account" page ---------- */
add_action( 'template_redirect', function () {
	if ( function_exists( 'is_account_page' ) && is_account_page() && current_user_can( 'manage_woocommerce' ) && ! is_wc_endpoint_url( 'customer-logout' ) ) {
		wp_safe_redirect( mave_manage_url() );
		exit;
	}
} );
add_filter( 'login_redirect', function ( $to, $requested, $user ) {
	return ( $user instanceof WP_User && user_can( $user, 'manage_woocommerce' ) && ( ! $requested || false !== strpos( $requested, 'my-account' ) ) ) ? mave_manage_url() : $to;
}, 10, 3 );

// no comments anywhere on the site
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );

// Footer text in the dashboard
add_filter( 'admin_footer_text', fn() => 'MAVE — حقائب وجمال' );

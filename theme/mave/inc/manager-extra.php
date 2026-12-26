<?php
/**
 * More screens of the phone panel: homepage products, order notifications, store e-mail,
 * moving to bigger hosting, and putting deleted pages back.
 */

defined( 'ABSPATH' ) || exit;

/* ================= منتجات الواجهة: الأكثر حبّاً، وصل حديثاً ================= */
const MAVE_PICKS_OPTION = 'mave_home_picks';
const MAVE_PICKS_MAX    = 8;

function mave_home_picks( $which ) {
	$p = get_option( MAVE_PICKS_OPTION, array() );
	return array_map( 'absint', (array) ( $p[ $which ] ?? array() ) );
}

/** Products of a homepage section: the manager's choice, else automatic (newest / most sold). */
function mave_home_products( $which ) {
	$out = array();
	foreach ( mave_home_picks( $which ) as $id ) {
		$p = wc_get_product( $id );
		if ( $p && 'publish' === $p->get_status() ) {
			$out[] = $p;
		}
	}
	if ( $out ) {
		return $out;
	}
	$args = array( 'status' => 'publish', 'visibility' => 'catalog', 'limit' => 4, 'order' => 'DESC' );
	return wc_get_products( $args + ( 'new' === $which ? array( 'orderby' => 'date' ) : array( 'orderby' => 'meta_value_num', 'meta_key' => 'total_sales' ) ) );
}

function mave_manage_picks_save() {
	$which = 'new' === ( $_POST['which'] ?? '' ) ? 'new' : 'best'; // phpcs:ignore WordPress.Security.NonceVerification -- checked by the router
	$ids   = array();
	foreach ( (array) ( $_POST['pick'] ?? array() ) as $id ) { // phpcs:ignore
		if ( 'product' === get_post_type( absint( $id ) ) ) {
			$ids[] = absint( $id );
		}
	}
	$all           = (array) get_option( MAVE_PICKS_OPTION, array() );
	$all[ $which ] = array_slice( array_values( array_unique( $ids ) ), 0, MAVE_PICKS_MAX );
	update_option( MAVE_PICKS_OPTION, $all, true );
	mave_manage_done( 'picks', array( 'which' => $which ), $all[ $which ] ? 'انحفظ. هاي المنتجات بتطلع بالواجهة ✓' : 'رجع الاختيار تلقائي ✓' );
}

function mave_m_view_picks() {
	$which  = 'new' === ( $_GET['which'] ?? '' ) ? 'new' : 'best';
	$labels = array( 'best' => 'الأكثر حبّاً', 'new' => 'وصل حديثاً' );
	$picked = mave_home_picks( $which );
	mave_m_head( 'منتجات الواجهة', mave_manage_url( 'more' ) );
	echo '<div class="m-seg">';
	foreach ( $labels as $k => $l ) {
		printf( '<a href="%s" class="%s">%s</a>', esc_url( mave_manage_url( 'picks', array( 'which' => $k ) ) ), $k === $which ? 'is-on' : '', esc_html( $l ) );
	}
	echo '</div>';
	$products = wc_get_products( array( 'limit' => -1, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC' ) );
	usort( $products, function ( $a, $b ) use ( $picked ) { // chosen first, in her order
		$x = array_search( $a->get_id(), $picked, true );
		$y = array_search( $b->get_id(), $picked, true );
		return ( false === $x ? 999 : $x ) <=> ( false === $y ? 999 : $y );
	} );
	?>
	<p class="m-hint m-intro">علّمي المنتجات اللي بدك تطلع بقسم «<?php echo esc_html( $labels[ $which ] ); ?>» بالصفحة الرئيسية (لحد <?php echo (int) MAVE_PICKS_MAX; ?>، وأحسن 4 أو 8). بيطلعوا بنفس ترتيب اختيارك. إذا ما علّمتي ولا واحد: بيطلعوا لحالهم <?php echo 'new' === $which ? 'أحدث 4 منتجات' : 'أكتر 4 منتجات انباعوا'; ?>.</p>
	<form method="post" class="m-form" data-picks="<?php echo (int) MAVE_PICKS_MAX; ?>">
		<?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="picks_save"><input type="hidden" name="which" value="<?php echo esc_attr( $which ); ?>">
		<div class="m-search"><?php echo mave_mi( 'search', 18 ); // phpcs:ignore ?><input type="search" placeholder="ابحثي عن منتج" aria-label="بحث" data-pick-search></div>
		<p class="m-count" data-pick-count></p>
		<div class="m-list" data-pick-list>
			<?php foreach ( $products as $p ) : $img = wp_get_attachment_image_url( $p->get_image_id(), 'medium' ); ?>
				<label class="m-row m-prod m-pick" data-name="<?php echo esc_attr( $p->get_name() ); ?>">
					<input type="checkbox" name="pick[]" value="<?php echo (int) $p->get_id(); ?>" <?php checked( in_array( $p->get_id(), $picked, true ) ); ?>>
					<?php if ( $img ) : ?><img src="<?php echo esc_url( $img ); ?>" alt="" width="60" height="60" loading="lazy"><?php else : ?><span class="m-noimg"></span><?php endif; ?>
					<div class="m-row-main"><strong><?php echo esc_html( $p->get_name() ); ?></strong></div>
					<span class="m-tick"><?php echo mave_mi( 'check', 16 ); // phpcs:ignore ?></span>
				</label>
			<?php endforeach; ?>
		</div>
		<div class="m-savebar"><button class="m-btn is-primary is-block" data-saving="عم يحفظ…">حفظ</button></div>
	</form>
	<?php
}

/* ================= إشعارات الطلبات ================= */
function mave_m_view_notify() {
	mave_m_head( 'إشعارات الطلبات', mave_manage_url( 'more' ) );
	$keys = mave_push_keys();
	$wa   = mave_notify_settings();
	$n    = count( mave_push_subs() );
	?>
	<section class="m-card" data-push="<?php echo esc_attr( $keys ? $keys['pub'] : '' ); ?>">
		<h2 class="m-name">إشعار على هالجوال</h2>
		<p>مع كل طلب بيوصلك إشعار فيه <strong>اسم الزبونة والمجموع</strong>، حتى لو الموقع مسكّر.</p>
		<p class="m-done" data-push-state="on" hidden><?php echo mave_mi( 'check', 18 ); // phpcs:ignore ?> الإشعارات شغّالة على هالجوال</p>
		<button type="button" class="m-btn is-primary is-block" data-push-state="off" data-push-on hidden><?php echo mave_mi( 'bell', 20 ); // phpcs:ignore ?> فعّلي الإشعارات</button>
		<button type="button" class="m-btn is-block" data-push-state="on" data-push-test hidden>ابعتي إشعار تجربة</button>
		<button type="button" class="m-btn is-block is-quiet" data-push-state="on" data-push-off hidden>إيقاف على هالجوال</button>
		<div class="m-hint m-howto" data-push-state="ios" hidden>
			<p><strong>آيفون: أول مرة بس</strong></p>
			<p>1. من Safari اضغطي زر المشاركة <strong>⎙</strong></p>
			<p>2. «إضافة إلى الشاشة الرئيسية» ← إضافة</p>
			<p>3. افتحي أيقونة MAVE من الشاشة، وارجعي لهون واضغطي «فعّلي الإشعارات»</p>
		</div>
		<p class="m-hint" data-push-state="blocked" hidden>الإشعارات ممنوعة لهاد الموقع. من إعدادات المتصفح ← الإشعارات ← اسمحي لموقع MAVE، وارجعي افتحي هاي الصفحة.</p>
		<p class="m-hint" data-push-state="none" hidden>هاد المتصفح ما بيدعم الإشعارات، أو الموقع مفتوح بدون قفل الأمان (https). جرّبي من Chrome على أندرويد أو Safari على آيفون.</p>
		<p class="m-hint" data-push-msg role="status"></p>
		<?php if ( $n ) : ?><p class="m-hint">عدد الأجهزة المفعّلة: <?php echo (int) $n; ?></p><?php endif; ?>
	</section>

	<details class="m-card m-fold" <?php echo $wa['enabled'] ? 'open' : ''; ?>>
		<summary>رسالة واتساب كمان (اختياري)<?php echo mave_mi( 'next', 18 ); // phpcs:ignore ?></summary>
		<form method="post" class="m-form">
			<?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="wa_save">
			<p class="m-hint">مش لازم إذا فعّلتي الإشعار اللي فوق. بتشتغل عن طريق خدمة مجانية اسمها CallMeBot: من موقعهم callmebot.com بتاخدي مفتاح وبتكتبيه هون. تفاصيل الطلب بتمرّ من عندهم.</p>
			<label class="m-switch"><input type="checkbox" name="enabled" value="1" <?php checked( $wa['enabled'] ); ?>><span></span> ابعتيلي واتساب مع كل طلب</label>
			<label class="m-field"><span>رقمك مع المقدمة</span><input type="text" name="phone" dir="ltr" inputmode="tel" value="<?php echo esc_attr( $wa['phone'] ); ?>"></label>
			<label class="m-field"><span>المفتاح (API key)</span><input type="password" name="apikey" dir="ltr" autocomplete="off" placeholder="<?php echo $wa['apikey'] ? 'محفوظ' : ''; ?>"></label>
			<button class="m-btn is-block" data-saving="عم يبعت…">حفظ وإرسال تجربة</button>
		</form>
	</details>
	<?php
}

function mave_manage_wa_save() {
	$old = mave_notify_settings();
	$key = sanitize_text_field( wp_unslash( $_POST['apikey'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- checked by the router
	$s   = array(
		'enabled' => empty( $_POST['enabled'] ) ? 0 : 1, // phpcs:ignore
		'phone'   => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ), // phpcs:ignore
		'apikey'  => $key ?: $old['apikey'],
	);
	update_option( MAVE_NOTIFY_OPTION, $s, false );
	if ( ! $s['enabled'] ) {
		mave_manage_done( 'notify', array(), 'انحفظ. رسايل الواتساب مطفية.' );
	}
	$r = mave_notify_send( '✅ تجربة من متجر MAVE: إشعارات الطلبات شغّالة.' );
	mave_manage_done( 'notify', array(), true === $r ? 'انبعتت رسالة تجربة، شوفي الواتساب ✓' : 'ما انبعتت: ' . $r, true !== $r );
}

/* ================= إيميل المتجر ================= */
function mave_m_view_mail() {
	mave_m_head( 'إيميل المتجر', mave_manage_url( 'more' ) );
	$s     = mave_mail_settings();
	$ready = mave_mail_ready();
	?>
	<p class="m-hint m-intro">لازم مرة وحدة، عشان «نسيت كلمة السر» وإيميلات الطلبات توصلك. المتجر بيبعتهم من Gmail تبعك.</p>
	<?php if ( $ready ) : ?><p class="m-done"><?php echo mave_mi( 'check', 18 ); // phpcs:ignore ?> الإيميل مربوط</p><?php endif; ?>
	<form method="post" class="m-form" autocomplete="off">
		<?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="mail_save">
		<section class="m-card">
			<div class="m-hint m-howto">
				<p>1. افتحي <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener"><strong>كلمات مرور التطبيقات</strong></a> بحساب Google (لازم يكون «التحقق بخطوتين» شغّال)</p>
				<p>2. اكتبي الاسم MAVE واضغطي «إنشاء»</p>
				<p>3. انسخي الـ16 حرف وحطيهم هون. هاي مش كلمة سر Gmail العادية</p>
			</div>
			<label class="m-field"><span>إيميل Gmail</span><input type="email" name="gmail" dir="ltr" required value="<?php echo esc_attr( $s['user'] ); ?>" placeholder="name@gmail.com"></label>
			<label class="m-field"><span>كلمة مرور التطبيق</span><input type="password" name="app_pass" dir="ltr" autocomplete="off" placeholder="<?php echo $ready ? '••••••••' : 'xxxx xxxx xxxx xxxx'; ?>"></label>
		</section>
		<button class="m-btn is-primary is-block" data-saving="عم يجرّب…">حفظ وإرسال تجربة</button>
	</form>
	<?php if ( $ready ) : ?>
		<form method="post" class="m-danger" data-confirm="أكيد بدك تلغي ربط الإيميل؟"><?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="mail_save"><input type="hidden" name="mail_off" value="1"><button class="m-btn is-block is-quiet">إلغاء الربط</button></form>
	<?php endif; ?>
	<?php
}

/* ================= ترقية الاستضافة ================= */
function mave_uploads_mb() {
	$mb = get_transient( 'mave_uploads_mb' );
	if ( false === $mb ) {
		$mb = (int) round( (float) recurse_dirsize( wp_get_upload_dir()['basedir'], null, 10 ) / MB_IN_BYTES );
		set_transient( 'mave_uploads_mb', $mb, 6 * HOUR_IN_SECONDS );
	}
	return (int) $mb;
}

function mave_m_view_hosting() {
	mave_m_head( 'ترقية الاستضافة', mave_manage_url( 'more' ) );
	$mb   = mave_uploads_mb();
	$full = 5000;
	?>
	<section class="m-card">
		<p class="m-label">مساحة الصور</p>
		<div class="m-bar"><span style="width:<?php echo esc_attr( max( 1, min( 100, round( $mb / $full * 100 ) ) ) ); ?>%"></span></div>
		<p class="m-hint">صورك ماخدة <strong><?php echo esc_html( number_format( $mb ) ); ?></strong> ميجا تقريباً، والمساحة المجانية كلها حوالي 5,000 ميجا.</p>
	</section>
	<section class="m-card">
		<h2 class="m-name">إيمتى بلزمك تترقّي؟</h2>
		<ul class="m-ul">
			<li>صورك قرّبت من 4,000 ميجا</li>
			<li>الموقع بيوقف بأيام الزحمة وبيرجع بعد 24 ساعة</li>
			<li>صار بطيء مع إنه النت عندك منيح</li>
		</ul>
		<p class="m-hint">إذا ولا وحدة من هدول صارت، المجاني بكفّيكي.</p>
	</section>
	<section class="m-card">
		<h2 class="m-name">الخطوات</h2>
		<ol class="m-ol">
			<li>ادخلي على حساب الاستضافة من الزر تحت، واختاري حساب المتجر.</li>
			<li>اضغطي <strong>Upgrade</strong>. بيفتح موقع <strong>iFastNet</strong> (الشركة اللي بتبيع المدفوع)، واختاري أرخص خطة Premium.</li>
			<li>شوفي السعر <strong>وسعر التجديد</strong> قبل ما تدفعي، وادفعي ببطاقتك.</li>
			<li><strong>أهم خطوة:</strong> الدفع لحاله ما بينقل المتجر. افتحي تذكرة دعم (Support Ticket) عند iFastNet والصقي الرسالة اللي تحت، وهمّ بينقلوه.</li>
			<li>لا تحذفي الحساب المجاني لحد ما يفتح المتجر بالجديد وتتأكدي من الطلبات والمنتجات.</li>
		</ol>
		<p class="m-label">الرسالة الجاهزة</p>
		<p class="m-note" dir="ltr" data-copy-text>Hello, I bought a premium plan. Please migrate my website from my free InfinityFree account to it.
Free account username: <?php echo esc_html( defined( 'DB_USER' ) && preg_match( '/^if0_\d+$/', DB_USER ) ? DB_USER : 'if0_xxxxxxxx' ); ?>

Website: <?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?>

It is a WordPress / WooCommerce store. Please move all files and the database, and tell me when it is ready. Thank you.</p>
		<button type="button" class="m-btn is-block" data-copy>نسخ الرسالة</button>
	</section>
	<a class="m-btn is-primary is-block" href="https://dash.infinityfree.com/" target="_blank" rel="noopener">افتحي حساب الاستضافة</a>
	<a class="m-btn is-block m-gap" href="https://support.ifastnet.com/" target="_blank" rel="noopener">دعم iFastNet (للنقل)</a>
	<?php
}

/* ================= حذف صفحة ورجوعها ================= */
function mave_manage_page_trash() {
	$id = absint( $_POST['id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification -- checked by the router
	if ( $id && in_array( $id, wp_list_pluck( mave_editable_pages(), 'ID' ), true ) ) {
		wp_trash_post( $id );
		mave_manage_done( 'pages', array(), 'انحذفت الصفحة، وراح رابطها من أسفل الموقع.' );
	}
	mave_manage_done( 'pages', array(), 'ما لقيت هاي الصفحة.', true );
}
function mave_manage_page_restore() {
	$id = absint( $_POST['id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( $id && 'page' === get_post_type( $id ) && 'trash' === get_post_status( $id ) ) {
		wp_untrash_post( $id );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
	}
	mave_manage_done( 'pages', array(), 'رجعت الصفحة ✓' );
}

/* ================= One time: photos the first version cut get their full shape back ================= */
const MAVE_PHOTO_FIX = 'mave_photo_fix';

/** Handles one photo; returns how many are left. Called a few times by the open panel. */
function mave_photo_fix_step() {
	$queue = get_option( MAVE_PHOTO_FIX );
	if ( 'done' === $queue ) {
		return 0;
	}
	if ( ! is_array( $queue ) ) {
		$queue = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => array( 'image/jpeg', 'image/png', 'image/webp' ), 'post_status' => 'inherit', 'numberposts' => -1, 'fields' => 'ids' ) );
	}
	while ( $queue ) {
		$id   = array_pop( $queue );
		$file = get_attached_file( $id );
		$info = $file ? pathinfo( $file ) : null;
		$orig = $info ? $info['dirname'] . '/' . $info['filename'] . '-original.' . ( $info['extension'] ?? '' ) : '';
		if ( ! $orig || ! is_file( $orig ) || ! is_file( $file ) ) {
			continue;
		}
		[ $w, $h ] = getimagesize( $orig ) ?: array( 1, 1 );
		if ( abs( $w / $h - 1 ) < 0.02 ) {
			continue; // was square: nothing was cut
		}
		$test = $info['dirname'] . '/' . wp_unique_filename( $info['dirname'], 'mave-check.' . $info['extension'] );
		copy( $orig, $test );
		$result = mave_photo_process( $test );
		wp_delete_file( $test );
		if ( 'ivory' !== $result ) {
			mave_manage_media_includes();
			foreach ( (array) ( wp_get_attachment_metadata( $id )['sizes'] ?? array() ) as $s ) {
				wp_delete_file( $info['dirname'] . '/' . $s['file'] );
			}
			copy( $orig, $file );
			wp_delete_file( $orig );
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
			mave_cache_clear();
		}
		break; // one real photo per call
	}
	update_option( MAVE_PHOTO_FIX, $queue ?: 'done', false );
	return count( $queue );
}

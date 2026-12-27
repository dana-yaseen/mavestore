<?php
/**
 * The two hosting passwords, kept for the manager (المزيد ← كلمات سر الاستضافة).
 * Encrypted in the database; saving and showing both ask for the store password again.
 */

defined( 'ABSPATH' ) || exit;

const MAVE_VAULT = 'mave_vault';

function mave_vault_fields() {
	return array(
		'login_email' => array( 'الإيميل اللي بتدخلي فيه على InfinityFree', 'email' ),
		'login_pass'  => array( 'كلمة سر الدخول على InfinityFree', 'password' ),
		'host_pass'   => array( 'كلمة سر الاستضافة (بتلزم لتحديث الموقع)', 'password' ),
	);
}

/** The store password again. Five wrong tries, then a ten minute rest. */
function mave_vault_check() {
	$u   = wp_get_current_user();
	$key = 'mave_vault_try_' . $u->ID;
	$n   = (int) get_transient( $key );
	if ( $n >= 5 ) {
		mave_manage_done( 'vault', array(), 'محاولات كتيرة. استني 10 دقايق وجرّبي.', true );
	}
	$cur = (string) wp_unslash( $_POST['current'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	if ( '' === $cur || ! wp_check_password( $cur, $u->user_pass, $u->ID ) ) {
		set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );
		mave_manage_done( 'vault', array(), 'كلمة سر المتجر مش صحيحة.', true );
	}
	delete_transient( $key );
}

function mave_vault_handle( $do ) {
	mave_vault_check();
	$saved = (array) get_option( MAVE_VAULT, array() );
	if ( 'vault_show' === $do ) {
		$open = array();
		foreach ( mave_vault_fields() as $k => $f ) {
			$open[ $k ] = isset( $saved[ $k ] ) ? mave_mail_crypt( $saved[ $k ], true ) : '';
		}
		$GLOBALS['mave_vault_open'] = $open; // shown in this answer only
		$_GET['v'] = 'vault';
		mave_manage_render();
		exit;
	}
	if ( 'vault_clear' === $do ) {
		delete_option( MAVE_VAULT );
		mave_manage_done( 'vault', array(), 'انحذفوا من الموقع ✓' );
	}
	foreach ( mave_vault_fields() as $k => $f ) {
		$v = trim( (string) wp_unslash( $_POST[ $k ] ?? '' ) ); // phpcs:ignore
		if ( '' !== $v ) { // empty = keep the saved one
			$saved[ $k ] = mave_mail_crypt( $v );
		}
	}
	update_option( MAVE_VAULT, $saved, false );
	mave_manage_done( 'vault', array(), 'انحفظوا ✓' );
}

function mave_m_view_vault() {
	mave_m_head( 'كلمات سر الاستضافة', mave_manage_url( 'more' ) );
	$saved = array_filter( (array) get_option( MAVE_VAULT, array() ) );
	$open  = $GLOBALS['mave_vault_open'] ?? null;
	$pass  = '<label class="m-field"><span>كلمة سر المتجر (للأمان)</span><input type="password" name="current" autocomplete="current-password" required></label>';
	if ( $open ) :
		?>
		<section class="m-card" data-vault-open>
			<?php foreach ( mave_vault_fields() as $k => $f ) : ?>
				<p class="m-label"><?php echo esc_html( $f[0] ); ?></p>
				<p class="m-note" dir="ltr"><?php echo '' !== $open[ $k ] ? esc_html( $open[ $k ] ) : '—'; ?></p>
			<?php endforeach; ?>
			<p class="m-hint">بيختفوا لحالهم بعد دقيقة.</p>
			<a class="m-btn is-block" href="<?php echo esc_url( mave_manage_url( 'vault' ) ); ?>">إخفاء</a>
		</section>
		<script>setTimeout(function () { location.replace(<?php echo wp_json_encode( mave_manage_url( 'vault' ) ); ?>); }, 60000);</script>
		<?php
		return;
	endif;
	if ( $saved ) :
		?>
		<form method="post" class="m-card">
			<?php echo mave_m_nonce(); // phpcs:ignore ?>
			<p class="m-done"><?php echo mave_mi( 'lock', 18 ); // phpcs:ignore ?> محفوظين ومشفّرين</p>
			<?php echo $pass; // phpcs:ignore ?>
			<button class="m-btn is-primary is-block" name="do" value="vault_show">عرض كلمات السر</button>
			<button class="m-btn is-block is-quiet" name="do" value="vault_clear">حذفهم من الموقع</button>
		</form>
	<?php endif; ?>
	<form method="post" class="m-form" autocomplete="off">
		<?php echo mave_m_nonce(); // phpcs:ignore ?><input type="hidden" name="do" value="vault_save">
		<section class="m-card">
			<h2 class="m-name"><?php echo $saved ? 'تغيير المحفوظ' : 'حفظ كلمات السر'; ?></h2>
			<?php foreach ( mave_vault_fields() as $k => $f ) : ?>
				<label class="m-field"><span><?php echo esc_html( $f[0] ); ?></span><input type="<?php echo esc_attr( $f[1] ); ?>" name="<?php echo esc_attr( $k ); ?>" dir="ltr" autocomplete="<?php echo 'password' === $f[1] ? 'new-password' : 'off'; ?>"<?php echo isset( $saved[ $k ] ) ? ' placeholder="محفوظة، اتركيها فاضية إذا ما تغيّرت"' : ''; ?>></label>
			<?php endforeach; ?>
			<?php echo $pass; // phpcs:ignore ?>
			<p class="m-hint">هون للحفظ بس: تغييرها هون ما بيغيّرها عند InfinityFree. وخلي نسخة كمان بجوالك، لأنه إذا وقف الموقع ما بتقدري تفتحي هاي الصفحة.</p>
		</section>
		<div class="m-savebar"><button class="m-btn is-primary is-block" data-saving="عم يحفظ…">حفظ</button></div>
	</form>
	<h2 class="m-h2">كيف بتغيّريهم؟</h2>
	<details class="m-card m-fold">
		<summary>كلمة سر المتجر<?php echo mave_mi( 'next', 18 ); // phpcs:ignore ?></summary>
		<p>هاي اللي بتدخلي فيها على هاي اللوحة. بتتغيّر من هون، وما بتأثر على الموقع.</p>
		<a class="m-btn is-block" href="<?php echo esc_url( mave_manage_url( 'account' ) ); ?>">تغيير كلمة سر المتجر</a>
	</details>
	<details class="m-card m-fold">
		<summary>كلمة سر الدخول على InfinityFree<?php echo mave_mi( 'next', 18 ); // phpcs:ignore ?></summary>
		<p>تغييرها ما بيأثر على الموقع.</p>
		<ol class="m-ol">
			<li>ادخلي على حساب الاستضافة من الزر تحت.</li>
			<li>اضغطي على إيميلك فوق، واختاري <strong>Manage Authentication</strong>.</li>
			<li>من <strong>Password Login</strong> غيّري كلمة السر.</li>
			<li>ارجعي لهون واحفظي الجديدة.</li>
		</ol>
		<a class="m-btn is-block" href="https://dash.infinityfree.com/" target="_blank" rel="noopener">افتحي InfinityFree</a>
	</details>
	<details class="m-card m-fold">
		<summary>كلمة سر الاستضافة<?php echo mave_mi( 'next', 18 ); // phpcs:ignore ?></summary>
		<p><strong>لا تغيّريها لحالك.</strong> الموقع بيستعملها، وإذا تغيّرت بيوقف لحد ما تنحط الجديدة بملف الإعدادات.</p>
		<p>إذا لازم تتغيّر، احكي مع اللي عملتلك الموقع قبل. وإذا تغيّرت بالغلط ووقف الموقع:</p>
		<ol class="m-ol">
			<li>من حساب الاستضافة افتحي <strong>File Manager</strong>، وبعدها مجلد <span dir="ltr">htdocs</span>.</li>
			<li>افتحي ملف <span dir="ltr">wp-config.php</span> للتعديل، ولاقي السطر اللي فيه <span dir="ltr">DB_PASSWORD</span>.</li>
			<li>غيّري كلمة السر القديمة بالجديدة بين علامتين التنصيص بس، واحفظي.</li>
		</ol>
	</details>
	<?php
}

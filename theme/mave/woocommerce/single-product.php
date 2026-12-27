<?php
/**
 * Product page: the design's layout. The add-to-cart form is WooCommerce's own
 * (so options/variations, stock and quantity all work), styled to look like the design.
 */
defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	global $product;
	$product = wc_get_product( get_the_ID() );
	$terms   = get_the_terms( $product->get_id(), 'product_cat' );
	$cat     = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
	// Photos for the slider: the product photo, then extra photos. For products with colours,
	// each colour's own photo is shown when that colour is chosen (in mave.js), so it isn't repeated here.
	$colour_imgs = array();
	if ( $product->is_type( 'variable' ) ) {
		foreach ( $product->get_children() as $vid ) {
			$v = wc_get_product( $vid );
			if ( $v && $v->get_image_id() ) {
				$colour_imgs[] = (int) $v->get_image_id();
			}
		}
	}
	$extra  = array_values( array_diff( array_map( 'intval', $product->get_gallery_image_ids() ), $colour_imgs, array( (int) $product->get_image_id() ) ) );
	$slides = array();
	foreach ( array_filter( array_merge( array( $product->get_image_id() ), $extra ) ) as $id ) {
		$slides[] = wp_get_attachment_image_url( $id, 'woocommerce_single' );
	}
	if ( ! $slides ) {
		$slides[] = wc_placeholder_img_src( 'woocommerce_single' );
	}
	$details = trim( $product->get_description() );
	?>
	<div class="container-boutique py-6 md:py-9">
		<?php do_action( 'woocommerce_before_single_product' ); ?>
		<a class="inline-flex items-center gap-2 text-[0.62rem] font-semibold uppercase tracking-[0.14em] text-muted-foreground hover:text-foreground" href="<?php echo esc_url( $cat ? get_term_link( $cat ) : mave_shop_url() ); ?>"><?php echo mave_icon( 'arrow-left', 'size-3.5' ); ?> <?php echo esc_html( $cat ? $cat->name : 'المتجر' ); ?></a>
		<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'mt-6 grid gap-10 lg:grid-cols-[1.08fr_0.92fr] lg:gap-16', $product ); ?>>
			<div class="mave-gallery relative min-w-0 self-start overflow-hidden bg-card" data-slides="<?php echo esc_attr( wp_json_encode( $slides ) ); ?>" aria-roledescription="معرض صور" aria-label="<?php echo esc_attr( 'صور ' . $product->get_name() ); ?>">
				<img src="<?php echo esc_url( $slides[0] ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" class="mave-main-image mave-whole aspect-square w-full" fetchpriority="high" draggable="false">
				<span class="mave-colour-tag" hidden></span>
				<button type="button" class="mave-arrow mave-arrow-prev" aria-label="الصورة السابقة" hidden><?php echo mave_icon( 'chevron-down', 'size-5', '1.5' ); ?></button>
				<button type="button" class="mave-arrow mave-arrow-next" aria-label="الصورة التالية" hidden><?php echo mave_icon( 'chevron-down', 'size-5', '1.5' ); ?></button>
				<div class="mave-dots" aria-hidden="true"></div>
				<span class="mave-count" aria-live="polite"></span>
			</div>
			<div class="min-w-0 lg:py-5">
				<div class="flex items-center justify-between gap-4">
					<p class="eyebrow text-champagne"><?php echo esc_html( $cat ? $cat->name : '' ); ?></p>
					<span class="font-serif text-lg italic text-muted-foreground">MAVE</span>
				</div>
				<h1 class="mt-5 font-serif text-5xl font-medium leading-[0.98] tracking-[-0.025em] sm:text-6xl"><?php the_title(); ?></h1>
				<p class="mt-5 flex items-center gap-3 text-lg"><?php echo wp_kses_post( mave_price( $product, true ) ); ?></p>
				<div class="my-7 h-px bg-border"></div>
				<?php if ( $product->get_short_description() ) : ?>
					<div class="text-sm leading-7 text-muted-foreground"><?php echo wp_kses_post( wpautop( $product->get_short_description() ) ); ?></div>
				<?php endif; ?>
				<div class="mave-buy mt-8"><?php if ( '' === (string) $product->get_price() ) : ?><p class="stock out-of-stock">هاد المنتج مش متوفر للطلب حالياً.</p><?php else : woocommerce_template_single_add_to_cart(); endif; ?></div>
				<p class="mt-4 border-l-2 border-champagne pl-3 text-xs leading-relaxed text-muted-foreground">الدفع نقداً عند الاستلام. <?php $areas = mave_delivery_line(); echo $areas ? esc_html( 'التوصيل: ' . $areas . '.' ) : ''; ?></p>
				<div class="mt-9 divide-y divide-border border-y border-border">
					<details class="group py-4" open>
						<summary class="flex cursor-pointer list-none items-center justify-between text-xs font-semibold uppercase tracking-[0.12em]">التفاصيل <?php echo mave_icon( 'plus', 'size-3.5 transition-transform group-open:rotate-45' ); ?></summary>
						<div class="pt-3 text-xs leading-6 text-muted-foreground"><?php echo $details ? wp_kses_post( wpautop( $details ) ) : 'الخامة والمقاسات وطريقة العناية بتنضاف قريباً.'; ?></div>
					</details>
					<details class="group py-4">
						<summary class="flex cursor-pointer list-none items-center justify-between text-xs font-semibold uppercase tracking-[0.12em]">التوصيل والإرجاع <?php echo mave_icon( 'plus', 'size-3.5 transition-transform group-open:rotate-45' ); ?></summary>
						<p class="pt-3 text-xs leading-6 text-muted-foreground"><?php echo $areas ? esc_html( 'التوصيل: ' . $areas . '.' ) : ''; ?> الاستبدال حسب سياسة الإرجاع.</p>
					</details>
				</div>
			</div>
		</div>
	</div>
	<?php
	$related = array_filter( array_map( 'wc_get_product', wc_get_related_products( $product->get_id(), 4 ) ) );
	if ( $related ) :
		?>
		<section class="mt-12 border-t border-border bg-secondary/45 py-16 md:py-24">
			<div class="container-boutique">
				<p class="eyebrow mb-3 text-champagne">قد يعجبك أيضاً</p>
				<h2 class="font-serif text-4xl font-medium sm:text-5xl">أكملي إطلالتك</h2>
				<div class="mt-10 grid grid-cols-2 gap-x-3 gap-y-10 md:gap-x-5 lg:grid-cols-4">
					<?php foreach ( $related as $p ) { mave_card( $p ); } ?>
				</div>
			</div>
		</section>
		<?php
	endif;
endwhile;

get_footer();

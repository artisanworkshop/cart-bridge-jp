<?php
/**
 * @package CartBridgeJP
 */

declare( strict_types=1 );

namespace CartBridgeJP\Tests\Woo\Writer;

use CartBridgeJP\Adapters\ColorMe\Transform\ProductTransformer;
use CartBridgeJP\Canonical\CanonicalProduct;
use CartBridgeJP\Sync\WriteResult;
use CartBridgeJP\Tests\Fixtures\FixtureLoader;
use CartBridgeJP\Tests\Woo\WooTestCase;
use CartBridgeJP\Woo\Support\HtmlText;
use CartBridgeJP\Woo\Support\MediaImporter;
use CartBridgeJP\Woo\WarningCode;
use CartBridgeJP\Woo\Writer\ProductWriter;
use CartBridgeJP\Woo\Writer\VariationWriter;
use WC_Product_Variable;
use WC_Product_Variation;

final class ProductWriterTest extends WooTestCase {

	private function make_writer( string $platform = 'colorme' ): ProductWriter {
		return new ProductWriter( $platform, $this->mappings, new VariationWriter( $platform, $this->mappings ), new MediaImporter( $platform ) );
	}

	public function test_creates_simple_product_with_core_fields(): void {
		$product = new CanonicalProduct(
			'T-Shirt',
			'SKU-1',
			'3300',
			null,
			'desc',
			[],
			[],
			[],
			[],
			10,
			'publish',
			[
				'remote_id' => '1',
				'sort'      => 5,
				'unlisted'  => true,
			],
			true,
			[],
			500,
			'reduced-rate'
		);

		$result = $this->make_writer()->write( $product, null );

		$this->assertSame( WriteResult::OPERATION_CREATED, $result->operation );

		$wc_product = wc_get_product( $result->local_id );
		$this->assertSame( 'T-Shirt', $wc_product->get_name() );
		$this->assertSame( 'SKU-1', $wc_product->get_sku() );
		$this->assertSame( '3300', $wc_product->get_regular_price() );
		$this->assertSame( 'publish', $wc_product->get_status() );
		$this->assertSame( 'hidden', $wc_product->get_catalog_visibility() );
		$this->assertSame( 5, $wc_product->get_menu_order() );
		$this->assertSame( 10, $wc_product->get_stock_quantity() );
		$this->assertSame( 'reduced-rate', $wc_product->get_tax_class() );
		$this->assertSame( '1', get_post_meta( $result->local_id, '_cbjp_remote_id', true ) );
		$this->assertSame( 'colorme', get_post_meta( $result->local_id, '_cbjp_platform', true ) );
	}

	public function test_unknown_tax_class_falls_back_and_warns(): void {
		$product = new CanonicalProduct( 'P', 'SKU-2', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '2' ], true, [], null, 'nonexistent-class' );

		$result = $this->make_writer()->write( $product, null );

		$wc_product = wc_get_product( $result->local_id );
		$this->assertSame( '', $wc_product->get_tax_class() );
		$this->assertContains( WarningCode::with_detail( WarningCode::TAX_CLASS_MISSING, 'nonexistent-class' ), $result->warnings );
	}

	public function test_registered_tax_class_without_rates_applies_and_warns(): void {
		// 'reduced-rate'クラス自体は登録済みだが、税率行を1件も設定していないストアを模擬する
		// （テストfixtureはデフォルトでクラスのみ用意し、レート行は入れないため既に該当する）。
		$product = new CanonicalProduct( 'P', 'SKU-30', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '30' ], true, [], null, 'reduced-rate' );

		$result     = $this->make_writer()->write( $product, null );
		$wc_product = wc_get_product( $result->local_id );

		// クラス自体は有効なので標準税率へフェイルクローズはせず適用する。
		$this->assertSame( 'reduced-rate', $wc_product->get_tax_class() );
		$this->assertContains( WarningCode::with_detail( WarningCode::TAX_RATES_NOT_CONFIGURED, 'reduced-rate' ), $result->warnings );
	}

	public function test_registered_tax_class_with_rates_does_not_warn(): void {
		\WC_Tax::_insert_tax_rate(
			[
				'tax_rate_country' => '',
				'tax_rate_state'   => '',
				'tax_rate'         => '8.0000',
				'tax_rate_name'    => 'JP Reduced',
				'tax_rate_class'   => 'reduced-rate',
			]
		);

		$product = new CanonicalProduct( 'P', 'SKU-32', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '32' ], true, [], null, 'reduced-rate' );

		$result = $this->make_writer()->write( $product, null );

		$this->assertEmpty(
			array_filter(
				$result->warnings,
				static fn ( string $warning ): bool => str_starts_with( $warning, WarningCode::TAX_RATES_NOT_CONFIGURED )
			)
		);
	}

	/**
	 * D26（issue #102）: 日本語でインストールした WooCommerce（「軽減税」。`reduced-rate` は無い）でも、軽減税率の商品は
	 * JP の 8% の税区分へ入る（以前は`tax_class_missing`で標準の 10% に入っていた）。
	 */
	public function test_reduced_rate_product_goes_to_the_class_with_the_jp_reduced_rate(): void {
		// 日本の一般的な構成（税込入力・税計算 ON）。`prices_include_tax_disabled`を混ぜない。
		update_option( 'woocommerce_calc_taxes', 'yes' );
		update_option( 'woocommerce_prices_include_tax', 'yes' );

		\WC_Tax::delete_tax_class_by( 'slug', 'reduced-rate' );
		$japanese = \WC_Tax::create_tax_class( '軽減税' );
		$this->assertIsArray( $japanese );
		\WC_Tax::_insert_tax_rate(
			[
				'tax_rate_country' => 'JP',
				'tax_rate_state'   => '',
				'tax_rate'         => '8.0000',
				'tax_rate_name'    => 'JP Reduced',
				'tax_rate_class'   => $japanese['slug'],
			]
		);

		$product = new CanonicalProduct( 'P', 'SKU-33', '108', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '33' ], true, [], null, CanonicalProduct::TAX_CLASS_REDUCED );
		$writer  = $this->make_writer();

		$this->assertSame( [], $writer->validate( $product, null )->warnings );

		$result = $writer->write( $product, null );

		$this->assertSame( $japanese['slug'], wc_get_product( $result->local_id )->get_tax_class() );
		$this->assertSame( [], $result->warnings );
		$this->assertTrue( $result->fully_resolved );
	}

	/**
	 * D26: 軽減税率の商品を入れる税区分が無い（8% の税区分も、税率の無い既定の軽減税率の税区分も無い）ときは、止めずに標準へ倒して
	 * 警告し（dry-run にも出る）、checksum を保存しない（税区分と税率を作ってから取り込み直せば直る）。
	 */
	public function test_reduced_rate_product_without_a_reduced_class_is_not_cached(): void {
		// 日本の一般的な構成（税込入力・税計算 ON）。`prices_include_tax_disabled`を混ぜない。
		update_option( 'woocommerce_calc_taxes', 'yes' );
		update_option( 'woocommerce_prices_include_tax', 'yes' );

		\WC_Tax::delete_tax_class_by( 'slug', 'reduced-rate' );

		$product = new CanonicalProduct( 'P', 'SKU-34', '108', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '34' ], true, [], null, CanonicalProduct::TAX_CLASS_REDUCED );
		$writer  = $this->make_writer();

		$this->assertContains( WarningCode::REDUCED_TAX_CLASS_NOT_FOUND, $writer->validate( $product, null )->warnings );

		$result = $writer->write( $product, null );

		$this->assertSame( '', wc_get_product( $result->local_id )->get_tax_class() );
		$this->assertSame( [ WarningCode::REDUCED_TAX_CLASS_NOT_FOUND ], $result->warnings );
		$this->assertFalse( $result->fully_resolved );
	}

	/**
	 * 税率の無い既定の軽減税率の税区分に入れた場合（新しい店舗）は checksum を保存する（その税区分に税率を足せば、取り込み直さなくても正しくなる）。
	 */
	public function test_reduced_rate_product_in_a_default_class_without_rates_is_cached(): void {
		// 日本の一般的な構成（税込入力・税計算 ON）。`prices_include_tax_disabled`を混ぜない。
		update_option( 'woocommerce_calc_taxes', 'yes' );
		update_option( 'woocommerce_prices_include_tax', 'yes' );

		$product = new CanonicalProduct( 'P', 'SKU-35', '108', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '35' ], true, [], null, CanonicalProduct::TAX_CLASS_REDUCED );

		$result = $this->make_writer()->write( $product, null );

		$this->assertSame( [ WarningCode::with_detail( WarningCode::TAX_RATES_NOT_CONFIGURED, 'reduced-rate' ) ], $result->warnings );
		$this->assertTrue( $result->fully_resolved );
	}

	public function test_weight_is_converted_from_grams_to_store_unit(): void {
		update_option( 'woocommerce_weight_unit', 'kg' );

		$product = new CanonicalProduct( 'P', 'SKU-3', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '3' ], true, [], 1500 );

		$result     = $this->make_writer()->write( $product, null );
		$wc_product = wc_get_product( $result->local_id );

		$this->assertSame( '1.5', $wc_product->get_weight() );
	}

	public function test_weight_is_cleared_when_no_longer_present(): void {
		// few_num/low_stock_amountと同じ理由: 再同期でASP側が重量を送らなくなった場合、
		// 古い重量がpostmetaに残り続けず明示的にクリアされることを確認する。
		$with_weight = new CanonicalProduct( 'P', 'SKU-31', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '31' ], true, [], 1500 );
		$first       = $this->make_writer()->write( $with_weight, null );

		$product = wc_get_product( $first->local_id );
		$this->assertNotSame( '', $product->get_weight() );

		$without_weight = new CanonicalProduct( 'P', 'SKU-31', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '31' ] );
		$second         = $this->make_writer()->write( $without_weight, $first->local_id );

		$updated = wc_get_product( $second->local_id );
		$this->assertSame( '', $updated->get_weight() );
	}

	public function test_sku_conflict_falls_back_to_empty_sku_and_warns(): void {
		$existing = new CanonicalProduct( 'Existing', 'DUP-SKU', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => 'existing' ] );
		$this->make_writer()->write( $existing, null );

		$product = new CanonicalProduct( 'New', 'DUP-SKU', '200', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => 'new' ] );
		$result  = $this->make_writer()->write( $product, null );

		$wc_product = wc_get_product( $result->local_id );
		$this->assertSame( '', $wc_product->get_sku() );
		$this->assertSame( 'DUP-SKU', get_post_meta( $result->local_id, '_cbjp_original_sku', true ) );
		$this->assertContains( WarningCode::with_detail( WarningCode::SKU_DUPLICATE, 'DUP-SKU' ), $result->warnings );
	}

	public function test_few_num_maps_to_native_low_stock_amount_and_clears_when_removed(): void {
		// `few_num`はWoo標準の`low_stock_amount`にも反映する。再同期でASP側の設定が
		// 解除された（extrasからfew_numが消えた）場合、古い閾値がpostmetaに残り続けず
		// 明示的にクリアされることを確認する。
		// `WC_Product::validate_props()`は`manage_stock`がfalseの場合`save()`の度に
		// `low_stock_amount`を強制的に`''`へリセットする（`stock_status`の上書きと同じ
		// WooCommerce自身の仕様）ため、この検証には在庫数量ありの管理対象商品が必要。
		$with_few_num = new CanonicalProduct(
			'P',
			'SKU-30',
			'100',
			null,
			null,
			[],
			[],
			[],
			[],
			20,
			'publish',
			[
				'remote_id' => '30',
				'few_num'   => 5,
			]
		);
		$first        = $this->make_writer()->write( $with_few_num, null );

		$product = wc_get_product( $first->local_id );
		$this->assertSame( 5, $product->get_low_stock_amount() );

		$without_few_num = new CanonicalProduct( 'P', 'SKU-30', '100', null, null, [], [], [], [], 20, 'publish', [ 'remote_id' => '30' ] );
		$second          = $this->make_writer()->write( $without_few_num, $first->local_id );

		$updated = wc_get_product( $second->local_id );
		$this->assertSame( '', $updated->get_low_stock_amount() );
	}

	public function test_resolves_categories_and_tags_via_mapping(): void {
		$category_term_id = wp_insert_term( 'Cat', 'product_cat' )['term_id'];
		$tag_term_id      = wp_insert_term( 'Tag', 'product_tag' )['term_id'];
		$this->seed_mapping( 'colorme', 'category', '10', $category_term_id );
		$this->seed_mapping( 'colorme', 'tag', '20', $tag_term_id );

		$product = new CanonicalProduct( 'P', 'SKU-4', '100', null, null, [], [], [], [ '10' ], null, 'publish', [ 'remote_id' => '4' ], true, [ '20' ] );
		$result  = $this->make_writer()->write( $product, null );

		$wc_product = wc_get_product( $result->local_id );
		$this->assertContains( $category_term_id, $wc_product->get_category_ids() );
		$this->assertContains( $tag_term_id, $wc_product->get_tag_ids() );
	}

	public function test_unresolved_category_ref_warns(): void {
		$product = new CanonicalProduct( 'P', 'SKU-5', '100', null, null, [], [], [], [ '999' ], null, 'publish', [ 'remote_id' => '5' ] );
		$result  = $this->make_writer()->write( $product, null );

		$this->assertContains( WarningCode::with_detail( WarningCode::CATEGORY_REF_UNRESOLVED, '999' ), $result->warnings );
	}

	public function test_re_run_updates_existing_product_instead_of_duplicating(): void {
		$product = new CanonicalProduct( 'P', 'SKU-6', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '6' ] );
		$first   = $this->make_writer()->write( $product, null );

		$updated = new CanonicalProduct( 'P Updated', 'SKU-6', '200', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '6' ] );
		$second  = $this->make_writer()->write( $updated, $first->local_id );

		$this->assertSame( $first->local_id, $second->local_id );
		$this->assertSame( WriteResult::OPERATION_UPDATED, $second->operation );

		$wc_product = wc_get_product( $first->local_id );
		$this->assertSame( 'P Updated', $wc_product->get_name() );
		$this->assertSame( '200', $wc_product->get_regular_price() );
	}

	public function test_variable_product_created_with_variations(): void {
		$product = new CanonicalProduct(
			'Shirt',
			null,
			'0',
			null,
			null,
			[],
			[
				[
					'remote_id'     => 'v1',
					'sku'           => 'SHIRT-S',
					'option1_name'  => 'Size',
					'option1_value' => 'S',
					'price'         => '2000',
					'stock'         => 5,
				],
				[
					'remote_id'     => 'v2',
					'sku'           => 'SHIRT-M',
					'option1_name'  => 'Size',
					'option1_value' => 'M',
					'price'         => '2000',
					'stock'         => 3,
				],
			],
			[],
			[],
			null,
			'publish',
			[ 'remote_id' => '7' ]
		);

		$result = $this->make_writer()->write( $product, null );

		$wc_product = wc_get_product( $result->local_id );
		$this->assertInstanceOf( WC_Product_Variable::class, $wc_product );
		$this->assertCount( 2, $wc_product->get_children() );

		$variation_id = $this->mappings->find_local_id( 'colorme', 'variant', 'v1' );
		$this->assertNotNull( $variation_id );

		$variation = wc_get_product( $variation_id );
		$this->assertSame( 'SHIRT-S', $variation->get_sku() );
		$this->assertSame( '2000', $variation->get_regular_price() );
		$this->assertSame( 5, $variation->get_stock_quantity() );
	}

	/**
	 * 商品ページを WooCommerce のテンプレートで描く（`global $product` を差し替える）。
	 *
	 * @param array<string,mixed> $args
	 */
	private function render_product_template( int $product_id, string $template, array $args = [] ): string {
		$previous = $GLOBALS['product'] ?? null;
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce のテンプレートは `global $product` を読む（テストの間だけ差し替えて戻す）。
		$GLOBALS['product'] = wc_get_product( $product_id );

		try {
			return wc_get_template_html( $template, $args );
		} finally {
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- 差し替えた値を戻す。
			$GLOBALS['product'] = $previous;
		}
	}

	/**
	 * R3-5b: WooCommerce は SKU（`single-product/meta.php`）をエスケープせずに出すので、ASP の型番のタグを保存しない（`wc_clean()`）。
	 */
	public function test_markup_in_the_sku_is_not_rendered_on_the_product_page(): void {
		$product = new CanonicalProduct( 'Mug', '<script>alert(1)</script>MUG-1<b>x</b>', '1000', null, null, [], [], [], [], 1, 'publish', [ 'remote_id' => '81' ] );

		$result = $this->make_writer()->write( $product, null );

		$this->assertSame( 'MUG-1x', wc_get_product( $result->local_id )->get_sku() );

		$html = $this->render_product_template( $result->local_id, 'single-product/meta.php' );

		$this->assertStringContainsString( 'MUG-1x', $html );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( '<b>', $html );
	}

	/**
	 * R3-5b: 可変商品のテンプレート（`single-product/add-to-cart/variable.php`）は軸の名前をエスケープせずに出す。属性の名前は実体参照で
	 * 保存し、変換後の名前でバリエーションの属性を結ぶ（`<` を含む名前は変換の前後で `sanitize_title()` が変わる）。
	 */
	public function test_markup_in_attribute_names_is_shown_as_text_and_variations_still_match(): void {
		$axis   = 'Size<script>alert(1)</script>';
		$option = '<img src=x onerror=alert(2)>Material & Care';

		$product = new CanonicalProduct(
			'Shirt',
			null,
			'0',
			null,
			null,
			[],
			[
				[
					'remote_id'     => 'xv1',
					'sku'           => 'XS-1',
					'option1_name'  => $axis,
					'option1_value' => 'S',
					'price'         => '2000',
					'stock'         => 5,
				],
				[
					'remote_id'     => 'xv2',
					'sku'           => 'XS-2',
					'option1_name'  => $axis,
					'option1_value' => 'M',
					'price'         => '2000',
					'stock'         => 3,
				],
			],
			[
				[
					'name'   => $option,
					'values' => [ 'Cotton' ],
				],
			],
			[],
			null,
			'publish',
			[ 'remote_id' => '82' ]
		);

		$result     = $this->make_writer()->write( $product, null );
		$wc_product = wc_get_product( $result->local_id );

		$this->assertInstanceOf( WC_Product_Variable::class, $wc_product );

		$names = array_map( static fn ( $attribute ) => $attribute->get_name(), array_values( $wc_product->get_attributes() ) );
		$this->assertSame( [ HtmlText::from_plain( $axis ), HtmlText::from_plain( $option ) ], $names );

		foreach ( $names as $name ) {
			$this->assertStringNotContainsString( '<', $name );
		}

		// バリエーションの属性のキーは保存した軸の名前から作られ、商品の属性と一致する（店頭で選べる）。
		$available = $wc_product->get_available_variations();
		$this->assertCount( 2, $available );

		foreach ( $available as $variation ) {
			$this->assertSame( [ 'attribute_' . sanitize_title( HtmlText::from_plain( $axis ) ) ], array_keys( $variation['attributes'] ) );
		}

		$html = $this->render_product_template(
			$result->local_id,
			'single-product/add-to-cart/variable.php',
			[
				'available_variations' => $available,
				'attributes'           => $wc_product->get_variation_attributes(),
				'selected_attributes'  => $wc_product->get_default_attributes(),
			]
		);

		$this->assertStringContainsString( 'Size&lt;script&gt;', $html );
		$this->assertStringNotContainsString( '<script>alert(1)', $html );
	}

	public function test_attribute_name_collision_is_detected_with_entities_and_reported_in_plain_text(): void {
		$product = new CanonicalProduct(
			'Shirt',
			null,
			'0',
			null,
			null,
			[],
			[
				[
					'remote_id'     => 'cv1',
					'option1_name'  => 'S&M',
					'option1_value' => 'S',
					'price'         => '2000',
					'stock'         => 1,
				],
			],
			[
				[
					'name'   => 'S&M',
					'values' => [ 'x' ],
				],
			],
			[],
			null,
			'publish',
			[ 'remote_id' => '83' ]
		);

		$result = $this->make_writer()->write( $product, null );

		$this->assertContains( WarningCode::with_detail( WarningCode::ATTRIBUTE_NAME_COLLISION, 'S&M' ), $result->warnings );
		$this->assertCount( 1, wc_get_product( $result->local_id )->get_attributes() );
	}

	public function test_variable_product_with_only_option2_populated_uses_option2_value(): void {
		// ColorMeのoption1/option2は独立フィールドで、全variantでoption1_nameがnullかつ
		// option2_nameのみ存在するケースが構造的にありうる。`variation_axis_names()`が
		// null軸を`array_values()`で詰め直すと、option2がキー0へ繰り上がり、
		// `axis_values()`/`VariationWriter::variation_attributes()`が誤ってoption1_value
		// （常にnull）を読んでしまい、variationが区別できなくなる不具合を防ぐ回帰テスト。
		$product = new CanonicalProduct(
			'Mug',
			null,
			'0',
			null,
			null,
			[],
			[
				[
					'remote_id'     => 'v1',
					'sku'           => 'MUG-RED',
					'option1_name'  => null,
					'option1_value' => null,
					'option2_name'  => 'Color',
					'option2_value' => 'Red',
					'price'         => '1500',
					'stock'         => 4,
				],
				[
					'remote_id'     => 'v2',
					'sku'           => 'MUG-BLUE',
					'option1_name'  => null,
					'option1_value' => null,
					'option2_name'  => 'Color',
					'option2_value' => 'Blue',
					'price'         => '1500',
					'stock'         => 2,
				],
			],
			[],
			[],
			null,
			'publish',
			[ 'remote_id' => '15' ]
		);

		$result     = $this->make_writer()->write( $product, null );
		$wc_product = wc_get_product( $result->local_id );
		$this->assertInstanceOf( WC_Product_Variable::class, $wc_product );

		$variation_id = $this->mappings->find_local_id( 'colorme', 'variant', 'v1' );
		$variation    = wc_get_product( $variation_id );

		$attributes = $variation->get_attributes();
		$this->assertSame( [ 'color' => 'Red' ], $attributes );
	}

	public function test_simple_to_variable_type_change_preserves_id(): void {
		$simple = new CanonicalProduct( 'P', 'SKU-8', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '8' ] );
		$first  = $this->make_writer()->write( $simple, null );

		$variable = new CanonicalProduct(
			'P',
			null,
			'0',
			null,
			null,
			[],
			[
				[
					'remote_id'     => 'v1',
					'sku'           => 'P-A',
					'option1_name'  => 'Color',
					'option1_value' => 'Red',
					'price'         => '100',
					'stock'         => 1,
				],
			],
			[],
			[],
			null,
			'publish',
			[ 'remote_id' => '8' ]
		);

		$second = $this->make_writer()->write( $variable, $first->local_id );

		$this->assertSame( $first->local_id, $second->local_id );
		$this->assertInstanceOf( WC_Product_Variable::class, wc_get_product( $second->local_id ) );
	}

	public function test_simple_to_variable_type_change_clears_stale_stock_management(): void {
		// simple商品時代の`manage_stock=true`+実数量がpostmetaに残ったままだと、variation側の
		// 在庫管理と競合する。`WC_Product_Variable::sync()`は`_price`/`_stock_status`は
		// 子から再計算するが`manage_stock`/`_stock`（数量）は対象外のため、ProductWriter側で
		// 明示的にクリアしないと型変更後も残り続けることを確認する。
		$simple = new CanonicalProduct( 'P', 'SKU-9', '100', null, null, [], [], [], [], 7, 'publish', [ 'remote_id' => '9' ] );
		$first  = $this->make_writer()->write( $simple, null );

		$simple_product = wc_get_product( $first->local_id );
		$this->assertTrue( $simple_product->get_manage_stock() );
		$this->assertSame( 7, $simple_product->get_stock_quantity() );

		$variable = new CanonicalProduct(
			'P',
			null,
			'0',
			null,
			null,
			[],
			[
				[
					'remote_id'     => 'v2',
					'sku'           => 'P-B',
					'option1_name'  => 'Color',
					'option1_value' => 'Blue',
					'price'         => '100',
					'stock'         => 1,
				],
			],
			[],
			[],
			null,
			'publish',
			[ 'remote_id' => '9' ]
		);

		$second = $this->make_writer()->write( $variable, $first->local_id );

		$variable_product = wc_get_product( $second->local_id );
		$this->assertInstanceOf( WC_Product_Variable::class, $variable_product );
		$this->assertFalse( $variable_product->get_manage_stock() );
	}

	public function test_variable_to_simple_type_change_removes_orphaned_variations(): void {
		$variable     = new CanonicalProduct(
			'P',
			null,
			'0',
			null,
			null,
			[],
			[
				[
					'remote_id'     => 'v1',
					'sku'           => 'P-A',
					'option1_name'  => 'Color',
					'option1_value' => 'Red',
					'price'         => '100',
					'stock'         => 1,
				],
			],
			[],
			[],
			null,
			'publish',
			[ 'remote_id' => '9' ]
		);
		$first        = $this->make_writer()->write( $variable, null );
		$variation_id = $this->mappings->find_local_id( 'colorme', 'variant', 'v1' );
		$this->assertNotNull( $variation_id );

		$simple = new CanonicalProduct( 'P', 'SKU-9', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '9' ] );
		$second = $this->make_writer()->write( $simple, $first->local_id );

		$this->assertSame( $first->local_id, $second->local_id );
		$product = wc_get_product( $second->local_id );
		$this->assertNotInstanceOf( WC_Product_Variable::class, $product );

		// 旧variationは削除され、mappingも掃除されている。
		// `wc_get_product()`は削除済みvariationに対しても空のオブジェクトを返すことがある
		// （`WC_Product_Variation_Data_Store_CPT::read()`は投稿が無くても例外を投げず
		// 早期リターンするだけのため）、投稿自体の存在有無で判定する。
		$this->assertNull( get_post( $variation_id ) );
		$this->assertNull( $this->mappings->find_local_id( 'colorme', 'variant', 'v1' ) );
	}

	public function test_exception_during_variation_sync_deletes_orphaned_new_product(): void {
		$product = new CanonicalProduct(
			'Shirt',
			null,
			'0',
			null,
			null,
			[],
			[
				[
					'remote_id'     => 'v1',
					'sku'           => 'SHIRT-S',
					'option1_name'  => 'Size',
					'option1_value' => 'S',
					'price'         => '2000',
					'stock'         => 5,
				],
			],
			[],
			[],
			null,
			'publish',
			[ 'remote_id' => '20' ]
		);

		$blow_up_on_variation_save = static function ( $saved_product ) {
			if ( 'variation' === $saved_product->get_type() ) {
				throw new \RuntimeException( 'simulated variation save failure' );
			}
		};
		add_action( 'woocommerce_before_product_object_save', $blow_up_on_variation_save );

		try {
			$threw = false;

			try {
				$this->make_writer()->write( $product, null );
			} catch ( \RuntimeException $e ) {
				$threw = true;
				$this->assertSame( 'simulated variation save failure', $e->getMessage() );
			}

			$this->assertTrue( $threw, 'Expected the simulated exception to propagate.' );
		} finally {
			remove_action( 'woocommerce_before_product_object_save', $blow_up_on_variation_save );
		}

		// 途中で失敗した新規商品の親レコードが削除されており、孤立商品が残っていないことを確認する。
		$this->assertCount( 0, wc_get_products( [ 'limit' => -1 ] ) );
	}

	public function test_exception_during_initial_product_save_deletes_orphaned_new_product(): void {
		// `WC_Product::save()`自体（`wp_insert_post()`後に発火する`woocommerce_new_product`等の
		// フック）で例外が起きた場合も、`save()`をtry/catch外で呼んでいると孤立商品post
		// （mapping無し）が残ってしまう。
		$product = new CanonicalProduct( 'P', 'SKU-40', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '40' ] );

		$blow_up_after_insert = static function (): void {
			throw new \RuntimeException( 'simulated post-save hook failure' );
		};
		add_action( 'woocommerce_new_product', $blow_up_after_insert );

		try {
			$threw = false;

			try {
				$this->make_writer()->write( $product, null );
			} catch ( \RuntimeException $e ) {
				$threw = true;
				$this->assertSame( 'simulated post-save hook failure', $e->getMessage() );
			}

			$this->assertTrue( $threw, 'Expected the simulated exception to propagate.' );
		} finally {
			remove_action( 'woocommerce_new_product', $blow_up_after_insert );
		}

		$this->assertCount( 0, wc_get_products( [ 'limit' => -1 ] ) );
	}

	public function test_category_ref_pointing_to_deleted_term_is_treated_as_unresolved(): void {
		// カテゴリが空のまま保存すると、WooCommerceは`default_product_cat`が指すタームを自動付与する
		// （`WC_Product_Data_Store_CPT::update_terms()`）。既定の「未分類」（bootstrapの
		// `WC_Install::install()`が作成）は、WPテストスイートが各クラス終了時に呼ぶ
		// `_delete_all_data()`（term_id=1以外を削除してCOMMIT。optionは残す）で消えるため、実在するのは
		// プロセス最初のテストクラスの間だけで、このテストが先頭クラスで走ると`[15]`になっていた
		// （issue #63）。自動付与を無効にして、実行順に依存せず`[]`になる状態へ固定する（実測: 0/''/
		// optionなし/存在しないIDは全て`[]`）。なお`wp_set_post_terms()`は存在しないIDを読み飛ばすため、
		// `[]`のアサーション自体は削除済みIDを未解決扱いにしたかを判別できない。それは警告と
		// `fully_resolved`のアサーションが担う。
		update_option( 'default_product_cat', 0 );

		$category_term_id = wp_insert_term( 'Cat', 'product_cat' )['term_id'];
		$this->seed_mapping( 'colorme', 'category', '10', $category_term_id );
		wp_delete_term( $category_term_id, 'product_cat' );

		$product = new CanonicalProduct( 'P', 'SKU-13', '100', null, null, [], [], [], [ '10' ], null, 'publish', [ 'remote_id' => '13' ] );
		$result  = $this->make_writer()->write( $product, null );

		$wc_product = wc_get_product( $result->local_id );
		$this->assertSame( [], $wc_product->get_category_ids() );
		$this->assertContains( WarningCode::with_detail( WarningCode::CATEGORY_REF_UNRESOLVED, '10' ), $result->warnings );
		// `Importer::process_items()`はfully_resolved=falseの結果に対してchecksumを
		// キャッシュしない（category参照が後から解決可能になった場合に再試行するため）。
		$this->assertFalse( $result->fully_resolved );
	}

	public function test_fully_resolved_defaults_to_true_when_no_references_are_unresolved(): void {
		$product = new CanonicalProduct( 'P', 'SKU-14', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '14' ] );
		$result  = $this->make_writer()->write( $product, null );

		$this->assertTrue( $result->fully_resolved );
	}

	public function test_sale_price_below_regular_is_applied(): void {
		$product = new CanonicalProduct( 'P', 'SKU-11', '1000', '800', null, [], [], [], [], null, 'publish', [ 'remote_id' => '11' ] );

		$result     = $this->make_writer()->write( $product, null );
		$wc_product = wc_get_product( $result->local_id );

		$this->assertSame( '800', $wc_product->get_sale_price() );
		$this->assertSame( '800', $wc_product->get_price() );
	}

	public function test_sale_price_not_below_regular_price_is_ignored(): void {
		// `CanonicalProduct::$sale_price`が通常価格以上・非数値の場合、そのまま適用すると
		// 誤って割引が効く/エラーになるリスクがあるため、セールなし扱いにフォールバックする
		// （WooCommerce自身のREST/管理画面バリデーションと同じ振る舞い）。
		$product = new CanonicalProduct( 'P', 'SKU-12', '1000', '1200', null, [], [], [], [], null, 'publish', [ 'remote_id' => '12' ] );

		$result     = $this->make_writer()->write( $product, null );
		$wc_product = wc_get_product( $result->local_id );

		$this->assertSame( '', $wc_product->get_sale_price() );
		$this->assertSame( '1000', $wc_product->get_price() );
	}

	public function test_negative_sale_price_is_ignored(): void {
		// 負のセール価格は「非数値」「通常価格以上」いずれの既存ガードにも掛からず
		// すり抜けてしまっていた（-10 < 1000 は真のため）。0以下も無効値として扱う。
		$product = new CanonicalProduct( 'P', 'SKU-16', '1000', '-10', null, [], [], [], [], null, 'publish', [ 'remote_id' => '16' ] );

		$result     = $this->make_writer()->write( $product, null );
		$wc_product = wc_get_product( $result->local_id );

		$this->assertSame( '', $wc_product->get_sale_price() );
		$this->assertSame( '1000', $wc_product->get_price() );
	}

	public function test_negative_sale_price_is_rejected_with_warning(): void {
		// 拒否された値が存在したこと自体が結果レポートから追跡できるよう、警告が
		// 積まれることを確認する（他の同種フェイルクローズ分岐と同じ規約）。
		$product = new CanonicalProduct( 'P', 'SKU-18', '1000', '-10', null, [], [], [], [], null, 'publish', [ 'remote_id' => '18' ] );

		$result = $this->make_writer()->write( $product, null );

		$this->assertContains( WarningCode::with_detail( WarningCode::SALE_PRICE_INVALID, '-10' ), $result->warnings );
	}

	public function test_negative_regular_price_is_not_applied(): void {
		// `wc_format_decimal()`は符号を検証しないため、負の価格をそのまま`set_regular_price()`
		// に渡すとマイナス価格の商品が公開されてしまう金銭的リスクがある。
		$product = new CanonicalProduct( 'P', 'SKU-19', '-100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '19' ] );

		$result     = $this->make_writer()->write( $product, null );
		$wc_product = wc_get_product( $result->local_id );

		$this->assertSame( '', $wc_product->get_regular_price() );
		$this->assertContains( WarningCode::with_detail( WarningCode::PRODUCT_PRICE_INVALID, '-100' ), $result->warnings );
	}

	public function test_non_numeric_regular_price_is_not_applied(): void {
		$product = new CanonicalProduct( 'P', 'SKU-20', 'not-a-price', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '20' ] );

		$result     = $this->make_writer()->write( $product, null );
		$wc_product = wc_get_product( $result->local_id );

		$this->assertSame( '', $wc_product->get_regular_price() );
		$this->assertContains( WarningCode::with_detail( WarningCode::PRODUCT_PRICE_INVALID, 'not-a-price' ), $result->warnings );
	}

	public function test_zero_regular_price_is_accepted_as_a_free_product(): void {
		// 0は正規の無料商品として許可する（拒否対象は非数値・負の値のみ）。
		$product = new CanonicalProduct( 'P', 'SKU-21', '0', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '21' ] );

		$result     = $this->make_writer()->write( $product, null );
		$wc_product = wc_get_product( $result->local_id );

		$this->assertSame( '0', $wc_product->get_regular_price() );
		$this->assertEmpty(
			array_filter( $result->warnings, static fn ( string $w ): bool => str_starts_with( $w, WarningCode::PRODUCT_PRICE_INVALID ) )
		);
	}

	public function test_stale_existing_local_id_falls_back_to_create(): void {
		// mappingsが指す商品IDが手動削除等で既に存在しない場合を模擬する
		// （実在しない商品IDを直接existing_local_idとして渡す）。
		$product = new CanonicalProduct( 'P', 'SKU-10', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '10' ] );

		$result = $this->make_writer()->write( $product, 999999 );

		$this->assertSame( WriteResult::OPERATION_CREATED, $result->operation );
		$this->assertNotSame( 999999, $result->local_id );

		$wc_product = wc_get_product( $result->local_id );
		$this->assertInstanceOf( \WC_Product::class, $wc_product );
		$this->assertSame( 'P', $wc_product->get_name() );
	}

	public function test_stale_id_fallback_cleans_up_orphaned_variations_of_the_old_product(): void {
		// 親商品IDが手動削除等で既に存在しない場合でも、その旧IDに紐づいたまま残っていた
		// 孤立variationが掃除されることを確認する。`wp_delete_post()`経由の削除は
		// WooCommerceが子variationを自動カスケード削除するため、それを経由しない削除
		// （直接DB操作・別プラグイン等）を`$wpdb->delete()`で模擬する。
		$parent = new WC_Product_Variable();
		$parent->set_name( 'Old parent' );
		$parent_id = $parent->save();

		$orphaned_variation = new WC_Product_Variation();
		$orphaned_variation->set_parent_id( $parent_id );
		$orphaned_variation->update_meta_data( '_cbjp_platform', 'colorme' );
		$orphaned_variation->update_meta_data( '_cbjp_remote_id', 'v1' );
		$variation_id = $orphaned_variation->save();
		$this->seed_mapping( 'colorme', 'variant', 'v1', $variation_id );

		global $wpdb;
		$wpdb->delete( $wpdb->posts, [ 'ID' => $parent_id ] );
		clean_post_cache( $parent_id );

		$product = new CanonicalProduct( 'P', 'SKU-23', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '23' ] );
		$result  = $this->make_writer()->write( $product, $parent_id );

		$this->assertNotSame( $parent_id, $result->local_id );
		$this->assertNull( get_post( $variation_id ) );
		$this->assertNull( $this->mappings->find_local_id( 'colorme', 'variant', 'v1' ) );
	}

	public function test_save_failure_bails_out_before_touching_variations(): void {
		// 保存がDB障害等で0を返した場合、WCは例外を投げず黙って未設定のIDのまま返す。
		// その状態でバリエーション同期を走らせると親ID 0の孤立バリエーションを作りかねない
		// ため、ここで打ち切ることを確認する。
		$blocker = static function ( $maybe_empty, $postarr ) {
			return 'product' === ( $postarr['post_type'] ?? null ) ? true : $maybe_empty;
		};
		add_filter( 'wp_insert_post_empty_content', $blocker, 10, 2 );

		try {
			$product = new CanonicalProduct( 'P', 'SKU-14', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '14' ] );
			$result  = $this->make_writer()->write( $product, null );
		} finally {
			remove_filter( 'wp_insert_post_empty_content', $blocker, 10 );
		}

		$this->assertSame( 0, $result->local_id );
		$this->assertSame( WriteResult::OPERATION_SKIPPED, $result->operation );
		$this->assertContains( WarningCode::PRODUCT_SAVE_FAILED, $result->warnings );
	}

	public function test_gallery_images_from_another_platform_are_preserved(): void {
		// D16のリンク再構築ツール等で複数プラットフォームが同一Woo商品を共有しうる。
		// `_cbjp_source_url`の有無だけでギャラリー保持を判定すると、別プラットフォームが
		// 過去に取り込んだ画像も「このwriterが取り込んだもの」と誤認され、今回のASP側
		// 画像リストに無いという理由で消されてしまう。プラットフォームでスコープして
		// 他プラットフォームの画像は残ることを確認する。
		$this->stub_image_http();

		$colorme_product = new CanonicalProduct(
			'P',
			'SKU-17',
			'100',
			null,
			null,
			[
				[
					'src'      => 'https://example.test/colorme-main.png',
					'position' => 0,
				],
				[
					'src'      => 'https://example.test/colorme-gallery.png',
					'position' => 1,
				],
			],
			[],
			[],
			[],
			null,
			'publish',
			[ 'remote_id' => '17' ]
		);
		$first           = $this->make_writer( 'colorme' )->write( $colorme_product, null );

		$preserved_id = $this->find_attachment_by_source_url( 'https://example.test/colorme-gallery.png' );
		$this->assertGreaterThan( 0, $preserved_id );

		$makeshop_product = new CanonicalProduct(
			'P',
			'SKU-17-mk',
			'100',
			null,
			null,
			[
				[
					'src'      => 'https://example.test/makeshop-main.png',
					'position' => 0,
				],
			],
			[],
			[],
			[],
			null,
			'publish',
			[ 'remote_id' => '17-mk' ]
		);
		$this->make_writer( 'makeshop' )->write( $makeshop_product, $first->local_id );

		$wc_product = wc_get_product( $first->local_id );
		$this->assertContains( $preserved_id, $wc_product->get_gallery_image_ids() );
	}

	public function test_own_images_are_cleared_when_asp_removes_all_images_but_other_platforms_are_preserved(): void {
		// weight/few_num/sort等と同じclear-on-nullの規約: ASP側で商品画像が全て削除された
		// 場合も、以前このプラグインが取り込んだメイン画像/ギャラリーを残し続けない。
		// ただし他プラットフォームが取り込んだ画像・店舗が手動追加した画像は保護する。
		$this->stub_image_http();

		$colorme_product = new CanonicalProduct(
			'P',
			'SKU-18',
			'100',
			null,
			null,
			[
				[
					'src'      => 'https://example.test/colorme-main-18.png',
					'position' => 0,
				],
				[
					'src'      => 'https://example.test/colorme-gallery-18.png',
					'position' => 1,
				],
			],
			[],
			[],
			[],
			null,
			'publish',
			[ 'remote_id' => '18' ]
		);
		$first           = $this->make_writer( 'colorme' )->write( $colorme_product, null );

		// 他プラットフォームが取り込んだギャラリー画像を模擬する（メイン画像は「常に最後に
		// 書いたプラットフォームの値を反映する」既存の仕様上、writer経由の書込では
		// この検証に必要な「colorme由来のメイン画像がまだ残っている」状態を作れないため、
		// gallery_image_idsへ直接追加する）。
		$other_platform_id = self::factory()->attachment->create();
		update_post_meta( $other_platform_id, '_cbjp_source_url', 'https://example.test/makeshop-gallery-18.png' );
		update_post_meta( $other_platform_id, '_cbjp_platform', 'makeshop' );
		$product_before = wc_get_product( $first->local_id );
		$product_before->set_gallery_image_ids( array_merge( $product_before->get_gallery_image_ids(), [ $other_platform_id ] ) );
		$product_before->save();

		// colorme側でASPが画像を全て削除した状態を再同期する。
		$resynced = new CanonicalProduct(
			'P',
			'SKU-18',
			'100',
			null,
			null,
			[],
			[],
			[],
			[],
			null,
			'publish',
			[ 'remote_id' => '18' ]
		);
		$this->make_writer( 'colorme' )->write( $resynced, $first->local_id );

		$wc_product = wc_get_product( $first->local_id );
		$this->assertSame( '', $wc_product->get_image_id() );
		$this->assertContains( $other_platform_id, $wc_product->get_gallery_image_ids() );
	}

	// --- 保存結果をランナー（kses の有無）に依存させない（issue #99）

	/**
	 * Action Scheduler のジョブを処理するユーザーを再現する。`cron` は WP-Cron（未ログイン。`set_current_user` の
	 * `kses_init()` が kses を登録する）、`admin` は管理画面から動く非同期ランナー（unfiltered_html あり。kses なし）。
	 * 前提が崩れると比較が無意味になるので、kses の登録状態も確かめる。
	 */
	private function act_as_runner( string $runner ): void {
		if ( 'cron' === $runner ) {
			wp_set_current_user( 0 );
			$this->assertNotFalse( has_filter( 'title_save_pre', 'wp_filter_kses' ), '前提: 未ログインでは kses が有効' );

			return;
		}

		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		$this->assertFalse( has_filter( 'title_save_pre', 'wp_filter_kses' ), '前提: 管理者は unfiltered_html で kses なし' );
	}

	private function stored_post_field( int $post_id, string $field ): string {
		clean_post_cache( $post_id );

		return (string) get_post_field( $field, $post_id, 'raw' );
	}

	/**
	 * @return array<string,array{0:string}>
	 */
	public static function names_that_kses_would_change(): array {
		return [
			'ampersand and unknown tag' => [ 'Tom & Jerry <set>' ],
			'lone angle brackets'       => [ 'x > y < z' ],
			'backslashes'               => [ 'A\\B C:\\path' ],
			'literal entity text'       => [ 'A &amp; B &hearts;' ],
			'quotes'                    => [ "Men's 17\" set" ],
		];
	}

	/**
	 * @dataProvider names_that_kses_would_change
	 */
	public function test_name_is_saved_the_same_by_cron_and_admin_runners( string $name ): void {
		$titles = [];

		foreach ( [ 'cron', 'admin' ] as $index => $runner ) {
			$this->act_as_runner( $runner );
			$product = new CanonicalProduct( $name, null, '1000', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => 'name-' . $index ] );
			$result  = $this->make_writer()->write( $product, null );

			$titles[ $runner ] = $this->stored_post_field( $result->local_id, 'post_title' );
			$this->assertSame( $titles[ $runner ], wc_get_product( $result->local_id )->get_name() );
		}

		// WP 7.2 からの kses（HTML API で解析する）は `&#092;` を `&#92;` と書く（表す文字は同じ）。それ以外は完全に同じ値になる。
		$uses_html_api = ! apply_filters( 'wp_kses_force_legacy_parser', true );
		$this->assertSame( $uses_html_api ? str_replace( '&#092;', '&#92;', $titles['admin'] ) : $titles['admin'], $titles['cron'] );
		$this->assertSame( $name, HtmlText::to_plain( $titles['admin'] ), '表示どおりの文字が元の名前' );
		$this->assertSame( $name, HtmlText::to_plain( $titles['cron'] ), '表示どおりの文字が元の名前' );
	}

	/**
	 * 変換層から Writer まで通す（R3-1f）: ColorMe の名前のタグは除かれ、表示どおりの文字が実体参照で保存される（どちらのランナーでも同じ）。
	 */
	public function test_colorme_name_markup_is_removed_before_saving_by_both_runners(): void {
		$raw = current(
			array_filter(
				FixtureLoader::load( 'colorme', 'products' )['products'],
				static fn ( array $row ): bool => 192616831 === $row['id']
			)
		);
		$this->assertIsArray( $raw, '前提: フィクスチャの単純商品' );
		$raw['name'] = '<span style="color:red">送料無料</span> Tom &amp; Jerry <set>';
		$titles      = [];

		foreach ( [ 'cron', 'admin' ] as $index => $runner ) {
			$this->act_as_runner( $runner );
			$raw['id'] = 990001 + $index;
			$result    = $this->make_writer()->write( ( new ProductTransformer() )->transform( $raw ), null );

			$titles[ $runner ] = $this->stored_post_field( $result->local_id, 'post_title' );
		}

		$this->assertSame(
			[
				'cron'  => '送料無料 Tom &amp; Jerry',
				'admin' => '送料無料 Tom &amp; Jerry',
			],
			$titles
		);
	}

	/**
	 * 制御文字は kses（`wp_kses_no_null()`）が WP-Cron でだけ消すので、Writer が先に消して両方で同じにする。
	 */
	public function test_control_characters_in_the_name_are_removed_by_both_runners(): void {
		$titles = [];

		foreach ( [ 'cron', 'admin' ] as $index => $runner ) {
			$this->act_as_runner( $runner );
			$product = new CanonicalProduct( "Line\x0Bbreak\x1B", null, '1000', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => 'ctrl-' . $index ] );

			$titles[ $runner ] = $this->stored_post_field( $this->make_writer()->write( $product, null )->local_id, 'post_title' );
		}

		$this->assertSame(
			[
				'cron'  => 'Linebreak',
				'admin' => 'Linebreak',
			],
			$titles
		);
	}

	/**
	 * 更新（`wp_update_post()`）でも kses が掛かる。管理者として作った商品を WP-Cron の条件で更新しても名前が変わらない。
	 * WooCommerce は投稿の列（名前・説明・状態など）が変わったときだけ `wp_update_post()` を呼ぶので、短い説明も変えて通らせる
	 * （`WC_Product_Data_Store_CPT::update()`。価格だけの更新では保存済みの名前が kses を通らず、更新時の kses での安定性を確かめなくなる）。
	 */
	public function test_updating_under_the_other_runner_keeps_the_name(): void {
		$name    = 'Tom & Jerry <set>';
		$product = new CanonicalProduct( $name, null, '1000', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => 'name-update' ] );

		$this->act_as_runner( 'admin' );
		$created = $this->make_writer()->write( $product, null );
		$before  = $this->stored_post_field( $created->local_id, 'post_title' );

		$this->act_as_runner( 'cron' );
		$post_updates = did_action( 'post_updated' );
		$updated      = new CanonicalProduct(
			$name,
			null,
			'1200',
			null,
			null,
			[],
			[],
			[],
			[],
			null,
			'publish',
			[
				'remote_id'         => 'name-update',
				'short_description' => 'changed',
			]
		);
		$this->make_writer()->write( $updated, $created->local_id );

		$this->assertSame( 'changed', $this->stored_post_field( $created->local_id, 'post_excerpt' ), '前提: 投稿の列が更新された' );
		$this->assertGreaterThan( $post_updates, did_action( 'post_updated' ), '前提: wp_update_post() を通った' );
		$this->assertSame( $before, $this->stored_post_field( $created->local_id, 'post_title' ) );
	}

	/**
	 * バリエーションの名前は Woo が親の名前と属性の値から作る（Writer は触らない）。どちらのランナーでも読み直した名前が同じ。
	 */
	public function test_variation_names_are_the_same_by_cron_and_admin_runners(): void {
		$names = [];

		foreach ( [ 'cron', 'admin' ] as $index => $runner ) {
			$this->act_as_runner( $runner );
			$product = new CanonicalProduct(
				'Tom & Jerry <set>',
				null,
				'0',
				null,
				null,
				[],
				[
					[
						'remote_id'     => 'name-v-' . $index,
						'option1_name'  => 'Size',
						'option1_value' => 'S&M <L>',
						'price'         => '2000',
						'stock'         => 1,
					],
				],
				[],
				[],
				null,
				'publish',
				[ 'remote_id' => 'name-var-' . $index ]
			);
			$this->make_writer()->write( $product, null );

			$variation_id = $this->mappings->find_local_id( 'colorme', 'variant', 'name-v-' . $index );
			$this->assertNotNull( $variation_id );
			clean_post_cache( (int) $variation_id );
			$names[ $runner ] = wc_get_product( $variation_id )->get_name();
		}

		$this->assertSame( $names['admin'], $names['cron'] );
		$this->assertStringStartsWith( 'Tom &amp; Jerry &lt;set&gt;', $names['cron'] );
	}

	/**
	 * 説明・短い説明は Writer 自身が浄化してから保存する（アダプタが浄化していなくても、ランナーで結果が変わらない）。
	 * `<script>`・`<style>` は中身ごと除く（kses だけでは中身の JS・CSS が文字として残る。issue #101）。
	 */
	public function test_descriptions_are_saved_the_same_by_cron_and_admin_runners(): void {
		$description       = '<p>A & B <script>x()</script><iframe src="https://video.example.com/"></iframe> <a href="https://example.com/">link</a></p>';
		$short_description = 'Fish & chips <b>hot</b> <style>p{}</style>';
		$stored            = [];

		foreach ( [ 'cron', 'admin' ] as $index => $runner ) {
			$this->act_as_runner( $runner );
			$product = new CanonicalProduct(
				'P',
				null,
				'1000',
				null,
				$description,
				[],
				[],
				[],
				[],
				null,
				'publish',
				[
					'remote_id'         => 'desc-' . $index,
					'short_description' => $short_description,
				]
			);
			$result  = $this->make_writer()->write( $product, null );

			$stored[ $runner ] = [ $this->stored_post_field( $result->local_id, 'post_content' ), $this->stored_post_field( $result->local_id, 'post_excerpt' ) ];
		}

		$this->assertSame( $stored['admin'], $stored['cron'] );
		$this->assertSame( [ '<p>A &amp; B  <a href="https://example.com/">link</a></p>', 'Fish &amp; chips <b>hot</b> ' ], $stored['cron'] );
	}

	private function find_attachment_by_source_url( string $url ): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- テスト専用ヘルパー。テーブル名のみの埋め込みで値はプレースホルダー経由。
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_cbjp_source_url' AND meta_value = %s LIMIT 1", $url ) );
	}

	// --- validate()（F1-6 dry-run）

	public function test_validate_matches_write_for_new_product_without_persisting(): void {
		$product = new CanonicalProduct( 'T-Shirt', 'SKU-100', '3300', null, 'desc', [], [], [], [], 10, 'publish', [ 'remote_id' => '100' ] );

		$validation = $this->make_writer()->validate( $product, null );

		$this->assertSame( WriteResult::OPERATION_CREATED, $validation->operation );
		// テスト環境は`woocommerce_prices_include_tax`がデフォルト`no`のため
		// `PRICES_INCLUDE_TAX_DISABLED`が乗る。テストの主眼（このシナリオ固有の警告が
		// 出ないこと）とは無関係なので除外して比較する。
		$this->assertSame( [], array_diff( $validation->warnings, [ WarningCode::PRICES_INCLUDE_TAX_DISABLED ] ) );
		$this->assertSame( 0, wc_get_product_id_by_sku( 'SKU-100' ) );
	}

	public function test_validate_detects_unknown_tax_class(): void {
		$product = new CanonicalProduct( 'P', 'SKU-101', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '101' ], true, [], null, 'nonexistent-class' );

		$validation = $this->make_writer()->validate( $product, null );

		$this->assertContains( WarningCode::with_detail( WarningCode::TAX_CLASS_MISSING, 'nonexistent-class' ), $validation->warnings );
	}

	public function test_validate_detects_sku_conflict_without_creating_a_product(): void {
		$existing = new CanonicalProduct( 'Existing', 'DUP-SKU-2', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => 'existing2' ] );
		$this->make_writer()->write( $existing, null );

		$product    = new CanonicalProduct( 'New', 'DUP-SKU-2', '200', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => 'new2' ] );
		$validation = $this->make_writer()->validate( $product, null );

		$this->assertContains( WarningCode::with_detail( WarningCode::SKU_DUPLICATE, 'DUP-SKU-2' ), $validation->warnings );
		// SKUの持ち主（既存商品）は1件のまま。dry-runが2件目を作っていない。
		$this->assertSame(
			1,
			count(
				wc_get_products(
					[
						'sku'   => 'DUP-SKU-2',
						'limit' => -1,
					]
				)
			)
		);
	}

	public function test_validate_detects_unresolved_category_ref(): void {
		$product    = new CanonicalProduct( 'P', 'SKU-102', '100', null, null, [], [], [], [ '999' ], null, 'publish', [ 'remote_id' => '102' ] );
		$validation = $this->make_writer()->validate( $product, null );

		$this->assertContains( WarningCode::with_detail( WarningCode::CATEGORY_REF_UNRESOLVED, '999' ), $validation->warnings );
	}

	public function test_validate_resolves_categories_and_tags_via_mapping_without_warning(): void {
		$category_term_id = wp_insert_term( 'Cat2', 'product_cat' )['term_id'];
		$tag_term_id      = wp_insert_term( 'Tag2', 'product_tag' )['term_id'];
		$this->seed_mapping( 'colorme', 'category', '10', $category_term_id );
		$this->seed_mapping( 'colorme', 'tag', '20', $tag_term_id );

		$product    = new CanonicalProduct( 'P', 'SKU-103', '100', null, null, [], [], [], [ '10' ], null, 'publish', [ 'remote_id' => '103' ], true, [ '20' ] );
		$validation = $this->make_writer()->validate( $product, null );

		$this->assertSame( WriteResult::OPERATION_CREATED, $validation->operation );
		// テスト環境は`woocommerce_prices_include_tax`がデフォルト`no`のため
		// `PRICES_INCLUDE_TAX_DISABLED`が乗る。テストの主眼（このシナリオ固有の警告が
		// 出ないこと）とは無関係なので除外して比較する。
		$this->assertSame( [], array_diff( $validation->warnings, [ WarningCode::PRICES_INCLUDE_TAX_DISABLED ] ) );
	}

	public function test_validate_detects_invalid_price(): void {
		$product    = new CanonicalProduct( 'P', 'SKU-104', 'not-a-number', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '104' ] );
		$validation = $this->make_writer()->validate( $product, null );

		$this->assertContains( WarningCode::with_detail( WarningCode::PRODUCT_PRICE_INVALID, 'not-a-number' ), $validation->warnings );
	}

	public function test_validate_existing_product_is_updated(): void {
		$original = new CanonicalProduct( 'P', 'SKU-105', '100', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '105' ] );
		$first    = $this->make_writer()->write( $original, null );

		$resynced   = new CanonicalProduct( 'P renamed', 'SKU-105', '150', null, null, [], [], [], [], null, 'publish', [ 'remote_id' => '105' ] );
		$validation = $this->make_writer()->validate( $resynced, $first->local_id );

		$this->assertSame( WriteResult::OPERATION_UPDATED, $validation->operation );
		// 何も永続化していない（名前・価格は変更されない）。
		$wc_product = wc_get_product( $first->local_id );
		$this->assertSame( 'P', $wc_product->get_name() );
		$this->assertSame( '100', $wc_product->get_regular_price() );
	}
}

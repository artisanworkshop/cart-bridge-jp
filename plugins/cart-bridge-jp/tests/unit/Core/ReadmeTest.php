<?php
/**
 * @package CartBridgeJP
 */

declare( strict_types=1 );

namespace CartBridgeJP\Tests\Core;

use CartBridgeJP\Adapters\ColorMe\ColorMeClient;
use CartBridgeJP\Adapters\ColorMe\ColorMeOAuth;
use CartBridgeJP\Woo\WarningCatalog;
use CartBridgeJP\Woo\WarningCode;
use ReflectionClassConstant;
use WP_UnitTestCase;

/**
 * R3-3: wordpress.org の `readme.txt` を、プラグインヘッダー・`composer.json`・警告カタログ・スクリーンショットと揃える。
 * readme は配布物で、ヘッダーの値が食い違うと Plugin Check と申請で止まり、FAQ の対処の文言がカタログとずれると画面・CSV と違う案内になる。
 */
final class ReadmeTest extends WP_UnitTestCase {

	/**
	 * FAQ「エクスポートが止まる警告」に載せる警告コード（`docs/10` R3-3: D22・D23 ほか。止める警告の全種ではなく、dry-run の CSV に
	 * 出て出会いやすいもの。送信時にだけ出る警告〔`product_price_not_convertible` など。dry-run は `push_*()` を呼ばない〕は載せない）。
	 * FAQ の箇条書きはこの一覧と過不足なく同じ順で一致し、各行は `WarningCatalog` のエクスポートの説明（原因と対処）をそのまま使う。
	 * 受注・クーポンの警告（`currency_mismatch` など）は R3-6c1 で Pro へ移したので載せない。
	 */
	private const FAQ_EXPORT_BLOCKING_CODES = [
		WarningCode::VARIATION_STOCK_MANAGEMENT_MIXED,
		WarningCode::VARIATION_ANY_ATTRIBUTE_UNSUPPORTED,
		WarningCode::TAX_CLASS_UNSUPPORTED,
		WarningCode::VARIATION_TAX_CLASS_UNSUPPORTED,
		WarningCode::TAX_STATUS_NOT_TAXABLE,
		WarningCode::PRICE_TAX_BASIS_UNRESOLVED,
		WarningCode::PRODUCT_PRICE_INVALID,
		WarningCode::ALL_VARIATIONS_EXCLUDED,
		WarningCode::VARIATION_AXIS_LIMIT_EXCEEDED,
		WarningCode::STOCK_PRODUCT_NOT_EXPORTED,
		WarningCode::PUSH_OUTCOME_UNCONFIRMED,
	];

	private const FAQ_EXPORT_BLOCKING_QUESTION = 'The export skipped a product or a stock row with a warning. How do I fix it?';

	/**
	 * D27（R3-6d）: 顧客・受注・クーポンは Pro アドオンが移す。無料版の readme はこの FAQ で案内する（`docs/03` §10.0 決め残し 5）。
	 */
	private const FAQ_PRO_ADD_ON_QUESTION = 'Can it migrate customers, orders, and coupons?';

	private const PRO_ADD_ON_NAME = 'Cart Bridge JP Pro';

	private const PRO_SALES_SITE = 'https://wc4jp-pro.work/';

	/**
	 * 無料版の機能・API とやり取りするものを書いた `== Description ==` の小見出し。R3-6c1 で顧客・受注・クーポンを Pro へ移した後、
	 * ここが古いまま残っていた（R3-6d で直した）。Pro に触れる箇所（Description の冒頭の段落・Pro の FAQ・changelog・Upgrade Notice）は対象外。
	 */
	private const FREE_SCOPE_SUBSECTIONS = [ 'Import from Color Me Shop', 'Export to Color Me Shop', 'Before and after the migration', 'External services' ];

	private const FAQ_BETA_QUESTION = 'What is the Beta feature?';

	private const FAQ_ROUND_TRIP_QUESTION = 'Can I keep the two stores in sync, or import and export the same items back and forth?';

	private const FAQ_UNINSTALL_QUESTION = 'What happens to my data when I uninstall the plugin?';

	/**
	 * 顧客・受注・クーポンと、受注のマッピングにだけ使う決済・配送を名指しする語。HPOS の正式名（High-Performance Order Storage）は除く。
	 */
	private const COMMERCE_ENTITY_PATTERN = '/\b(?:customers?|orders?(?! Storage)|coupons?|payment methods?|shipping methods?)\b/i';

	private static ?string $readme = null;

	public function test_readme_headers_match_the_plugin_header(): void {
		$plugin = get_file_data(
			CBJP_FILE,
			[
				'name'     => 'Plugin Name',
				'version'  => 'Version',
				'wp'       => 'Requires at least',
				'php'      => 'Requires PHP',
				'license'  => 'License',
				'license_' => 'License URI',
			]
		);
		$readme = $this->readme_headers();

		$this->assertSame( 1, preg_match( '/\A=== (.+) ===\n/', self::readme(), $title ) );
		$this->assertSame( $plugin['name'], $title[1] );
		$this->assertSame( $plugin['wp'], $readme['Requires at least'] ?? null );
		$this->assertSame( $plugin['php'], $readme['Requires PHP'] ?? null );
		$this->assertSame( $plugin['license'], $readme['License'] ?? null );
		$this->assertSame( $plugin['license_'], $readme['License URI'] ?? null );

		// wordpress.org は Stable tag の版を配る。ヘッダーの Version・`CBJP_VERSION` と一緒に上げる（R3-4b で 1.0.0）。
		$this->assertSame( $plugin['version'], $readme['Stable tag'] ?? null );
		$this->assertSame( CBJP_VERSION, $plugin['version'] );
	}

	public function test_readme_has_the_headers_the_directory_requires(): void {
		$headers = $this->readme_headers();

		foreach ( [ 'Contributors', 'Tags', 'Requires at least', 'Tested up to', 'Requires PHP', 'Stable tag', 'License', 'License URI' ] as $name ) {
			$this->assertNotSame( '', $headers[ $name ] ?? '', "Missing readme header: {$name}" );
		}

		$this->assertTrue(
			version_compare( $headers['Tested up to'], $headers['Requires at least'], '>=' ),
			'Tested up to must not be older than Requires at least.'
		);

		// Contributors は R3-3 では仮の値で、R3-4a で wordpress.org のユーザー名にした。仮の値に戻さない。
		$this->assertStringNotContainsString( 'TODO', $headers['Contributors'] );
	}

	/**
	 * WooCommerce は `WC tested up to` を読み、それより新しい WooCommerce へ更新するときに「この版で試していない」と案内する
	 * （`WC_Plugin_Updates::get_untested_plugins()`。major.minor で比べる）。R3-4a で足した（backlog `r3-3-readme-v1/R1-X2`）。
	 */
	public function test_plugin_header_declares_the_tested_woocommerce_version(): void {
		$plugin = get_file_data(
			CBJP_FILE,
			[
				'requires' => 'WC requires at least',
				'tested'   => 'WC tested up to',
			]
		);

		$this->assertMatchesRegularExpression( '/\A\d+\.\d+(?:\.\d+)?\z/', $plugin['tested'] );
		$this->assertTrue(
			version_compare( $plugin['tested'], $plugin['requires'], '>=' ),
			'WC tested up to must not be older than WC requires at least.'
		);
	}

	/**
	 * 版を上げたら、その版の changelog（GitHub Release の本文。`release.yml`）と Stable tag をそろえる。タグのリリースは CI のテストを
	 * 通らないので `bin/readme-release.php` もリリースを止めるが、版を上げる PR のうちに気付けるようにする（同じ関数で読む）。
	 * 1.0.0 より前（0.1.0 は GitHub だけで配り、readme は R3-3 から）は、用意した 1.0.0 の節があり、残るのは Stable tag だけであること。
	 */
	public function test_the_release_version_has_a_changelog_entry(): void {
		require_once WP_CONTENT_DIR . '/cbjp-dev/bin/readme-release.php';

		if ( version_compare( CBJP_VERSION, '1.0.0', '<' ) ) {
			$this->assertSame(
				[ "the readme's Stable tag is " . CBJP_VERSION . ', not 1.0.0' ],
				cbjp_readme_release_problems( self::readme(), '1.0.0' )
			);
			return;
		}

		$this->assertSame( [], cbjp_readme_release_problems( self::readme(), CBJP_VERSION ) );
	}

	/**
	 * wordpress.org は 5 個を超えるタグを使わない。
	 */
	public function test_readme_has_at_most_five_tags(): void {
		$tags = array_map( 'trim', explode( ',', $this->readme_headers()['Tags'] ?? '' ) );

		$this->assertNotContains( '', $tags );
		$this->assertLessThanOrEqual( 5, count( $tags ) );
		$this->assertSame( $tags, array_values( array_unique( $tags ) ) );
	}

	/**
	 * 短い説明は 150 文字まで・マークアップなし（超えた分は一覧で切られる）。
	 */
	public function test_short_description_fits_the_directory_limits(): void {
		$short = $this->short_description();

		$this->assertNotSame( '', $short );
		$this->assertLessThanOrEqual( 150, mb_strlen( $short ) );
		$this->assertSame( 0, preg_match( '/[<>*`\[\]]/', $short ), 'The short description must not contain markup.' );
	}

	/**
	 * v1.0 は Color Me Shop だけに対応する（D18、`docs/03` §7）。BASE（v2.0）・MakeShop（v3.0）は公開時に追記する。
	 */
	public function test_descriptions_name_only_the_supported_platform(): void {
		$header   = get_file_data( CBJP_FILE, [ 'description' => 'Description' ] )['description'];
		$composer = wp_json_file_decode( CBJP_PATH . 'composer.json', [ 'associative' => true ] );

		$this->assertIsArray( $composer );
		$this->assertSame( $header, $composer['description'] ?? null );

		foreach ( [ $header, self::readme() ] as $text ) {
			$this->assertStringContainsString( 'Color Me Shop', $text );
			$this->assertSame( 0, preg_match( '/MakeShop|\bBASE\b/', $text ) );
		}
	}

	/**
	 * FAQ の対処は R3-0k の警告カタログ（dry-run の CSV の `message`・`action` 列）と同じ文言にする（`docs/10` R3-3）。
	 * カタログの文言を変えたら、readme の FAQ も同じ PR で直す。
	 */
	public function test_export_blocking_faq_uses_the_warning_catalog_text(): void {
		$expected = [];

		foreach ( self::FAQ_EXPORT_BLOCKING_CODES as $code ) {
			$description = WarningCatalog::describe( $code, WarningCatalog::EXPORT );
			$line        = "* `{$code}` – {$description['message']}";

			if ( '' !== $description['action'] ) {
				$line .= " **Fix**: {$description['action']}";
			}

			// 「warnings that stop an item from being exported」と書くので、止める警告だけを載せる。
			$this->assertSame( WarningCatalog::SEVERITY_BLOCKING, $description['severity'], $code );
			$expected[] = $line;
		}

		// 答えの箇条書きはすべてカタログから作った行と一致する（形の違う行・古い文言の行を残さない）。
		$bullets = array_values( preg_grep( '/^\* /', explode( "\n", $this->faq_answer( self::FAQ_EXPORT_BLOCKING_QUESTION ) ) ) );
		$this->assertSame( $expected, $bullets );
	}

	/**
	 * D27（R3-6a）: 無料版に件数の上限は無い。readme に上限の節・数字の上限を書かない（ガイドライン 5。
	 * 上限の節が残っていると、審査で「使用量の上限に達した後に機能を止める」と読まれる）。
	 */
	public function test_readme_describes_no_count_limits(): void {
		$description = $this->section( 'Description' );

		$this->assertArrayNotHasKey( 'Free version limits', $this->split_by_headings( $description, '/^= (.+) =$/m' ) );
		$this->assertDoesNotMatchRegularExpression( '/\(up to \d+\)|limited to \d+/i', self::readme() );
	}

	/**
	 * D27（R3-6c1）: 無料版は顧客・受注・クーポンのコードを持たない（`FreeScopeTest`）。無料版の機能・取り込む・送る・API で読むものの説明
	 * （短い説明・ヘッダーの Description・Description の小見出し・Installation・キャプション・Beta・往復・アンインストールの FAQ）にそれらを書かない
	 * （決済・配送の方法は受注のマッピングにだけ使う）。R3-6c1 の後、これらがすべて古いまま残っていた。
	 */
	public function test_free_scope_descriptions_do_not_describe_commerce_entities(): void {
		$texts = [
			'short description'  => $this->short_description(),
			'plugin header'      => get_file_data( CBJP_FILE, [ 'description' => 'Description' ] )['description'],
			'Installation'       => $this->section( 'Installation' ),
			'Screenshots'        => $this->section( 'Screenshots' ),
			'FAQ: Beta features' => $this->faq_answer( self::FAQ_BETA_QUESTION ),
			'FAQ: round trip'    => $this->faq_answer( self::FAQ_ROUND_TRIP_QUESTION ),
			'FAQ: uninstall'     => $this->faq_answer( self::FAQ_UNINSTALL_QUESTION ),
		];

		foreach ( self::FREE_SCOPE_SUBSECTIONS as $heading ) {
			$texts[ $heading ] = $this->subsection( 'Description', $heading );
		}

		foreach ( $texts as $where => $text ) {
			$this->assertNotSame( '', trim( $text ), $where );
			$this->assertDoesNotMatchRegularExpression( self::COMMERCE_ENTITY_PATTERN, $text, $where );
		}
	}

	/**
	 * D27（R3-6d）: 顧客・受注・クーポンを探す利用者を Pro アドオンへ案内する（ガイドライン 9・11: リンク程度にする）。
	 * 販売サイトの URL は Pro の公開準備で足す。1.0.0 へ上げる時点で URL が無ければ止める（Contributors の仮の値と同じ）。
	 */
	public function test_pro_add_on_faq_names_the_add_on(): void {
		$answer = $this->faq_answer( self::FAQ_PRO_ADD_ON_QUESTION );

		$this->assertStringContainsString( self::PRO_ADD_ON_NAME, $answer );
		$this->assertStringContainsString( self::PRO_ADD_ON_NAME, $this->section( 'Description' ) );

		if ( version_compare( CBJP_VERSION, '1.0.0', '>=' ) ) {
			// 形だけでなく実際の販売サイトに固定する（1.0.1 は別のサイトの URL のまま公開された。issue #158）。
			$this->assertSame( 1, preg_match_all( '#https?://[^\s)]+#', $answer, $urls ), 'Link the Pro add-on before releasing 1.0.0.' );
			$this->assertSame( [ self::PRO_SALES_SITE ], $urls[0] );
		}
	}

	/**
	 * wordpress.org は更新の通知（`== Upgrade Notice ==` の各版）を 300 文字までしか表示しない（マークアップなし）。
	 * 0.1.0 から更新するサイトへの案内（R3-6d）が切れないようにする。
	 */
	public function test_upgrade_notices_fit_the_directory_limits(): void {
		$notices = $this->split_by_headings( $this->section( 'Upgrade Notice' ), '/^= (.+) =$/m' );

		$this->assertNotSame( [], $notices );

		// 0.1.0 のサイトが wordpress.org の 1.0.0 へ更新するときに読む通知（顧客・受注・クーポンの移動と、県・税区分の誤り）。
		if ( version_compare( CBJP_VERSION, '1.0.0', '<=' ) ) {
			$this->assertArrayHasKey( '1.0.0', $notices );
		}

		foreach ( $notices as $version => $notice ) {
			$notice = trim( $notice );

			$this->assertNotSame( '', $notice, $version );
			$this->assertLessThanOrEqual( 300, mb_strlen( $notice ), $version );
			$this->assertSame( 0, preg_match( '/[<>*`\[\]]/', $notice ), "The upgrade notice for {$version} must not contain markup." );
		}
	}

	/**
	 * ガイドライン（外部サービスの開示）: プラグインが接続する Color Me Shop API の起点（`https://<host>`）を「External services」節に
	 * コードとして書く（節の末尾の規約の URL もホストを含むので、ホスト名だけでは本文から接続先の説明が消えても通ってしまう）。
	 */
	public function test_external_services_section_names_the_hosts_the_plugin_contacts(): void {
		$section = $this->subsection( 'Description', 'External services' );
		$urls    = [
			( new ReflectionClassConstant( ColorMeClient::class, 'DEFAULT_BASE_URL' ) )->getValue(),
			( new ReflectionClassConstant( ColorMeOAuth::class, 'AUTHORIZE_URL' ) )->getValue(),
			( new ReflectionClassConstant( ColorMeOAuth::class, 'TOKEN_URL' ) )->getValue(),
		];

		foreach ( $urls as $url ) {
			$host = wp_parse_url( (string) $url, PHP_URL_HOST );

			$this->assertIsString( $host );
			$this->assertStringContainsString( "`https://{$host}`", $section );
		}
	}

	/**
	 * キャプションの番号と `.wordpress-org/screenshot-N.png` が 1 から欠けずに対応する（SVN の assets/ へ置くファイル）。
	 */
	public function test_screenshot_captions_match_the_asset_files(): void {
		preg_match_all( '/^(\d+)\. \S/m', $this->section( 'Screenshots' ), $captions );
		$numbers = array_map( 'intval', $captions[1] );

		$this->assertNotSame( [], $numbers );
		$this->assertSame( range( 1, count( $numbers ) ), $numbers );

		foreach ( $numbers as $number ) {
			$this->assertFileExists( CBJP_PATH . ".wordpress-org/screenshot-{$number}.png" );
		}

		$this->assertSame( [], glob( CBJP_PATH . '.wordpress-org/screenshot-' . ( count( $numbers ) + 1 ) . '.*' ) );
	}

	/**
	 * ガイドライン 4（人が読めるコード）: zip の管理画面の JS・CSS（build/）は圧縮しているので、ソースの場所と作り方を readme に書く（審査で差し戻されやすい。R3-4a の追加）。
	 * 書いた手順がリポジトリのビルドの設定（ルートの package.json の `build`。テストのサイトでは wp-content/cbjp-dev）とずれたら止める。
	 */
	public function test_readme_points_to_the_source_of_the_compiled_admin_screens(): void {
		$source = $this->subsection( 'Description', 'Source code' );

		$this->assertStringContainsString( 'https://github.com/artisanworkshop/cart-bridge-jp ', $source );
		$this->assertStringContainsString( '`plugins/cart-bridge-jp/`', $source );
		$this->assertStringContainsString( '`src/`', $source );
		$this->assertStringContainsString( '`npm run build`', $source );

		$package = wp_json_file_decode( WP_CONTENT_DIR . '/cbjp-dev/package.json', [ 'associative' => true ] );
		$this->assertIsArray( $package );
		$this->assertStringContainsString( '--source-path=plugins/cart-bridge-jp/src ', $package['scripts']['build'] ?? '' );
		$this->assertStringContainsString( '--output-path=plugins/cart-bridge-jp/build', $package['scripts']['build'] ?? '' );
	}

	/**
	 * readme は配布物に入れ、ディレクトリのアセット（SVN の assets/ へ置く）は zip に入れない（`bin/build-zip.sh`〔CI の Distribution ジョブと release.yml〕は `.distignore` で rsync する）。
	 * zip は vendor/ の autoloader を同梱するので composer.json も入れる（無ければ Plugin Check が missing_composer_json_file を警告する。R3-4a）。
	 */
	public function test_distignore_ships_the_readme_but_not_the_directory_assets(): void {
		$lines = array_map( 'trim', (array) file( CBJP_PATH . '.distignore', FILE_IGNORE_NEW_LINES ) );

		$this->assertContains( '.wordpress-org/', $lines );
		$this->assertNotContains( 'readme.txt', $lines );
		$this->assertNotContains( 'composer.json', $lines );
	}

	private static function readme(): string {
		if ( null === self::$readme ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- リポジトリ内のテキストファイルを読む（JSON ではないので wp_json_file_decode() は使えない）。
			$contents = file_get_contents( CBJP_PATH . 'readme.txt' );
			self::assertIsString( $contents );
			self::$readme = str_replace( "\r\n", "\n", $contents );
		}

		return self::$readme;
	}

	/**
	 * 1 つ目の `== … ==` より前（タイトル・ヘッダー・短い説明）。
	 */
	private function preamble(): string {
		return preg_split( '/^== .+ ==$/m', self::readme(), 2 )[0];
	}

	/**
	 * タイトルの段落（タイトルの行とヘッダーの行）だけを読む。短い説明の「…: …」をヘッダーと取り違えない。
	 *
	 * @return array<string,string>
	 */
	private function readme_headers(): array {
		preg_match_all( '/^([A-Za-z][A-Za-z ]*):[ \t]*(.*)$/m', $this->preamble_paragraphs()[0] ?? '', $matches, PREG_SET_ORDER );
		$headers = [];

		foreach ( $matches as $match ) {
			$headers[ $match[1] ] = trim( $match[2] );
		}

		return $headers;
	}

	/**
	 * ヘッダーの後の最初の段落。
	 */
	private function short_description(): string {
		return trim( $this->preamble_paragraphs()[1] ?? '' );
	}

	/**
	 * @return array<int,string> 1 つ目の `== … ==` より前を空行で区切った段落（0: タイトルとヘッダー、1: 短い説明）
	 */
	private function preamble_paragraphs(): array {
		return array_map( 'strval', (array) preg_split( '/\n\s*\n/', trim( $this->preamble() ) ) );
	}

	private function section( string $name ): string {
		$sections = $this->split_by_headings( self::readme(), '/^== (.+) ==$/m' );

		if ( ! isset( $sections[ $name ] ) ) {
			$this->fail( "Missing readme section: {$name}" );
		}

		return $sections[ $name ];
	}

	/**
	 * 節の中の `= … =` の小見出しから、次の小見出しまで。FAQ では質問とその答え。
	 */
	private function subsection( string $section, string $heading ): string {
		$subsections = $this->split_by_headings( $this->section( $section ), '/^= (.+) =$/m' );

		if ( ! isset( $subsections[ $heading ] ) ) {
			$this->fail( "Missing readme subsection: {$section} > {$heading}" );
		}

		return $subsections[ $heading ];
	}

	/**
	 * @return array<string,string> 見出し => 次の見出しまでの本文
	 */
	private function split_by_headings( string $text, string $pattern ): array {
		$parts = (array) preg_split( $pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE );
		$count = count( $parts );
		$map   = [];

		for ( $i = 1; $i + 1 < $count; $i += 2 ) {
			$map[ (string) $parts[ $i ] ] = (string) $parts[ $i + 1 ];
		}

		return $map;
	}

	private function faq_answer( string $question ): string {
		return $this->subsection( 'Frequently Asked Questions', $question );
	}
}

<?php
/**
 * @package CartBridgeJP\Pro
 */

declare( strict_types=1 );

namespace CartBridgeJP\Pro\Tests\License;

use CartBridgeJP\Pro\License\LicenseGate;
use CartBridgeJP\Pro\License\LicenseStore;
use WP_UnitTestCase;

/**
 * 社内用の mu-plugin（リポジトリのルートの `tools/mu-plugins/cart-bridge-jp-pro-internal-license.php`）が、Pro のライセンスの保存と噛み合うこと。
 * mu-plugin は `LicenseStore` の option の名前とキーの暗号化の形を写しているので、片方だけを変えると本番で黙って更新が届かなくなる。
 */
final class InternalLicenseMuPluginTest extends WP_UnitTestCase {

	private const KEY = 'internal_key-0123456789';

	/** @var array<int,array<string,mixed>> 販売サイトへの要求の本文。 */
	private array $requests = [];

	public function set_up(): void {
		parent::set_up();

		if ( ! defined( 'WC4JP_PRO_INTERNAL_API_KEY' ) ) {
			define( 'WC4JP_PRO_INTERNAL_API_KEY', self::KEY ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- mu-plugin が読む、サイト側の定数。
		}

		// wp-env がルートをマウントする場所（CLAUDE.md「コマンド」）。
		require_once WP_CONTENT_DIR . '/cbjp-dev/tools/mu-plugins/cart-bridge-jp-pro-internal-license.php';

		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
	}

	public function test_pro_reads_the_internal_key_after_the_server_accepts_it(): void {
		$store = new LicenseStore();
		$this->answer_with( 'activate_success' );
		$plugin = $this->boot();

		$this->assertFalse( $store->is_activated() );
		$this->assertNull( $store->key() );

		$plugin->maybe_activate();

		$this->assertTrue( $store->is_activated() );
		$this->assertSame( self::KEY, $store->key() );
		$this->assertNull( LicenseGate::dry_run_only_reason() );
		$this->assertSame( [ 'activate' ], array_column( $this->requests, 'wc_am_action' ) );
		$this->assertSame( self::KEY, $this->requests[0]['api_key'] );
		$this->assertSame( $store->instance(), $this->requests[0]['instance'] );

		// Pro が書こうとしても、キーも状態も DB に残らない。
		$store->save_activation( 'another-key', 1 );
		$this->assertSame( self::KEY, $store->key() );
		$this->assertSame( [], $this->stored_license_rows() );
	}

	public function test_pro_stays_locked_when_the_server_rejects_the_key(): void {
		$store = new LicenseStore();
		$this->answer_with( 'activate_error_unknown_key' );
		$plugin = $this->boot();

		$plugin->maybe_activate();
		$plugin->maybe_activate();

		$this->assertFalse( $store->is_activated() );
		$this->assertNull( $store->key() );
		$this->assertNotNull( LicenseGate::dry_run_only_reason() );
		// 2 回目は 1 時間待つので要求しない。
		$this->assertSame( [ 'activate', 'status' ], array_column( $this->requests, 'wc_am_action' ) );
	}

	private function boot(): \CBJP_Pro_Internal_License {
		$plugin = new \CBJP_Pro_Internal_License();
		$plugin->boot();

		return $plugin;
	}

	private function answer_with( string $fixture ): void {
		$body = wp_json_encode( wp_json_file_decode( CBJP_PRO_PATH . 'tests/fixtures/api-manager/' . $fixture . '.json' ) );

		add_filter(
			'pre_http_request',
			function ( $pre, $args ) use ( $body ) {
				$this->requests[] = $args['body'];

				return [
					'response' => [
						'code'    => 200,
						'message' => 'OK',
					],
					'headers'  => [],
					'cookies'  => [],
					'body'     => $body,
				];
			},
			10,
			2
		);
	}

	/**
	 * @return array<int,string>
	 */
	private function stored_license_rows(): array {
		global $wpdb;

		return $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name IN (%s, %s)", LicenseStore::KEY_OPTION, LicenseStore::STATE_OPTION ) );
	}
}

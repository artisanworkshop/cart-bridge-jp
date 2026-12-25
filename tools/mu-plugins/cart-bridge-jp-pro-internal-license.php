<?php
/**
 * Plugin Name: Cart Bridge JP Pro internal license
 * Description: Activates Cart Bridge JP Pro with the internal license key defined in wp-config.php, so a site you run is licensed and receives updates without a key entered on screen.
 * Version: 1.0.0
 * License: GPL-2.0-or-later
 *
 * 社内・管理先の本番サイトでのテスト用（jp4wc-pro の `tools/mu-plugins/jp4wc-pro-internal-license.php` と同じ考え方）。配布物（`plugins/` 配下）には入れない。
 *
 * 使い方: このファイルを `wp-content/mu-plugins/` に置き、`wp-config.php` の「編集が必要なのはここまでです」より上に足す:
 *
 *     define( 'WC4JP_PRO_INTERNAL_API_KEY', '<wc4jp-pro.work の社内用アカウントのユーザーライセンスキー>' );
 *
 * その後、管理者で管理画面を 1 回開くと有効化される。プラグイン一覧の Cart Bridge JP Pro の行に「Licensed with the internal key (mu-plugin)」と出る。
 * 販売サイトに、製品 10551 を買った社内用アカウントの注文（0 円でよい）が要る。サイトごとに有効化を 1 つ使う。
 * 定数は jp4wc-pro の社内ライセンスと共用する（同じ販売サイトの、アカウントに 1 つのキー）。そのアカウントに製品 10551 の注文も要る。
 * Pro 1.0.1 以上で使う（1.0.0 は接続先と製品 ID が別のサイトのもの。issue #158）。
 *
 * - Pro は WC AM の公式クライアント（wc-am-client.php）ではなく自前の `License\LicenseClient`・`LicenseStore` を使うので、wc-am-internal-license
 *   スキルでは生成できない。ここでは要求を Pro の `LicenseClient` に送らせ（キーは POST の本文。転送しない）、Pro が読む option
 *   （`cbjp_pro_license_state`・`cbjp_pro_license_key`）の読み出しを差し替える。キーも状態も DB に書かない。
 * - **販売サイトがこのキーでの有効化を受け付けるまでは何も差し替えない**（でたらめなキーでは解除されない）。受け付けた後は、期限切れや通信の失敗でも
 *   使い続けられる（D14 と同じ）。更新は、販売サイトに有効化が残っている間だけ届く。
 * - 管理者の管理画面の読み込みで、キー・製品 ID・instance・サイトのアドレスが前回の成功と違えば有効化し、同じでも 1 日 1 回状態を確かめて、
 *   消えていれば有効化し直す。失敗したら 1 時間待つ（設定が変われば待たない）。理由はプラグイン一覧と更新の画面にだけ出す。
 * - 効いている間は、ライセンスの画面での有効化・無効化・キーの保存を止める（サーバーの状態だけが変わって食い違うため）。「Check status」は使える。
 * - 定数が無い・形が違う・接続先が https でない・マルチサイトでは何もしない。Pro が無い・無効でも fatal にしない。
 * - 外すとき: このファイルを消すと、置く前のライセンスの状態に戻る。販売サイト側の有効化は残るので、社内用アカウントのマイアカウントから外す。
 *   DB には害の無い記録（`cbjp_pro_internal_license`・`cbjp_pro_license_instance`・「Check status」を使ったなら `cbjp_pro_license_last_check`）が残る。
 * - Pro の option の名前・キーの暗号化の形（`LicenseStore`）を変えたら、ここも直す（暗号化の形がずれると、キーを読めず更新を問い合わせないだけになる）。
 *
 * @package CartBridgeJP\Pro
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'CBJP_Pro_Internal_License', false ) ) {
	/**
	 * 社内用のキーで Cart Bridge JP Pro を有効化する。
	 */
	final class CBJP_Pro_Internal_License {

		const KEY_CONSTANT = 'WC4JP_PRO_INTERNAL_API_KEY';
		const PLUGIN_FILE  = 'cart-bridge-jp-pro/cart-bridge-jp-pro.php';

		/** Pro の `LicenseStore` の option と、キーの暗号化の文脈。 */
		const PRO_STATE_OPTION = 'cbjp_pro_license_state';
		const PRO_KEY_OPTION   = 'cbjp_pro_license_key';
		const PRO_KEY_CONTEXT  = 'cbjp_pro_license_key|';

		/** このファイルの記録（キーそのものは入れない）。 */
		const RECORD_OPTION   = 'cbjp_pro_internal_license';
		const RETRY_TRANSIENT = 'cbjp_pro_internal_license_retry';

		const RETRY_AFTER   = 3600;
		const RECHECK_AFTER = 86400;

		/**
		 * フックを登録する。定数は別の mu-plugin でも定義できるよう、すべての mu-plugin の後に読む。
		 *
		 * @return void
		 */
		public function register() {
			add_action( 'muplugins_loaded', array( $this, 'boot' ) );
		}

		/**
		 * キーがあるときだけフックを足す。
		 *
		 * @return void
		 */
		public function boot() {
			if ( is_multisite() || '' === $this->api_key() ) {
				return;
			}

			add_filter( 'pre_option_' . self::PRO_STATE_OPTION, array( $this, 'filter_state' ) );
			add_filter( 'pre_option_' . self::PRO_KEY_OPTION, array( $this, 'filter_key' ) );
			add_filter( 'pre_update_option_' . self::PRO_STATE_OPTION, array( $this, 'keep_stored_value' ), 10, 2 );
			add_filter( 'pre_update_option_' . self::PRO_KEY_OPTION, array( $this, 'keep_stored_value' ), 10, 2 );

			foreach ( array( 'activate', 'deactivate', 'save_key' ) as $action ) {
				add_action( 'admin_post_cbjp_pro_license_' . $action, array( $this, 'block_license_action' ), 1 );
			}

			add_action( 'admin_init', array( $this, 'maybe_activate' ), 20 );
			add_action( 'admin_notices', array( $this, 'render_error_notice' ) );
			add_filter( 'plugin_row_meta', array( $this, 'add_row_meta' ), 10, 2 );
		}

		/**
		 * Pro が読む有効化の状態。
		 *
		 * @param mixed $pre 差し替える値（既定 false）。
		 * @return mixed
		 */
		public function filter_state( $pre ) {
			if ( ! $this->is_accepted() ) {
				return $pre;
			}

			return array(
				'activated'    => 'yes',
				'activated_at' => $this->record()['activated_at'],
				'product_id'   => $this->product_id(),
			);
		}

		/**
		 * Pro が読むキー（`LicenseStore::encrypt()` と同じ形）。
		 *
		 * @param mixed $pre 差し替える値（既定 false）。
		 * @return mixed
		 */
		public function filter_key( $pre ) {
			if ( ! $this->is_accepted() ) {
				return $pre;
			}

			$secret = sodium_crypto_generichash( self::PRO_KEY_CONTEXT . wp_salt( 'auth' ), '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES );
			$nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );

			return base64_encode( $nonce . sodium_crypto_secretbox( $this->api_key(), $nonce, $secret ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Pro の LicenseStore と同じ、バイナリの保存用エンコード。
		}

		/**
		 * 差し替えている間は DB に書かせない（`update_option()` は古い値と同じ値を書かない）。
		 *
		 * @param mixed $value     新しい値。
		 * @param mixed $old_value 今の値。
		 * @return mixed
		 */
		public function keep_stored_value( $value, $old_value ) {
			return $this->is_accepted() ? $old_value : $value;
		}

		/**
		 * ライセンスの画面の有効化・無効化・キーの保存を、Pro の処理より先に止める。
		 *
		 * @return void
		 */
		public function block_license_action() {
			if ( ! $this->is_accepted() ) {
				return;
			}

			wp_die(
				esc_html( 'The license of Cart Bridge JP Pro on this site is managed by the mu-plugin cart-bridge-jp-pro-internal-license.php. Remove that file to manage the license here.' ),
				'',
				array(
					'response'  => 403,
					'back_link' => true,
				)
			);
		}

		/**
		 * 必要なら販売サイトで有効化する・状態を確かめる。
		 * `admin_init` はログインしていない `admin-post.php` への要求でも走るので、権限で絞る。
		 *
		 * @return void
		 */
		public function maybe_activate() {
			if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) || ! $this->is_pro_ready() ) {
				return;
			}

			try {
				$this->sync();
			} catch ( \Throwable $e ) {
				// 本番の管理画面を落とさない（Pro のクラスの形が変わったときなど）。
				$this->record_failure( 'Unexpected error: ' . get_class( $e ), $this->accepted_hash() );
			}
		}

		/**
		 * 有効化の失敗の理由を、プラグイン一覧と更新の画面にだけ出す。
		 *
		 * @return void
		 */
		public function render_error_notice() {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			$error  = $this->record()['error'];

			if ( '' === $error || null === $screen || ! in_array( $screen->id, array( 'plugins', 'update-core' ), true ) || ! current_user_can( 'manage_options' ) ) {
				return;
			}

			printf(
				'<div class="notice notice-warning"><p>%s</p></div>',
				esc_html( 'Cart Bridge JP Pro: the internal license could not be activated on the license server, so updates do not arrive. It is retried after an hour. Response: ' . $error )
			);
		}

		/**
		 * プラグイン一覧の行に、このファイルが効いていることを出す。
		 *
		 * @param mixed $links 行のリンク。
		 * @param mixed $file  行のプラグイン。
		 * @return mixed
		 */
		public function add_row_meta( $links, $file ) {
			if ( is_array( $links ) && self::PLUGIN_FILE === $file && current_user_can( 'manage_options' ) ) {
				$links[] = esc_html( $this->is_accepted() ? 'Licensed with the internal key (mu-plugin)' : 'Internal key (mu-plugin): not activated yet' );
			}

			return $links;
		}

		/**
		 * 有効化・状態確認の本体。
		 *
		 * @return void
		 */
		private function sync() {
			// 差し替えの影響を受けない instance だけを Pro の保存から使う（無ければ Pro が作る）。
			$instance = ( new \CartBridgeJP\Pro\License\LicenseStore() )->instance();

			if ( null === $instance ) {
				$this->record_failure( 'The instance ID could not be saved.', $this->accepted_hash() );
				return;
			}

			$record      = $this->record();
			$fingerprint = $this->hash( array( $this->accepted_hash(), $instance, home_url() ) );
			$matches     = hash_equals( $fingerprint, $record['fingerprint'] );

			if ( ( $matches && time() - $record['checked_at'] < self::RECHECK_AFTER ) || in_array( get_transient( self::RETRY_TRANSIENT ), array( $fingerprint, $this->accepted_hash() ), true ) ) {
				return;
			}

			$client = new \CartBridgeJP\Pro\License\LicenseClient( \CartBridgeJP\Pro\License\LicenseConfig::from_constants() );

			if ( $matches ) {
				$status = $client->status( $this->api_key(), $instance );

				if ( $status->is_success() && true === ( $status->data['activated'] ?? null ) ) {
					$record['checked_at'] = time();
					update_option( self::RECORD_OPTION, $record, false );
					return;
				}

				// サーバーに聞けなかっただけなら、有効化は残っているとみなして 1 時間後に聞き直す。
				if ( ! $status->is_success() && \CartBridgeJP\Pro\License\LicenseResult::SERVER_ERROR !== $status->code ) {
					set_transient( self::RETRY_TRANSIENT, $fingerprint, self::RETRY_AFTER );
					return;
				}
			}

			$result = $client->activate( $this->api_key(), $instance );

			if ( ! $result->is_success() ) {
				// 同じ instance で有効化済みだと断られる・応答だけ失われることがあるので、状態で確かめる。
				$status = $client->status( $this->api_key(), $instance );

				if ( ! $status->is_success() || true !== ( $status->data['activated'] ?? null ) ) {
					$this->record_failure( '' !== $result->message ? $result->message : $result->code, $fingerprint );
					return;
				}
			}

			update_option(
				self::RECORD_OPTION,
				array(
					'accepted'     => $this->accepted_hash(),
					'fingerprint'  => $fingerprint,
					'activated_at' => $this->is_accepted() && $record['activated_at'] > 0 ? $record['activated_at'] : time(),
					'checked_at'   => time(),
					'error'        => '',
				),
				false
			);
			delete_transient( self::RETRY_TRANSIENT );
			// 有効化する前の更新の確認には package が無いので、確かめ直させる。
			delete_site_transient( 'update_plugins' );
		}

		/**
		 * 失敗を記録し、同じ設定では 1 時間試さない。受け付けられた記録（`accepted`）は消さない（D14）。
		 *
		 * @param string $message     理由。
		 * @param string $fingerprint 失敗した設定（instance を読めない・例外のときは `accepted_hash()`。`sync()` は両方を見て待つ）。
		 * @return void
		 */
		private function record_failure( $message, $fingerprint ) {
			$record                = $this->record();
			$record['fingerprint'] = '';
			$record['error']       = $message;

			update_option( self::RECORD_OPTION, $record, false );
			set_transient( self::RETRY_TRANSIENT, $fingerprint, self::RETRY_AFTER );
		}

		/**
		 * 販売サイトが、今のキーと製品 ID での有効化を受け付けたことがあるか。
		 *
		 * @return bool
		 */
		private function is_accepted() {
			// Pro の定数・`wp_salt()`（pluggable）がまだ無い時点で読まれたら、差し替えない。
			if ( ! $this->is_pro_ready() ) {
				return false;
			}

			return hash_equals( $this->accepted_hash(), $this->record()['accepted'] );
		}

		/**
		 * Pro が読み込まれ、接続先が https か。
		 *
		 * @return bool
		 */
		private function is_pro_ready() {
			return function_exists( 'wp_salt' )
				&& defined( 'CBJP_PRO_LICENSE_API_URL' ) && is_string( constant( 'CBJP_PRO_LICENSE_API_URL' ) )
				&& 'https' === strtolower( (string) wp_parse_url( trim( constant( 'CBJP_PRO_LICENSE_API_URL' ) ), PHP_URL_SCHEME ) )
				&& $this->product_id() > 0
				&& class_exists( '\CartBridgeJP\Pro\License\LicenseStore' );
		}

		/**
		 * Pro の製品 ID。
		 *
		 * @return int
		 */
		private function product_id() {
			return defined( 'CBJP_PRO_LICENSE_PRODUCT_ID' ) && is_numeric( constant( 'CBJP_PRO_LICENSE_PRODUCT_ID' ) ) ? (int) constant( 'CBJP_PRO_LICENSE_PRODUCT_ID' ) : 0;
		}

		/**
		 * 今のキー・製品 ID・接続先の印。
		 *
		 * @return string
		 */
		private function accepted_hash() {
			return $this->hash( array( $this->api_key(), (string) $this->product_id(), (string) constant( 'CBJP_PRO_LICENSE_API_URL' ) ) );
		}

		/**
		 * 値の並びの HMAC（キーを DB に残さないため）。
		 *
		 * @param string[] $parts 値。
		 * @return string
		 */
		private function hash( array $parts ) {
			return hash_hmac( 'sha256', implode( '|', $parts ), wp_salt( 'auth' ) );
		}

		/**
		 * 定数のキー。無い・形が違えば ''。
		 *
		 * @return string
		 */
		private function api_key() {
			$key = defined( self::KEY_CONSTANT ) ? constant( self::KEY_CONSTANT ) : '';
			$key = is_string( $key ) ? trim( $key ) : '';

			return 1 === preg_match( '/^[A-Za-z0-9_-]{1,190}\z/', $key ) ? $key : '';
		}

		/**
		 * このファイルの記録。
		 *
		 * @return array{accepted: string, fingerprint: string, activated_at: int, checked_at: int, error: string}
		 */
		private function record() {
			$record = get_option( self::RECORD_OPTION, array() );
			$record = is_array( $record ) ? $record : array();
			$clean  = array();

			foreach ( array( 'accepted', 'fingerprint', 'error' ) as $name ) {
				$clean[ $name ] = is_string( $record[ $name ] ?? null ) ? $record[ $name ] : '';
			}
			foreach ( array( 'activated_at', 'checked_at' ) as $name ) {
				$clean[ $name ] = is_int( $record[ $name ] ?? null ) ? $record[ $name ] : 0;
			}

			return $clean;
		}
	}

	( new CBJP_Pro_Internal_License() )->register();
}

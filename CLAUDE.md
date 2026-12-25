# Cart Bridge JP – Migrate for WooCommerce

日本のECサイトASP（カラーミーショップ、MakeShop、BASE、将来的に他ASP）とWooCommerce間で、商品・顧客・受注データの移行を行うWordPressプラグイン。**D27（2026-10-09）**: wordpress.org のガイドライン 5（トライアルウェアの禁止）のため、無料版は商品関連を件数無制限で移し、顧客・受注・クーポンは Pro アドオンへ移す。**D30（2026-10-11）**: 件数の試用は無く、キーを有効化していない Pro は dry-run だけ。購入前は販売サイトの 0 円の注文で配る（`docs/03` §10.7）。R3-6（a〜d）で件数の上限・サンプル（D15）・Pro 案内を外し、顧客・受注・クーポンのコードと OAuth のスコープを Pro へ移し、readme を無料版の範囲に書き直した（Pro の URL は R3-4b で足した。正しくは `https://wc4jp-pro.work/`〔issue #158〕。`docs/03` §10.0 の各「R3-6x の実装」）。Pro は v1.0 と同時に公開する（2026-10-09 決定。公開準備は R3-8a〜d）。**取り込んだ顧客へのパスワード設定メール（D28）も Pro の v1.0 に含め、R3-10（2026-10-14、PR #135）で作った**（Pro の設定画面のタブ。設定し直した顧客は作成時のパスワードのハッシュの控えで外す。0.1.0 の顧客はジョブの時間帯で推定し、管理者が含めたときだけ送る。一斉送信の開始・再開だけキーが要る。無料版の拡張点 `Sync\JobHistory`〔版 4〕。`docs/03` §10.5「R3-10 の実装」）。**R3-8a でライセンスのクライアントと Pro の設定画面を作った**（有効化の判定は `License\LicenseStore::is_activated()` で、ローカルの記録だけで決める。状態確認の結果では変えない。D14・`docs/03` §10.7「R3-8a の実装」）。**R3-8b でキーが無い間の dry-run だけの制限を入れた**（無料版は汎用の口 `EntityType::dry_run_only_reason()` だけを持ち、判定は Pro の `License\LicenseGate`。run の作成と Retry をサーバーが断る。`docs/03` §10.7「R3-8b の実装」）。**R3-8c で更新の配信と Pro の zip・リリース（`pro-v*.*.*` のタグ）を作った**（`License\UpdateChecker`。キーを有効化したサイトだけが `Update URI` の host に問い合わせる。Pro 1.0.0（PR #150、2026-10-23）で `Update URI`・`CBJP_PRO_LICENSE_API_URL`・`CBJP_PRO_LICENSE_PRODUCT_ID` を同じ host で入れた。1.0.0 の値は別のサイトのもので、1.0.1 で販売サイト `https://wc4jp-pro.work/`・製品 ID 10551 に直した（issue #158）。版 1.0.0 以上で空・https でない・host が食い違う・販売サイトの値と違うと `LicenseConfigTest` と `bin/check-pro-zip.php` が止める。`pro-v1.0.0` のタグと GitHub Release は無料版の公開後の 2026-10-23（`Requires Plugins: cart-bridge-jp`。販売サイトへの zip の配置は別）。`docs/03` §10.7「R3-8c の実装」）。期間で絞る取込み（D31）は v2.0（`docs/03` §10.8）。**R3-5b（2026-10-13）で無料版と Pro のセキュリティ最終監査**をした（直したもの・受け入れたリスク・安全と確かめた範囲は `docs/03` §10.9）。**R3-4b（2026-10-14）で無料版を 1.0.0 に上げて wordpress.org へ申請した**（issue #138。審査対応〔issue #144〕を入れた 1.0.1 で再申請し、2026-10-21 に承認。Environment `wordpress-org` の secrets とバナー・アイコン〔PR #148〕は入れた。2026-10-23 に `v1.0.1` のタグから `deploy-wporg.yml` で wordpress.org へ公開した）。初回レビュー（2026-10-16）の指摘で、無料版は訳を同梱せず `load_plugin_textdomain()` も呼ばない（translate.wordpress.org の言語パック）、前提条件の通知は「プラグイン」画面と自画面だけにした（issue #144）。

**D29（2026-10-09）: 無料版と Pro アドオンをこのリポジトリで一緒に開発する（モノレポ）**。配置は `plugins/cart-bridge-jp/`（無料版）と `plugins/cart-bridge-jp-pro/`（Pro）で、開発ツールはルート。R3-7 で構成を変えた（`docs/03` §10.6）。**ルール・docs に書いた `includes/`・`src/`・`tests/`・`languages/`・`readme.txt` などのパスは、断りが無ければ無料版のディレクトリ（`plugins/cart-bridge-jp/`）からの相対パス**（R3-7 より前の記録も同じ読み方をする）。依存は Pro から無料版への一方向にし、無料版の配布物に Pro のコードを入れない。Pro は WooCommerce と無料版を確かめてから Pro のクラスに触れる（`class_exists()` もオートロードを起こし、無料版の型を継承したクラスは無料版が無いと fatal になる。`cbjp_pro_bootstrap()`、PR #113 R2）。

リリースは1ASPずつ: **v1.0=カラーミーショップのみ（インポート＋エクスポート）、v2.0=BASE追加、v3.0=MakeShop追加**（D18、2026-09-05）。v1.0 完了前に BASE/MakeShop のアダプタ実装へ着手しない。3ASP対応を前提に実装済みの基盤（TokenStoreのリフレッシュ構造、`can_fetch_customers` 等。後者は R3-6c1 で Pro の `CommerceCapabilities` へ移した）は削除しない。

**一方向の移行に特化する**（2026-10-06 決定）: 同じショップとの間で取込みとエクスポートを行き来する往復の運用は想定しない。D25（`docs/03` §10.2「往復の扱い（D25）」）は誤って往復したときに値を壊さない安全策で、往復でしか起きない取りこぼしは直さない。

## 開発計画ドキュメント（必読）

作業前に必ず該当ドキュメントを読むこと:

- `docs/00-plan-overview.md` — 全体アーキテクチャ・フェーズ計画・DB設計・命名規約
- `docs/01-plan-colorme.md` — カラーミーショップAPI仕様とアダプタ実装計画
- `docs/02-plan-makeshop.md` — MakeShop API（GraphQL）仕様とアダプタ実装計画
- `docs/03-design-decisions.md` — 確定した設計判断・詳細設計（**他の計画ドキュメントと矛盾する場合はこちらを優先**）
- `docs/04-plan-base.md` — BASE API仕様とアダプタ実装計画
- `docs/10-tasks.md` — 実装タスクWBS（タスクの進行管理台帳。各セッションはここから着手タスクを選ぶ）
- `docs/20-memo-hosted-oauth-relay.md` — **v2.0 の検討事項（未確定）**: 開発者ホスト型OAuth中継サーバー（案B「かんたん接続」）。v1.0 は現行のBYOアプリ方式で進め、v2.0 Phase 4 冒頭（B4-7。B4-0 の直後）で採否を判断する。外部仕様は調査日付きで記録しており、参照前に同メモ §9 の再確認チェックリストを実施すること。`docs/03` と矛盾する場合は 03 が優先

## 識別子・命名規約

| 項目 | 値 |
|---|---|
| プラグイン名 | Cart Bridge JP – Migrate for WooCommerce |
| スラッグ / テキストドメイン | `cart-bridge-jp` |
| PHP名前空間 | `CartBridgeJP\`（PSR-4、`includes/` 配下） |
| 関数・フック接頭辞 | `cbjp_` / フィルターは `cbjp/{domain}/{action}` 形式 |
| 定数接頭辞 | `CBJP_` |
| DBテーブル接頭辞 | `{$wpdb->prefix}cbjp_` |
| Pro アドオン（D29） | スラッグ・テキストドメイン `cart-bridge-jp-pro`、名前空間 `CartBridgeJP\Pro\`（`plugins/cart-bridge-jp-pro/includes/`）、接頭辞 `cbjp_pro_`・`CBJP_PRO_`、フック `cbjp/pro/...` |

## 技術スタック・要件

- PHP 8.2+ / WordPress 6.9+ / WooCommerce 10.0+
- **HPOS（High-Performance Order Storage）対応必須**。注文操作は必ずWooCommerce CRUD（`WC_Order`等）経由。`wp_posts`直接クエリ禁止
- 管理画面UI: TypeScript + React（`@wordpress/scripts`、`@wordpress/components`）
- 非同期処理: Action Scheduler（WooCommerce同梱）
- HTTPクライアント: WP HTTP API（`wp_remote_*`）をラップした自前クライアント（Guzzle等の外部依存は避ける。wordpress.org配布のため）

## コマンド

```bash
wp-env start                 # 開発環境起動 (http://localhost:10010, admin/password。tests は 10011。ポートは dev-env スキルの台帳でスロット 01 に固定)
wp-env run cli wp ...        # WP-CLI実行。メモリ不足（上限 128MB）で落ちるときは、プラグインが不要なら --skip-plugins --skip-themes、必要なら docker exec <cli コンテナ> php -d memory_limit=1G /usr/local/bin/wp ...（PR #157）
composer install             # PHP依存（ルートの開発ツール。post-install で無料版・Pro の vendor/autoload.php も作る）
composer lint                # PHPCS (WordPress Coding Standards)。無料版と Pro（テキストドメインを替えて別に検査）
composer analyze             # PHPStan (level 6+)。無料版だけの解析（Pro を参照すると失敗）と Pro の解析
composer test:wpenv          # PHPUnit（ホストから wp-env 経由。無料版 → Pro の順。:free / :pro で片方だけ）
# 特定のテストだけ走らせる: `composer test:wpenv:free -- --filter 'ClassA|ClassB'`（引数は PHPUnit に渡る。R3-7 で直した）
#   テストはプラグインのマウント（wp-content/plugins/<slug>）を cwd にして、ルートの PHPUnit（../../cbjp-dev/vendor/bin/phpunit）で走る。別のパスから起動するとブートストラップが止める
#   `composer test:wpenv:*` の出力をパイプ（`| tr -d '\000-\010\016-\037'` 等）に通して mutate-check.sh の --test-cmd にするときは先頭に `set -o pipefail;`（無いと終了コードがパイプ末尾の 0 になり、全変異が NOT CAUGHT と出る。PR #110）
npx wp-env run cli wp rewrite flush --hard   # 管理画面が「not a valid JSON response」になり /wp-json/ が Apache 404 のとき（.htaccess 欠落の再生成）。permalink_structure が空（新規 wp-env 等）だと flush だけでは直らず、先に `wp rewrite structure '/%postname%/' --hard` が必要（rest_url() が /wp-json/ ではなく ?rest_route= 形式にフォールバックし、OAuth コールバック URL の登録値と食い違う）
npm install && npm start     # 管理画面UIの開発ビルド（watch）
npm run build                # 本番ビルド
npm run test:js              # 管理画面 UI の純粋関数の単体テスト（wp-scripts 同梱の Jest。`plugins/cart-bridge-jp/src/**/test/*.test.ts`。型は `@jest/globals` から import）
bin/build-zip.sh             # 無料版の配布 zip を dist/ に作り、中身を検査する（許可した最上位だけ・追跡しているファイルだけ・--no-dev・Pro の識別子なし。CI・release と同じ）。`--plugin cart-bridge-jp-pro` で Pro の zip（`bin/check-pro-zip.php` が無料版の名前空間なし・版 1.0.0 以上のリリースの設定〔接続先・製品 ID・`Update URI`〕を確かめる。release-pro.yml・`pro-v*.*.*` のタグ）。`--version` はヘッダーの Version と違えば止まる
php bin/readme-release.php plugins/cart-bridge-jp/readme.txt <版>   # readme の Stable tag と Changelog の `= <版> =` の節を確かめ、節を出す（release.yml の GitHub Release の本文・deploy-wporg.yml〔wordpress.org の SVN へ。手動実行だけ〕の検査。R3-4a）
# 無料版の版上げ: グローバルの `/release-bump` を使い、スクリプトのどのモードにも `--plugin plugins/cart-bridge-jp --tag-prefix v` を渡す（claude-skills 596575d で対応。release.yml は `v*.*.*` のタグで動き `v` を外す）。スクリプトはヘッダーの Version・CBJP_VERSION・readme の Stable tag・Changelog の節（日付無しの `= x.y.z =`）を書き換える。必要なら Upgrade Notice と `npm run i18n:pot`（Project-Id-Version）を足し、`bin/readme-release.php` → `bin/plugin-check-zip.sh --build` で確かめる。changelog に `(#n)` を書かない方針なので `check` の PR の突き合わせは `--skip` で外す。Pro は readme.txt が無いので対象外で、ヘッダーの Version・`CBJP_PRO_VERSION` を手で上げて `npm run i18n:pot` → `i18n:po` を流し、`bin/plugin-check-zip.sh --plugin cart-bridge-jp-pro --build` で確かめる（PR #150）。版だけを上げて文字列を変えていないのに、WP-CLI の版の違いで POT・PO に書式だけの大きな差分が出たら、戻して POT の `Project-Id-Version` だけを直す（PR #159）
bin/check-dev-mount.sh       # wp-env がルートをマウントした wp-content/cbjp-dev が HTTP で 403 か（quality.sh・CI）
npx wp-env run cli wp plugin check cart-bridge-jp --checks=plugin_readme,plugin_header_fields,trademarks   # readme・プラグインヘッダー・商標の検査（R3-3）
bin/plugin-check-zip.sh [--plugin cart-bridge-jp-pro] [--build] [--verbose]   # 配布 zip（既定は dist/<slug>-<版>.zip。--build で作ってから）に Plugin Check を掛け、コードごとに数える（ERROR があれば非ゼロ。Pro は readme の無い ERROR と `Update URI` の `plugin_updater_detected` だけ除く）。実行ごとの dist/plugin-check.XXXXXX/ に展開し、cli コンテナで `wp plugin check <ディレクトリ> --slug=<slug>` を実行する。R3-5b・R3-4b は wp-content/plugins/ に別名で置いて手で回していたが、パスと --slug で渡せばフォルダ名由来の TextDomainMismatch が出ず、ほかに見つかるものは同じ。-- の後は wp plugin check に渡る（--include-experimental・--mode=update）。集計の回帰テストは bin/test-plugin-check-zip.sh（quality.sh・CI）
# アンインストールの実機確認は tests サイトで `npx wp-env run tests-cli wp plugin uninstall cart-bridge-jp --deactivate --skip-delete`（--skip-delete が無いとマウント元のリポジトリのファイルが消える。テーブルの削除はテスト基盤が DROP TEMPORARY TABLE に書き換えるのでユニットテストでは観測できない。PR #120）
# プラグインの更新の実行（`wp plugin update`・管理画面の「今すぐ更新」= Plugin_Upgrader）は dev・tests サイトで行わない（プラグインのディレクトリはリポジトリのマウントで、上書き・削除で作業ツリーが消える。更新の配信の確認は transient と package の取得までにする。PR #125）
```

## コーディング規約

- WordPress Coding Standards（PHPCS: `WordPress` ruleset + PSR-4クラス構成）
- UI文字列は英語で書き、`__( 'Text', 'cart-bridge-jp' )`（Pro は `'cart-bridge-jp-pro'`）で必ずi18n化。日本語訳は `languages/cart-bridge-jp-ja.po`（Pro は `plugins/cart-bridge-jp-pro/languages/cart-bridge-jp-pro-ja.po`。JS が無いので JSON なし。R3-8d）。**無料版は配布物に訳を入れない**（translate.wordpress.org の言語パックで配る。ja.po はそこへ取り込む元。`load_plugin_textdomain()`・ヘッダーの Domain Path・`wp_set_script_translations()` のパスを足さない。審査は `phpcs:ignore` の注釈を見ずに指摘する。issue #144。`TranslationsTest` が止める）。Pro は .mo・.l10n.php を同梱する。`translators:` コメントは `__()` の直前に置く（三項演算子の `?`・`:` の前に置くと WP-CLI 3 の make-pot が認識せず、`i18n:check` が落ちる。PR #157）。**文字列を足す・変えたら同じ PR で**（Pro も）`npm run i18n:pot`（ビルドしてから POT。JS は `build/index.js` から抜く）→ `npm run i18n:po` → 足された項目を訳す（用語集は `docs/03` §6「翻訳（R3-2）」）→ `npm run i18n:compile`。版を上げたときも `npm run i18n:pot` で POT の `Project-Id-Version` を作り直す（`i18n:check` は文字列だけを比べヘッダーは見ないので CI は通るが、Copilot は「落ちる」と指摘する。PR #139 G1-1）。CI（`npm run i18n:check`。`bin/i18n.sh` は `--plugin` が無ければ両プラグイン）と両方の `TranslationsTest` が、POT の鮮度・訳の漏れ・プレースホルダの食い違いを止める。Pro の訳のパスの登録（メインファイルの `cbjp_pro_load_textdomain()`）は、WooCommerce・無料版を確かめる `cbjp_pro_bootstrap()` のガードの外に置く（中に置くと前提条件の通知が英語のまま出る。PR #109 G1-1）。PHP でも訳した文を `' '` でつながず、`__( '%1$s %2$s', <ドメイン> )`（翻訳者コメントは無料版と同じ文言）を通す（JS は `joinSentences()`。日本語訳で「。 」が残る。Pro の設定画面が 4 か所で `' '` を使っていた。PR #130）。Copilot は `.mo`（バイナリ）・`.l10n.php`（1 行）の差分を読めず「コンパイル済みの訳が無い」と誤検知し、ラウンドをまたいで再掲する。`git show <sha>:<path> | grep -a` と `TranslationsTest` の結果で確かめて返信する（PR #136 G1-2）。削除した `.mo` も差分に出ず「生成物の片付けが残っている」と指摘する（`git diff --stat` の `Bin … -> 0 bytes` で確かめる。PR #145 G2-B1）
- `readme.txt` は配布物。事実の記述（取り込む／送るデータ・外部への接続）は実装を読んで書く。過去の版の挙動（changelog・Upgrade Notice の旧版向けの項目）は、今のコードから類推せず、その版のタグのコード（`git show v0.1.0:<path>`）を読んで書く（PR #111 では Copilot が 3 ラウンド続けて readme の細部の誤りを見つけた。PR #119 では 0.1.0 の挙動の記述の漏れ・誤りを独立レビューが 3 件見つけた）。公開しなかった版がある（1.0.0 は審査中に 1.0.1 へ差し替え、wordpress.org にも GitHub Release にも出していない）ときは、changelog の「First release」「no longer」と Upgrade Notice を、最初に公開する版を基準に書く。wordpress.org は更新先の版の Upgrade Notice しか出さないので、0.1.0 のサイトは 1.0.0 の通知を見ない（PR #146 で Copilot が「First release」を指摘した）。`ReadmeTest` が `CBJP_VERSION`・プラグインヘッダー（Description は `plugins/cart-bridge-jp/composer.json` の `description` とも）・`WarningCatalog` のエクスポートの対処文・スクリーンショットの連番と照合し、件数の上限の記述・無料版の範囲を説明する箇所の顧客・受注・クーポン・決済・配送の記述が無いこと、Pro の FAQ が Pro を名指しすること（版 1.0.0 以上では URL も）、Upgrade Notice が 300 字以内でマークアップを含まないこと、版 1.0.0 以上ではその版の Changelog の節があること（`bin/readme-release.php`）、Source code の節がルートの `package.json` の `build` のパス（`src/` → `build/`）と合うことを確かめるので、これらを変えたら同じ PR で readme も直す
- コードコメントは日本語可
- 入力は必ずサニタイズ、出力は必ずエスケープ、DB操作は `$wpdb->prepare()`
- APIトークン等の機密情報は暗号化して保存（`Support\TokenStore` 経由。オプションテーブルに平文保存禁止）
- nonce/capabilityチェック必須（管理操作は `manage_woocommerce`）
- `$wpdb->insert()`/`update()` はnull値を特別扱いしSQLのNULLとして書き込むが、生の `$wpdb->prepare()` + `query()` はnullを `%s` プレースホルダー経由で空文字列に変換してしまう（`vsprintf()` の挙動）。NULL許容カラムへ生クエリでnullを書く場合は `NULLIF(%s, '')` 等で明示的に変換すること
- `register_rest_route()` で `args` スキーマ（type検証）を定義しないルートは、クエリパラメータが配列（例: `?job_id[]=1`）で渡り得る。スカラー値を期待するパラメータは `is_scalar()` で検証してから使うこと。さらに `WP_REST_Request::get_param()`/`get_params()` はGETはクエリ文字列、PUT/POST/DELETE等はボディを**URLパスより優先**してマージする（`get_parameter_order()`）ため、URLパスがリソースを名指しするパラメータ（例: `/settings/mappings/{platform}` の `platform`）を `get_param()` で読むと、クエリ/ボディの同名スカラー値で意図しない別リソースへ読み書きが向いてしまう。リソースを識別するパスパラメータは必ず `get_url_params()` で取得すること
- 既知の危険パターンの指摘を受けたら、その1箇所だけでなく同一ファイル内の類似呼び出し全てを grep 等で洗い出して横展開すること（`platform` の `get_url_params()` 化は issue #32/PR #33 で 6 箇所、`run_id`/`id` は PR #34 で 5 箇所を、いずれも初回の指摘時に取りこぼしていた）。**横展開の範囲は同一ファイル内に限らない**: 同じ書込み先（同じリポジトリ・同じテーブル）に対する別ファイルの類似処理も確認すること（`Sync\Exporter::process_items()` が持つ「remote_idが変わったら`upsert()`前に旧mapping行を`delete_one()`する」防御を、新設した`Woo\Tools\PushIntentResolver::resolve_link()`には最初適用し忘れていた。issue #73 G3-3）。文言・仕様を変えたときは、docs・backlog に引用した旧文言も `git grep` で揃える（PR #97 G1-1: R1 で変えた 409 の文言が backlog の対応済み欄に残った）
- PHP のメソッドの途中の引数を外す・並べ替えるときは、テストと `.claude/skills/` を含む全呼び出し元を `git grep` で直す。PHP は余分な位置引数を黙って捨て（エラーにならない）、後ろの引数（`job_id` など）が null に化けて、それを見るアサーションが空振りする。PHPStan の設定はテストを解析しないので検出しない（R3-6a R1-1: `run_page( …, null, null, 9301 )`。一時的に level 0 でテストを解析すると見つかる）
- DBマイグレーション（`Activator::maybe_upgrade()`等）は `admin_init` 限定のフックに登録しないこと。プラグイン更新後に誰も管理画面を開かないまま Action Scheduler・REST（`admin-ajax.php` も `admin_init` を発火しない）が先に走ると、新テーブルがまだ無いまま処理が進み、依存する書込みが黙って失敗・スキップされうる（issue #73 G3-2）。`Plugin::boot()` 自体が `plugins_loaded` から呼ばれる設計なら、そこで直接（別フックを介さず）呼ぶこと
- フィクスチャの匿名化で実ドメイン（例: `shop-pro.jp`）を部分置換（サブドメイン名だけ変更）すると、ドメイン全体が予約済みexampleドメインでないため匿名化ルール違反になる。ドメインは丸ごと `example.com`/`example.jp` に置き換えること。自由入力欄（`note`/`other`/`answer_free_form*`等）は中身が無害に見えても内容に関わらず必ずプレースホルダーへ置換する
- 実店舗の調査で得た値（商品・顧客・受注のID、ホスティング先、店舗の業務上の件数）は、フィクスチャ以外（テストの値・コード／テストのコメント・docs・レビュー記録・PR本文・コミットメッセージ）にも書かない。店舗は「ちくわ実店舗」「クラフト実店舗」と呼び、店舗名・ドメインを書かない。混入を洗うときは数字の表記揺れ（`1,234`/`1234`・`(12)`・`3+2 種` のような形）まで grep する（R3-1 後の掃除で `WarningCode.php` の docblock に受注件数が残っていた）。混入に気付いたら**push前に**コミットを作り直す（PRのコミット一覧はsquash後も残る。PR #90 R1-1・PR #92 R1-S7 で2回発生）
- wp-env がマウントしたディレクトリは HTTP で配信される（`0.0.0.0` で待ち受けるので同じネットワークから読める）。プラグインのディレクトリ（`plugins/*/`）はそのまま配信されるので、データ・資格情報・ローカル出力を置かない（R3-7 より前はルートがプラグインとしてマウントされ、gitignore 済みの `colorme.env` が実測 200 で読めた）。ルートは `wp-content/cbjp-dev` にマウントされ（テスト・i18n・スキルの `wp eval-file` 用）、ルートの `.htaccess`（`Require all denied`）で拒否する。`bin/check-dev-mount.sh` が 403 を確かめる。ローカル出力（`dist/`・`.live-verify/`・`.rehearsal/`）はルートに置く（PR #103 G3-1・R3-7）
- PHPの`??`（null合体）演算子はベースがnullの配列アクセス（例: `$possiblyNull['key'] ?? $default`）でも警告を出さない。Copilotレビューはこのパターンを誤って「null配列アクセス警告」と指摘することがあるため、同種の指摘は鵜呑みにせず`php -r`等で実際に検証すること。ただし**ベースが配列でもnullでもないオブジェクト**（壊れた option の `stdClass` 等）は `??` でも `Error: Cannot use object of type stdClass as array` になる（実測。PR #80 G3-2 は独立レビューが「`??` の isset 意味論で安全」と断定して見落とし、Copilot の指摘が正しかった）。外部由来の値（option・フィルター戻り値）のキーを読む前は `is_array()` で守る
- `add_option()` は「無ければ作る」の原子的な操作ではない: このリクエストの `notoptions` キャッシュに「無い」とあると DB を確かめず、`INSERT … ON DUPLICATE KEY UPDATE` で別のリクエストが先に作った行を上書きする（`wp-includes/option.php`）。同時の初回作成で先に保存された値を使いたいときは、`$wpdb->prepare()` の `INSERT IGNORE` で作り、キャッシュ（値と `notoptions`）を捨てて DB から読み直す（Pro の `LicenseStore::instance()`。PR #123 G1-1）
- `wpdb::get_var()` は値が空文字列の行でも null を返す（`'' !== $value` で判定している）。「行が無い」と「値が空」を区別する必要がある読み（ロック・CAS の現在値など）は `get_row( …, ARRAY_A )` を使うこと（PR #96: 空の値のロック行を「解放済み」と誤認し、永久に塞いでいた。テストで検出）
- `$wpdb->get_col()`・`get_results()` と Action Scheduler の `as_get_scheduled_actions()`／`as_has_scheduled_action()` は、照会が失敗しても空・false を返す。`get_option()` も照会の失敗で既定値を返し、このリクエストの `notoptions` に「無い」と記録する（失敗と「無い」を分けたい読みは `$wpdb->prepare()` の `get_row()` で行を読む。PR #154）。空を「対象が無い」と読んで完了・中断・削除を決める処理は、`$wpdb->last_error` で失敗を見分け、確かめられなければ何もしない側に倒す（PR #135: 候補の照会の失敗でパスワード設定メールの送信を「完了」にし、残りの顧客を黙って飛ばしうる形だった。G2-3・G3-1）
- `get_user_meta()`／`get_post_meta()` の単一値（第 3 引数 `true`）は「メタが無い」と「空のメタ」をどちらも `''` で返す。区別が要る印（作成時の値を控えたか、など）は `metadata_exists()` で読む（Pro の `CustomerWriter` の `_cbjp_created_remote_id`。控えた空の値を「無い」と読むと別の顧客の ID が作成時の値に化けた。R3-5b review-loop R1-L2）
- `delete_user_meta( $id, $key, $value )`・`update_metadata()` は行を選んでから ID で書き換えるので、値を比べて書き換える（CAS）用途には使えない（選んだ後に別のリクエストが同じ行を書き換えると、新しい値ごと消す・上書きする）。値の一致を条件にするときは `$wpdb->prepare()` の `DELETE`／`UPDATE … AND meta_value = %s` を 1 文で書き、直後に `wp_cache_delete( $id, 'user_meta' )`（Pro の `PasswordEmail\SendRecord`。PR #135 G1-2・G2-2）
- 1 リクエストの中だけのメモ化（フィルターを通した結果など）を `wp_cache_set()` で書くときは、グループを `wp_cache_add_non_persistent_groups()` で永続しない設定にすること。Redis・Memcached のサイトでは独自のグループもリクエスト・cron をまたいで残り、フィルターの結果が固定される（既定のキャッシュでは何もしない関数なのでテストでは気付けない。`Woo\Support\TaxClass::classify()`、PR #107 G3-B1）
- CopilotレビューはJSXの真偽値プロパティ省略記法（`<Component someProp />` は `someProp={true}` と等価）を「未宣言の識別子への参照でReferenceErrorになる」と誤検知することがある（実例: `reportsAvailable`単体の記述、E2-4 PR #53 G3）。`tsc --noEmit`/ビルドが通っていれば構文として正しいため、鵜呑みにせず型チェック結果で検証すること
- Copilotレビューは「PHPUnitのテストクラス内で `update_option()` した値が、後続のテストメソッドに漏れる（順序依存で既定値テストが壊れる）」と指摘することがあるが、WPコアのテストフレームワーク（`abstract-testcase.php`）は各テストメソッドの終了時に `$wpdb->query('ROLLBACK')` を実行し、`update_option()` を含むDB書込みをテストごとに戻す（既存の「WPテストスイートは各テストクラス終了時にCOMMITし options は消さない」はクラス終了時の話で、同一クラス内のテストメソッド間には当てはまらない）。指摘を受けたら該当テストを問題の順序に一時的に並べ替えて実行し、実際に落ちるか確認してから判定すること（並べ替え後は必ず元に戻し `git diff` が空であることを確認する。PR #84 G3で2件とも誤検知と確定）。テストで足したフック（`add_filter()`。`pre_http_request` など）も各テストの `tear_down()` が `_restore_hooks()` で戻すので、「後続のテストに漏れる」は同じく誤検知（PR #123 G1-3。ソースと一時テストで確認）
- 安全側の判定に使うboolを配列から復元するときは `(bool)` キャストを使わないこと。`(bool) '0'` は `false`、`(bool) 'false'` は `true` になるため、壊れた値・型違いが「安全」の宣言に化けてフェイルクローズを迂回しうる（`CanonicalCoupon::from_array()` の `has_unsupported_restrictions` が実例。issue #15）。`is_bool()` で実boolのみ受け、それ以外は不明（null）へ倒す
- `update_option( $name, $value, false )` は値が同じなら autoload を変えずに戻る（WP-CLI などで autoload ありに作られた行が残る）。autoload を外す option は保存のたびに `wp_set_option_autoload( $name, false )` も呼ぶ（PR #120 G1-1）。bool を option に保存すると別のリクエストでは `'1'`/`''` で戻るので、安全側の判定に使う値は `'yes'`/`'no'` で保存し `'yes' ===` で読む（`Core\Uninstaller`）
- **例外のメッセージもエスケープの対象**（Plugin Check の `WordPress.Security.EscapeOutput.ExceptionNotEscaped` は ERROR で、wordpress.org の申請で掛かる。R3-5b で `phpcs.xml.dist` の除外を外した。テスト・`bin`・`.claude` は対象外）: 式展開した文は `sprintf( '… "%s" …', esc_html( $x ) )`、
  文でない引数（コード・ID・context・元の例外）と ASP・WP の HTTP API の文（`esc_html()` すると REST の JSON を経て画面に実体参照の文字のまま出る）は理由つきの `phpcs:ignore`（指摘は引数の行に出るので、複数行の `throw` は `phpcs:disable`／`enable` で囲む）。int は `(int)` でよい。`try` の中の throw と `throw $e;` は指摘されない。例外クラスのコンストラクタで文を組み立てるときも、式展開する値は `esc_html()` に通す（phpcs は `throw` の引数しか見ないので指摘しないが、Copilot は指摘する。PR #136 G1-1）
- PHPCS（`WordPress-Extra` + `Universal.Operators.DisallowShortTernary`）は短縮三項演算子 `?:` を**エラー**にする（`?? ` のnull合体とは別物）。フォールバック値には `$a ?? $b` か、複数候補から最初の非空値を選ぶ自前ヘルパー（例: `Cast::first_non_empty()`）を使うこと
- `composer lint` は **warning でも失敗**する。踏みやすい4種: `Generic.CodeAnalysis.AssignmentInCondition`（`if` の条件式内の代入。`??=` も対象。先に変数へ組み立ててから判定する）、`Squiz.PHP.CommentedOutCode`（バッククォート付きの識別子が多いコメントを「コメントアウトされたコード」と誤検知する。文言を直す）、`WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound`（1 行に複数キーの連想配列。`vendor/bin/phpcbf` で自動修正できる）、`Generic.CodeAnalysis.UnusedFunctionParameter`（基底クラスの既定実装で使わない引数。コードが `.Found` と `.FoundAfterLastUsed` の 2 つあるので、ファイル単位で理由を書いた `phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter` にする）。ファイルを書いた後の整形フック（phpcbf）は `WordPress.WP.CapitalPDangit` で文字列の小文字の `wordpress` を `WordPress` に黙って直すので、コンテナ名（`http://wordpress/`）など小文字が意味を持つ値は文字列で書かず別の値から作る（`wp_parse_url( 定数, PHP_URL_HOST )`。PR #127）
- テストでJSONフィクスチャを読む際は `file_get_contents()` ではなく `wp_json_file_decode( $path, [ 'associative' => true ] )` を使うこと。`file_get_contents()` はPHPCSの `WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents` warningの対象になり `composer lint` が失敗する
- `wp_kses_post()` の出力は WP の版で変わる。7.1 までは `<script>alert(1)</script>` のタグだけを除いて中の文字を残し、7.2 は既定で HTML API で解析して script/style を中身ごと除く（閉じタグが無ければ後ろも全部消える）。テストの期待値は `apply_filters( 'wp_kses_force_legacy_parser', true )` で分け、それぞれ正確な値で確かめる（PR #157）
- `esc_url_raw( $url, [ 'http', 'https' ] )` だけでは「http/https の URL に限る」検証にならない: scheme の無い `example.com/pro` には `http://` を補って通し、`https:example.com/pro`（host 無し）もそのまま通す（実測。scheme は小文字化される）。外部由来の URL は先に `wp_parse_url()` で scheme と host を確かめてから `esc_url_raw()` すること（R3-6a で削除した `Sync\LimitPolicy::pro_url()` で対処した。R3-0h）
- 照合に使うトークン（状態ファイルと DB の結び付けなど）を `wp_generate_password()` で作らない。`random_password` フィルターで記号が足されることがあり、形の検査（`[A-Za-z0-9]{32}` など）に落ちる。`bin2hex( random_bytes( n ) )` を使う（PR #127 G1-8。Pro の `LicenseStore::instance()` も同じ）
- ライセンスキー・API の資格情報のように 1 文字違えば別の値になる入力を `sanitize_text_field()` で整えない。`%XX` の並び・タグ・改行を黙って取り除き、別の値にして保存・送信する（`_sanitize_text_fields()`）。`wp_unslash()` だけにして `\z` の正規表現で形を確かめ、違えば拒否する（Pro の `LicenseManager::normalize_key()`、PR #123 R1-6。無料版の資格情報も制御文字の除去だけ。`Admin\RestController`）
- WooCommerceのAPI挙動は「同系クラスだから同じはず」の推測が外れる。判断前に wp-env 内の実ソース（`wp-env run cli -- grep -n -A20 "function xxx" /var/www/html/wp-content/plugins/woocommerce.latest-stable/...`）か `wp eval-file` での実測で確認すること。例: `WC_Coupon::__construct()` は `'shop_coupon' === get_post_type($data)` でpost typeを検証するため、削除済みIDでも例外を投げず新規作成扱いになる（他writerで必要なstale-IDフォールバックはCouponWriterには不要）。レビュー指摘に対してテストを書いたら修正なしで通った場合は、指摘自体が誤りである可能性をまず疑うこと
- CSV出力の無害化（OWASP CSVインジェクション対策）はセル先頭が `=`/`+`/`-`/`@` かどうかの判定だけでは不十分。値中に生のタブ/CR/LFが残っていると `fputcsv()` のクォートでCSV自体は壊れなくても、改行区切り前提の後続パーサーで行構造が崩れうる。数式判定の前に全ASCII制御文字を除去すること（`DryRunReportCsv::harden()` 参照。Pro版の301リダイレクトCSV等、今後のCSV出力機能にも適用すること）
- 変換層と writer をフィクスチャで別々にテストしても、`CanonicalProduct::$options` のような「配列プロパティの意味論」の層間ズレは検出できない（`CanonicalProduct::$options` にバリエーション軸の名前が混ざる問題〔`adapters-colorme.md` 参照〕はユニットテスト全通過のまま実機 dry-run で初めて判明した）。Canonical の配列プロパティの意味を変える／新しく使うときは transformer→writer を通す結合テストか実機 dry-run で確認すること
- `__()` の言語は `determine_locale()` が決める。REST の要求では `_locale=user`（`apiFetch` が付ける）が JSON の要求（`wp_is_json_request()`）のときしか効かず、`<a href>` で開く CSV のような JSON でない応答はサイトの言語になる。翻訳した文字列を書く間だけ `switch_to_user_locale( get_current_user_id() )` し、切り替えたときだけ `restore_previous_locale()` で戻す（`RestController::get_run_report()`）。テストで言語を偽る `locale` フィルターは優先度 1 で足す（既定の 10 だと `WP_Locale_Switcher` の切替を上書きし、切替を外す変異が通る）。翻訳された時点の言語は `gettext` フィルターの中の `determine_locale()` で記録する。WP のテスト基盤は言語の切替を戻さないので `tear_down()` で戻す（PR #108 R1-7・R2-2）
- `rest_do_request()` に渡す `WP_REST_Request` のルートにクエリ文字列（`/limits?platform=x`）を含めると `rest_no_route` になる。`set_query_params()` を使うこと。また `rest_pre_serve_request` でストリーミングするルート（CSVレポート等）は `rest_do_request()` では body が null になるため、実HTTP（アプリケーションパスワード等）で確認すること
- `rest_pre_serve_request` 等「1回だけ発火して自身をremove_filterする」前提のフィルターコールバックは、そのフィルターが必ず発火するとは限らない経路（`rest_do_request()`/`$server->dispatch()` 直接呼び出し等）があると自己解除されず残留し、後続の無関係な呼び出しで誤発火しうる。コールバック内でオブジェクト同一性等により「自分宛の呼び出しか」を判定するガードを必ず入れること。コア由来フィルターの引数型はdocblockで確認する（`rest_pre_serve_request` の第2引数は `WP_REST_Response` ではなく `WP_HTTP_Response`）
- `TokenStore::is_connected()` と `needs_reconnect()` は排他（保存済みトークンが復号できない場合、`needs_reconnect()` はtrueを返すが `is_connected()` は必ずfalse）。UIで接続状態を判定する際は `connected` 単体ではなく両フラグの組み合わせで見ること。`connected` だけを見ると「要再接続」状態を「未接続」と区別できず、再接続を促す文言・ボタンラベルの出し分けを取りこぼす。要再接続では資格情報の保存（`PUT /connections`）も認可 URL の取得も失敗し、切断（Clear saved credentials）が唯一の復旧手段になる（backlog `r3-0p-guard-disconnect/R1-X1`）。切断を止める・run のキャンセルへ誘導するときはこの状態で行き止まりにしないこと: Import/Export/Mappings タブは接続済みのプラットフォームしか並べず、どの状態でも run をキャンセルできるのは Tools タブだけ（PR #97 R1-1）
- `register_rest_route()` の `args` に `sanitize_callback` を明示すると、WP は既定の `rest_parse_request_arg`（スキーマ検証＋サニタイズ）を適用しなくなり、`type: string` を書いていても配列は弾かれない（`WP_REST_Request::sanitize_params()` は `sanitize_callback` 未指定かつ `type` ありのときだけ既定を補う。`has_valid_params()` は `validate_callback` が無ければ何も検証しない）。`sanitize_callback` を付ける引数には必ず `validate_callback => 'rest_validate_request_arg'` を併記すること（`RestController` の `/tools/*` 参照）
- `register_rest_route()` で route レベル（エンドポイントの配列の外）に書いた `args` は、その route の**全エンドポイントに合流する**（`wp-includes/rest-api.php`）。1 つのメソッドだけ検証したいときは、そのエンドポイントの配列に `args` を書く。route レベルに書くと、`args` を持たない既存のメソッドの振る舞いまで変わる（`GET /runs` を足したとき、`POST /runs` の配列の `platform` が 404 から 400 に変わりかけた。PR #95）
- `wp_delete_user()` は capability を一切見ない。`manage_woocommerce` ゲートの REST から呼ぶ場合、shop_manager（`delete_users` を持たない）が WP 管理画面でできないアカウント削除を行えてしまうため、必ず `current_user_can( 'delete_user', $user_id )` を併せて確認すること（R3-6a で削除した `SampleCleanup::can_delete_user()` で対処した）
- WooCommerce は `wc_modify_map_meta_cap()`（`map_meta_cap` フィルター）で、非管理者による管理者アカウントへの `edit_user`/`delete_user`/`remove_user`/`promote_user` を `do_not_allow` にする。テストで「capability は持っているが別ガードで止まる」ことを検証したい場合、管理者を対象にした `current_user_can( 'delete_user', $admin_id )` は WC 側で先に false になるため、自分自身など非管理者を対象に capability の開通を確認すること（R3-6a で削除した `SampleCleanupTest` で使った）
- DBに保存済みの値を読む用の寛容なサニタイズ関数（不正なエントリを黙って読み飛ばし、エンドポイント自体を落とさないためのもの）を、REST PUT等の書込み入力検証に流用しないこと。書込み側で使うと、1件でも不正な値（非スカラー等）を含むリクエストがそのエントリだけ読み飛ばされて「成功（200）」を返し、既存の正当なデータが黙って消える。書込み検証は専用の関数（1件でも不正なら`null`を返しリクエスト全体を拒否）に分離すること（issue #27）
- 設定値（例: `cbjp_settings_{platform}`のマッピング）を検証・保存する関数が制御文字除去やtrim等の正規化を行う場合、その値の「候補一覧」を生成する別の経路（UIのプルダウン候補等）でも同じ正規化を適用すること。候補生成側だけ正規化を怠ると、空白・制御文字のみの値が候補上は非空に見えるのに保存時には空文字列化して拒否される、または前後の空白ごと異なるキーとして保存され選んだ項目が保存後に消える、という食い違いが起きる（`Admin\RestController::normalize_mapping_token()`が3箇所で共有する形に統一した実例。issue #39）
- 正規表現で「完全に指定パターンとだけ一致するか」を検証する場合、終端アンカーは`$`ではなく`\z`を使うこと。PCREの`$`は末尾改行の直前にもマッチするため、`^[0-9\-]+$`のような形式チェックは末尾に`\n`が混入した値（例: `"0312345678\n"`）を誤って「一致」と通してしまう
- `mb_strlen()`等のmbstring関数はホストにmbstring拡張が無くても、WordPress core自身（`wp-includes/compat.php`）が`function_exists()`ガード付きのポリフィルを無条件に提供する。プラグインコードは常にWPブートストラップ後に実行されるため、レビューbotが「mbstring拡張の宣言漏れ」を指摘しても誤りであることが多い（`composer.json`への`ext-mbstring`追加は不要。issue #44）
- IDE/エディタが出す phpcs 診断（短縮配列構文・ファイル名規約・docblock 等）はリポジトリの `phpcs.xml.dist` とは別のルールセット由来のノイズで、`composer lint`（単体は `vendor/bin/phpcs -s <file>`）が通っていれば対応しないこと。判断は必ずリポジトリの設定で行う（実測: `.claude/skills/*/templates/mu-plugin-mock-adapter.php` は IDE が 16 件のエラーを報告したがリポジトリ設定では exit 0）

## アーキテクチャ原則（詳細は docs/00-plan-overview.md）

1. **アダプタパターン**: 各ASPは `Adapters\AbstractPlatformAdapter`（`PlatformAdapter` の基底実装。原則8）を継承して実装し、`AbstractPlatformAdapterTest::test_bundled_adapters_extend_base` の対象にも加える。プラットフォーム固有コードをアダプタ外に書かない
2. **正規化モデル**: ASP⇔Woo間は必ず `Canonical\*` モデル（CanonicalProduct等）を経由。直接変換禁止
3. **capability宣言**: 各アダプタは `capabilities()` で可否（カテゴリ作成可否・削除可否等）を宣言し、UI/ジョブ側が分岐
4. **破壊的操作の禁止**: リモート側データのDELETEは行わない（MakeShopは技術的に可能だが、削除は「非公開化」提案に留める）。ローカル側も上書き前にdry-run/プレビューを提供
5. **レート制限遵守**: 全API呼び出しは `Support\RateLimiter` 経由（カラーミー: 120req/分）
6. **再開可能なジョブ**: バッチはカーソル方式で中断・再開可能に。進捗は `cbjp_jobs` テーブルに永続化
7. **無料版/Pro版の分離**: D27（`docs/03` §10.0）。無料版に件数・期間の上限、上限を外すためだけのフィルター、ライセンスの確認、押せない Pro の UI を足さないこと（ガイドライン 5・9・11。R3-6a で D15 のサンプル上限・`LimitPolicy`・`cbjp/limits/*`・Pro 案内を削除した。`ReadmeTest`・`JobManagerTest` が上限の記述・旧フィルターの復活を止める）。**無料版は商品系（カテゴリ・タグ・商品・在庫・レビュー）だけを持ち、顧客・受注・クーポンのコード・警告コード・`PlatformAdapter`/`Capabilities` のメソッドと引数を置かない**（R3-6c1 で Pro へ移した。無料版の `FreeScopeTest` が戻る退行を止める）。ライセンスで変わる制限は Pro が拡張点（`EntityType::dry_run_only_reason()` など）から宣言し、無料版の `includes/`・`src/` にはコメントも含めて license／ライセンスの語を書かない（`FreeScopeTest` が止める。R3-8b で docblock の語が引っかかった）。Pro のコードは `plugins/cart-bridge-jp-pro/` に置き、無料版（`plugins/cart-bridge-jp/`）からは参照しない（D29）。Pro は無料版の拡張点から足す: 実体の種類は `Entities\EntityType` を継承して `cbjp/entity_types/register` で登録し（無料版に実体の名前で分岐するコードを足さず、種類のメソッドに既定実装つきで足す）、ASP ごとの顧客・受注・クーポンの API は Pro の `Adapters\CommerceAdapter` を `cbjp/pro/commerce_adapters/register` に登録する（種類は `CommerceAdapters::get()` で引き、プラットフォームで分岐しない）。Pro が参照してよい無料版のクラスは `docs/03` §10.0「Pro が使ってよい無料版の API」だけで、Pro の `FreeApiSurfaceTest` が一覧の外の参照を止める（一覧を変えるときは docs/03 も直す）。Pro が新しい無料版の API を使うときは無料版の `CBJP_EXTENSION_API_VERSION` を上げ、Pro の `CBJP_PRO_REQUIRED_EXTENSION_API` を合わせる（古い無料版では Pro が起動せず更新を促す）。継続同期は販売しない（D14）
8. **アダプタ拡張点の信頼境界**: `cbjp/adapters/register` フィルターはPro版アドオン等の外部コードが使う拡張点。返り値の型はdocblock上の契約でしかなく実行時に強制されないため、アダプタの戻り値（`connection_fields()` 等）は信用せず防御的に検証する（不正な1アダプタが全体のAPIエンドポイントを落とさないように）。`Canonical*`モデルのコンストラクタも同じ境界。新しい引数は必ず`extras`より後ろに追加し、既存引数の位置を動かさないこと。外部アダプタが位置引数で `new CanonicalProduct(..., $extras)` のように呼び出しうるため、位置がずれるとTypeErrorになる。`CanonicalProduct::$variants`のような配列<配列>型プロパティも同じ信頼境界の一部で、各要素が配列であるか`is_array()`で確認せずオフセットアクセスしないこと（非配列要素はTypeError/Errorでジョブ全体を落としうる）。**値オブジェクトのコンストラクタ引数を具体的な型（`array`等）で宣言すると、その型と違う値を渡された時点でPHP自身が例外を投げ、内部の正規化コード（`to_array()`等）に到達する前に呼び出し元ごと落ちる**。境界を越える引数は宣言型を`mixed`にして受け取り、検証・正規化はメソッド内で行うこと（`Capabilities::$beta_features`が実例。issue #75 G1-1）。**`PlatformAdapter`自体の外部互換ポリシー（D20、issue #49）**: 外部アダプタは`PlatformAdapter`を直接implementsせず`AbstractPlatformAdapter`を継承する。v1.0.0公開前はインターフェースへの追加・変更を許容するが、公開後は既存シグネチャを変えず、新メソッドは`AbstractPlatformAdapter`に既定実装を添えて追加する。値オブジェクト（`Capabilities`等）の新しい引数は末尾に既定値付きで追加する。契約テスト（`AbstractPlatformAdapterTest`）の運用と公開時の固定手順は `.claude/rules/adapters-colorme.md` と `docs/03-design-decisions.md` §2「外部互換ポリシー」。**`cbjp/entity_types/register`（R3-6b1。`Entities\EntityType`・`MappingKind`・`LinkSource`）も同じ境界**: 外部の種類の戻り値は型だけでなく値の範囲（件数が要求以下か・返した ID が問い合わせた ID の部分集合か・列挙値〔重大度・通貨〕が既知か）まで確かめ、壊れた要素を除いて残りを使うのではなく結果ごと捨てる（fail-closed）。例外は、一覧・レポート・1 ページの処理を落とさないよう呼び出し側で握る（PR #115: Copilot が G1〜G3 で 7 件、すべてこの形）。**無料版と拡張が同じ値で判定するもの（OAuth のスコープなど）を拡張から受け取る口はフィルターにしない**: フィルターの鎖は先の拡張の例外・後の拡張の置き換えで途中から失われ、無料版の要求と拡張の判定が黙ってずれる。何も実行しない宣言用の静的レジストリ（`Adapters\OAuthScopes::add()`）にし、テストは `tear_down()` で `reset()` する（PR #118: G1 で優先度を最後にしても先の例外は防げず、G3 で宣言に変えた）
9. **境界データはフェイルクローズで検証**: ASPレスポンスのenum/必須値は「required」とスキーマ明記されないことが多く、欠損・不正値・想定外の新値がありうる。既知の除外値を否定する形（`!== 'x'`）ではなく既知の許可値を肯定する形（`=== 'x'`）で判定し、解釈できない値は安全側（除外/private/在庫切れ/例外）に倒すこと。楽観的デフォルト（公開・無期限・在庫あり・数量1等へのフォールバック）は金銭的リスクや誤出荷に直結する

## トピック別ルール（`.claude/rules/`）

長い落とし穴集はパス指定ルールへ分割してある（Claude Code は**該当ファイルを Read したときだけ**読み込む）。CLAUDE.md にある規約と同格の**必須ルール**で、
触るファイルに対応するものは実装・レビューの前に必ず読むこと（Codex/Copilot など Claude Code 以外のツールやサブエージェントは自動では読み込まないため、明示的に開くこと。`AGENTS.md` も参照）。

| ファイル | 内容 | 対象パス（`plugins/*/` 配下。`.claude/`・`bin/`・`.github/` はルート） |
|---|---|---|
| `.claude/rules/adapters-colorme.md` | ASP アダプタ共通の基準（境界データ・`Page::$total`・push の部分失敗・税込換算）とカラーミー API の癖（クーポン・画像・税・`pref_id`・受注明細ほか） | `includes/Adapters/**`, `includes/Canonical/**`, `AddressMapper`, `tests/fixtures/**` |
| `.claude/rules/woocommerce-api.md` | `WC_Order`/`WC_Product`/`WC_Coupon`/在庫/税/term/`save()`/`WC_Email` など WooCommerce の実測結果 | `includes/Woo/**`, Pro の `includes/PasswordEmail/**`・`templates/emails/**` |
| `.claude/rules/sync-export-tools.md` | Importer/Exporter/JobManager・実体の種類のレジストリ（R3-6b1）・`cbjp_mappings`（checksum・upsert）・リンク再構築等のツールの設計上の罠 | `includes/Sync/**`, `includes/Entities/**`, `includes/Woo/Tools/**`, `includes/Woo/Export/**`, `includes/Woo/Reader/**` |
| `.claude/rules/frontend.md` | React の非同期ガード（世代カウンタ）・ポーリング hook・OAuth ポップアップ・タブ/CSS・ネイティブ `confirm()` | `src/**`, `includes/Admin/Assets.php` |
| `.claude/rules/pro-license.md` | Pro のライセンス・更新の配信: WooCommerce API Manager の応答の癖（訳された節の名前・package の条件）と WP の更新 API（`plugins_api`・`update_plugins_{host}`・`disable_autoupdate`・transient） | Pro の `includes/License/**`, `includes/Admin/LicensePage.php`, `tests/unit/License/**`, `tests/fixtures/api-manager/**` |
| `.claude/rules/skill-scripts.md` | `.claude/skills/` 配下の bash スクリプトのフェイルクローズ（`\|\| true` の握りつぶし・`set -e` 下の出力消失）と、検証用 PHP（example・リハーサル）の書き方（本番の実行条件の再現・Action Scheduler の claim）、`bin/` のリリースの検査と GitHub Actions のワークフロー（secrets を使うジョブの分け方） | `.claude/skills/**/scripts/**`, `.claude/skills/**/templates/**`, `bin/**`, `.claude/skills/**/examples/**`, `.claude/skills/**/php/**`, `.claude/wporg-screenshots/**`, `.github/workflows/**` |

## テスト方針

- ユニットテスト: 正規化モデル変換・マッピングロジックを重点的に
- APIクライアントはHTTPレイヤーをモック（実APIを叩くテストは `tests/integration/` に分離し、環境変数でトークン注入時のみ実行）
- 受注・商品変換はフィクスチャJSON（実APIレスポンスのサンプル）ベースで検証
- フィクスチャのコミット前に `plugins/cart-bridge-jp/tests/fixtures/README.md` の匿名化ルールを必ず適用（publicリポジトリのため個人情報・トークン厳禁）
- WPテストスイートは各テストクラス終了時（`tear_down_after_class()` → `_delete_all_data()`）に、term_id=1 以外の全ターム・投稿・ユーザーを削除して COMMIT する（テストごとの ROLLBACK では戻らず、**options は消さない**）。そのため bootstrap 直後の状態（例: WooCommerce の既定カテゴリのタームが実在する）で走るのは**プロセス最初のテストクラスだけ**で、CI（デフォルト順。先頭は `AbstractPlatformAdapterTest`）とランダム順で結果が変わるテストが生じうる（issue #63。既定カテゴリの詳細は `.claude/rules/woocommerce-api.md`）。この種の順序依存は `phpunit <テストファイル>` で1クラスずつ単独実行すると（＝各クラスが先頭になる）決定的に洗い出せる。全体を `--order-by=random` で回してもクラスは全体でフラットにシャッフルされ、特定クラスが先頭になるのは約 1/クラス数（60クラスで約 1/60）と稀なので、seed 探しには向かない（`--filter` で2クラスに絞ると seed 単位で再現できる）。実行順は `--list-tests` ではなく `--debug` の `Test '…' started` 行で見ること（`--list-tests` は `--order-by=random` を反映しない。独立レビューのサブエージェントもこれで誤認した）
- フェイルクローズ分岐のテストは、入力が**本当にその分岐に入るか**（別の分岐でも同じ結果にならないか）を確認し、分岐を一時的に壊して落ちること（ミューテーション）まで確かめる。「税設定不能の店舗で実売価格だけ換算不能」のテストは通常価格も換算不能になり、狙った分岐を通らないトートロジーだった（独立レビューで検出。PR #61 R1-1）。テストの補助（`$keep` のようなコールバック・フィクスチャ）がガードと同じ条件で値を落としていると、ガードを外しても通る（PR #104 R2-2）。例外を握って null・既定値に倒すガードのテストは、記録した理由（例外クラス・理由のコード）まで完全一致で確かめる。データプロバイダの無名クラスが存在しないクラスを継承していると、組み立ての `Error` が手前の try で捕まり、狙った分岐に届かないまま「null が返る」で通る（PHPStan はテストを解析しない。PR #117 R1-1）
- 「X が無い」ことを固定するテスト（上限を戻す退行の検出など）のミューテーションは、戻りうる現実の形で入れる。旧実装は累計で数えていたのに、ページの中だけで数える変異を入れると、テストのページ（mock は 2 件）で素通りして「テストが弱い」と誤認する（R3-6a）。修正が 2 か所（例外の境界の中での読み取りと、その値を使う比較など）にまたがるときは、両方を修正前の形に戻す。片方だけ戻すと、残った側がガードして素通りする（PR #115 G2-B2）
- 振る舞いを変えないリファクタは、本体を変える前の最初のコミットで特性テスト（全警告コードの判定の表・カタログの文言のハッシュ・実行順など）を入れ、既存テストの変更 0 件（`git diff main --diff-filter=M --name-only -- plugins/cart-bridge-jp/tests` が空）を振る舞いの証拠にする。dev サイトでは、同じ検証スクリプトをブランチと main の両方で流して出力を比べる（R3-6b1）
- 例外を期待するテストで `try { …; $this->fail(); } catch ( RuntimeException $e )` と書くと、PHPUnit の `fail()`（`AssertionFailedError` は `RuntimeException` の子孫）まで捕まえて合格してしまう。具体的なクラス（`\Error` など）か `expectException()` で受けること（PR #92 で `write()` が例外を投げていないのに合格しかけた）
- テストから通るコードに `exit` を置かない（`wp_safe_redirect()` の後など）。届くと PHPUnit のプロセスが終了コード 0 のまま終わり、残りのテストが走らないまま CI が緑になる（PR #123 R2-1: 転送を消す変異で 136 件中 116 件が走らなかった）。終える処理を差し替えられるようにし（Pro の `Admin\LicensePage` のコンストラクタ）、テストは `wp_redirect` フィルターで転送先を記録して空を返す
- 「拒否される要求」のテストは、ステータス（409 等）だけでなく**副作用が無いこと**も確かめる。ステータスしか見ないと、処理をガード（ロック）の前へ移す退行を見逃す（PR #96 R1-3・R2-2）
- Pro のテストで `start_run()`・`retry()` から実際の取込み・エクスポートを走らせるときは、`set_up()` で `Tests\Fixtures\ActivatesLicense` の `activate_license()` を呼ぶ（キーの記録が無いと顧客・受注・クーポンは dry-run だけになり、`DryRunOnlyException` で断られる。R3-8b）
- CI の PHPUnit ジョブは `npm run build` より前に走る（`build/` が無い）。`build/` の有無で早く戻る処理（`Admin\Assets::enqueue()`）を通すテストは、パスを引数で受けて一時ファイルを渡す（手元はビルド済みなので通っても CI では落ちる。PR #145 G3-B1）
- 競合（ほぼ同時に届いた要求の割り込み）は PHPUnit では本当の並行として作れない（テストのトランザクションは別の接続から見えない）。`query` フィルターで特定の SQL の直前に相手の操作を差し込んで再現する（`JobManagerConcurrencyTest`）。本当の並行は wp-env で `wp eval-file` を 2 プロセス同時に走らせ、`query` フィルター内の `sleep()` で区間を広げて確かめる
- 性能の退行（二乗に戻る等）を時間で固定するテストは、正常時と退行時（ミューテーション）の両方を実測し、その間に十分な余裕を持って境界を置く（R3-1c: 正常 0.1 秒・退行 7 秒の入力で境界を 1 秒にしたら、wp-env の並行実行で 1 度超えた。3 秒にした）
- 現在時刻（`time()`）から作った値を書き込み、同じ値かを比べるテストは、値を 1 度だけ作って変数で使い回す（書くときと比べるときで別々に `time()` を呼ぶと、秒をまたいだときだけ落ちる。PR #150 の CI で `SenderTest` が 1 度落ちた）
- tests サイトとテストは同じ DB で、ブートストラップ（`init`）が予定した Action Scheduler のアクション（`cbjp_cleanup_logs` など）がコミット済みで残っていることがある。「予定したら有る」を確かめるテストは、先に取り消して無いことを表明してから予定する（しないと、予定する処理を壊しても通る。PR #120 R1-2）

## 作業の進め方

- **`main`への直接push**: 開発・バグ対応は必ずPR経由（`/start-task`）。ドキュメントのみの変更
  （`*.md`ファイルのみ。`composer.json`/`package.json`等の設定ファイルは含めない）に限り、
  `main`への直接pushを許容する。GitHub側のブランチ保護は「PR必須」だが、パス単位の例外は
  設定できず（クラシック保護・Rulesetsとも非対応）、管理者は元々バイパス可能なため、これは
  GitHub側の強制ではなくClaude Codeが守る運用ルールである
- dev-cycle完了（最終報告済み）後に追加の作業（backlog/docsへのissue番号追記等）を行う場合は、
  着手前に`gh pr view <PR> --json state`でPRがまだOPENか確認すること。squash/rebaseマージ済み
  だとそのfeatureブランチへpushしても本流には反映されない（issue #47 PR #51で実際に発生:
  マージ後の追記コミットをマージ済みfeatureブランチへpushしてしまい、mainへ直接コミットし直す
  手戻りが発生した。PR #81 でも、ユーザーのマージ直後に Copilot 再依頼と修正 push を続けて5ファイルが main に入らず、フォローアップ PR #82 で入れ直した。bot への依頼・修正・push の各段階の前に確認する。確認は push と同じ `&&` の鎖に入れる〔確認が偽でも、別の行に書いた `git push` は走る。PR #120: マージの直後に、確認の後の行の push がマージで消えたブランチを作り直した〕。`git commit -F - <<'EOF'` のヒアドキュメントで終わるコマンドの後ろに書いた行も鎖の外になる〔2026-10-18、claude-skills: 確認が偽でコミットされないまま、後ろの行の push と `install.sh` が走った〕）
- **`/post-merge` の蒸留コミット（`main` 直コミット）は、次の作業ブランチを切る前に push する**。未 push のまま `main` から `/start-task` で切ると、その PR に蒸留コミットの変更が混入する（PR #64 に PR #61 の蒸留〈`CLAUDE.md`・ルール 3 ファイル〉が混入し、スカッシュで `main` に入った）。混入したときは `git pull --rebase` が「patch contents already upstream」でローカルの重複コミットを落とす
- 開発サイクル（計画→ブランチ→実装→review-loop→PR→CI→Codex/Copilot ゲート→最終報告）はプロジェクトスキル `/cbj-dev-cycle`（`.claude/skills/cbj-dev-cycle/`。ボットゲート用スクリプト同梱）で回す。汎用の `dev-cycle` は直接使わない
- OAuth 接続なしで REST・管理画面を実機確認する（旧データの再現・Scan/Repair/Import/Export の配線）手順はプロジェクトスキル `/verify-with-mock-adapter`（`.claude/skills/verify-with-mock-adapter/`）。Pro をキー無しで「有効化済み」として動かす社内テスト用の `pro-unlock`／`pro-lock` も同じスキル（撤去で必ず `pro-lock`。PR #143）
- カラーミーのテストショップと開発サイトの間で全件リハーサル（インポート全般 → 同じショップへの往復エクスポート → Woo 生まれの作成エクスポート。ColorMe 側のスナップショットを往復の前後で比べる）を回す手順はプロジェクトスキル `/rehearse-colorme`（`.claude/skills/rehearse-colorme/`。R3-1 で作成。店舗の login_id が一致しなければ何もしない）
- wordpress.org 用のスクリーンショット（`.wordpress-org/screenshot-N.png`）を撮り直す手順は共有スキル `/wporg-screenshots`（claude-skills。tests サイトで撮る）で、このプラグインの設定とフックは `.claude/wporg-screenshots/`（撮る画面は `shots.json`。ColorMe API のモック・偽のトークン・dry-run の準備と片付け。実 API に出ず匿名化済みフィクスチャから画面を作る。手順と注意は同じディレクトリの `README.md`）。バナー・アイコン（`banner-*.png`・`icon-*.png`）も同じディレクトリ（PR #148。`docs/03` §7）。画像を変えたときに届く条件は `.claude/rules/skill-scripts.md`
- Pro の利用マニュアル（`docs/pro-sales/manual/`）の画像は、同じ共有スキルに `--config .claude/pro-manual-screenshots/{trial,licensed}` を渡して撮る（手順と片付けの約束は同じディレクトリの `README.md`。販売用の資料は `docs/pro-sales/README.md`。PR #152）
- 販売サイトのライセンスサーバー（WooCommerce API Manager）を dev サイトに一時的に入れ、Pro が使う API の応答を測ってフィクスチャと比べ、更新の配信を実機で確かめ、完全に消す手順はプロジェクトスキル `/measure-api-manager`（`.claude/skills/measure-api-manager/`。issue #126。API Manager の zip はリポジトリの外。E2E の間だけ Pro のヘッダーに `Update URI` を足す）
- 各フェーズ完了時に `composer lint && composer analyze && composer test:wpenv` を通すこと（上の「コマンド」参照）
- 不明なAPI仕様は推測で実装せず、`docs/` の「要検証」項目として記録し、フィクスチャを用意してから実装
- コミットメッセージは Conventional Commits（`feat:`, `fix:`, `refactor:` ...）

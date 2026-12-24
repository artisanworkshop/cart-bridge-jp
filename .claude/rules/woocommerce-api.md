---
paths:
  - "plugins/*/includes/Woo/**"
  - "plugins/*/tests/unit/Woo/**"
  - "plugins/*/includes/PasswordEmail/**"
  - "plugins/*/tests/unit/PasswordEmail/**"
  - "plugins/*/templates/emails/**"
---

# WooCommerce API の実測結果・落とし穴

> Woo 側の Writer/Reader/Support（`includes/Woo/**`）と、Pro の WooCommerce のメール（`includes/PasswordEmail/**`・`templates/emails/**`。R3-10）を触るときに効く。WooCommerce のクラスの挙動は「同系クラスだから同じはず」の推測が外れるため、実ソースか `wp eval-file` で確認した結果を集めている（一般原則は CLAUDE.md の「WooCommerceのAPI挙動は…」）。
> CLAUDE.md の「コーディング規約」「アーキテクチャ原則」と併せて守る。ここは**触るファイルに対応するときだけ読み込まれる**パス指定ルール（`paths` frontmatter）で、内容は CLAUDE.md にあった項目をそのまま移したもの（issue/PR の番号は各項目に残してある）。

- `WC_Order::set_status()` はステータスが実際に遷移したとき `maybe_set_date_paid()`/`maybe_set_date_completed()` を呼び、`date_paid`/`date_completed` に **`time()`（＝移行の実行時刻）** を打刻する。過去の受注日を保つため、日付の設定・補正は必ず `set_status()` より**後**に行うこと
- `wc_get_order_statuses()` はコアの標準ステータスに加え、WooCommerce Blocksが登録する内部ステータス `wc-checkout-draft`（チェックアウト時の一時的な下書き注文用）を含む。このステータスへ受注を設定すると、`woocommerce_cleanup_draft_orders`（日次cron、`DraftOrders::delete_expired_draft_orders()`）が24時間経過後に`WC_Order::delete(true)`で受注を完全削除する。ユーザー入力（マッピング設定等）由来のステータス文字列を検証する際は、`wc_get_order_statuses()`に存在するかだけでなく、このような「一覧には出るが受注を書き込んではいけない」ステータスも除外すること（Pro の `Woo\Support\OrderMappingCandidates::is_disallowed_order_status()`参照。R3-6c1 より前は無料版の `MappingCandidates`。issue #39）
- variable商品の親の `stock_status` は子variationから導出され（`WC_Product_Variable::sync()`）、親へ直接 `set_stock_status()` しても保存時に子由来の値へ戻る。さらに `set_manage_stock(false)` を書くと `WC_Product::validate_props()` が `stock_quantity` を空にし、店舗が設定した親レベル在庫管理が消える。variable親には在庫を書かないこと
- `term_exists()` は名前だけでなく `sanitize_title()` 由来のslugでもフォールバック照合するため、名前が異なるのにslugが衝突する2つのタームを誤って「重複」と判定することがある（実測: `foo-bar` 作成後に `Foo Bar` を `term_exists()` で照合すると誤って前者のIDを返す）。一方 `wp_insert_term()` 自身はこの場合を拒否せず、自動サフィックス付きslugで新規作成する。重複の事前チェックは `term_exists()` ではなく `get_terms()` による名前＋親の直接比較を使うこと（`TermWriter::find_conflicting_term_id()` 参照）
- writerの `validate()`（dry-run）で「保存しないと判定できない」と決めつける前に、対応する `write()` 内のコア関数呼び出し自体が読取専用の事前チェックで完結していないか確認すること。例: `wp_update_user()` のメール重複チェック（`wp_insert_user()` 内部）は `email_exists()` のみで再現可能。安易に「保存依存の警告」として `validate()` 対象外に倒すと、無料版dry-runの警告カバレッジが不必要に狭まる
- `wc_prices_include_tax()` は `woocommerce_calc_taxes=yes` が前提。税計算OFFの店舗では `woocommerce_prices_include_tax=yes` でも false を返し `prices_include_tax_disabled` 警告が出る（誤りではなく仕様。検証環境では税計算ONと税率登録まで行うこと）
- `wc_get_price_including_tax()` の税抜モード（`! wc_prices_include_tax()`）は顧客ロケーション依存の `WC_Tax::get_rates()` を使い、`WC()->customer` のロケーションが空（WP-CLI・Action Scheduler等。`get_tax_location()` は顧客が居ても居なくても `woocommerce_default_customer_address`/`woocommerce_tax_based_on` が `base` でなければ空を返しうる）と税率0件＝**価格が無変換で返る**（実測: 基準所在地JP・税率10%登録済みでも `wc_get_price_including_tax(999)` が `999.0`。`get_rates()` は0件・`get_base_tax_rates()` は1件）。ジョブ（顧客不在）で税込金額が必要なときは `WC_Tax::get_base_tax_rates( $product->get_tax_class() )` + `WC_Tax::calc_tax()` + `wc_round_tax_total()` + `NumberUtil::round( …, wc_get_price_decimals() )` で自前計算し、`woocommerce_get_tax_location` フィルターで基準所在地へ固定した `wc_get_price_including_tax()` とパリティテストを取ること（`Woo\Support\TaxInclusivePrice`、issue #59）。基準所在地に合致する税率が無いが税区分には税率が登録済み、という状態は課税額が決められない（顧客の配送先次第）ためフェイルクローズし、税区分に税率が1件も無ければ Woo は課税しない（入力価格＝支払額）。`WC_Product::is_taxable()` は `wc_tax_enabled() && tax_status==='taxable'`（税計算OFFなら false）
- 配送方法のゾーンインスタンス（`flat_rate:5`のようなコロン付きID）の実在確認・タイトル取得には`WC_Shipping_Zones::get_shipping_method( $instance_id )`（`bool|WC_Shipping_Method`を返す）を使うこと。内部で使われる`WC_Data_Store::load('shipping-zone')->get_method()`を直接呼ぶとPHPStanが動的解決される戻り値の型を追えず`Call to an undefined method`エラーになる（issue #27）
- `wc_get_orders()` の `meta_query`/`field_query` は HPOS の `OrdersTableQuery` だけが解釈し、レガシー投稿型ストレージでは WC 9.2+ が非対応引数として**無視**（全件が返る）＋`doing_it_wrong` を出す（`WC_Order_Data_Store_CPT::query()` の `woocommerce_order_data_store_cpt_query_unsupported_args`）。メタでの絞り込みを正とする処理は `OrderUtil::custom_orders_table_usage_is_enabled()` で引数を分岐したうえ、取得後に必ずメタを再検証すること（`MappingRebuilder::scan_orders()` 参照）
- `get_posts()`/`WP_Query` の `post_status => 'any'` はゴミ箱（`trash`）と `auto-draft` を**含まない**（`exclude_from_search` が真のステータスを除外する。実測: ゴミ箱の商品は `any` で0件）。レビューbotが「`any` は trash も返す」と指摘してくることがあるが誤りなので、`wp eval` で実測して返答すること
- `wc_get_product()` は削除済みの variation ID に対して `false` ではなく中身の無い `WC_Product_Variation` を返しうる（`WC_Product_Variation_Data_Store_CPT::read()` は投稿欠損で例外を投げず、商品種別キャッシュも残るため。実測: R3-6a で削除した `SampleCleanup` で削除直後の ID）。削除済みかどうかは `instanceof` ではなく `get_post()` の有無で判定すること
- `MediaImporter` は同一 `_cbjp_source_url` の添付を商品・タームをまたいで再利用する。取り込み画像を削除する処理は `post_parent` や単一の参照だけで孤児と判定せず、参照する全ての実体が消える場合のみ削除すること（R2-2/G2-2/G3-2）
- 金額突合の通貨は現在の店舗設定（`get_woocommerce_currency()`）ではなく、受注に保存された `WC_Order::get_currency()` から判定すること（店舗通貨は後から変えられる。ASP 側通貨は `OrderWriter::PLATFORM_CURRENCY`。G3-3）
- `WC_Order_Item_Product::get_product_id()` は（バリエーション明細でも）常に**親商品ID**を返す。バリエーション自体のIDは別メソッド `get_variation_id()`（バリエーションでなければ0）。受注明細から商品を解決する処理（R3-6a で削除した `Sync\ExportSampleSelector` 等）で `get_product_id()` を使えば、バリエーションは自動的に親商品1件へ畳み込まれる（D15「バリエーションは親商品で1件」を満たすために追加のロジックが不要だった）
- `WC_Product_Variation::get_manage_stock( 'view' )`（既定コンテキスト）は、バリエーション自身が在庫管理していなくても親が管理していれば文字列 `'parent'`（truthy）を返し、`get_stock_quantity( 'view' )` もこの場合**自動的に親の在庫数を返す**。ただし親レベルの在庫は複数バリエーションで共有される単一プールであり、`get_manage_stock() !== false` を「バリエーション個別の管理対象」の判定に使い各バリエーションへ同じ数量をそのまま複製すると、実在庫のバリエーション数倍を販売可能数量として申告してしまう（金銭的リスク。`'parent'` の場合は在庫切れ等にフェイルクローズして警告すること。`Woo\Reader\ProductReader::variation_stock()` 参照）
- `wc_get_products( [ 'paginate' => true, ... ] )` は配列ではなく `(object) ['products' => WC_Product[], 'total' => int, 'found_posts' 相当, 'max_num_pages' => int]` を返す（`WC_Product_Data_Store_CPT::query()`）。`products` は復元失敗した投稿を `array_filter()` で除外するため、キーが飛び番になりうる（`array_values()` が必要）
- `WC_Product_Variable`の`_regular_price`/`_sale_price`は`WC_Product_Variable_Data_Store_CPT::sync_price()`が保存の度に削除するため、`WC_Product_Variable::get_regular_price()`/`get_sale_price()`は常に空文字列を返す（親は`_price`にバリエーションの価格帯のみ複数値で保持する）。variable商品の価格を読む処理でこれを無条件に使うと「0円」に丸まってしまう（金銭的リスク）。代表値が必要な場合は`get_variation_regular_price('min', false)`（定価）を使うこと。**`get_variation_price()`は使わない**（実効価格＝セール中はセール価格を返すため、期間限定セールがASP側等へ恒久的な定価として焼き付く）。さらにどちらの関数も、公開かつ（`woocommerce_hide_out_of_stock_items=yes`設定次第で）在庫ありのバリエーションが1件も無い場合（`get_visible_children()`が空集合。全バリエーション非公開、または当該設定＋全バリエーション在庫切れ等）、PHPの`current([])`規約により**bool `false`**を返す（WC自身の規約ではない）。戻り値を`declare(strict_types=1)`下の非nullable`string`へ無条件に渡すと`TypeError`になるため、`is_string()`でガードしフェイルクローズすること（`Woo\Reader\ProductReader::price_fields_for_variable()`参照。issue: E2-2 R2でこの2点を両方見落とし、Critical〈ジョブ恒久失敗〉+ High〈セール価格流出〉を作り込んだ）
- `WC_Product::get_sale_price()`はセール開始/終了日程（`date_on_sale_from`/`date_on_sale_to`）を一切考慮しない生の`_sale_price`をそのまま返す。日程を考慮するのは`is_on_sale()`（`edit`コンテキストなら表示用フィルターを経由しない）のみ。セール価格をそのまま他システムへ転記する処理では`is_on_sale('edit')`で先にゲートし、`ProductWriter::resolve_sale_price()`と同じ基準（数値・0より大きい・通常価格未満）でも検証すること（`is_on_sale()`自身は「セール価格が空でなく通常価格より小さい」しか見ず、0円のセール価格でも真になる。実測: PR #61）
- 明示的なカテゴリを持たない商品を`wp_insert_post()`経由で保存すると、WooCommerceが`get_option('default_product_cat')`（通常「未分類」）を自動付与する（`WC_Product_Data_Store_CPT::update_terms()`の`empty($categories)`ガード）。この付与はカテゴリを"never touched"の場合だけでなく、`set_category_ids([])`等で明示的に空へ解決された場合も同様に発生する。カテゴリ関連のテスト・ロジックでこの自動付与を意図的に避けたい場合は、有効な（マッピング済みの）カテゴリを最低1つ明示的に割り当てること。「自動付与が無いこと」を前提にするテストは `default_product_cat` を `0` にして明示する。テストスイートでは WP の `tear_down_after_class()` → `_delete_all_data()` が各クラス終了時にタームを消し（options は残す）、bootstrap の `WC_Install::install()` が作る「Uncategorized」（`default_product_cat` の値は term_taxonomy_id。この環境では 15）が実在するのはプロセス最初のテストクラスの間だけで、2クラス目以降は消えたタームを指したままになる（`wp_set_post_terms()` は存在しない int ID を読み飛ばすので自動付与は実質 no-op。一般則は CLAUDE.md「テスト方針」）。実測: 0・空文字・option無し・存在しないIDはいずれも term の有無によらず `[]`（issue #63）
- `WC_Product_Variable::get_children()`は`publish`/`private`両方のバリエーションIDを返す（`get_visible_children()`は`publish`のみ）。非公開バリエーションをそのままエクスポート等でリモートへ渡すと、マーチャントが意図的に非公開にした在庫が復活しうる（金銭的リスク）。バリエーションを列挙する処理では目的に応じてどちらを使うか明示的に選ぶこと（`Woo\Reader\ProductReader::variants()`参照。PR #40 G2）
- `WC_Product::get_tax_class()`（標準/軽減税率等のスラッグ）と`get_tax_status()`（`taxable`/`shipping`/`none`）は独立したフィールド。`tax_class`だけを見て`tax_status='none'`（非課税）や`'shipping'`（送料のみ課税）を無視すると、非課税商品が通常課税として扱われる。`CanonicalProduct`のように`tax_status`を運ぶフィールドが無いモデルへ変換する場合は最低限警告すること（`Woo\Reader\ProductReader::to_read_item()`参照。PR #40 G3）
- `WC_Product_Variable::get_visible_children()`は`publish`ステータスだけでなく、店舗の`woocommerce_hide_out_of_stock_items`設定が有効な場合は在庫切れバリエーションも暗黙に除外する。在庫連携（エクスポート等）でこれを使うと、バリエーションの在庫がゼロになった瞬間にその行ごと消え、「在庫切れ」という状態そのものを相手側へ伝える手段が無くなる。非公開バリエーションの除外だけが目的なら`get_children()`＋`'publish' !== $variation->get_status()`の明示チェックを使うこと（`Woo\Reader\ProductReader::variation_axis_attributes()`と同じ判定。`Woo\Reader\StockReader::items_for_variable()`参照。issue: E2-2 PR-Bの計画段階では`get_visible_children()`を使う設計だったが実装時に気付いて訂正した）
- `WC_Coupon`（他`WC_Data`系オブジェクトも同様の疑いあり）を`new WC_Coupon()`で新規作成して`->save()`し、その後に**同一インスタンス**へ追加のsetterを重ねて再度`->save()`すると、`post_status`が黙って`draft`へ落ちる（実測確認済み）。`WC_Coupon_Data_Store_CPT::create()`（1回目のsave）は状態プロパティ未設定（`null`）なら`post_status`を`'publish'`へフォールバックするが、この決定をインメモリの`status`プロパティへは書き戻さないため、`update()`（2回目以降のsave）は`$coupon->get_status('edit')`（＝`null`のまま）をそのまま`wp_update_post()`へ渡してしまう。全フィールドを1回の`save()`で確定させるか、再利用する前に`set_status('publish')`を明示すること
- `WC_Coupon::set_code()`はコードを小文字へ正規化して保存する（`wc_format_coupon_code()`）。大文字を含むコードで作成しても`get_code()`は小文字で返る
- `WC_Order_Item_Product::set_product_id()`/`set_variation_id()`は投稿タイプ検証を持ち、参照先が削除済みだと`WC_Data_Exception`を投げる。データストアの`read()`が呼ぶ`WC_Data::set_props()`はこれをプロパティ毎にcatchするため、`get_product_id()`/`get_variation_id()`自体が既定値`0`を返してしまい、削除済み参照と「一度も持たない」参照をCRUD層では区別できなくなる（`WC_Coupon::set_amount()`と同じパターン）。生のorder-item-meta（`get_metadata('order_item', $id, '_product_id'/'_variation_id', true)`。CRUD層の検証を経ないため削除後も元のIDのまま残る）を直接読めば区別できる（`Woo\Reader\OrderReader::remote_product_id()`参照。PR #41）。なお同種の「`set_props()`がプロパティ毎に例外を握りつぶす」パターンでも安全なフォールバック先はプロパティ毎に異なる（`WC_Coupon::set_date_prop()`は解釈不能な値をUNIXエポックへ安全側解決するが、`set_minimum_amount()`は検証自体を持たず壊れた値をそのまま返す）ため、「似たプロパティだから同じ挙動のはず」と推測せず個別に実測すること
- WooCommerce本体は既定で`add_filter('woocommerce_stock_amount', 'intval')`（`wc-core-functions.php`。コメント「Stock amounts are integers by default.」）を登録し、`WC_Order_Item_Product::set_quantity()`等の数量を常にintへ丸める。量り売り等の小数量拡張はこの既定フィルターを外すため、`declare(strict_types=1)`下でfloat数量を`int`引数の関数へ無条件に渡すと`TypeError`でページ全体の処理を落としうる。数量を扱う関数は実行時の型を信用せず検証すること（`Woo\Reader\OrderReader::line_items()`参照。PR #41）
- `manage_stock=true`でも`stock_status`が明示的に`outofstock`のまま`stock_quantity`が正の値、ということがありうる（`woocommerce_notify_no_stock_amount`＝WooCommerce設定「在庫切れ通知のしきい値」。`WC_Product::validate_props()`が`save()`の度にこの状態を作る）。数量だけを見て在庫ありと判断せず`is_in_stock()`を優先すること（`Woo\Support\StockDerivation`参照。PR #41）
- **新しい受注も既定ステータスは pending**（`get_status()` は空のとき `woocommerce_default_order_status` を返す）ので、`wc_create_order()` でも `new WC_Order()` でも、保存前に `set_status( 'completed' )` すると「pending→completed」の状態変化が記録され、保存時に `woocommerce_order_status_completed`・`_pending_to_completed`・`_changed` が発火して他プラグインの完了時処理（請求書のメール・PDF、決済の売上確定）が動く。状態変化を起こさずに作るには、`set_status()` の間だけ `woocommerce_default_order_status` を最終ステータスにする（変化前＝変化後。状態変化のフックは発火せず、保存の前後・`woocommerce_new_order`・`woocommerce_new_order_item` だけになる。実測。`OrderWriter::apply_status()`、issue #91）。既存受注の更新には同じ手は使えない。**ただし1回だけの保存（作成）は `woocommerce_update_order` を起こさない**ので、即時取込みモード（`woocommerce_analytics_scheduled_import` が `yes` でない古い店舗の既定）の Analytics には `do_action( 'woocommerce_schedule_import', $order_id )` で明示的に予約しないと売上レポートから抜ける（独立レビューで発覚。`OrderWriter::after_creating()`）
- WooCommerce の受注件数キャッシュ（`OrderCountCacheService`。永続オブジェクトキャッシュのある本番では残り続ける）は、作成時の `woocommerce_new_order` で作成時のステータスに加算し、削除時は**削除時点の受注オブジェクトのステータス**で減算する。支払い待ちで作った受注をメモリ上で完了に変えてから `delete()` すると「支払い待ち+1・完了−1」にずれ（行ができた後、加算〈`woocommerce_new_order` の優先度 10〉より前で失敗して消しても −1 になる）、一覧のステータスの件数が出るのに一覧が空になる（実店舗で発生。DB が正しいかは `wc_orders` を `GROUP BY status` で数える）。作っては消す処理の後は、公開クラスの `( new \Automattic\WooCommerce\Caches\OrderCountCache() )->flush( 'shop_order' )` で捨てて数え直させる（`OrderCountCacheService` は `@internal`。`OrderWriter::flush_order_count_cache()`、PR #92 G1）。本番で直すには `wp cache flush`
- `WC_Abstract_Order::save()` は保存中の例外（他プラグインの`woocommerce_before_order_object_save`フック等）を**内部で握りつぶしてログに残し、IDを返す**（WC 11.1の`abstract-wc-order.php`で確認）。握りつぶすのは`Exception`だけで、`Error`（`null`/`false`へのメソッド呼び出し等）はそのまま外へ出る（実店舗の請求書プラグインの`Error`で受注の保存が失敗した。issue #91。テストで他プラグインの失敗を模擬するときも`Error`を投げる）。新規作成では、`woocommerce_new_order`（行の作成の後・明細の保存の前）で`Exception`が出ると、0でないIDが返るのに**明細は保存されていない**。1回だけ保存して作る処理は、追加した明細にIDが付いたかを確かめること（`OrderWriter::all_items_saved()`。PR #92 G2）。呼び出し側からは成功に見えるため、受注を書き換える処理は`wc_get_order()`で読み直して書けたことを確認する（表示フィルターの影響を受けない`edit`コンテキストで）。`update_user_meta()`も同値更新と書込み失敗の両方でfalseを返し区別できない（issue #46）
- 「Any（すべての）」バリエーションは、軸属性の値が**空文字列**で保存される（ローカル属性 `attribute_size=""`・taxonomy 属性 `attribute_pa_…=""` とも実測）。購入時に選ばれた値は受注明細のメタ（`attribute_` を除いたキー。例 `{"size":"M"}`）にだけ残り、`get_variation_id()` は Any のバリエーション自身を指す。バリエーション自体の属性を読む処理（`VariationAxisResolver::option_values()`）は Any を `null` にするだけで「解決済み」に見えるため、明細のオプション値を解決する処理は `VariationAxisResolver::has_any_attribute()` で Any を弾くこと（`OrderReader::variation_option_values()`。D23、issue #74）
- `wc_get_products( [ 'sku' => 'X' ] )` は**部分一致**（`WC_Product_Data_Store_CPT` が `meta_query` を `compare => 'LIKE'` で組み立てる）。完全一致・接頭辞で絞りたいときは結果を自分で確かめる（`str_starts_with()` 等）。1 件の完全一致が要るなら `wc_get_product_id_by_sku()`（lookup テーブルを `sku = %s` で引く）を使う。Codex は「完全一致」と誤って断定した（PR #88 G1-3）
- **投稿の保存に kses がかかるかは、Action Scheduler のどのランナーが処理したかで変わる**（R3-1、issue #99）。WP-Cron（未ログインの HTTP リクエスト）は kses が有効で、
  `title_save_pre`（`wp_filter_kses`）が商品名の `&` を `&amp;` にし、許可されないタグを除く（`Tom & Jerry <set>` → `Tom &amp; Jerry `。一時 mu-plugin で実測）。
  非同期ランナー（`WP_Async_Request`）は呼び出し元の Cookie を転送するので、管理画面を開いている間に処理されたページは管理者（unfiltered_html あり）として保存され、そのまま残る。
  Writer の保存結果を「実行するユーザーの権限」に依存させないこと（自分で決定的に整形してから保存する）。WP-CLI は `--user` が無いと `init` の優先度 11 で kses を外す
  （`wp action-scheduler run` も同じ）ので、CLI の確認は WP-Cron の条件を再現しない（`.claude/rules/skill-scripts.md`）。
  **商品名は R3-1b で対処済み**: Canonical の名前は平文、Woo の名前（post_title）は HTML として `Woo\Support\HtmlText` で変換する（取込みは `from_plain()`、
  エクスポート・画面表示は `to_plain()`）。新しく Woo の post_title・post_content・post_excerpt に書く Writer も同じく自分で整形する（説明は `HtmlText::sanitize_post_html()`。`<script>`・`<style>` を中身ごと除いてから kses。issue #101。受注の明細名・クーポンの説明は未対処。backlog）。
  バックスラッシュは kses と無関係に `wp_insert_post()` の `wp_unslash()` が消す（WooCommerce のデータストアは slash せずに渡す。実測 `A\B` → `AB`）。
  制御文字（タブ・改行・復帰を除く）は kses の `wp_kses_no_null()` が WP-Cron でだけ消すので、`from_plain()` が先に消す。
  WP 7.2 では、kses がかかる WP-Cron の保存で `from_plain()` の `&#092;` が `&#92;` になる（管理画面からの実行は `&#092;` のまま）。表示・エクスポートの値は同じ。保存値を直接比べない（PR #157）。
  WooCommerce が作るバリエーションの `post_excerpt`（属性の要約）は今もランナーで変わる（Writer から制御しにくい。backlog `r3-1b-product-name-entities/R1-L1`）。
  **ターム名は WP が常に実体参照で保存する**（`pre_term_name` の `sanitize_text_field`＋kses＋`_wp_specialchars`。ランナーによらない。`Black & White` → `Black &amp; White`）ので、
  ターム名（グローバル属性の値・カテゴリ名）を外へ送る・画面に出すときは `HtmlText::to_plain()` で戻す。`wp_insert_term()` と同じ重複判定をしたいときは、戻さずに
  入力側を `wp_unslash( sanitize_term_field( 'name', …, 'db' ) )` で同じ形にして比べる（`'db'` の結果は kses の `addslashes` でスラッシュ付き）（`to_plain()` と生の値の比較は、空白の畳み込み・タグの除去でずれる）。
  テストでは未ログイン（ユーザー 0）の基準状態で kses が登録されていて（`init` と `set_current_user` の `kses_init()`）、管理者にすると外れる。
  `wp_set_current_user()` は今と同じ ID を渡すと `set_current_user` を発火しない（既に 0 なら `wp_set_current_user( 0 )` は何もしない）ので、kses の有無は
  `has_filter( 'title_save_pre', 'wp_filter_kses' )` で確かめる（`ProductWriterTest::act_as_runner()`）
- **kses の前に HTML を読む処理は、kses（とブラウザ）と同じ順序・区切りで読む**（R3-1c、issue #101）。`wp_kses()` は ① `wp_kses_no_null()` で制御文字を消し ② 実体参照を正規化し
  ③ `pre_kses` の `wp_pre_kses_less_than()` で「`>` より前に次の `<` が来る `<…`」を `&lt;` にし ④ `wp_kses_split()` でコメントと `<`〜最初の `>` をタグとして読む。
  文字列全体を正規表現で探すと属性値・コメント・CDATA の中の `<script>` という文字から後ろの説明を消し（review-loop R1）、区切りだけ真似ると文字の `<` の後ろのタグを見落とし（R2）、
  制御文字を消さないと `<script\0>` を見落とす（PR #106 Codex G1）。区切りは `strpos()` で探す（遅延一致の正規表現は約 1MB で PCRE の上限に達し、閉じタグの無い開始タグが多いと二乗になる）。
  `Woo\Support\HtmlText::sanitize_post_html()` 参照
- **`WP_HTML_Tag_Processor` で「表示される文字」を取り出すときは、表示されない要素を自分で追う**（R3-1f、PR #110）。`next_token()` は SCRIPT・STYLE・TEXTAREA・TITLE・XMP・IFRAME・NOEMBED・NOFRAMES の中身を
  `#text` に出さないが、TEMPLATE と NOSCRIPT の中身は普通のトークンとして返す（G1 で中身が名前に漏れた）。2 つは閉じ方が違う: NOSCRIPT（スクリプト有効のブラウザ）は生のテキストで自分の `</noscript>` でしか閉じず、
  TEMPLATE は入れ子になる。1 つの深さカウンタで追うと `</noscript>` が `<template>` を閉じる（G2）。`<br>`・ブロック要素の境目は空白を足さないと語がつながる（R1）。
  `get_modifiable_text()` は実体参照を戻す（`;` の無い旧来の `&copy` も）。属性値の中の `</noscript>`・SVG の CDATA（WP 6.9 は `#comment` で返す）は未対処（backlog `r3-1f-strip-name-markup/G3-1`・`G3-2`）。`HtmlText::visible_text()` 参照
- **WooCommerce の既定の税区分は、インストール時のサイトの言語で翻訳された名前から作られる**（`WC_Tax::create_tax_class( __( 'Reduced rate', 'woocommerce' ) )`、`class-wc-install.php`）。
  日本語では「軽減税」「免税」で、スラッグは `sanitize_title()` の URL エンコード（`%e8%bb%bd%e6%b8%9b%e7%a8%8e` など）になり、`reduced-rate`・`zero-rate` は無い。
  スラッグ `reduced-rate` を決め打ちで判定すると、日本語でインストールした店舗の軽減税率を見失う（issue #102。開発サイトは英語でインストールしたので表に出ない）。
  **税区分は `Woo\Support\TaxClass` で JP の税率から見分ける**（D26。`classify()`・`resolve()`・`to_canonical()`）。スラッグを比べる新しいコードを書かない。既定名の候補を足すときは
  `__( 'Reduced rate', 'woocommerce' )` を実行時に引かず、`sanitize_title()` の結果を固定値で持つ（他の text domain の `__()` は PHPCS のエラーで、既定の税区分は有効化したときの言語で作られ、
  REST〔ユーザーの言語〕・WP-CLI／Action Scheduler〔サイトの言語〕の実行時の言語と一致する保証が無い）
- **税率の判定は `WC_Tax::find_rates()`（国 `''` のワイルドカード行も一致する）と `WC_Tax::calc_tax()` の合計で行う**（7.8%＋2.2% の分割・複合税率も合算される）。`get_base_tax_rates()` は店舗の基準所在地で引くので、
  基準所在地が WooCommerce 既定の US:CA のままの店舗では JP の税率が見えない（`TaxClass` は国を JP に固定し、基準国が JP のときだけ基準所在地の州などを使う）。
  `WC_Tax::create_tax_class()` は WooCommerce の税のキャッシュの接頭辞を無効化しない（`delete_tax_class_by()`・税率の追加・更新・削除はする）ので、税区分の一覧に依存するメモ化は一覧もキーに含める。
  **`find_rates()` は優先度ごとに最も具体的な 1 行だけを使う**（国が空でない行 → 州が空でない行 → 郵便番号・市の件数が多い行 → ID の小さい行。`WC_Tax::sort_rates_callback()`）。複合税率は、複合でない税率の合計に上乗せされる。
  同じ税区分の行を全部足すと、同じ優先度の JP の行と国 `''` の行を両方数えて誤る（`rehearse-colorme` の期待値で踏んだ。PR #107 G1-1）
- **`get_tax_class()` のフィルター（`woocommerce_product_get_tax_class` など）が文字列以外を返すと、可変商品は WooCommerce 本体の価格の読込み**（`WC_Product_Variable::get_variation_regular_price()` →
  `WC_Tax::get_rates()`）がプラグインより先に TypeError で落ちる（ストアフロントも落ちる壊れたサイト）。プラグインの `TaxClass`・`TaxInclusivePrice` は文字列以外を止める側に倒すが、この経路は防げない（PR #107 G2-B2）
- **`WC_Tax::delete_tax_class_by()` は、その税区分の税率は消すが、商品・受注明細の `_tax_class` は書き換えない**。存在しない税区分の商品は読込時に `WC_Product::set_tax_class()` が黙って標準 `''` にし、
  受注明細は `WC_Order_Item_Product::set_tax_class()` の例外を `set_props()` が握りつぶして `''` になる（どちらも保存値は古いスラッグのまま）。税区分を付け替える処理は、新しい税区分を作り → 税率を
  `WC_Tax::_update_tax_rate()`（生の SQL ではキャッシュが無効化されない）で移し → 商品・明細を CRUD で保存し直してから古い税区分を消す（`rehearse-colorme` の `tax-classes.php`）
- **WooCommerce の商品の「複製」（`WC_Admin_Duplicate_Product::product_duplicate()`）は既定でメタをすべて写し、同じ除外一覧をバリエーションの複製にも使う**（WC 11 の実ソース）。
  取込みの紐づけメタ（`_cbjp_platform`/`_cbjp_remote_id`）を写すと、複製が取込み品と判定されて黙ってエクスポートされず（D25）、リンク再構築が複製へ mapping を付け替えうるので、
  `woocommerce_duplicate_product_exclude_meta` で外している（`Woo\Support\EntityOrigin::exclude_link_meta_on_duplicate()`）。紐づけ用のメタを新設するときはこの一覧に足す
- **日付で並べて OFFSET（`page`）でページングする走査は、同じ日時の行がページの境目で重複・欠落しないよう ID を決め手に足す**。`wc_get_orders`（HPOS の
  `OrdersTableQuery::sanitize_order_orderby()`・CPT の `WP_Query`）と `wc_get_products` は空白区切りの `'date ID'` を 2 列に分割する（実測 SQL `… DESC, … ID DESC`）。
  `WP_User_Query` も文字列を `preg_split( '/[,\s]+/' )` で分割するが、Codex・Copilot が 2 回続けて「効かない」と誤読したので配列（`[ 'registered' => 'DESC', 'ID' => 'DESC' ]`）で書く。
  bot の指摘は `query_orderby` 等で SQL を出して判定する（R3-6a で削除した `Sync\ExportSampleSelector` で踏んだ。PR #104 G1-2・G2-1）
- **`WC_Product::save()` の更新は、投稿の列（名前・説明・短い説明・状態・menu_order・スラッグ・日付など）が変わったときだけ `wp_update_post()` を呼ぶ**（`WC_Product_Data_Store_CPT::update()`）。
  価格・在庫・メタだけの更新は `wp_insert_post` 系のフィルター（kses・`wp_insert_post_data`・`post_updated`）を通らない。保存時のフィルターを確かめるテストは投稿の列も変え、
  `did_action( 'post_updated' )` などで通ったことを前提として確かめる（価格だけ変えたテストは、正しいコードでは何も通らず退行を見逃す。PR #105 R1-2）
- **WooCommerce のテンプレートは SKU と可変商品の軸の名前をエスケープせずに出す**（WC 11.2 の実ソース。R3-5b）: `single-product/meta.php` の SKU・SKU のブロック（`ProductSKU`）と、
  `single-product/add-to-cart/variable.php` の `wc_attribute_label()`（phpcs:ignore の理由は「属性の名前は保存時に浄化済み」）。WooCommerce 自身の管理画面・REST は SKU を `wc_clean()`、
  属性の名前を `wc_clean( esc_html() )` で保存する前提で、CRUD のセッター（`set_sku()`・`WC_Product_Attribute::set_name()`）は何もしない。ASP の値をこれらに書く Writer は自分で整形する
  （SKU は `SkuGuard::normalize()`、属性の名前は `HtmlText::from_plain()`。軸の名前は変換後の値をバリエーションの属性のキー〔`sanitize_title()`〕にも使う。`A<B` は変換の前後でキーが変わる）。
  属性の値・住所・受注の明細名は WooCommerce が出力時に `esc_html`・`wp_kses_post` する。新しい項目を Woo に書くときは、出力するテンプレートを読んでエスケープの有無を確かめる
- **管理者の Cookie で動く非同期ランナーは、画像のふりをした HTML も保存できる**（R3-5b）: `wp_check_filetype_and_ext()` はファイル名の拡張子が画像でなければ中身を見ずに、
  実行するユーザーに許された種類（管理者なら `text/html`、WP-Cron でも PDF・zip など）として通す。画像の拡張子でも、`wp_get_image_mime()` が判定できない種類（SVG）は fileinfo の判定に回り、
  SVG を許すプラグインのあるサイトでは `image/svg+xml` のまま通る。ASP の URL から取ったファイルは、`image/` の種類で `wp_get_image_mime()` も画像と答えるものだけを保存する（`MediaImporter::sideload()`。R3-5b review-loop R1-L6）。
  `media_sideload_image()` は URL の拡張子が `image_sideload_extensions`（サイトが SVG を足せる）にあれば中身を確かめずに保存しうるので使わない（取得は `download_url()`＋判定＋`media_handle_sideload()` の 1 経路。G1-1・G3-1）
- **WooCommerce の `wc_last_active`（ユーザーメタ）はログインの印にならない**: ログイン・ストアの閲覧に加え、受注の保存（`OrdersTableDataStore`・CPT のデータストアが受注の顧客に `wc_update_user_last_active()`）と
  更新処理の一括補完でも書かれる。取り込んだ受注を持つ顧客にも付く。「パスワードを設定し直したか」は、作成時の `user_pass` の控え（sha256）と比べる（R3-10。`PasswordEmail\RecipientPolicy`）。
  `user_pass` が変わるのは再設定・プロフィール・管理者の変更・認証に成功したときの再ハッシュだけで、`wp_update_user()`（`user_pass` を渡さない）と `get_password_reset_key()`（`user_activation_key` だけ）は変えない。
  WP の `reset_password()` と WooCommerce の再設定は `default_password_nag` を書き、`wc_create_new_customer()` はパスワードを渡すと書かない（渡さないと `true` で書く）
- **秘密のリンクを送る `WC_Email` は CC・BCC を付けない**: WooCommerce 9.8〜11.1 はすべてのメールに CC・BCC の設定（「メールの改善」が有効なとき）があり、11.2 で `supports_cc_bcc`（protected。既定 true）が入ったが、
  フィルター（`woocommerce_email_cc_recipient_{id}`・`…bcc…`）は 11.2 でも効く。`supports_cc_bcc()` を false にし、`get_cc_recipient()`・`get_bcc_recipient()` を空にし、`init_form_fields()` で欄も外し、
  `get_headers()` の結果から `Cc:`・`Bcc:` の行を除く（`woocommerce_email_headers` で全メールに BCC を足すスニペットがある。R3-10 の `PasswordSetupEmail`。WooCommerce の新規アカウント・再設定のメールも付けない）。
  親の protected のプロパティ `$supports_cc_bcc` を型なしで宣言し直さない（WooCommerce が型を付けると、`WC_Emails::init()` がまとめて読む全メールのクラスが fatal になる）。メソッド `supports_cc_bcc()` を戻り値の型 `: bool` を付けて上書きする（型の無い子は、親に型が付いたとき同じく fatal）。
  CC・BCC の見出しは「メールの改善」（option `woocommerce_feature_email_improvements_enabled`）が有効なときだけ付くので、テストは有効にしてから確かめる（無効のままだと上書きを外しても通る）
- **`WC_Email` は autoload できない**（`WC_Emails::init()` が include する）。継承したクラスは `woocommerce_email_classes` のコールバックの中でだけ `new` し、使う側は `WC()->mailer()->get_emails()` から引く
  （先に `new`・`class_exists()` すると fatal。コンストラクタはフックを足すので 2 つ目を作らない）。mailer のインスタンスは 1 つなので、宛先ごとの値（`object`・`recipient`・名前・リンク）は送るたびに設定し直し、
  送り終えたら消す（前の宛先の値が残ると別の顧客のリンクを送る）。`trigger()` は void が慣習で、送れたかは `send()` の bool を見る（`send_notification()` は 10.9 から）
- WooCommerce のメールのプレビュー（`EmailPreview::set_email_type()`）は、利用者向けと登録されていないメールに**ダミーの受注**を `object` として入れる。`object` を `WP_User` と決めつけるテンプレートは壊れるので、
  `woocommerce_prepare_email_for_preview` で見本の値を入れる（再設定キーなど副作用のある値を作らない）
- **WooCommerce の新規アカウントのメールのパスワード設定のリンク**（`generate_set_password_url()`）は `wc_get_account_endpoint_url( 'lost-password' ) . '?action=newaccount&key=…&login=…'` と文字列をつなぐので、
  プレーンなパーマリンクでは `?` が二重になる。自分で作るときは `add_query_arg()`（値はエンコードしないので `login` は `rawurlencode()`）。マイアカウントのページが下書きでも ID は正のまま、
  エンドポイント（`woocommerce_myaccount_lost_password_endpoint`）が空なら URL が壊れるので、送る前に確かめる（`PasswordEmail\AccountLinks::problem()`）

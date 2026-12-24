# 設計補遺・確定事項

最終更新: 2026-10-11

`00-plan-overview.md` を具体化した実装設計。他の計画ドキュメント（00〜02・04）と本書が矛盾する場合は**本書を優先**する。
タスクの進行管理は `10-tasks.md` を参照。

## 1. 確定した方針（ユーザー確認済み・2026-07-06 / D11〜D13は2026-07-07 / D14〜D17は2026-07-08 / D18は2026-09-05 / D19は2026-09-13 / D20は2026-09-24 / D21〜D24は2026-09-26 / D25・D26は2026-10-05 / D27〜D29は2026-10-09 / D30・D31は2026-10-11）

| # | 論点 | 決定 |
|---|---|---|
| D1 | 最初の開発範囲 | Phase 0 のみを最初のマイルストーンとする |
| D2 | API資格情報 | カラーミー: デベロッパー登録・テストショップ・アプリ登録済み / MakeShop: 自社利用登録・エンドポイント・永続トークン取得済み / BASE: BASE Developersアプリ登録済み・テストショップあり（2026-07-07確認）。**要検証事項は各Phaseの最初のタスクで実測して確定する** |
| D3 | タスク管理 | `docs/10-tasks.md` のWBSで管理（GitHub Issuesは使わない） |
| D4 | CI | GitHub Actions を Phase 0 で構築（リモート: `artisanworkshop/cart-bridge-jp`） |
| D5 | インターフェース範囲 | クーポン・タグ（カラーミーのグループ）・レビュー（MakeShop）を**オプショナルエンティティとして Phase 0 のIFに組み込む**（実装は後Phase） |
| D6 | 管理画面 | Phase 0 から React（@wordpress/scripts + TypeScript）基盤を構築 |
| D7 | 接続数 | 無料版は 1接続/プラットフォーム。DBは `platform` カラムで識別（将来 `connection_id` 追加で拡張可能な構造にする） |
| D8 | ブランチ運用 | `main` をデフォルトに、フェーズ/タスクごとに `feat/xxx` ブランチ → PR → CI通過でマージ。既存の `trunk` ブランチは `main` に統合して廃止 |
| D9 | 作者表記 | Author: Artisan Workshop（GitHub org と一致。Author URI は実装時に実URLを確認） |
| D10 | 受注明細の未マッチ商品 | Woo側に商品が無い明細は**カスタム行**（注文時商品名・単価・数量をそのまま）として作成し、元商品IDをメタ保存。スキップしない |
| D11 | BASE対応の追加 | 対応プラットフォームに **BASE を追加**し、インポートと、APIが許す範囲（商品・カテゴリ・在庫のみ）のエクスポートを実装する。詳細は `04-plan-base.md`。~~Phase 3（MakeShopの次）でインポート、Phase 4でエクスポート、v1.0公開はBASE込み（0基盤→1カラーミー→2MakeShop→3BASE→4エクスポート→5公開）~~ → **提供時期は D18 で改訂**: v1.0 には含めず **v2.0（Phase 4〜5）**で提供 |
| D12 | BASEの顧客移行方式 | BASEには顧客一覧APIが無いため、**受注インポート時に購入者情報からemail名寄せで顧客を生成**（オプション、デフォルトON。初回作成のみで上書きしない）。単独の顧客エンティティとしてはUIに出さない（`canFetchCustomers: false`） |
| D13 | 有効期限付きトークン対応 | BASEのアクセストークン1時間+リフレッシュトークン30日ローテーションに対応するため、**TokenStoreはPhase 0から構造化ペイロード（access/refresh/expires_at）+リフレッシュ排他ロックを前提に設計**する（§4参照。カラーミー/MakeShopは単一トークンとして同構造に格納） |
| D14 | ビジネスモデル | ~~無料版=挙動確認用（**dry-runは全量無料**+実移行はサンプルのみ）~~ → **D27 で無料版と Pro の境目を改訂**（無料版=商品関連の移行を件数無制限、Pro版=顧客・受注・クーポンの移行〔~~ライセンスが無い間は試用で各 100 件まで~~ → D30: キーを有効化していない Pro は dry-run だけ〕・パスワード設定メール〔D28〕・301 リダイレクト CSV）。Pro版=買切り**「移行プロジェクトライセンス」**: サイト数無制限・**初回アクティベーションから3ヶ月**のアップデート&サポート・認証済みサイトは期限後も永続動作（新規サイト認証と更新のみ不可）・価格 ¥19,800 前後・自社サイト直販（**WooCommerce API Manager**。購入前は 0 円の注文で Pro を配る〔D30〕）・返金保証なし（~~無料版で~~ 事前検証可能なことを明記。~~D27 以後、顧客・受注・クーポンは Pro の試用で事前検証する~~ D30 以後、顧客・受注・クーポンはキーを有効化していない Pro の dry-run で事前検証する）。**継続同期（Pro同期）は販売しない**。詳細は §10.1。ライセンス形態・価格は D27 でも変えない |
| D15 | 無料版の実行上限 | **D27 で廃止**（無料版に件数の上限を置かない。wordpress.org ガイドライン 5。以下は D27 より前の決定で、~~仕組みは Pro の試用の候補として Pro へ移す~~ 仕組みは R3-6a で削除し、D30 で Pro の試用もやめたので戻さない）。~~**最新受注10件起点のサンプル移行**: サンプル受注に紐づく商品（ハードキャップ50件）・顧客（最大10件）・受注10件のみ実インポート/エクスポート可。カテゴリ/タグは全量無料。上限はサーバーサイド（JobManager）で強制し、`cbjp/limits/{entity}` フィルター（総称表記: `cbjp/limits/*`）でPro版が解除~~。詳細は §10.2 |
| D16 | Pro本移行時の重複防止 | mappings による冪等 upsert + 本移行はカーソル先頭から全走査。取込済みデータの扱いは**開始時に選択式（更新/スキップ、デフォルト更新）**（**v1.0 では選択式を実装しない**: checksum が変わった分だけ更新・同じならスキップ〔2026-10-05 決定、R3-1〕。§10.3）。mappings欠損時の**リンク再構築ツール**（SKU/email/注文番号突合）と~~**サンプルクリーンアップツール**~~（R3-6a で削除。D27）を提供。詳細は §10.3 |
| D17 | 付帯機能 | dry-runレポートCSVダウンロード / 移行後検証レポート（件数・金額突合）/ 301リダイレクトCSV（Pro）/ エクスポート実行前の本番書込み警告 を実装する。期限切れ後の再購入導線（リピート割引等）は**実装しない**。詳細は §10.4 |
| D18 | リリース計画の改訂（1ASPずつ公開） | **v1.0はカラーミーショップのみ**（インポート＋エクスポート）で公開し、**v2.0でBASE**、**v3.0でMakeShop**を追加する（各バージョンでインポート＋エクスポートを揃える）。D11のフェーズ構成と「v1.0公開はBASE込み」は本決定で置き換え、MakeShop/BASEの順序も入れ替える（新フェーズ構成: 0基盤→1カラーミーインポート→2カラーミーエクスポート→3 v1.0公開→4 BASEインポート→5 BASEエクスポート+v2.0公開→6 MakeShopインポート→7 MakeShopエクスポート+v3.0公開）。3ASP対応を前提に設計・実装済みのアーキテクチャ（PlatformAdapter・Canonical・Capabilities・TokenStoreのリフレッシュ構造=D13・HttpClientのレート制限判定フック・`canFetchCustomers` 等）は**そのまま維持し削除しない**。v2.0以降は、プラットフォーム固有のコードをアダプタ外に書かない（アーキテクチャ原則1）ことを維持しつつ、プラットフォーム非依存のコア拡張点（例: 受注インポート時に抽出した顧客をImporterが永続化するフック=B4-5、レート制限超過時の再試行遅延をアダプタ側から指定できるJobManagerの拡張点=E5-1）の追加は許容し、Importer/Exporter本体にプラットフォーム固有の分岐を持ち込まないことを検証観点とする（旧計画でMakeShopが担っていた観点はBASEへ）。v1.0 完了前に Phase 4 以降へ着手しない。フェーズ再編・タスクID採番は `10-tasks.md` 冒頭を参照 |
| D19 | マッピング候補一覧の取得方式（E2-1） | `PlatformAdapter`（§2「確定版」）に `mappingCandidates(): array` を追加する。`/settings/mappings/{platform}` のマッピングUI（カテゴリ/決済/配送/注文ステータス）が選択肢を動的に描画するための自己記述スキーマで、既存の `connectionFields()` と同じ設計思想。外部アドオンによるカスタムアダプタ実装は現時点で存在しないため、確定版インターフェースへの追加による後方互換リスクは低いと判断した（該当メソッドが無いカスタムアダプタは致命的エラーになるため、将来外部アダプタが増えた場合はこの追加を周知する）。あわせて `cbjp_settings_{platform}` に `category_map`（キー: Woo側カテゴリID、値: ASP側カテゴリID）を追加。カラーミーがカテゴリ作成不可なため、既存の `payment_map`/`shipping_map`/`status_map`（ASP側ID→Woo側ID）とは向きが逆になる。**E2-2/E2-3への申し送り**: `payment_map`/`shipping_map`はASP→Wooの単射とは限らない（複数のASP決済/配送方法が同じWooゲートウェイ/配送方法へ寄せられうる）ため、エクスポート時にWoo側の値からASP側の値へ機械的に逆引きすることはできない。E2-3の`push_order`実装時にこの逆引きの曖昧性をどう解決するか（例: 最初に一致した1件を使う、複数一致時は警告付きでフェイルクローズする等）を設計すること |
| D20 | `PlatformAdapter` の外部互換ポリシー（issue #49） | D19が「将来外部アダプタが増えた場合に周知する」としていた宿題を、v1.0公開前の今のうちに確定する。**外部（Pro版・サードパーティ）実装は `PlatformAdapter` を直接 implements せず、新設の `AbstractPlatformAdapter`（§2）を継承する**。v1.0.0公開までは（本決定を含め）インターフェースへの追加・シグネチャ変更を許容する（D19、`push_order`のシグネチャ変更=#45、`fetch_order_by_remote_id()`追加=#46 の前例を踏襲）。**v1.0.0公開後は既存メソッドのシグネチャを変更しない**。新しいメソッドは `AbstractPlatformAdapter` に既定実装（原則 `UnsupportedOperationException`）を同時に追加する形でのみ足す。この2点を `tests/unit/Adapters/AbstractPlatformAdapterTest`（リフレクションで抽象メソッド一覧とシグネチャをBASELINE定数と照合する契約テスト）でCI上強制する。詳細は §2「外部互換ポリシー」。不採用: 機能ごとの任意インターフェースへの分割（前例が無く`instanceof`分岐が増える。PR #48でCodex/Copilotが提案）。PR #48の該当2スレッド（`fetch_order_by_remote_id()`追加への指摘）はこの決定を根拠に解決する |
| D21 | エクスポートの重複作成防止（review-backlog `e2-3-push-*/G1-duplicate-on-retry`） | ColorMe への作成が確定した後で処理が途切れて mapping が残らず、次回 export が再作成して重複する問題を、途切れ方で2つに分けて対処する。**A**: remote_id が分かっている「作成後の中断」は、新設 `PartialPushException` で remote_id を `Exporter` まで運び checksum=null で mapping を書く（次回は PUT）。**B**: 作成結果が不明な場合（POST のタイムアウト・5xx・id 欠損・プロセス停止）は、送信前に `cbjp_push_intents` へ印を書き、送信しなかった／拒否が確定した場合だけ消す。印が残る実体は自動では再送せず、店舗が ColorMe を確認して「作成されていなかった」か「作成済み（ID を紐付け）」で解除する。B は受注だけでなく作成を伴う全エンティティに適用する。送信前検索（案C）は採らない。`PlatformAdapter` のシグネチャは変えない（D20 の凍結とは独立）。詳細は §10.2「エクスポートの重複作成防止（D21）」 |
| D22 | 在庫管理が混在する variable 商品のエクスポート（issue #52） | Woo でバリエーションごとに在庫管理の有無が違う商品は、商品単位の在庫管理しか持たない ColorMe では表現できず、管理外のバリエーションが売り切れ表示のまま戻らない。**混在した商品（とその在庫行）はエクスポートを止めて警告**し、Woo 側で揃えてもらう。仮の在庫数を送る案・商品全体を管理外で送る案は過剰販売につながるため採らない。判定は Reader（Woo の事実）、止めるかは `Capabilities::$supports_per_variant_stock_management`（末尾に既定 `false` で追加）で `Exporter` が決める。詳細は §10.2「在庫管理が混在する variable 商品のエクスポート（D22）」 |
| D23 | 「Any」バリエーションのエクスポート | Woo の「Any（すべての）」バリエーションは ColorMe に相当する仕組みが無く、正規化モデルでも表現できない。**v1.0 では非対応**とし、Any を含む商品と、その明細を持つ受注のエクスポートを止めて警告する（プラットフォーム非依存の blocking）。全組み合わせへの展開は v1.x で要望を見て検討する。詳細は §10.2「「Any（すべての）」バリエーションのエクスポート（D23）」 |
| D24 | プレミアムプラン限定機能のベータ扱い | プレミアムプランの ColorMe テストショップをすぐに用意できないため、プレミアム限定 API に依存する**受注のエクスポートと商品画像のアップロードを v1.0 ではベータ版**とし、実テストは行わない（R3-1 の対象外）。Export タブと readme で「Beta」と明示し、**どちらも既定オフ**（店舗が明示的に選んだときだけ動かす）にする。仕組みは `Capabilities::$beta_features`（末尾に既定 `[]` で追加）。詳細は §10.2「プレミアムプラン限定機能のベータ扱い（D24）」。D27 で受注のエクスポートは Pro アドオンへ移る（ベータのまま）。商品画像のアップロードは無料版に残る |
| D25 | 往復（取り込んだ実体の再エクスポート・エクスポートで作った実体の再取込み）の扱い（R3-1、issue #98） | R3-1 のリハーサルで、ColorMe から取り込んだ実体を同じショップへエクスポートすると ColorMe の値が書き換わる（空の型番に仮 SKU、**会員限定販売が全員に販売可能**、在庫未設定が 0、埋め込み動画の消失ほか）こと、逆向きの再取込みが Woo で作った実体を ColorMe 由来の値で上書きすることを実データで確認した（`docs/reviews/feat/r3-1-e2e-rehearsal/rehearsal.md`）。**実体は作られた向きにだけ更新する**: 取り込んだ商品・顧客・在庫はエクスポートしない（スキップ＋情報の警告）、エクスポートで作った実体は取込みで上書きせず紐づけだけを保つ。出自は Woo 側の印で判定し、スキーマは変えない。~~ただし `_cbjp_platform`＋`_cbjp_remote_id` だけでは足りない…ので、「取込みで作った」ことを示す印を実装の計画で決める~~ → **R3-1a の計画で決定（2026-10-05）: 印は新設せず `_cbjp_platform` を「取込みで結ばれた」印に使い、「誰が作ったか」ではなく「誰が紐づけたか」で判定する**（メールで採用した既存の Woo 顧客は取込み側＝エクスポートしない。顧客は `_cbjp_created_by_import` の一致も取込み側。export で作った実体を再取込みすると印が付く問題は、取込みが書かなくなるので以後は起きない）。対象はエクスポートの Reader があるエンティティすべて（商品・顧客・在庫に加えて受注・クーポン）。エクスポートのサンプル選定から取込み品を除き、WC の商品複製ではリンクのメタを写さない。詳細と、往復を想定しないため対応しないものは §10.2「往復の扱い（D25）」。**往復は想定しない（2026-10-06 ユーザー決定）**: このプラグインは一方向の移行に特化する。D25 は誤って往復したときに値を壊さないための安全策で、往復の運用を支える機能ではない。D14（継続同期は販売しない）と整合する。実装は issue #98（v1.0 に含める） |
| D26 | 軽減税率・標準税率の税区分の見分け方（issue #102、R3-1e） | WooCommerce は既定の税区分をインストール時の言語で翻訳した名前から作るため（日本語は「軽減税」「免税」。スラッグは URL エンコード）、スラッグ `reduced-rate` の決め打ちでは日本語でインストールした店舗の軽減税率を見失い、取込みで 8% の商品が 10% の税区分に入る。**税率から自動判定することを優先する**: JP の税率が `shop.reduce_tax_rate`（8%）の税区分を軽減税率、`shop.tax`（10%）を標準税率とみなす。**必要な税率が Woo に設定されていない場合は、dry-run で先に税率を作るよう促す**（警告の文言・本実行を止めるか・候補が複数あるときの扱いは R3-1e の計画で決める）。R3-1d（issue #78。標準・軽減以外の税区分のエクスポートを止める）はこの判定を前提にする。**計画で決定（2026-10-06）**: 判定の税率は日本の法定税率の定数（10%／8%。Woo 層は店舗設定を持たないため）、取込みは 8% の税区分が無くても止めずに警告（標準に倒した商品は checksum を保存しない）、候補が複数なら既定の名前の税区分を先に選ぶ（どれも 8% で税額は同じ）、税率の無い既定名の税区分は軽減とみなす。review-loop R1（同日ユーザー決定）: エクスポートでは標準の税区分 `''` も JP の税率があれば税率で分類する（JP の税率が無ければ標準）。詳細は §10.2「税区分の見分け方とエクスポートの止め方（D26、R3-1d/e）」 |
| D27 | 無料版と Pro の境目（wordpress.org ガイドライン 5。R3-3 からの申し送り） | 無料版に件数の上限を置き、Pro がフィルター（`cbjp/limits/*`）で外す D15 の作りは、ガイドライン 5（「試用期間や使用量の上限〔quota〕に達した後に機能を止めてはならない」）に当たるため、**境目を件数から機能に改める**。**無料版**（wordpress.org）: 商品関連（カテゴリ・タグ・商品・バリエーション・在庫・画像）の取込み・エクスポート・dry-run を件数無制限で提供し、顧客・受注・クーポンのコードは同梱しない。**Pro アドオン**（自社サイトで配布。wordpress.org の外）: 顧客・受注・クーポンの dry-run・取込み・エクスポート、パスワード設定メール（D28）、301 リダイレクト CSV（D17）。~~ライセンスが無い間は顧客・受注・クーポンを各 100 件まで試用でき、ライセンスで無制限にする（上限は Pro のコードだけが持つ。ガイドラインは wordpress.org で配るプラグインにだけ掛かる）。~~ → **D30（2026-10-11）で試用をやめ、キーを有効化していない Pro は dry-run だけにした**（キーの確認と制限は Pro のコードだけが持つ。ガイドラインは wordpress.org で配るプラグインにだけ掛かる）。無料版に受注・顧客の上限を 100 件で置く案も検討したが、件数を増やしても同じく当たるため採らない。D14 のライセンス形態・価格は変えず、D15 は廃止する。実装は R3-6（R3-4 の前。`PlatformAdapter` の凍結〔D20〕より前に済ませる）。詳細・採らなかった案・決め残しは §10.0 |
| D28 | 取り込んだ顧客へのパスワード設定メール（Pro） | 取込みは顧客をランダムなパスワードで作り、通知メールを送らない（§5「受注インポートの詳細（D10）」6 の副作用の抑止、`01-plan-colorme.md` の顧客の項）ため、顧客は自分でパスワードを設定し直すしかない。**Pro アドオンに、取込みで作った顧客へパスワード設定の案内を一斉に送る機能を付ける**。移行の後に管理者が別の操作として始めるので、移行の副作用でメールを出さない方針とは両立する（取込み自体は引き続きメールを送らない）。**Pro の v1.0 に含める**（2026-10-13 決定。それまでは公開の後としていた。R3-10）。すでにパスワードを設定し直した顧客には送らない（同日決定）。詳細は §10.5 |
| D29 | 無料版と Pro を同じリポジトリで開発する（モノレポ） | D27 で顧客・受注・クーポンのコードを Pro へ移すにあたり、Pro を別リポジトリで作る前提（D14・D27 の「別プラグイン」の開発場所）を改め、**このリポジトリで無料版と Pro アドオンを一緒に開発する**。配置は `plugins/cart-bridge-jp/`（無料版。wordpress.org）と `plugins/cart-bridge-jp-pro/`（Pro アドオン。自社サイト）で、開発ツール（composer・npm・phpcs・phpstan・phpunit・wp-env・CI）はルートに置く（saai-knowledge と同じ形）。配布物は今までどおり別々のプラグイン。理由: R3-6 で移すコードの履歴・テスト・CI・レビューの仕組みをそのまま使える。Pro は Canonical・`JobManager`・Woo の補助クラスなど無料版に広く依存するので、両方を 1 つの PR で変えて CI で一緒に確かめられる。公開（R3-4）と `PlatformAdapter` の凍結（D20）の前なので移す費用が最も小さい。守ること: (1) 依存は Pro から無料版への一方向（無料版は Pro を参照せず、無料版だけで静的解析・テストが通る）。(2) 無料版の配布物に Pro のコードを入れない（ビルドした zip を CI で調べ、入っているべきものと入っていてはいけないものの両方を確かめる。ガイドライン 5 と Pro の販売の両方に関わる）。(3) Pro が使ってよい無料版のクラス・フックの範囲（公開後に互換を保つ範囲。D20 の考え方を広げる）は R3-6 の計画で決める。リポジトリは public のまま（Pro のソースも公開される。GPL。ライセンスの価値はアップデートとサポート〔D14〕）。構成の変更は R3-7（動作を変えない PR。R3-6 の前）で、実装の細部は §10.6。同じ日に §10.0 の決め残し 1（アダプタの顧客・受注・クーポンの処理は Pro へ移す）と 6（Pro は v1.0 と同時に出す）も決めた |
| D30 | Pro の試用をやめ、キーを有効化していない Pro は dry-run だけにする。購入前は 0 円の注文で配る | D27 で決めた Pro の試用（ライセンスが無い間は顧客・受注・クーポンを各 100 件まで）を**やめる**（§10.0「決め残し」4 は件数ごと無くなる）。**ライセンスキーを有効化していない Pro は、顧客・受注・クーポンの dry-run（プレビュー）だけを件数無制限で行え、取込み・エクスポートはキーを有効化したサイトだけで行える**。Pro は**購入前に販売サイトの 0 円の注文で入手でき**、購入後は入れた Pro にキーを入れて有効化する（入れ直し不要）。理由: 件数の試用は数え方（累計でしか数えられない）と選び方（種類ごとに先頭から選ぶと受注の購入者がほとんど取り込まれず、受注が顧客に結び付かない。最新の受注から選ぶと R3-6a で削除したサンプルの選定を作り直すことになる）が重い。dry-run なら全件の警告レポートで購入前に確かめられ（D14 の返金保証なしの根拠）、有効化したサイトだけが書き込めるので案件ごとの料金（D14 の「新規案件では買い直し」）も保てる。採らなかった案: キーが無くても全機能を使える（キーは更新のためだけ。更新の止まった zip を次の案件で使い続けられ、D14 が成り立たない）、キーが無ければ何もできない（顧客・受注を確かめずに買うことになり、返金保証なしと相性が悪い）、登録・注文の要らない直リンク（ダウンロードした人の連絡先が残らない）。詳細は §10.7 |
| D31 | 期間で絞る取込み（v2.0） | 受注と顧客を期間で絞って取り込む機能（例: 過去 1 年の受注と、その期間に注文した顧客だけ）を **v2.0 で入れる**（BASE と一緒に設計する）。目的は、不要な個人情報と古い受注を新しいサイトへ持ち込まないこと、キーを有効化した後に短い期間で小さく試せること（D30 で件数の試用をやめた後の「まず小さく試す」手段）。カラーミーの顧客 API は登録日・更新日でしか絞れず、最終購入日が無いので、顧客は「期間内の受注の購入者」として集める（BASE は顧客一覧 API が無く、もともと受注の購入者から顧客を作る〔D12〕ので同じ形になる）。受注と顧客に同じ期間を掛ける。詳細・要検証は §10.8 |

## 2. PlatformAdapter インターフェース（確定版）

`00-plan-overview.md` §3.2 を D5 に基づき拡張。

```php
namespace CartBridgeJP\Adapters;

interface PlatformAdapter {
    public function id(): string;                     // 'colorme' | 'makeshop' | 'base'
    public function label(): string;
    public function capabilities(): Capabilities;
    public function testConnection(): ConnectionResult;

    // 接続設定スキーマの宣言（UIが動的にフォーム生成。例: makeshopはendpoint+token）
    public function connectionFields(): array;        // ConnectionField[]

    // `/settings/mappings/{platform}` UI向けのASP側マッピング候補一覧（D19。connectionFields()と
    // 同じ「自己記述スキーマをUIが消費する」設計）。キーは category（R3-6c1 より前は payment/shipping/status も。
    // 受注のマッピングの候補は Pro の CommerceAdapter が返す。§10.0「R3-6c1 の実装」）。
    // 該当エンティティ・機能を持たないプラットフォームはキー省略・空配列可。
    public function mappingCandidates(): array;        // array<string, array<{id,name}>>

    // 取得（カーソルベースで再開可能）
    public function fetchProducts( Cursor $cursor ): Page;   // Page<CanonicalProduct>
    public function fetchCategories(): array;                // CanonicalCategory[]
    public function fetchTags(): array;                      // CanonicalTag[]（colorme: groups）
    // ~~fetchCustomers / fetchOrders / fetchCoupons~~                                   // R3-6c1 で Pro の CommerceAdapter へ移した（D27）
    public function fetchStocks( Cursor $cursor ): Page;     // Page<CanonicalStock>
    public function fetchReviews( Cursor $cursor ): Page;    // Page<CanonicalReview>（makeshopのみ）

    // ID指定取得（送信の結果が不明な実体の確定〔push intent の解除。D21-B〕が使う。API対応可否は要検証#15）
    // ~~public function fetchLatestOrders( int $limit ): array;~~                    // R3-6a で削除（D27。無料版のサンプル選定〔D15〕専用だった）
    public function fetchProductByRemoteId( string $remoteId ): ?CanonicalProduct;   // 404はnull
    // ~~fetchCustomerByRemoteId / fetchOrderByRemoteId~~                               // R3-6c1 で Pro の CommerceAdapter へ移した（契約は同じ）

    // 書き込み（capabilityで不可のものは UnsupportedOperationException）
    public function pushProduct( CanonicalProduct $p, ?string $remoteId ): PushResult;
    public function pushCategory( CanonicalCategory $c ): PushResult;
    // ~~pushCustomer / pushOrder / pushCoupon~~                                        // R3-6c1 で Pro の CommerceAdapter へ移した
    public function pushStock( CanonicalStock $s ): PushResult;
}
```

顧客・受注・クーポンの取得・送信は R3-6c1 から Pro アドオンの `CartBridgeJP\Pro\Adapters\CommerceAdapter`（抽象クラス。プラットフォームごとに 1 つ）が持つ。
`fetch_customers`/`fetch_orders`/`fetch_coupons`（Cursor）・`fetch_customer_by_remote_id`/`fetch_order_by_remote_id`・`push_customer`/`push_order`/`push_coupon` の契約は
移す前と同じで、既定実装は `UnsupportedOperationException`。決済・配送・注文ステータスの候補は `payment_candidates()`/`shipping_candidates()`/`status_candidates()`（既定は空）。
登録は `cbjp/pro/commerce_adapters/register`（`platform => callable(PlatformAdapter): ?CommerceAdapter`）。§10.0「R3-6c1 の実装」。

### 外部互換ポリシー（D20）

`PlatformAdapter` はメソッドを足すたびに、これを直接 `implements` する外部実装を読み込み時点で fatal に
しうる（PHPは抽象メソッドの欠けたクラスをロードした時点でエラーにする）。issue #49 で以下を確定した:

1. **外部（Pro版・サードパーティ）アダプタは `PlatformAdapter` を直接 `implements` せず、
   `AbstractPlatformAdapter`（`includes/Adapters/AbstractPlatformAdapter.php`。本体は空の抽象クラス）
   を継承する。** 直接 `implements` する実装は本ポリシーの互換保証の対象外
2. **v1.0.0 公開前**: 従来どおりインターフェースへの追加・シグネチャ変更を許容する（D19、`push_order`の
   シグネチャ変更=#45、`fetch_order_by_remote_id()`追加=#46 の前例）。変更したら
   `AbstractPlatformAdapterTest::BASELINE` を更新する（R3-4a で `v1_method_names()` を固定したので、メソッドを足す・消すときは
   そのリストも同じ PR で直す。直さずに足すと `AbstractPlatformAdapter` の既定実装を求められる。規則 5）
3. **v1.0.0 公開後**（BASELINEの既存エントリは凍結）: 既存メソッドのシグネチャ（引数・型・戻り値型）を
   変更しない。変更が要る場合は新しいメソッドを足す。新しいメソッドは `AbstractPlatformAdapter` に
   既定実装を、`AbstractPlatformAdapterTest::BASELINE` にシグネチャを**同時に**追加する
   （どちらか一方だけでは互換性を保証できない。規則5参照）。既定実装は原則 `UnsupportedOperationException`
   を投げる。ただし `null`・空配列
   など「正常な結果」と区別できない値を既定にはしない（アーキテクチャ原則9。例: ID指定取得の`null`は
   「404（存在しない）」を意味するため、既定値にすると外部アダプタ側の「未実装」を「存在しない」と
   誤認させる）。呼び出し側は`UnsupportedOperationException`を捕捉してスキップ/フェイルクローズする
   （既存の`fetch_reviews()`等と同じ扱い）
4. **アダプタが組み立てる値オブジェクト**（`Capabilities`/`PushResult`/`ConnectionResult`/
   `ConnectionField`/`Page`/`Cursor`）: 新しい引数は末尾に既定値付きで追加する。`Capabilities`の新フラグの
   既定値は安全側（`false`）にする。`Canonical*`モデルの「`extras`より後ろに追加」規則（原則8）と同じ扱い
5. 上記2・3を `tests/unit/Adapters/AbstractPlatformAdapterTest` が2本のテストで強制する:
   `test_interface_signatures_match_v1_baseline`は`PlatformAdapter`インターフェース自体をリフレクションし、
   **現在の全メソッド一覧・シグネチャ（引数・型・参照渡し・可変長引数に加え`static`修飾子・戻り値の
   参照渡しも含む）が`BASELINE`定数と完全一致するか**を確認する（`AbstractPlatformAdapter`側で後から
   既定実装を持つようになったメソッドでも、インターフェース宣言自体の変更は検出する）。`BASELINE`は
   常にインターフェースの全メソッドを1対1で記録する設計にしており、新しいメソッドを`BASELINE`へ
   追記し忘れた場合もこのテストの不一致として検出する（追記を「任意」にすると、そのメソッドの
   シグネチャがどのテストでも一切凍結されないまま変更できてしまう。本ポリシー導入PRのG2でCodexが指摘）。
   `test_new_methods_have_default_implementations`は、`v1_method_names()`に無いメソッドが
   `AbstractPlatformAdapter`で既定実装を持たないまま（＝抽象のまま）追加されていないかを確認する。
   `v1_method_names()`は固定まで`BASELINE`のキーと連動して動いていた（D20が公開前のメソッド
   追加に既定実装を要求しないため。固定リストにすると公開前の正当な追加まで失敗する。本ポリシー導入PR
   のG3でCopilotが指摘）。~~**v1.0.0公開時（R3-4）に必ずこの実装をその時点のメソッド名のリテラル配列へ
   書き換えて固定すること**。~~ → **R3-4a（2026-10-13）で、その時点の 15 メソッドのリテラル配列へ固定した**
   （R3-6 で無料版のインターフェースの形が決まり、残る公開の準備〔R3-4b・販売サイト〕はインターフェースに触れないので、
   版上げを待たなかった。1.0.0 の公開前に`PlatformAdapter`の形を変えるときは、同じ PR でこのリストも直す）。固定しないと、公開後に追加されたメソッドの既定実装が（シグネチャは変えずに）
   削除される変更を検出できなくなる（同PRのG1でCodexが指摘。R3-4a で、既定実装の無いメソッドを足す変更を固定前は通し、固定後は止めることを確かめた）。固定した後は`BASELINE`のキーをそのまま
   使わないため、`BASELINE`にだけ追記して既定実装を削除する変更も検出し続けられる。ただし`BASELINE`や
   固定後の`v1_method_names()`自体の書き換えはテストでは防げない（公開後に既存エントリを書き換えて
   テストを通してしまうことは技術的に可能なため、レビューで検出する運用が前提）
6. 不採用案: 機能ごとの任意インターフェースへの分割（例: 受注の単一取得だけを別インターフェースにし、
   呼び出し側が`instanceof`で分岐する）。前例が無く分岐が増え、#38（受注のID指定取得）のように結局
   `PlatformAdapter`へ統合したくなる見込みのため（PR #48でCodex/Copilotが提案した代替案）
7. `docs/review-backlog.md`には`PlatformAdapter`の契約拡張が前提の保留項目がある
   （`e2-3-push-{product,customer,order}/G1-duplicate-on-retry`＝`PushResult`への部分成功remote_id
   伝搬、`fix-46-pref-state-repair/L-unavailable-not-split`＝`fetch_*_by_remote_id()`の404/変換不能の
   区別）。前者は`PushResult`への末尾追加（規則4）で対応できる見込みだが、後者は既存メソッドの戻り値の
   意味論変更が要る可能性がある。**R3-4（公開）前にこれらの対応要否を判断すること**（凍結後は新メソッド
   追加でしか解決できなくなる）
   → **後者は R3-11（2026-10-14）で決着した**: シグネチャを変えず、例外の契約で区別する。`fetch_*_by_remote_id()` の null は
   404（接続先に無い）だけで、接続先が返した項目を Canonical にできないときは `Adapters\RemoteEntityUnreadableException` を投げる
   （`AbstractPlatformAdapter` の docblock。BASELINE・固定した `v1_method_names()` は不変。§10.2「R3-11 の実装」）

**PR #48の申し送り**: `fetch_order_by_remote_id()`追加（#46）に対するCodex/Copilotの指摘
（[Codex](https://github.com/artisanworkshop/cart-bridge-jp/pull/48#discussion_r4057015250) /
[Copilot](https://github.com/artisanworkshop/cart-bridge-jp/pull/48#discussion_r4057158034)）は、
本D20の確定をもって解決したものとして扱う（該当スレッドは本ポリシー導入のPRで返信・Resolveする）。

### Capabilities（readonly値オブジェクト）

```php
final class Capabilities {
    public function __construct(
        public readonly bool $canCreateCategory,
        public readonly bool $canPushImages,      // 要検証#1/#4の結果で確定。base: true（URL指定方式）
                                                   // colorme: 接続先ショップのcontract_plan（shop.json）を見てプラン依存で算出（§9 #1）
        public readonly bool $hasTags,            // colorme: true（groups）/ makeshop: false / base: false
        public readonly bool $hasReviews,         // colorme: false / makeshop: true / base: false
        public readonly bool $hasVariants,        // base: true（ただし1軸のみ）
        public readonly int  $rateLimitPerMinute,
    ) {}
}
```

UI・JobManager は capability が false のエンティティを選択肢から除外する。アダプタ側は
非対応メソッドで `UnsupportedOperationException` を投げる（防御の二重化）。

R3-6c1 で `canCreateOrder`・`canFetchCustomers`・`canUpdateCustomer`・`canCreateCoupon`・`hasCoupons` と `BETA_ORDER_EXPORT` を外し、Pro の
`CommerceCapabilities`（`can_fetch_customers`〔colorme/makeshop: true / base: false。受注から抽出=D12〕・`can_update_customer`・`can_create_order`〔base: false〕・
`has_coupons`〔colorme: true（読取のみ）/ makeshop: true / base: false〕・`can_create_coupon`・`order_export_beta`。名前付き引数）へ移した。
v1.0 前なので引数の位置の変更は D20 で許容する（呼び出しは名前付き引数にした）。

### 値オブジェクト仕様

- **`Cursor`**: 不透明なペイロード `array<string,mixed>`（colorme: `['offset' => int]`、makeshop: ページング仕様確定後に定義、base: `['offset' => int]`（limit最大100）。`toJson()/fromJson()` で `cbjp_jobs.cursor_json` に永続化。初回は `Cursor::start()`。
- **`Page`**: `items: array`（Canonical配列）、`nextCursor: ?Cursor`（null = 終端）、`total: ?int`（取得可能な場合のみ。進捗率表示用）。
- **`PushResult`**: `remoteId: string`、`operation: 'created'|'updated'|'skipped'`、`warnings: string[]`。
- **`ConnectionResult`**: `ok: bool`、`shopName: ?string`、`message: ?string`（失敗理由。トークン等の機密を含めない）。
- **`ConnectionField`**: `key, label, type('text'|'password'|'oauth_button'), required, help`。

### Canonical追加モデル

- `CanonicalTag`（id, name）
- `CanonicalCoupon`（code, type('fixed'|'percent'), amount, minAmount, expiresAt, usageLimit, extras,
  freeShipping, usageLimitPerUser, hasUnsupportedRestrictions）
  - `hasUnsupportedRestrictions`（`?bool`）はASP側の利用制限のうち、現在の変換経路ではWooのクーポン設定へ
    **写せない**ものが残っているかの正規化フィールド。Woo自身は商品・カテゴリ・メールアドレスの制限軸を
    ネイティブに持つ（`WC_Coupon::set_product_ids()` 等）ため「ASPに制限がある」と「写せない」は同義ではない。
    ただし `CanonicalCoupon` にそれらを運ぶフィールドが無く `CouponWriter` も該当setterを呼ばないため、
    **v1.0 時点で `false` にしてよいのは「ASP側に制限が無い」場合のみ**（変換経路を実装した分だけ範囲を広げる）。
    ASP固有のキー名・enum値と写せるかの判定はアダプタしか持たないため判定は各Transformerが行い、
    `Woo\Writer\CouponWriter` はこのフィールドだけを見て保存を見送る（アーキテクチャ原則1）。
    `null`＝アダプタが宣言していない（不明）も保存しない側に倒す
    （原則9。楽観的デフォルトによるフェイルクローズ回避を防ぐ）。issue #15
- `CanonicalReview`（productRef, authorName, rating, title, content, createdAt, extras）

## 3. DBスキーマ（DDL確定版）

dbDelta 互換で `Core\Activator` が作成。スキーマバージョンを `cbjp_db_version` オプションに保存し、
将来のマイグレーションは Activator でバージョン比較して実行。

```sql
CREATE TABLE {$prefix}cbjp_jobs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  run_id CHAR(36) NOT NULL,                 -- 1回の移行実行（複数エンティティ）を束ねるUUID
  type VARCHAR(20) NOT NULL,                -- 'import' | 'export' | 'dry_run'
  platform VARCHAR(20) NOT NULL,            -- 'colorme' | 'makeshop' | 'base'
  entity VARCHAR(20) NOT NULL,              -- 'product'|'category'|'tag'|'customer'|'order'|'stock'|'coupon'|'review'
  status VARCHAR(20) NOT NULL DEFAULT 'pending',  -- 下記ステートマシン参照
  cursor_json TEXT NULL,
  totals_json TEXT NULL,                    -- {total,processed,created,updated,skipped,unchanged,warned,failed,remote_amount}（unchanged は skipped の内訳。§10.3「アップセル表示」）
  error_json TEXT NULL,                     -- 失敗時の最終エラー {code,message}（個人情報禁止）
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY  (id),
  KEY run_id (run_id),
  KEY status_platform (status, platform)
);

CREATE TABLE {$prefix}cbjp_mappings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  platform VARCHAR(20) NOT NULL,
  entity_type VARCHAR(20) NOT NULL,
  remote_id VARCHAR(191) NOT NULL,
  local_id BIGINT UNSIGNED NOT NULL,
  checksum CHAR(64) NULL,                   -- Canonical正規化JSONのsha256。差分検出用
  synced_at DATETIME NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY platform_entity_remote (platform, entity_type, remote_id),
  KEY platform_entity_local (platform, entity_type, local_id)
);

CREATE TABLE {$prefix}cbjp_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_id BIGINT UNSIGNED NULL,
  level VARCHAR(10) NOT NULL,               -- 'debug'|'info'|'warning'|'error'
  message TEXT NOT NULL,
  context_json TEXT NULL,                   -- IDのみ。個人情報・トークン禁止
  created_at DATETIME NOT NULL,
  PRIMARY KEY  (id),
  KEY job_level (job_id, level),
  KEY created_at (created_at)
);
```

- `00-plan-overview.md` §3.5 からの変更点: `direction` 列を廃止（`type` で判別可能）、
  `run_id`・`entity` 列を追加、`cursor`→`cursor_json`（CURSORはMySQL予約語）。
- ログ保持: 日次cron（Action Scheduler）で30日超を削除。日数は `cbjp/logs/retention_days` フィルターで変更可。
- 接続情報・マッピング設定はオプションテーブル（`cbjp_settings_{platform}`、autoload無効）。トークンのみ TokenStore（§4）。

### ジョブのステートマシン

```
pending → running → completed
                  → failed      （リトライ上限到達。UIから retry で pending に戻せる）
                  → cancelled   （ユーザー操作）
running ⇄ paused                （レート制限長期化・ユーザー操作時）
pending/running/paused → failed （Action Scheduler のアクションを失った: `action_lost`・`fatal_error`。R3-9。§5「孤立したジョブの回復」）
```

1回の移行実行（run）はエンティティ順序 `category → tag → product → customer → order → stock → coupon → review`
で per-entity のジョブを直列実行（依存関係: 商品はカテゴリに、受注は商品・顧客に依存するため）。

## 4. Support層 設計

### TokenStore

- 暗号化: `sodium_crypto_secretbox`（PHP 7.2+ 標準バンドルのため fallback 不要。念のため activation 時に `function_exists('sodium_crypto_secretbox')` を検査し、無ければ管理画面通知）
  （実装は `Core\Plugin::render_missing_sodium_notice()` が `extension_loaded( 'sodium' )` で見る。通知は「プラグイン」画面と Cart Bridge JP の画面だけに出す〔ガイドライン 11。issue #144。§7「前提条件の通知」〕）
- 鍵導出: `sodium_crypto_generichash( AUTH_KEY . AUTH_SALT, '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES )`
- nonce は保存ごとにランダム生成し `base64( nonce . ciphertext )` をオプション `cbjp_token_{platform}`（autoload無効）に保存
- **保存単位は構造化ペイロード（D13）**: `{access_token, refresh_token?, expires_at?, extras?}` のJSONを暗号化。
  カラーミー（無期限）/ MakeShop（永続）は `refresh_token`/`expires_at` なしで同構造に格納
- **リフレッシュ排他ロック**: 有効期限付きトークン（BASE）の更新は `$wpdb` の原子的UPDATE（GET_LOCKまたはオプションCAS）で排他し、
  ローテーション式refresh_tokenの二重更新による失効を防ぐ。更新後は新しいaccess/refresh両方を即時上書き保存
- `AUTH_KEY` 変更等で復号失敗した場合、およびリフレッシュトークン失効（BASE: 30日超の放置）の場合は例外にせず「再接続が必要」状態を返し、UIで再接続を促す
- 画面表示は末尾4文字のみ（`****abcd`）

### HttpClient

- `wp_remote_request` ラッパー。タイムアウト30秒、`User-Agent: CartBridgeJP/{ver}`
- リトライ: 429/5xx/接続タイムアウトで指数バックオフ+ジッター（1s→2s→4s、最大3回）。`Retry-After` ヘッダーがあれば優先
- 4xx（429以外）はリトライせず `ApiException`（platform固有のエラー配列→メッセージ変換はアダプタ側Client担当）
- **例外**: BASEはレート制限超過を **HTTP 400** + エラーコード `hour_api_limit`/`day_api_limit` で返すため、
  「このレスポンスはレート制限か」の判定をアダプタ側Clientがフックできる拡張ポイント（コールバックまたはoverride）を設ける
- 全リクエストは呼び出し前に RateLimiter の許可を取る

### RateLimiter

- トークンバケット方式。プラットフォームごとに `capacity = rateLimitPerMinute`、毎分補充
- 状態はオプションに保存し、`$wpdb` の原子的UPDATEで競合回避（Action Schedulerの並列実行対策）
- 枯渇時は `wait()` でスリープ（Action Scheduler内なので許容）。長時間枯渇はジョブを `paused` にして次のスケジュールへ

### Logger

- `cbjp_logs` テーブルへの書き込み + `WC_Logger` へのミラー（source: `cart-bridge-jp`）
- context には エンティティ種別・remote_id・local_id のみ。氏名・メール・住所・トークンの記録を**コードレビュー観点として禁止**

## 5. ジョブ実行（Sync層）設計

- `JobManager::startRun( type, platform, entities[] )` → run_id 発行、per-entity ジョブ作成、先頭を Action Scheduler にエンキュー
- 1回のASアクション = 1ページ処理（fetch → 変換 → Woo書き込み → mappings upsert → cursor更新）。処理後に自分を再エンキュー（`as_enqueue_async_action`）。終端で次エンティティのジョブを起動
- ページサイズ初期値50（アダプタが上書き可）。1アクションはPHPのmax_execution_time内に収まる粒度を保つ
- **dry-run**: 同一パイプラインで Woo書き込みだけを `DryRunReporter` に差し替え。件数・警告（未マッピング決済方法、SKU重複等）を totals_json に集計し、UIでプレビュー表示
- 冪等性: mappings の UNIQUE キーで upsert。checksum 一致ならスキップ（totals.skipped++。内訳として totals.unchanged++。issue #55）
- 同時実行: 同一 platform で進行中（pending/running/paused）のジョブ、またはページを処理中の Action Scheduler アクションがある場合は新規開始を拒否（レート制限保護。判定とロックは下の「同時実行のロックと条件付きの状態遷移」）。
  `retry()`（失敗ジョブの再開）も同様に、対象ジョブとは異なる run が同一 platform で進行中なら拒否する
  （issue #54）。ただし判定は `run_id` を除外して行い、対象ジョブと同一 run 内でまだ未処理な
  兄弟ジョブ（`start_run()` は run 開始時に全エンティティのジョブを先に `pending` で作るため、
  1件が `failed` になっても他は `pending` のまま残りうる）を「進行中の別 run」と誤検知しない。
  拒否の 409 `cbjp_run_in_progress` は進行中の run（`active_runs`）を返し、管理画面はそれを表示・キャンセルできる
  （R3-0i・issue #70。§6「進行中 run の発見」）。判定から状態変更までは下の「同時実行のロック」で囲む（R3-0i・issue #57）

### 同時実行のロックと条件付きの状態遷移（R3-0i・issue #57）

**問題**: 同時実行の判定（`has_active_job_for_platform()`）は SELECT で、呼び出し元が別の SQL で状態を変える（check-then-act）。ミリ秒単位で同時に届いた要求同士
（同じ失敗ジョブへの二重 Retry、`retry(A)` と `start_run(B)`、`start_run` 同士、`start_run` とサンプルクリーンアップ等のツール）は、互いの変更前の状態を見て両方とも判定を
通る（同一 ASP への重複書込み・重複作成）。また `cancel_run()` で `cancelled` にしたジョブを、Action Scheduler（AS）で処理中の `process_job()` が後から
`completed`/`paused`/`failed`/`running` で無条件に上書きし、キャンセルした run が復活していた（`f1-6-import-ui/R1-X1`）。

**判定**（`JobRepository::is_platform_busy( $platform, ?$exclude_run_id )`）: 進行中（pending/running/paused）のジョブ（除外 run つき）**または**、そのプラットフォームのジョブの
ページを処理中（`in-progress`）の AS アクション（`has_in_flight_job_for_platform()`。hook `cbjp_process_job`・group `cart-bridge-jp`、ジョブの状態は問わない）。
キャンセルしたジョブも処理中のページは最後まで書く（`process_job()` は割り込めない）ため、`cancelled` になった瞬間に判定を素通りすると、書き終わるまでの間に新しい run・
ツールが重なる（2026-10-03 決定で判定に含めた）。処理中のアクションの判定には run の除外を適用しない。
異常終了したアクションの `in-progress` は、AS のキューランナー（WP-Cron・管理画面の非同期リクエスト・WP-CLI）が次に動いたときに、既定 5 分
（`10 × action_scheduler_queue_runner_time_limit`。`action_scheduler_failure_period` で変わり、負の値なら無効）を超えたものから失敗扱いになって判定から外れる。
したがって、キャンセルの後にワーカーが強制終了されると、`active_runs` が空のまま「少し待って再試行」の 409 が少なくとも 5 分続く（キャンセルでは解けない）。
逆に 1 ページの処理がその時間を超えると、書いている途中で AS が失敗扱いにして判定から外れる（ページはその時間に収まる粒度の前提。§5 冒頭）。
孤立したジョブの回復（R3-9）はハートビートで判定するので、この前提に依らない（下の「孤立したジョブの回復」）。

**ロック**（`Support\PlatformLock`）: core の `WP_Upgrader::create_lock()` と同じ「options への一意な `INSERT IGNORE`」（`GET_LOCK()` は Galera・一部の DB プロキシで
期待どおり動かないため不採用。2026-09-26 決定）。option 名 `cbjp_platform_lock_` . md5( platform )（アダプタのキーは外部コードが決めるため長さを保証できない）、
値 `"{期限の UNIX 時刻}|{UUID}"`、autoload `no`。core との違い:
- 取得時の値そのものをハンドルにし、解放は値の一致で消す（期限切れで他者が取り直したロックを、遅れて終わった元の保持者が消さない）。
- 期限切れの回収は値を比べて上書きする CAS（`TokenStore::acquire_refresh_lock()` と同じ。core の無条件 delete は同時に回収した 2 者が両方取得しうる）。
  読めない値・期限が「最長 TTL＋時計のずれの余裕（300 秒）」より先の値（壊れた値・時計の巻き戻り）も回収する（保持中とみなすと誰にも解放されずプラットフォームを塞ぐ）。
  余裕が無いと、判定する側の `time()` が保持する側より遅れたとき（秒境界をまたぐ・Web ノード間の時計のずれ）に、取得したばかりの `TTL_LONG` のロックを壊れた値とみなして奪う（R1-1）。
- 値は object cache を通さずに読む。`wpdb::get_var()` は空文字列を null に変えて「行が無い」と区別できないため `get_row()` で読む。
- 期限は区間ごと: run の開始・Retry・エクスポート設定の保存は `TTL_SHORT`（60 秒）、ツールの 1 バッチ・push intent の解除は `TTL_LONG`（3,600 秒＝core の upgrader の既定と同じ）。
  期限は区間が最も長引く場合から決めた（PR #96 G1-1・G2-1）: HTTP 1 本は最悪約 540 秒（`HttpClient` の試行 4 回 × [レート制限の待ち 60 秒＋タイムアウト 30 秒]＋`Retry-After` の待ち 60 秒 × 3）、
  照会 1 件で HTTP は最大 3 本（ColorMe の受注は `sales/{id}` に加え、変換器の初回に `payments.json`・`deliveries.json`。商品は初回に `shop.json` を足して 2 本、顧客は 1 本）。照会回数の上限（20 件）だけでは
  県コード修復の 1 バッチが期限を超え、書込みの途中で別の要求にロックを回収されうるため、県コード修復は 120 秒を過ぎたら新しい行に取りかからず cursor を返す
  （`PrefStateRepair::TIME_BUDGET_SECONDS`。再開は既存の cursor で冪等）。1 バッチは最長 120＋1,620 秒、push intent の解除は照会 1 件（最長 1,620 秒）、クリーンアップ・再構築は ASP を呼ばない。
  この見積もりの前提（`HttpClient`・`RateLimiter` の上限）は `PlatformLockTest` が固定する（上限を変えると落ちる）。照会の遅い外部アダプタは見積もりの外。
  プロセスが強制終了されて残った `TTL_LONG` のロックは、最長 1 時間そのプラットフォームの開始・ツールを塞ぐ（409・待って再試行の文言）。保持中のリクエストが致命的エラー・実行時間切れ・接続断で終わった場合も shutdown（`release_all()`）で解放する（`finally` はこれらで走らない）。
  期限はプロセスが強制終了されたときの安全網。再入はできない（同じリクエストで入れ子に取ると内側が取得に失敗する）。

ロックで囲むのは「判定 → 状態変更」の区間だけで、run 全体は囲まない（2026-09-26 決定）: `JobManager::start_run()`（判定〜ジョブ作成〜先頭の開始〜エンキュー）、
`retry()`（判定〜`failed→pending`〜エンキュー）、REST の `run_sample_cleanup`・`rebuild_mappings`・`repair_states`（Scan を含む。ASP を呼ぶため）・`save_export_options`・
`resolve_push_intent`（判定〜そのバッチの処理。`RestController::run_exclusively()`）。ロックを取れなければ 409 `cbjp_run_in_progress`（下記）。
接続の解除（`delete_connection`。`TTL_SHORT`）も同じく囲む（R3-0p、backlog `r3-0i-platform-lock/plan-X1` の B 案。2026-10-04 決定）。run の実行中に
トークンと client_id/secret を消すと、export は送信の失敗を 1 件ずつ skipped にして run が completed になり（何も送っていないのに「完了」）、import は次のリクエストで
処理するページの取得から失敗して後続のジョブが pending のまま残り、別のショップで認可し直すと、止まっていない run（paused 等）や Retry した run の続きがそのショップに対して走る
（cursor・`cbjp_mappings` はショップを区別しない。Action Scheduler が 1 リクエストで続けて処理するページは、メモリ上のトークンで削除の後も進む）。
Connections タブには run の進捗もキャンセルも無いため、一覧に run があるときの 409 の文言を「先にキャンセルする」案内に替える（§6）。案内先は Tools タブを先に挙げる:
Import/Export タブは接続済みのプラットフォームしか並べないが、Tools タブは未接続・要再接続でも run を並べてキャンセルできる（`ActiveRunNotice`）。要再接続（トークンを復号できない）では
資格情報の保存（`PUT /connections`）も認可 URL の取得も失敗し、切断が唯一の復旧手段なので、案内が辿れることが要る（R1-1）。
残る制限: (1) 再接続側（OAuth のコールバック・コードの貼り付け・資格情報の保存）は囲まない（C 案。コールバックはリダイレクトで、Connections タブへエラーを返す経路が要る）。
(2) run の開始時の接続先ショップと、ページごとの接続先が同じかは確かめない（D 案）。どちらも backlog `r3-0p-guard-disconnect/plan-X1-rest`。
(3) 強制終了で残ったロック（最長 1 時間）・処理中のアクション（5 分以上）の間は切断も 409 になる。トークンの漏洩などで今すぐ止めたいときは ASP 側でアプリの認可を
取り消す（プラグインの切断は ColorMe 側のトークンを取り消さない）。
`cancel_run` はロックを取らない（ツールのバッチの実行中でも止められるように。キャンセルは進行中を減らすだけ）。キャンセル済み run の失敗ジョブへの Retry は従来どおり許す
（利用者の操作として後勝ち）。クリーンアップのプレビュー（`run_in_progress`）は `is_platform_busy()` で判定するが、読むだけなのでロックは取らない。

**条件付きの状態遷移**: 状態は `JobRepository::transition( $id, $from, $to )`（今の状態が `$from` のどれかのときだけ 1 行を更新し、その成否を返す。`$to ∈ $from` は拒否:
`MYSQL_CLIENT_FLAGS` で CLIENT_FOUND_ROWS が立つと「一致」と「変更」の行数が食い違うため）で変える。`mark_failed()` は未終了のときだけ、`cancel_run()` は未終了のジョブを 1 文で。
- `start_run()` の先頭 `pending→running` が失敗したら（作成直後に一覧から見つけてキャンセルされた）エンキューせず、run の残りもキャンセルする（キャンセルがジョブの作成の途中に届くと、
  その後に作ったジョブが pending のまま残って進まない run がプラットフォームを塞ぐ。R1-2）。
- `retry()` の `failed→pending` に負けたら（同じジョブへの Retry がほぼ同時に 2 回）false を返しエンキューしない。
- `process_job()` 冒頭の `pending/paused→running`、レート制限の `running→paused`（成功したときだけ遅延エンキュー）、`complete_job_and_advance()` の `running→completed`
  （失敗＝キャンセル済みなら次へ進まない）と次のジョブの `pending→running`（既に running/paused なら二重にエンキューしない）。
- `update_progress()`（cursor・totals）は無条件のまま: キャンセルされたジョブにも、そのページで実際に書いた件数を残す。続きのページのエンキューも変えない（次のアクションは冒頭の
  終了判定で何もしない）。
- 無条件の `update_status()` はテストで任意の状態を作るためだけに残す。

**残る制限**: 同じジョブのアクションが重複した場合（AS の管理画面からの手動実行等）、`running` のジョブは冒頭の遷移で弾けず 2 本が同じページを処理しうる（重複の元だった二重 Retry・
次ジョブの二重起動は上の遷移で塞いだので、cursor の CAS は入れていない）。失敗にされた後もページを書き終えたプロセスが積んだアクションは、Retry が積む前に取り消す（R3-9。下の「孤立したジョブの回復」）。Mappings の PUT はサーバーで拒否しない（§6「進行中 run の発見」の残る制限のとおり）。
`DELETE /connections/{platform}` は R3-0p で囲んだ（上記）。再接続側は run 中も拒否しない（backlog `r3-0p-guard-disconnect/plan-X1-rest`）。

**実機確認（2026-10-03、wp-env・mock アダプタ `mockv`）**: `wp eval-file` を 2 プロセス同時に走らせた。`query` フィルターで `start_run()` を最初のジョブの INSERT 直前に 8 秒止め
（ロックを保持したまま）、その間にもう一方のプロセスで `start_run()` が `PlatformBusyException`、`POST /runs`・`POST /tools/sample-cleanup` が 409（一覧は空・待って再試行の文言）になり、
run は 1 本だけ作られ、終わった後にロックの行は残らなかった。続けて、そのジョブのアクションを in-progress にしてページの処理中（dry-run の行の INSERT 直前）に 8 秒止め、その間に
`POST /runs/{run}/cancel`（200）→ `POST /runs`・`POST /tools/rebuild-mappings` が 409。処理後もジョブは `cancelled` のまま（以前は `completed` で上書きされた）、アクションの完了後は
`POST /runs` が 200。期限内のロックの行では 409、期限切れの行は回収されて 200（行は解放で消える）。撤去済み。

### 孤立したジョブの回復（R3-9・issue #121）

**問題**: プラグインの停止中も Action Scheduler（AS）は動き、期限の来た `cbjp_process_job` をコールバックの無いまま失敗にする（`ActionScheduler_Action::execute()` が `has_action()` を見る）。
PHP の致命的エラー（AS 4.x の `ActionScheduler_FatalErrorMonitor` が shutdown で失敗にする）・プロセスの強制終了（AS のキューの掃除が in-progress を 5 分で失敗扱いにする）でも、
ページを処理していたアクションが失われる。ジョブは `running`（`paused`・Retry した `pending`）のまま残り、同時実行の判定がそのプラットフォームの開始・Retry・ツール・切断を
409 で止め続けた（Tools タブのキャンセルだけが回復の手段で、画面上は「実行中」のまま進まない）。R3-5a の独立レビューで判明（backlog `r3-5a-uninstall-option-ui/R1-X1`）。

**方針**（2026-10-13 計画承認）: 生きたアクションを失った進行中の run を、理由のコード付きの `failed` にする。通常の例外の失敗と同じ形（run の最初の未終了のジョブだけを失敗にし、
兄弟は pending のまま）なので、既存の Retry（保存済みの cursor から続ける）・キャンセル・`ActiveRunNotice`（「ジョブが失敗して止まった」）がそのまま使える。
自動では再開しない（致命的エラーが同じページで繰り返すとループになる）。

**孤立の判定**（`Sync\OrphanedRunRecovery::recover( $platform )`）: 進行中の run のうち、次をすべて満たすもの。
1. 失敗したジョブを持たない（持つ run は既に「止まった。Retry かキャンセル」の状態）。
2. run の**どのジョブにも** AS の生きたアクション（pending・in-progress）が無い。`complete_job_and_advance()` は前のジョブのアクションが in-progress のまま次のジョブを
   始めるので、ジョブ単位ではなく run 単位で見る。
3. ジョブの最新の `updated_at` が猶予（`GRACE_SECONDS` = 900 秒）より古い。

書換えは `JobRepository::mark_failed_if_idle()` で、次を書換えの 1 文の条件で確かめる CAS（同じテーブルを自己結合する複数テーブルの UPDATE）:
対象が未終了で `updated_at <= cutoff`（判定の後に入ったハートビート・Retry に負ける）、同じ run に失敗したジョブが無く、対象より前に未終了のジョブも無い。
run 単位の条件が要るのは、ロックの外の回復（`GET /runs`。2 つのブラウザ）が同じ run を同時に読むと、先に書いた側の後で、もう一方が `find_next_incomplete_for_run()`
（失敗を飛ばす）で次のジョブを選び、それも失敗にしうるため（実体の順序が崩れ、Retry した側が再びアクションを失うと、失敗したジョブを持つ run として二度と回復しない。R1-1）。
error は `{ code: 'action_lost', message: <英語の固定文> }`。古い run が無ければ AS を照会しない（一覧は数秒ごとに照会される）。
生きたアクションの照会（`JobRepository::live_action_job_ids()`）は pending と in-progress を 1 回で読む（2 回に分けると、その間に移ったアクションを両方で取りこぼす）。
確かめられないときは null を返して何もしない（フェイルクローズ）: AS の初期化前（`as_get_scheduled_actions()` は黙って空を返す）・照会の例外・DB エラー
（DBStore は `get_col()` の失敗でも空を返すので `$wpdb->last_error` で見る）・取得できないアクション（`ActionScheduler_NullAction`）・hook/group の違い・`job_id` が正の int でない。
同時実行の判定（`has_in_flight_job_for_platform()`）は読めないアクションを飛ばすフェイルオープンのまま。

**ハートビート**（`Sync\JobHeartbeat`）: AS は in-progress のアクションを 5 分（`action_scheduler_failure_period`）で失敗扱いにし、続きのページは状態を遷移しないので、
何もしなければ長いページ（50 件の画像の取込み・多数のバリエーションの保存）を処理の途中で孤立と誤認し、利用者の Retry で古いページと新しいアクションが同じ cursor を
処理する（計画時の独立レビューの High）。`process_job()` は次の 3 か所で `JobRepository::touch()`（`running` のときだけ `updated_at` を今にする）を打つ。書込みは 60 秒に 1 回まで。
- ページの開始時（間引かない）。
- アイテムごと（`Importer::run_page()`・`Exporter::run_page()` の末尾の省略可能な引数 `$heartbeat`。末尾への追加なので既存の呼び出しは変わらない）。
- HTTP の応答ごと（`http_api_debug` へのフックをそのページの間だけ足し、`finally` で外す。アイテムの中の長い待ち〔API の再試行・画像の取得〕も拾う）。

猶予 900 秒は、打つ間隔の最大（HTTP 1 本〔画像の `download_url` は既定 300 秒〕か 1 件の書込み）の約 3 倍。これで孤立の判定の正しさは、
「1 ページは AS の失敗扱いの時間に収まる」（§5 冒頭）という前提に依らなくなった（処理中のアクションの判定には残る）。

**呼び出す場所**: ロックの中の判定（`JobManager::start_run_locked()`・`retry()`・`RestController::run_exclusively()`）の前と、`GET /runs`（`list_runs()`。画面が 5〜30 秒ごとに照会する）。
`GET /runs` はロックを取らない（取ると開始・ツールと競合して 409 になりうる）。生きたアクションの無い区間（run の開始の遷移→エンキュー、Retry の `failed→pending`→エンキュー）は
どれもロックの中で `updated_at` が今になり、書換えは run 単位の条件つきの CAS なので、ロックの外から呼んでもその区間を誤認せず、同じ照会どうしも重ならない。
「読むだけの表示はロックを取らない」（上の「同時実行のロック」）の例外で、読むついでに CAS で書く。`GET /runs` は何も失敗にしなければ判定に読んだ一覧をそのまま返す
（`recover_and_list()`。一覧の照会を倍にしない。R1-L3）。古い run に pending のアクションがある間（AS が動いていない低トラフィックのサイト）は、照会のたびに AS を読む。

**致命的エラー**: `Core\Plugin::boot()` が `action_scheduler_unexpected_shutdown`（AS の `FatalErrorMonitor` が shutdown でアクションを失敗にした直後に発火）にフックする。
自分の hook・group のアクションで `job_id` が正の int なら、猶予を待たずにそのジョブを `{ code: 'fatal_error', message: <PHP のエラーの 1 行目。ABSPATH を外し 300 文字まで> }` で
失敗にする（`OrphanedRunRecovery::fail_after_fatal_error()`。shutdown の中なので例外を外へ出さない。サーバーのディレクトリ〔`WP_CONTENT_DIR` は `wp-content/` に、`ABSPATH`・その親は空に〕を
外す。R1-L2）。メモリ・実行時間の上限が原因だと分かる（Retry しても同じページで繰り返せば、ホストの設定の問題）。
**ただし WP-CLI でキューを処理したとき（`wp action-scheduler run`・システム cron）はこのフックは走らない**（実測）: WordPress の致命的エラーハンドラー
（`wp-settings.php` で `shutdown` アクションの登録より先に `register_shutdown_function()` される）は、エラー画面を `'exit' => false` の `wp_die()` で出す。
Web のリクエスト（WP-Cron・非同期のキューランナー）では終了しないので、後ろの `shutdown` アクションから AS の `FatalErrorMonitor` とこのフックまで届く（Web のリクエストの中で
キューを動かして実測。R1-L1）。WP-CLI の `wp_die` のハンドラーは `exit` を無視して `WP_CLI::error()` で終了するので、`shutdown` アクションが発火しない。
その場合アクションは in-progress のまま残り、AS が 5 分で失敗扱いにした後、上の判定が最後の活動から猶予の後に `action_lost` で拾う（画面の説明に「処理の途中で PHP が止まった場合」を含めた）。
強制終了（shutdown が走らない）も上の判定が猶予の後に拾う。

**Retry の取消し**: `retry()` は `failed→pending` の遷移に勝った後、そのジョブの pending のアクションを取り消してから積む（`as_unschedule_all_actions( hook, [ 'job_id' ], group )`）。
失敗にされた後もページを書き終えたプロセスは続きのページを積むので、残したままだと 2 本の連鎖が同じジョブを進める。失敗したジョブのアクションは冒頭の終了判定で
何もしないので、取り消して失うものは無い。遷移に負けた側は取り消さない（勝った側が積んだアクションを消さないため）。in-progress は取り消さない（その間は `is_platform_busy()` が止める）。

**画面**: `RunProgress` は失敗したジョブの理由を `src/job-error.ts` の `jobErrorMessage()` で出す。`action_lost`・`fatal_error` は訳した説明にし、`fatal_error` には PHP のエラーを添える。
ほかのコードは従来どおり message を出し、読めない値は汎用の文にする。

**採らなかったもの**:
- 停止時のフック（`register_deactivation_hook`）: 別のプロセスで処理中のページを安全に扱えず、「停止中に AS が動かなかった → 再有効化で続きから」の場合を失敗に変えてしまう。
- 再有効化のときの即時の回復（猶予 0）: 停止の間に 5 分を超えて処理中だったページを誤って回復しうる。更新時の再有効化（silent）・ネットワーク有効化では有効化のフックが発火しない。
- 自動の再開: 致命的エラーが同じページで繰り返すとループになる。

**残る制限**:
- 停止・強制終了から回復までは、最後の活動から 15 分＋一覧の照会の間隔かかる（その間も Tools タブなどからキャンセルできる）。
- 猶予を超えてハートビートが止まったまま生きているページ（HTTP の応答もアイテムの区切りも 15 分来ない）は、誤って回復しうる（理論上）。
- run の最後の未終了のジョブを回復すると、その run は進行中の一覧から消える。run_id を控えていないブラウザには失敗が見えないが、新しい run は始められる
  （通常の例外で最後のジョブが失敗した run と同じ）。
- 古い（孤立した）run をキャンセルした瞬間に、別のタブの `GET /runs` の回復が同じ run に重なると、ロックの順の違い（回復の UPDATE は対象の行から run の索引へ、`cancel_run()` は
  run の索引から行へ）で InnoDB のデッドロックになりうる（理論上・数マイクロ秒の窓。R2-3）。InnoDB が片方を戻し、回復が戻されれば何もしないだけ、キャンセルが戻されれば
  REST は従来どおり `cancelled: true` を返すが run は残る（もう一度キャンセルすれば止まる）。
- 致命的エラーの理由（PHP のエラー文）が残るのは、上のフックが走ったときだけ。WP-CLI でキューを処理するサイトでは `action_lost` になり、原因は PHP のエラーログと Action Scheduler のログで確かめる。

**実機確認（2026-10-13、wp-env の dev サイト・mock アダプタ `mockv`）**:
- 停止: 2 種類の dry-run を始める → `wp plugin deactivate` → `wp action-scheduler run`（「no callbacks are registered」でアクションが failed）→ `wp plugin activate` で、ジョブが `running`・
  兄弟が `pending` のまま残ることを再現した。猶予の内は `GET /runs` が進行中のまま返し、新しい run は 409（従来どおり）。`updated_at` を猶予より前へ戻すと、`GET /runs` が
  先頭のジョブを `action_lost` の失敗にして `has_failed_job: true` で返し、兄弟は `pending` のまま。`POST /jobs/{id}/retry` → キューの実行で両方のジョブが完了し、新しい run を始められた。
- 致命的エラー（mu-plugin でジョブのページの中でメモリの上限を超えさせた）: `wp action-scheduler run` では WordPress のエラー画面が出てアクションが in-progress のまま残った（上の「ただし」）。
  アクションの開始時刻を 10 分前へ戻して AS の失敗扱い（`mark_failures()`）を通し、ジョブの `updated_at` を猶予より前へ戻すと、`GET /runs` が `action_lost` の失敗にした。
  `wp --exec="define( 'WP_DISABLE_FATAL_ERROR_HANDLER', true );" action-scheduler run` と、Web のリクエストの中で `ActionScheduler_QueueRunner::run()` を動かしたとき（一時の mu-plugin。
  dev サイトの WP-Cron は止まっていて `wp-cron.php` では測れなかった）は、フックがその場でジョブを `fatal_error`（「Allowed memory size of … exhausted …」）の失敗にした。
  mu-plugin を外して Retry すると完了した。
- 管理画面の目視（マージ後の同日。Import タブで `mockv` の dry-run を始め、キューを止める一時の mu-plugin で先頭のジョブを Running のまま止めた）:
  ジョブのアクションを失敗にして `updated_at` を猶予より前へ戻すと、画面が照会する `GET /runs` が 10 秒ほどで回復し、そのジョブの進捗に `action_lost` の説明と Retry が出た。
  Retry で Pending に戻り、新しいアクションが 1 本だけ積まれた。そのアクションを失敗にして `action_scheduler_unexpected_shutdown` を発火すると、`fatal_error` の説明の後に
  「PHP error: Allowed memory size of … exhausted …」が続いて出た。コンソールのエラーは 0 件。日本語の訳は画面では見ていない（管理者の言語が英語）。
- 検証の run・ジョブ・オプション・mu-plugin は撤去済み（実装時の確認で残っていたログ 5 件・終了済みのアクション 10 件も、画面の確認の後に消した）。

### 受注インポートの詳細（D10）

1. 明細のSKU（無ければ remote product id → mappings）でWoo商品を解決
2. 解決できた明細: 商品リンク付き line item（ただし価格・商品名は**注文時の値**を使用）
3. 解決できない明細: 商品リンクなしのカスタム line item（注文時商品名・単価・数量）+ メタ `_cbjp_remote_product_id`。
   警告は、mappings に無い（未取込み・ASP側で削除済み）か mapping 先の商品が Woo 側で完全に削除済みなら `order_line_product_unresolved`、
   実在する variable 商品でオプション値から variation を1件に特定できないなら `order_line_variation_unmatched`（ゴミ箱の商品は `wc_get_product()` が
   返すので「実在する」側に入る）
   （R3-0n。実店舗では受注後に商品のオプションの軸が増えていた）
4. 合計・送料・手数料・割引はASP側の値をそのまま設定（Wooに再計算させない）
5. 注文メタ: `_cbjp_platform`, `_cbjp_remote_order_number`, 未マッピングの決済/配送は `_cbjp_original_payment_method` 等に元名称を保存
6. ステータスマッピングは 01/02 の表に従う。受注メール・在庫減算・ポイント付与等の副作用は全て抑止（新規は最終ステータスで1回だけ保存して状態変化フックを発火させない〈小節「受注の新規作成と状態変化フック」〉、メールは `SideEffectGuard` で止める）

**数量0の明細（R3-0n、2026-09-30 決定）**: ColorMe はキャンセルした受注の全明細と、一部を外した明細を `product_num=0`・`subtotal_price=0` にする
（単価は残る）。解決できた明細・できない明細のどちらでも、Woo 層（`Woo\Writer\OrderItemBuilder`）が受け取る数量と明細合計が数値として厳密に0なら、
数量0・金額0のまま警告なしで残す（以前は数量1に倒して `order_line_quantity_invalid` と、その副作用の `order_line_tax_inconsistent` が付いていた）。
欠損・負数・小数・「数量0だが金額あり」は従来どおり数量1＋`order_line_quantity_invalid`。文字列の0は float へ変換せず書式で判定する
（`'1e-400'` のようにアンダーフローで0になる値・指数表記・空白付きは受けない）。この判定を変換層で崩さないよう、ColorMe の変換層は
`subtotal_price` の欠損・非数値・非整数を `'0'` に丸めず null のまま運び（`Cast::exact_money_or_null()`。Woo 層が単価×数量で補う。
`money_or_null()` は小数を切り捨てるので使わない）、整数でない `product_num` は欠損と同じく受注ごと弾く（`Cast::to_exact_int_or_null()`。PR #90 G1/G2）。swagger が integer とするこの2フィールドは
float も受けない（JSON の `1e-400` は `json_decode()` の時点で `float(0)` にアンダーフローし、0と見分けられないため。G3）。エクスポート方向（`Woo\Reader\OrderReader`）は変えず、数量0の明細は引き続き
`order_line_quantity_invalid`（blocking）で止める。取り込んだ受注は元々 `order_update_not_supported` で送られないので送信内容は変わらないが、
エクスポートの dry-run では、従来 `updated`（移行できる件数）に数えていた該当受注が `skipped`（警告付き）になる

### 税の扱い

カラーミー・MakeShop・BASEとも価格は税込（BASEは `item_tax_type` で軽減税率商品を判別可能。extrasに保存）。インポート開始前に Woo の
`woocommerce_prices_include_tax` が `no` の場合は dry-run 警告に含める（自動変更はしない）。
軽減税率の税区分は Woo のスラッグではなく JP の税率（8%）で見分ける（D26。§10.2「税区分の見分け方とエクスポートの止め方（D26、R3-1d/e）」）。

### 受注の新規作成と状態変化フック（issue #91）

インポートで**新しく作る受注は、最初から最終ステータスで 1 回だけ保存**し、WooCommerce の状態変化（`woocommerce_order_status_*`・
`woocommerce_order_status_changed`）を発火させない。移行する過去の受注で、店舗の自動処理（請求書の PDF・メール、決済の売上確定、外部連携）が
動かないようにするため（D10 #6「副作用は全て抑止」の実装の一部）。

- 方法: `new WC_Order()` を組み立て、`set_status()` の間だけ `woocommerce_default_order_status` を最終ステータスにする（新しい受注の
  「変化前」のステータスはこのフィルターの値で決まるため、変化前＝変化後になり状態変化が記録されない。wp-env で実測）。保存で発火するのは
  保存の前後（`woocommerce_before/after_order_object_save`）・`woocommerce_new_order`・明細の作成（`woocommerce_new_order_item`）で、
  WooCommerce の受注件数キャッシュは最終ステータスに加算される。他プラグインの `woocommerce_new_order` の処理は最初から最終ステータスの受注を受け取る
  （以前は支払い待ちで受け取り、その後の状態変化で完了時処理が動いていた。抑止ではなく経路が移るだけ）。
- `wc_create_order()` は使わない（支払い待ちで先に作るため状態変化になる。顧客 IP・ユーザーエージェントにインポート実行環境の値も残す）。
  D10 #6 の「`wc_create_order` 後に直接プロパティ設定」はこれで置き換えた。
- 作成後の後処理（`OrderWriter::after_creating()`）: (1) Analytics の取込み予約（`woocommerce_schedule_import`）。即時取込みモード
  （`woocommerce_analytics_scheduled_import` が `yes` でない。WooCommerce 10.5 より前から使っている店舗の既定）では `woocommerce_update_order` か
  このフックでしか予約されず、1 回だけの保存（作成）では売上レポートから抜けるため（独立レビュー R1-S1）。(2) WooCommerce 本体の完了時処理のうち、
  `apply_status()` のフラグと `SideEffectGuard` で no-op にならない `wc_paying_customer()`（顧客の購入実績）を新規の completed で呼ぶ。後処理の失敗は
  受注を消さず WooCommerce のログ（source `cart-bridge-jp`）に残す（消すと mapping が書かれず次回に重複作成される）。mapping と checksum は保存されるので、
  失敗した後処理は再試行されず、結果レポートも普通の作成に見える（Analytics は WooCommerce の「Import historical data」で取り戻せる）。
- 状態変化を起こさないことで、本体の次の処理も新規作成では動かなくなる（D10 #6 の意図どおり）: 保留中（on-hold）の受注の売上件数の加算
  （`wc_update_total_sales_counts`。以前は on-hold への状態変化で加算されていた）、返金済み（refunded）へのマッピングでの全額返金レコードの作成
  （`wc_order_fully_refunded`。ステータスは refunded だが返金行が無いので、Analytics は売上として数える。backlog `fix-91/refunded-without-refund`）、
  フルフィルメントの自動作成、顧客の最終アクティブ日時の更新。
- 新規作成では、追加した明細がすべて保存されたか（ID が付いたか）を確かめる。作成の途中（行の作成→`woocommerce_new_order`→明細の保存）で
  他プラグインが `Exception` を投げると、`save()` は握りつぶして ID を返すが明細は保存されていないため（PR #92 G2。以前は 2 回目の保存が保存していた）。
  欠けていれば件数キャッシュを捨ててもう 1 回だけ保存し（更新なので `woocommerce_new_order` も状態変化も起きない）、それでも欠ければ例外にして下の後始末へ進む。
- 保存の途中で `Error` が出たら、作られた行を削除して再送出する（Importer は mapping を書かず次回やり直す）。`WC_Abstract_Order::save()` は
  `Exception` を握りつぶしてログに残すので、外へ出るのは `Error` などだけ。行ができる前に握りつぶされて ID が 0 なら、例外ではなく
  `ORDER_CREATE_FAILED` で見送る（mapping は書かれず次回に再試行。本番の実行では項目ごとの警告を保存しないため、どの受注かは
  WooCommerce のログの日時から追う。例外のときの `cbjp_logs` の「Writer threw」は remote_id 付き）。削除の後は WooCommerce の受注件数キャッシュを捨てて DB から数え直させる（公開クラスの `OrderCountCache::flush()`）。
  最終ステータスで消すので通常はずれないが、行ができた後、件数キャッシュの加算〈`woocommerce_new_order` の優先度 10〉より前で `Error` が
  出ると、加算されないまま減算だけが走って 1 件少なくなるため（PR #92 G1。永続キャッシュのある本番では残り続ける）。
- **既存受注の更新でステータスが変わる場合は対象外**（従来どおり状態変化として保存され、他プラグインのフックも動く。メールは `SideEffectGuard` で止まる）。
  WooCommerce の CRUD には既存受注の状態変化を記録せずに保存する手段が無く、他プラグインのコールバックを一時的に外す案は Jetpack などの正当な連携も止めて
  壊れやすいため見送った（ユーザー判断 2026-10-01。backlog `fix-91/update-status-hooks`）。

## 6. 管理画面・REST API 設計

### REST ルート（namespace: `cbjp/v1`、permission: 特記なき限り `manage_woocommerce` + nonce）

| Method | Route | 用途 |
|---|---|---|
| GET | `/connections` | 全プラットフォームの接続状態一覧。各接続に、取り込める・エクスポートできる実体の種類 `entities: { import: [{key,label,mapping_notice}], export: [{key,label,beta,description}] }`（R3-6b1。`POST /runs` と同じ判定。`mapping_notice`・`description` は R3-6b2。§10.0「実体の種類の拡張点」「R3-6b2 の実装」） |
| PUT | `/connections/{platform}` | 接続設定保存（makeshop: endpoint+token / colorme・base: client_id+secret） |
| DELETE | `/connections/{platform}` | 接続解除（トークン・client_id/secret の削除）。run・ツールの実行中は 409（R3-0p。下記） |
| POST | `/connections/{platform}/test` | 接続テスト（ショップ名を返す） |
| GET | `/connections/{platform}/authorize-url` | OAuth認可URL取得（OAuth型プラットフォーム: colorme / base）。`?mode=oob` でコード手動貼り付けフォールバック用URLを取得 |
| POST | `/connections/{platform}/exchange-code` | OAuthコード手動貼り付けフォールバック（`{code}`。認証済み管理画面からの呼び出しのため通常のnonce+capability保護のみ。F1-2で追加） |
| GET | `/connect/{platform}/callback` | OAuthコールバック（ASP側に登録する公開URL。**permission例外**: `__return_true` + state検証必須。詳細は下記） |
| POST | `/runs` | 移行実行の開始 `{type, platform, entities[], acknowledge_production_write?}`（`type=export`は`acknowledge_production_write=true`必須。D17/§10.2「E2-4」） |
| GET | `/runs?platform=&status=active` | プラットフォームで進行中の run の一覧（`{ platform, runs }`。run_id を控えていない run の発見。R3-0i・issue #70。下の「進行中 run の発見」） |
| GET | `/runs/{run_id}` | 進捗（per-entityジョブのstatus/totals。UIが2秒間隔でポーリング） |
| POST | `/runs/{run_id}/cancel` | キャンセル |
| GET | `/runs/{run_id}/verification` | 移行後検証レポート（件数・受注合計の ASP/Woo 突合。`type=import` の run のみ。D17/§10.4）。実在の確認・金額は実体の種類が持つ（確かめられない種類は `existing`/`missing` が null。R3-6b1） |
| GET | `/runs/{run_id}/report?entity=&only_warnings=` | dry-run の CSV（F1-6）。`entity` は登録された実体の種類のキー（ルートを登録した時点のレジストリ。知らない値は 400） |
| POST | `/jobs/{id}/retry` | 失敗ジョブの再実行 |
| GET | `/logs?job_id=&level=&page=` | ログ閲覧 |
| GET/PUT | `/settings/mappings/{platform}` | カテゴリ/決済/配送/注文ステータスのマッピング設定（`category_map`/`payment_map`/`shipping_map`/`status_map`）。GETは選択肢UI用の `asp_candidates`/`woo_candidates`（D19）も同梱する。キーは登録されたマッピングの種類（`Entities\MappingKind`）から決まり、GET は `kinds: [{key,map_key,entity,source_side,applies,import_notice,label,description,source_heading,target_heading,unmapped_label,no_targets_help}]` も返す（文言は R3-6b2。画面が節を組み立てる）。PUT は登録の無いキーの保存済みの値を消さない（R3-6b1） |
| GET/PUT | `/settings/uninstall` | アンインストール時にプラグインのデータを消すか（R3-5a。サイト全体で 1 つ。`{ delete_data: bool, can_change: bool }`）。PUT の本文 `{ delete_data }` は `is_bool()` で検証（型違い・欠損は 400 で値を変えない）。**PUT だけ `manage_woocommerce` に加えて `delete_plugins` を要求**（`can_change` はその判定。下の §7「アンインストール」） |
| ~~GET~~ | ~~`/limits?platform={platform}`~~ | **R3-6a で削除（D27）**。~~無料版上限・Pro解除状態（アップセル表示用。D15/§10.2）。`platform` 指定時は使用状況（mappings累積カウント）・残数も返す。`pro_url` は Pro 版の案内先（検証済みの http/https URL か `''`。§10.3「アップセル表示」）~~ |
| ~~GET~~ | ~~`/tools/sample-cleanup?platform=`~~ | **R3-6a で削除（D27）**。~~サンプルクリーンアップの削除件数プレビュー（D16/§10.3）~~ |
| ~~POST~~ | ~~`/tools/sample-cleanup`~~ | **R3-6a で削除（D27）**。~~無料版サンプルデータの一括削除（mappings記録に基づく。1バッチ分を処理し `has_more` を返す。D16/§10.3）~~ |
| POST | `/tools/rebuild-mappings` | 所有メタ（`_cbjp_platform` + remote_id）の走査による mappings 再構築（1バッチ分を処理し `cursor` を返す。D16/§10.3）。`skipped` は走査に失敗して飛ばした種類のキー（R3-6b2） |
| ~~GET / POST~~ | ~~`/tools/repair-states?platform=&cursor=`~~ | **R3-6a で削除（2026-10-09 決定。§10.0）**。以下は削除前の記録: 県コード修復（issue #46/§10.3）。GET=Scan（読取専用。補正が必要な件数を数える）、POST=Repair（`state` のみ補正）。1バッチ分を処理し `cursor` を返す。ASP への照会に失敗した場合は 503（レート制限。`Retry-After`）/409（未接続・認証切れ）/502 で、処理済みの `counts` と再開用 `cursor` をボディに含めて返す |

nonce（`X-WP-Nonce`）は管理画面Reactアプリからの呼び出しにのみ適用。`/connect/{platform}/callback` は
ASPからの外部リダイレクトで叩かれるためnonce・capabilityを課さず、代わりに `state` ワンタイムトークンで検証する。

同一プラットフォームで run が進行中のとき、`POST /runs`・`POST /jobs/{id}/retry`・`/tools/*` の実行（POST）と県コード修復の Scan（GET。クリーンアップの件数プレビューは 409 にせず `run_in_progress` を返す）・`PUT /settings/export-options/{platform}`・
`POST /push-intents/{platform}/{id}/resolve` は 409 `cbjp_run_in_progress` を返す。エラーの `data.active_runs` に `GET /runs` と同じ形の一覧を載せる
（retry は対象ジョブ自身の run を除く。判定と応答の間に run が終われば空配列）。キャンセルした run が処理中のページを書き終えていないとき・別の操作がプラットフォームの
ロックを持っているとき（§5「同時実行のロックと条件付きの状態遷移」）も同じコードで返す（UI が一覧の取り直しに同じ経路を使えるように）。一覧が空のときだけ、文言を
「Another operation is still in progress for this platform. Try again in a moment.」にする（一覧に run があるときは従来の「A run is already in progress…」）。
`DELETE /connections/{platform}` も同じ判定・ロックで 409 を返す（R3-0p。§5「同時実行のロックと条件付きの状態遷移」）。一覧に run があるときの文言だけを
「A run on this platform has not finished yet. Cancel it on the Tools tab (or the Import or Export tab) first, then try again.」にする（Connections タブはサーバーの文言を
そのまま表示し、run の進捗・キャンセルを持たないため。失敗して止まった run にも合う表現にし、未接続・要再接続でも run を並べる Tools タブを先に挙げる）。コードと `data.active_runs` は他のルートと同じ。

### 進行中 run の発見（R3-0i・issue #70）

**背景**: `POST /runs` はジョブを作って実行を始めてから run_id を返す。管理画面は run_id を localStorage（`cbjp_run_{type}_{platform}`）に控えて進捗を
ポーリングするが、応答がブラウザに届かない（リロード・通信断）・別のブラウザで始めた・localStorage が使えない、のいずれかでは run を見失う。
その間も同時実行ガードは開始・Retry・ツールを 409 で拒否し続けるため、利用者には「何も動いていないのに開始できない」状態になり、最初のジョブが失敗して
兄弟ジョブが `pending` のまま止まった run は無期限にプラットフォームを塞ぐ。

**REST**: `GET /runs?platform=&status=active`（`JobRepository::find_active_runs_for_platform()`）。`args` は GET のエンドポイントにだけ付ける
（route レベルの `args` は `register_rest_route()` が全エンドポイントへ合流させ、`args` を持たない `POST /runs` の既存の検証〔配列の `platform` を 404〕を 400 に変えてしまう）。
`platform` はツール系と同じ `$platform_arg`（`validate_callback` 併記）、`status` は `enum: ['active']`・既定 `active`（将来の絞り込みの余地）。
run ごとの値は全ジョブから集約する: `status` は未終了のジョブの running > paused > pending、`entities` は全ジョブ（失敗したものを含む。取り込む UI が前回の dry-run
件数を捨てる対象）、`has_failed_job`（止まった run を「実行中」と区別して表示する）、`created_at`（最小）/`updated_at`（最大）。一覧は古い順。
同時実行ガードは「1 プラットフォーム 1 run」を保つ前提だが、判定が原子的でない間（issue #57）は複数ありうるため一覧で返す。
照会のたびに、Action Scheduler のアクションを失った run を失敗にしてから返す（R3-9。ロックは取らず CAS で書く。§5「孤立したジョブの回復」）。

**UI**（`src/active-runs.ts`〔純粋関数〕・`src/hooks/useActiveRuns.ts`・`src/hooks/useRunAdoption.ts`・`src/components/ActiveRunNotice.tsx`）:
- 全タブ（Import / Export / Tools / Mappings）が platform ごとに一覧を照会する。一覧を書き換えるのは取得関数だけで、世代カウンタもその中で進める。409 の
  `active_runs` は `refresh( seed )` で同じ経路から反映する。seed は要求を出したときの**プラットフォーム選択の番号**（`selectionRef`。選択が変わるたびに増える）と組
  （`activeRunsSeed()`）で、今の番号と違えば捨てる（応答を待つ間に platform を切り替えたとき、別の選択の run を今の一覧として取り込まないため。platform 名で比べると
  A→B→A と戻った場合に古い応答を通してしまう。R1-2・G1-1・G1-3）。一覧は取得した platform と組で持ち、選択中の platform と違う一覧は返さない。
  一覧の版（`generation`）は platform を切り替えても戻らない単調増加（取り込み直しを一覧ごとに 1 回へ絞る判定が、別の platform の同じ番号で飛ばされないため。G1-2）。
  409 を返す操作（開始・Retry・ツール・画像アップロード設定・push intent の解除）はすべて seed を渡す。
- 照会は止めない: 追跡していない run がある間は 5 秒ごと（追跡中の run は `useRunPolling` が 2 秒ごとに見る）、無い間も 30 秒ごと（一覧が空になったら止めると、
  タブを開いた後に別のブラウザで始まった run を見つけられず、サーバーが拒否しない Mappings の保存がすり抜ける。G1-4/G1-5。ユーザー決定 2026-10-02）。
  取得に失敗しても直前の一覧は消さない（4xx はすぐには直らないので 60 秒後に再試行する。止めると stale のまま固まる。R2-3）。
- Import/Export タブは自分の種別の run をセクションに取り込む（`decideAdoption()`）: 一覧の取り直し中・セクションの応答待ち（開始・Retry・キャンセル）は何もしない。
  空のセクション、または表示中の run が終了・404 なら最古の run を取り込み、表示中の run が進行中・未取得なら置き換えない。表示中の run を「終了」と見ているのに
  一覧では進行中なら、その run のポーリングだけを一覧 1 つにつき 1 回取り直す（別ブラウザからの Retry で再開した run を見失わないため）。一覧は取り直さない
  （取り直すと世代が進んで再び同じ判定に入り、ポーリングが失敗し続ける間は遅延なしで照会を繰り返す。R1-3。一覧が古いだけなら、追跡中の run はボタンを止めない）。
  そのかわり開始が成功したときに一覧を取り直す（終わったあとも一覧に残っていた前の run が、新しい run を始めた途端「追跡していない run」になって案内・
  取り込みし直されないように。R2-2）。
  取り込みは開始成功時と同じ後処理（run_id の控え・`setLimits(null)`・`withoutDryRunTotals()`・export なら本番書込みの確認を外す）を共有する。
  Clear・キャンセル成功・開始の**すべての**エラー（409 以外でも、応答が届かなかっただけで run が作られていることがある）で一覧を取り直す。
- 別タブの種別（種別不明を含む）の run と、このタブの種別でもセクションが別の進行中の run を表示していて取り込めない run（同時実行ガードの競合で 2 本目が
  できた等）は `ActiveRunNotice` で案内する（`runsToAnnounce()`。状態の説明・担当タブへのリンク `#/<tab>?platform=`・キャンセルボタン）。
  キャンセルを案内にも置くのは、Tools タブには未接続・要再接続の platform も並び、その run は（接続済みの platform だけを出す）Import/Export タブで開けないため
  （その platform ではリンクを出さない。リンク先では先頭の別 platform が開いてしまう）。
  Import/Export タブはハッシュの `?platform=` を接続済みの platform に一致するときだけ初期選択にする（Mappings タブと同じ）。
- 追跡していない run がある間は、開始・Retry・エンティティ選択・画像アップロード設定・本番書込みの確認（Export）、`PushIntentsPanel` の解除、Tools の
  再構築/Scan/Repair（プレビューは可）、Mappings の保存を止める。Mappings の保存はサーバーが拒否しないので、一覧を最初に取得できるまでも止める（フェイルクローズ。G1-4）。
- Tools のクリーンアップ（`isCleanupBlocked()`）は、プレビュー時点で run が進行中だった（`run_in_progress`）・今 run が進行中・プレビューのあとに run を見た、
  のいずれでも止め、プレビューの取り直しを求める（「プレビューのあとに run を見た」の印は、取り直しに成功したときだけ下ろす。失敗したら古いプレビューが残るため。
  一覧の取り直し中は印を付けない。直前に終わった run が古い一覧に残っていると、その後の新しいプレビューまで古いと誤判定するため。R2-1・R2-4）。削除（`SampleCleanup::run()`）はプレビューの件数と関係なくその時点の mapping をすべて対象にするため、
  run と重なったプレビューの件数で確認させない（件数 0 なら確認ダイアログも出ないまま、run が書いたデータを消してしまう。R1-1。今の一覧だけで判定した最初の実装は、
  run が終わった時点で古いプレビューのまま削除できる退行だった）。

**残る制限**:
- Mappings タブの保存の無効化は UI だけで、サーバーは run 中の保存を拒否しない（R3-0m の判断どおり。設定は次のアイテムから効き、未設定側は警告に倒れる）。
  別のブラウザで run が始まってから、このタブの次の照会（最大 30 秒）までの間は保存できてしまう（G1-4/G1-5 でサーバー側の 409 は採らなかった。ユーザー決定 2026-10-02）。
- キャンセルしたジョブが `paused`/`completed` で上書きされて復活しうる根本原因（`JobManager::process_job()` の無条件の状態更新）と、判定の非原子性は
  R3-0i の (3)(4)（issue #57）で直した（§5「同時実行のロックと条件付きの状態遷移」）。
- 開始ボタンの 409 で出たエラー文（「A run is already in progress…」）は、塞いでいた run が終わった後も閉じるまで残る（ほかのエラーと同じ扱い）。

**実機確認（2026-10-02、wp-env・mock アダプタ `mockv`）**: run_id をブラウザに渡さずにジョブを直接作り（Action Scheduler の action なし＝動かない run）、
localStorage を消した状態で確認した。Import タブが dry-run を取り込んで Cancel run を出し（一覧の照会は 1 回、以後は run の 2 秒ポーリングだけ）、
Export / Tools / Mappings タブは案内・リンク・キャンセルを出してボタンを止めた（Export と Tools は一覧を約 5 秒ごとに照会）。案内のリンクから Import タブへ移ると
mockv が選ばれ（colorme も接続済みの環境）、キャンセル → Clear 後は取り込み直さない。Import タブを開いたまま裏で export run を作って Preview を押すと、409 の
`active_runs` から再読込なしで案内が出た。失敗で止まった export run は Import タブで「a job failed」の案内、Export タブで Failed・Retry つきで取り込まれた。
REST は `rest_do_request()` で 200（一覧）/400（platform なし・配列・不正な status）/404（未登録）/409（`active_runs` に該当 run）を確認。コンソールエラーなし。撤去済み。
review-loop R1 の修正後に再確認: 同じ種別の dry-run を 2 本作ると、Import タブは古いほうを取り込み、2 本目をリンクなし・キャンセルつきで案内した。Tools タブで run の最中に
プレビュー → 裏で run を止めると、約 5 秒で案内が消えてボタンが戻り、プレビューには「取り直して」の警告が出た（`isCleanupBlocked()`）。撤去済み。

### OAuth コールバック（カラーミー・BASE共通）

- コールバックURL: `{site_url}/wp-json/cbjp/v1/connect/{platform}/callback`（ユーザーが各ASPのアプリ登録画面に登録する。設定画面にコピー用で表示）
- `state` = ワンタイムトークン（transient、10分、管理ユーザーIDに紐付け）で CSRF 対策。`permission_callback` は `__return_true` とし、state 検証を必須にする
- code→トークン交換後、管理画面（接続タブ）へリダイレクト
- **フォールバック**: ASP側がhttpsリダイレクトURIを要求する場合に備え、「認可後のURLからcodeを手動貼り付け」する入力欄も用意（カラーミーはhttp/localhostでも自動リダイレクト可と実機確認済み=要検証#7。BASEは要検証#9で確認。BASEの認可コード有効期限は約1時間なので手動貼付でも運用可能）
- BASE固有: トークン交換・リフレッシュ時に `redirect_uri` パラメータが**毎回必須**（BaseOAuthで保持）

### React アプリ（src/）

- `@wordpress/scripts` ビルド、TypeScript strict、`@wordpress/components` + `@wordpress/api-fetch`
- ルーティングは単一管理ページ内のタブ切替（Connections / **Mappings** / Import / Export / Logs / **Tools**）。URLは `#/import` 形式。Tools タブにはリンク再構築（D16。`/tools/*` ルート）を配置（サンプルクリーンアップと県コード修復〔issue #46〕は R3-6a で削除）。Tools タブの末尾に「Data on uninstall」のカード（R3-5a。`src/components/UninstallSettings.tsx`）を、プラットフォームの選択・接続の取得結果に関係なく出す
- **Mappings タブ（`#/mappings`、R3-0m）**: `GET/PUT /settings/mappings/{platform}` の編集 UI。E2-1 で Export タブに作ったものを共有コンポーネント
  `src/components/MappingSettings.tsx` に切り出して移した（GET と PUT は同じ世代カウンタを共有する）。決済方法・配送方法・注文ステータスを常に、
  カテゴリは `can_create_category === false` のときだけ出す。run 中の保存は R3-0i で UI 側だけ止めた（`GET /runs?platform=` で進行中の run を
  見つけたら保存を無効にして案内する。サーバーは拒否しない: `Woo\Support\MethodMap` は参照のたびにオプションを読むので、run の途中で保存した設定は
  次のアイテムから効き、未設定側は未マッピング＝警告に倒れるだけ）。
  Export タブには Mappings タブへの案内とリンクだけを残した（platform の選択は Export タブ先頭のカードへ移し、世代カウンタは画像設定の取得 effect が進める）。
  Import/Export の案内のリンクは `#/mappings?platform=<platform>` で選択中の platform を引き継ぎ、Mappings タブは接続済みの platform に一致するときだけ
  それを初期選択にする（`src/hash-route.ts`。ハッシュは任意の文字列を含みうるため。PR #89 G1-1）
- **Import タブの事前チェック（R3-0m）**: 受注が選ばれているとき、`GET /settings/mappings/{platform}` を platform ごとに 1 回だけ呼び
  （ColorMe は `categories.json`/`payments.json`/`deliveries.json` の 3 コール）、ASP 側の決済・配送方法のうち使える設定の無い数
  （未設定、または設定先が現在の Woo 側の候補に無い。`OrderWriter` の実在チェックと同じ扱い）を `Notice`（warning）で案内し、Mappings タブへリンクする。
  **案内のみで Preview / Run import は止めない**（未マッピングでも受注は作成され、決済/配送方法が空のまま警告になる現行設計を維持）。
  計算は純粋関数 `src/components/mapping-status.ts`。候補の取得に失敗したとき（未接続・レート制限。REST は空の候補を返す）は何も出さない。
  `status_map` は未設定でも既定のステータスに落ちて警告にならないため数えない。
  **未マッピングの受注は checksum を保存しない**（`PAYMENT_METHOD_UNMAPPED`/`SHIPPING_METHOD_UNMAPPED` は `WarningCode::indicates_unresolved_reference()` の対象）:
  保存すると、後から Mappings タブで設定しても `Sync\Importer` の checksum 一致で飛ばされて空の決済/配送方法のまま直らず、再 dry-run も検証を飛ばして
  警告だけが消える。未マッピングのまま運用すると該当受注は毎回再処理される（ほかの未解決参照と同じ扱い）。エクスポートは未マッピングの受注を送らない
  （`ColorMeAdapter::order_skip_warnings()`）ため影響しない。**要検証（v1.0 では見送り、2026-09-30 決定）**: ColorMe の
  `payments.json`/`deliveries.json` に削除済みの方法が含まれるか。非表示（`display=false`/`display_state`）の方法は応答に含まれ候補にも出る
  （`ColorMeAdapter::id_name_map()` は表示状態で絞らない）が、削除済みの方法を参照する旧受注があると、その ID は候補に無いため UI からマッピングできず、
  事前チェックにも数えられない（backlog `e2-1-mapping-ui/R2-L3` の source 側孤立と同根）。F1-8 の実店舗は決済・配送の方法すべてが現行の候補にあった。
  必要になったら、直近 dry-run の警告 detail（`cbjp_dry_run_items`）から未マッピング ID を集計して行を足す REST を検討する
- ページ登録: WooCommerce メニュー配下 `admin.php?page=cart-bridge-jp`
- UI文字列は英語 + `@wordpress/i18n`（`wp_set_script_translations`）。日本語訳の生成・検査（と、無料版は同梱しないこと。issue #144）は次の「翻訳（R3-2）」

### 翻訳（R3-2、2026-10-07）

**訳は日本語（`ja`）だけを用意する**。UI・dry-run CSV の文字列は英語の `__()` のまま書き、`languages/` に次をコミットする。
~~配布物に入る。`.distignore` は除外しない。~~ → **無料版は配布物に訳を入れない**（wordpress.org の初回レビュー〔2026-10-16〕の指摘。issue #144・2026-10-17 ユーザー決定）。
wordpress.org で配るプラグインの訳は translate.wordpress.org の言語パック（`WP_LANG_DIR/plugins/`）で配られ、WordPress が必要なときに読む（`load_plugin_textdomain()` は呼ばない。下記）。
リポジトリの POT と `ja.po` は、承認後に translate.wordpress.org へ取り込む元として保つ（`.distignore` が `languages/` を除き、`bin/build-zip.sh` は無料版の zip に `languages/` を許さない）。
**承認後、日本語の言語パックができるまでは、日本語のサイトでも無料版の画面は英語になる**。Pro アドオンは wordpress.org で配らないので、今までどおり `plugins/cart-bridge-jp-pro/languages/` に .mo・.l10n.php を同梱して自分で読む（R3-8d。JS が無いので JSON は無い。§10.7「R3-8d の実装」）:

| ファイル | 作り方 | 読むもの |
|---|---|---|
| `cart-bridge-jp.pot` | `npm run i18n:pot`（ビルド → `wp i18n make-pot`） | 翻訳の元。`bin/i18n.sh check` が鮮度を確かめる |
| `cart-bridge-jp-ja.po` | `npm run i18n:po`（`wp i18n update-po`。無ければ `Plural-Forms: nplurals=1` のヘッダから作る）→ 訳す | 人が編集する唯一のファイル。translate.wordpress.org へ取り込む元 |
| ~~`cart-bridge-jp-ja.mo`・`.l10n.php`・`cart-bridge-jp-ja-<md5>.json`~~ | issue #144 で削除（`npm run i18n:compile` は無料版では何もしない） | 言語パックの同じ名前のファイル（`WP_LANG_DIR/plugins/`）を WordPress が読む。管理画面の JS は `Admin\Assets::set_script_translations()` の `wp_set_script_translations( 'cart-bridge-jp-admin', 'cart-bridge-jp' )`（パスを渡さない） |

- **JS の文字列は `build/index.js` から抜く**（WP-CLI 2.12 の make-pot は TypeScript を読まない）。参照が `build/index.js` になるので、JSON の名前
  （`cart-bridge-jp-ja-` + `md5( 'build/index.js' )`）が `wp_set_script_translations()` の探す名前と一致する。`src/*.tsx` を参照にすると名前が食い違い、管理画面が英語のままになる。
  translate.wordpress.org も配布物（`build/index.js`。`src/` は入らない）から文字列を抜くので、言語パックの JSON も同じ名前になる。
  make-pot の除外は `bin/i18n.sh` の `use_plugin()` の `EXCLUDE` に 1 か所で持つ（無料版は `src,tests,languages`。R3-7 からプラグインのディレクトリで抽出するので、ルートの docs・`.claude`・`dist` などは対象外）。wp-scripts の terser は `translators:` コメントを残す。
- （issue #144 までの無料版の JSON）make-json の既定の `--purge` は PO から JS の文字列を消すので `--no-purge`。JSON は Jed の既定のドメイン `messages` で書かれ、WP の読込みはこれを扱う。
  make-mo・make-php は複数形の原文を単数形だけのキーで書くが、WP は「単数形\0複数形」で見つからなければ単数形で引き直す（`WP_Translation_Controller::translate_plural()`。Pro の .mo・.l10n.php も同じ）。
- WP 6.7+ の `load_plugin_textdomain()` はパスを登録するだけで、wordpress.org の言語パック（`WP_LANG_DIR/plugins/`）があればそちらが優先される。翻訳ファイルを置くと、
  `init` より前の `__()` が「too early」通知を出す条件になるが、プラグインの `__()` は `admin_notices` 以降でしか走らない（サイトの言語を `ja` にして実測）。
  ~~Plugin Check が wordpress.org 向けに `load_plugin_textdomain()` を「不要」と警告するかは R3-4 で確かめる。~~
  → **警告する**（Plugin Check 2.1.0 の `PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound`。WARNING で申請は止めない）。**R3-4a（2026-10-13 ユーザー決定）で残し、理由つきの
  `phpcs:ignore` で抑えた**: WordPress はサイトで有効なプラグインの翻訳のパスをヘッダーの `Domain Path` から自動で登録するが、7.1 まではマルチサイトのネットワークで有効にしたプラグインを
  登録しない（`wp-settings.php` のネットワークのプラグインのループ。7.0〜7.1.3 で確認し、7.2-alpha は登録する）。wordpress.org の言語パックができるまでは、そのサイトでは同梱の日本語訳が
  読まれなくなるため。言語パックが出る・最低の WordPress が 7.2 以上になったら外せる。Pro（wordpress.org で配らない）の `cbjp_pro_load_textdomain()` は対象外のまま
  → **issue #144（2026-10-17）で外した**: wordpress.org の初回レビューが `cart-bridge-jp.php:67` の `load_plugin_textdomain()` を 🔴 で指摘した（**審査のツールは `phpcs:ignore` の注釈を見ない**。
  Plugin Check の警告が消えていても審査では指摘される）。訳を同梱しないので、言語パックだけを読めばよい。言語パックは `WP_LANG_DIR/plugins/` にあり、カスタムパスの登録に関係なく
  `WP_Textdomain_Registry::get_path_from_lang_dir()` が見つけるので、ネットワークで有効にしたプラグインでも読まれる。ヘッダーの `Domain Path` も外した（zip に無いフォルダを指す）。
  WordPress は Domain Path の無いプラグインにはプラグインのフォルダをカスタムパスとして登録するが、言語パックが優先される。`TranslationsTest` が、ヘッダーに Domain Path が無いこと・
  無料版の PHP（メインファイル・`includes/`・`uninstall.php`）が `load_plugin_textdomain()` などを呼ばず `wp_set_script_translations()` にパスを渡さないこと（`token_get_all()`）・
  `languages/` が POT と `ja.po` だけであることを確かめる。管理画面の JS の訳の登録は `Admin\Assets::set_script_translations()`（テキストドメインだけ。`enqueue()` から呼ぶ）で、
  登録したドメイン・パスが空であること・言語パックの JSON（`WP_LANG_DIR/plugins/cart-bridge-jp-ja-<md5( 'build/index.js' )>.json`）の訳が出力に入ることも `TranslationsTest` が確かめる（PR #145 G1-B1・G3。
  JSON は `load_script_translation_file` で一時ファイルへ差し替える。`enqueue()` から登録することは、`Assets` のコンストラクタに一時の資産の一覧を渡して、ビルドの無い CI でも確かめる）。
  PHP の `__()` が言語パック（`WP_LANG_DIR/plugins/cart-bridge-jp-ja.l10n.php`）から読まれることも、`pre_get_language_files_from_path`（言語パックがある状態を作る）と `load_translation_file`（一時ファイルへ差し替える）で `WP_LANG_DIR` に書かずに確かめる（G2-B2）
- **検査**: `TranslationsTest`（PHPUnit）が、PO と POT の文字列（msgctxt・msgid・msgid_plural と JS から参照されるか）の一致・訳の漏れと fuzzy・プレースホルダ
  （`%s`・`%1$s`・`%d`・`%%`）の一致を確かめる（~~生成物と PO の一致・JSON の名前・実行時の読み込み（PHP と管理画面の JS）~~ は issue #144 で生成物と一緒に外した。Pro の `TranslationsTest` は今も確かめる）。`bin/i18n.sh check`（CI の PHPUnit ジョブと
  `quality.sh`）がビルド済みのソースから POT をコンテナの中で作り直し、コミット済みの POT と同じ項目で比べる（行番号・翻訳者コメント・作成日時は比べない）。make-pot の
  監査の警告（同じ msgid の翻訳者コメントの食い違い・番号の無い複数のプレースホルダ）も失敗にする。**文字列を変える PR は POT と ja.po の更新が必須**（2026-10-07 ユーザー決定）。
- **書き方の決まり**（`.claude/rules/frontend.md`）: 文をつなぐときは `joinSentences()`（msgid `%1$s %2$s`）、語の列挙は `joinList()`（msgctxt `list of items` の `%1$s, %2$s`）を使う
  （`' '`・`join( ', ' )` を直に使うと日本語訳で「。 」「, 」が残る）。件数＋複数形の名詞の文は `_n()`。日時・金額は `displayLocale()`（`cbjpAdmin.locale`＝WordPress の
  ユーザーの言語）で書式化する（`toLocaleString()` はブラウザの言語になる）。PHP の文字列で `%` の直後に空白と英字を続けない（`8% for` の `% f` を make-pot が書式と読む）。
  PHP の文もつなぎは同じ書式（`__( '%1$s %2$s', <ドメイン> )`。Pro の `Admin\LicensePage::join_sentences()`。R3-8d）。値が英語のままの文になりうるプレースホルダ（ライセンスサーバー・接続のエラー文など外部の文）は、
  訳で括弧に入れて「。」で閉じる（「…エラーを返しました（%s）。」。後ろに日本語の文が続いても英文とつながって見えない。PR #130 R1-L5）。
- **訳語**（ユーザー決定: Order(s)＝**注文**、dry run＝**書き込みなし**）。WooCommerce の画面を引用する文言は WooCommerce の日本語訳に合わせる（言語パックで実測）。
  全角と半角英数字の間には半角スペースを入れる（WordPress 本体の日本語訳と同じ。「%s 件」「ID %s の」）。値が日本語の文になるプレースホルダ（種類の名前・プラットフォーム名）の前後には入れない。
  R5-1・R7-1 の再翻訳でもこの表に揃える:

  | 英語 | 日本語 | 英語 | 日本語 |
  |---|---|---|---|
  | Order(s) | 注文 | Import / Export | インポート / エクスポート |
  | Product / Customer | 商品 / 顧客 | Preview | プレビュー |
  | Category / Tag / Stock | カテゴリー / タグ / 在庫 | dry run / dry-run report | 書き込みなし / プレビューのレポート |
  | Variation / Attribute | バリエーション / 属性 | Run（名詞） / Job | 実行 / ジョブ |
  | Tax class / tax status | 税区分 / 課税ステータス | Mapping(s) | マッピング |
  | Platform | プラットフォーム | Link（記録の紐づけ） | 紐づけ（Rebuild links → 紐づけを再構築） |
  | Color Me Shop | カラーミーショップ | Free / Pro version | 無料版 / Pro 版 |
  | Push intent（送信結果が不明な記録） | 送信結果が不明な記録 | Beta | ベータ版 |
  | WooCommerce > Settings > Tax / General / Shipping | WooCommerce > 設定 > 税 / 一般 / 配送 | Taxable / Shipping only / None | 課税 / 送料のみ / なし |
  | Settings > Payments（設定のタブ） | 設定 > 決済（文脈なしの「Payments」の訳「支払い」ではない） | Regular price / Simple product | 標準価格 / 基本的な商品 |
  | On hold（注文ステータス） | 保留中 | Reduced rate（既定の税区分） | 軽減税 |
  | “Any”（バリエーション） | すべての… | Shop manager | ショップ運営者 |
  | License key / license server（Pro。R3-8d） | ライセンスキー / ライセンスサーバー | Activate / Deactivate（ライセンス） | 有効化 / 無効化 |
  | Update period（ライセンスの更新の期間） | 更新期間 | Status / status check（ライセンス） | 状態 / 状態の確認 |
- **含めなかったもの**（backlog `r3-2-i18n/plan-*`）: サーバーが英語のまま保存・表示する文言（ジョブのエラーの例外メッセージ・Logs のメッセージ・
  カラーミーの API のメッセージ・OAuth のトークン交換のエラー）、OAuth コールバックのエラーがサイトの言語になる件、`ActiveRunNotice` の主語の断片、
  「文＋空白＋リンク」の並び、件数の桁区切り、`PushIntentsPanel` の注文合計の未整形表示、`_x()` の文脈

## 7. プラグインヘッダー・互換宣言（確定）

```php
/**
 * Plugin Name: Cart Bridge JP – Migrate for WooCommerce
 * Description: Migrate products and stock between Color Me Shop and WooCommerce.
 * Version: 1.0.0
 * Requires at least: 6.9
 * Requires PHP: 8.2
 * Requires Plugins: woocommerce
 * Author: Artisan Workshop
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: cart-bridge-jp
 *
 * WC requires at least: 10.0
 * WC tested up to: 11.2
 */
```

- **`Domain Path` は書かない**（issue #144。以前は `/languages`）: 無料版は訳を同梱せず（§6「翻訳（R3-2）」）、配布 zip に `languages/` が無い。Domain Path が無いフォルダを指すと Plugin Check の `plugin_header_nonexistent_domain_path` になる

- **`WC tested up to`（R3-4a、2026-10-13。backlog `r3-3-readme-v1/R1-X2`）**: CI・wp-env の WooCommerce（11.2.0）に合わせて `11.2`。WooCommerce は major・major.minor で比べて、
  それより新しい WooCommerce へ更新するときに「試していない」と案内する（`WC_Plugin_Updates::get_untested_plugins()`）。WooCommerce の新しい版で動作を確かめたら上げる（`ReadmeTest` は形と `WC requires at least` 以上であることを確かめる）
- **Description の v1.0 化（D18）**: ヘッダーと `composer.json` の Description は、以前は3ASPを併記していたが、R3-3（2026-10-09）で「Color Me Shop」のみへ改めた。
  R3-6d（2026-10-11）で無料版の範囲（D27）に合わせ「Migrate products and stock …」にした（以前は「products, customers, and orders」）。BASE（v2.0 / R5-1）・MakeShop（v3.0 / R7-1）はそれぞれの公開時に追記する（readme も同じ。`ReadmeTest` が「Description と readme に MakeShop・BASE が無い」ことを確かめるので、追記する PR でテストも改める）。ヘッダーの Description は POT に入るので、変えたら日本語訳も更新する
- **`readme.txt`（R3-3）**: wordpress.org 用の英語の readme（日本語は承認後に translate.wordpress.org）。ヘッダーの `Stable tag` はプラグインヘッダーの Version・`CBJP_VERSION` と一致させ（`ReadmeTest`）、1.0.0 への引き上げは R3-4 で一括する（R3-4b）。~~`Contributors` は仮の値で、R3-4 の申請前に wordpress.org のユーザー名へ差し替える。~~ → R3-4a で `artisan-workshop-1, shohei.tanaka`（ユーザー決定。`ReadmeTest` が版によらず仮の値を止める）。
  ~~Pro 版には触れない（§10.3 R3-0h の「購入 URL が無い間は Pro に触れない」と同じ。無料版の上限は事実として書く）。~~ BASE・MakeShop の対応予定も載せない（2026-10-09 ユーザー決定）。
  **D27（2026-10-09、§10.0）で無料版の上限を無くし、顧客・受注・クーポンを Pro アドオンへ移すので、R3-6 で readme を書き直す**（「Free version limits」の節・無料版と顧客・受注・クーポンの FAQ・スクリーンショット、`ReadmeTest` の上限の照合。Pro への言及はリンク程度〔ガイドライン 9・11〕）。
  → **R3-6a で上限の節を外し、R3-6d（2026-10-11）で無料版の範囲に書き直した**。Pro には、Description の 1 文・FAQ「Can it migrate customers, orders, and coupons?」・changelog・Upgrade Notice で名前だけ触れる
  （販売サイトの URL は Pro の公開準備で FAQ に足す。`ReadmeTest` が 1.0.0 以上で URL の無い FAQ を止める。2026-10-11 ユーザー決定。§10.0「決め残し」5。→ R3-4b〔2026-10-14〕で `https://wc.artws.info/` を入れた → 誤りで、正しくは `https://wc4jp-pro.work/`（2026-12-24 ユーザー訂正。issue #158））。管理画面には Pro の案内を出さない。
  `== Upgrade Notice ==`（wordpress.org の更新画面に出る。各版 300 字まで・マークアップなし。`ReadmeTest`）に、0.1.0 から更新するサイト向けの要点を書く（§10.0「決め残し」7）。
  FAQ の「エクスポートが止まる警告」は、止める警告（48 種）のうち dry-run の CSV に出て出会いやすいものだけを（送信時にだけ出る `product_price_not_convertible` などは dry-run が `push_*()` を呼ばないので CSV に出ず、載せない）、`WarningCatalog::describe( code, EXPORT )` の原因・対処をそのまま載せる（`ReadmeTest` が箇条書きの全行がカタログと文字どおり一致することと、載せたコードが `blocking` であることを確かめる。カタログの文言を変えたら同じ PR で readme も直す）。~~無料版の上限の数字は `LimitPolicy` の既定値と照合する。~~（R3-6a で上限ごと削除し、上限の記述が無いことを照合する形にした）
  Requirements の「店舗オーナーのアカウントで認可する（副管理者のアカウントは認可できない）」は、2026-09-08 に副管理者で認可を試みて Color Me Shop に拒否された事実による（docs の要検証には未記載だった）。
  ~~サンプルのクリーンアップは取込みのサンプル用で、エクスポートの後に使うと紐づけとエクスポートのサンプルが消え、次のエクスポートで Color Me Shop に重複を作る（§10.2「E2-2 PR-A」の既知の制限。ツール側の対処は backlog `r3-3-readme-v1/R1-X1`）ので、readme にそう書いた。~~（R3-6a でサンプルのクリーンアップごと削除し、readme からも外した）
  External services 節（ガイドライン）に Color Me Shop API（`api.shop-pro.jp`）へ送る・読むデータと規約の URL を書いた（2026-10-09 に確認: API 利用規約 `https://api.shop-pro.jp/developers/tos`、サービス利用規約 `https://shop-pro.jp/terms/colorme-terms/`、GMO ペパボのプライバシーポリシー `https://pepabo.com/company/privacy/`。`ReadmeTest` は接続先のホストが節に書かれていることを確かめる）。
  スクリーンショットは `.wordpress-org/screenshot-N.png`（`.distignore` で配布 zip から除き、SVN の `assets/` へは `deploy-wporg.yml` が送る〔R3-4a。§8〕）。tests サイト（10011）で、実 `ColorMeAdapter` の HTTP を匿名化済みフィクスチャへ向けた一時 mu-plugin で撮った（実店舗・テストショップのデータは写っていない）
  バナーとアイコン（`banner-772x250.png`・`banner-1544x500.png`・`icon-128x128.png`・`icon-256x256.png`）も同じディレクトリに置く（R3-4b、2026-10-22。4 案からユーザーが選んだ）: 藍の夜に朱の太鼓橋と青海波。バナーの文は日本語（「日本のASPカート ⇄ WooCommerce」「商品データを、プレビューで確かめてから移行」）にし、英語のバナーと言語別（`-ja`）のバナーは作らない。ASP の名前を書かないので、BASE・MakeShop を足しても描き直さなくてよい。WooCommerce・Color Me Shop のロゴと配色は使わない。文字は macOS の Avenir Next とヒラギノで PNG に書き出した。`deploy-wporg.yml` は assets を版のタグの commit から取り、10up の action は SVN に `tags/<版>` が既にあると assets も送らずに終わるので、画像を変えたら次の版で送る
  **`= Source code =`（R3-4a の追加、2026-10-13）**: 配布 zip の `build/`（管理画面の JS・CSS）は圧縮しているので、ガイドライン 4（人が読めるコード）に沿って、ソースの場所（GitHub の公開リポジトリ・`plugins/cart-bridge-jp/src/`）と作り方（ルートで `npm install` → `npm run build`）、`vendor/` が Composer の autoloader だけであることを書いた。`ReadmeTest` が節の内容と、ルートの `package.json` の `build` の `--source-path`・`--output-path` を照合する（ビルドの設定を変えたら readme も直す）
- HPOS: `before_woocommerce_init` で `FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true )`
- WooCommerce 未有効時は管理画面通知を出して機能を無効化（fatalにしない）
- **前提条件の通知**（WooCommerce が無い・オートロードが無い〔開発環境〕・PHP の sodium 拡張が無い）は、`activate_plugins` の権限のある利用者に、「プラグイン」画面（`plugins`）と
  Cart Bridge JP の画面（画面 ID が `_page_cart-bridge-jp` で終わる。`Admin\Assets::enqueue()` と同じ判定。WooCommerce・オートロードが無いときは `Plugin::boot()` が走らず画面が登録されないので、その 2 つは実際には「プラグイン」画面だけ）でだけ出す（ガイドライン 11「通知は範囲を絞り節度を持って」。wordpress.org の
  初回レビューの確認事項。issue #144・2026-10-17 ユーザー決定。以前は全管理画面）。判定はオートロードが無くても使えるようメインファイルの `cbjp_is_requirement_notice_screen()` に置く。
  どれも条件が解消すれば消え、対処の方法を書く。`RequirementNoticesTest` が 3 つの通知の画面と権限を確かめる。Pro の通知（wordpress.org で配らない）は全管理画面のまま
- アンインストール: `uninstall.php` → `Core\Uninstaller::uninstall()`。オプション `cbjp_delete_data_on_uninstall` が ~~true~~ **`'yes'`** の場合のみ削除する（既定は残す。R3-5a〔2026-10-11〕で UI を足した）:
  - **設定**: Tools タブの「Delete this plugin’s data when it is uninstalled」（`GET/PUT /settings/uninstall`、§6）。値は `'yes'`/`'no'` で autoload なし（`update_option()` は値が同じなら autoload を変えずに戻るので、保存のたびに `wp_set_option_autoload()` で揃える。PR #120 G1-1）。読むときは `'yes'` だけを「消す」とみなす（フェイルクローズ。
    `update_option( true )` は DB に `'1'` で入り別のリクエストでは文字列が返るので真偽値では比べられず、truthy の判定は壊れた値まで削除に倒す。v0.1.0 には UI も readme の記載も無く、WP-CLI で `1` を入れていたサイトは削除されない＝安全側）
  - **変更の権限**: PUT は `manage_woocommerce` に加えて `delete_plugins`（2026-10-11 ユーザー決定）。プラグインを削除できない shop_manager が先にオンにしておくと、後で管理者がアンインストールしたときに管理者の知らないうちにデータが消えるため。
    `delete_plugins` はマルチサイトではスーパー管理者だけ、`DISALLOW_FILE_MODS` のサイトでは誰も持たない（`map_meta_cap()`）ので、そのサイトでは画面から変えられない（管理画面からのプラグインの削除自体もできない。WP-CLI なら `wp option update cbjp_delete_data_on_uninstall yes`）。画面は `can_change` が false ならチェックボックスを止めて理由を添える
  - **消すもの**: 5 テーブル（`cbjp_jobs`・`cbjp_mappings`・`cbjp_logs`・`cbjp_dry_run_items`・`cbjp_push_intents`）、`cbjp_` で始まる option すべて（トークン・接続情報・マッピングとエクスポートの設定・レート制限・DB バージョン・この設定自身。Pro が `cbjp_pro_` で保存するものも含む。R3-8a で Pro のライセンスの option を足すときに、無料版のアンインストールで消えてよいかを決める）、
    Action Scheduler のグループ `cart-bridge-jp` の未実行のアクション（`cbjp_process_job`・`cbjp_cleanup_logs`。プラグインが消えた後に期限が来て、コールバックの無いまま失敗として積まれないように〔`ActionScheduler_Action::execute()` は `has_action()` が偽なら例外を投げ、AS が失敗にする〕。取り消すのは pending のもの全部〔期限によらない。`cancel_actions_by_group()`。ログ整理の次回・遅延した再試行のほか、停止中にキューが動かず残ったもの〕で、停止中にキューが動いていれば期限の来たものは同じ理由ですでに失敗している。Action Scheduler が読み込まれていなければ〔WooCommerce が無効など〕何もしない。グループ名は autoload の無い経路でも読めるよう `Uninstaller::ACTION_GROUP` に書き写し、`UninstallerTest` が `JobManager::ACTION_GROUP` との一致を確かめる）
  - **残すもの**: 移行したデータ（商品・カテゴリー・タグ・画像など）と、それに付けた `_cbjp_*` のメタ（取り込んだ実体の所有の印。再インストール後に「紐づけを再構築」で紐づけを戻せる。エクスポートで作った実体には印が無いので紐づけは戻らず、再エクスポートは ColorMe 側に重複を作る。画面の警告と readme の FAQ に書いた）
  - **対象外**: マルチサイト（ネットワーク管理画面からの削除はメインサイトの文脈で動くので、読むのはメインサイトの設定、消すのはメインサイトのデータだけ〔WP-CLI の `--url` でサブサイトを指したときはそのサイト。readme はネットワーク管理画面からの削除に限って書いた〕。サブサイトの画面でもオンにできるが効かない〔安全側。readme に明記。画面の出し分けは backlog `r3-5a-uninstall-option-ui/R1-3`〕）、短命の transient（OAuth の state など。期限で消える）、
    カラーミー側のアプリの認可（接続を消しても取り消さない。readme に、不要ならカラーミーで取り消すよう書いた）。単一サイトで `manage_options` を持つユーザーは `wp-admin/options.php` から option を直接変えられる（WP の仕様。backlog `r3-5a-uninstall-option-ui/R1-X2`）
  - データを消さない設定のときは Action Scheduler のアクションも取り消さない（アンインストールでは何も変えない）。なお停止時のフックが無いので、停止中に期限の来たジョブのアクションはコールバックが無く失敗になり、run の途中で停止したジョブは `running` のまま残る（再インストール後に Tools タブでキャンセルする。既存の挙動。backlog `r3-5a-uninstall-option-ui/R1-X1`）

## 8. CI（GitHub Actions）

`.github/workflows/ci.yml` — push / PR（main宛）で実行:

1. **php-quality**: PHP 8.2/8.3 マトリクスで `composer lint`（PHPCS。無料版と Pro）+ `composer analyze`（PHPStan level 6。無料版だけの解析と Pro の解析）
2. **php-test**: `wp-env` を起動し、`bin/check-dev-mount.sh`（ルートのマウントが HTTP で 403 か）→ `composer test:wpenv`（PHPUnit。無料版 → Pro）→ `npm run i18n:check`（ビルドしてから POT の鮮度を確かめる。§6「翻訳（R3-2）」）
3. **js**: `npm ci && npm run lint && npm run test:js && npm run build`（tsc型チェック含む）
4. **distribution**: `bin/build-zip.sh`（無料版の zip を作り、中身を検査する。`release.yml` も同じスクリプトで zip を作る。§10.6）
5. **dev-tooling**: `cbj-dev-cycle` の補助スクリプトの回帰テスト

### リリースと wordpress.org への配信（R3-4a、2026-10-13。ブランチ `feat/r3-4a-wporg-submission-prep`）

| ワークフロー | きっかけ | すること |
|---|---|---|
| `release.yml` | `v*.*.*` のタグの push | `bin/readme-release.php` で readme を版と照合して Changelog の `= <版> =` の節を取り出し → `bin/build-zip.sh --version` の zip → GitHub Release（本文はその節） |
| `release-pro.yml` | `pro-v*.*.*` のタグの push | Pro の zip（R3-8c。§10.7）。wordpress.org には送らない |
| `deploy-wporg.yml` | **手動（workflow_dispatch）**。入力は版と `dry_run` | build ジョブ（secrets なし）: 版の形を確かめ → `v<版>` の**タグ**を checkout → `bin/readme-release.php` → 同じ `bin/build-zip.sh` の zip を展開して artifact に。deploy ジョブ（Environment `wordpress-org`）: artifact と assets（`plugins/cart-bridge-jp/.wordpress-org`）だけを受け取り、`10up/action-wordpress-plugin-deploy`（2.3.0。commit で固定）で SVN の trunk・`tags/<版>` と `assets/` へ |

- **GitHub Release の本文は readme の Changelog の節**（ユーザー決定）。以前の `generate_release_notes` は直前のリリースからの差分で、Pro の `pro-v*` のリリースが間に入ると
  その差分になりうる（backlog `r3-8c-pro-updates-and-release/R1-X1`）。wordpress.org の changelog と同じ文になる。
- **`bin/readme-release.php <readme> <版>`**: 版が `X.Y.Z`、ヘッダー（最初の `== … ==` の前）の `Stable tag` が版と同じ、`== Changelog ==` の中に `= <版> =` があり本文が空でない、を確かめ、
  本文（次の `= … =`・`== … ==` の前まで）を標準出力へ出す。問題は標準エラーへ出して 1、読めなければ 2。タグのリリースは CI のテストを通らないので、リリースを止める条件をこのスクリプトに置き
  （`.claude/rules/skill-scripts.md`「リリースを止める検査は…」）、`ReadmeTest`（版 1.0.0 以上ではその版で問題が無い。それより前は用意した 1.0.0 の節があって残るのは Stable tag だけ）と
  `ReadmeReleaseScriptTest` が同じ関数で読む。見出しの版は文字どおりに比べ、`== Upgrade Notice ==` などの同じ見出しは読まない。
  **節・節の中の見出し・ヘッダーの区切りは wordpress.org の readme のパーサー（Plugin Check 2.1.0 に同梱の `Readme/Parser.php`）と同じ規則**（review-loop R1-1）: 節の見出しは前後の空白を除いた行が
  `==` か `##`（`###` 以外）で始まる行（閉じの無い `== X`・`=== X ===`・行頭の空白も見出し）、別名 `Change log`。節の中の見出しは `=`・`#` で始まる行で、`= 1.0.0 =` も `### 1.0.0` も `1.0.0` と読む。
  ヘッダーはタイトル（最初の行がヘッダーでなければ）の後から短い説明の前まで。規則が違うと、wordpress.org では Upgrade Notice にある節を changelog として読み、リリースを通してしまう（以前は通した）。
  `Stable tag` が 2 つある（wordpress.org は後の値を使う）・同じ版の節が 2 つある・節が空のときも止める。
  版は `X.Y.Z` だけを受けるので、プレリリースのタグ（`v1.0.0-rc.1`。`v*.*.*` に一致する）は release.yml がここで止める（wordpress.org の版の流れでは使わない。R1-L3。以前は GitHub だけで配るプレリリースを作れた）。
  `release.yml` は本文のファイルが空でないことも確かめる（R1-L1）。
- **`deploy-wporg.yml` は手動実行だけ**（ユーザー決定。saai-knowledge と同じ形）: タグの push では wordpress.org へ送らない。使えるのは、申請が承認され、Environment `wordpress-org` の secrets に `SVN_USERNAME`・`SVN_PASSWORD` を
  登録し、送る版の `v<版>` のタグがある後（R3-4b。Environment の保護は承認者と「デプロイできるブランチ = main」。ブランチ・タグの制限は実行した ref に掛かり、入力した版のタグには掛からない〔review-loop R2-3〕。
承認は artifact の保存期間〔7 日〕のうちに）。ソースのディレクトリ（`src/`・`tests/` がある）ではなく、検査した zip の中身を trunk に写す。`dry_run` は SVN の作業コピーを用意して変更の一覧（`svn status`）を出すだけ
  （secrets と承認済みのリポジトリは要る）。**ジョブを 2 つに分けた**（review-loop R1-L2）: `npm ci`（依存のスクリプトが動く）と zip の作成は secrets の無い build ジョブで行い、deploy ジョブは artifact（zip の中身）と
  assets だけを受け取ってリポジトリのコードを実行しない。同じジョブだと、前の step のコードが取得済みの action のスクリプトを書き換えて資格情報を読める。checkout は `persist-credentials: false`。
  入力した版が今の版より低いと trunk と Stable tag を戻せてしまう（10up の action が止めるのは `tags/<版>` が既にあるときだけ）ので、実行する人が版を確かめる。
  review-loop R2 で、行の区切り（UTF-8 なら `\R` を Unicode で。`\f`・U+2028 なども）・ヘッダーの空の行（`empty()`。空白だけの行で終わり、`0` だけの行は空の行）・`##` だけの行（節ではない）も wordpress.org に合わせた。
- **配布 zip に `composer.json` を入れる**（Plugin Check の `missing_composer_json_file`: `vendor/autoload.php` があって `composer.json` が無いと警告する。`File_Type_Check::look_for_composer_files()`）。
  zip の `vendor/` は実行時の依存の無い PSR-4 の autoloader だけ。`composer.lock` は除いたまま。Pro の zip は wordpress.org で配らないので変えない。
- **Plugin Check（2.1.0、配布 zip を展開して全チェック）**: R3-5b の残りの警告 2 つ（`missing_composer_json_file`・`load_plugin_textdomainFound`〔§6「翻訳（R3-2）」〕）が消え、
  残るのは自前のテーブルへの直接のクエリ・prepare 済みの動的な WHERE・アンインストールの DROP の警告（§10.9）と、展開したフォルダ名がスラッグと違うことによる TextDomainMismatch だけ。
  **ただし `load_plugin_textdomainFound` は `phpcs:ignore` で抑えただけで、wordpress.org の審査のツールは注釈を見ずに指摘した**（初回レビュー。issue #144 で呼び出しごと外した）。
  審査に備えて Plugin Check の警告を注釈で抑えるときは、審査でも同じ指摘を受けうるものとして扱う。
  **`bin/plugin-check-zip.sh`（2026-10-14）**: この手順のスクリプト。zip を実行ごとの `dist/plugin-check.XXXXXX/` に展開し（ルートのマウント `wp-content/cbjp-dev` 経由でコンテナから読める。無料版と Pro を同時に回しても互いを消さない〔PR #141 Codex〕。
  `..`・絶対パス・シンボリックリンクを含む zip と、結果を隠す `--ignore-*`・`--severity`・`--exclude-*` の引数は値の有無によらず拒否する〔Plugin Check は `--ignore-errors` を `empty()` で見るので `=false` でも隠す。PR #141 Codex〕）、cli コンテナで
  `wp plugin check <ディレクトリ> --slug=<slug> --format=strict-json` を実行してコードごとに数える（ERROR があれば非ゼロ。Pro は `no_plugin_readme` と、`Update URI` ヘッダーに Plugin Check が出す `plugin_updater_detected`〔wordpress.org のプラグインに更新の仕組みを持たせない検査。Pro は販売サイトから配る〕を `--ignore-codes` で除く。2026-10-23。`--build` は先に `bin/build-zip.sh`）。
  Plugin Check の CLI はディレクトリのパスと `--slug` を受ける（1.1.0+）ので、`wp-content/plugins/` に別名で置いたときのフォルダ名由来の 2 つ（`WordPress.WP.I18n.TextDomainMismatch`・ヘッダーの `textdomain_mismatch`）が出ず、
  ほかに見つかるものは同じ（無料版 1.0.0・Pro 0.1.0 の zip で両方を比べた）。ランタイムのチェックは `is_plugin_active()` のプラグインにしか走らないので、どちらの置き方でも静的なチェックだけ。
  見つかったものが無いと JSON ではなく `Success: Checks complete. No errors found.` を出し、終了コードは ERROR があっても 0（スクリプトが集計して決める）。

## 9. 要検証事項トラッカー（00 §7 の具体化）

| # | 項目 | 確定タイミング | 状態 |
|---|---|---|---|
| 1 | カラーミー: 商品POST/PUTの画像登録可否 | Phase 1 タスク F1-0（swagger精査+実測） | **済（プラン依存）**: `products.json`のcreate/update本体に画像フィールドはないが、専用エンドポイント`POST /v1/products/{product_id}/images`（マルチパート、`image`+`position`）が別途存在する。**ただしプレミアムプラン契約ショップのみ利用可**（レギュラープラン等は403想定・要実機確認）。`canPushImages`は固定falseではなく、`GET /shop.json`の`contract_plan`を見てプラン依存で判定する設計に変更（F1-5で実装、E2-3で画像push実装時に403時のCSVフォールバックへの切替を含める） |
| 2 | MakeShop: レート制限値 | v3.0 Phase 6 タスク M6-0（FAQ/問い合わせ） | 未 |
| 3 | MakeShop: 自社利用登録の条件（プラン・費用） | 取得済みのため契約内容をREADME用に記録（v3.0 M6-0） | 未 |
| 4 | MakeShop: createProduct の画像入力形式 | v3.0 Phase 6 タスク M6-0 | 未 |
| 5 | カラーミー: 受注POSTの必須項目・決済/配送ID | v1.0 Phase 2 タスク E2-3（テストショップ実測） | **済（swagger精査 2026-09-15）**: `POST /v1/sales`はプレミアムプラン契約のショップのみ利用可。必須は`sale.details`（各行`product_id`+`product_num`）と`sale.payment_id`のみ。`sale.customer`は丸ごと省略可（既存顧客IDを渡す場合、他の属性は無視される）。`sale.sale_deliveries`は配送不要商品を含む場合を除き必須（各行必須: `delivery_id`/`name`/`furigana`/`postal`/`pref_id`/`address1`/`tel`）。`sale.details[].price`は省略可（省略するとColorMeの現在のカタログ価格が適用される）。`PUT /sales/{id}`は入金状態・配送情報の一部しか更新できない（明細・決済/配送方法の変更は不可）。実装詳細は§10.2「E2-3 PR-C」。実店舗での`add_member`通知メール確認（要検証#17）とあわせて、実際のColorMeショップに対する動作確認はE2-4またはF1-8相当の実機E2Eで行う |
| 6 | 大規模ショップのジョブ実行時間 | Phase 1 E2E（F1-8）で計測 | 未 |
| 7 | カラーミー: リダイレクトURIのhttps要否（ローカル開発時のOAuth可否） | Phase 1 タスク F1-2 | **済（実機確認 2026-09-03）**: デベロッパーコンソールに `http://localhost:8888/wp-json/cbjp/v1/connect/colorme/callback`（wp-env 既定ポート。実際に登録するURLは `GET /connections` が返す `callback_url` を使うこと。実測環境では wp-env が 8898 にバインドされていたが結果は同じ）を登録でき、自動リダイレクト方式で接続完了した。**httpsは必須ではない**（ローカル開発でも自動リダイレクトが使える）。OOB手動貼付フォールバックは引き続き保持する（BASE=要検証#9は別途） |
| 8 | MakeShop: searchProduct等のページング方式（cursor/offset・最大件数） | v3.0 Phase 6 タスク M6-0 | 未 |
| 9 | BASE: リダイレクトURIのhttps要否・localhost可否 | v2.0 Phase 4 タスク B4-0 | 未 |
| 10 | BASE: 明細単位発送ステータスの注文全体への集約規則（dispatch_statusの実値一覧含む） | v2.0 Phase 4 タスク B4-0 | 未 |
| 11 | BASE: エラーレスポンス形式・レート制限超過時の挙動（Retry-Afterヘッダー有無） | v2.0 Phase 4 タスク B4-0 | 未 |
| 12 | BASE: API利用費用・スコープ承認フロー（README前提条件用） | v2.0 Phase 4 タスク B4-0（公式FAQ確認） | 未 |
| 13 | BASE: add_image のURL取得要件（Basic認証下・ローカルURLの挙動）と canPushImages 最終確定 | v2.0 Phase 5 タスク E5-1 | 未 |
| 14 | 各ASP: 一覧APIの新しい順ソート指定可否（受注は必須、商品・顧客・クーポンはフォールバック用。サンプル選定=D15） | F1-0 / B4-0 / M6-0 | **カラーミー済（実機確認済み 2026-09-03）**: `GET /sales.json`はソートパラメータなしでデフォルト`make_date`降順（新しい順）で返るが、**`after`/`before`省略時の検索対象は直近7日間に限定される**（`after`未指定時は`before`の7日前0時がデフォルト。swagger実測確認）。ショップの直近7日間の受注が10件未満の場合、`fetchLatestOrders(10)`は探索窓（`after`）を過去方向へ4倍ずつ広げて複数回リクエストし、10件集まるか受注履歴の下限（2000-01-01）に達するまで走査する（**F1-5実装済み**: `before`は常に省略し暗黙の現在時刻に固定したまま`after`のみを広げる方式。`fetch_orders`によるカーソル全量走査も`after=2000-01-01`を明示することで直近7日制限を回避する）。**テストショップ実測**: 直近7日の受注0件・全履歴2件の店舗で、`after`省略→28日→112日→448日→1792日→7168日→2000-01-01 の7回の`sales.json`呼び出し（＋`payments.json`/`deliveries.json`各1回）で下限に到達し2件を取得、所要1.7秒。直近7日に10件以上ある店舗では1回で確定する。MakeShop/BASEは未 |
| 15 | 各ASP: 商品・顧客のID指定取得エンドポイントの有無（サンプル取得=D15） | F1-0 / B4-0 / M6-0 | **カラーミー済**: `GET /products.json` `/customers.json` `/sales.json` すべて `ids` クエリパラメータで複数ID指定取得可能。個別詳細 `/products/{id}.json` 等も利用可（swagger + 実測確認）。MakeShop/BASEは未 |
| 16 | カラーミー: 商品の定価（`price`）が税抜/税込どちらか（`CanonicalProduct.sale_price` への反映可否） | F1-3で判明。実店舗での実測時（Phase 1 E2E等） | **済（実機確認 2026-09-03）**: テストショップ（`shop.tax_type=excluded`, `tax=10`）で定価8,000円・販売価格6,000円の商品を登録した結果、APIは`price=8000`, `sales_price=6000`, `sales_price_including_tax=6600`を返し、店頭は定価「¥8,800」・販売価格「¥6,600」を表示した。つまり**`price`（定価）は`sales_price`と同じ税基準の値**（`tax_type=excluded`なら税抜、`included`なら税込）で、税込版フィールドは無い。Woo反映は「`regular_price`=定価の税込換算値、`sale_price`=`sales_price_including_tax`（定価未設定または定価≦販売価格なら`regular_price`=`sales_price_including_tax`、`sale_price`=null）」とし、税込換算は`shop.tax_type`/`tax`/`reduce_tax_rate`/`tax_rounding_method`と商品`tax_reduced`から行う。**実装済み**: `ProductTransformer`が店舗税設定をコンストラクタで受け取り（`ColorMeAdapter::product_transformer()`が`GET /shop.json`から注入）、既知の許可値（`tax_type`が`excluded`/`included`、丸め方式が`round_off`/`round_down`/`round_up`）のみ肯定形で判定する。未知値・欠損・税設定未取得の場合は換算せず現行の`regular_price = sales_price_including_tax` / `sale_price = null`にフェイルクローズする。`tax_type=included`の店舗は未実測（計算上は換算不要） |
| 17 | カラーミー: `POST /v1/customers`の`add_member: true`が会員登録時に通知メール（パスワード設定案内等）を自動送信するか | E2-3 PR-Bで判明。実店舗での実測時（要検証#5と合わせて） | 未。swaggerに記載無し。`push_customer()`は往復インポート整合性のため新規作成時に常時`add_member: true`を送るが、本プロジェクトは移行時の副作用（通知メール等）抑止を重視する方針（`docs/01-plan-colorme.md`「通知メールは送らない」）。`POST /sales/{id}/mails.json`が受注確認メールを独立エンドポイントに切り出している設計から自動送信の可能性は低いと推測するが未確認。実店舗確認まで、E2-3の実機確認（要検証#5）と合わせて要検証のまま残す |
| 18 | カラーミー: `GET /sales.json?ids=` が `after`/`before` 省略時の「直近7日」制限（#14）を上書きするか（複数ID指定で古い受注を取れるか） | 県コード修復（issue #46）の計画で判明。実店舗での実測時 | **済（実店舗で実測 2026-09-30、R3-0n）: 上書きしない**。2018年の受注IDを `ids` だけで指定すると `total: 0` で返る（同じIDは `GET /sales/{id}.json` では取得できる）。以下は実測前の記録: swagger は `ids` が日付範囲を上書きするとは書いておらず（`after` の説明は「未指定時は現在から7日前の0時」）、#15 は「`ids` で複数ID指定取得可能」としか確認していない。`ids` だけでは古い受注が黙って0件になる可能性がある。県コード修復ツールは一覧の `ids` を使わず、日付窓の影響を受けない単一取得 `GET /sales/{id}.json`（`ColorMeAdapter::fetch_order_by_remote_id()`）を使う。issue #38（受注のID指定取得による無料版サンプル選定）で `ids` の一括取得を採用する場合は、`after` を明示したうえで実機確認が必要 |
| 19 | カラーミー: `PUT /products/{id}/variants/{id}` で`variant.stocks`を送った際、商品側の`stock_managed`が`false`の商品でも反映されるか | E2-3 PR-D（issue #47）review-loop R1で判明、R2で記述を精査、G1（Codex指摘）でコード側の対応方針を確定。実店舗での実測時 | 未実測だが**運用上は解消済み**。swaggerの`variant.stocks`説明文は「全バリエーションの在庫数が未設定(`null`)の状態で1件でも値を送ると商品全体の在庫数（数値）がバリエーション在庫に揃う」としか述べておらず、`product.stock_managed`という真偽値フラグ自体が追随するとは書かれていないため、`push_stock()`はG1でバリエーションの`stocks`をPUTする前に`PUT /products/{id}`へ`{stock_managed: true}`を明示送信するよう変更した（`docs/03`§10.2「E2-3 PR-D」参照）。これによりコードは「`variant.stocks`だけで反映されるか」という未確認の挙動に依存しなくなったため、本項目は**ブロッカーではない**。実店舗で2リクエスト構成が意図どおり動くことの確認自体は今後の実機確認（E2-4/R3-1）で行う。**R3-1（2026-10-05）**: テストショップで在庫管理ありの可変商品（1 軸・2 軸）の在庫を export し、2 リクエスト構成（`stock_managed: true` → バリエーションの `stocks`）がエラーなく通り、在庫数が変わらない（往復で一致）ことを確認した。在庫管理なしの可変商品のバリエーションは `stock_variant_unmanaged_not_pushable` で送らない（仕様どおり）。`stock_managed=false` の商品に `variant.stocks` だけを送ったときの挙動そのものは引き続き未実測（コードは依存しない） |
| 20 | カラーミー: `sale.totals`（nullable）が欠損する条件 | 実店舗の受注 dry-run（R3-0n） | **済（実店舗で実測 2026-09-30）**: 2019-09-09 以前の受注で null、2019-09-12 以降は全件にある（軽減税率の導入直前に追加されたと見られる）。欠損時の `sale.tax` は商品分のみ（当時の税率8%）で送料分を含まないため、`order_tax_total_incomplete`（情報）は正しい。該当受注はすべて送料があり、「送料・手数料・割引が0なら `sale.tax` が全税額」という絞り込みは効かないので入れていない |
| 21 | カラーミー: `sale.details[].product_num=0` の明細 | 実店舗の受注 dry-run（R3-0n） | **済（実店舗で実測 2026-09-30）**: キャンセルした受注は全明細が `product_num=0`・`subtotal_price=0`（商品合計・受注合計も0）、一部の明細を外した受注はその行だけ同じ形（単価 `price`/`price_with_tax` は残る。商品合計はその行を含まない）。該当の受注の多くはキャンセル受注。数量0・金額0のまま取り込む（D10「数量0の明細」） |
| 22 | カラーミー: 受注明細の `option1_value`/`option2_value`/`product_model_number` は受注時点の値か現在の商品の値か（swagger は「最新の商品情報」） | 実店舗の受注 dry-run（R3-0n） | **一部確認（2026-09-30）**: 受注後にオプションの軸が増えた商品の2018年の受注では、`option2_value` が null・`product_model_number` が当時のバリエーションの型番（現在のバリエーションには型番が無い）で、**受注時点の値**だった。現存するバリエーションだけが対象のときに現在の値へ置き換わるかは未確認。`ProductResolver` は軸の数が合わなければ特定を諦める（`order_line_variation_unmatched`） |
| 23 | カラーミー: `GET /customers.json?ids=` で一度に取れる件数と、日付の制限が掛からないか（受注の `ids` は直近7日の制限を受けた。#18）。あわせて `GET /sales.json` の `after` に渡す日時の形式とタイムゾーン | D31（期間で絞る取込み、§10.8）の検討で判明。v2.0 の計画の前にテストショップで | 未 |
| 24 | カラーミー: 会員機能を無効にしたショップで `POST /v1/customers` の `add_member: true` が無視され、作った顧客が非会員（`member: false`）になるか | R3-11 の計画（Plan エージェントの検証）で判明。Pro の公開の前か、利用者の報告があったときにテストショップで | 未。R3-11 で、ID 指定取得の非会員の顧客は「読めない」として push intent の紐づけを断る（エクスポートは会員で作るので、非会員なら ID の打ち間違いの可能性が高い）。無視されるなら、エクスポートで作った顧客を紐づけられない（§10.2「R3-11 の実装」） |

確定したら本表と該当計画ドキュメント（Capabilities値等）を更新すること。

**カラーミー顧客APIの補足（F1-0で判明、要検証事項外）**: `customers.json` レスポンスには法人名`hojin`・部署`busho`フィールドが存在し実データでも値が入る場合があるが、管理画面の標準「顧客登録」フォームにはこの2項目の入力欄がない（CSV一括登録等の別経路でのみ設定可能と推測）。F1-3のCustomerTransformer実装時に、hojin/bushoがnullでも異常とせず正しくマッピングすること。

## 10. 無料版制限・Pro版ライセンス設計（D14〜D17・D27〜D31）

### 10.0 無料版と Pro の境目（D27・2026-10-09）

**この節が §10.1〜§10.3 の無料版の上限に関する記述より優先する。** §10.1〜§10.3 は D27 より前の決定と、現行コード（R3-6 の実装まで）の記録として残す。

**経緯**: R3-3（readme）で、wordpress.org のガイドライン 5（トライアルウェアの禁止）と D15 の適合性を R3-4 の要判断として申し送った。2026-10-09 にガイドラインを確認した:
- 本文（Detailed Plugin Guidelines 5）: 「支払いやアップグレードでしか使えない、制限・ロックされた機能を含めてはならない」「試用期間や使用量の上限（quota）に達した後に機能を止めてはならない」。
  有料のコードは wordpress.org の外で配るアドオンに置くことを勧めている。ガイドライン 6 は、中身のある外部サービス側の有料・上限は認める（ライセンスを確かめるだけのサービスは不可）。
- 審査チームの記事（make.wordpress.org/plugins、2018-08-23）: 使用量を恣意的に制限してアップセルする試用版は認めてこなかった（画像の枚数で縛る例）。
- D15 は、無料版に移行の全機能と累計の上限（`LimitPolicy`）を持たせ、Pro がフィルター（`cbjp/limits/*`）で外す作りで、本文の「quota に達した後に機能を止める」に当たる。
  無料版の readme の「Free version limits」の節（R3-3）もその根拠になる。承認後に指摘されて公開停止になると、使っている店舗が更新を受け取れなくなる。

**決定**:

| | 無料版（wordpress.org） | Pro アドオン（自社サイトで配布） |
|---|---|---|
| 商品関連（カテゴリ・タグ・商品・バリエーション・在庫・画像） | 取込み・エクスポート・dry-run を件数無制限（商品画像のアップロードは D24 のベータのまま） | — |
| 顧客・受注・クーポン | コードを同梱しない | dry-run・取込み・エクスポート（受注のエクスポートは D24 のベータのまま）。~~ライセンスが無い間は各 100 件まで（試用）、ライセンスで無制限~~ → D30: キーを有効化していない Pro は dry-run だけ（件数無制限）、取込み・エクスポートはキーを有効化したサイトで行う（§10.7） |
| 付帯機能 | — | パスワード設定メール（D28・§10.5）、301 リダイレクト CSV（D17） |

無料版で守ること:
1. 件数・期間の上限、上限を外すためだけのフィルター、ライセンスの確認を無料版に置かない。新しい機能を足すときも同じ。
2. 押せない Pro のボタン・灰色の選択肢を置かない。Pro への案内はリンク程度にし、出し続ける通知は閉じられるようにする（ガイドライン 11）。
   「払えば同梱の機能が使える」と読める文を画面・readme に書かない（ガイドライン 9）。
3. Pro のコード（顧客・受注・クーポンの処理、~~試用の上限~~、ライセンス）は Pro アドオンにだけ置き、無料版は拡張点を出す。~~試用の上限は~~ キーの確認と、キーが無い間の dry-run だけの制限（D30）は Pro のコードだけが持つ（ガイドラインは wordpress.org で配るプラグインにだけ掛かる）。
4. 公開後に無料版の機能を Pro へ移さない（利用者から機能を取り上げることになる）。境目の変更は v1.0 の公開（R3-4）より前に済ませる。

**採らなかった案**:
- 無料版に受注・顧客の上限を置く（D15 の 10 件、2026-10-09 にユーザーが検討した 100 件とも）: 件数によらず「quota に達した後に機能を止める」に当たる。
- 1 回の実行ごとの件数制限: 使用量を制限してアップセルする形に変わりがない。
- 無料版の機能をすべて無制限にし、Pro はまだ作っていない機能だけで売る: Pro を買う理由が弱い。
- wordpress.org に出さない（自社サイト・GitHub で配る）: ディレクトリからの流入・translate.wordpress.org・利用者の信頼を失う。

参考: 同じ分野の FG Magento to WooCommerce（wordpress.org）は、無料版が商品・カテゴリ・画像・在庫、Premium が顧客・受注・クーポン・リダイレクトなどという分け方をしている（2026-10-09 確認）。

**D14・D15 への影響**: D14 のライセンス形態（移行プロジェクトライセンス・価格・期限）は変えない。「dry-run は全量無料」「返金保証なし（無料版で事前検証可能）」は、顧客・受注・クーポンについては Pro の試用で事前検証する形に変わる。
D15（無料版のサンプル上限）は廃止し、§10.2 の仕組み（`LimitPolicy`・`SampleSelector`・`ExportSampleSelector`・サンプルのクリーンアップ）は Pro の試用の仕組みの候補として Pro へ移す（使うかは Pro の設計で決める）。
→ **R3-6a で無料版から削除した**（Pro へは移していない。Pro の試用で要るなら git の履歴〔R3-6a より前の `plugins/cart-bridge-jp/includes/Sync/`〕から戻す）。
→ **D30（2026-10-11）で Pro の試用をやめた**: 顧客・受注・クーポンは、キーを有効化していない Pro の dry-run で事前検証する。§10.2 の仕組みは戻さない（§10.7）。

**決め残し（R3-6 の計画で決める）**:
1. ~~アダプタの顧客・受注・クーポンの読取り・変換・送信（`PlatformAdapter` の `fetch_customers`・`fetch_orders`・`fetch_coupons`・`fetch_latest_orders`・`fetch_*_by_remote_id`・`push_customer`・`push_order`・`push_coupon` と `ColorMeAdapter` の変換器）を、
   無料版に残して Pro が呼ぶ形にするか、Pro へ移すか。無料版で使われないコードを残すと、審査で同梱された Pro の機能と読まれうる。インターフェースの形は R3-4 の凍結（D20）の前に決める。~~
   → **決定（2026-10-09）: Pro へ移す**。`PlatformAdapter` から顧客・受注・クーポンのメソッドを外し、`ColorMeAdapter` の顧客・受注・クーポンの変換器も Pro へ移す。
   Pro が ASP の API を呼ぶための拡張点（認証済みのクライアントの渡し方など）を無料版に設ける。形は R3-6 の計画で決める（凍結の前）。v2.0・v3.0 の BASE・MakeShop の顧客・受注・クーポンも Pro で実装する。
   → **R3-6c1（2026-10-10）**: Pro に専用のアダプタ層（`CommerceAdapter`。プラットフォームごとに 1 つ）を作り、ColorMe は `ColorMeAdapter::api()` を使う（下の「R3-6c1 の実装」）。
2. Pro が実体の種類を足す拡張点の形（Woo の Writer・Reader の登録、ジョブの実体一覧、Import/Export タブの選択肢）。
   → **決定（2026-10-10、R3-6b の計画）**: 実体の種類（`Entities\EntityType`）のレジストリと `cbjp/entity_types/register` フィルター。商品系も含め
   全実体を同じレジストリに載せる（無料版の商品系は内部で登録し、顧客・受注・クーポンは無料版自身もこのフィルターから登録する）。
   画面は REST の宣言（`GET /connections` の `entities`、`GET /settings/mappings` の `kinds` 等）から描き、Pro は JS を持たない。
   Pro が ColorMe の API を呼ぶ口は `ColorMeAdapter::api()`（`ColorMeApi`）。詳細は下の「R3-6b1 の実装」。
3. 無料版に残すもの・Pro へ移すものの振り分け: ツール（サンプルのクリーンアップ、リンク再構築〔商品は SKU・顧客は email・受注は注文番号〕、県コード修復〔顧客・受注の住所〕）、
   Mappings タブ（決済・配送・注文ステータスは受注用）、検証レポートの受注金額の突合、D25 の顧客・受注・クーポンの判定（`EntityOrigin`）、エクスポートのベータ（受注は Pro、商品画像は無料版）。
   サンプルのクリーンアップ後の再エクスポートで重複する件（backlog `r3-3-readme-v1/R1-X1`）は、クリーンアップをどちらに置くかで扱いが変わる。
   → **一部決定（2026-10-09、R3-6 の計画）**: **サンプルのクリーンアップは無料版から削除する**（サンプルが無くなり、本移行前のリセット・サンプルの選び直しという役目が無い。
   backlog `r3-3-readme-v1/R1-X1` は機能ごと無くなり解消。Pro の試用で要るかは Pro の設計で決める〔D30 で試用をやめたので要らない〕）。**県コード修復は廃止する**（対象は v0.1.0〜2026-09-15 に取り込んだ
   検証サイトだけで、どのリリースにも含まれていない。該当サイトは R3-6a より前の main で修復しておく。Pro へ移す手間を省く）。どちらも R3-6a で削除した。
   リンク再構築の顧客・受注・クーポン、Mappings タブ、検証レポートの受注金額、`EntityOrigin`、受注エクスポートのベータは R3-6b/c の計画で決める。
   → **決定（2026-10-10、R3-6b の計画）**: リンク再構築の顧客・受注・クーポン（`link_sources()`）、Mappings タブの決済・配送・注文ステータス（`mapping_kinds()`）、
   検証レポートの受注金額（`remote_amount()`・`local_amount_summary()`）、D25 の顧客・受注・クーポンの判定（`is_linked_by_export()`）、受注エクスポートのベータ
   （`is_export_beta()`）は**すべて実体の種類に付けて Pro へ移す**（R3-6c で `Entities/Commerce/` ごと。R3-6c1 で移した）。カテゴリのマッピング（エクスポートの `category_map`）・
   商品画像のベータは無料版に残る。
4. ~~試用 100 件の数え方と選び方（エンティティごとの累計か、最新の受注から選ぶか）。Pro の設計で決める。~~
   → **D30（2026-10-11）で解消**: 件数の試用をやめ、キーを有効化していない Pro は dry-run だけにした（§10.7）。
5. Pro への案内（リンクの置き場所と文言。`cbjp/limits/pro_url` を残すか）。
   → **一部決定（2026-10-09）**: `cbjp/limits/pro_url` は上限の案内（`LimitsUpsellNotice`）と一緒に R3-6a で削除した。置き場所と文言は R3-6d で決める。
   → **決定（2026-10-11、R3-6d の計画）**: readme だけで案内する（Description の 1 文と FAQ 1 件。「このプラグインは顧客・受注・クーポンを移さない。別のアドオン Cart Bridge JP Pro が移す」）。
   販売サイトの URL は Pro の公開準備で FAQ に足す（`ReadmeTest` が版 1.0.0 以上で URL の無い FAQ を止める）。→ R3-4b（2026-10-14）で `https://wc.artws.info/` を入れた（→ 誤りで、正しくは `https://wc4jp-pro.work/`（2026-12-24 ユーザー訂正。issue #158））。管理画面には出さない（ガイドライン 11 の通知・押せない UI を作らない）。下の「R3-6d の実装」。
6. ~~Pro の公開時期: 無料版 v1.0 だけでは顧客・受注を移せないため、v1.0 と同時に Pro を出すか。~~
   → **決定（2026-10-09）: v1.0 と同時に出す**。公開に必須とする Pro の範囲（試用・ライセンス〔WooCommerce API Manager〕・販売サイト・パスワード設定メール〔D28〕・301 リダイレクト CSV）は R3-6 の計画で決める。
   → **決定（2026-10-09、R3-6 の計画）**: 公開に必須とするのは、顧客・受注・クーポンの移行・試用（各 100 件）・ライセンスと更新配信（と販売サイト）。
   パスワード設定メール（D28）と 301 リダイレクト CSV（D17）は公開の後に出す。
   → **2026-10-13 決定**: パスワード設定メール（D28）は v1.0 に含め、Pro の v1.0 と同時に出す（R3-10。§10.5）。301 リダイレクト CSV（D17）は公開の後のまま。
   → **D30（2026-10-11）**: 試用（各 100 件）は「キーを有効化していない Pro は dry-run だけ」に置き換えた。購入前の配布（0 円の注文）も公開に必須の範囲に入る。期間で絞る取込み（D31）は v2.0。
7. 0.1.0（GitHub Release）で顧客・受注を取り込んだサイトが無料版を更新したときの扱い（取り込んだデータは Woo に残るが、無料版からは再取込みもツールも使えなくなる）。
   → **決定（2026-10-11、R3-6d の計画）**: readme の changelog と `== Upgrade Notice ==` で知らせる（0.1.0 は同じスラッグ・フォルダ〔`cart-bridge-jp/`〕なので、wordpress.org の公開後は更新画面に通知が出る）。
   データの移行・修復の処理は足さない（県コード修復は決め残し 3 で廃止済み）。下の「R3-6d の実装」。
8. Pro が使ってよい無料版のクラス・フックの範囲（D29）。公開後に互換を保つ範囲になる。
   → **決定（2026-10-10、R3-6b の計画）**: 下の「Pro が使ってよい無料版の API」。R3-6c で Pro へ移すファイルが参照する無料版のクラスから洗い出した。
9. ~~無料版が要求する OAuth のスコープ: 受注・顧客・クーポンにだけ使うスコープを無料版が要求し続けるか、Pro が足す形にするか。~~
   → **決定（2026-10-09、R3-6 の計画）**: 無料版は `read_products write_products` だけを要求し、Pro が有効なときに `read_sales write_sales read_shop_coupons` を足す
   （要求したスコープを記録し、足りない接続には再接続を促す）。使わない個人情報への権限を無料版が求めない。R3-6c で実装する。
   → R3-6c を 2 PR に分けた（2026-10-10）ので **R3-6c2** で実装する（R3-4 の前に必須）。
   → **R3-6c2 で実装した**（2026-10-10。下の「R3-6c2 の実装」）。記録するのは付与されたスコープ（トークン応答の `scope`）で、記録の無い既存のトークンは旧版の 5 つを持つとみなす。

#### R3-6 の分け方（2026-10-09、R3-6 の計画で決定）

| PR | 内容 |
|---|---|
| R3-6a | 無料版から件数の上限・サンプル・Pro 案内と、役目を終えたツール（サンプルのクリーンアップ・県コード修復）を外す。全実体が件数無制限になる（顧客・受注・クーポンも R3-6c まで一時的に無制限。未公開の main なので許容） |
| R3-6b | 無料版の中で拡張点を作り、顧客・受注・クーポンを拡張点経由の登録に作り替える（動作は変えない）。決め残し 2・8 と 3 の残りを決める。**2 PR に分けた**（2026-10-10）: R3-6b1＝backend（レジストリ・警告とマッピングの登録・REST の宣言・ColorMe の口・API の一覧）、R3-6b2＝frontend（画面を REST の宣言から組み立て、文言のフィールドをサーバーへ移す） |
| R3-6c | 顧客・受注・クーポンを Pro へ `git mv` する（`PlatformAdapter`・`Capabilities` から外す、OAuth スコープの分割〔決め残し 9〕、`CLAUDE.md` の原則 7 の書き換え）。**2 PR に分けた**（2026-10-10）: R3-6c1＝移動（Pro のアダプタ層・無料版の汎用化・境目のテスト・原則 7）、R3-6c2＝OAuth スコープの分割（決め残し 9。R3-4 の前に必須） |
| R3-6d | readme・スクリーンショット・i18n を新しい範囲に書き直す。Pro への案内（決め残し 5）、0.1.0 のサイト向けの changelog（決め残し 7。取込みの上限が無くなったこと、顧客・受注・クーポンが Pro へ移ったこと、0.1.0 で取り込んだ顧客・受注の県が 23 県で誤っていること） |

R3-6 の後に Pro の公開準備（試用・ライセンス・更新配信・Pro の翻訳・`Update URI`・販売サイト）のタスクを `docs/10` に起こす（中身は R3-6c の後に計画する）。
→ **2026-10-11 に R3-8a〜d として起こした**（D30 で試用をやめた後の範囲。§10.7）。

#### R3-6a の実装（2026-10-09。ブランチ `feat/r3-6a-remove-free-limits`）

- **削除したもの**: `Sync\LimitPolicy`・`SampleSelector`・`SampleSet`・`ExportSampleSelector`・`ExportSampleSet`、`Woo\Tools\SampleCleanup`・`CleanupNotPermittedException`・
  `PrefStateRepair`・`RepairInterruptedException`、REST の `GET /limits`・`GET|POST /tools/sample-cleanup`・`GET|POST /tools/repair-states`、フィルター `cbjp/limits/{entity}`・`cbjp/limits/pro_url`、
  `PlatformAdapter::fetch_latest_orders()`（と `ColorMeAdapter` の実装・探索窓の補助。D20 の凍結前なので `AbstractPlatformAdapterTest::BASELINE` からも外した）、
  `AddressMapper::uses_pref_id_scheme()`（県コード修復だけが使っていた）、管理画面の `LimitsUpsellNotice`・`upsell-breakdown`・`cleanup-gate`・`repair-messages`、Tools タブのクリーンアップと県コード修復のカード。
- **変えたもの**: `JobManager` は全エンティティをカーソル走査する（サンプルの ID 指定取得・サンプル商品からの在庫の導出・review の絞り込みが無くなった）。コンストラクタから `LimitPolicy` を外した。
  `Importer::run_page()` から `$limit_policy`・`$sample`、`Exporter::run_page()` から `$limit_policy`・`$only_local_ids`、`Sync\WooReader::read()` から `$only_local_ids` を外した
  （位置引数が詰まる。外部コードは呼んでいない）。`Woo\Reader\EntityReader::query()` の ID 指定は、テストがフィクスチャを絞るのに使う汎用の絞り込みとして残した（`WooReader` は常に null を渡す）。
- **残したもの**（汎用。Pro の試用が使いうる）: `MappingRepository::count()`・`find_page()`・`delete_for_platform()`、`PushIntentRepository::count()`・`delete_for_platform()`、totals の `unchanged`
  （`skipped` のうち既に移行済みで書かなかった件数。画面では今は使っていない）、`WarningCode::indicates_kept_by_link_direction()`、`ProductReader::EXPORTABLE_*`、
  `PlatformLock::TTL_LONG`（3600 秒。根拠を残る区間で書き直し、値は変えない）。
- **旧版が残すデータ**: option `cbjp_sample_{platform}`・`cbjp_export_sample_{platform}` と、県コード修復が書いた監査用のメタ `_cbjp_state_repaired`（顧客の user meta と受注の order meta）は消さない（害が無く、データを消す設定〔`cbjp_delete_data_on_uninstall`。UI は R3-5〕でアンインストールすれば `cbjp_%` の option は消える。メタはアンインストールでも残る既存の扱いと同じ）。
- **画面の文言**: Import タブの「Preview (dry run, no limit)」→「Preview (dry run)」、実行の確認と Export タブの警告から「up to the current plan's limits」を外した。検証レポートの案内から無料版の上限とサンプルのクリーンアップに触れる文を外した。
- **readme**: 「Free version limits」の節と FAQ「What does the free version migrate?」を外し、Tools の箇条・dry run の「no limit」・スクリーンショット 5 のキャプションを直した。
  `ReadmeTest` は上限の照合をやめ、上限の節・「(up to N)」「limited to N」が readme に戻ったら落ちるようにした。スクリーンショット 2・4・5 を撮り直した（文言・Tools タブが変わったため）。
- **テスト**: 上限・サンプル・クリーンアップ・県コード修復のテストを外し、旧上限を超える件数（商品 55・顧客 12・受注 12、エクスポートの商品 51・クーポン 12）を全件処理することと、
  旧版の `cbjp/limits/*` を足しても絞られないこと（上限を再び足す退行の検出）を `JobManagerTest`・`JobManagerExportTest` に足した。
- **確認**: 品質チェック一式、dev サイトで mock アダプタ（`mockv`）の import（顧客・受注 12 件ずつ）と export（商品 74 件）が全件書かれ・送られること、削除したルートが 404 になること。
  検証スキルの `partial-push` の例は、サンプルの固定の代わりに「ほかの商品を先に仮の remote_id で結んで更新経路に回す」形に書き換えて通した。

#### 実体の種類の拡張点（R3-6b1、2026-10-10。ブランチ `feat/r3-6b1-entity-type-registry`）

**目的**: 顧客・受注・クーポンを Pro へ移す（R3-6c）前に、実体ごとの分岐（以前は `JobManager::ENTITY_ORDER`・`Importer::fetch_page()`・`AdapterPlatformWriter`・
Writer/Reader のファクトリ・`EntityOrigin`・`MappingRebuilder`・`LocalEntityLookup`・`PushIntentResolver/Presenter`・`VerificationReport`・`DryRunLabel`・
`Exporter::PUSH_INTENT_ENTITIES`・`RestController::ENTITY_TYPES`/`SETTINGS_MAP_KEYS`・`WarningCode`/`WarningCatalog` の約 20 箇所）を 1 つの登録の口に寄せる。**動作は変えない**
（既存のテストを 1 行も変えずに通し、dev サイトで main と同じ結果になることを確かめた）。

**形**（`includes/Entities/`）:
- `EntityType`（abstract class。Pro が継承）: 抽象は `key()`・`label()`・`position()` だけ。ほかは既定実装つき（取込み〔`supports_import`・`fetch_page`・`writer`〕、
  エクスポート〔`supports_export`・`is_export_beta`・`reader`・`push`・`records_push_intent`〕、push intent〔`fetch_by_remote_id`・`describe_local`〕、
  D25〔`is_linked_by_export`〕、ツール・検証〔`link_sources`・`existing_local_ids`・`remote_amount`・`local_amount_summary`・`dry_run_label`〕、
  警告〔`warning_flags`・`describe_warning`〕、マッピング〔`mapping_kinds`〕）。既定は「その種類では扱わない」で、`push()` は以前の既定のアームと同じ
  `ENTITY_NOT_SUPPORTED` のスキップ。`fetch_by_remote_id()` は `UnsupportedOperationException`（push intent の解除は LINK_UNSUPPORTED。以前は登録の無い種類が
  REMOTE_NOT_FOUND で、LINK_UNSUPPORTED はクーポンだけだった。R3-6b1 でも登録の無い種類は REMOTE_NOT_FOUND のままで〔R3-11 で 409 TYPE_UNAVAILABLE に変え、not_created も断り一覧から外した。§10.2「R3-11 の実装」〕、LINK_UNSUPPORTED になるのは上書きしない登録済みの種類
  〔category・tag・stock・review。push intent を残さないので実害なし〕）。`existing_local_ids()` は null（確かめられない）。null・空配列など正常な結果と区別できない値を
  既定にしない（D20 と同じ）。`LocalEntityLookup::existing_ids()` は種類の `existing_local_ids()` を呼ぶ形になり、種類でない `variant` には空を返す（呼び出し元なし）。
- `EntityTypeRegistry`: 無料版の種類（category 10・tag 20・product 30・stock 60・review 80）＋ `cbjp/entity_types/register` の登録（顧客 40・受注 50・クーポン 70。
  **位置は公開の契約**。参照先を先に移すため）。フィルターの戻り値は検証する（原則 8）: `EntityType` でない要素・キーの形が違うもの〔DB の varchar(20) に入る
  `^[a-z][a-z0-9_]{0,19}$`〕・無料版のキーと `variant`〔商品の mapping が使う〕は外し、キーは配列のキーではなく `key()` で付け直す。重複は先勝ち。外したものは
  `_doing_it_wrong()`。`plugins_loaded` の途中に呼ばれた結果はキャッシュしない（Pro は優先度 20 で登録する）。登録した側は `reset_cache()` を呼ぶ。
  `importable()`/`exportable()` は外部の種類が例外を投げても「非対応」に倒す（`JobManager::start_run()` と `GET /connections` が共用。アダプタの `capabilities()` の
  失敗は、`start_run()` が絞り込みの前に読んで従来どおり run を始めない）。`is_export_beta()` の例外はベータ（既定で選ばない）に倒す。組み立て中に一覧を引かれたら
  （登録のコールバックが `has()` を呼ぶ等）無料版の種類だけを返す。警告の印の索引も、一覧と同じく `plugins_loaded` の後だけ保持する。
  LinkSource・MappingKind のキーは無料版の種類のものを先に確定し、外部の種類の同じキー・形の違うキー（LinkSource は種類のキーと同じ形）を外す。
- `WooServices`: Writer/Reader のファクトリの 1 回の組み立て（1 ページ）で種類をまたいで共有する依存（`MediaImporter` のページ内の記憶などを保つ）。
- `LinkSource`（abstract class）: リンク再構築が走査する Woo の実体。走査順は `position()`（category 10・tag 20・product 30・variant 40・coupon 50・customer 60・order 70）。
  1 つの LinkSource の走査が例外・形の違う結果を返したら、記録してその種類を飛ばす。取込み・エクスポートのページの中では、外部の種類の `remote_amount()`・
  `dry_run_label()` の例外を握って 0・空にし（1 件の異常でページを止めない）、Writer/Reader の組み立ての例外は記録してその種類を外す。
- `MappingKind`（abstract class）: `cbjp_settings_{platform}` の `{key}_map`。カテゴリは商品の種類、決済・配送・注文ステータスは受注の種類が持つ。
  ASP 側の候補は今は `PlatformAdapter::mapping_candidates()` を REST が 1 回だけ呼んで kind のキーで引く（kind が ASP の候補を持つ形は R3-6c で決める）。
- `WarningText`・`WarningFlag`: 顧客・受注・クーポンの警告コードの判定の印（`export_blocking`・`unresolved_reference`・`mapping_required`・`pending_export`・
  `reference_unresolved`・`pending_import`）とカタログの文言は種類が持つ（`Entities/Commerce/*Warnings`）。`WarningCode` の判定は無料版の一覧と登録された印の和。
  **無料版のカタログが説明するコードへの外部の印は無視する**（外部の種類が無料版の警告の扱いを変えない）。CSV の `note` の `reference_pending_import` は、無料版のコードは
  一覧から導き、登録されたコードは `pending_import` の印があるものだけ（受注の `ORDER_LINE_VARIATION_UNMATCHED` に注記を付けない R3-0n の扱いを保つ）。
  カタログは「行の種類 → 無料版 → ほかの種類」の順に引き、説明を保持しない（CSV はユーザーの言語に切り替えて書くため）。例外を投げる種類は「説明なし」。
  定数は R3-6c まで `WarningCode` に残す。

**登録**: 無料版の顧客・受注・クーポンは `Entities/Commerce/`（`CustomerType`・`OrderType`・`CouponType`、その警告・LinkSource・MappingKind）にまとめ、
`Core\Plugin::boot()` が `CommerceEntityTypes::register` を `cbjp/entity_types/register` に足す。**R3-6c でこのディレクトリと登録を Pro へ移す。**
今は `PlatformAdapter` の `fetch_customers()` 等と既存の Writer/Reader を呼ぶ。→ **R3-6c1 で Pro へ移した**（下の「R3-6c1 の実装」）。

**ColorMe の口**: `ColorMeAdapter::api()` が返す `ColorMeApi`（認証済みのクライアントと、一覧のエンベロープ・`meta.total`・カーソル・ID 指定取得〔404→null〕・
行ごとの変換失敗の記録）。アダプタ自身もこれを通す（本体は移しただけ）。`client()` は呼ぶたびにトークンを読む。`ColorMeAdapter::is_premium_plan()` も public にした
（Pro が受注のエクスポートの可否を決めるのに使う）。受注の変換器・`HISTORY_FLOOR` はアダプタに残る（R3-6c で Pro へ。R3-6c1 で Pro の `ColorMeCommerceAdapter` へ移した）。

**通貨**: 対応 ASP の金額の通貨は `Support\Money::PLATFORM_CURRENCY`（JPY）。無料版の検証レポートが受注の Writer に依存しないよう `OrderWriter` から移した
（`OrderWriter::PLATFORM_CURRENCY` は別名として残す）。

**REST・画面のデータ**（R3-6b1 は文言でないフィールドだけ。既存のフィールドは変えない）: §6 の表の `GET /connections` の `entities`、`/settings/mappings` の `kinds`
と登録の無いキーの保持、`/runs/{run_id}/report` の `entity` の検証。管理画面の `cbjpAdmin.entityLabels`（種類と LinkSource の表示名）。
画面がこれらを使うのは R3-6b2。

**互換方針**: `EntityType`・`MappingKind`・`LinkSource` は Pro が継承する。v1.0.0 公開後はシグネチャを変えず、新しいメソッドは既定実装つきで足す（D20 と同じ）。
`EntityTypeContractTest` が公開シグネチャ（継承する基底クラスは protected も）と抽象メソッドの一覧を BASELINE で固定する（`WooServices`・`ColorMeApi` も）。
~~R3-4 で `AbstractPlatformAdapterTest` と一緒に固定の扱いを見直す。~~ → R3-4a（2026-10-13）で見直し、変えなかった: 抽象メソッドの一覧（`ABSTRACT_METHODS`）は最初からリテラル配列で
（固定した後の `AbstractPlatformAdapterTest::v1_method_names()` と同じ形。抽象メソッドを足すと失敗する）、BASELINE も完全一致で比べる（足すにも BASELINE の追記が要る）。公開後は既存のエントリを書き換えない（レビューで確かめる）。

**Pro が使ってよい無料版の API**（決め残し 8。公開後に互換を保つ範囲。**R3-6c1 で更新した**。Pro の `FreeApiSurfaceTest` がクラス単位で照合する）:
- 拡張点: フィルター `cbjp/adapters/register`・`cbjp/entity_types/register`、`AdapterRegistry`・`EntityTypeRegistry`（`reset_cache()` を含む）、`Adapters\OAuthScopes::add()`（R3-6c2。接続先の認可に足すスコープの宣言。ColorMe の既知のスコープだけが要求に入る）、
  `Entities\EntityType`（R3-8b で `dry_run_only_reason( PlatformAdapter ): ?string` を足した。既定 null＝制限なし。§10.7「R3-8b の実装」）・`MappingKind`（R3-6c1 で `platform_candidates( PlatformAdapter ): ?array` を足した。既定 null＝アダプタの `mapping_candidates()` のキーで引く）・
  `LinkSource`・`WarningText`・`WarningFlag`・`WooServices`（`mappings()`・`product_resolver()`・`method_map()`。`media()`・`variations()` は無料版の内部用）、
  `Woo\Tools\Link\PostLinkSource`・`TermLinkSource`
- 起動: 定数 `CBJP_EXTENSION_API_VERSION`（整数。R3-6c1 で 1、R3-6c2 で 2、R3-8b で 3、R3-10 で 4、R3-11 で 5）。Pro は `CBJP_PRO_REQUIRED_EXTENSION_API` 未満なら起動せず、無料版の更新を促す。
  無料版が読み込まれているかは `Core\Plugin` の有無で見る（`cbjp_pro_bootstrap()`）
- 型・契約: `Canonical\CanonicalModel`・`Concerns\{ChecksumTrait, RemoteIdFromExtrasTrait}`、`Adapters\{PlatformAdapter（読取）, Capabilities（読取）, Cursor, Page, PushResult, PartialPushException,
  UnsupportedOperationException, RemoteEntityUnreadableException（R3-11。ID 指定取得で接続先が返した項目を読めない。null は 404 だけ）}`、`Sync\WriteResult`、`Woo\Writer\{EntityWriter, ValidationResult}`、`Woo\Reader\{EntityReader, ReadItem, ReadPage}`
- 補助: `Sync\MappingRepository`、`Sync\JobHistory`（R3-10。`jobs()` でジョブの行の値をそのまま読む。判定はしない。§10.5「R3-10 の実装」）、`Woo\WarningCode`（無料版の定数・`split()`・`with_detail()`・`indicates_*()`。R3-6c1 で `indicates_order_reference_unresolved()` を
  `indicates_reference_not_found()` に改名）・`Woo\WarningCatalog`（`SEVERITY_*`）、`Support\{Money, Logger, ApiException, RateLimitExhaustedException}`、
  `Woo\Support\{Value, MethodMap（R3-6c1 で汎用の読取り `lookup()`・`reverse_lookup()` を public にした）, ExtrasMeta, EntityOrigin（`post_linked_by_import()`・`blocks_import()`・`is_linked_by_export()` 等の汎用の判定）,
  TaxClass, VariationAxisResolver, ProductResolver, PlatformOwnership, HtmlText}`、`Woo\Tools\LocalEntityLookup`（汎用の `existing_ids()`・`existing_posts()`・`existing_terms()`・`existing_comments()`）
- ColorMe: `ColorMeAdapter::api()`・`is_premium_plan()`・`granted_scopes()`（R3-6c2）、`ColorMeApi`、`ColorMeClient`、`Adapters\ColorMe\Transform\Cast`
- R3-6c1 で一覧から外した（顧客・受注のコードなので Pro へ移した。無料版に顧客・受注・クーポンのコードを残さない）: `Canonical\{CanonicalCustomer, CanonicalOrder, CanonicalCoupon}`、
  `Woo\Support\AddressMapper`、`LocalEntityLookup::existing_users()`・`existing_orders()`・`summarize_orders()`、`EntityOrigin` の顧客・受注の判定、
  `MappingCandidates` の決済・配送・ステータス、`MethodMap` の決済・配送・ステータスの読取り（Pro の `OrderMethodMap`・`OrderMappingCandidates`・`CommerceLookup`・`CommerceOrigin`）
- 確認の限界: `FreeApiSurfaceTest` はクラス単位（`use`・完全修飾名・クラス名だけの文字列。`use` のグループ構文・別名は接頭辞の名前空間が一覧に無いので落ちる側に倒れる）で、
  メソッド（`WooServices::media()` を使わない等）はレビューで守る。フィルター名・定数の参照、文中に埋め込んだクラス名は見ない

#### R3-6b2 の実装（2026-10-10。ブランチ `feat/r3-6b2-entity-driven-ui`）

**目的**: 管理画面から実体の名前（`'order'` など）と受注向けの文言を外し、R3-6b1 の REST の宣言から組み立てる。Pro は JS を持たない（決め残し 2）ので、
Pro が登録する種類はサーバーの宣言だけで画面に出る。**選べる種類・既定の選択・判定は変えない**（文言の一部だけが変わる。下記）。

**サーバーに足した文言・印**（どれも外部の種類の例外を握って既定に倒す。原則 8）:
- `MappingKind`: `label()`（節の見出し。**抽象**。v1.0 前なので足せる。継承しているのは無料版の 4 種類だけ）と、既定実装つきの `description()`・
  `source_heading()`/`target_heading()`（既定は向きに応じた「WooCommerce value」「Platform value」）・`unmapped_label()`（`— Unmapped —`）・`no_targets_help()`。
  4 種類の英文は `MappingSettings.tsx` の `sectionConfig()` から msgid を変えずに移した（訳はそのまま残る）。`import_notice()` の docblock に、案内の文が前提にする扱い
  （未設定でも取り込み・警告・設定後の次の取込みで更新）を書いた。
- `GET /settings/mappings` の `kinds` に `entity`（持ち主の種類。`EntityTypeRegistry::mapping_kind_entries()`）と上の文言。読めない kind は `applies`・`import_notice` を偽にして文言を空にする。
  kind ごとの評価は `RestController::describe_mapping_kind()` 1 つにまとめ、`mapping_notice` の判定も同じものを使う（文言だけ壊れた kind で、候補を取得するのに案内が出ない食い違いを避ける）。
  決済・配送の説明には、受注のエクスポートでも同じマッピングを逆引きに使うこと（`MethodMap::reverse_lookup()`）を足した（以前は Mappings タブの冒頭の文にあった）。
- `EntityType::export_description( PlatformAdapter ): string`（既定 ''）。受注は「Creates orders (sales) in the connected shop.」。`entities.export[].description`。
- `entities.import[].mapping_notice`: その種類の kind に `import_notice()` かつ `applies_to()` のものがあるか（Import タブが、候補の取得〔ColorMe は API 3 本〕の前に知るため）。
  `/connections` がマッピングの種類を読むようになったので、読めない種類の `_doing_it_wrong()` がこのルートでも出る。
- `describe_local()` の戻り値に `summary`（画面の 1 行）。`PushIntentPresenter` は文字列でなければ ''、実体が無ければ ''。`details` は残した。
- `MappingRebuilder::run()` の応答に `skipped`（走査に失敗して飛ばした LinkSource のキー。backlog `r3-6b1/R1-L6`）。

**画面**: `src/types.ts` の `ENTITY_ORDER` を外し（`EntityType = string`）、`ENTITY_LABELS` を `cbjpAdmin.entityLabels` を読む `entityLabel()`/`entityLabels()` に替えた。
選択肢は `entity-options.ts`（`importEntityOptions()`・`exportEntityOptions()`。キーの無い・重複した項目は捨て、`beta` は `false` のときだけ非ベータ）。
Mappings タブの節は `kinds` の `applies` から（0 件なら「設定するマッピングはありません」。R3-6c の後、カテゴリを作れる接続先に無料版だけでつないだとき。
ColorMe はカテゴリを作れないので、R3-6c の後もカテゴリの節が残る）、Import タブの案内は
`MappingNotice`（旧 `OrderMappingNotice`。`mapping-status.ts` の `importMappingGaps()` が選ばれた種類の kind ごとに数える）、Tools タブの件数は応答の `counts` のキー順と
`skipped` の警告、送信結果が未確認の一覧は `summary`、実行中の run の `entities` はキーの形（`^[a-z][a-z0-9_]{0,19}$`）だけで受け付ける。

**変わった文言**（受注・決済・配送を名指ししない形にした。スクリーンショットは R3-6d で撮り直す）: Mappings タブの冒頭、Export タブのマッピングの案内、
Import の本移行の確認（選んだ種類の表示名を並べる）、Import の未設定の案内（「`source_heading`: N 件中 M 件」と汎用の説明）、検証レポートの「order totals」→「totals」、
決済・配送の説明（エクスポートでの使い方の 1 文を足した）。

**変わった表示**（画面は種類の名前で並べ替えないので、サーバーの並びになる）: Mappings タブの節はカテゴリが先頭（種類の実行順で商品 30 ＜ 受注 50。以前はカテゴリが最後）、
Tools タブの件数は LinkSource の `position()` 順（クーポン 50 が顧客 60・受注 70 より前。以前は顧客・受注・クーポンの順）、Export タブはベータでない受注
（`BETA_ORDER_EXPORT` を宣言しないアダプタ）にも説明文が出る（以前はベータのときだけ）。実行中の run の `entities` もサーバーの順（画面には出していない）。

**確認**: 品質チェック一式、dev サイトで mock アダプタ（`mockv`。プレミアム相当の能力・決済と配送の候補）の `/connections`・`/settings/mappings`・`/push-intents`・
`/tools/rebuild-mappings` と、Mappings・Import・Export・Tools タブの表示（Import の案内が受注の選択に連動する、Export の Orders が Beta・既定で未選択・説明つき、
Tools の件数と、一時的に登録した走査に失敗する種類の警告）。撤去後に `inspect` が検証前と一致。

#### R3-6c1 の実装（2026-10-10。ブランチ `feat/r3-6c1-move-commerce-to-pro`）

**目的**: 顧客・受注・クーポンのコードを無料版から Pro アドオンへ移す（D27）。OAuth スコープの分割（決め残し 9）は R3-6c2。readme の書き直しは R3-6d。
**Pro を有効にしたときの振る舞いは変えない**（下の「振る舞いの証拠」）。

**移したもの**（`git mv`。相対パスを保つ。名前空間 `CartBridgeJP\Pro\…`・テキストドメイン `cart-bridge-jp-pro`）: `Entities/Commerce/*` → Pro の `Entities/`、
`Canonical\{CanonicalCustomer, CanonicalOrder, CanonicalCoupon}`、`Woo\Writer\{CustomerWriter, CustomerResolution, OrderWriter, OrderPrepared, OrderItemBuilder, CouponWriter, CouponPrepared}`、
`Woo\Reader\{Customer,Order,Coupon}Reader`、`Woo\Support\AddressMapper`、`Adapters\ColorMe\Transform\{Customer,Order,Coupon}Transformer`、それらのテストとフィクスチャ
（`customers.json`・`sales.json`・`sale_*`・`payments.json`・`deliveries.json`・`gift.json` ほか。匿名化ルールの README も Pro に置いた）。

**Pro のアダプタ層**（新規。`plugins/cart-bridge-jp-pro/includes/Adapters/`）: `CommerceAdapter`（§2 の後ろの段落）・`CommerceCapabilities`・
`CommerceAdapters`（`get( PlatformAdapter ): ?CommerceAdapter`・`get_required()`・`reset_cache()`。無料版のアダプタのインスタンスごとに `WeakMap` で保持し、
`cbjp/pro/commerce_adapters/register` の戻り値は callable か・`CommerceAdapter` か・`id()` が接続先と同じかを確かめ、例外は記録して「無し」にする。原則 8）・
`ColorMe\ColorMeCommerceAdapter`（`ColorMeAdapter` から顧客・受注・クーポンの取得・送信・変換器・`HISTORY_FLOOR`・決済と配送の候補を移した。本体は移しただけ。
注文ステータスの候補は固定の一覧）。種類（`CustomerType` 等）は `CommerceAdapters::get()` を引くだけで、プラットフォームで分岐しない。
受注の取込みは「アダプタがあれば可」（以前は全アダプタ必須の `fetch_orders()` だったので常に可）。

**無料版で汎用にしたもの**: `MappingKind::platform_candidates()`（`RestController::asp_mapping_candidates()` が種類ごとに try で呼び、null の種類だけアダプタの
`mapping_candidates()` を 1 回呼ぶ）、`MethodMap::lookup()`・`reverse_lookup()`（public。カテゴリの `mapped_asp_category_id()` は残した）、
`WarningCode::indicates_reference_not_found()`（`indicates_order_reference_unresolved()` から改名。判定は印だけ）、`VerificationReport` の登録の無い種類（`existing`・`missing` を null〔不明〕にし、
画面は「Not checked」と案内を出す。Pro を止めたサイトで過去の受注が全件 missing と出ないように。backlog `r3-6b1/R1-L8`）、`CBJP_EXTENSION_API_VERSION`。

**無料版から外したもの**: `PlatformAdapter` の 8 メソッド（`AbstractPlatformAdapterTest::BASELINE` も）、`Capabilities` の 5 引数と `BETA_ORDER_EXPORT`、`ColorMeAdapter` の顧客・受注・クーポン、
`WarningCode` の顧客・受注・クーポンのコード（Pro の `Woo\CommerceWarningCode`。`CURRENCY_MISMATCH` の `EXPORT_BLOCKING` の印は受注の種類が付ける）、
`Core\Plugin::boot()` の登録、`src/types.ts` の能力のフィールド、readme の FAQ の 3 件（Pro へ移った警告。残りの記述は R3-6d）。

**Pro の起動**: `Core\Plugin::boot()` が `CommerceEntityTypes::register` を `cbjp/entity_types/register` に足す。`cbjp_pro_maybe_boot()` は要件 → 無料版の拡張点の版
（`CBJP_EXTENSION_API_VERSION` が `CBJP_PRO_REQUIRED_EXTENSION_API` 未満なら起動せず、管理者に「Cart Bridge JP を更新して」の通知）→ オートロードの順に確かめる
（無料版の版の文字列は R3-4 まで 0.1.0 のままで比べられないため、整数の版を足した）。

**境目のテスト**: Pro の `FreeApiSurfaceTest`（Pro の PHP を `PhpToken` で読み、`CartBridgeJP\Pro\` 以外の `CartBridgeJP\` のクラスが上の一覧にあるか）、
無料版の `FreeScopeTest`（`PlatformAdapter` に顧客・受注・クーポンのメソッドが無い・`includes/` にその名前のクラスファイルが無い・`WarningCode` にそのコードが無い・
種類が登録されていない）、Pro の `CommerceAdapterContractTest`（既定実装が例外を投げ、候補は空）、`BootstrapTest`（古い無料版の通知）。

**振る舞いの証拠**: 移動の直前のコミットまで無料版の `DispatchCharacterizationTest`（警告の判定の表・CSV の note・カタログの文言のハッシュ `df668212…`・実行順）の期待値を保ち、
移動のコミットで同じ期待値のまま Pro の `CommerceDispatchCharacterizationTest` へ写して通した（判定の名前の改名は表のキーだけ）。無料版の `DispatchCharacterizationTest` は無料版のコードだけの
表・ハッシュに更新し、そのハッシュは Pro の有無で変わらない（dev サイトで確認）。混在していたテストは、無料版に商品系・汎用の部分（必要なら外部の種類 `Gizmo`）を残し、
顧客・受注・クーポンの部分を Pro の `Commerce*Test` へ分けた。

**変わった振る舞い**（意図したもの）: 検証レポートの登録の無い種類が「不明」になる（上記）。`cbjp/adapters/register` で足した外部のアダプタは、Pro の
`cbjp/pro/commerce_adapters/register` にも登録しないと顧客・受注・クーポンが出ない。ColorMe の注文ステータスの候補は、決済の取得に失敗しても出る（種類ごとに取得するため）。
Pro が無効なら REST の `/runs/{run_id}/report?entity=order` は 400（種類が登録されていない。backlog）、検証レポート・結果の表示名は種類のキー
（`order` など）になる（表示名は登録された種類から引く。backlog）。**Pro へ移した文字列（種類名・マッピングの節・受注などの警告の説明・push intent の要約）は
テキストドメインが `cart-bridge-jp-pro` になり、Pro の翻訳ができるまで日本語のサイトでも英語になる**（無料版の訳から外れた。Pro の i18n は「Pro の公開準備」。
main の ja の訳を引き継ぐ。backlog）。

#### R3-6c2 の実装（2026-10-10。ブランチ `feat/r3-6c2-oauth-scope-split`）

**目的**: 決め残し 9。無料版は商品のスコープ（`read_products write_products`）だけを要求し、Pro が有効なときに顧客・受注・クーポンのスコープ
（`read_sales write_sales read_shop_coupons`）を足す。付与されたスコープを記録し、足りない接続には再接続を促す。無料版だけのサイトは使わない受注・顧客への権限を求めない。

**無料版**:
- `ColorMeOAuth::scopes()`: `BASE_SCOPES` に、拡張が `Adapters\OAuthScopes::add( $platform, $scopes )` で宣言したものを加える。宣言の値は信用しない（原則 8）:
  `KNOWN_SCOPES`（swagger の表の 8 つ）に無い値（文字列でない値を含む）はその値だけ捨てて記録する（スコープは互いに独立で、要求しなかったものはそれを要る機能が使えないだけ。
  別の拡張の誤りで正しい拡張の分まで捨てない）。並びは `KNOWN_SCOPES` の順（Pro 有効時は旧 `SCOPE` と同じ文字列）。
  **フィルターにしない**: 当初はフィルター `cbjp/oauth/scopes` にしたが、フィルターの鎖は先に登録された別の拡張の例外・後の拡張の値の置き換えで途中から失われ、認可は Pro の分を
  要求しないのに Pro は足りないと判定して、`missing_scopes` も空で案内が出ないまま顧客・受注・クーポンが隠れる（PR #118 G1-3〔Codex〕・G3-B1〔Copilot〕。G1 では Pro を最後の
  優先度にしたが、先の例外は防げなかった）。宣言はデータで何も実行しないので失われない。宣言はプロセスの中だけ（静的。拡張は `plugins_loaded` で毎回宣言する）。
- **付与されたスコープの記録**: `exchange_code()` がトークン応答の `scope`（swagger の説明では応答に含まれる）を空白で分けて、`TokenStore::save_token_if_credentials_match()` の
  **トークンと同じ CAS** で payload の `scopes` に書く（別の書込みにすると、間に読んだ側が「記録なし」＝旧版と読み違える）。`scope` が無い・null なら要求したもの（RFC 6749 §5.1）、
  文字列でなければ `[]`（フェイルクローズ）。「要求したもの」は `authorize_url()` が認可の単位で控えた transient（リダイレクトは state ごと、OOB はコードを貼り付ける今のユーザーごと。
  10 分・一度きり）から読む（交換の時点で求め直すと、その間に拡張を有効・無効にしたとき実際の要求とずれる。PR #118 G1-1）。控えが無い・読めないときは `[]`。
  OOB はユーザーごとの 1 つの控えで、手動のリンクを取り直すとどの認可のコードが貼り付けられるか分からないので、まだ使っていない控えがあれば両方が要求したスコープだけを残す
  （どのコードでも実際に要求していないスコープを記録しない。PR #118 G2-1）。`TokenStore::granted_scopes()` は記録が無ければ null、壊れた記録（文字列のリストでない）は `[]`。
- **記録の無いトークン**（R3-6c2 より前の版が保存した。0.1.0・開発サイト）は旧版の 5 つ（`ColorMeOAuth::LEGACY_SCOPES`）を持つとみなす（`ColorMeOAuth::granted_scopes_in()`）。
  それより前の全版が 5 つを要求し、ColorMe の認可画面はスコープを選ばせないため。Pro を入れた既存サイトに再接続を求めない。無料版だけの既存サイトのトークンは受注の権限を持ったまま
  （再接続すると保存するトークンは商品の 2 つになるが、プラグインは古いトークンを失効させない〔失効の API を呼ばない〕。ColorMe 側で失効させるのは管理画面の「許可済みアプリ一覧」〔swagger の説明〕で、アプリ単位かトークン単位かは未確認なので、取り消した後は接続し直す。R3-6d の changelog で案内する。R3-6c2 review-loop R1-5）。
- `ColorMeOAuth::missing_scopes()`（接続済みのとき要求 − 付与。未接続・要再接続は空）を `GET /connections` の `missing_scopes` に出す（OAuth の接続ボタンを持たない接続先は空。
  `oauth_for()` は登録キーで選ぶので、`colorme` を mock などで置き換えたときに ColorMe のスコープを出さない。PR #118 G1-2）。
  `ColorMeAdapter::granted_scopes()`（Pro 用。未接続は null）。`CBJP_EXTENSION_API_VERSION` を 2 に上げた（Pro の `CBJP_PRO_REQUIRED_EXTENSION_API` も 2）。
- 画面: `missingScopes()`（`src/connection-scopes.ts`。`connected` が `true` の接続の、自前のプロパティの文字列だけ）が空でなければ、Connections の接続カードに警告
  （足りないスコープの名前と「〜に接続し直す」の案内）、Import／Export／Mappings タブに案内（`MissingScopesNotice`。一部の種類が出ない・動かないかもしれない理由と Connections タブへのリンク。
  種類の名前・Pro は挙げない）。未知のスコープの記録は `scopes()` の 1 回の呼び出しにつき 1 行（`GET /connections` はタブを開くたびに呼ばれる。review-loop R1-4）。
  接続（`connected`）の判定は変えない（スコープが欠けても商品系は使える）。

**Pro**: `Core\Plugin::boot()` が `CommerceAdapters::declare_oauth_scopes()`（同梱の接続先 → `ColorMeCommerceAdapter::OAUTH_SCOPES`）で無料版の認可に宣言する
（認可の要求と Pro の判定が同じ `OAUTH_SCOPES` から決まる。review-loop R1-3 で backlog に送ったずれを、PR #118 の G1-3・G3-B1 で bot が再指摘して閉じた）。同梱の ColorMe の組み立ては、接続済みのトークンに `OAUTH_SCOPES` が 1 つでも欠けていれば null
（`ColorMeCommerceAdapter::has_required_scopes()`）→ 顧客・受注・クーポンは取込み・エクスポートの選択肢に出ず、決済・配送・ステータスのマッピングの節も出ない。
未接続（要再接続を含む）は今までどおり組み立て、API の「未接続」の案内（push intent の `not_connected` など）に任せる。部分的な付与は全部欠けているのと同じ扱い（Pro は 3 つを一緒に要求する）。
組み立てない状態で取得・送信の入口（`CommerceAdapters::get_required()`。残った push intent の紐づけ・既存のジョブの Retry が届く）に来たときは、「扱えない」
（`UnsupportedOperationException`）ではなく `context['not_connected']` の `ApiException` にする（review-loop R1-1）: 扱えないと答えると push intent は「未作成」での解除へ
案内され、送信済みだった実体が再接続の後に重複して作られうる（D21-B）。`not_connected` にするのは**同梱の組み立てがスコープの不足で組み立てなかったときだけ**
（組み立てが `MissingScopesException` を投げ、`CommerceAdapters` のキャッシュが理由 `missing_scopes` を持つ。外部の登録が外した・失敗した「無い」は接続し直しても戻らないので
「扱えない」のまま。PR #118 G2-B1）。未接続の扱いなら 409「接続し直して」になり、Exporter も「送信前に止まった」と確定できる（409 の文言は「接続が無い・期限切れ・権限が足りない」を含む形にした。review-loop R2-2）。

**確認**: 品質チェック一式。ガード（記録なし → 5 つ・読めない `scope` → `[]`・`BASE_SCOPES` を外せない・未知の値の記録・並び・壊れた記録・Pro の判定と未接続・フィルター・画面の読み）を
変異で外してテストが落ちることを確かめた。dev サイトで Pro 有効／無効のそれぞれで、トークンの記録を商品の 2 つ・記録なし・5 つ・`[]` にしたときの `/connections` の `missing_scopes`・
`entities`・`/settings/mappings` の `kinds`、画面（接続カードの警告・Import／Export の案内）を見た（元のトークンを退避して戻し、同一を確認）。

#### R3-6d の実装（2026-10-11。ブランチ `feat/r3-6d-readme-free-scope`）

**目的**: 配布物の readme・Description・スクリーンショットを、R3-6a〜c2 の後の無料版（商品系だけ・件数無制限）に合わせる。決め残し 5（Pro への案内）と 7（0.1.0 のサイト）を決める。

**readme**（事実は実装から書いた。無料版が API で読むのは `shop.json`・商品・`categories.json`・`groups.json`、書くのは商品・オプション・バリエーション・在庫・画像〔Beta〕だけ）:
- 短い説明・Description: 商品データ（カテゴリ・グループ・商品〔オプション・画像〕・在庫）の移行。Import はカテゴリ・グループ・商品・在庫、Export は商品・在庫・商品画像のアップロード（Beta）。
  Mappings はエクスポートのカテゴリだけ（決済・配送・注文ステータスは Pro）、検証レポートは件数とリンク（受注金額は Pro）、HPOS は「宣言する・受注を読み書きしない」。
- External services: 送るデータ・読むデータから顧客・受注・クーポン・決済・配送を外した。接続のきっかけは Mappings タブ（カテゴリの一覧）・dry-run・取込み・エクスポートと、Export タブの「Link and resolve」（`PushIntentResolver` が `fetch_by_remote_id()` を呼ぶ）。無料版だけのときは Import タブを開いても API へ出ない（マッピングの案内を持つ種類が無い）ので挙げない。Tools タブのリンク再構築も API を呼ばない（review-loop R1-2）。
- FAQ: 往復の例を商品だけに、Beta を商品画像だけに、アンインストールを「移したデータは残る」に。Pro の FAQ を新設（上の「決め残し」5）。
- changelog 1.0.0: 初回公開の範囲と、0.1.0 から更新するサイト向けに (1) 件数の上限が無くなった（数字は書かない。`ReadmeTest` の上限の検出に掛かる）、(2) 顧客・受注・クーポンは移さなくなり Pro が移す。取り込み済みのものは WooCommerce に残り、無料版は変更しない、
  (3) 0.1.0 で取り込んだ顧客・受注の県が 23 県で別の県になっている（例: 秋田 → 宮城。§10.3「県コード修復ツール」の記録）。再取込みでは直らないことがある（checksum 一致スキップ）ので手で直す、
  (4) 日本語でインストールした WooCommerce では、0.1.0 が軽減税率の商品を標準の税区分に入れた（軽減税率の税区分のスラッグが `reduced-rate` でないため。§10.2「税区分の見分け方」の既知の限界。受注の明細の税区分も標準だが、税額は ColorMe の値を `set_taxes()` で保存したので受注の金額は誤っていない）。再取込みでは直らないことがあるので商品の税区分を手で変える（review-loop R1-1・R2-4）、
  (5) OAuth は商品の権限だけを求める。既存の接続は付与済みの権限（顧客・受注・クーポンを含む）のまま動き、外したいときは Color Me Shop で認可を取り消して接続し直す（R3-6c2 review-loop R1-5）、(6) 商品名（R3-3 からの項目）。
- `== Upgrade Notice ==` 1.0.0: 顧客・受注・クーポンはもう移さない（Pro が移す）・0.1.0 で取り込んだデータの県・税区分が誤っていることがある（changelog を参照）。

**ヘッダー・i18n**: プラグインヘッダーと `composer.json` の Description を「Migrate products and stock between Color Me Shop and WooCommerce.」にし、POT・日本語訳（「カラーミーショップと WooCommerce の間で、商品と在庫を移行します。」）を更新。
UI の文字列に顧客・受注を名指しするものは残っていない（POT を確認。税の警告の「取り込み済みの受注は標準税率のまま」は Pro を併用したときの事実なので残した）。

**`ReadmeTest`**: 無料版の機能・API の説明（短い説明・ヘッダーの Description・Description の小見出し〔Import/Export/Before and after/External services〕・Installation・キャプション・Beta・往復・アンインストールの FAQ）に customer・order・coupon・payment method・shipping method が無い（HPOS の正式名は除く。R3-6c1 の後に readme が古いまま残った退行の検出。範囲は review-loop R1-4・R2-1 で広げた）、
Pro の FAQ が Cart Bridge JP Pro を名指しし Description も名指しする・1.0.0 以上では `https://` の URL を含む、Upgrade Notice の各版が 300 字以内・マークアップなしで 1.0.0 の通知がある。
変異（顧客の行・External services の決済と配送・FAQ の質問・Description の Pro・通知の長さ・マークアップ・1.0.0 の通知と、R1-4 で広げた各箇所に旧文言を戻すもの）がすべて検出された。

**スクリーンショット**（`wporg-screenshots`）: Pro を無効にして撮る（`.claude/wporg-screenshots/shots.json` の `deactivate` で `cart-bridge-jp-pro` を無効にし、`setup.php` が Pro の定数が無いこと・登録された種類が無料版のものだけであることを確かめる。Pro を有効にしたまま実行すると止まることを確認）。
マッピングはカテゴリだけを作り、mu-plugin から顧客の差し替えと顧客・受注・クーポンの一覧を外した。在庫は dry-run に含めない（商品を書かない dry-run では在庫が全件「商品がまだ無い」でスキップと写る。試し撮りで確認）。
撮り直して変わったのは 2（Import: 顧客・受注・クーポンの選択肢と結果が消えた）・3（Mappings: カテゴリの節だけ）・4（Export: 受注のベータが消えた）。1・5 はメニューのバッジ（WooCommerce 側の状態）だけの差なので元の画像のまま。

### 10.1 ビジネスモデル・ライセンス（D14）

> D27（§10.0）で無料版と Pro の境目を改訂し、D30（§10.7）で Pro の試用をやめた。ライセンス形態・価格・期限は変えない。

~~無料版の役割は「自分のショップのデータで挙動確認ができること」に限定し、本番利用は Pro 版に誘導する。~~（D27 で廃止。無料版は商品関連の移行を件数無制限で提供する）

- **無料版**（wordpress.org 配布）: ~~dry-run は全エンティティ全量無料（変換結果・警告のプレビューが購入判断材料）。実インポート/エクスポートは §10.2 のサンプル上限内のみ~~
  → D27: 商品関連（カテゴリ・タグ・商品・バリエーション・在庫・画像）の dry-run・取込み・エクスポートを件数無制限で提供する。顧客・受注・クーポンのコードは同梱しない
- **Pro版**（別プラグイン・自社サイト直販）: 「移行プロジェクトライセンス」として販売
  - 顧客・受注・クーポンの dry-run・取込み・エクスポート（D27）。**キーを有効化していない Pro は dry-run だけ**を件数無制限で行える（D30。購入判断の材料）
  - サイト数無制限 / **初回アクティベーション時点から3ヶ月**のアップデート・メールサポート
  - 期限後: **認証済みサイトは永続動作**。新規サイトのライセンス認証とアップデート取得のみ不可（＝新規案件では買い直し）
  - 価格: ¥19,800 前後 / 返金保証なし（~~無料版で~~ キーを有効化していない Pro の dry-run で事前検証可能なことを販売ページに明記。D30）
  - 販売基盤: 自社WooCommerceサイト + **WooCommerce API Manager**（アクティベーションAPI・アップデート配信）。
    有効期限の起点を「購入時」でなく「初回アクティベーション時」にする点はカスタマイズポイント
  - 購入前の配布: 販売サイトで **0 円の注文**として Pro を配る（D30。§10.7）
  - 適格請求書（インボイス）対応は販売サイト側で行う（本体プラグインのスコープ外）
  - 期限切れ後の再購入導線（リピート割引・プラグイン内販促通知）は**実装しない**
- **継続同期（定期差分同期・在庫双方向同期）は販売しない**。`cbjp/sync/*` フックの提供予定も廃止
- ~~Pro版の解除機構: wordpress.org 規約上、無料版内に鍵付きコードを同梱できないため、
  Pro は別プラグインが `cbjp/limits/*` フィルターで上限を解除する構成とする（無料版に Pro 固有コードを含めない方針は維持）~~
  → D27: 無料版に上限を置かない（`cbjp/limits/*` は R3-6a で削除）。キーの確認と、キーが無い間の dry-run だけの制限は Pro のコードだけが持つ（D30）

### 10.2 無料版の実行上限とサンプリング（D15）

> **D27（§10.0）で廃止**: 無料版に件数の上限を置かない。以下は D27 より前の決定の記録で、仕組み（`LimitPolicy`・サンプル・クリーンアップ）は **R3-6a で削除した**（~~Pro の試用で要るなら git の履歴から戻す。§10.0~~ D30 で Pro の試用をやめたので戻さない。§10.7）。

**エンティティ別上限**（インポート/エクスポート共通。dry-run は全量無料）:

| エンティティ | 無料版の実行上限 |
|---|---|
| カテゴリ / タグ | 全量（サンプル商品の検証に必須のため制限しない） |
| 受注 | 最新10件（サンプル） |
| 顧客 | サンプル受注の購入者（最大10件） |
| 商品 | サンプル受注に含まれる商品（**ハードキャップ50件**） |
| 在庫 | サンプル商品分のみ |
| レビュー | サンプル商品に紐づくもののみ |
| クーポン | 最新10件 |

**サンプル選定ロジック（SampleSelector）**:

1. 実行開始時に `fetchLatestOrders(10)` で最新受注10件を取得。
   カラーミーは一覧APIの日時範囲パラメータ省略時に検索対象が直近7日間へ暗黙的に絞られるため（§9 #14）、
   `fetchLatestOrders` 実装は7日間で10件に満たない場合、探索窓（`after`）を過去方向へ4倍ずつ広げて
   再取得を繰り返し、10件集まるか受注履歴の下限（2000-01-01）に達するまで走査すること
   （単発リクエストでは不足しうる。**F1-5実装確定**: `before`は常に省略し現在時刻を暗黙の上限に
   固定したまま`after`のみを過去へ広げる。swagger記述（`after`パラメータの説明文）を読むと
   `before`省略時のデフォルトは`after`の有無に関わらず常に現在時刻であるため、`before`を
   明示的にずらす必要はない。要検証#14はF1-5実機確認（2026-09-03）で実測済み: 直近7日の受注が
   0件の店舗で7回の`sales.json`呼び出し・1.7秒で下限に到達し全受注を取得した）
2. 明細から商品 remote_id、購入者（email / remote_id）を抽出し重複排除（ゲスト購入は顧客枠にカウントしない）
3. サンプルセットをオプション `cbjp_sample_{platform}`（autoload無効）に保存。再実行は同一セットの upsert
4. 商品・顧客・受注は **ID指定取得**（`fetchProductByRemoteId` / `fetchCustomerByRemoteId` /
   `fetchOrderByRemoteId`）で取り込む（全量カーソル走査してスキップする方式はレート制限を浪費するため
   不採用。受注はissue #38でこのリストから漏れていたことが判明し是正した。`fetchOrderByRemoteId`は
   `after`/`before`省略時の直近7日制限〔要検証#14〕を受けない単一取得のため、要検証#18〔`ids`一括
   取得の日付窓〕とは無関係に採用できる）。
   **例外（受注のみ）**: `fetchOrderByRemoteId`はインターフェース契約上、未対応ASPが
   `UnsupportedOperationException`を投げることを許容する（商品・顧客のID指定取得には無い許容）。
   受注は`fetchOrders`（カーソル走査）自体が全アダプタ必須で代替経路が無いため、単一ID取得が
   未対応のアダプタでは`JobManager`が通常のカーソル走査（`LimitPolicy`で上限は掛かる）へ
   フォールバックする。商品・顧客はこの許容が無く、フォールバックも実装しない（issue #38 G2、
   Copilot指摘）。
   カテゴリ/タグ/クーポンは通常のカーソル走査。
   **在庫はサンプル商品のID指定取得の結果（CanonicalProduct.stock）から書き込み**、`fetchStocks` の全量走査は無料版では使わない
5. **フォールバック**: 受注0件のショップ・受注エンティティ未選択時は「各エンティティ10件」。
   受注が10件未満なら全受注 + 残枠を商品・顧客で補完。
   **「最新10件」の並び順定義**: 受注は新しい順（`fetchLatestOrders`）。商品・顧客・クーポンは
   APIが新しい順ソートを指定できる場合のみ新しい順、できない場合は**API標準順の先頭10件**とする
   （通常カーソルの先頭ページで代用。ソート指定可否は要検証#14で各ASP・各エンティティについて確定）。
   **F1-5実装済み**: `SampleSelector::top_up_with_first_page()` が `fetch_products`/`fetch_customers`
   の `Cursor::start()` 先頭ページのみ（複数ページの全量走査はしない）から不足分を補う。
   顧客側は `Capabilities::can_fetch_customers` が false のアダプタ（例: BASE。D12）では呼び出さず、
   いずれのエンティティも一覧取得自体が失敗した場合は補完をスキップして受注由来の分だけで確定する
   （Sync層にプラットフォーム固有知識を置かない原則。アーキテクチャ原則8）
6. エッジケース: 削除済み商品の明細は404→警告+カスタム行（D10）/ バリエーションは親商品で1件 /
   BASE は顧客のID指定取得なし→サンプル受注10件分の購入者から生成（D12）
7. サンプルのやり直しは「サンプルクリーンアップ（§10.3）→ 再選定」で行う。
   **クリーンアップせずに再選定は不可**（mappings累積カウントと商品ハードキャップの整合を守るため。UIでもこの順序を強制する）
8. **エクスポート側の選定**: Woo→ASPも同基準で、**Woo側の最新受注10件**（`wc_get_orders` の日付降順）を起点に
   紐づく商品・顧客をサンプルとする。フォールバック規則も同様（Woo側は日付ソートが常に可能）。
   **D25（R3-1a）以後は、書き出し先と同じプラットフォームからの取込みで結ばれた受注・商品・顧客を起点・明細・補充のすべてから除く**
   （エクスポートされないため。除かないと、取り込んだ受注〔ASP の注文日時を保つので最新側に並ぶ〕だけでサンプルが埋まって保存され、
   クリーンアップするまで全件スキップになる）。受注の絞り込みは取得後に PHP で判定し（`meta_query` はレガシー保存方式で無視される）、
   新しい順に 50 件ずつ最大 10 回読んで打ち切る（打ち切っても結果は変わらない: 無料版では同じプラットフォームからの取込みが上限〔受注 10・
   商品 50・顧客 10〕で止まり、超えるのは Pro 版で取り込んだ後に無料版へ戻した場合だけで、そのときは `LimitPolicy::used()` が上限を超えて
   エクスポートの作成枠が 0。PR #104 G1-1）。保存済みのサンプルは選び直さず、残る取込み品は `Exporter` のスキップに任せる

**上限の強制**: UI ではなく `Sync\JobManager` がサーバーサイドで強制する。累積カウントは
`cbjp_mappings` の件数（platform + entity_type）を正とし、再実行で上限が加算されない。
上限値は `cbjp/limits/{entity}` フィルターで提供し、Pro プラグインが解除する
（実際のフック名は `cbjp/limits/product` のようにエンティティごと。本ドキュメント群で `cbjp/limits/*` とあるのはその総称）。

**import/export共有**: `cbjp_mappings` は方向を持たない設計（`UNIQUE(platform, entity_type,
remote_id)`）のため、上記累積カウントは import 由来・export 由来の行を区別せず合算する
（E2-2で確定。無料版=挙動確認という位置づけ（D14）から、往復を通じた合計上限として扱う）。
**D25（R3-1a）以後は原則として 1 つの行を両方向が書かない**: 取込みで結ばれた実体はエクスポートせず、エクスポートで結ばれた実体は取込みで
上書きしないため、各行の checksum は結んだ向きだけが書く（下の「往復の扱い（D25）」。例外は同節の「往復を想定しないため対応しないもの」2）。以下の 2 段落は D25 より前の状態の記録で、
名前空間の混ぜ込みは D25 より前に両方向が書いた行と、判定の取りこぼしへの防御として残している。

**checksum列も同じ行をimport/exportで共有するが値の意味は別物**（E2-2 R1で判明。詳細は
`Sync\Exporter`クラスdocblock）: `Importer`が書くchecksumはASP側`CanonicalModel`のハッシュ、
`Exporter`が書くのはWoo側`CanonicalModel`のハッシュで、同じ実体でも一致しない。素朴に同じ値として
比較すると、一度でも両方向が触った実体（例: importで作られた商品がWooで購入されexportのサンプルにも
選ばれた場合）で、以後のimportが「ASP側は変わっていないのにchecksum不一致」と誤判定し
`ProductWriter::write()`がWoo側の手動編集を無条件に上書きし続けてしまう。`cbjp_mappings.checksum`は
`CHAR(64)`固定長（生のsha256 hex digest専用）のためImporterの生ハッシュへ文字列プレフィックスを
付ける方式は使えず、`Exporter::export_checksum()`が`canonical_json()`をハッシュする**前**に
固定の名前空間文字列を混ぜ込むことで、出力を64文字のsha256 hex digestに保ったまま名前空間を分離する
（`Importer`側は無変更。SHA-256の衝突耐性に依拠し、双方とも「自分が最後に書いた値と一致するか」
だけを見るため相手方向の生ハッシュとは構造的に一致せず安全側＝再同期に倒れる）。

**この修正が解決する範囲（E2-2 R2で明確化）**: 解決するのは「本来は変更があるのに誤って
`一致`と判定してしまう」偽陽性のみである。両方向が同じ行を触った直後は、生ハッシュと名前空間付き
ハッシュが構造的に一致しないため**必ず**「変更あり」と判定され、次にそのentityを触った方向が
再同期（Woo→ASPは再push、ASP→Wooは`ProductWriter::write()`等の再書込）を行う。これは本修正が
新たに生んだ挙動ではなく、修正前から（ASP側JSONとWoo側JSONは`extras`・画像URL等が構造的に
異なるため通常は）実質的に同じ結果だった（=修正前後で「再同期コストがある」という性質自体は
不変で、本修正は「本来なら再同期すべきなのに誤ってスキップする」危険な方を無くしたもの）。
「両方向を跨いで触られた行は次の同期で必ず1回だけ余分な書込が起きる」こと自体を無くすには
`cbjp_mappings`に方向別のchecksum列を追加する（スキーマ変更）等の設計が必要で、無料版のサンプル
規模（最大50件）では実害が小さいと判断し本PRのスコープ外とした。

#### エクスポート方向の実装（E2-2 PR-A）

- **アーキテクチャ**: `Sync\Importer`/`Sync\WooWriter` の対称形として `Sync\Exporter`/
  `Sync\PlatformWriter`/`Sync\WooReader` を新設。Woo→Canonical読出は `Woo\Reader\EntityReader`
  実装（PR-A: `Woo\Reader\ProductReader` のみ。`Woo\WooReaderRepository` が entity ごとに
  ディスパッチ）、ASPへのpushは `Woo\Export\AdapterPlatformWriter`
  （`PlatformAdapter::push_*()` へディスパッチ）/ `Woo\Export\DryRunPlatformWriter`
  （dry-run。アダプタを一切呼ばずmappingsの有無だけでcreated/updatedを判定）が担う。
  `JobManager::process_job()` は `type` が `export`/`dry_run_export` のとき
  この経路へ分岐する（`import`/`dry_run`は既存の`Importer`経路のまま）。
- **「SKU/email突合」の実装範囲**: `cbjp_mappings`（Wooローカルエンティティからの逆引き。
  `MappingRepository::find_remote_id()`/`find_many_by_local_ids()`）の有無のみでcreate/update
  を判定する。ASP側APIへの投機的なSKU/email検索は行わない（D16が`MappingRebuilder`で
  「SKU/email突合は誤リンクの危険があるため不採用」と確定済みの方針と整合）。
- **無料版サンプル選定（エクスポート方向。D15 §10.2 #8）**: `Sync\ExportSampleSelector`
  （`SampleSelector`のWoo向け対称形）が `wc_get_orders()`（日付降順・`wc-checkout-draft`除外）
  で最新10件を起点に、明細の商品（`WC_Order_Item_Product::get_product_id()`で常に親商品IDを
  取得するため、バリエーションは自動的に親商品で1件になる）と購入者（ゲスト=`customer_id 0`は
  除外）を抽出する。フォールバック（受注10件未満）は商品・顧客一覧の先頭ページ（Woo側は日付
  ソートが常に可能なため無条件に新しい順）で補う。永続化キーは `cbjp_export_sample_{platform}`
  （import用 `cbjp_sample_{platform}` とは別オプション）。
- **`cbjp_dry_run_items` はスキーマ変更なし**: export方向のdry-run行は `existing_local_id` 列に
  Wooローカルエンティティの実ID（常に既知）を格納し、`remote_id` 列（`NOT NULL`・
  `UNIQUE(job_id, entity, remote_id)`）は更新時は既存remote_id、新規作成候補時は
  一意性確保のためのプレースホルダ `local:{local_id}` を格納する（`Sync\Exporter::dry_run_row()`）。
- **カテゴリ**: Wooのカテゴリ/タグ自体は独立したexportエンティティにしない
  （`PlatformAdapter`に`push_tag()`は存在せず、`push_category()`はcategory作成可能な
  プラットフォーム向け。ColorMeは`can_create_category=false`）。`Woo\Reader\ProductReader`が
  D19の`category_map`（Woo側カテゴリID→ASP側カテゴリID）を商品ごとに解決し、未マッピングの
  カテゴリは警告（`WarningCode::CATEGORY_MAP_UNRESOLVED`）付きで除外する。Wooのタグはv1.0では
  転送しない（`tag_map`が存在せず、ColorMeは groups をカテゴリとしてのみ扱うため）。
- **エンティティの絞り込み**: `JobManager::EXPORT_ENTITIES_WITH_READER`（PR-A時点は`product`
  のみ）で、Readerが未実装のentityは要求されても対象にしない。customer/order/stock/coupon用の
  Readerを追加するPR-Bで、`can_create_category`/`has_coupons && can_create_coupon`/
  `can_update_customer`/`can_create_order`によるcapabilityベースの絞り込みも合わせて追加する
  （PR-A時点でこれを含めるとPHPStanが到達不能コードとして検出するため見送った）。
- **本番書込み警告（D17）のサーバー側担保**: `POST /runs`（`type=export`）は
  `acknowledge_production_write`（`true`/`'1'`/`'true'`のみ受理。フェイルクローズ）が
  真であることを要求し、無ければ400。dry-run（`dry_run_export`）には適用しない。
- **受注（D19の申し送り。PR-Bで実装）**: `payment_map`/`shipping_map`の逆引きの曖昧性解決は
  スコープ外のまま据え置き、`Woo\Reader\OrderReader`はWoo側の生コード（決済ゲートウェイID・
  配送方法ID）のままCanonicalOrderへ載せ、ASP側コードへの解決はアダプタの`push_order()`実装
  （E2-3）に委ねる。詳細は下記「エクスポート方向の実装（E2-2 PR-B）」参照。

#### エクスポート方向の実装（E2-2 PR-B）

PR-A（product）に続き、`Woo\Reader\CustomerReader`/`OrderReader`/`StockReader`/`CouponReader`
（`JobManager::EXPORT_ENTITIES_WITH_READER`に追加）を実装した。

- **住所はWooネイティブのキーのまま運ぶ**: `Woo\Support\AddressMapper::to_woo()`はColorMeの
  `pref_id`スキームを解釈するインポート方向専用の変換（`PREF_ID_SCHEME_PLATFORMS`で明示的に
  限定）。`CustomerReader`/`OrderReader`は`WC_Order::get_address()`/`billing_*` usermetaが返す
  Wooネイティブのキー（`address_1`/`address_2`/`city`/`state`/`postcode`/`country`等）をそのまま
  `CanonicalCustomer::$address`/`CanonicalOrder::$shipping`へ格納し、ASP固有スキームへの変換は
  E2-3の`push_customer()`/`push_order()`（ColorMeアダプタ）の責務にする（決済/配送方法IDと
  同じD19の原則。アーキテクチャ原則1）。
- **受注明細の`remote_product_id`と`customer_ref`は`cbjp_mappings`で解決する**:
  payment_map/shipping_mapは「ASPだけが知っているコード変換」に限定された申し送りであり、
  商品・顧客参照の解決はプラットフォーム非依存のインフラ（`ProductReader::variants()`が
  既にvariantのremote_id解決に使っている仕組みと同じ）。未解決の場合はその明細/顧客参照だけを
  `null`にして注文自体は構築を続け（`ORDER_LINE_PRODUCT_NOT_EXPORTED`/`ORDER_CUSTOMER_NOT_EXPORTED`。
  `WarningCode::indicates_unresolved_reference()`対象＝商品/顧客が後からエクスポートされれば
  自動的に再試行される）、importの`ORDER_LINE_PRODUCT_UNRESOLVED`（カスタム行として注文自体は
  保存する設計）と同じ方針を踏襲する。
- **StockReaderは商品を販売単位へ展開する**: simple商品は1件、variable商品は
  `get_children()`＋`publish`ステータスの明示チェック（`ProductReader::variants()`と同じ方針。
  **`get_visible_children()`は使わない**——在庫切れバリエーションも
  `woocommerce_hide_out_of_stock_items`設定次第で除外してしまい、在庫がゼロになった瞬間に
  その行がASP側へ在庫切れを伝える手段ごと消えてしまうため）で公開バリエーションのみを
  1件ずつ`CanonicalStock`に展開する。`product_ref`/`variant_ref`が`cbjp_mappings`で未解決の場合、
  `CanonicalStock::$product_ref`が非nullable stringのため有効な値を作れず、新規コード
  `STOCK_PRODUCT_NOT_EXPORTED`を`WarningCode::indicates_export_blocking()`に加えてpush自体を
  止める（checksumはキャッシュされないため商品エクスポート後に自動再試行される）。非公開
  バリエーションはこの行自体を生成しない（`CanonicalStock::remote_id()`がvariant_ref欠落時に
  product_refへフォールバックするため、警告付きで行を出すと親商品の在庫を誤って更新しかねない。
  'product'エンティティ側の`VARIATION_UNPUBLISHED`警告で情報は失われない）。
- **CouponReaderは`fixed_product`型と一部のWooネイティブ制限を`has_unsupported_restrictions`へ
  倒す**: `CanonicalCoupon::$type`は`'fixed'|'percent'`の2値のみで、Wooの`discount_type`の
  3値目`fixed_product`（商品単位の定額値引き）を表現できない。`fixed_cart`（カート単位）へ
  無警告で丸めると割引の効き方が変わる金銭的リスクがあるため、他の「Wooにはあるが運べない
  制限」（商品/カテゴリ/メールアドレス制限・`maximum_amount`）と同じ`has_unsupported_restrictions
  =true`の扱いにする（`CanonicalCoupon`のdocblockが定める三値契約。値は必ず`true`/`false`を
  明示し`null`にはしない）。既存の`WarningCode::COUPON_RESTRICTIONS_UNSUPPORTED`（import方向の
  `CouponWriter`と同じ意味）を読出時点でも積み、`indicates_export_blocking()`に追加して
  E2-3で`push_coupon()`が実装される前から安全側に倒す。
- **サンプリング判定のバグ修正**: `Sync\JobManager::process_export_page()`は元々
  `$this->limits->limit_for($entity)`（エンティティ自身の上限）でサンプリング要否を判定していたが、
  `LimitPolicy::DEFAULT_LIMITS['stock']`は`null`（数値上限なし＝サンプル商品分のみという
  メンバーシップ制限）のため、この基準では`stock`が無料版でも常に全量対象になってしまっていた
  （D15 §10.2の表「在庫: サンプル商品分のみ」に反する）。importの`process_page()`が`stock`を
  `'product'`の上限基準で判定しているのと対称に、`product`/`customer`/`order`/`stock`の
  4エンティティ（`EXPORT_SAMPLE_ID_ENTITIES`）は`product`の上限を基準に`ExportSampleSelector`の
  サンプルID（`order_ids`/`product_ids`/`customer_ids`。`stock`は`product_ids`を受け取り内部で
  バリエーションへ展開）で絞り込むよう修正した。
- **couponは受注サンプルに紐づかない独立上限**: D15 §10.2の表で「クーポン: 最新10件」は
  受注サンプル起点ではなく独立した上限（`LimitPolicy::DEFAULT_LIMITS['coupon']`=10）。importの
  `coupon`処理と同じく、`only_local_ids`は使わず通常のカーソル走査＋`LimitPolicy`だけで
  上限を効かせる（`EXPORT_SAMPLE_ID_ENTITIES`に含めない）。
- **capabilityゲート**: `filter_and_order_export_entities()`に`$adapter`引数を復活させ、
  `customer`→`can_update_customer`、`order`→`can_create_order`、`coupon`→
  `has_coupons && can_create_coupon`のゲートを追加した（`product`/`stock`は対応する
  capabilityフラグが存在しないため常に対象）。`category`は引き続き`EXPORT_ENTITIES_WITH_READER`
  に含めない（Readerを作らない。`category_map`で解決する既存方針のまま）。
- **`AdapterPlatformWriter::write()`のディスパッチ拡張**: PR-A時点は`product`のみだった
  entityディスパッチに`customer`/`order`/`stock`/`coupon`を追加し、対応する
  `PlatformAdapter::push_*()`へ委譲するようにした（`DryRunPlatformWriter`はentity非依存の
  実装のため変更不要）。

**PR-B review-loop（自己レビュー＋独立サブエージェント）で判明し対応した項目**:

- **明細金額は`get_subtotal()`/`get_subtotal_tax()`を使う（`get_total()`/`get_total_tax()`ではない）**:
  Wooの`total`はWoo自身のクーポン計算後（割引後）の金額になるが、`totals.discount`
  （`get_discount_total()`）は明細とは無関係な注文レベルの控除として別に運ぶ契約
  （`Woo\Writer\OrderWriter::apply_totals()`。ColorMeのポイント/GMOポイント値引きが明細価格を
  一切変えないimport方向の契約と対称）。`get_total()`を使うと割引が「明細に織り込み済み」と
  「`totals.discount`で別途控除」の二重に効いてしまう（Wooネイティブのクーポンを使った注文で
  顕在化）。`OrderReader::line_item_amounts()`参照。
- **請求先住所・支払済み状態をexportする**: `Woo\Writer\OrderWriter::apply_addresses()`は
  `extras['customer_snapshot']`から、`apply_dates()`は`extras['paid']`から復元するため、
  空の`extras`のままだとエクスポート→再取込の往復で毎回失われる。`OrderReader::extras()`が
  請求先住所（Wooネイティブのキー。上記の住所方針と同じ）と`null !== $order->get_date_paid()`を
  積む。
- **決済手数料・ギフト包装料等のFee明細を合算する**: `$order->get_items()`は既定で`line_item`のみ
  返し`WC_Order_Item_Fee`を含まないが、`totals.total`（`get_total()`）にはFeeが合算済みで
  反映される。`OrderReader::payment()`が`$order->get_items('fee')`の合計を`payment.fee`へ積む
  （Woo側の汎用Fee明細は種別（決済手数料/ギフト包装料等）を安定に見分ける手段が無いため合算のみ。
  再取込では1本のFee行に統合される簡略化）。
- **`ORDER_TOTALS_INVALID`を`indicates_export_blocking()`に追加**: 注文合計（discount/
  shipping_fee/tax/total）が不正な場合、`0`へフェイルクローズするだけでは「¥0の注文」として
  実際の明細と一緒にpushされてしまう。importの`OrderWriter::validate_totals()`（`WC_Order`に
  一切触れる前に注文全体をskip）と対称に、push自体を止める。
- **参照先が削除済みの場合は再試行警告を出さない**: `ORDER_LINE_PRODUCT_NOT_EXPORTED`/
  `ORDER_CUSTOMER_NOT_EXPORTED`は「商品/顧客が実在するがまだエクスポートされていない」場合のみ
  積む（再エクスポートで解決する見込みがあるため）。参照先が削除済み（`WC_Order_Item_Product::
  get_product()`が`false`、または`get_userdata()`が`false`）の場合は再試行しても解決しない
  終端状態のため警告を積まない（`indicates_unresolved_reference()`のdocblockが定める
  「解決される見込みが無い終端状態は含めない」方針と同じ）。
- **N+1クエリの解消**: `OrderReader`/`StockReader`はページ内の全商品/バリエーション/顧客IDを
  先にスキャンし、`MappingRepository::find_many_by_local_ids()`で一括解決してから各行を組み立てる
  （`ProductReader::variants()`の一括先読みと同じパターン。アイテム毎の`find_remote_id()`呼び出しを
  避ける）。
- **CouponReaderの`has_native_restrictions()`を拡張**: 商品/カテゴリ/メールアドレス制限・
  `maximum_amount`に加え、`get_limit_usage_to_x_items()`（対象商品1点限定）・
  `get_exclude_sale_items()`（セール品除外）・`get_individual_use()`（他クーポンと併用不可）も
  `CanonicalCoupon`が運べない制限のため同じ扱いにする。
- **CouponReaderのカーソル順を新しい順に変更**: D15 §10.2「クーポン: 最新10件」を実現するため
  `orderby=date, order=DESC`にする（`'ID'`昇順＝作成日昇順のままだと、店を長く運営しているほど
  古い（期限切れの可能性が高い）クーポンだけが無料枠を占有してしまう）。
- **CustomerReaderの氏名復元を修正**: ColorMeの氏名は「姓 名」の単一文字列で、
  `Woo\Support\AddressMapper::split_name()`が最初のトークンを`last_name`、残りを`first_name`
  としてWooへ保存する。`first_name . ' ' . last_name`（Western順）で単純に組み直すと姓名が
  入れ替わって復元される（例:「山田 太郎」→復元すると「太郎 山田」）ため、
  `CustomerWriter::apply_extras_meta()`が同時に書く`_cbjp_full_name`（元の文字列そのもの）を
  優先して使う。このメタが無い場合（Woo上でネイティブに作成された顧客等）はWestern順に
  フォールバックする。
- **`Admin\DryRunReportCsv`に`reference_pending_export`ノートを追加**: `ORDER_LINE_PRODUCT_NOT_EXPORTED`/
  `ORDER_CUSTOMER_NOT_EXPORTED`/`STOCK_PRODUCT_NOT_EXPORTED`を`indicates_pending_import()`
  （「先にインポートしてください」）にそのまま混ぜると向きが逆の誤った案内になるため、
  `WarningCode::indicates_pending_export()`を新設し専用の`note`値を割り当てた
  （`CATEGORY_MAP_UNRESOLVED`用の`indicates_mapping_required()`と同じ設計）。

**E2-3への申し送り（E2-2 R1/PR-Bレビューで判明した未解決事項）**:

- **バリエーションのremote_id永続化経路が無い**: `Woo\Reader\ProductReader`は
  `cbjp_mappings`（entity_type `variant`）からバリエーションの既存remote_idを逆引きするが
  （`VariationWriter::sync_one()`が書く行の読出側対称形）、`push_product()`の戻り値
  `Adapters\PushResult`は商品1件につきremote_id 1つしか運べない。E2-3で実際にColorMeへ
  バリエーションを作成できるようになった時点で、個々のバリエーションremote_idを
  `cbjp_mappings`（`variant`）へ書き戻す経路（`PushResult`の拡張、または商品とは別の
  戻り値チャネル）を設計すること。**現状のまま実装すると、バリエーションを持つ商品の
  再エクスポートのたびに新しいバリエーションがASP側に重複作成される**（`variant`のremote_idが
  常に未確定＝空文字列のまま新規作成候補として送られ続けるため）。
- **サンプルクリーンアップは自プラットフォーム未所有のWoo商品を削除できない**:
  `Woo\Tools\SampleCleanup`は`_cbjp_platform`メタで所有権を確認できる実体のみ削除する。
  Woo側で直接作成された商品（インポート由来ではない）をエクスポートしてもこのメタは付与
  されない（`AdapterPlatformWriter`はWoo側を一切書き込まないため）ため、クリーンアップは
  該当商品のmapping行を`unlink`するだけで実体もASP側remote entityも削除しない。この状態で
  再度サンプル選定→エクスポートを行うと、同じWoo商品が「未リンク」として扱われ**ASP側に
  重複した商品が作成される**。エクスポート方向のサンプルクリーンアップを提供する場合、
  「作成元がexportで、対応する削除APIをASPが提供しない」実体はunlinkも含めて拒否する
  （原則4「破壊的操作の禁止」を踏まえ、削除ではなく状況を明示した警告に倒す）等の設計が必要。
- **複数リクエストから成るpushの部分完了契約が無い（E2-2 G3レビューで判明）**: `push_product()`
  が商品本体の作成に続けて画像・バリエーション等の別リクエストを行う実装になった場合
  （E2-3のスコープ）、後続リクエストが失敗・レート制限に達すると、現状の`Adapters\PushResult`
  は「商品自体は作成できたがremote_idを持つ」という部分完了状態を表現できない。アダプタが
  例外を投げれば`Exporter`は1件失敗として扱うが、既に作成された商品のremote_idはどこにも
  記録されないため再実行時に別の重複商品が作られる。かといってremote_idを持つ`PushResult`を
  警告付きで返しても、その警告が`WarningCode::indicates_unresolved_reference()`の集合に
  含まれない限り`Exporter`はchecksumをキャッシュしてしまい、以後の再試行でアダプタ自体が
  スキップされ画像・バリエーション等の欠落が永久に修復されない。E2-3で複数リクエストに
  分割されるpushを実装する場合、部分完了（remote_idは確定したがサブリソースは要再試行）を
  表現できる耐久的な契約を`PushResult`/`Exporter`に設計すること（`docs/review-backlog.md`
  `e2-2-exporter-core/G3-H-partial-completion-contract`参照）。
- **`push_order()`は更新（remote_id指定）を受け付けない（PR-B review-loopで判明）**:
  `PlatformAdapter::push_order( CanonicalOrder $order ): PushResult`は`push_product()`/
  `push_customer()`/`push_coupon()`と異なり`?string $remote_id`引数を持たないため、
  `AdapterPlatformWriter`は`Sync\Exporter`が解決した既存remote_idをpushに渡せない。
  受注の内容変更（ステータス変更等）でchecksumが変わり再pushが必要になった場合、E2-3の
  `push_order()`実装は常に「新規作成」として扱わざるを得ず、ASP側に重複した受注が作られる
  懸念がある。E2-3で受注の更新を許容するASPが出てきた場合、インターフェース変更
  （`push_order( CanonicalOrder $order, ?string $remote_id ): PushResult`。3ASP全ての実装への
  影響を要確認）を検討すること。

#### エクスポート方向の実装（E2-3 PR-A: `push_product()`）

`ColorMeAdapter::push_product()`（PR #43）が上記「E2-3への申し送り」の3項目
（バリエーションremote_id永続化・部分完了契約・要検証#5着手前の実装）に対応した。
`PushResult::$variant_remote_ids` + `ReadItem::$variant_local_ids`でバリエーション単位の
remote_idを`cbjp_mappings`（`variant`）へ書き戻し、部分完了は`WarningCode::
indicates_unresolved_reference()`対象の警告＋`is_retryable_failure()`/`record_failure()`/
`append_failure_warning()`（再試行可能/終端の分類）で表現する。詳細・レビュー履歴は
`docs/reviews/feat/e2-3-push-product/`参照。

#### エクスポート方向の実装（E2-3 PR-B: `push_customer()`）

- **【重大・要対応】ColorMeの`pref_id`はJIS X 0401標準（＝WooCommerceの`JPxx`番号）と並びが
  一致しない（G3ゲートで判明, Codex/Copilot, P1）**: `state_code()`（インポート方向。**Phase 1
  から本番稼働中の既存コード**）は`pref_id`をそのまま`JP%02d`の数値部分として使っていたが、
  ColorMeのAPIドキュメント（swagger `info.description`に埋め込まれた「都道府県コード一覧」表。
  構造化されたJSONスキーマとしては提供されていないため見落としやすい）はJIS標準と異なる並びで、
  47都道府県中**23件**で番号がずれる（当初「約20件」と記したが、issue #46で全数を確認して訂正。
  `AddressMapperTest`で件数と全単射性を固定。例: ColorMeのpref_id=4は秋田県だがJIS/Wooの4番は宮城県、
  16↔18は福井/富山が入れ替わり、19〜23・25〜30・31〜34・36〜37・43〜44も同様）。都道府県名で
  突き合わせた明示的な対応表`AddressMapper::PREF_ID_TO_JIS_NUMBER`を新設し、`state_code()`と
  新設`pref_id_from_state()`の両方をこの表経由に修正した（`wp eval`でのWooCommerce実測と
  swagger記載を名前で機械的に突き合わせ、全47件をプログラムで検証済み）。
  **本番データへの影響**: この不具合はPhase 1（F1-4/F1-5）から存在するため、影響を受ける
  23都道府県の顧客・受注住所は、本PRマージ以前にインポート済みの実店舗データで**既に誤った
  都道府県が保存されている可能性が高い**（F1-8の実店舗2件を含む）。是正は本PRのスコープ外とし、
  **issue #46 の「県コード修復ツール」（§10.3）で対応した**（再インポートでは checksum 一致スキップに
  阻まれて直らないため、ASP から権威の `pref_id` を再取得して `state` のみを補正する設計）。
- **住所スキーム変換は`Woo\Support\AddressMapper`に対称の逆関数を追加**: インポート方向の
  `state_code()`/`is_overseas()`（ColorMeの`pref_id`1-47=都道府県／48=海外というエンコーディングを
  `PREF_ID_SCHEME_PLATFORMS`でColorMeのみに限定して解釈する）に対し、エクスポート方向で必要な
  `state`→`pref_id`の逆変換を`pref_id_from_state( string $platform, ?string $state, ?string $country
  ): ?int`として同じファイル・同じゲートで追加した。`state`が`JP01`〜`JP47`（`PREF_ID_TO_JIS_NUMBER`
  経由）ならその`pref_id`、一致せず`country`が非空かつ`'JP'`以外なら`48`（海外。swaggerの`pref_id`
  description記載の特別値）、それ以外は変換不能として`null`。「ASP固有スキームへの変換は
  push_customer()の責務」（E2-2 PR-B、上記「住所はWooネイティブのキーのまま運ぶ」参照）という方針は
  「`Woo\Reader\CustomerReader`（プラットフォーム非依存）に変換を持ち込まない」ことが本旨であり、
  既にColorMe専用ゲート済みの`AddressMapper`を`Adapters\ColorMe\Transform\CustomerTransformer`から
  再利用することはこれに反しないと判断した（対称の変換を複製すると2箇所が食い違うリスクを負う）。
- **新規作成必須フィールドの欠落はAPIを呼ばずスキップ**: `POST /v1/customers`は`name`/`mail`/
  `pref_id`/`postal`/`address1`/`tel`が必須（`PUT`は swagger では部分更新で必須項目なしだが、実際は名前と住所が必須。
  R3-1 の実測で訂正し、R3-1c〔issue #100〕で更新も同じくスキップするようにした。§10.2「名前・住所がそろわない顧客の更新と説明の `<script>`・`<style>`（R3-1c）」）。Woo顧客の請求先情報
  から`pref_id`/`postal`/`address1`/`tel`のいずれかを解決できない場合、送信すると確実に422になる
  ため`CustomerTransformer::to_create_payload()`が`null`を返し、`ColorMeAdapter::push_customer()`が
  `PushResult('', OPERATION_SKIPPED, [WarningCode::CUSTOMER_REQUIRED_FIELD_MISSING])`で
  フェイルクローズする（`push_product()`の`ProductTransformer::push_blocker()`〔R3-1d。以前の hidden 安全策を置き換えた〕と同じ思想）。`remote_id`が
  空文字列のため`Sync\Exporter`はmappingsへupsertせず、店舗がWoo側の顧客情報を補完すれば次回
  exportで自動的に再試行される。この警告は`PushResult`からのみ発生し`DryRunPlatformWriter`は
  アダプタを呼ばないため、dry-runでは検出できない（`PRODUCT_DETAILS_PUSH_INCOMPLETE`等と同じ
  既知の限界）。
- **新規作成時に`add_member: true`を送る**: ColorMeの`member`（会員登録済みフラグ）が`false`の
  顧客は`CustomerTransformer::transform()`（インポート方向）がWoo顧客として取り込まないゲスト
  スナップショット扱いのため、対称性を保つには作成した顧客も会員登録する必要がある。付けないと
  ColorMe側でログイン不可のゲスト相当になり、往復インポートで再度取り込めなくなる。
- **`extras`の往復ロスは対応しない（既知の制限）**: `Woo\Reader\CustomerReader::to_read_item()`は
  `CanonicalCustomer::$extras`を常に`[]`で構築するため、`fax`/`sex`/`tel_mobile`/
  `answer_free_form1-3`はColorMeにインポート時点で取り込まれていてもexportで送信できない。
  この往復時のデータ欠損の扱いはE2-4「往復E2E」のスコープとする。
- **`address1`は`city`+`address_1`を連結する（R1レビューで判明）**: ColorMeの`address1`は
  swagger上「住所1（**市区町村**・番地）」の1フィールドだが、WooCommerceのJPロケール
  （`WC()->countries->get_address_fields('JP')`で実測確認）は`billing_city`（市区町村・必須）と
  `billing_address_1`（番地・必須）を別フィールドとして扱う。`city`を無視すると、ネイティブWoo顧客
  （exportの主対象）の住所から市区町村がまるごと欠落したまま警告も無く作成されてしまう
  （独立サブエージェントによる敵対的レビューで検出）。ColorMe由来の往復顧客は`AddressMapper::
  to_woo()`が`city`を常に空文字列にする契約のため、連結しても元の1フィールド文字列のまま変わらない。
- **`tel`は装飾文字のみ除去してパターン検証する（R1レビューで判明）**: swaggerの`tel`は
  `pattern: "^[\d-]+$"`（数字とハイフンのみ）だが、Wooの`billing_phone`は空白・括弧を含む表記を
  許容する。明らかに装飾目的の空白・半角/全角括弧のみを除去してからパターン一致を検証し、
  それでも一致しない値（国際番号の`+`付き等）は解決不能としてnullへ倒す（`+`を機械的に除去すると
  国番号が消えた別の番号に化けるため、桁を落とす変換はしない）。新規作成は必須項目のためスキップ、
  更新は省略する。
- **`postal`/`address1`/`pref_id`は3点セットで解決できた場合のみ送る（R1レビューで判明）**:
  `to_update_payload()`が各要素を個別に省略すると、一部だけ解決できた場合（例:
  郵便番号は分かるが都道府県が不明で`pref_id`が省略される）に「新しい郵便番号＋ColorMe側に
  残った古い都道府県・住所」という内部矛盾した住所へ更新しかねない。`address2`は補足情報のため
  この3点セットとは独立に送ってよい。
- **`add_member: true`の通知メール有無は未検証（要検証#17）**: 会員登録時にColorMeが
  パスワード設定案内等を自動送信するかはswaggerに記載が無い。本プロジェクトは移行時の副作用
  （通知メール等）抑止を重視する方針のため、実店舗確認まで要検証のまま残す（コードは
  round-trip整合性のため`add_member: true`を維持）。

#### エクスポート方向の実装（E2-3 PR-C: `push_order()`）

要検証#5（受注POSTの必須項目・決済/配送ID）を`tests/fixtures/colorme/swagger.json`の
`POST /v1/sales`精査で確定: プレミアムプラン契約のショップのみ利用可（`capabilities()`の
`can_create_order`は`is_premium_plan()`で既にゲート済み）、必須は`sale.details`
（各行`product_id`+`product_num`）と`sale.payment_id`のみ、`sale.customer`は丸ごと省略可で
既存顧客IDを渡す場合は他の属性が無視される、`sale.sale_deliveries`は配送不要商品を含む場合を
除き必須（各行の必須項目に`furigana`を含む＝Wooに無いデータ）、`sale.details[].price`を
省略するとColorMeの現在のカタログ価格が適用される、`PUT /sales/{id}`は入金状態・配送情報の
一部しか更新できず内容更新は実質不可能。

- **`PlatformAdapter::push_order()`のシグネチャを他のpush系と統一**: `push_order(CanonicalOrder
  $order): PushResult` → `push_order(CanonicalOrder $order, ?string $remote_id): PushResult`
  （`push_product`/`push_customer`/`push_coupon`と同じ形。D19が確立した「外部アドオンによる
  カスタムアダプタ実装は現時点で存在しないため、確定版インターフェースへの追加による後方互換
  リスクは低い」という判断を踏襲）。`$remote_id`が非nullの場合はAPIを呼ばず`PushResult('',
  OPERATION_SKIPPED, [ORDER_UPDATE_NOT_SUPPORTED])`を返す。PUTが内容更新を実質サポートしない
  ため、再POSTすると重複した受注が作成されてしまう（E2-2 PR-Bレビューで判明した申し送り事項の
  解消）。checksumはキャッシュされないため、この状態は解消される見込みがない終端警告として
  毎回の再エクスポートで出続ける（`CUSTOMER_ACCOUNT_PROTECTED`と同じ位置づけ）。
- **D19の申し送り（`payment_map`/`shipping_map`の逆引きの曖昧性）の解決**: `Woo\Support\
  MethodMap`に`asp_payment_id()`/`asp_delivery_id()`を追加。Woo側の値に対応するASP側キーを
  列挙し、**ちょうど1件**のときのみ解決する（0件=未マッピング・2件以上=複数のASP方式が同じ
  Woo方式に寄せられ曖昧、のいずれも同じ「未解決」として扱い、申し送りが挙げた案のうち
  「複数一致時はフェイルクローズする」を採用）。未解決の場合は受注全体をpushせず、既存の
  `WarningCode::PAYMENT_METHOD_UNMAPPED`/`SHIPPING_METHOD_UNMAPPED`（import方向と共通のコード）
  で警告する。
- **明細行**: `Woo\Reader\OrderReader`が既に解決済みの`remote_product_id`（親商品のremote_id。
  バリエーションは`option1_value_current`/`option2_value_current`で識別）をそのまま使う。1行
  でも未解決なら受注全体をpushしない（`details[].product_id`必須のため部分的な受注を作れない）。
  この場合の警告は`OrderTransformer::to_create_payload()`からは積まない: `Woo\Reader\
  OrderReader`が既にreadItemの警告（`ORDER_LINE_PRODUCT_NOT_EXPORTED`等）へ積んでおり、
  `Sync\Exporter::process_items()`がpush結果と無関係にこれを最終警告へマージするため重複させる
  必要が無い。
- **顧客**: `customer_ref`が解決済みなら`customer.id`のみ送る（swagger:
  「顧客ID以外の顧客情報は無視されます」）。未解決の場合は`extras['customer_snapshot']`
  （Wooの請求先情報）からベストエフォートでゲスト顧客情報を組み立てる。`customer`自体が
  `sale`作成に必須ではないため、解決できない項目は省略し受注全体はブロックしない。
- **配送先（`sale_deliveries`）**: Wooの配送先住所が空（`shipping.address_1`が空）の場合は
  請求先住所（`customer_snapshot`）へフォールバックする（「配送先を別途指定」しなかった場合、
  配送先は空のまま保存され請求先が実際の届け先になる一般的なWooチェックアウトの挙動を踏まえた
  判断）。`postal`/`pref_id`/`address1`/`tel`/`name`のいずれかが解決できない場合は受注全体を
  pushしない（新警告`ORDER_SHIPPING_ADDRESS_INCOMPLETE`）。`furigana`は値を持たないため
  空文字列を送る（swagger上パターン制約・`minLength`指定が無いため有効な値）。**既知の制限**:
  配送不要な仮想商品のみの受注も`CanonicalOrder`が配送要否を運ぶフィールドを持たないため
  同じ経路でスキップされる。
- **明細価格**: ショップの`tax_type`（`shop.json`）が既知の値（`excluded`/`included`）の場合
  のみ、`Woo\Reader\OrderReader`が計算済みの明細単価（`unit_price_excl_tax`/`price`＝税込）を
  明示指定する。省略するとColorMeの現在のカタログ価格が適用されてしまう（swagger）ため、過去の
  受注金額を保持するには本来必要だが、税区分が不明なまま断定的に送ると誤った税基準の金額に
  なりうるため、不明な場合は省略しカタログ価格適用という文書化済みのフォールバックに委ねる。
  `push_order()`専用に`ColorMeAdapter::order_tax_type()`（`shop.json`を遅延取得・インスタンス
  単位でキャッシュ）を新設した。import方向の`OrderTransformer::transform()`はこのデータを
  使わないため、全fetch系メソッドが経由する共有インスタンス`order_transformer()`には持たせず
  独立させている（`order_transformer()`に混ぜて全呼び出しで無条件に`shop.json`を叩くと、
  importのみを行うジョブでも不要なAPIコールが発生する）。
- **在庫二重引き当ての防止**: `POST /sales.json?reserve_stocks=false`を指定する。過去のWoo
  受注を複製するのであって新規注文ではないため、既定（在庫引き当て）のままだとColorMe側の
  現在庫を実売と無関係に消費してしまう（在庫同期は別タスクの`push_stock()`の責務）。
- **共有ロジックの抽出（移動のみ、ロジック変更なし）**: `CustomerTransformer::
  address_payload()`の本体（postal/pref_id/address1/address2の3点セット判定＋海外住所の地域
  付記＋`join_address1()`）を`Woo\Support\AddressMapper::to_asp_address_payload( string
  $platform, array $woo_address ): array`へ移設し（`pref_id_from_state()`と同様`$platform`
  引数を持つプラットフォーム非依存の形）、`CustomerTransformer`・新設`OrderTransformer`
  （配送先・ゲスト顧客変換）で共有する。`CustomerTransformer::normalize_tel()`も
  `Adapters\ColorMe\Transform\Cast::normalize_tel()`へ移設した。「対称の変換を複製すると
  2箇所が食い違うリスクを負う」というD19 PR-Bで確立済みの方針を踏襲したが、`normalize_tel()`
  自体はR1レビューで`/v1/customers`専用（swaggerのパターン制約`^[\d-]+$`はこのエンドポイント
  にしか無い）と判明したため、`OrderTransformer`はこのメソッドを使わない設計に修正した
  （下記「R1レビューで判明し対応した指摘」参照）。
- **対象外（既知の制限として記録。次PR以降）**: 受注ステータス（paid/delivered/cancelled）の
  事後同期は行わない（作成時点のColorMe既定状態のまま）。将来必要になれば`PUT /sales/{id}`
  （`paid`）・`PUT /sales/{id}/cancel`へのフォローアップリクエストとして別途設計する
  （`push_product()`の複数リクエスト部分完了契約と同種の設計が必要になる）。`push_stock()`は
  次のPRで対応する。
- **R1レビューで判明し対応した指摘**（独立サブエージェントによる敵対的レビュー）:
  - 配送先の`name`/`tel`は住所（`postal`/`pref_id`/`address1`）とは独立に、無い方だけ請求先へ
    フォールバックするよう修正（Wooの配送先フォームは電話番号欄を持たないテーマ・バージョンが
    多く、住所自体は入力されているのに`tel`だけ欠ける一般的なケースで受注全体が不必要に
    スキップされていた）
  - `Adapters\ColorMe\Transform\Cast::normalize_tel()`（`/v1/customers`の`pattern: "^[\d-]+$"`
    専用）を受注方向（`sale_deliveries[].tel`/`sale.customer.tel`）には適用しないよう修正
    （swagger確認: どちらもパターン制約が無く、国際番号等の正当な値を無警告でnullへ丸めていた）
  - `Woo\WarningCode::indicates_export_blocking()`に`ORDER_LINE_AMOUNT_INVALID`/
    `ORDER_LINE_QUANTITY_INVALID`を追加（`Woo\Reader\OrderReader`がフェイルクローズ済みの
    ¥0/捏造数量を、`price`明示指定時にColorMeへ恒久的な金額・数量として送ってしまう
    `PRODUCT_PRICE_INVALID`と同型の金銭的リスクだったため）
  - `sale.details`が0行（商品明細を持たない受注）を`line_items_unresolved`と区別する
    `line_items_empty`フラグ・`WarningCode::ORDER_LINE_ITEMS_EMPTY`を新設（`Woo\Reader\
    OrderReader`は明細0行に警告を積まないため、従来は無警告のまま結果から消えていた）
  - `WarningCode::ORDER_DISCOUNT_NOT_PUSHED`を新設（`POST /v1/sales`のリクエストスキーマに
    割引・クーポン額を運ぶフィールドが無いため、Wooのクーポン値引きが定価のまま送信されることを
    情報提供として警告する。ブロックはしない）
  - 対応を見送った指摘は`docs/review-backlog.md`の`e2-3-push-order/R1-*`を参照（顧客が未export
    のまま受注が先にゲスト扱いでpushされ後から会員紐付けを復元できない設計上の限界=Medium、
    memo/preferred_date/preferred_periodの往復ロス=Low、非数値マッピング値の`(int)`丸め=Low）
- **G1ゲート（Copilot/Codex）で判明し対応した指摘**:
  - 明細単価の端数丸めで合計がずれる（Copilot, High）: `sale.details[].price`は単価×`product_num`
    方式のため、Wooの明細合計が数量で割り切れない場合（例: ¥1000÷3個→単価333.33→整数円333、
    333×3=999）、整数円へ丸めた単価×数量が実際の合計と一致しなくなる。割り切れない場合は
    `price`自体を省略しカタログ価格適用へフォールバックするよう修正（`unit_price_divides_evenly()`）
  - 既存受注スキップ時の情報提供警告欠落（Copilot, Medium）: `push_order()`の早期return
    （既にエクスポート済みの受注のスキップ経路）が`to_create_payload()`を経由しないため、
    割引・手数料付きの受注でも対応する警告が一切積まれなかった。`OrderTransformer::
    has_discount()`/`has_non_representable_charges()`をI/O不要の`public static`にし、
    早期returnからも呼べるよう修正
  - 決済手数料・送料が運べない（Codex, P1）: `sale`のリクエストスキーマ
    （`customer`/`sale_deliveries`/`details`/`payment_id`）には`payment.fee`/`shipping.fee`を
    運ぶフィールドが無い（swagger確認済み）。`ORDER_DISCOUNT_NOT_PUSHED`と同じ理由・同じ設計
    （blocking化すると送料の付くほぼ全ての受注が移行できなくなる）で`WarningCode::
    ORDER_FEE_NOT_PUSHED`を新設し情報提供の警告に留める
  - 受注日時が保持されない（Codex, P1）: `sale`のリクエストスキーマに受注日時フィールドが無い
    （swagger確認済み）ため、ColorMe側の受注日時は`CanonicalOrder::$placed_at`ではなくpushを
    実行した時刻になる。新規作成成功時は常に`WarningCode::ORDER_PLACED_AT_NOT_PRESERVED`を
    付与する（`PRODUCT_IMAGES_NOT_PUSHED`と同種の、ストアの性質上恒久的に解消しない情報提供警告）
  - 対応を見送った指摘は`docs/review-backlog.md`の`e2-3-push-order/G1-*`を参照
    （dry-runでの割引/手数料警告の非対応=Low/既知の限界、応答喪失時の重複作成リスク=High/対象外
    ＜push_product/customerと同根の限界＞、404での再作成不可=Medium/対象外、create-sale非対応
    決済種別のフィルタリング未実装=Medium/保留）
- **G2ゲート（Codex再依頼）で判明し対応した指摘**: 単価を復元できない場合（tax_type不明・
  数量で割り切れない）の設計を撤回・強化した（P1）。「`price`を省略してカタログ価格へ
  フォールバックする」という上記G1の設計は、それ自体が`remote_id`確定後は再試行されない
  恒久的な金額の食い違いを生みうると判明したため、**単価を復元できない場合は受注全体を
  ブロックする**方針に変更した（`PRODUCT_PRICE_INVALID`と同じ金銭的リスクの構図）。
  `line_price_unresolved`フラグ・`WarningCode::ORDER_LINE_PRICE_UNRESOLVED`を新設。あわせて
  `ORDER_LINE_TAX_CLASS_UNSUPPORTED`（非課税・送料のみ課税等、`CanonicalOrder`が表現できない
  税区分）を`indicates_export_blocking()`へ追加した（既存コードの見落とし）。対応を見送った
  指摘（ワイルドカードバリエーションの選択値喪失=High/要検証、`OrderReader.php`が本PRの
  差分範囲外のため）は`docs/review-backlog.md`の`e2-3-push-order/G2-*`を参照。

#### エクスポート方向の実装（E2-3 PR-D: `push_stock()`）

`ColorMeAdapter::push_stock()`（issue #47）がE2-3の最後のピースを実装した。ColorMeには在庫専用の
書込みエンドポイントが無い（`GET /v1/stocks`はGETのみ）ため、商品/バリエーション更新APIを叩く。
単純商品・管理外バリエーション（skip）は1リクエストのみだが、管理中バリエーションは2リクエスト
（詳細は下記「バリエーション」項）:

- **単純商品**（`variant_ref === null`）: `PUT /v1/products/{id}`に`stock_managed`
  （`quantity !== null`）を常時送り、管理中（`quantity`が非null）のときのみ`stocks`（絶対値）を
  加える。`Adapters\ColorMe\Transform\ProductTransformer::base_payload()`が`push_product()`で
  既に確立している規約と同じにした。`increment`は使わない: 再送のたびに二重加算されると
  checksum一致スキップによる冪等性（再エクスポートで重複がゼロになる契約）と相容れないため
  （`push_order()`が`reserve_stocks=false`で二重引き当てを避けるのと同じ理由）。
- **バリエーション**（`variant_ref !== null`）: バリエーションの`stocks`（絶対値）をPUTする**前**に
  `PUT /v1/products/{id}`へ`{product: {stock_managed: true}}`を送り、商品全体の在庫管理を明示的に
  有効化してから`PUT /v1/products/{id}/variants/{id}`に`stocks`のみ送る（G1ゲート、Codex指摘）。
  swagger実測: `productVariantUpdateRequest`には商品レベルの`stock_managed`に相当するフィールドが
  無く、`stocks`の説明文は「全バリエーションの在庫数が未設定の状態で本フィールドに0以上の値を
  指定すると、他のバリエーションの在庫数は`0`になり、商品全体の在庫数（数値）はバリエーション在庫に
  揃う」とだけ述べていて、`product.stock_managed`という**真偽値フラグ自体**が追随してtrueになるとは
  書かれておらず、「全バリエーションnull」と「`stock_managed=false`」も同一とは限らない
  （review-loop R1〜R2で判明、要検証#19）。この曖昧さに賭けて`stocks`のみを送ると、ColorMe側が
  実際には在庫管理を認識せず値を無視した場合、`push_stock()`は成功を返してしまい`Exporter`が
  checksumをキャッシュして以後再試行されなくなる（Codex指摘: 恒久的な在庫未同期のリスク）。
  商品側`stock_managed`を明示的に`true`へ更新してからバリエーションを送ることで、この曖昧さに
  依存しない設計にした（`ProductTransformer::base_payload()`が`stock_managed`を常時明示送信する
  規約と同じ思想）。要検証#19（実店舗での動作確認）は解消していないが、コードがその答えに
  依存しない形になったため、確認できなくてもリスクは限定的。1リクエスト増える（100req/分の
  レート制限への影響は軽微）。
  `CanonicalStock::$quantity = null`（Wooがそのバリエーションを個別管理していない）はColorMe側へ
  明示的に伝える手段が無いため、`stocks`フィールド自体はnullable=trueだが送信せず、APIを一切
  呼ばずフェイルクローズしてスキップする（新設`WarningCode::STOCK_VARIANT_UNMANAGED_NOT_PUSHABLE`。
  CLAUDE.mdアーキテクチャ原則9）。`stocks`は他のnullableフィールド（`weight`/`option_price`等）と
  違い「`null`で未設定に戻る」という記載が無く、逆に「全バリエーション未設定の状態で1件でも値を
  送ると他バリエーションの在庫が0になる」という副作用のみ記載されているため、未確認の挙動に賭ける
  より安全側に倒した。この警告は`indicates_export_blocking()`/`indicates_unresolved_reference()`の
  いずれにも含めない（`PRODUCT_IMAGES_NOT_PUSHED`と同じ位置づけ。merchantがWoo側で個別在庫管理を
  ONにすれば`quantity`が具体的な数値になり自然に解消するが、確実に解消する保証は無い終端寄りの
  警告）。**既知の限界**: (1) `CUSTOMER_REQUIRED_FIELD_MISSING`等と同じく`PushResult`からのみ
  発生するため`DryRunPlatformWriter`（アダプタを呼ばない）では検出されず、dry-runでは
  「updated」と表示されるのに実行では警告付きでskipされる食い違いが起こりうる。(2)
  ColorMeから往復インポートした「元々管理外（`stock_managed=false`）」のバリエーションは、
  Woo側も`manage_stock=false`のまま両者が一致した正常な状態でも、再エクスポートのたびに
  この警告が繰り返し発火し続ける（実害は無いノイズ）。
- **部分完了契約は不要**: 単純商品/バリエーション（管理外スキップ）は単一リクエストのみのため
  `push_customer()`/`push_order()`と同じく`is_retryable_failure()`/`record_failure()`等
  （`push_product()`の複数リクエスト用パターン）は使わない。バリエーション（管理中）は
  `stock_managed`PUT→`stocks`PUTの2リクエストになったが、1件目は冪等（何度送っても
  `stock_managed:true`のまま）で2件目だけが在庫数を変えるため、2件目が失敗すれば例外が
  そのまま`Sync\Exporter::process_items()`の汎用catchへ伝播しchecksumはキャッシュされず、
  次回exportで2件とも再試行される。部分完了状態が永続することはないため、これも専用の
  部分完了契約は不要と判断した。ColorMe側で商品/バリエーションが削除済み（404）の場合も
  同様に素通しする（stale mapping全般の設計は別途、`e2-3-push-product/G1-stale-mapping-on-404`
  と同根の申し送り）。
- **既知の限界（本PRでは対応せず）**: `docs/review-backlog.md`の`e2-3-push-product/R1-L3`
  （一部バリエーションだけ`stocks`を送ると他バリエーションの在庫がColorMe仕様上0になりうる）は
  `push_stock()`にも引き続き適用される。`Sync\Exporter`がCanonicalモデルを1件ずつpushする設計
  （同一商品の全バリエーションをまとめて1リクエストへ束ねる仕組みが無い）と構造的に結び付いており、
  本PRの差分範囲では解消しない。G1ゲートでCopilotから同種の指摘（Wooで個別在庫管理していない
  =`quantity=null`のため恒久的にpushをスキップするバリエーションが、兄弟バリエーションのpushで
  ColorMe側を0にされたまま二度と補正されない、というR1-L3の具体化）を受けたが、根本対応には
  同一商品の全バリエーションをまとめて扱う設計変更（`Sync\Exporter`の1アイテムずつのpushループの
  見直し）が必要でありPRの差分範囲を大きく超えるため、ユーザー判断のもと本PRでは対応せず
  `docs/review-backlog.md`（`e2-3-push-stock/G1-1`）へ記録し、issue #52として起票した。
  **2026-09-26 追記**: 原因は1件ずつの push ループではなく ColorMe の在庫管理が商品単位しかないことで、束ねても直らないと判明した。
  混在した商品のエクスポートを止める方針に決定（D22。下記「在庫管理が混在する variable 商品のエクスポート（D22）」）。
- `PushResult::$remote_id`は`CanonicalStock::remote_id()`（`variant_ref ?? product_ref`）を返す
  （`cbjp_mappings`の`stock`エンティティ行のキーとして使われる。E2-2 PR-Bで追加済みだった同メソッドの
  唯一の呼び出し元）。
- `Woo\Export\AdapterPlatformWriter::write()`の`stock`ディスパッチ・`JobManager`の配線（E2-2 PR-B）は
  変更なし。`JobManagerExportTest::test_export_pushes_stock_when_supported`等が`MockPlatformAdapter`
  経由で既にこの配線をテスト済みのため、ColorMe固有の新規結合テストは追加していない。

#### エクスポートUI + 往復E2E（E2-4）

バックエンド（E2-2/E2-3）は完成済みのため、本タスクはフロントエンドのみ（PHP変更なし）。
`src/tabs/ExportTab.tsx`（E2-1のマッピング設定カード）へ、`ImportTab.tsx`と同型の実行フロー
（エンティティ選択・dry-run/実行・進捗ポーリング・結果レポート）を追加した。

- **エンティティ選択**: `availableExportEntities()`が`JobManager::filter_and_order_export_entities()`
  と同じ条件（product/stockは常時、customer=`can_update_customer`、order=`can_create_order`、
  coupon=`has_coupons && can_create_coupon`）をフロント側でミラーする。category/tag/reviewは
  exportエンティティとして選択肢に出さない（`category_map`が別途担う）。
- **`VerificationReport`は使わない**: `GET /runs/{run_id}/verification`は`type=import`専用
  （§6のREST表・`RestController::get_run_verification()`参照）で、exportのrunに対しては400を返す。
- **本番書込み警告（D17）の実装方式**: §10.4は「実行前に確認ダイアログで...」とだけ規定しており
  実装手段までは指定していない。`ImportTab.tsx`は`window.confirm()`（ネイティブ確認ダイアログ）を
  使っているが、ExportTabでは常時表示の`Notice status="warning"`＋その下の`CheckboxControl`
  （「本番データへの書込みであることを理解した」）で「Run export」ボタンをゲートする方式にした。
  理由: `.claude/rules/frontend.md`がネイティブ`window.confirm()`はブラウザ拡張の自動操作
  （Claude in Chrome等）やE2Eツールからのクリックでレンダラーをブロックしフリーズしうると
  既に指摘しており、本タスク自体が下記の実機E2Eをブラウザ自動操作で行う必要があったため。
  チェック済みで「Run export」を押すと、`POST /runs`のJSONボディへ
  `acknowledge_production_write: true`を含める（サーバー側の検証は既存の
  `RestController::acknowledged_production_write()`をそのまま利用。E2-2で実装済み）。
  ImportTab側の`window.confirm()`は本PRの差分範囲外のため変更していない（将来的に揃えるかは
  別途判断。`docs/review-backlog.md`の`e2-4-export-ui-e2e/confirm-ux-asymmetry`参照）。
  R1レビュー指摘を受け、チェック済みで実export（`type=export`）を開始できたら
  `acknowledgeProductionWrite`を自動的にfalseへ戻すよう修正した（ImportTabの
  `window.confirm()`は実行のたびに確認を取るのに対し、チェックボックスは状態として
  残り続けるため、外さないと2回目以降の本番実行が確認なしでクリック1回になってしまう）。
- **警告バナー**（`docs/review-backlog.md`の`e2-2-exporter-core/R1-M8`を解消）: 実行(非dry-run)の
  exportで対象アイテムが全てskipped/warnedになってもジョブは`STATUS_COMPLETED`のまま終わり
  個別警告はどこにも永続化されない（`Sync\Importer`と同じ既存方針）。export結果カードで
  `created + updated === 0`のcompletedジョブを検出し、対象エンティティを列挙する警告バナーを
  表示するようにした。条件は`warned > 0`ではなく`warned === processed`（処理した全件が警告）
  にしている: `Sync\Exporter::process_items()`はchecksum一致でskipした場合でも読出時点の
  非ブロッキング警告があれば`warned`を加算し続けるため（「解消済みに見えてしまう」のを防ぐ
  既存仕様）、`warned > 0`のままだと健全な冪等スキップ（一部アイテムだけ残留警告あり）でも
  誤検出しうる（R1レビュー指摘、独立サブエージェントが検出）。
- **capabilityゲート**（`docs/review-backlog.md`の`e2-2-exporter-pr-b/R1-L6`を解消）:
  上記`availableExportEntities()`により、`can_create_order=false`等のプラットフォームでは
  そもそも対応するチェックボックスを出さない（実機E2E時、非プレミアムのColorMeテストショップで
  Order/Couponのチェックボックスが出ないことを確認済み）。

##### 実機E2E（ColorMeテストショップ、2026-09-23）

セッション内メモ（developer.shop-pro.jpの資格情報。gitにはコミットしていないローカル
`colorme.env`と、アシスタントのローカルmemory）が指すColorMe資格情報（旧アプリ・旧テストショップ）
が別ログインに紐づいていたため、同一セッション内でdeveloper.shop-pro.jpに新規プライベートアプリ＋
新規テストショップを作成し直して接続した（旧テストショップの実データは今回引き継げていない）。
同ショップは非プレミアムプラン（`can_create_order=false`/`can_create_coupon=false`）のため、
**受注・クーポンのexportは検証できていない**（Export UI側でチェックボックスが正しく非表示になる
ことのみ確認）。製品・顧客・在庫で以下を確認した:

1. dry-run export（全量走査、無料版でも上限なし=D15）→ Preview export resultsのcompleted表示・
   CSVレポートDLが機能することを確認。
2. 実export → 対象7件中2件のみ実際に作成された。原因は無料版の上限（`LimitPolicy::
   DEFAULT_LIMITS['product']=50`。未到達）ではなく、`Sync\ExportSampleSelector`が受注起点
   （wp-env環境に残っていた過去セッション由来のHPOSプレースホルダー受注10件）でサンプルを
   選定し、その明細に含まれていた3商品のうち1件（variable商品で全バリエーション非公開＝
   dry-runでも`skipped`だった商品）が対象外だったため（`LimitsUpsellNotice`の「Products: 7
   found, 2 migrated...the remaining 5 require the Pro version」という文言は、この「限定的な
   サンプルにしか含まれず未走査」なケースを「上限到達」と区別できておらず、実態を正確に
   表していない。`docs/review-backlog.md`の`e2-4-export-ui-e2e/limits-upsell-message-misleading`
   参照。`LimitsUpsellNotice.tsx`はE2-1由来の共有コンポーネントで本PRの差分範囲外のため
   修正はしていない）。ColorMe側APIを直接叩いて商品2件・顧客1件が実際に作成されたことを確認
   （price/stock_managed/pref_id/postal/telが正しく変換されている）。同じrun内でproductジョブが
   先に完了しmappingが確定するため、後続のstockジョブが新規作成直後の商品へも正しくpush
   （updated）できることを確認した。
3. Importタブで再取込み（ImportTab側の`window.confirm()`はブラウザ自動操作を止めうるため、UI
   クリックではなく`rest_do_request()`を`wp eval-file`から直接呼んでrunを起動し、Action
   Schedulerジョブは`wp action-scheduler run`で手動実行した。ImportTab自体のUI変更は無いため
   本タスクの検証対象外）→ 既存mappingにより**重複作成されず更新**（Woo側の商品/顧客総数は
   往復前後で不変）。価格・在庫管理フラグ・郵便番号・pref_id・電話番号は正しく往復した。
   **既知の制限を実地で再現**: `Woo\Reader\CustomerReader::name()`のdocblockが記載するとおり、
   ColorMe由来ではないネイティブWoo顧客（`_cbjp_full_name`メタが無い）をexportすると
   `first_name . ' ' . last_name`（Western順）の文字列がColorMeの単一`name`フィールドへ送られ、
   再importの`AddressMapper::split_name()`（「姓 名」＝Japanese順を前提に分割）で姓名が入れ替わる。
   今回のE2Eテスト顧客（wp-env上でネイティブに作成）がまさにこのケースで再現したが、既存の
   設計判断どおり対応不要（修正は本タスクの範囲外）。
4. 再exportで冪等性を確認: 顧客・在庫はchecksum一致で`Skipped`（`Sync\Exporter::process_items()`）。
   商品はカテゴリマッピング未設定（テストショップにマッピング可能なカテゴリを用意していない）
   により`category_map_unresolved`警告が`WarningCode::indicates_unresolved_reference()`へ
   該当し続け、設計どおりchecksumをキャッシュせず`Updated`を繰り返すが、ColorMe側の商品数は
   API確認で2件のまま**重複ゼロ**（既存remote_idへのPUTのみ）。Phase 2完了チェック
  （`docs/10-tasks.md`）の「重複ゼロ」は満たすが、「checksum一致skip」は商品エンティティでは
   未確認のまま（カテゴリマッピング設定後に別途確認可能。本PRの差分範囲外）。

#### エクスポート方向の実装（価格の税込正規化とバリエーションのセール価格。issue #59 / #60）

E2-3 PR-A のゲートで「差分範囲外・要判断」として保留していた High 2件（`docs/review-backlog.md`
`e2-3-push-product/G1-out-of-scope-prices-include-tax` / `G2-variation-sale-price`）を v1.0 公開前に解消した。

**Canonical の価格契約は「消費者が実際に支払う税込金額」**（`CanonicalProduct` docblock）。`ProductReader`
がこの契約に正規化してから渡し、`ProductTransformer::to_push_amount()` は従来どおり「入力は税込」前提で
ColorMe の税設定（`shop.tax_type`）へ逆算する。

1. **税込への正規化（`Woo\Support\TaxInclusivePrice`）**。換算するのは「税計算ON（`wc_tax_enabled()`）・
   税抜入力（`! wc_prices_include_tax()`）・課税商品（`is_taxable()`）」のときだけ。税計算OFF
   （フレッシュな WC の既定）は入力価格＝消費者の支払額＝税込なので無変換が正しく、旧仕様の
   `PRICES_INCLUDE_TAX_DISABLED` は既定環境でも発火する誤検知だった（Reader では出さなくなった）。
   - **`wc_get_price_including_tax()` は使わない**: 税抜モードでは顧客ロケーション依存の `WC_Tax::get_rates()`
     を使い、顧客が居ない／ロケーションが空の文脈（WP-CLI・Action Scheduler）では税率0件になり価格が
     **無変換で返る**（実測: 基準所在地JP・税率10%登録済みでも `wc_get_price_including_tax(999)` が `999.0`、
     `get_rates()` が0件・`get_base_tax_rates()` が1件）。決定的な店舗の基準所在地の税率
     （`WC_Tax::get_base_tax_rates( $product->get_tax_class() )`）で、WC 本体の税抜分岐と同じ計算・丸め
     （`calc_tax` → `woocommerce_tax_round_at_subtotal` → `wc_round_tax_total` → `NumberUtil::round`
     〈`wc_get_price_decimals()`〉）を行う。`TaxInclusivePriceTest` が `woocommerce_get_tax_location` で
     ロケーションを基準所在地へ固定して `wc_get_price_including_tax()` との一致を検証し、丸めのドリフトを検出する。
   - **フェイルクローズ**: その税区分に税率が1件も無ければ Woo は課税しない（入力価格＝支払額）ので無変換。
     税率は登録済みだが基準所在地に合致するものが無い場合は、どの税率で課税されるか（顧客の配送先次第）を
     決められないため換算不能とし、`PRODUCT_PRICE_INVALID`（バリエーションは `VARIATION_PRICE_INVALID`）＋
     `PRICE_TAX_BASIS_UNRESOLVED` を積む（後者は `indicates_export_blocking()` 対象）。
   - 換算を適用したときだけ、情報警告 `PRICES_CONVERTED_TO_TAX_INCLUSIVE` をページ（Reader インスタンス）
     につき1回積む（非 blocking。dry-run レポートで売価が Woo の入力値と異なる理由を示す）。
   - 変換対象は単純商品の定価・セール価格、variable 親の代表値（最安定価。親の税区分で換算。バリエーション
     間で税区分が異なる場合の厳密さは対象外）、各バリエーションの定価・セール価格。
2. **バリエーションのセール価格**。`ProductReader::variants()` が、`is_on_sale( 'edit' )` かつ単純商品と同じ基準
   （数値・0超・通常価格未満）を満たすバリエーションにだけ、税込の `sale_price` キーを載せる。
   `CanonicalProduct::$variants[]` は自由形式の連想配列なのでコンストラクタは変えていない（外部アダプタ互換）。
   **セール中でなければキー自体を出さない**: 全 variable 商品の checksum が変わり、次回 export で（多段階
   リクエストの重い）全件再 push になるのを避けるため。`ColorMeAdapter::push_variant_details()` はセール中
   `option_price`（販売価格）＝実売価格・`option_market_price`（定価）＝通常価格を送る（swagger
   `productVariantUpdateRequest`。商品レベルの `sales_price`/`price` と同じ意味論）。実売価格を換算できない・0以下・通常価格超え
   （通常価格を換算できず比較できない場合を含む。`CanonicalProduct::$variants` は外部アダプタ境界のため
   `ProductReader` の検証を通っている保証が無く、`to_push_amount()` は 0・負値・定価超えをそのまま通す。PR #61
   Copilot G3-1）の場合は、0円・不正な販売価格や通常価格を販売価格として送らないよう価格フィールドを両方省く（「省く」は ColorMe 側の既存値を保持する。`null` 明示で未設定に戻す案は採らない: 実フィクスチャ `product_option_detail.json` のとおり `option_price: null` のバリエーションは商品レベルの価格〈variable 親では最安の定価〉にフォールバックし、より高いバリエーションの売価を誤るため。PR #61 Copilot G2-1）。
   - 既知の限界: セール外の送信では `option_market_price` を省略する（単純商品の `push_prices()` と同じ）ため、
     セール終了後に ColorMe 側へ古い定価が残る（販売価格は正しい。表示上の差のみ）。
   - **セール終了日（`date_on_sale_to`）は運べない**: `CanonicalProduct` は終了日を持たず、エクスポートは継続同期
     しない（D14）ため、期間限定セールの実売価格が ColorMe では恒久的な販売価格になり、Woo 側でセールが終わっても
     値引き価格のまま残る。単純商品・バリエーションとも、終了日付きのセールを送るときは情報警告
     `SALE_END_DATE_NOT_PUSHED`（バリエーションは `:{variation_id}`。非 blocking。blocking にすると期間限定セール中の
     商品を一切エクスポートできない）で dry-run レポートに知らせる。variable 親の代表値がセールを焼き付けない
     （最安の定価を使う）のとは対照的だが、バリエーション単位の実売価格はセール中の売価そのものなので送る
     （#60）。単純商品は本 PR 以前から同じ構図で、警告だけが新しい。
   - **`option_market_price` の税基準（R3-1 で確認、2026-10-05）**: `option_market_price` の税基準が `option_price` と同じ（`shop.tax_type=excluded`
     なら税抜）という仮定は、**表示からは判定できない**と分かった。テストショップ（税抜表示）で、セール中のバリエーションを export すると
     `option_price=2500`・`option_market_price=3000`（どちらも税抜換算）で作成されたが、管理画面のオプション一覧（項目・型番・在庫数・適正在庫数・
     販売価格・会員価格）にもストアフロントの「オプションの値段詳細」にも、バリエーションの定価は表示されない。API にも税込の対が無い。
     販売価格は税抜換算で正しく表示される（2,500 → 2,750 円）。表示に使われない値なので、仮定が違っていても店舗・購入者に見える影響は無いと判断し、
     要検証を閉じる（商品レベルの `price` が `sales_price` と同じ基準であることは要検証#16 で確認済み）。
3. **checksum への影響**: 税抜入力店舗の商品（価格が変わる）とセール中バリエーションを持つ商品は、リリース後の
   初回 export で canonical が変わり1回だけ再 push される（意図どおり。ColorMe 側は既存 remote_id への PUT で重複しない）。

**インポート方向は対象外**（本項目の鏡像として残る）: `Woo\Writer\ProductWriter` は ColorMe の税込額を
`regular_price` へ書く。税計算ON・税抜入力の Woo 店舗ではチェックアウト時に税が上乗せされて二重課税になりうる
が、docs/03 §5「税の扱い」（取込み方向は警告のみ・自動変更しない）のとおり `PRICES_INCLUDE_TAX_DISABLED` の警告に留めている
（`docs/review-backlog.md` `e2-2-exporter-core/G3-M-tax-basis-conversion` の残り）。

#### エクスポートの重複作成防止（D21）

**背景**: エクスポートは ColorMe 側への作成（POST）が成功した後で `cbjp_mappings` に remote_id を書く。
その間で処理が途切れると mapping が残らず、次回の export が同じ Woo 実体を「未エクスポート」として再度 POST し、
ColorMe 側に**重複**を作る。原則4によりプラグインはリモートを削除しないため、重複は店舗が手作業で消すしかない
（受注の重複は売上集計も狂わせる）。`docs/review-backlog.md` の `e2-3-push-product/G1-duplicate-on-retry`・
`e2-3-push-customer/G1-duplicate-on-retry`・`e2-3-push-order/G1-duplicate-on-retry`（いずれも High）をまとめて扱う。

**途切れ方の分類**（コード確認 2026-09-26）:

| 分類 | 場面 | remote_id | 対策 |
|---|---|---|---|
| (1) 作成後の中断 | `push_product()` の POST 成功後、追いPUT・バリエーション・画像のいずれかで `RateLimitExhaustedException` が再スローされる（他の失敗は既に警告へ畳んで `PushResult` を返している） | **アダプタは知っている** | A: 例外で remote_id を運ぶ |
| (2) 作成結果が不明 | 作成 POST のタイムアウト・通信断・5xx（`HttpClient` は POST を自動再送しない）、2xx だが応答に id が無い（`RuntimeException`）、POST 後・mapping 書込み前の PHP プロセス停止 | **誰も知らない** | B: 送信中の印（push intent） |

当初は「商品・顧客は remote_id を運べば直る」と整理していたが、顧客の重複シナリオ（2xx で id 欠損）と商品・受注の
POST 自体の応答喪失は (2) に属し、remote_id を運ぶ方式では直らない。そのため B は受注に限らず、**作成（POST）を伴う
全エンティティ**に適用する。

##### A: 作成後の中断で remote_id を運ぶ（`PartialPushException`）

- 新設 `Adapters\PartialPushException`（`RuntimeException` 派生）: コンストラクタ `( string $remote_id, Throwable $previous )`。
  「リモートへの作成（または更新）は確定したが、後続の処理が途中で止まった」ことを表す
- **アダプタの契約**（`PlatformAdapter` の `push_*` docblock と `AbstractPlatformAdapter` に明記）: 作成が確定した後は、
  `RateLimitExhaustedException` を含むあらゆる例外を素のまま外へ出さず、`PartialPushException` に包んで投げる。
  ColorMe は `push_product()` の作成後ブロック（追いPUT〜画像）で再スローしている `RateLimitExhaustedException` を包む
- **`Sync\Exporter`**: `PartialPushException` を捕まえたら、remote_id を **checksum=null** で upsert する（旧 remote_id と
  異なれば既存どおり `delete_one()` で旧行を消す）。次回 export は既存 remote_id への PUT になり、後続処理を再試行する。
  `previous` が `RateLimitExhaustedException` なら mapping を書いた後にそれを再スローし、ジョブを従来どおり `paused` にする。
  それ以外なら1件の部分失敗として `created`＋`warned` に数えて先へ進む。警告コード `PUSH_INTERRUPTED_AFTER_CREATE` を積む
- 空の remote_id を持つ `PartialPushException` は契約違反として (2) と同じ扱い（印を残す）にする（原則8）
- **互換性**: シグネチャは変えない（例外クラスの追加と docblock 上の挙動契約のみ）。D20 の BASELINE は変わらない。
  契約に従わない外部アダプタでも、現状（重複しうる）より悪くはならない
- **実装（R3-0a、issue #72）**:
  - `ColorMeAdapter::push_product()` は、商品本体（POST/PUT）が成功して remote_id が確定した後の処理（追いPUT・
    バリエーション同期・画像）を `finish_product_push()` に切り出し、**作成経路（`$remote_id === null`）のときだけ**その呼び出し全体を
    1つの `try/catch (Throwable)` で `PartialPushException` に包む。6か所の個別 catch（`RateLimitExhaustedException` の再スロー）は
    変えない（包む場所を1か所にして取りこぼしを避ける。個別 catch の外側にある `wp_remote_get()` 等の予期しない例外も拾える）
  - `Sync\Exporter::process_items()` は `PartialPushException` を捕まえ、`PushResult( remote_id, created|updated, [ PUSH_INTERRUPTED_AFTER_CREATE ] )` に
    読み替えて**通常の書込み経路に流す**（旧 remote_id が違えば `delete_one()`、`upsert()`、`indicates_unresolved_reference()` による
    checksum=null、totals、warned を再利用する）。原因が `RateLimitExhaustedException` のときは、そのアイテムの mapping を書き終えた後に再スローする
  - `WarningCode::PUSH_INTERRUPTED_AFTER_CREATE` を `indicates_unresolved_reference()` に登録した（simple 商品には
    `PRODUCT_*_PUSH_INCOMPLETE` のような別の未完了印が無く、これが checksum をキャッシュしない唯一の根拠になる）
  - 無料版の枠は戻さない（リモートに実体ができているため、mapping が `LimitPolicy` の累計に数えられる）
  - **D21 の記述からの差**（実装時に判断した点）:
    1. 更新経路（既存 remote_id への PUT）は包まない。mapping が既にあり、checksum が一致するまで次回も同じ PUT になるため重複しない。
       外部アダプタが更新経路で `PartialPushException` を投げた場合は `updated`＋`warned` に数える（D21 は作成経路の `created` のみ記述）
    2. remote_id が空の `PartialPushException`（契約違反）は、包まれていなかった場合と同じにするため**本来の原因を投げ直す**
       （レート制限ならジョブを一時停止、それ以外は汎用の1件失敗）。R3-0a 時点では印（push intent）が無いので「印を残す」は未実装。
       **R3-0b（B）を実装するときは、この経路を結果表の「その他の例外」行（印を残す）として扱うこと**
- **テスト**: 3経路（追いPUT・バリエーション〔詳細取得・オプション作成・バリエーションPUT〕・画像）の `RateLimitExhaustedException` が
  remote_id 付きで包まれること、`Exporter` が mapping を checksum=null で書いてから再スローすること、再開時に `POST products.json` が増えず
  PUT になること（`ColorMeAdapterTest` の結合テスト）。包む処理・`Exporter` の catch・`indicates_unresolved_reference()` への登録・
  再スローの位置（mapping 書込みの後）・空 remote_id の分岐・更新経路を包まない判断を、それぞれ一時的に壊して落ちることを確認した

##### B: 作成結果が不明な実体を自動では再送しない（push intent）

- **新テーブル `{$wpdb->prefix}cbjp_push_intents`**（`Core\Activator::DB_VERSION` を上げ、`Uninstaller` で削除）:
  `id`・`platform`・`entity_type`・`local_id`・`run_id`・`job_id`・`reason`（`NULL`=送信中／停止、`ambiguous_error` 等）・
  `created_at`・`updated_at`、`UNIQUE KEY (platform, entity_type, local_id)`
  - Woo 実体のメタに持たない理由: 受注のメタ保存は `WC_Order::save()` を通り、`date_modified` の更新・
    `woocommerce_update_order`（Analytics 取込み・Webhook）を毎回発火させる（§10.3 県コード修復ツールの既知の制限と同じ）
  - `cbjp_mappings` にプレースホルダ行（`pending:{local_id}`）を置かない理由: `find_many_by_local_ids()` が remote_id として
    返し `PUT products/pending:12` を送りうるほか、`VerificationReport`・`SampleCleanup`・`LimitPolicy` の全読み手に
    意味の読み替えを強いる
- **対象**: `existing_remote_id === null`（作成経路）かつ dry-run でない、**作成を伴う push**（`?string $remote_id` を取る
  `push_product`/`push_customer`/`push_order`/`push_coupon`）。`push_stock()` は既存実体への更新のみで冪等なため対象外。
  判定はインターフェースのシグネチャから導くためプラットフォーム非依存（原則1）
- **ライフサイクル**（`Sync\Exporter::process_items()`）: 無料版の枠を確保した後、`$writer->write()` の直前に intent を INSERT する
  （既に存在すれば push せず下記「ブロック」へ）。push の結果で次のとおり扱う:

  | push の結果 | intent | mapping |
  |---|---|---|
  | `PushResult`（remote_id あり・created/updated） | upsert の後に削除 | upsert（従来どおり） |
  | `PushResult`（remote_id 空・skipped。例: `CUSTOMER_REQUIRED_FIELD_MISSING`） | 削除（送信していない） | なし |
  | `PartialPushException`（A） | upsert の後に削除 | checksum=null で upsert |
  | 素の `RateLimitExhaustedException`（`RateLimiter::wait()` が送信**前**に投げる） | 削除 | なし（再スローして paused） |
  | `UnsupportedOperationException` | 削除 | なし |
  | `ApiException` で 4xx（429 を含む） | 削除（サーバーが拒否したことが確定） | なし |
  | `ApiException` で 5xx・status 0（通信断・タイムアウト） | **残す**（`reason=ambiguous_error`） | なし |
  | その他の例外（id 欠損の `RuntimeException`・`TypeError` 等） | **残す** | なし |
  | PHP プロセスの停止（POST 後・mapping 書込み前） | **残る**（`reason=NULL`） | なし |

  判定は「送信していない／拒否が確定した」を肯定形で列挙し、それ以外はすべて残す（原則9）。
  POST 前に停止した場合も印は残る（誤って止める側に倒れる。店舗の確認で解除できる）
- **ブロック**: intent が残る実体は、以後の export（dry-run を含む）で push せず `skipped`＋`warned` とし、警告コード
  `PUSH_OUTCOME_UNCONFIRMED` を付ける。checksum 判定より前に行う（mapping が無いので checksum 一致には入らないが、
  判定順を明示する）。dry-run レポート・CSV にもこの警告が並ぶ
- **無料版の上限**: 未解決の intent は `LimitPolicy` の累積カウントに**含める**（作成済みかもしれない実体の分の枠を空けない。
  原則7）。「作成されていなかった」と解除すると枠が戻る。店舗が作成済みのものを「作成されていない」と偽って解除すると
  上限を超えて作れるが、送信結果が不明になる状況を利用者が意図して起こすのは現実的でないため受容する
- **解除 UI と REST**（`manage_woocommerce`。パスの `platform` は `get_url_params()`、`id` はスキーマで整数検証）:
  - `GET /push-intents/{platform}`: 未解決の一覧。種別・ローカルID・表示名（`DryRunLabel`）・Woo 編集画面 URL・送信日時・run。
    店舗が ColorMe 管理画面で探せるよう、受注は受注番号・日時・合計、商品は名前・SKU、顧客はメールを添える
    （画面と REST 応答のみ。`Support\Logger` には出さない）。画面に出す 1 行は種類が `summary` に組み立てる（R3-6b2。受注の日時は
    WooCommerce の書式とサイトのタイムゾーン）
  - `POST /push-intents/{platform}/{id}/resolve`、`action`:
    - `not_created`: ColorMe に無いことを店舗が確認した → intent を削除。次回 export で改めて作成する
    - `link` ＋ `remote_id`: ColorMe に作成済みだった → `fetch_{entity}_by_remote_id()` で実在と種別を確認し、その remote_id が
      別の実体の mapping に使われていないこと（`upsert()` の `ON DUPLICATE KEY UPDATE` が他の `local_id` を黙って
      付け替えるため）を確認してから、checksum=null で upsert して intent を削除する。
      `PlatformAdapter` に ID 指定取得が無いエンティティ（クーポン）とアダプタが `UnsupportedOperationException` を投げる場合は、実在を確認できないため `link` を 422 で拒否し `not_created` だけを許す。
      「接続先に無い」（404）と答えるのは ID 指定取得が null のときだけで、接続先が返した項目を読めないときは 422、登録の無い種類は `link`・`not_created` とも 409（R3-11。下の「R3-11 の実装」）
  - Export タブ: 未解決の intent があれば Notice と一覧（解除ボタン、ColorMe ID の入力欄）を表示する。
    `window.confirm()` は使わない（`.claude/rules/frontend.md`）
- **周辺への影響**: `SampleCleanup` は対応するローカル実体を削除・unlink する際に、その実体の intent も消す
  （残すと、存在しない実体の印が一覧に残り続ける）。intent は自動では期限切れにしない（フェイルクローズ）。
  `JobManager` の同時実行ガードとは独立だが、`UNIQUE KEY` により同じ実体を2つの run が同時に作成することも防ぐ
  （#57 の部分的な緩和。ガード全体の原子化は R3-0i〔issue #57〕のロックで行った。§5「同時実行のロックと条件付きの状態遷移」）
- **実装（R3-0b、issue #73）**: バックエンド＋REST を PR #79（PR 1/2、2026-09-27 マージ）、Export タブの解除 UI を
  PR 2/2（本節）で実装した。
  - **D21 の記述からの差**（実装時に判断した点）:
    1. `SampleCleanup` の intent 削除は個別エンティティ単位ではなく、「プラットフォームの mappings を全て処理し
       終えた（全量完了）」タイミングで、そのプラットフォームの未解決 intent を一括で対象にする
       （`LocalEntityLookup` で対応する Woo 実体がまだ実在するか確認してから消す。未解決の intent は定義上
       mapping を持たないため、mapping 駆動の削除ループでは個別に検出できない）
    2. `Sync\LimitPolicy::used()`（＝ `/limits` の `used`）が未解決の intent を含むようになったため、既存の値の
       意味が変わる（`limit - used === remaining` の整合性を保つための変更。D21-B 本文の記述どおり）
    3. 契約違反（remote_id が空の `PartialPushException`。R3-0a の申し送り。または `PushResult` が
       created/updated を主張しつつ remote_id が空）は、原因の例外型（レート制限か否か）によらず
       必ず「印を残す」側に倒す
    4. `Core\Activator::maybe_upgrade()` のようなマイグレーションは `admin_init` 限定のフックに登録しない
       （issue #73 の実装過程で発見。`Core\Plugin::boot()` 自体は `plugins_loaded` から呼ばれるため、そこで
       直接呼ぶ。CLAUDE.md「コーディング規約」参照）
  - **UI（`src/components/PushIntentsPanel.tsx`、Export タブ）**: 実装した REST 応答は当初の設計メモが示していた
    `DryRunLabel` より詳細な `entity_type` 別 `details`（`Woo\Tools\PushIntentPresenter::describe()`。product は
    name/sku、customer は email、order は number/total/currency/date_created、coupon は code）に進化している。
    未解決 intent があるときだけ常時表示の `Notice` + 表を出し（`window.confirm()` は使わない。
    `.claude/rules/frontend.md`）、行ごとに「未作成として解除」（`not_created`）と remote_id 入力＋
    「リンクして解除」（`link`）を提供する。`link` が使えない種別（クーポン等。`LINK_UNSUPPORTED`／422）は
    entity_type によるハードコードで事前に隠さず、行内のエラー表示に委ねる（原則8「アダプタ拡張点の信頼境界」。
    どの entity_type が `link` 非対応かはアダプタ実装依存であり、UI に持ち込むとプラットフォーム固有の制約が
    アダプタ外に漏れる）。一覧はマウント時（platform 切替時）、実 export の実行中フラグが
    true→false に変わったとき（新たに ambiguous な intent が残りうるため）、および解除成功時／
    解除が404（既に解除済み）だったときに取得し直す。取得は `frontend.md` の規約どおり単調増加する
    世代カウンタで古い応答を捨てる。解除成功時にローカルで行を除去するだけの実装は、export完了直後の
    再取得と解除が競合すると新しく増えた intent を取りこぼす回帰を招いたため（G2、Codex 指摘）、
    全ての取得経路を`fetchIntents()`一本に統一し、常に最後に発行した取得だけが反映される設計にした
  - **検証ツール**: `.claude/skills/verify-with-mock-adapter/templates/mu-plugin-mock-adapter.php` に
    `cbjp_verify_seed.push`（`enabled`/`create_failure`）を追加し、`MockPlatformAdapter` の
    `push_products_supported`/`push_others_supported`/`create_push_failure` を配線した（それまでは push 系が
    常に `UnsupportedOperationException` になり、export 方向の実機検証ができなかった）
  - **実機確認（wp-env、2026-09-27）**: mock を非衝突キー（`mockv`）で登録し、`rest_do_request()` 経由で
    push=disabled（`UnsupportedOperationException`）／push.create_failure=`ambiguous_5xx`（intent が残る）→
    以後の export がブロック（`skipped`+`PUSH_OUTCOME_UNCONFIRMED`）→ `GET /push-intents` 一覧に反映→
    `not_created` 解除→再 export で作成される、を確認した。UI（`PushIntentsPanel`）自体は実店舗（`colorme`）に
    手動で intent 行を挿入し、Export タブで Notice・表・編集リンクの表示と「未作成として解除」操作（押下後に
    行が消える、`window.confirm()` によるフリーズなし）を目視確認した。`link` の成功系統一式（実在確認・別実体
    使用中の 409）は `PushIntentResolverTest`／`RestControllerTest` の単体テストで確認済みで、実機では
    `link` の 404（remote 側に存在しない）応答が正しく届くことのみ確認した（mock アダプタに商品を事前登録して
    いないため、実機での link 成功系統は未確認のまま）。検証に使った一時スクリプトはコミットしていない
    （撤去済み。手順は `.claude/skills/verify-with-mock-adapter/SKILL.md`）
- **R3-11 の実装（2026-10-14。ブランチ `fix/r3-11-push-intent-link-unreadable`。backlog `r3-0b-push-intent-backend/R1-X1`）**:
  `link` が「接続先に無い」と答えるのは、ID 指定取得が null を返したとき（404）だけにした。以前はアダプタが 404 と「実在するが変換できない」の両方で null を
  返し（Pro の顧客は非会員・メールの無い行も null）、`resolve_link()` がどれも REMOTE_NOT_FOUND（404）にしていた。それを信じた「未作成として解除」の次の
  エクスポートが、実在する実体をもう一度作る（この節が防ぐ重複）。
  - **契約**（D20 規則 7 の決着。シグネチャは変えない）: `fetch_*_by_remote_id()` は、接続先が返した項目を Canonical にできないとき
    `Adapters\RemoteEntityUnreadableException`（`Exception` 派生。`RuntimeException` は応答の形の崩れで、解除では 502 になる）を投げる。
    ColorMe の商品（無料版）と顧客・受注（Pro）は、変換の例外をログに残してから投げる（`product_transformer()`・`order_transformer()` の解決は try の外のまま）。
    顧客の変換が null を返す行（非会員・メールの無い会員）も、例外にする（try の外で投げる）。
  - **解除の理由**（`PushIntentResolutionException`・`RestController::push_intent_resolution_error()`）:

    | 場合 | 理由 | REST |
    |---|---|---|
    | ID 指定取得が null（404） | REMOTE_NOT_FOUND | 404 `cbjp_remote_entity_not_found`（今のまま） |
    | 読めない（上の例外）・返った実体の remote_id が要求と違う（契約違反。`0123` を要求して `123` が返る等） | REMOTE_UNREADABLE | 422 `cbjp_remote_entity_unreadable`（再試行では直らないので 502 にしない） |
    | 登録の無い種類（拡張を停止した後に残った intent） | TYPE_UNAVAILABLE | 409 `cbjp_entity_type_unavailable`（拡張を有効にする・読み込めるようにすれば解除できる） |

    REMOTE_UNREADABLE の文は、ID と Logs タブを確かめること、エクスポートが作った項目なら「Mark as not created」でもう一度作られることを書く。
    非会員の顧客・ID の不一致ではアダプタのログが残らないので、REST が warning を 1 行残す（platform・entity_type・local_id と原因 `cause`〔`unreadable_row`＝取り込まない行・
    `transform_failed`＝変換の失敗・`id_mismatch`＝ID の不一致。`PushIntentResolutionException::cause()`。review-loop R1-L2〕。remote_id は書かない）。
    TYPE_UNAVAILABLE の文は「アドオンが有効でないか、読み込めていない」とし、「有効にせよ」と決めつけない（拡張が有効でも、無料版より新しい拡張点の版を要る・登録に失敗した場合も来る。R1-L3）。
  - **登録の無い種類**（2026-10-14 ユーザー決定〔案 C〕）: `link` は ASP に問い合わせずに、`not_created` も断る（消すと、拡張を戻した後のエクスポートが
    作成済みだった実体をもう一度作りうる）。`GET /push-intents` はその行を出さない（解除できず、その種類はエクスポートもされないので店舗にできることが無い。行は DB に残り、
    拡張を戻せば出る）。以前は一覧に「(deleted from WooCommerce…)」と出て、`link` は REMOTE_NOT_FOUND だった（§10.0「実体の種類の拡張点」の既定の説明）。
  - **非会員の顧客への紐づけは断る**: エクスポートは `add_member: true` で作るので、非会員なら ID の打ち間違いの可能性が高い。会員機能を無効にしたショップで
    ColorMe がこの指定を無視するかは未確認（§9 要検証 #24）。無視するなら、エクスポートで作った顧客を紐づけられず、店舗の手段は ColorMe 側で直すことだけになる。
  - **拡張点の版 5**（Pro が無料版の新しい例外を使う。`CBJP_PRO_REQUIRED_EXTENSION_API` も 5）。新しい無料版と古い Pro の組合せでは、Pro の顧客・受注は今日と同じく
    読めない項目を 404 と答える（Pro は未公開なので許容）。
  - **確認**: 無料版（`ColorMeAdapterTest`・`PushIntentResolverTest`・`RestControllerTest`〔mock と、同梱の `ColorMeAdapter` を `pre_http_request` で通す 422〕・
    `DispatchCharacterizationTest`）と Pro（`ColorMeCommerceAdapterTest`・`CommercePushIntentResolverTest`・`CommerceRestControllerTest`〔同梱の ColorMe の非会員の顧客・
    変換できない受注が 422〕・`CommerceDispatchCharacterizationTest`）。dev サイトで `/verify-with-mock-adapter` の `push-intent-resolution`（4b: seed の
    `fetch_by_id_failure: 'unreadable'` で 422・印と mapping が変わらない・ログが 1 行、7: 登録の無い種類の印が一覧に出ず link・not_created とも 409）と、Export タブの行に断りの文が出て行が残ることを確かめた。
    顧客の変換が例外を投げる枝は、`Cast` が値をすべて吸収するので到達させる入力が無い（テストできない防御として残す）
- **テスト方針**: `Exporter` は結果表の全行（特に「残す」行）を、分岐を一時的に壊して落ちることまで確認する（CLAUDE.md
  「テスト方針」のミューテーション）。ColorMe は HTTP モックで「POST 成功→追いPUT で `RateLimitExhaustedException`」と
  「POST が 5xx／タイムアウト」を再現する。実機（wp-env）では `/verify-with-mock-adapter` のモックアダプタに
  「作成 POST を 5xx にする」切替を足して、ブロック→一覧表示→解除（`not_created`・`link`）→再 export を確認する

**残る制限**: (2) の後、店舗が確認せずに `not_created` で解除すれば重複しうる（UI の説明文で、ColorMe 側を確認してから
解除するよう促す）。ColorMe には冪等キーが無く、送信前検索（顧客・日時の突き合わせ）は誤判定しやすいため採らない（D21 案C 不採用）。
インポート方向は、作成済みで mapping の無い ColorMe 実体を次のインポートが別の Woo 実体として取り込みうるが、
`link` で解除すれば mapping で突合されて解消する。

#### 在庫管理が混在する variable 商品のエクスポート（D22、issue #52）

**問題**: Woo は在庫管理をバリエーションごとに設定できるが、ColorMe の `stock_managed` は**商品単位のみ**
（variant スキーマに相当フィールドが無い）。`StockDerivation::for_variation()` はバリエーション在庫を
「整数（管理中、または管理外で在庫切れ=0）」か「`null`（管理外で在庫あり）」で表す。整数と `null` が同じ商品に混在すると、
`ProductTransformer::is_stock_managed_for_push()` が商品を `stock_managed=true` にし、`null` のバリエーションは
ColorMe 側で在庫0（swagger: 全バリエーションが未設定の状態で1件に値を入れると他は0になる）＝**売り切れ表示**になる。
`push_stock()` は管理外バリエーションを `STOCK_VARIANT_UNMANAGED_NOT_PUSHABLE` で恒久的に送らないため、以後も戻らない（売り逃し）。
`push_product()` の時点で起きるため、issue #52 に挙げていた「在庫を商品単位でまとめて送る」「送信前に GET で確認する」案では直らない
（送り方ではなく、ColorMe で表現できないことが原因）。

**決定（2026-09-26）**: 混在した商品は**エクスポートを止め**、Woo 側で全バリエーションの在庫管理を揃えるよう警告する。
仮の在庫数を送る案（過剰販売）と商品全体を管理外で送る案（管理中のバリエーションも在庫が効かなくなり過剰販売）は、原則9に反するため採らない。

- **判定**（Woo 側の事実。`Woo\Reader`）: variable 商品のバリエーション在庫（`StockDerivation::for_variation()` の `quantity`。
  ゴミ箱・非公開で除外済みのものは数えない）に**整数と `null` が両方ある**。`ProductReader` は商品の `ReadItem` に、
  `StockReader` はその商品の各バリエーションの在庫行に、警告 `VARIATION_STOCK_MANAGEMENT_MIXED` を積む
- **止めるかどうか**（プラットフォームの能力。`Sync\Exporter`）: 商品単位の在庫管理しか持たない ASP では表現できないが、
  バリエーション単位で持つ ASP では正しく送れる（原則1: ColorMe 固有の制約を Reader に書かない）。`Capabilities` に
  `supports_per_variant_stock_management`（bool）を**末尾に既定値 `false` 付きで**追加し（D20 の値オブジェクト規則。
  既定を `false` にするのは、宣言しない外部アダプタでも安全側＝止める側に倒すため）、`Exporter` は `false` かつ警告ありなら
  push せず `skipped`＋`warned` とする（`indicates_export_blocking()` と同じ位置。dry-run・CSV にも出る）。ColorMe は `false`
- **在庫行も止める理由**: 商品が混在になる前にエクスポート済みだった場合、在庫 push が `stock_managed=true` を明示 PUT し、
  管理外バリエーションは古い値のまま残る。商品と同じ判定で止め、揃えるまで在庫を動かさない
- **案内**: 警告文言は「在庫管理を全バリエーションで有効にする、または全バリエーションで無効にしたうえで在庫状況（在庫あり／在庫切れ）も揃える」ことを示す
  （管理外の在庫切れは `0`、在庫ありは `null` のため、全て管理外でも両者が混ざっていれば混在のまま止まる。R1 独立レビューで指摘）。
  親で一括管理（`manage_stock='parent'`）は既存の `VARIATION_STOCK_SHARED_WITH_PARENT`（在庫0へフェイルクローズ）の対象で本判定とは別
- **テスト**: 混在（整数と `null`）・全て整数・全て `null`・管理外の在庫切れ（0）と在庫あり（`null`）の混在（これも混在として止まる）を
  Reader と Exporter で確認し、判定を一時的に壊すと落ちることを確かめる
- **実装（R3-0c、issue #52）**: 設計どおり。実装時に決めた点:
  1. **判定は 1 つの純関数を両 Reader が共有**する（`Woo\Support\StockDerivation::has_mixed_variation_management()`）。
     母集団は「公開（`publish`）バリエーションすべて」の `for_variation()['quantity']`。価格不正・換算不能で
     `CanonicalProduct::$variants` から外れるバリエーションも数える（`StockReader` は価格を見ないため、両 Reader の母集団を
     揃えて商品行と在庫行の判定が食い違わないようにする。安全側でもある）。`shared_with_parent` は 0（整数）として数える。
     商品行と在庫行の一致は `StockReaderTest::test_product_and_stock_readers_agree_on_mixed_management` で固定
  2. **`StockReader` は mapping 未解決の行（`STOCK_PRODUCT_NOT_EXPORTED`）にも警告を積む**。商品より先に在庫行だけを
     dry-run で見る店舗にも理由が出る（該当行は元々 blocking のため挙動は変わらない）
  3. **`VARIATION_STOCK_MANAGEMENT_MIXED` は `indicates_export_blocking()` に登録しない**（登録するとバリエーション単位で
     在庫管理できる ASP でも止まる）。専用の `WarningCode::indicates_variation_stock_mixed()` を `Exporter` が
     `! $adapter->capabilities()->supports_per_variant_stock_management` と組み合わせて使う。警告が付いたときだけ
     `capabilities()` を呼ぶ。判定位置は既存の blocking 分岐と同じ（D21-B の未解決 intent 判定の後・checksum 一致スキップの前）ため、
     エクスポート済みで内容が変わった商品も止まり、checksum はキャッシュされない（揃えれば次回 export で再送される）
  4. 警告の「案内文言」は当初 `WarningCode` 定数の docblock に書いていた（警告コードは i18n しない安定キー）。R3-0k で店舗向けの説明を
     `Woo\WarningCatalog` に移し、dry-run の CSV の `severity`・`message`・`action` 列に出すようにした（下の「dry-runレポートCSVの実装詳細」）。
     対処の文言（在庫管理を全バリエーションで有効にする、または全バリエーションで無効にして在庫状況も揃える）は R3-3 の FAQ と共通にする。
     CSV の `note` 列には固有ノートを足していない
  5. **実機確認（mock アダプタ `mockv`・push 有効、`JobManager` 経由。2026-09-28）**: 混在商品（管理中5・管理外の在庫あり・管理外の
     在庫切れ）は product 行が `skipped`＋`variation_stock_management_mixed`（エクスポート済みの商品でも）、在庫 3 行も同様に
     `skipped`。実 export でも push されず mapping/checksum は変わらない。在庫管理を全バリエーションで有効にすると止まらなくなる
  6. **実 ColorMe API での確認（テストショップ `ttka3lg60f`・非プレミアム〔regular〕・税抜10%/軽減8%/四捨五入。2026-09-28）**:
     実アダプタ（`ColorMeAdapter`）＋ `Exporter` で、Woo のテスト商品 3 件（control＝全バリエーション管理中・具体値のみ／mixed＝管理中5＋管理外の在庫あり／
     any＝S と Any）を確認した。(a) 実アダプタでの dry-run は control が作成対象、mixed が `variation_stock_management_mixed`、any が
     `variation_any_attribute_unsupported:{id}` で skipped。(b) 実 export は control だけが作成され（ColorMe 側は `stock_managed=true`・在庫 8＝S5＋M3・
     バリエーションの型番/オプション値/在庫が Woo と一致）、mixed・any は push も mapping 作成もされない。(c) エクスポート済みの control の M を管理外に変えて再 export
     すると、商品 3 件・在庫 6 行とも skipped で **ColorMe 側は変わらない**（在庫 5/3・商品 3 件のまま）。(d) mixed の M を管理中に、any の Any を具体値 L に直して再 export すると
     ColorMe に作成された（`stock_managed=true`、mixed は S5/M2、any は S4/L4）。未解決の push intent は 0 件。管理画面（`admin.shop-pro.jp`）の商品一覧でも 5 件を目視確認。
     **未確認**: 受注の Any 明細（テストショップが非プレミアムで `POST /v1/sales` が使えない。mock まで）
  7. **swagger の副作用の実測（テストショップにプローブ用の非公開商品を作って確認。2026-09-28）**: D22 の前提を実 API で確認した。
     (a) `stock_managed` が false でも true でも、全バリエーション未設定（`null`）の状態で `PUT /products/{id}/variants/{vid}` に `stocks: 5` を送ると
     **他のバリエーションは 0 になり、商品全体の在庫は 5 に揃う**（`stock_managed` の値は変わらない）。(b) その後に別のバリエーションへ `stocks: null` を送ると
     **422「商品オプションごとの在庫数を設定する場合は、全てのオプションに設定してください」**＝バリエーション単位で「未設定（管理外）」に戻す手段は無い。
     (c) 商品 `PUT` の `variants[]`（`id` ではなく `option1_value`/`option2_value` で識別）で一部のバリエーションだけ送っても同じ 422 になり、全バリエーションを送ると
     原子的に更新される（商品の在庫は合計）。したがって ColorMe は在庫を「全バリエーションに設定する」か「1 つも設定しない」しか許さず、
     管理中と管理外が混在するバリエーション構成は**仕様として表現できない**（D22 の前提は実測でも成り立つ）。`ColorMeAdapter` が現在バリエーションごとに PUT する送り方は、
     全バリエーションを送り終えるまで未送信のバリエーションが一時的に 0 になる（中断されても再試行される。`docs/review-backlog.md` `r3-0cd-swagger-probe/L1`）

#### 「Any（すべての）」バリエーションのエクスポート（D23）

**問題**: Woo は軸属性を「Any」にしたバリエーション（例: サイズ=Any）を作れる。バリエーション自体の属性値は空文字列で保存され
（`VariationAxisResolver::attribute_value()` は `null` を返す）、購入時に選ばれた値は受注明細のメタにだけ残る。ColorMe の
バリエーションは具体的な値の組ごとに存在し、「Any」に当たる仕組みが無い。現状:
- **商品**: 軸名はあるが値が `null` のバリエーションは、`ColorMeAdapter::axis_map_from_pairs()` がフェイルクローズして
  ColorMe のバリエーションに対応付けられず送られない。商品の残り（他のバリエーション・商品本体）は送られるため、
  **ColorMe 側でバリエーションが欠けた商品になりうる**（全バリエーションが Any なら、選択肢の無い商品になりうる）
- **受注**: `OrderReader::variation_option_values()` は Any の軸を `null` のまま「解決済み」（`true`）として返すため、
  **どの値の注文か分からないまま `push_order()` へ渡りうる**（review-backlog `e2-3-push-order/G2-wildcard-variation-option-values`。
  コード上は確認、ColorMe の実応答は未検証）

**決定（2026-09-26）**: **v1.0 では「Any」を非対応**とし、含む商品と、その明細を持つ受注のエクスポートを止める。
全組み合わせへの展開（ColorMe に S/M/L を作り、受注は明細メタから選ばれた値を読む）は、在庫の割り振り等の新たな判断を伴うため、要望が出てから v1.x で検討する。

- **商品**: `ProductReader` は、軸属性のいずれかが `null`（Any）のバリエーションを1件でも持つ商品に警告
  `VARIATION_ANY_ATTRIBUTE_UNSUPPORTED` を積み、`WarningCode::indicates_export_blocking()` に登録する。「Any」は正規化モデル
  （`CanonicalProduct::$variants` の `option*_value`）で表現できないため、`ALL_VARIATIONS_EXCLUDED` と同じくプラットフォーム非依存に止める
  （capability にしない）。ゴミ箱・非公開で除外済みのバリエーションは数えない
- **受注**: `variation_option_values()` は、存在する軸の値が `null` なら解決不能（`false`）を返す。明細は既存の
  `ORDER_LINE_VARIATION_UNRESOLVED`（blocking）で止まる。商品が止まっていれば通常は mapping が無いため別経路でも止まるが、
  商品が Any を含む前にエクスポート済みだった場合に備えて明細側でも止める
- **案内**: 警告文言は「Any を具体的な値のバリエーションに分けると移行できる」ことを示す
- **実測（実装の最初に行う）**: wp-env で Any バリエーションを持つ商品と受注を作り、(1) バリエーションの属性値が空文字列で保存されること、
  (2) 受注明細のメタに選ばれた値が残ること、(3) 現行コードで商品・受注がどう送られるか（モックアダプタで payload を観測）を確認して記録する
- **テスト**: Any を含む商品が止まること・含まない商品は止まらないこと、Any の明細を持つ受注が止まること。判定を一時的に壊すと落ちること
- **実測結果（2026-09-28、wp-env の dev サイト。修正前のコード）**:
  1. **Any のバリエーションの属性値は空文字列で保存される**（ローカル属性 `attribute_size=""`、taxonomy 属性
     `attribute_pa_…=""` とも。`WC_Product_Variation::get_attributes()` も `['size'=>'']`）。具体値の兄弟は `'S'`
  2. **受注明細のメタに選ばれた値が残る**: `wc_create_order()`＋`add_product( $any_variation, 1, ['variation'=>['attribute_size'=>'M']] )`
     の明細メタは `{"size":"M"}`（`attribute_` を除いたキー）、`get_variation_id()` は Any のバリエーション自身
  3. **現行コードの挙動**（修正前）: `ProductReader` は Any のバリエーションを `option1_value=null` の要素として警告なしで `variants`
     に入れる。`OrderReader` は Any の明細を `option1_value_current=null` のまま**警告なしの解決済み**として返す
     （backlog `e2-3-push-order/G2-wildcard-variation-option-values` の主張どおり。実 API への送信は未確認だが、コード上は
     どの値の注文か不明のまま `push_order()` に渡る）。`ColorMeAdapter::push_product()`（HTTP スタブ）は商品を作成し、
     オプション値には S だけを送り、Any のバリエーションは `axis_map_from_pairs()` で対応付けられずバリエーション更新が行われない
     （`variant_remote_ids=["9001",""]`、警告 `product_variant_push_failed`＋`product_variant_surplus_on_remote`）＝
     **ColorMe 側でバリエーションが欠けた商品になる**（`created` として扱われる）
- **実装（R3-0d、issue #74）**: 設計どおり。実装時に決めた点:
  1. **「Any」の定義は 1 箇所**（`Woo\Support\VariationAxisResolver::has_any_attribute()`。存在する軸のいずれかで
     `attribute_value()` が `null`＝空文字列またはキー欠損）。`ProductReader` と `OrderReader` が共有する。軸が 1 つも無いバリエーションは
     Any ではない（従来どおり）
  2. 商品: 公開バリエーションごとに `VARIATION_ANY_ATTRIBUTE_UNSUPPORTED:{variation_id}`（`VARIATION_UNPUBLISHED` と同形式）。
     `indicates_export_blocking()` に登録（プラットフォーム非依存）。非公開の Any は数えない。Any の要素は従来どおり `variants` に入れる
     （`Exporter` が止めるため送られない。`ColorMeAdapter::axis_map_from_pairs()` のフェイルクローズは多重防御として残す）
  3. 受注: `OrderReader::variation_option_values()` が Any を解決不能（`[null, null, false]`）にし、既存の
     `ORDER_LINE_VARIATION_UNRESOLVED:{variation_id}`（blocking）で受注ごと止まる。具体値の明細は従来どおり解決する
  4. **実機確認（mock アダプタ・`JobManager` 経由。2026-09-28）**: Any を含む商品は product 行が `skipped`＋
     `variation_any_attribute_unsupported:{id}`、Any 明細の受注は `skipped`＋`order_line_variation_unresolved:{id}`。実 export でも
     push されず mapping は作られない。Any を具体値のバリエーションにすると止まらなくなる
  5. **実 ColorMe API での確認（テストショップ。2026-09-28）**: 商品側は D22 の実 API 確認（上記 6.）と同じ実行で確認した。Any を含む商品は実アダプタの dry-run・実 export とも
     止まり ColorMe に作成されず（修正前は Any のバリエーションだけ欠けた商品が `created` になっていた）、Any を具体値 L に直すと作成された（S4/L4）。
     **受注の Any 明細は実 API では未確認**（テストショップが非プレミアムのため。mock まで）

#### プレミアムプラン限定機能のベータ扱い（D24）

**背景**: ColorMe でプレミアムプラン契約の店舗だけが使える API がある。プラグインでこれに依存するのは次の2機能で、
いずれも `ColorMeAdapter::is_premium_plan()`（`shop.json` の `contract_plan`）でゲートしている:

| 機能 | API | ゲート |
|---|---|---|
| 受注のエクスポート | `POST /v1/sales`（`push_order()`） | `Capabilities::$can_create_order` |
| 商品画像のアップロード | `POST /v1/products/{id}/images`（`push_images()`） | `Capabilities::$can_push_images` |

開発に使える ColorMe テストショップは非プレミアムで（E2-4 実機E2E）、**プレミアムプランのテストショップはすぐには用意できない**
（2026-09-26 時点）。この2機能は swagger と HTTP モックのテストだけで作られており、実 API では一度も動かしていない。
クーポンのエクスポートは ColorMe 側が読取専用のため元々非対応（`can_create_coupon=false`）で、本決定の対象外。

**決定（2026-09-26）**: 上記2機能は v1.0 で**ベータ版**として提供する。**実店舗・テストショップでの実テストは行わない**
（R3-1 のリハーサル対象から外す）。プレミアムプランのテストショップが用意できた時点でベータを外すための実テストを行う（v1.0.x 以降）。

- **表示**: Export タブで、受注のチェックボックスと画像アップロードの項目に「Beta」の表示と、「プレミアムプランの実店舗では未検証」である旨の
  説明を付ける。readme（R3-3）の機能一覧・FAQ にもベータであることを書く
- **既定はオフ（明示的に選んだときだけ動かす）**: 受注のエクスポートは ColorMe 側に受注（売上）を作るため、誤作動の影響が大きい。
  プレミアムプランの店舗でも、受注のチェックボックスは既定で**未選択**にする（現状は `availableExportEntities()` が選べるもの全てを既定で選択）。
  画像アップロードは現状、プレミアムプランなら自動で行われるため、**Export タブに「商品画像をアップロードする（Beta）」の選択肢を追加し、
  既定はオフ**にする。オフのときは既存の `PRODUCT_IMAGES_NOT_PUSHED`（情報提供の警告）が出て、画像は ColorMe 管理画面で登録してもらう
- **仕組み（プラットフォーム非依存）**: `Capabilities` に `beta_features`（`array<int,string>`、例: `order_export`・`image_push`）を
  **末尾に既定 `[]` で**追加する（D20 の値オブジェクト規則）。UI はこの配列を見て「Beta」表示と既定オフを決める。ColorMe は両方を宣言する
- **画像アップロードのオン／オフの持ち方**: `push_product()` のシグネチャを変えずに済むよう、プラットフォーム単位の設定
  （`cbjp_export_options_{platform}` の `push_images`）に保存する。**実装で当初案から変えた点（2026-09-29）**: 当初案は
  「`ColorMeAdapter::can_push_images()` を『プレミアムプラン かつ 設定がオン』にする」だったが、`capabilities()->can_push_images` が同メソッドを
  呼ぶため、設定オフの間は能力自体が false になり、UI が「この店舗で画像をアップロードできるか（＝プレミアムか）」を判別できず**オンにする手段が
  無くなる**。そこで能力（`capabilities()->can_push_images` ＝プランだけで決まる）と、実際に送るか（`ColorMeAdapter::should_push_images()` ＝プラン かつ 設定オン）を分けた。
  設定の保存は既存の設定系 REST と同じ規約（`manage_woocommerce`、`platform` は `get_url_params()`、真偽値は `is_bool()` で検証）
- **既知の制限と、その解消（2026-09-29）**: 画像をオフのままエクスポートした商品は checksum がキャッシュされるため、後で画像をオンにしても、
  商品に変更が無ければ画像は送られない。**`Sync\Exporter` が、画像アップロードがオンの間だけ商品の checksum に印（`CHECKSUM_SALT_IMAGES`）を混ぜる**ことで
  解消した（オンにすると checksum が変わり、次の export で更新として再送される）。オフの checksum は従来と同一なので既存の mapping は影響を受けない
  （`.claude/rules/sync-export-tools.md` の「入力側へ名前空間を混ぜ込む」と同じ方式）
- **テスト方針**: 実 API の代わりに HTTP モックと `/verify-with-mock-adapter`（`capabilities()` でプレミアム相当を宣言する）で、
  ベータ表示・既定オフ・オンにしたときの送信を確認する。D21-B（#73）・D23（#74）の受注側の変更も同様にモックだけで確認する

**実装（R3-0j、issue #75。2026-09-29）**:

1. **`Capabilities::$beta_features`**（末尾・既定 `[]`。識別子は `BETA_ORDER_EXPORT='order_export'`・`BETA_IMAGE_PUSH='image_push'`）。`to_array()` が非文字列・空文字・重複を落とし
   `array_values` で詰め直した素の配列にして返す（外部アダプタの契約違反でも UI の `.includes()` が落ちない。原則 8）。`ColorMeAdapter::capabilities()` は両方を**静的に**宣言し、
   項目を出すかどうかは従来どおり `can_create_order` / `can_push_images`（プラン）が決める（非プレミアムでは受注・画像とも出ない）。
2. **`Support\ExportOptions`**（オプション `cbjp_export_options_{platform}`、autoload なし）。`push_images_enabled()` は **`true ===` の厳密比較だけ**をオンとする（`'true'`・`1`・配列・`stdClass`・欠損は全てオフ）。
   `cbjp_settings_{platform}`（マッピング。REST が 4 つのマップキーだけを全置換で書く）とは別オプションにした（同居させるとマッピング保存で本設定が消える）。
3. **REST `GET/PUT /settings/export-options/{platform}`**: `manage_woocommerce`・`platform` は `get_url_params()`。PUT は `push_images` を **`is_bool()`** で検証（`"true"`・`1`・配列・`null`・欠損は 400 で保存済みの値を変えない）。
   **オン（true）にできるのは `capabilities()->can_push_images` が true の platform だけ**（能力の無い店舗で先にオンを保存すると、後でプランが変わったときに誰も選ばないまま画像が送られ始める。オフは常に可）。
   進行中の run があれば 409（実行の途中で設定が変わると、同じ run の中で商品ごとに画像の扱いが割れる。判定と保存は `R3-0i`〔issue #57〕のプラットフォーム単位のロックで囲む）。
4. **Exporter の checksum の印**: 上記「既知の制限と、その解消」。product エンティティかつ「`ExportOptions::push_images_enabled()` かつ `capabilities()->can_push_images`」のときだけ、`hash('sha256', CHECKSUM_NAMESPACE . 'images:' . canonical_json)`。
   オフのときの値は従来と同一。オンにすると次の export（dry-run の判定も）で更新として再送され、オフに戻すと印が外れて一度だけ画像なしの更新として再送される。
5. **Export タブ**: ベータの受注は既定で未選択・ラベル「Orders (Beta)」・説明付き。能力があるときだけ「Options」に「Upload product images (Beta)」（既定オフ。変更のたびに即保存し、取得前・保存中・run 実行中は無効）。
   取得・保存とも既存の `platformGenerationRef`（世代カウンタ）で古い応答を捨てる。
6. **外部アダプタ向けの契約と画像の上書き（R1 の独立レビュー指摘。2026-09-29）**: 設定 `push_images` は汎用（`ExportOptions`）なので、`Capabilities::$can_push_images` が true の**全アダプタ**が、
   画像を `ExportOptions::push_images_enabled( $this->id() )` に従って送る契約とした（`Capabilities` と `PlatformAdapter::push_product()` の docblock に明記。従わないアダプタでは、Export タブの
   「既定オフ」の項目が効かず、切替のたびに商品が再送されるだけになる。`ColorMeAdapter::should_push_images()` が参照実装）。**画像をオンにすると、ColorMe の `POST /v1/products/{id}/images` は
   同じ position の既存画像を上書きする**（swagger）うえ、`push_images()` は既存画像を確認せず position 0〜 に POST するため、オフの間に ColorMe 管理画面で手作業で登録した画像も Woo の画像で置き換わる。
   Export タブの説明文にこの旨を書いた。オンにした直後は、画像を持たない商品まで一度更新として再送される点と、オフに戻すと画像付きで送った商品が一度だけ再送される点は許容
   （`docs/review-backlog.md` の `r3-0j-premium-beta-features/R1-L1`）。
7. **確認結果（mock アダプタ・モック HTTP。実 API は未確認＝D24 の方針どおり）**: PHPUnit（新規・変更 PHP テストを含む全 1282 件）・ミューテーション 15 件すべて検出。`/verify-with-mock-adapter`（`mockv`）で `/connections` の
   `beta_features`・`export-options` の GET/PUT/不正値・非プレミアム相当の 400、`JobManager` 経由の商品 export（専用商品の mapping の `checksum`/`synced_at`）で「オフで 2 回目は再送なし → オンにすると再送 → オンで続けて回すと再送なし →
   オフに戻すと一度だけ再送 → 以後再送なし」、実 `ColorMeAdapter::push_product()` をモック HTTP で直接呼び「プレミアム＋オフ=画像 POST なし＋`PRODUCT_IMAGES_NOT_PUSHED`／プレミアム＋オン=画像 GET＋POST／非プレミアム＋オン=送らない」。
   管理画面（ブラウザ）で Beta 表示・受注が既定未選択・画像が既定オフ・オンへ切替→リロードで保持・オフへ戻す・非プレミアム相当の宣言では受注も画像も出ない、コンソールエラーなしを確認。

#### 往復の扱い（D25、issue #98。R3-1a）

D25「実体は作られた向きにだけ更新する」の実装。判定は「誰が作ったか」ではなく**「このプラットフォームとの紐づけを誰が作ったか」**。

- **前提: 往復は想定しない（2026-10-06 ユーザー決定）**: このプラグインは一方向の移行（ASP → Woo、または Woo → ASP）に特化する。
  同じショップとの間で取込みとエクスポートを行き来する運用（取り込んだ実体を書き戻す・エクスポートした実体を取り込み直す）は想定しない。
  D25 は、誤って往復したときに ASP・Woo の値を壊さないための安全策で、往復の運用を支える機能ではない。そのため、往復でしか起きない
  取りこぼし（下の「往復を想定しないため対応しないもの」）は直さない。readme・FAQ にもこの前提を書く（R3-3）。

- **印は新設しない**: 取込みの全 writer（`ProductWriter`/`VariationWriter`/`CustomerWriter`/`OrderWriter`/`CouponWriter`/`TermWriter`）が
  作成・更新・メールでの採用のたびに書く `_cbjp_platform` を「取込みで結ばれた」印として使う。エクスポートは Woo に何も書かない。
  取込みがエクスポートで結ばれた実体に書かなくなった以後は、mapping のある実体は「取込みで結ばれた」「エクスポートで結ばれた」の
  どちらか一方になる（1 ビットで分かれる）。`SampleCleanup`・`MappingRebuilder`・`PrefStateRepair`・`PlatformOwnership` も
  `_cbjp_platform` を同じ意味で使っている。顧客は作成時だけ書く `_cbjp_created_by_import` の一致も取込み側に含める
  （別プラットフォームがメールで採用し直して `_cbjp_platform` が書き換わっても作成元を見失わない）。判定は `Woo\Support\EntityOrigin` に集約。
  - **メールで採用した既存の Woo 顧客は取込み側**（紐づけたのは取込みで、取込みは毎回その顧客を更新している。エクスポートはしない）。
  - エクスポートが Woo に印を書く案は採らない: エクスポートを Woo 読み取り専用に保てる（HPOS の受注にメタを書かない）、印が無ければ
    「取込みで結ばれていない」＝上書きしない側に倒れる（印の書き損じで取込みが上書きする側に倒れない）。v0.1.0 はエクスポート前の
    リリースなので、D25 より前の往復でできた旧データは開発・テストサイトにしか無い（再リハーサルは `reset-local` から行う）。
- **エクスポート側**: 各 Reader が `ReadItem::$linked_by_import` を立て（商品・クーポンは投稿、顧客はユーザー、受注は `WC_Order::get_meta()`、
  在庫は親商品で判定。在庫行を作る全 5 か所〔単純商品・解決したバリエーション・未解決の行＝mapping の無い単純商品・mapping の無いバリエーション・
  mapping の無い variable 親のバリエーション〕で立て、`ProductReader` と同じ関数を使う）、
  `Exporter` は push intent の自己修復の直後で送らずにスキップする。**mapping の有無によらない**（mapping を失った取込み品を作成し直して
  ASP に重複を作らない）。mapping・無料枠・push intent に触れず、取込みが書いた checksum もそのまま残す。dry-run 行には
  `linked_by_import_not_exported` だけを載せる（送らない行に止める警告などの読出時の警告を出さない）。変換は従来どおり全部行う
  （判定が退行しても、空の Canonical を送るのではなく従来の送信に戻るだけにする）。`ProductReader` のページ 1 回の情報警告
  （`PRICES_CONVERTED_TO_TAX_INCLUSIVE`）は取込み品で消費しない。対象はエクスポートの Reader があるエンティティすべて
  （商品・顧客・在庫・受注・クーポン。ColorMe の受注は従来 `ORDER_UPDATE_NOT_SUPPORTED` で見送っていたものが新コードに変わる）。
- **インポート側**: `WooRepository`/`DryRunRepository` が writer を呼ぶ前に `EntityOrigin::blocks_import()` で判定し、mapping が指す実体が
  エクスポートで結ばれていれば `WriteResult( 0, skipped, [ linked_by_export_not_imported ] )` を返す（local_id 0 なので `Importer` は mapping に
  触れず、エクスポートの checksum が残る）。対象は商品・顧客・受注・クーポン。「実体がある」は各 writer の stale-ID 判定と同じ条件
  （商品は posts の行と投稿タイプ、顧客は `get_userdata()`、受注は `wc_get_order() instanceof WC_Order`、クーポンは投稿タイプ）で、
  実体が無い mapping と保護ロールの顧客（取込みが印を書かない）は判定せず従来どおり各 writer に任せる。**在庫**は在庫の mapping ではなく
  商品・バリエーションの mapping で対象を解決する（在庫の mapping が無くても届く）ので、`StockWriter` が解決した対象で同じ判定をする
  （`STOCK_PARENT_OF_VARIABLE` の分岐より前。後ろだと親の ID を返して stock の mapping に取込みの checksum を書いてしまう）。
- **件数**: どちらの向きのスキップも `skipped`・`warned` に数え、**mapping があるときだけ `unchanged` にも数える**（既に結ばれている＝
  `LimitPolicy::used()` に数えられているので、数えないと Pro 案内の「未移行」が過小になる。§10.3 R3-0h の `unchanged` の定義を拡張）。
  2 つの警告コードは情報のみで、`indicates_export_blocking`／`indicates_unresolved_reference`／CSV の note のどれにも入れない。
  本実行では件ごとの警告は残らない（dry-run の CSV にだけ出る。sync-export-tools ルール 1 項目目）。
- **サンプル選定**（§10.2 #8）: エクスポートのサンプルから取込みで結ばれた受注・商品・顧客を除く。
- **商品の複製**: WooCommerce の複製（`WC_Admin_Duplicate_Product::product_duplicate()`）は既定でメタをすべて写すため、
  `woocommerce_duplicate_product_exclude_meta` で `_cbjp_platform`・`_cbjp_remote_id` を外す（`Core\Plugin::boot()`。WC 11 の実ソースで
  バリエーションの複製にも同じ一覧が使われることを確認）。写すと複製が「取込み品」と判定されて黙ってエクスポートされず、
  リンク再構築が同じ remote_id で複製側に mapping を付け替えうる（既存の問題も同時に解消）。
- **受注明細の商品解決**: 取込み受注の明細がエクスポートで作った可変商品を指すとき、そのバリエーションは取込みの印を持たない
  （取込みがその商品を書かなくなったので、以前のように印が付くことも無い）。`ProductResolver::resolve_variation_by_options()` は、印に加えて
  このプラットフォームの variant の mapping で結ばれたバリエーションも対象にする（単純商品が remote_id の mapping で解決するのと揃える。
  印も mapping も無い、店舗が Woo で足したバリエーションは従来どおり対象外。review-loop R1 の独立レビュー A-1）。
- **backlog `e2-2-exporter-core/R2-M-checksum-shared-row` は解消**: 原則として 1 つの mapping 行を両方向が書かなくなった（例外は下の 2）。
- **往復を想定しないため対応しないもの**（2026-10-06 ユーザー決定。上の「前提」）:
  1. エクスポートで結ばれた実体が mapping を失う（クリーンアップ等）と、取込みの向きからは Woo で手作りした実体と区別できない。
     リンク再構築（`MappingRebuilder`）は取込みの印からしか復元しないので、再取込みで商品・受注・クーポンは Woo に作り直され（重複）、
     顧客はメール突合で採用される（R3-5b 以後は紐づけだけで、プロフィールは上書きしない。§10.9）。
  2. 保護ロールが絡むアカウントは印で判定しない（取込みが印を書かない）: 保護ロールで採用された後に `customer` へ降格したアカウントは
     取込みの印が無いのでエクスポートで更新として送られうる。逆にエクスポートで作った顧客が後から保護ロールを持つと、ガードを通らず
     `CustomerWriter` が保護ロールとしてスキップし（local_id はそのユーザー）、`Importer` がその行に取込みの checksum を書く（値は書かない）。
  3. 複数プラットフォーム（v2.0）: P が採用した顧客を Q が採用し直すと `_cbjp_platform` が Q になり、P の取込みはその顧客をスキップする。
  4. エクスポート生まれの顧客にも、受注の取込みで `paying_customer` などの関係の情報は付く（値の上書きではない）。
  5. カテゴリ・タグ・レビューは対象外（エクスポートの Reader が無く、ColorMe は `can_create_category=false`）。BASE（v2.0）で
     カテゴリをエクスポートするようになっても、往復は想定しない（判定を足すのは、一方向の移行で値を壊すおそれが出たときだけ）。
- **検証**: PHPUnit（`EntityOriginTest`・各 Reader・`ExporterTest`・`WooRepositoryTest`・`StockWriterTest`・`ImporterTest`・
  `ExportSampleSelectorTest`・`WarningCodeTest`・`OrderWriterTest`、実配線の往復 `RoundTripOriginTest`）。`mutate-check.sh` で各ガード（Exporter の分岐と
  `unchanged`、Reader 5 つと在庫行の全 5 か所、顧客の作成の印、リポジトリ 2 つ、実体の有無の判定、保護ロール、空のプラットフォーム、
  StockWriter の判定と順序、Importer の `unchanged`、サンプル選定 8 か所〔走査の重複除去・ID でない値の除外を含む〕、複製フィルターの登録、
  受注明細のバリエーション解決〔このプラットフォームの mapping だけ〕）を壊して落ちることを確認（38 種）。サンプル選定の走査は同じ日時の行がページの境目で重複・欠落しないよう
  `orderby => 'date ID'`（HPOS・CPT・`WP_User_Query` とも空白区切りを受け付けることを実ソースで確認）で並べ、ID だけを取得する。
  テストショップでの再リハーサル（`rehearse-colorme` の手順 2・3）は 2026-10-05 のユーザー判断で後回しにし、2026-10-08 に R3-1b〜e とまとめて行った: 取込み直後の往復エクスポートは
  何も送らず ColorMe の差 0、作成エクスポートの後の再取込みは Woo の差 0（記録は `docs/reviews/feat/r3-1-e2e-rehearsal/rehearsal.md`「再リハーサル」）。

#### 商品名の保存形式（R3-1b、issue #99）

R3-1 のリハーサルで、取込みの商品名の保存結果が Action Scheduler のどのランナーで処理されたかで変わると分かった（WP-Cron は未ログインで kses が
`title_save_pre` の `wp_filter_kses` を通し `Tom & Jerry <set>` → `Tom &amp; Jerry `、管理画面から動く非同期ランナーは管理者の Cookie を転送するので
そのまま残る）。WordPress は投稿のタイトルを HTML として保存・表示するので、**Canonical の名前は平文、Woo の名前は HTML** と決め、変換を
`Woo\Support\HtmlText` に集約した（2026-10-05 ユーザー決定「取込みで実体参照にして保存し、エクスポートで戻す」。方式は R3-1b の計画で決定）。

- **取込み**（`ProductWriter::prepare()`）: 名前を `HtmlText::from_plain()` で保存する。`&` `<` `>` を実体参照にし（既存の実体参照も二重に符号化する）、
  バックスラッシュを `&#092;` にする。引用符は kses が変えないので符号化しない（`Men&#039;s` にすると `Men's` で商品を検索できなくなる）。
  二重に符号化するので、名前に文字どおり `&amp;` があっても戻せる。バックスラッシュは `wp_insert_post()` の `wp_unslash()` がランナーによらず
  消していた（WooCommerce のデータストアが slash せずに渡す）。`&#092;` は kses が数値実体参照を正規化した形なので保存で変わらない。
  （WP 7.1 まで。7.2 の kses は `&#92;` に書き換えるので、WP-Cron で保存した値だけ表記が違う。表示・エクスポートの値は同じ。PR #157）
  issue #99 の対応案（`esc_html()`）は、引用符も符号化し既存の実体参照を二重に符号化しないので採らなかった。
- **説明・短い説明**: アダプタの浄化（カラーミーは `Cast::sanitize_html()`）に頼らず、Writer が `wp_kses_post()` してから保存する
  （kses を通っても変わらない形。外部アダプタの値でもランナーで変わらない）。カラーミーの値は既に浄化済みなので結果は変わらない。
  R3-1c（issue #101）からは `HtmlText::sanitize_post_html()`（`<script>`・`<style>` を中身ごと除いてから kses）を使う。
- **バリエーションの名前**は WooCommerce が親の post_title と属性の値から作り、読み込み時に作り直して直接書き戻す（`WC_Product_Variation_Data_Store_CPT::read()`）。
  Writer は触らない（親の名前が決まれば、読み直した名前はランナーによらない。テストで確認）。属性の要約（`post_excerpt`）は下の対象外。
- **エクスポート**: `ProductReader` は名前を `HtmlText::to_plain()`（`html_entity_decode( ENT_QUOTES | ENT_HTML5 )`）で平文へ戻して送る。
  Woo で作られた名前は、管理画面の生の値（`Tom & Jerry <set>`）のことも、REST・kses の条件で実体参照になった値（`Tom &amp; Jerry`、`&hellip;`）のこともあるので、
  5 種類だけを戻す `wp_specialchars_decode()` ではなく全ての実体参照を戻す（店舗の表示どおりの文字にする）。タグは除かない
  （管理者が名前に書いた `<…>` は管理画面に文字として出ているので、そのまま送る）。
- **ターム名**: WP はターム名を常に実体参照で保存する（`pre_term_name` の `_wp_specialchars`。ランナーによらない）ので、グローバル属性の値
  （`VariationAxisResolver::attribute_value()` のタクソノミー分岐・`ProductReader::options()`）も `to_plain()` で戻す。以前は Woo 生まれの
  `Black & White` が ColorMe のオプション値に `Black &amp; White` で送られていた。ローカル属性の値と属性のラベルは生の値なので変えない。
- **表示**: push intent の一覧（`PushIntentPresenter`）が画面へ渡す商品名も `to_plain()` する（React は文字として出すので、実体参照がそのまま見えていた）。
- **既存のデータ**: 取込みの checksum は Canonical（ColorMe の値）から作るので、保存形式を変えても既存の取込み済み商品は「更新」にならず、書き直さない
  （ColorMe 側で変わったときに新しい形で書かれる。v0.1.0 の利用は開発・テストサイトだけで、再リハーサルは `reset-local` から行う）。
  エクスポートでは、名前・ターム名が実体参照だった Woo 生まれの商品の Canonical が変わるので、1 回だけ再送される（意図どおりの修正）。
  ColorMe 側に古いオプション値（`Black &amp; White`）が残っていれば、`ensure_option_values()` が新しい値を追加する（v1.0 前なので開発環境にしか無い）。
- **制御文字**（タブ・改行・復帰を除く `\x00-\x1F`）は kses の `wp_kses_no_null()` が WP-Cron でだけ消すので、`from_plain()` が先に消す
  （実体参照にしても kses が書き換える。review-loop R1 の独立レビュー A-1）。
- **対象外**（backlog `r3-1b-product-name-entities/plan-X1`〜`X3`・`R1-L1`）: 取込み受注の明細名（Woo は HTML として表示時に kses。保存は kses を通らないので
  ランナーには依存しない）、クーポンの説明（`post_excerpt`。ランナーに依存する）、説明のバックスラッシュ、WooCommerce が作るバリエーションの
  `post_excerpt`（属性の要約。ランナーに依存し、名前と違って `read()` は作り直さない）。
- **検証**: PHPUnit（`HtmlTextTest`、`ProductWriterTest` で未ログイン〈kses あり〉と管理者のそれぞれで保存した名前・更新・バリエーション名・説明が一致、
  `ProductReaderTest` で Woo 生まれの名前・取込みの名前の往復・タクソノミー属性、`VariationAxisResolverTest`、`RestControllerTest` の push intent）。
  `mutate-check.sh` で 15 種（Writer の符号化・更新時の符号化・説明の kses 2 か所・制御文字の除去・`ENT_SUBSTITUTE`・バックスラッシュの置換とその順序・二重符号化・
  引用符・復号の範囲・Reader の名前とターム・Resolver・Presenter）がすべて CAUGHT。wp-env の dev サイトでも実際の Writer/Reader で WP-Cron の条件（未ログイン＋`kses_init_filters()`）と管理者の
  保存結果が一致し、読み戻した名前が元どおりになることを確認した。テストショップでの再リハーサル（2026-10-08）で、`run context=cron|admin` の取込みがどちらも
  `check-import` の食い違い 0・Woo の値が全件一致、Woo 生まれの `Fish &amp; Chips &lt;set&gt;` が ColorMe に `Fish & Chips <set>` で作られることを確認した（記録は `docs/reviews/feat/r3-1-e2e-rehearsal/rehearsal.md`「再リハーサル」）。
- **ColorMe のストアフロントでの名前（2026-10-08 の再リハーサルで判明。取込みは R3-1f で対応）**: API の `name` は平文で往復するが、ストアフロントの商品ページ（標準テンプレート）は
  見出しに名前をエスケープせずに出す（`<set>` は要素として消える。`<title>` はタグを除き、`alt` はエスケープする）。API で直接投入した商品も同じなので ColorMe 側の仕様。
  2026-10-08 のユーザー決定で、**取込みは名前をストアフロントに表示される文字にする**（R3-1f）: ColorMe の `ProductTransformer` が `Cast::product_name()`（＝`HtmlText::visible_text()`）で
  タグを除き実体参照を戻してから Canonical に渡す（Canonical の `name` は平文のまま）。抽出は WP の HTML API（`WP_HTML_Tag_Processor::next_token()`）の文字のトークンで、
  ブラウザと同じく文字の `<`（`1<2`）は残り、セミコロンの無い古い実体参照（`&copy2023` → `©2023`）も戻り、閉じていないタグから後ろは出ない。コメントと、HTML API が中身を
  文字のトークンとして返さない要素（`<script>`・`<style>`・`<textarea>`・`<title>`・`<xmp>`・`<iframe>`・`<noembed>`・`<noframes>`）の中身は出さない（ブラウザが表示する
  `<textarea>`・`<xmp>` の中身も出さない。商品名に書く要素ではないので扱わない）。ブラウザが表示しない `<template>` と `<noscript>`（スクリプトが有効なとき）の中も出さない
  （HTML API は中身を普通のトークンとして返すので自分で除く。`<noscript>` はブラウザでは生のテキストなので最初の `</noscript>` まで、`<template>` は入れ子を数えて `</template>` でだけ閉じ、
  別の要素の閉じタグでは閉じない。PR #110 G1-3・G2。CSS の `hidden`・`display:none` は評価しない）。`<br>` とブロック要素（`<p>`・`<div>`・`<li>` など）の境目は空白にし（ブラウザは改行する）、
  空白の連続を 1 つにして前後を除く（`<pre>` の中も。ブラウザは保つが、Woo も名前を HTML として表示するので空白の連続は 1 つに見え、改行を名前に残さない。PR #110 Codex G1-4）。`<` も `&` も無い名前は何も変えない（既存の取込みの checksum を変えない）。表示される文字が無い名前（タグだけ）は元の値を使う（名前を失わない。
  この場合だけ Canonical の名前に HTML が残るが、Woo には `from_plain()` で文字として保存される）。
  `<` か `&` を含む名前の取込み済み商品は、変換で名前が変われば（タグ・実体参照のほか、空白の連続・前後の空白も）次の取込みで一度だけ「更新」になり、ColorMe の値で書き直される
  （他の項目が ColorMe で変わったときと同じ取込みの更新。Woo で手直しした値も上書きされる。R3-3 の changelog に書く）。計画時のユーザー回答: 実体参照も戻す（ColorMe の `<title>` のようにタグだけ除くのではなく、見出しの見え方に合わせる）、警告は出さない。
  **対象外**: エクスポート（Woo で文字として見えている `<…>` は ColorMe で HTML として解釈される。`unfiltered_html` の無い利用者が付けた名前がスクリプトとして動く余地がある。
  既知の限界としてユーザー決定）、受注の明細名（注文時の値〔D10〕。Woo も明細名を HTML として kses して表示するので ColorMe と同じ見え方になる）、
  オプション名・値とカテゴリ名（ストアフロントでの出力を確かめていない）。backlog `r3-1-rerehearsal/F1`。

#### 名前・住所がそろわない顧客の更新と説明の `<script>`・`<style>`（R3-1c、issue #100・#101）

R3-1 のリハーサル（`docs/reviews/feat/r3-1-e2e-rehearsal/rehearsal.md` の所見 B・C）で見つかった 2 件。

- **顧客の更新（issue #100）**: `PUT /customers/{id}` は swagger では必須項目が無いが、ColorMe は名前と住所（市区町村・番地）が無いと 422 にする
  （テストショップで実測。`.claude/rules/adapters-colorme.md`）。以前の `CustomerTransformer::to_update_payload()` は住所 3 点（`pref_id`/`postal`/`address1`）を
  そろえられないと住所を省いて送り、海外の会員の更新が毎回 422・`Exporter` の 1 件失敗（ログは例外のクラス名だけ）になっていた。
  `to_update_payload()` を `?array` にし、名前（空白だけでない・50 文字以内）と住所 3 点を作成と共有の判定で確かめ、そろわなければ `null` を返す。
  `ColorMeAdapter::push_customer()` は作成と同じく API を呼ばずに `PushResult('', skipped, [CUSTOMER_REQUIRED_FIELD_MISSING])` を返す
  （`push_order()` の更新スキップと同じ形。`Exporter` は既存の mapping〔remote_id・checksum〕に触れず、checksum も保存しないので、店舗が住所を補えば次回送る）。
  電話番号は作成だけの必須のまま（更新で必須かは未実測。解決できなければ従来どおり省く）。作成側にも名前が空のスキップを足した（以前は `display_name` 頼みで、空なら 422）。
  D25 で取り込んだ会員はエクスポートしないので、対象は Woo 生まれの顧客で作成後に住所を消した・名前を 50 文字超に変えた場合だけ。
  理由の見せ方は警告コードだけ（2026-10-06 ユーザー決定。dry-run はアダプタを呼ばないので明細・CSV には出ない。作成時と同じ既知の限界。項目別警告の保存は R3-0k の決定どおり v1.1 以降）。
  backlog `e2-3-push-customer/G1-name-length-on-update` は解消。
- **説明の `<script>`・`<style>`（issue #101）**: `wp_kses_post()` はこの 2 つのタグを外すだけで中身の JS・CSS を文字として残し、商品ページに表示される
  （`a<script>console.log("zzr")</script><style>.zzr{color:red}</style>b` → `aconsole.log("zzr").zzr{color:red}b`。wp-env で実測）。
  `Woo\Support\HtmlText::sanitize_post_html()` を新設し、2 つの要素を中身ごと除いてから kses を掛ける。取込みの `Cast::sanitize_html()`（商品の説明・簡易説明・
  スマートフォン用説明、カテゴリ・グループの説明）と、Writer が自分で浄化する `ProductWriter` の説明・短い説明（R3-1b）の両方で使う
  （商品の説明は外部アダプタ・将来の BASE でも同じ結果になる。ターム〔カテゴリ・タグ〕の説明は `TermWriter` が浄化しないので、アダプタが `sanitize_post_html()` を通す。backlog `r3-1c-customer-update-and-script-strip/R1-X1`）。
  - kses と同じく、最初に制御文字を消す（`wp_kses_no_null( …, [ 'slash_zero' => 'keep' ] )`。kses は消してからタグを読むので、`<script\0>` を開始タグと見なさないと中身が残る。PR #106 G1-2）。
  - タグの区切りはブラウザに合わせる: `<` の直後が英字・`/`・`!`・`?` のときだけタグの始まりとし、最初の `>`（無ければ末尾）までを 1 つの区切りにする
    （`wp_kses_split()` と同じく、属性値の中の引用符・`>` は考えない）。区切りの先頭が `<script`・`<style` のものだけを開始タグとするので、属性値
    （`<p title="<script>">`）・CDATA の中の文字は開始タグと見なさない。最初は文字列全体を正規表現で探していたため、属性値・コメント・CDATA の中の
    `<script>`・`<style>` から後ろ（閉じタグが無ければ末尾まで）の説明を消していた（review-loop R1 の独立レビュー A-1。wp-env で実測）。
  - それ以外の `<`（`容量 < 500ml`・`<3`・`<<`）は文字なので `&lt;` にして出す。kses も `pre_kses` の `wp_pre_kses_less_than()` で同じ `<` を文字にするが、
    区切りに含めると後ろの `<script>` が手前の区切りに隠れ、`容量 < 500ml` の後ろの `<style>` の CSS が文字として残った（R1 の作り直しで入り、R2 の独立レビューで判明）。
    生の `<` のまま出すと、除いた前後がつながって kses がタグと見なし、見える文字を消す（`A < B<script>…</script>C > D`）。kses だけの結果と比べると、
    `<` の後ろに `>` がある文（`1<2 and 3>2`）は kses がタグとして消していた部分も文字として残るようになる（ブラウザの表示に近づく。checksum が変わるのはこの形の説明だけ）。
  - 中身はブラウザと同じく生のテキストとして読み、最初の `</script`・`</style`（直後が空白・`/`・`>`）で閉じる（JS の `a<b` をタグと見なさない。`</scripts>` は閉じタグではない。
    閉じタグに `>` が無ければ末尾まで）。
  - 閉じタグが無い要素は除かない（後ろの説明を失わない。kses がタグを外し、中身は文字として残る従来の結果）。
  - コメントは `-->` まで（無ければ末尾まで）。`<!-->`・`<!--->` はブラウザと同じくその場で閉じたコメントとし、`<!---->` にそろえて出す（kses はそのままでは次の `-->` までを
    コメントと読み、後ろの説明を隠す）。kses は `<` を含むコメントを `wp_pre_kses_less_than()` で文字にしてしまい（`<!-- ` が `&lt;!-- ` になる）、コメントアウトした
    `<script>` の中身が文字として出るので、コメントの中では区切りによらずどの `<script`・`<style` も開始タグとし、閉じタグはコメントの中だけで探す。
  - 区切りと閉じタグは `strpos()`・`stripos()` で探す（正規表現の遅延一致は約 1MB のコメントで PCRE の上限に達し、閉じタグの無い開始タグ・`>` の無い閉じタグが
    多い入力では探し直しが二乗になった〔640KB で 1.3 秒・720KB で 5 秒。review-loop R1 で実測〕）。閉じタグの見つからなかった要素名は覚えて探し直さない（時間のテストで固定）。
    PCRE が失敗する経路は無い（kses 自体が同じ入力に 100〜500ms かかり、除去の上乗せはその 1〜3 割）。
  - 既知の限界（どれも R3-1c より前の kses だけの結果と同じかそれ以上）: 引用符で囲んだ属性値の中の `>` の後ろの `<script>`（`<p title="a>b<script>">`）は開始タグと見なす
    （後ろに本物の `</script>` があれば、そこまでの説明を消す）。`<textarea>`・`<title>` の中（ブラウザでは文字）の `<script>` も開始タグと見なす。スクリプトの中の
    `<!--<script` の後ろ（ブラウザは次の `</script>` で閉じない。古い `document.write` の書き方）は区別しない。backlog `r3-1c-customer-update-and-script-strip/R2-L1`。
  - 既存の取込み済み商品は、説明に script/style がある商品だけ Canonical が変わり、次の取込みで更新される（それ以外は checksum 不変で書き直さない）。
- **検証**: PHPUnit（`HtmlTextTest`〔中身ごとの除去・大文字・属性・改行・閉じタグの形〈空白・`/`・属性・`</scripts>` は閉じない〉・中身の `<`・コメント内〈複数行・入れ子の `<!--`・属性値の中も〉・`<!-->`・文字の `<`〈`容量 < 500ml` など〉・`<scripts>` は残る・閉じタグの `>` 無し・属性値／CDATA／閉じていないコメント／閉じタグ無しでは何も除かない・閉じタグの無い開始タグが多い入力の時間〕、
  `CastTest`・`ProductTransformerTest`〔説明 3 種〕・`CategoryTransformerTest`・`TagTransformerTest`・`ProductWriterTest`〔未ログイン〈kses あり〉と管理者の保存が一致し JS・CSS の文字が無い〕、
  `CustomerTransformerTest`〔住所なし・一部・海外で郵便番号なし・海外で住所あり・電話なし・名前の空/空白/50/51 文字を作成と更新の両方〕、
  `ColorMeAdapterTest`〔更新で PUT を送らない・`Exporter` との結合で mapping が残りエラーログが無い〕）。`mutate-check.sh` で除去・顧客の判定の各ガードがすべて CAUGHT（種類と件数は `docs/reviews/feat/r3-1c-customer-update-and-script-strip/R1.md`・`R2.md`）。
  wp-env の dev サイトで、P11 と同じ説明を `Cast::sanitize_html()` と実際の `ProductWriter`（WP-Cron の条件〔未ログイン＋`kses_init_filters()`〕と管理者）に通して JS・CSS の文字が残らず両者が一致すること、
  実アダプタの `push_customer()` が住所の無い顧客の更新で HTTP を一切送らずに警告つきでスキップすることを確認した。テストショップでの確認（`rehearse-colorme` の `check-import`〔script/style の中身が残れば MISMATCH〕と
  手順 3 の顧客の更新）は 2026-10-08 の再リハーサルで行い、P11 の JS・CSS の文字が残らないこと、郵便番号を消した顧客の更新が PUT を送らずにスキップされることを確認した。
  電話番号だけを消した更新は `updated`（ColorMe は会員の更新で電話番号を必須にしない）なので、更新の判定に電話番号は足さない（記録は `docs/reviews/feat/r3-1-e2e-rehearsal/rehearsal.md`「再リハーサル」）。

#### 税区分の見分け方とエクスポートの止め方（D26、R3-1d/e、issue #102・#78）

**問題**: (1) WooCommerce は既定の税区分を有効化したときの言語の名前から作る（`class-wc-install.php` の `WC_Tax::create_tax_class( __( 'Reduced rate', 'woocommerce' ) )`）。
日本語でインストールした店舗の軽減税率の税区分は「軽減税」（スラッグは URL エンコードの `%e8%bb%bd%e6%b8%9b%e7%a8%8e`）で、`reduced-rate` は無い。
プラグインはスラッグ `reduced-rate` を決め打ちしていたため、取込みで 8% の商品が標準（10%）の税区分に入り（`tax_class_missing`。金銭）、エクスポートでは軽減税率の商品が非標準として扱われた（#102）。
(2) `ProductTransformer::requires_hidden_safeguard()` は、非標準の税区分・価格を 1 件も換算できない商品を ColorMe に**作成するときだけ** hidden にしたが、更新では効かず、
次のエクスポートで課税商品として公開された（R3-1 で `zero-rate` の商品で実測。#78）。

**決定**: D26（2026-10-05）と #78 の決定（同日）。計画時のユーザー回答（2026-10-06）: Q1 判定の税率は日本の法定税率の定数、Q2 取込みで 8% の税区分が無くても止めない、
Q3 エクスポートで税率が 1 件も無い既定名の税区分は軽減とみなす、Q4 ColorMe 側の換算不能は本実行のスキップだけ（dry-run には出さない）。

- **正規化モデルの契約は変えない**: `CanonicalProduct::$tax_class` は null＝標準、`CanonicalProduct::TAX_CLASS_REDUCED`（`'reduced-rate'`）＝軽減。これを **Woo のスラッグではなく記号**と位置づけ直し、
  相互変換は Woo 層の `Woo\Support\TaxClass` に集める（原則 1・2）。英語でインストールした店舗（`reduced-rate` に 8%）では Canonical が以前と同じ値で、checksum は変わらない。
- **分類（`TaxClass::classify()`）**: **JP の税率**
  （`WC_Tax::find_rates()` に国 JP。店舗の基準国が JP なら基準所在地の州・郵便番号・市も。国 `''` のワイルドカード行を含む。基準国が WooCommerce 既定の US:CA のままでも JP の税率で判定する）の実効税率
  （`WC_Tax::calc_tax( 100, … )` の合計。7.8%＋2.2% の分割・複合税率も合算。100 倍の整数で比べる）が 10 → 標準、8 → 軽減、それ以外（0% を含む）→ `unsupported`。
  標準の税区分 `''` も同じ（食品だけの店舗が標準に 8% を入れていれば軽減、0% なら止める。review-loop R1-2・2026-10-06 ユーザー決定。計画では「`''` は常に標準」だった）。
  JP の税率が無い: 標準の税区分は標準（税率を設定していない新しい店舗・基準所在地が US のままの店舗で全商品を止めない）。それ以外は、他の地域の税率だけある・存在しない税区分・
  フィルターが壊れた値を返した・文字列でない値（`get_tax_class()` はフィルターを通る外部由来の値。review-loop R1-3）→ `unconfigured`。税率が 1 件も無い → 既定の軽減税率の名前
  （`TaxClass::KNOWN_REDUCED_SLUGS`: `reduced-rate`・「軽減税」・古い訳の「軽減税率」の `sanitize_title()` を固定値で持つ。`__( …, 'woocommerce' )` は text domain の規約に反し、実行時の言語にも左右されるので使わない）なら軽減、それ以外 `unconfigured`。
  1 リクエスト内は `wp_cache` でメモ化する（キーに WooCommerce の税のキャッシュの接頭辞〔税率の変更で無効化される〕・所在地・税区分の一覧を含める。グループは永続しない〔`wp_cache_add_non_persistent_groups()`〕: Redis などに残すとフィルターを通した結果が別のリクエスト・cron に持ち越される。PR #107 G3-B1）。
- **取込み（R3-1e。`TaxClass::resolve()`）**: 軽減の記号は、(1) JP の 8% の税区分（複数なら既定の名前の順 → `WC_Tax::get_tax_class_slugs()` の名前順。どれも 8% で税額は同じなので警告なし）、
  (2) 無ければ税率の無い既定名の税区分（新しい店舗・税計算 OFF の店舗）に入れて `tax_rates_not_configured`（後からその税区分に税率を足せば直る。checksum は保存）、
  (3) どちらも無ければ標準に倒して `reduced_tax_class_not_found`（**本実行は止めない**）。(3) の**商品だけ** checksum を保存しない（`ProductWriter` が `WarningCode::indicates_reduced_tax_class_fallback()` で判定。
  税区分と税率を作ってから取り込み直せば直る。`ImporterTest` で固定）。受注は保存する（共有の `indicates_unresolved_reference()` に入れると、該当店舗で取込みのたびに受注の明細を作り直す。
  受注の金額は ASP の値を明示しており変わるのは税区分の名前だけ）。dry-run の CSV の `note` は `tax_setup_required`（「先に税率を作るよう促す」の実装）。その他のスラッグ（外部アダプタ）は従来どおり。
- **エクスポート（R3-1d）**: `ProductReader` は `TaxClass::to_canonical()` で記号へ（標準は null。標準以外の税区分でも JP 10% なら標準。標準・軽減以外は `woo:` を付けたスラッグにして、
  軽減と判定できない `reduced-rate`〔5% を入れた等〕が記号と同じ文字列になってアダプタの多重防御をすり抜けないようにする。review-loop R1-1）。課税商品（`'taxable' === get_tax_status()`。`is_taxable()`〔税計算 OFF で偽〕
  ではなく、税計算 OFF の店舗でも dry-run と本実行の結果をそろえる）の税区分が `unsupported`/`unconfigured` なら `tax_class_unsupported:{税区分の名前}`（標準の税区分は `Standard`）、
  公開バリエーションの税区分（親と同じ設定なら親の税区分）が同じなら `variation_tax_class_unsupported:{variation_id}`（警告を積むだけで `continue` しない。D22/D23 の母集団を変えない）。
  どちらも `indicates_export_blocking()` に登録（プラットフォーム非依存。`TAX_STATUS_NOT_TAXABLE` と同じ扱い）。標準の親の下の軽減税率のバリエーションは対象外（支払額は一致する。backlog `fix-59-export-price-tax/G1-2`）。
  `StockReader` は止めない（在庫の送信は税区分・表示状態に触れない）。`OrderReader` の明細も `classify()` で判定する（`ORDER_LINE_TAX_CLASS_UNSUPPORTED`）。
- **ColorMe（R3-1d）**: hidden 安全策を削除。`ColorMeAdapter::push_product()` は POST/PUT の前に `ProductTransformer::push_blocker()` を見て、税区分が記号以外（多重防御）なら `tax_class_unsupported`、
  価格を 1 件も換算できない（`shop.json` の税設定が読めない等）なら `product_price_not_convertible` で、作成も更新もせず `PushResult( '', skipped, … )` を返す（`push_customer()` と同じ形。
  `Exporter` は作成なら intent を消して無料枠を返し、更新なら mapping・checksum を残して次回に再試行し、`unchanged` には数えない）。後者は dry-run に出ない（アダプタを呼ばない。既知の限界、Q4）。
  payload の組立て（`base_payload()`）に記号以外の税区分が来たら `LogicException`（判定を通らない呼び出しが増えても `tax_reduced=false` を送らない）。以前の安全策で hidden 作成済みの商品は、Reader が止めるので hidden のまま残る。
- **既知の限界**: 取込みでは標準の商品を常に標準の税区分 `''` に入れる。`''` に JP 10% 以外を入れた店舗（標準を 8% にした食品だけの店舗など）では、ColorMe の標準税率の商品が
  その税率で課税される（エクスポートと違い、取込みの標準側は税率で選ばない。review-loop R1 でユーザーがエクスポートだけ直すと決定。backlog `r3-1de-tax-class-detection/R1-X1`）。
  この変更より前に日本語の Woo へ取り込んだ軽減税率の商品（`tax_class_missing` で標準に入った）は checksum 保存済みで、再取込みでは直らない（v0.1.0 を検証中のサイトが該当しうる。直すなら税区分を手で変えるか、クリーンアップして取り込み直す。→ R3-6a でクリーンアップを削除したので手で変える。R3-6d で readme の changelog に書いた）。
- **検証**: PHPUnit（`TaxClassTest` 23 件〔日本語インストールの再現・標準の税区分の税率・記号との衝突・非文字列・基準所在地の州・分割税率・ワイルドカード・基準国 US・他地域のみ・税率なし・存在しない税区分・壊れたフィルター・キャッシュの追従・候補の順・フォールバック〕、
  `ProductReaderTest`・`OrderReaderTest`・`ProductWriterTest`・`OrderWriterTest`・`ColorMeAdapterTest`・`ProductTransformerTest`・`ExporterTest`〔実際の `ProductReader` を通した dry-run と本実行〕・`ImporterTest`〔作ってから取り込み直すと直る〕・`DryRunReportCsvTest`・`WarningCodeTest`）。
  `mutate-check.sh` で分類の各分岐・候補の順・フォールバック・キャッシュのキー・Reader の判定（商品・バリエーション・`tax_status`・記号への変換・detail）・blocking と CSV の登録・商品だけの checksum 判定・受注の明細・アダプタのスキップと LogicException の 36 種と、review-loop R1 の修正 7 種・ゲート G2 の 1 種〔`TaxInclusivePrice` の非文字列〕がすべて CAUGHT（ほかに等価な置換 1 種〔`OrderItemBuilder` の記号の定数を同じ値の文字列に〕は対象外）。
  wp-env の dev サイトで、`rehearse-colorme` の `tax-classes mode=ja`（日本語インストールの状態）にして、実際の `ProductWriter`（WP-Cron の条件と管理者）で軽減税率の商品が「軽減税」に入り、
  `ProductReader`＋`Exporter` の dry-run（実アダプタ・`DryRunPlatformWriter`）で「軽減税」の商品が軽減の記号で作成対象・「免税」の商品が `tax_class_unsupported:免税` で止まることを確認し、`mode=en` で戻した。
  テストショップでの再リハーサル（2026-10-08、`tax-classes mode=ja`）で、取込みの軽減税率の商品が「軽減税」に入り、作成エクスポートで「軽減税」の商品が `tax_reduced=true` で作られ、
  「免税」の商品が `tax_class_unsupported` で作られないことを確認した（記録は `docs/reviews/feat/r3-1-e2e-rehearsal/rehearsal.md`「再リハーサル」）。

### 10.3 Pro本移行時の重複防止・ツール（D16）

- **本移行**（Pro解除後）: カーソル先頭から全走査。mappings 一致分は checksum 比較のうえ
  **開始時に選択した上書きポリシー**（既存を更新 / 既存はスキップ。デフォルト: 更新）に従い、未取込分のみ新規作成。
  dry-run で「新規◯件・更新◯件・スキップ◯件」を事前表示する
  - **v1.0 の範囲（2026-10-05 決定、R3-1）**: 上書きポリシーの選択式（既存はスキップ）は実装しない。v1.0 の本移行は「mapping のある実体は
    checksum を比べ、変わっていれば更新・同じならスキップ（`unchanged`）」の 1 通りで、上の「既存を更新」に当たる。選択式が効くのは、
    サンプル移行から本移行までの間に ColorMe 側のデータが変わり、かつ店舗が Woo 側で手直しした場合だけで、v1.0 の必須ではないと判断した
    （選択式は `docs/review-backlog.md` の `r3-1-e2e-rehearsal/D16-overwrite-policy` で v1.x 以降に検討する）。
    R3-1 のリハーサルでは、サンプル → キャンセル → 上限解除の本移行で、サンプル・キャンセル前に作成した実体が作り直されず `unchanged`
    になることを実データで確認した（`docs/reviews/feat/r3-1-e2e-rehearsal/rehearsal.md`）
- **リンク再構築ツール**（`POST /tools/rebuild-mappings`）: 再インストール・DB移設等で mappings が失われた場合に、
  SKU（商品）/ email（顧客）/ `_cbjp_remote_order_number` メタ（受注）で既存Wooデータと突合して mappings を再構築
- ~~**サンプルクリーンアップツール**（`POST /tools/sample-cleanup`）~~（**R3-6a で削除**。§10.0）: 無料版サンプル由来のWooデータと対応 mappings を一括削除。
  対象は mappings の記録に基づき、実行前に削除件数を表示して確認を取る（本移行前のリセット・サンプル再選定に使用）
- ~~**県コード修復ツール**（`GET/POST /tools/repair-states`。issue #46）~~（**R3-6a で削除**。2026-10-09 決定。§10.0）: PR #44 より前にインポートした顧客・受注の都道府県（`state`）の是正。
  Scan（読取専用）で補正が必要な件数を確認してから Repair を実行する。詳細は下記「県コード修復ツール（issue #46）」
- **アップセル表示**（**D27 で無料版から外し、R3-6a で削除した**。以下は削除前の記録）: dry-run で総数が判明するため、上限到達時に
  「移行対象◯件のうち10件を無料版で移行済み。残り◯件は Pro 版で移行できます」と具体数で表示（`GET /limits`）
  - **件数の内訳と Pro への言及の切替（2026-09-26 決定、issue #55）**: 当初は dry-run の `processed` と移行済み件数（`used`）の差を
    「Pro 版で移行できる残数」としていたが、差には価格未設定・blocking 警告等で **Pro 版でも移行できない件数**が含まれ、上限未到達でも
    「Pro 版が必要」と誤表示していた（E2-4 実機E2E）。`Importer`/`Exporter` の totals に checksum 一致スキップの件数 `unchanged` を追加し、
    dry-run の `created + updated + unchanged` を「移行できる件数」とする。表示は「移行できるが未移行（= 移行できる件数 − `used`）」と
    「どの版でも移行できない（= `processed` − 移行できる件数）」に分け、後者は Pro に触れず dry-run レポートへ誘導する中立文言にする。
    Pro 版への言及（見出し文を含む）は、新設フィルター `cbjp/limits/pro_url`（既定 `''`）が有効な URL を返すときだけ出し、リンクを付ける。
    空なら Pro に触れず「無料版はサンプルを移行します。N 件は未移行です」とだけ示す（v1.0 と同時に Pro 版を販売するかの判断を後回しにできる）。
    フィルターの戻り値は外部コード由来の信頼境界（原則8）のため、文字列かつ `http`/`https` の URL だけを `esc_url_raw()` して `/limits` の
    `pro_url` に載せ、それ以外は `''` として扱う。フロントは `target="_blank" rel="noopener noreferrer"` で開く
  - **実装（R3-0h、issue #55）**: 上の決定からの差と実装の要点。
    1. `unchanged` は `skipped` の内訳（`skipped` の意味は変えない）。`Importer`/`Exporter` の checksum 一致スキップの分岐だけで数える。
       `Exporter` は blocking 判定が checksum 一致より先なので、移行済みの実体が後から止まる状態になっても「移行できる」には入らない。
       **D25（R3-1a）で、往復の向きで送らない／上書きしないスキップのうち mapping があるものも数える**（既に結ばれていて `used` にも
       数えられているため。§10.2「往復の扱い（D25）」）。
       導入前に完了したジョブの `totals_json` には無く（`GET /runs/{id}` は生の JSON を返す）、フロントは内訳不明として扱う。
       導入（プラグイン更新）をまたいで続いたジョブは、`JobManager::decode_totals()` が `empty_totals()` をマージするため導入前のページ分が 0 のまま
       `unchanged` が載り、「移行できない」が過大になる（既知の制限。更新と長い dry-run が重なったときだけ。R1-3）。
    2. **在庫・レビューは内訳を出さない**（計画時に決定）: dry-run は対象商品が未移行だと在庫を全件スキップする
       （`STOCK_PRODUCT_UNRESOLVED`／`STOCK_PRODUCT_NOT_EXPORTED`）ため、式どおりだと商品を移行すれば移行できる在庫まで「移行できない」と
       表示してしまう。「プレビューで N 件、移行済み M 件。サンプル商品の分だけ移行します」とだけ示す（dry-run の件数が移行済み数を上回り、
       かつ商品に「移行できるが未移行」が残っている〔商品の内訳が不明なときも出す〕とき。商品を移行し終えた後に残る在庫は止まる商品の分で、
       どの版でも移行できないため。R1-1 で追加）。
    3. **「未移行」が 0 件なら行を出さない**（計画時に決定）。「移行できない」件数は未移行がある行に併記する（dry-run の結果・CSV には既に出ている）。
    4. Pro への言及は見出しだけに置き、各行は `pro_url` の有無によらず同じ中立文言にする。見出しは `pro_url` 有効時「無料版はサンプルを移行します。
       未移行の分も Pro 版で移行できます」＋リンク、空なら「無料版はサンプルを移行します」だけ。
    5. 内訳が分からない（dry-run が無い・`unchanged` の無い導入前のジョブ）ときは従来の「上限に到達。dry-run で残りを確認」文言に
       フォールバックする（上限に達しているときだけ）。
    6. 近似: `used`（mappings＋未解決 push intent）は後から止まる状態になった移行済み実体や ASP 側で削除された実体も含むため、
       「未移行」＝`migratable − used` は過小になりうる（0 で下限）。export の dry-run はアダプタの送信時スキップ（必須項目欠落の顧客等）を
       反映しないため「未移行」が過大になりうる。
    7. `LimitPolicy::pro_url()` は `esc_url_raw()` の前に scheme（http/https）と host の有無を確かめる（scheme の無い `example.com/pro` には
       `esc_url_raw()` が `http://` を補い、`https:example.com/pro` は host が無いまま通すため。実測）。フロントも `sanitizeProUrl()` で多重に確かめる。
       `/limits` ルートには `platform` の `args`（`type: string`）を追加し、`?platform[]=x` を 400 にした（以前は `(string)` キャストで警告）。
    8. リンクは `ExternalLink` に `rel="noopener noreferrer"` を明示する。WP 7.1 コア同梱の `wp-components`（実行時に使われる）の `ExternalLink` は
       npm 版（28.x）と違って `rel` を付けない（実測）。
    9. 計算は純粋関数 `src/components/upsell-breakdown.ts` に置き、wp-scripts 同梱の Jest（`npm run test:js`。CI・`quality.sh` にも追加）で単体テストする。
       フロントの `sanitizeProUrl()` もサーバーと同じく `https:example.com` のような `//` の無い形を拒否する（`URL` は補って通すため。R1-4）。
    10. タブは dry-run の件数を前回値へマージして保持する（対象を絞った再 dry-run の後も他エンティティの件数を残すため）。新しい dry-run を始めたら、
        その対象エンティティの前回の件数を捨てる（`withoutDryRunTotals()`）。一部のジョブが失敗・キャンセルしたとき、前回の内訳が今回のものとして
        残らないようにするため（PR #87 G1-1/G1-2）。「移行できない」の案内先は dry-run レポートと Logs タブ（remote_id 欠損のように CSV に行を
        作れない項目は Logs にだけ残る。G1-3）。
    実機確認（mock アダプタ `mockv`、Export タブ）: dry-run 9 件（移行できる 4・止まる 5）→ 上限 2 の export で 2 件作成、の状態で
    「Products: 9 found by the preview, 2 migrated, 2 not migrated yet. 5 cannot be migrated as is. …」と表示（修正前なら「残り 7 件は Pro 版が必要」）。
    `pro_url` 空では Pro に触れず、設定時は見出しにリンク（`target="_blank" rel="noopener noreferrer"`）が付くことを確認した。

#### ツールの実装詳細（F1-7）

- **サンプルクリーンアップ**（`Woo\Tools\SampleCleanup`、`GET/POST /tools/sample-cleanup`。**R3-6a で削除**。以下は削除前の記録）: `cbjp_mappings`（platform単位）を正とし、
  指す先の実体が `_cbjp_platform` メタで自プラットフォーム所有と確認できるものだけ削除する。所有権が無い・実体が既に無い行は
  mapping 行だけ外す（`unlinked`）。削除順は order → stock/review（mapping行のみ）→ product（`VariationWriter::find_owned_variation_remote_ids()`
  + `remove_all()` で所有 variation を先に削除）→ variant → coupon → customer → tag → category → 所有添付（`_cbjp_platform` + `_cbjp_source_url` 付き
  attachment のうち、親投稿が無い／削除済みで、既存タームの `thumbnail_id` でもない**孤児**のみ。mappings を失った店舗でクリーンアップを実行しても
  残っている商品・タームの画像を道連れにしない）。
  **顧客**: `CustomerWriter` は email 突合で採用した既存 WP ユーザーにも `_cbjp_platform` を書くため、新規作成時にのみ書く
  `_cbjp_created_by_import` マーカー（値は**作成したプラットフォームID**。不変で、採用では書き換えない）が自プラットフォームと一致し、
  別プラットフォームが現在リンク中（`_cbjp_platform` が他プラットフォーム）でなく、店舗スタッフ権限（`PROTECTED_ROLES`）を持たず、
  実行中の管理者自身でもないアカウントを、**実行者が `delete_user` 権限を持つ場合のみ** `wp_delete_user()` する（ルートの `manage_woocommerce`
  だけでは shop_manager が WP 管理画面でできないアカウント削除を行えてしまうため）。それ以外はリンク用メタ（`_cbjp_platform`/`_cbjp_remote_id`。
  自プラットフォームがリンクしている場合のみ）を外して残し、マーカーは残す（別プラットフォームがリンクを解いた後に作成元が再び取り込めば削除できる）。
  ただし**自プラットフォームが作成したアカウントが mapping に残っているのに実行者が `delete_users` を持たない場合は、実行自体を 403 で拒否**する
  （unlink だけして mappings とサンプルセットをリセットすると、無料版の顧客上限（`LimitPolicy`）を回避してアカウントを増やし続けられるため。
  アーキテクチャ原則 7）。
  **プレビュー**（`GET /tools/sample-cleanup`）は mapping 行数ではなく、`run()` と同じ所有権・実在・権限判定で「削除される件数」と
  「mapping を外すだけの件数」をエンティティ別に返し、`requires_delete_users` / `can_delete_users` / `sample_selected`（mapping が無くても
  サンプルセットだけ残っている場合に「選定のクリア」として実行できる）を併せて返す。
  **バッチ契約**: Action Scheduler ジョブにはせず、1リクエストで予算（100実体。商品削除に伴う variation も数え、予算を使い切った時点で
  取得済みページの残りも次のバッチへ回す）まで削除して `has_more` を返し、管理画面がループする（削除済み行は消えるため cursor 不要）。全て消え切った呼び出しで残骸 mappings（`delete_for_platform()`）と `cbjp_sample_{platform}` を削除し、
  次回 import でサンプルが再選定される（§10.2 #7）。実行中のジョブ（pending/running/paused）がある間は 409。削除中は `SideEffectGuard` で
  メール・在庫復元を抑止する
- **リンク再構築**（`Woo\Tools\MappingRebuilder`、`POST /tools/rebuild-mappings`）: D16 の記述（SKU/email/注文番号突合）に対し、実装は
  各 Writer が Woo 側実体へ必ず書く **`_cbjp_platform` + `_cbjp_remote_id`（受注は `_cbjp_remote_order_number` = `CanonicalOrder::remote_id()`）
  メタを主キー**に走査する（category/tag は term meta、product/variant/coupon は post meta、customer は user meta、order は `wc_get_orders()`。
  受注の `meta_query` は HPOS の `OrdersTableQuery` しか解釈せず、レガシー投稿型ストレージでは WC 9.2+ が非対応引数として無視するため、
  HPOS 有効時の最適化としてのみ付け、どちらの構成でも取得後に `_cbjp_platform` を検証したものだけを対象にする。cursor の前進はクエリが
  返した件数で判定する）。SKU/email 突合は「本プラグイン外で作られた Woo データを ASP に紐付ける」動作になり誤リンクの危険があるため採用しない。
  checksum は null で upsert し、次回 import で必ず再検証させる。stock（product/variant から再解決される）と review（v1.0 に Writer 無し）は対象外。
  予算 200 件/リクエストで `{entity, offset}` の cursor を返し、管理画面がループする（upsert は走査結果を変えないため offset ページングで安定）

#### 県コード修復ツール（issue #46）

> **R3-6a で削除した**（2026-10-09 決定。§10.0「決め残し」3）。以下は削除前の記録。

PR #44 より前のコードは ColorMe の `pref_id` をそのまま `JP%02d` にしていた（恒等変換）ため、それ以前にインポートした
顧客・受注の `billing_state`/`shipping_state` は 23 県で誤っている（§「E2-3 PR-B」）。是正手段は次の理由で「ASP を正として再取得し、
`state` のみを条件付きで補正する」ツール（`Woo\Tools\PrefStateRepair`、`GET/POST /tools/repair-states`、Tools タブの
「Repair prefecture data」）になった。

- **再インポートでは直らない**: Canonical は生の `pref_id` を保持し変換は Writer 側で行うため、対応表を直しても checksum は変わらず
  `Sync\Importer` の checksum 一致スキップに阻まれる。checksum を無効化する案は、店舗が Woo 側で手直しした他フィールドまで D16 の既定
  （上書き）で巻き戻すため不採用。
- **Woo 側だけでは判別できない**: 保存されるのは変換後の `state` のみで、顧客と受注請求先（`customer_snapshot` は `OrderWriter::meta_extras()` が
  破棄）の生 `pref_id` は残らない（受注配送先だけは `_cbjp_sale_deliveries` に残るが、ロジックを二系統にしないため使わない）。修正前後のデータは
  値だけでは区別できず（入れ替え・巡回のため、全件へ表を適用すると修正後データを壊し、二重適用では別の県になる）、5巡回・4巡回の 9 県は
  手作業/SQL で一括変換してしまうと戻せない。
- **判定**（側ごと＝請求先・配送先を独立に）: ASP から権威の `pref_id`（p）を単一 ID 取得（顧客 `fetch_customer_by_remote_id()`、受注
  `fetch_order_by_remote_id()`。`PlatformAdapter` に追加）し、現在の state（s）が旧出力（`JP{p}`）と一致し、かつ正しい値（`JP{表[p]}`）と異なり、
  **かつ国・郵便番号（数字のみ）・番地が ASP 由来の期待値（`AddressMapper::to_woo()` の出力）と一致する**場合に限り `state` のみを更新する。
  `s == 正しい値` は変更しない（冪等）。それ以外（手修正・ASP 側の住所変更・郵便番号/番地の不一致）は変更せず `unverified` として報告する
  （その県自体は旧バグの影響を受けなくても、現在の state が「旧バグが別の県で出力しうる値」のまま残っている場合は ASP 側で県が変わった可能性があるため、`ok` とは断定せず `unverified`）
  （state だけ書き換えて「新しい県＋古い郵便番号」のキメラ住所を作らない）。旧出力が取りうる state は 23 値に限られるため、それ以外の値の実体は
  ASP に照会せず「被害なし」と確定する（表は `AddressMapper::state_code()` から導出し複製しない）。旧恒等変換（`legacy`）はツール内の private に
  留め、新規書込みへの誤用の誘い水になる `AddressMapper` には置かない。
- **Scan と Repair は同一の判定関数を共有**し、書込みだけが異なる。REST は GET（Scan。Woo のデータについて読取専用。バッチごとの集計を `cbjp_logs` に1行記録する）/POST（Repair）で分け、`dry_run` の真偽値パラメータは
  作らない（欠損・型違いが書込み側に倒れる fail-open の排除。`sample-cleanup` の preview/run と同じ流儀）。`PrefStateRepair::run()` の `$apply` も既定値なし。
- **対象の絞り込み**: mappings が指す実体のうち、実在し、`_cbjp_platform` が自プラットフォーム（所有判定に不変の作成マーカー `_cbjp_created_by_import` は使わない。それは「誰が作成したか＝削除してよいか」の判定用で、
  `CustomerWriter` は email 突合で採用した既存アカウントにも住所を書くため、その誤った state もインポートが書いたものとして修復の対象になる）、顧客はスタッフ権限（`CustomerWriter::has_protected_role()`。
  `CustomerWriter` は住所を書かずにスキップするため、その state は店舗自身のデータ）でなく、受注は `WC_Order`（refund 除外）かつ `trash`/`checkout-draft` でないもの。
  該当しなければ `skipped`。新規実体は作らないため `LimitPolicy` の累積カウントに影響しない。
- **ASP アクセスは単一 ID 取得に限定**: 一覧の `ids` は受注で「直近7日」に絞られる可能性がある（要検証#18）ため使わず、日付窓の影響を受けない
  `GET /sales/{id}.json` / `GET /customers/{id}.json` を使う。無料版の上限（顧客 10・受注 10）で 1 サイト最大約 20 行のため、1 リクエスト 20 照会
  （`PrefStateRepair::DEFAULT_BUDGET`）・`{entity, offset}` の cursor で十分。**未接続・レート制限・ASP 障害は例外にせず**、処理済みの `counts` と失敗した行を
  指す `cursor` を返して中断する（503/409/502。UI は件数を失わず同じ位置から再開できる。処理は冪等）。分類は `PrefStateRepair::classify_api_failure()`:
  **認証エラー（401/403）またはアダプタが `context['not_connected'] === true` で明示した「未接続」だけを 409 にする**（ステータス 0 は `HttpClient` の通信断・
  `ColorMeClient` の JSON 破損でも使われるため、0 を一律に「再接続」と案内すると一時的な通信断でも店舗を再認可へ誘導してしまう。`ColorMeAdapter::client()` が
  文脈で明示する）。クライアント側スロットル（`RateLimitExhaustedException`）と、ASP が 429 を返してリトライ上限に達した場合（`ApiException::is_rate_limited()`）は 503
  （`Retry-After`）。アダプタが単一 ID 取得に非対応（`UnsupportedOperationException`）の場合は 501 `cbjp_repair_unsupported`（再開しても同じ結果になるため cursor は返さない）。
  ASP が返した記録の `remote_id` が要求と一致しない場合は信用しない（`unavailable`）。
- **書込み**: 顧客は `update_user_meta`（`CustomerWriter` と同経路）、受注は `WC_Order` CRUD（HPOS 対応）を `SideEffectGuard` で囲む。補正が必要な実体だけ `save()`
  する。補正した実体に監査メタ `_cbjp_state_repaired`（側ごとの from/to の JSON。同じ側を再度補正しても最初の `from`＝本当の元の値は保持）を残す。
  **`WC_Abstract_Order::save()` は保存中の例外を内部で握りつぶしてログに残すだけで ID を返す**（WC 11.1 の実ソースで確認）ため、書き込めたことは DB からの読み直しで確認し、
  一致しなければ（`update_user_meta()` は同値更新でも失敗でも false で区別できないため顧客も同様）その1件だけを `skipped`（保存失敗）として先へ進む。
  確認が無いと、保存に失敗したのに「補正した」と報告してしまう。
- **既知の制限**（PR 本文にも記載）: (1) `WC_Order::save()` は `date_modified` を現在時刻へ更新する（実測: WC 11.1.1・HPOS 有効。`set_date_modified()` で戻しても保持できない）。
  (2) 受注の保存は `woocommerce_update_order` を発火するため、Analytics 取込みの Action Scheduler アクションと `order.updated` Webhook が飛ぶ（無料版の上限内なので件数は小さい）。
  (3) `wc_customer_lookup.state`（Analytics の顧客テーブル）は `update_user_meta` では更新されない。(4) 本ツールの実行前に手作業/SQL で都道府県を一括変換した実体のうち、
  巡回置換の 9 県（19〜23・25・26・28・30）は `unverified` のまま救済できない。(5) 実店舗の実 API での確認は ColorMe 認証情報待ち（要検証#18 と合わせて）。
  (6) **「Sample data cleanup」を先に実行すると、email 突合で採用した既存アカウントは修復できなくなる**: `SampleCleanup::remove_customer()` は削除せず残すアカウントから `_cbjp_platform`/`_cbjp_remote_id` を外し
  mapping も消すため、ASP の ID を失って本ツールが列挙できない（インポートが書いた誤った state は残る）。**修復はクリーンアップより前に実行する**（UI の説明文にも明記）。
  クリーンアップ時に出自を残す設計変更は本 PR の範囲外（backlog）。なお、そのアカウントが次回のインポートで再び選ばれれば、現行コードの Writer が正しい state で上書きする。

### 10.4 付帯機能（D17）

- **dry-runレポートのCSVダウンロード**: 変換結果・警告（未マッピング決済方法、SKU重複、バリエーション軸超過等）を全量出力（F1-6 PR-A実装済み）
- **移行後検証レポート**: エンティティ別件数と受注合計金額の ASP / Woo 突合を実行結果画面に表示
- **301リダイレクトCSV**（Pro機能・Pro側で実装）: 旧商品URL→新商品URLの対応表を mappings から生成
- **エクスポート実行前の本番書込み警告**: 無料版のサンプル10件でも ASP 本番環境に書き込むため、
  実行前に確認ダイアログでテストショップの利用を推奨する

#### dry-runレポートCSVの実装詳細（F1-6 PR-A）

- **生成経路**: `Woo\Writer\EntityWriter::validate()`（`write()`と参照解決・値検証ロジックを共有する新設メソッド）
  → `Woo\DryRunRepository`（`Sync\WooWriter`実装。`validate()`しか呼ばず何も永続化しない）
  → `Sync\Importer::process_items()`がページ単位で`Sync\DryRunItemRepository`へバッチ記録
  → `Admin\DryRunReportCsv`が`GET /runs/{run_id}/report`（`Admin\RestController::get_run_report()`）でCSVをストリーミング配信
- **保存**: 新テーブル`cbjp_dry_run_items`（`(job_id, entity, remote_id)`のUNIQUE KEY + `ON DUPLICATE KEY UPDATE`で再実行冪等）。NULL許容カラムを持たず、`label=''`/`existing_local_id=0`を「無し」の番兵値とする（生SQLがnullを空文字に変換する罠を回避）。保持期間は`cbjp/dry_run_items/retention_days`フィルター（既定30日）で`Sync\LogCleanup`の日次ジョブに相乗り
- **CSV列**: `entity, remote_id, label, operation, existing_local_id, warning_code, warning_detail, note`。1アイテム×1警告=1行に展開（`WarningCode::split()`で`:`区切りを最初の1つだけ分割）。`note`列は`WarningCode::indicates_mapping_required()`が真の警告（`category_map_unresolved`と、R3-0m で加えた`payment_method_unmapped`/`shipping_method_unmapped`。マッピング設定〔Mappings タブ〕を追加すれば消える）に`mapping_required`、`WarningCode::indicates_tax_setup_required()`が真の取込みの警告（`reduced_tax_class_not_found`・`tax_rates_not_configured`。WooCommerce の税の設定で軽減税率の税区分と JP の 8% を作れば消える。D26・R3-1e）に`tax_setup_required`、`indicates_pending_export()`が真の警告に`reference_pending_export`、`WarningCode::indicates_reference_not_found()`（R3-6c1 より前は `indicates_order_reference_unresolved()`）が真の警告（`order_line_product_unresolved`/`order_customer_unresolved`。R3-0n）に`reference_unresolved`（未インポート、またはASP側で削除済み・インポート対象外。実店舗の受注では、この2コードの参照先はすべて ColorMe 側で削除済み〔404〕で、先にインポートしても消えなかった）、`WarningCode::indicates_pending_import()`が真の警告（`indicates_unresolved_reference()`の集合＋`stock_product_unresolved`から、前述の2コードと`order_line_variation_unmatched`〔商品は取込み済み。注記なし〕を除いたもの）に`reference_pending_import`を付与（初回dry-runではmappingsが空なため大量に出る「未インポートが原因の未解決」を、実際の不整合と区別するため。在庫は親商品未解決だとアイテム自体を保存しないためchecksumキャッシュ判定の対象外だが、レポート上は同じ注記を付ける。F1-5実機確認で判明）。UTF-8 BOM付き。全ASCII制御文字（タブ/CR/LF含む）を除去したうえで、OWASP CSVインジェクション対策として`=`/`+`/`-`/`@`始まりのセルに`'`前置
- **警告の説明の列（R3-0k、2026-10-07）**: 末尾に `severity`・`message`・`action` を足した（既存の列と `note` は変えない。見出しと `severity` の値は翻訳しない安定キー）。
  説明は `Woo\WarningCatalog::describe( $warning, $direction )` が返す。`severity` は `blocking`（この警告のため書かない・送らない）／`action_required`（書いた・送ったが対処が要る、
  または代替値で書いた）／`info`（対処不要の知らせ）／`unknown`（カタログに無いコード。外部アダプタ独自のコード等。楽観的に `info` へ倒さない）。
  `message` は原因と結果、`action` は店舗ができる対処（何もできない警告は空）。**同じコードでも取込みとエクスポートで意味が違う**（通貨の不一致は取込みでは保存し、
  エクスポートでは送らない等）ため、カタログは「コード × 向き」で引き、向きは run の種別から決める（`DryRunReportCsv::direction_for_job_type()`。`dry_run`/`import` → 取込み、
  `dry_run_export`/`export` → エクスポート）。ただし `customer_account_protected` だけは同じ向きでも行の種別で結果が違う（顧客の行はプロフィールを書かずに飛ばし、
  受注の行はゲスト受注として書く）ので、行の `entity` も渡して顧客は `blocking`・受注は `action_required` にする（種別が分からなければ `blocking`。PR #108 G4）。detail が人に意味のあるコードは detail を差し込んだ文言（`%s`）を持ち、detail が空なら差し込まない文言を使う。
  壊れた翻訳（余分なプレースホルダ）で `sprintf()` が例外を投げても CSV の出力を止めず、detail を差し込まない文言へ倒す。
  CSV はユーザーの言語で書く（`get_run_report()` が書き出しの間だけ `switch_to_user_locale()`。リンクは `<a href>` の非 JSON の要求で `_locale=user` が効かず、
  そのままではサイトの言語になって管理画面と食い違う）。カタログは `WarningCode` の全定数について両方向の説明を持ち（`WarningCatalogTest` がリフレクションで強制）、
  `indicates_export_blocking()` が真のコードはエクスポートで `blocking`。`VARIATION_STOCK_MANAGEMENT_MIXED` はプラットフォームの能力で止まるかが決まるが、
  v1.0 の同梱アダプタ（ColorMe）では止まるので `blocking` にしている（バリエーション単位で在庫管理できるアダプタを足すときは見直す）
- **dry-runでは判定できない警告**（保存を実際に試みないと分からない、またはネットワークI/Oを伴うため`validate()`では意図的に実行しない）: `PRODUCT_SAVE_FAILED` / `ORDER_CREATE_FAILED` / `COUPON_SAVE_FAILED` / `TERM_CREATE_FAILED` / `TERM_UPDATE_FAILED`（更新パスのバリデーション失敗のみ。新規作成パスの名前衝突は`term_exists()`による事前チェックで`write()`と共有し判定可能） / `VARIATION_SAVE_FAILED` / `VARIATION_REMOVED` / `VARIATION_PRICE_INVALID` / `VARIATION_SNAPSHOT_INCOMPLETE`（`VariationWriter`は親ID確定後にしか走らないため） / `IMAGE_DOWNLOAD_FAILED`（dry-runは実際のダウンロードを行わない） / `CUSTOMER_CREATE_FAILED`（`CUSTOMER_EMAIL_CONFLICT`は`email_exists()`による読取専用の事前チェックで`write()`と共有し判定可能）
- **F1-6の残作業（PR-B）**: React Import タブ（エンティティ選択・dry-runプレビュー・CSVダウンロードリンク・進捗ポーリング・結果レポート・上限到達時のPro案内）と Logs タブのUI実装。バックエンド（本節の内容）はPR-Aで完結し、`GET /runs/{run_id}`（進捗）・`GET /runs/{run_id}/report`（CSV）・`GET /limits`（Pro案内用の残数）は実装済み

#### 移行後検証レポートの実装詳細（F1-7）

- **ASP側の金額**: `Sync\Importer::process_items()` が `CanonicalOrder` の `totals['total']` を、書込の成否・checksum 一致スキップに関わらず
  全 processed 分で `remote_amount`（1/100 単位の int。`Support\Money` で文字列解析し float を使わない）へ累積し、`JobRepository::empty_totals()` の
  キーとして job の `totals_json` に永続化する（`JobManager::merge_totals()` はページ毎に加算）
- **集計**（`Sync\VerificationReport`、`GET /runs/{run_id}/verification`。`type=import` の run のみ。dry-run は 400）: ジョブごとに
  `processed`（この run で ASP から取得）/ `written`（created+updated）/ `skipped` / `warned` を totals から、`linked`（mappings が指す
  ローカルIDの重複除去数）/ `existing`（`Woo\Tools\LocalEntityLookup` が 200 件ずつ実在確認。受注は要件どおり `wc_get_order()` のみで判定し
  ゴミ箱は不在扱い）/ `missing`（= linked − existing）を現在の Woo から算出する。受注は `remote_amount` と、実在するリンク済み受注の
  `WC_Order::get_total()` 合計（`local_amount`）を `"1234.00"` 形式の10進文字列で返す。通貨は店舗通貨（`currency`）と ASP 側
  （`platform_currency` = `OrderWriter::PLATFORM_CURRENCY` = JPY）を分けて返し、両者が異なる場合（`currency_mismatch`）は `OrderWriter` が
  金額を換算せずそのまま保存しているため UI は金額突合を「不可」として扱う。F1-7 より前のジョブ（`totals_json` に `remote_amount` 無し）は
  ASP 側合計を null（不明）で返す
- **解釈**: ASP側は「この run で取得した全件」（無料版の上限でスキップした分を含む）、Woo側は「リンク済みで実在する全件」（プラットフォーム
  全体・全期間）とスコープが異なる。UI（`src/components/VerificationReport.tsx`）は単なる一致/不一致ではなく差の向きを行ごとに示す:
  `missing`（実体を失った mapping → warning。Rebuild links / 再 import を案内）、`fewer`（Woo 側が取得件数より少ない → info。無料版の上限・
  スキップ・警告）、`more`（Woo 側が多い → info。過去の run で取り込んだ分、ASP 側で減った場合等）、`amount`（件数一致で受注合計のみ不一致 → warning）、
  `reconciled`。全ジョブが completed の import run にのみ表示する（failed/cancelled を含む `isTerminal` だけでゲートしない）

### 10.5 パスワード設定メール（Pro。D28・2026-10-09）

取込みは顧客を 24 文字のランダムなパスワードで作り（`Woo\Writer\CustomerWriter` の `wc_create_new_customer()`）、通知メールを送らない（`01-plan-colorme.md` の顧客の項「通知メールは送らない」、
§5「受注インポートの詳細（D10）」6 の副作用の抑止）。顧客がログインするには、自分で「パスワードをお忘れですか」から設定し直すしかない。
Pro アドオンに、取込みで作った顧客へパスワード設定の案内を一斉に送る機能を付ける。移行の後に管理者が別の操作として始めるので、移行の副作用でメールを出さない方針とは両立する（取込み自体は引き続きメールを送らない）。
コードは Pro アドオンにだけ置く（D27）。
~~公開の後に出す（§10.0「決め残し」6）。~~ → **Pro の v1.0 に含める**（2026-10-13 決定。タスクは `docs/10` Phase 3 の R3-10）。

設計の要点（Pro の実装で守る）:
1. **リンクの期限**: WordPress のパスワード再設定キーは既定で 24 時間で切れる（`check_password_reset_key()` の `password_reset_expiration`、既定 `DAY_IN_SECONDS`）。
   WooCommerce の新規アカウントのメールのパスワード設定リンク（`WC_Email_Customer_New_Account::generate_set_password_url()`）も `get_password_reset_key()` の同じキーで、期限も同じ（2026-10-09 に wp-env の実ソースで確認）。
   一斉に送ると後から開く顧客の多くで切れるので、メールにパスワード忘れのページ（`wc_get_account_endpoint_url( 'lost-password' )`）を「期限が切れたら再発行」として添える。
   期限をサイト全体で延ばさない（全ユーザーの再設定リンクが長く有効になる）。
2. **送る相手**: 取込みで作った顧客（`_cbjp_created_by_import`）だけ。メールの一致で結んだ既存のアカウント（自分のパスワードがある）と保護ロール（管理者・ショップマネージャー）には送らない。
   R3-5b 以後は「その顧客のために作ったアカウント」（`CustomerWriter::owns_profile()`。作成時の顧客 ID `_cbjp_created_remote_id` も一致）に絞る（§10.9）。
   送った日時をユーザーごとに記録し、二重送信を防いで途中から再開できるようにする。~~すでにパスワードを設定し直した顧客を除くかは実装で決める。~~
   → **すでにパスワードを設定し直した顧客は除く**（2026-10-13 ユーザー決定）。判定の方法（判定の材料が無い顧客〔0.1.0 で取り込んだ顧客など〕の扱いを含む）は R3-10 の計画で決める。
   → **決定（2026-10-13、R3-10 の計画）**: 作成時のパスワードのハッシュの控えと比べる。控えの無い顧客は判定できないので送る。0.1.0 で取り込んだ顧客も推定して、管理者が含めたときに送る（下の「R3-10 の実装」）。
3. **送る時期**: 新しいストアに切り替えた後に管理者が手動で始める。先に管理者宛てのテスト送信と文面の確認ができるようにする。
4. **送り方**: Action Scheduler で少しずつ送り、失敗した宛先を記録する。レンタルサーバーの送信数の上限に当たりやすいので、SMTP プラグインの利用を案内する。
5. **文面**: ストアの移転とパスワード設定の案内だけにし、宣伝を混ぜない（宣伝を含むと特定電子メール法の対象になりうる）。デザインは WooCommerce のメールのテンプレートに揃える。

#### R3-10 の実装（2026-10-14。ブランチ `feat/r3-10-password-setup-email`）

**計画のユーザー決定（2026-10-13）**: 判定できない顧客は送る（画面に件数を別に出す）。一斉送信の開始・再開だけキーの有効化が要る（件数の確認・テスト送信・取消は要らない。D30 の延長）。
0.1.0 で取り込んだ顧客の救済策も R3-10 に含める。

**パスワードを設定し直したかの判定**（`PasswordEmail\RecipientPolicy`）:
- `CustomerWriter` が作成の直後に `_cbjp_created_password_fingerprint` = `hash( 'sha256', user_pass )` を書き、今の値と `hash_equals()` で比べる。どの経路で変えても検出できる（顧客の再設定・プロフィール・管理者）。
  `user_pass` を変えるのは、それらと認証に成功したときの再ハッシュ（＝パスワードを知っている）だけ。再取込みの `wp_update_user()`（`user_pass` を渡さない）と `get_password_reset_key()`（`user_activation_key` だけ）は変えない。
  ハッシュそのものは複製せず、salt にも依存させない（鍵を替えたサイトで全員が「設定し直した」に化けない。bcrypt の前処理の鍵も固定）。控えが読めない値なら「設定し直した」に倒す。
- 控えの無い顧客（この版より前の取込み・0.1.0）は、WP の `reset_password()` と WooCommerce の再設定が書く `default_password_nag` があれば「設定し直した」。無ければ判定できない → 送る。
  プロフィールの画面から変えた人は見分けられない（受け入れた）。
- 使わなかったもの: WooCommerce の `wc_last_active` は受注の保存（`OrdersTableDataStore`・CPT のデータストア）でも更新され、取り込んだ受注を持つ顧客にも付くので、ログインした印にならない。
  パスワード変更のフックで記録する案は、Pro を入れる前・止めている間の変更を取りこぼす。

**送る相手**（判定の順。画面の件数と送る直前の両方で同じ判定）: 存在する → 保護するアカウントでない（`has_protected_role()`。マルチサイトのこのサイトでロールの無い人も保護側）→
取込みで作った（作成の印が今の紐づけ〔`_cbjp_platform`・`_cbjp_remote_id`〕と一致する `CustomerWriter::is_created_for()`。`owns_profile()` から切り出した。紐づけの顧客 ID が空なら作ったとみなさない）か、
0.1.0 の推定を管理者が含めた → 送信の記録が無い → パスワードを設定し直していない → メールの形が正しい（`is_email()`）→ 再設定が許されている（`wp_is_password_reset_allowed_for_user()`）。

**0.1.0 の推定**（`PasswordEmail\LegacyAccountEstimator`。ユーザー決定）: 0.1.0 の `CustomerWriter` は作成の印を書かなかった（印は F1-7 から）。`cbjp_mappings` に作成時刻は無い（`synced_at` は upsert のたびに動く）ので、
**ジョブの時間帯**で推定する: 作成の印が無く紐づけの印があり、`user_registered` が同じプラットフォームの 0.1.0 の顧客の取込みジョブの `[created_at, updated_at]` に入る（両端を含む。UTC の文字列のまま比べる）。
- 使うジョブは 0.1.0 のものだけ: totals に F1-7 で足した `remote_amount` が無い（続きを今の版が処理したジョブには既定値がマージされて付く）・状態が completed か failed で孤立の回復のエラー（`action_lost`・`fatal_error`）でない・作った件数が 1 以上。
  今の無料版は終わった後のジョブの `updated_at` も動かす（`cancel_run()`・孤立の回復・Retry）ので、取消・未終了・回復したジョブの窓は後から広がりうる。
- どれかのプラットフォームで推定した件数が窓の作った件数の合計を超えたら推定をすべて捨てる。推定は画面に一覧で出し、開始のときのチェックボックス（既定は外れ）で含めたときだけ送る（0.1.0 は既定で顧客を 10 件しか取り込まなかった）。
- 既知の限界（R1-L1。backlog）: 0.1.0 で失敗した顧客のジョブを今の版で Retry し、最初のページで例外になると（`mark_failed('exception')`。totals は更新されない）、
  `updated_at` だけが今になり、窓が広がったまま使われる。件数の安全網と管理者の選択で実害は抑えられる。
- **推定は送る相手の判定にだけ使い、作成の印は書かない**（R3-5b の保護を緩めない）。送り先はアカウントの今のメールなので、推定を誤っても乗っ取りの経路にはならない
  （0.1.0 がメールを ASP の値に同期したアカウントは、攻撃者がもともと「パスワードをお忘れですか」で乗っ取れた状態で、この機能が新しく作る経路ではない）。
- ジョブの記録は無料版の新しい拡張点 `Sync\JobHistory::jobs()`（行の値をそのまま返す読取り。判定はしない）から読む。拡張点の版を 4 にした（§10.0「Pro が使ってよい無料版の API」）。

**メール**（`PasswordEmail\PasswordSetupEmail extends WC_Email`。`EmailRegistry` が `woocommerce_email_classes` で登録）: WooCommerce > 設定 > メール で件名・見出し・追加の文の編集と無効化ができ、テンプレート
（Pro の `templates/emails/`。Pro の zip に `templates/` が増えた）はテーマで上書きできる。`customer_email`・`manual`。
- **CC・BCC を付けない**: 付けると全員の有効なリンクが他の宛先に届く。WooCommerce 9.8〜11.1 はすべてのメールに CC・BCC の設定があり、11.2 の `supports_cc_bcc()` の後もフィルター
  （`woocommerce_email_cc_recipient_{id}`）は効くので、`supports_cc_bcc()` を false にし、`get_cc_recipient()`・`get_bcc_recipient()` を空にし、設定の欄も外し、
  `get_headers()` の結果からも `Cc:`・`Bcc:` の行を除く（`woocommerce_email_headers` で全メールに BCC を足す汎用のスニペット。review-loop R1-L5）。
  親のプロパティ `$supports_cc_bcc` は宣言し直さず、メソッドは戻り値の型を付けて上書きする（WooCommerce が型を付けると全メールのクラスの読込みが止まる。R1-L4・R2-3）。WooCommerce の新規アカウント・再設定のメールも CC・BCC を付けない。
- mailer のインスタンスは 1 つなので、宛先ごとの値（ユーザー・宛先・宛名・リンク）は送るたびに設定し直し、送り終えたら消す。送れたかは自前の `send_to()` が `send()` の結果で返す（`Throwable` も失敗）。
- `WC_Email` は autoload できず `WC()->mailer()` の初期化で読まれるので、インスタンスは登録のコールバックの中でだけ作り、使う側は mailer から引く。
- 設定のリンクは WooCommerce の新規アカウントのメールと同じ形（パスワード忘れのエンドポイントを `action=newaccount&key=…&login=…` で開く）を `add_query_arg()` で組み立てる
  （WooCommerce のように文字列をつなぐと、プレーンなパーマリンクで `?` が二重になる）。期限（`password_reset_expiration`、既定 1 日）と、切れたときのパスワード忘れのページ（`wp_lostpassword_url()`）を添える。
  マイアカウントのページが公開されていない・エンドポイントが空なら、開始の前に断り、送信中なら止める。
- テスト送信と WooCommerce のメールのプレビュー（`woocommerce_prepare_email_for_preview`。既定ではダミーの受注を入れる）は見本の名前と見本のリンクで描き、再設定キーを作らない。
- プレーンテキストでは URL を文の外に出す（`esc_html()` を通すと `&` が `&amp;` になりリンクが壊れる）。

**一斉送信**（`PasswordEmail\Campaign`・`Sender`・`SendLock`。独立レビューの指摘で計画を直した）:
- 状態は option（autoload なし。JSON の文字列）: **制御**（run の ID・状態 running／completed／cancelled／stopped と理由・チェーンのトークン・推定を含めるか）と、run ごとの**進捗**（カーソル・件数・最後のバッチの時刻）・
  **0.1.0 の推定**の行（名前に run の ID。開始は制御の CAS の前に新しい run の行を作り、負けたら消し、勝ったら前の run の行を消す。開始・取消・次の開始がほぼ同時に重なっても、
  遅れた古い要求が新しい run の行を書き換えない。PR #135 G3-2）。
  制御の遷移は直前に DB から読んだ値と一致するときだけ書く CAS で、進捗はバッチだけが CAS で書く（1 つの option だと、取消をバッチの書き戻しが消して送り続ける）。
  開始は制御の CAS に勝ってから進捗と推定を作り直す（同時の開始で負けた側が勝った run の進捗を書き換えない）。
- Action Scheduler の `cbjp_pro_send_password_emails`（グループ `cart-bridge-jp-pro`）の引数は `[ run_id, token ]`。トークンが今の制御と一致するバッチだけが進み、次のバッチを予約するときと再開のときにトークンを替える
  （古いチェーン・2 回目の再開の要求は進めない。取消・再開のフォームは画面が見た run とトークンを持つ）。
- 1 バッチは option の行の排他（`INSERT IGNORE`・期限切れは CAS で奪う・自分の値のときだけ消す。期限 5 分）の中で動く。排他は借りで、送る前と状態を書く前に `SendLock::renew()`（値がまだ自分のときだけ期限を延ばす CAS）で延ばし、
  延ばせなければ（1 通の送信が期限より長引いて他のバッチが取った）何も書かずに止まる（PR #135 G1-4）。ID 順にカーソルの次から候補（`_cbjp_remote_id` を持つユーザー）を見て、
  20 通・25 秒・候補 200 件のどれかで区切り、60 秒後に次を予約する（`cbjp/pro/password_email/batch_size`・`…/interval`。範囲に収める）。排他を取れなければ、今のチェーンなら同じトークンで後に回す。
- 宛先ごとに: 制御を読み直す（取消・別の run なら止まる）→ ユーザーのキャッシュを捨てて判定をやり直す → **送る前に** `sending:{run}:{時刻}` を記録し、DB から読み直して書けたことを確かめる
  （メタのフィルター・DB の失敗で書けないまま送ると最大 1 通を守れないので、書けなければ送らない。続けて 3 人書けなければ止める。PR #135 G1-6）→ 再設定キーを作って送る → `sent:{run}:{時刻}`。
  送れなければ記録を消して失敗の記録（理由のコード）を残し、次の run で送り直す。`sending` のまま残った顧客（処理の途中で落ちた）は画面に出し、管理者が「未送信に戻す」で送り直せる（最大 1 通を優先）。
  「未送信に戻す」は読んだ値のままの行だけを消す（`DELETE … AND meta_value = 読んだ値`。`delete_user_meta()` は行を選んでから ID で消すので、その間にバッチが `sent` に書き換えた行も消してしまう。PR #135 G1-2）。
  取消は取り消した run の予約（引数の先頭が run の ID）だけを外す（取消の直後に始まった別の run の予約まで消さない。G1-1）。
  送れた・送れなかったの記録も、記録がまだ自分の書いた `sending` の値のときだけ書き換える（送信が長引く間に管理者が未送信に戻し、別の run が送った記録を上書きして 2 通目を送らせない。G2-2）。
  壊れた記録は送り直さない側に倒す: `sent:` で始まる値は送信済み（「未送信に戻す」の対象の SQL と同じ区切り）、それ以外は途中で止まった扱い（G2-1）。
  続けて 3 通送れなければ止める（SMTP の上限で残りを全員「失敗」にしない）。候補を DB から読めなければ（照会のエラー。`$wpdb->last_error`）完了にせず止める
  （空のページを「見尽くした」と読んで残りの顧客を黙って飛ばさない。画面の件数は、読めなかったら少なく出うると知らせる。PR #135 G3-1）。
- 中断の検出: running なのに、この run のこのトークンの生きた予約（pending・in-progress）が無く、最後のバッチから排他の期限より長く経ったときだけ「中断」と出して再開を出す
  （取り消した run の残りの予約を生きている証拠にしない。照会の DB エラーは `$wpdb->last_error` で見分けて「確かめられない」とし、中断と言わない。無料版の `live_action_job_ids()` と同じ。PR #135 G2-3）。Pro の停止時に予約を消す処理は置かない（R3-9 と同じく画面で回復する）。
- 再設定キーを作ると `wp_update_user()` が走り、顧客ごとに `profile_update`・`retrieve_password_key` が動く（他のプラグインが反応しうる）。画面の案内に書いた。

**画面**（`Admin\PasswordEmailPage`。`LicensePage` がメニューとタブを持つ。通知は共通の `Admin\AdminNotice`）: 件数（送る相手・判定できない・前回の失敗・外した理由別）、0.1.0 の推定の一覧、
前回の送信の状態、テスト送信・開始（「ストアがこのサイトへ移った」の確認と送り先の `home_url()`。`wp_get_environment_type()` が production でなければ追加の確認）・取消・再開・未送信に戻す、
送る前の注意（送信数の上限と SMTP・広告を入れない・リンクの期限・再設定キーの副作用・ASP がメールを確かめていない場合・対象外のアカウント）。

**extras の信頼境界**: extras は `_cbjp_{key}` に書かれ、meta_key の照合は大文字小文字を区別しないので、`CustomerWriter` は予約した鍵（紐づけ・作成の印・控え）と `pro_` で始まる鍵（Pro の記録 `_cbjp_pro_*`）、
`^[a-z0-9_]+\z` に合わない鍵を書かない（原則 8。R3-5b review-loop R2 の除外を一覧にした）。

**確認**: 品質チェック一式（無料版 1391 件・Pro 973 件・Jest 111 件）、ガード 50 か所余りのミューテーション（検出されなかった 3 件はテストを足した。等価なものは推定を含めない run の推定の省略〔`Campaign::start()` も空にする〕・
`init_form_fields()` の CC・BCC の欄の除外〔WooCommerce 11.2 は `supports_cc_bcc()` が false なので欄が元から足されない。11.1 まで向け〕）。dev サイトで、一時の mu-plugin で `pre_wp_mail` を記録し、取込みで作った顧客 2 人・設定し直した顧客・メールの一致で採用した既存のアカウント・
0.1.0 相当（窓の内と外）を用意して、キーなしの開始の拒否・テスト送信・推定を含めた開始 → Action Scheduler で 3 通送信 → 完了・CC/BCC の無い見出し・名前のエスケープ・取消（予約も消える）を確かめ、
送ったリンクを curl で開いて WooCommerce の「Set password」の画面からパスワードを設定でき、控えとの比較で「設定し直した」と判定されることを確かめた。
管理画面のタブと WooCommerce のメールの設定（CC/BCC の欄が無い・プレビューが見本の名前）を目視し、「1 customers」の複数形を直した。取込みで作った顧客 3,000 人で、画面の件数の集計は 0.3 秒・推定は 0.08 秒だったので、件数は transient に入れず毎回数える。ただし読んだユーザーのキャッシュを 500 件ごとに捨てる
（捨てないとメモリが顧客数に比例して残り、3,000 人で +53.7 MB〔1 万人前後で管理画面の 256 MB を超えうる〕。捨てた後は +0.7 MB。review-loop R1-1）。「未送信に戻す」は送信の記録を持つユーザーだけを引く。作ったものはすべて消した（dev サイトの既存の取込み済みの顧客 15 人は確認の間だけ仮の送信済みの記録で外し、後で消した）。

### 10.6 モノレポの構成（D29・R3-7）

D29 の実装（R3-7）で決めた細部。プラグインの動作は変えていない（main の旧手順で作った zip と比べ、ファイルと中身は Composer の autoloader のクラス名の接尾辞と webpack のモジュール番号を除いて同じ）。

**配置**: 無料版は `plugins/cart-bridge-jp/`、Pro アドオンは `plugins/cart-bridge-jp-pro/`、開発ツール（composer・npm・phpcs・phpstan・CI・`bin/`・`.claude/`・docs）はルート。
docs・ルールに書いた `includes/`・`src/`・`tests/` などのパスは、断りが無ければ無料版のディレクトリからの相対パス（R3-7 より前の記録も同じ）。

**Composer**: 無料版は今までどおり同梱の `vendor/autoload.php` で読み込むので、プラグインごとに実行時の `composer.json`（require は php・ext、`autoload` → `includes/`、`autoload-dev` → `tests/unit/`）と `composer.lock` を置く。
ルートの `composer.json` は開発ツールだけを持ち、`post-install-cmd` で各プラグインの `composer install` を実行する。`autoload-dev` を残すのは、dev サイトの mock アダプタ（`verify-with-mock-adapter`）がテストの `MockPlatformAdapter` を使うため。
Pro の `composer.json` の `name` は無料版と別にする（同じだと autoloader のクラス名が同じになり、両方を読み込んだときに二重宣言になる）。

**wp-env**: 2 つのプラグインを `./plugins/<slug>` でマウントする（コンテナ内のパス `wp-content/plugins/cart-bridge-jp` とポートは変わらない。Pro は無料版の後に並べ、両サイトで有効になる）。
テスト・i18n・スキルの `wp eval-file` がルートのファイル（PHPUnit・`bin/`・`.claude/skills/**/php`）を使うので、ルートを `wp-content/cbjp-dev` にマウントする。wp-env は `0.0.0.0` で待ち受け、ルートには資格情報（`colorme.env`）とリハーサルの出力があるので、ルートの `.htaccess`（`Require all denied`）で拒否し、`bin/check-dev-mount.sh`（`quality.sh`・CI）が両サイトで 403 を確かめる。
R3-7 より前はルートをプラグインとしてマウントしていたため、`colorme.env` が `wp-content/plugins/cart-bridge-jp/colorme.env` で HTTP 200 で読めた（実測。R3-7 で 404 になった）。

**品質ツール**:
- PHPUnit: プラグインのマウントを cwd にして、ルートの PHPUnit で実行する（`composer test:wpenv:free`/`:pro`。引数は PHPUnit に渡る）。別のパスから起動すると、プラグインとテストが 2 つのパスから読まれ `CBJP_URL` もずれるので、ブートストラップが止める。
  無料版のブートストラップは WooCommerce と無料版だけを読み込み、Pro のブートストラップは WooCommerce → 無料版 → Pro の順に読み込む。
- PHPStan: 無料版の設定は無料版だけを解析・走査する（無料版が Pro を参照すると「不明なクラス」で失敗する。依存は Pro から無料版への一方向）。Pro の設定（`phpstan-pro.neon.dist`）は独立したファイルで、無料版を走査に含める（NEON の includes は paths を連結するので include しない）。
- PHPCS: ruleset は 1 つ（無料版・`bin`・`.claude/skills`。テキストドメイン `cart-bridge-jp`。`.claude/worktrees` は Claude Code のワークツリーなので対象にしない）。Pro は `--runtime-set text_domain cart-bridge-jp-pro` で別に検査する（コマンドラインのファイル指定が ruleset の `<file>` より優先される）。
- JS: ルートの `package.json` のまま（依存・lock は変えない）。`wp-scripts` に `--source-path`・`--output-path` を渡す。`bin/i18n.sh` はプラグインのディレクトリで POT を作り（参照パスと JSON の名前は R3-7 の前と同じ）、`npx wp-env` だけはルートから呼ぶ（wp-env は呼び出したディレクトリから `.wp-env.json` を探す）。

**配布物の検査**（`bin/build-zip.sh`。CI の Distribution ジョブと `release.yml` が使う）: 無料版を `vendor/` 抜きで一時ディレクトリへ写し、そこで `composer install --no-dev -o`（開発用の vendor を壊さない。~~`.distignore` が `composer.json` を除くので、~~ 除く前の写しで実行する。R3-4a から無料版の zip は `composer.json` を含み、Pro の `.distignore` は除く）→ `.distignore` で写して検査 → zip。
検査: 最上位は許可したものだけ（本体・`uninstall.php`・`readme.txt`・`composer.json`〔R3-4a。§8「リリースと wordpress.org への配信」〕・`includes/`・`build/`・`vendor/`。~~`languages/`~~ は issue #144 で外した〔訳を同梱しない。§6「翻訳（R3-2）」〕）、`includes/` は git が追跡しているファイルと一致、`vendor/` は autoload だけでテストの名前空間を含まない、Pro のコード上の識別子（`CartBridgeJP\Pro`・`CBJP_PRO_`・`cbjp_pro_`・`cbjp/pro/`・`cart-bridge-jp-pro`）が PHP・JS・JSON に無い。readme などの文章は対象にしない（Pro への案内のリンクを書ける。ガイドライン 11）。

**Pro アドオンの骨組み**: `Requires Plugins: woocommerce, cart-bridge-jp`、`plugins_loaded` の優先度 20（無料版の 10 の後）で WooCommerce と無料版を確かめ、無ければ管理画面に通知を出して起動しない（fatal にしない）。HPOS 互換を宣言する。
名前空間 `CartBridgeJP\Pro\`、接頭辞 `cbjp_pro_`・`CBJP_PRO_`、フック `cbjp/pro/...`、テキストドメイン `cart-bridge-jp-pro`。配布物（zip）・翻訳・ライセンス・リリースのタグは Pro の公開準備で決める。

### 10.7 Pro のライセンスキーと購入前の配布（D30・2026-10-11）

**経緯**: D27 で「ライセンスが無い間は顧客・受注・クーポンを各 100 件まで試用できる」とし、数え方と選び方を §10.0「決め残し」4 に残した。2026-10-11 に検討した結果:
- 数え方: 1 回の実行ごとに数えると、繰り返し流して全件を移せるので上限にならない。累計（`cbjp_mappings` の件数。旧 D15 と同じ）で数えるしかない。
- 選び方: 種類ごとに API の並びの先頭から 100 件ずつ選ぶと、受注の購入者のほとんどが取り込んだ顧客に含まれず、受注が顧客に結び付かない（未解決の警告が付く）。返金保証が無い（D14）ので、試用の結果が不具合に見えるのは販売に響く。
  最新の受注 100 件とその購入者を選べば結び付くが、R3-6a で削除したサンプルの選定（`SampleSelector`・`ExportSampleSelector`）、カラーミーの受注一覧の直近 7 日の窓（§9 #14）を遡る処理、選んだ一覧の保存と選び直しの手順を Pro に作り直すことになる。
- ユーザーの判断で、件数の試用そのものをやめた。

**決定**:

| キーの状態 | 顧客・受注・クーポン | アップデート |
|---|---|---|
| 有効化していない | **dry-run だけ**（件数無制限。全件の警告レポート・CSV） | 届かない（販売サイトから入手し直す） |
| 有効化済み（期限内） | dry-run・取込み・エクスポート | 届く |
| 有効化済み（期限後。D14） | 同上（そのサイトでは期限後も使える） | 届かない |

新しいサイトでの有効化は期限内だけ（D14）。パスワード設定メール（R3-10）は、キーが無くても送る相手の確認・テスト送信・取消ができ、一斉送信の開始・再開だけキーの有効化が要る（§10.5「R3-10 の実装」）。

**購入前の配布**: 販売サイトで Pro を **0 円の注文**として配る（2026-10-11 ユーザー決定）。利用者の流れ:
1. 販売サイトで Pro を 0 円で注文してダウンロードする
2. インストールして dry-run を回し、顧客・受注・クーポンの全件の警告レポートを見る
3. 購入するとライセンスキーが届く
4. 入れた Pro の設定画面にキーを入れて有効化する（入れ直しは不要）。取込み・エクスポートとアップデートが使えるようになる

0 円の注文にするのは、ダウンロードした人の連絡先が残り、サポートと更新の案内に使えるため。販促のメールを送るなら受信の同意を取る（特定電子メール法）。

**採らなかった案**:
- 件数の試用（D27 の各 100 件）: 上の経緯。
- キーが無くても全機能を使える（キーは更新のためだけ）: 一度買えば、更新の止まった zip を次の案件でも使い続けられ、D14 の「新規案件では買い直し」が成り立たない。
- キーが無ければ何もできない: 顧客・受注を一度も確かめずに買うことになり、返金保証なしと相性が悪い。
- 登録・注文の要らない直リンク: 試す手間は最も少ないが、ダウンロードした人の連絡先が残らない。
- GitHub Release の URL を利用者向けの入手先にする: 同じリポジトリで無料版もリリースするので「最新」が無料版を指しうる。利用者には販売サイトの方が分かりやすい。

**守ること**:
1. キーの確認と、キーが無い間の dry-run だけの制限は Pro のコードだけが持つ（§10.0「無料版で守ること」1・3）。無料版は「拡張が自分の種類を dry-run だけにできる」汎用の口だけを持ち、理由の文（「キーを有効化すると取り込める」など）は Pro が REST の宣言で渡す。無料版に実体の名前・ライセンスで分岐するコードを置かない（`CLAUDE.md` 原則 7）。
2. Pro が無いとき無料版の画面に何も出ないこと、無料版自身の機能を灰色・押せない形にしないこと（§10.0「無料版で守ること」2。ガイドライン 11）をテストで固定する。キーが無い間の実行の選択肢をどう見せるか（出さないか、選べない理由を添えるか）は R3-8b の計画で決める。
   → **決定（2026-10-11、R3-8b の計画）**: 選べる（既定の選択は今までどおり。取込みは全部、エクスポートはベータ〔D24〕以外を選ぶ。選んだものは dry-run に含める）。選択肢の下に注記と Pro の理由を出し、実際の取込み・エクスポートはその種類を送らない（下の「R3-8b の実装」）。
3. 制限はサーバー側（実行の作成）でも掛ける。画面を通らない REST からの実行も止める。エクスポート（Woo → ASP）も同じ。
4. Pro は GPL でソースも公開しているので、制限は破られない仕組みである必要はない（ライセンスの価値はアップデート・サポート・手間の無さ。D29）。判定を作り込むより、キーが無い間に何ができるかを分かりやすく示すことを優先する。
5. Pro の設定画面（キーの入力欄・有効化の状態）は PHP で描く（Pro は JS を持たない。§10.0「決め残し」2）。

**zip とリリース**: Pro 用のタグ（例: `pro-v1.0.0`。`v*.*.*` は無料版が使う）を push すると、CI が Pro の zip を作って中身を検査し、GitHub Release に添付する（無料版の `release.yml` と同じ仕組み）。
同じ zip を販売サイトの API Manager の製品（キーを持つサイトへの更新配信）と 0 円の商品の両方に置く。1 回のアップロードで両方を賄えるか（同じファイルを指せるか）は販売サイトを作るときに確かめ、無理ならリリースのたびに 2 か所へ上げる手順を決める。

**タスク**（`docs/10` Phase 3）:

| ID | 内容 |
|---|---|
| R3-8a | ライセンスのクライアント（WooCommerce API Manager の有効化・無効化・状態確認）と Pro の設定画面 |
| R3-8b | キーが無い間は dry-run だけ（無料版の汎用の口と Pro の判定。R3-8a のキーの状態を使う） |
| R3-8c | 更新の配信・`Update URI`（backlog `r3-7-monorepo/R1-L4`）・Pro の zip（`bin/build-zip.sh` を Pro にも）・Pro 用のタグと GitHub Release |
| R3-8d | Pro の i18n（`load_plugin_textdomain()`・POT・日本語訳。backlog `r3-7-monorepo/G1-1`・`r3-6c1-move-commerce-to-pro/R1-L4`）。R3-8a〜c で足す文字列もまとめて訳すので最後に行う |

販売サイト（WooCommerce＋API Manager・有効期限の起点のカスタマイズ・適格請求書・0 円の商品）はリポジトリの外で並行して用意する。販売サイトの URL が決まるまで R3-4（readme の FAQ への URL の追加と 1.0.0）は終わらない。

#### R3-8a の実装（2026-10-11。ブランチ `feat/r3-8a-license-client`）

**API Manager の実測**（販売サイトがまだ無いので、手元の API Manager 3.6.0 を dev サイトに一時的に入れて測った。2026-10-11 ユーザー決定。
応答は Pro の `tests/fixtures/api-manager/`。本番の販売サイト〔その時点の版。3.6.0 の時点で 3.8.1 が出ている〕での再確認は R3-8c の要検証）:
- 入口は `<販売サイト>?wc-api=wc-am-api`。サーバーは `$_REQUEST` を読むので **POST の本文で受け付ける**（公式のクライアント 2.12.2 はクエリ文字列で送り、キーがアクセスログに残る。Pro は本文で送る）
- **エラーでも HTTP 200**。本文は `{"success":false,"code":"100","error":"…","data":{"error_code":"100","error":"…"}}`。成功は `success:true` と、有効化 `activated:true`・無効化 `deactivated:true`・状態確認 `status_check`（`active`/`inactive`）と `data.activated`。
  エラーの文に HTML（「My Account」へのリンク）が入ることがある
- `instance` はサーバー全体で一意（`UNIQUE KEY`・190 文字）。同じ instance での 2 度目の有効化は「already been activated with the same unique instance ID」で断る。無効化は instance で消す
- **期限の後**: 最初の状態確認で、サーバーがそのサイトの有効化を消して `inactive`（`friendly_api_key_expiration_date: "Expired"`）を返す（`get_row_data_by_api_key()` が期限内のリソースしか見ないため）。以後の無効化は「could not be deactivated」で必ず失敗する。
  **猶予期間**（API Manager の設定。この版の既定で 14 日。応答の `next_payment` が「Renewable until: …」）の間は、**新しい instance の有効化が通る**。猶予期間が過ぎるとリソースごと消え、有効化・無効化・状態確認のすべてが「No licensing resources exist」になる（猶予期間 0 の販売サイトでは期限の直後からこうなる。ソースから。未実測）
  → D14 の「新しいサイトでの有効化は期限内だけ」を厳密にするなら、販売サイトで猶予期間を 0 にする（販売サイトの確認事項。`docs/10` R3-8 の「販売サイト」）
- 製品を「無制限の有効化」にすると、`total_activations_purchased` は 100000 で返る（D14 のサイト数無制限）

**形**（Pro だけ。無料版は変えない。`CartBridgeJP\Pro\License\`・`Pro\Admin\LicensePage`）:
- `LicenseConfig`: 接続先の URL と製品 ID は定数 `CBJP_PRO_LICENSE_API_URL`・`CBJP_PRO_LICENSE_PRODUCT_ID`（メインファイルで `if ( ! defined() )`。既定は `''`・`0` で「未設定」。wp-config.php で上書きできる）。
  URL は `wp_parse_url()` で scheme（http/https）と host を確かめ、資格情報を含む URL は受けない。製品 ID は正の整数だけ（数字の列は `PHP_INT_MAX` を超えないものだけ。PR #123 G1-2）。**販売サイトが決まるまで空のまま**（→ 2026-10-23 の Pro 1.0.0 で `https://wc.artws.info/`・41019 を入れた → どちらも誤りで、正しくは `https://wc4jp-pro.work/`・10551（2026-12-24 ユーザー訂正。Pro 1.0.1 で直した。issue #158）。形だけの検査では誤りを通したので、`LicenseConfigTest` と `bin/check-pro-zip.php` が販売サイトの値そのものに固定する）で、`LicenseConfigTest` が `CBJP_PRO_VERSION` 1.0.0 以上で空のまま・https でないままの公開を止める（実行時の定数ではなく、メインファイルの `define()` の既定値を読む。wp-config.php で定数を定義した環境でも配る zip の値で判定するため。review-loop R1-4）
- `LicenseClient`: `wp_safe_remote_post()`（timeout 15 秒・**転送しない**〔`redirection` 0。転送先へキーを運ばない〕）。パラメータは本文（`wc_am_action`・`api_key`・`product_id`・`instance`・`object`〔scheme を外した `home_url()`〕・有効化だけ `software_version`）。
  応答はフェイルクローズ: HTTP 200・JSON のオブジェクト・`success === true`（実 bool）・操作ごとの印（実 bool）がそろったときだけ成功。状態確認は `status_check` と `data.activated` が食い違えば解釈しない。サーバーの文はタグ・制御文字を除いて 300 文字まで
- `LicenseStore`（2026-10-11 ユーザー決定: **キーは暗号化・有効化の状態は平文**）: option `cbjp_pro_license_key`（`sodium_crypto_secretbox`。鍵は `wp_salt( 'auth' )` に Pro 固有の文脈を足して導く。無料版の `TokenStore` と同じ方式だが、`TokenStore` は Pro が使ってよい API に無いので Pro に持つ）、
  `cbjp_pro_license_state`（`activated` は `'yes'`/`'no'`、`activated_at`、`product_id`）、`cbjp_pro_license_instance`（初めて使うときに `random_bytes()` で 16 進数 32 文字を作り、無効化しても残す。`wp_generate_password()` は pluggable で `random_password` フィルターも掛かり、パスワードの規則を足すプラグインが記号を混ぜると形が崩れて呼ぶたびに作り直すので使わない。review-loop R1-3。初めての作成は `INSERT IGNORE` で原子的に行い、勝った値を DB から読み直す〔同時に届いた 2 つの有効化が別々の値を作り、サーバーで有効化した instance と保存した instance がずれないため。`add_option()` は `ON DUPLICATE KEY UPDATE` で既存の行を上書きするので使えない。PR #123 G1-1〕。保存した値を読み直せない〔DB の失敗〕ときは要求を送らず `STORAGE_ERROR` にする〔保存していない instance を送ると、次の要求で別の instance を作ってずれる。PR #123 G2-B1〕）、`cbjp_pro_license_last_check`（表示用）。どれも autoload なし（保存のたびに `wp_set_option_autoload()`）。
  ソルトが変わってキーを復号できなくなっても有効化は残る（期限後に有効化をやり直せないため。D14）。
  **保存は DB から読み直して確かめる**: 有効化はキーを先に保存して確かめ、確かめられたときだけ状態を「有効化済み」にする。無効化は状態を先に「未有効化」にして確かめ、できなければキーを消さない（どちらも、状態だけが残ってキーの無い有効化にならないように）。
  無効化の確認は「未有効化」と読めたときだけ進む（読み取りも失敗すると既定値になり、「有効化済みでない」で判定すると書けたと誤認する。原則 9）。
  確かめられなければ `LicenseManager` は成功と言わない: サーバーに頼む前の失敗（instance・キーの入れ直し）は `STORAGE_ERROR`、サーバーが受け付けた後の失敗は `NOT_RECORDED` で、画面はやり直し方を操作ごとに案内する
  （初めての有効化はもう一度有効化すれば突き合わせで記録する。無効化はサーバーからこのサイトが外れているので、同じキーで有効化し直してから無効化する。キーの交換は同じ instance での有効化をサーバーが断るので、やり直しを勧めない）。
  それでも有効化済みでキーが無いときは、復号できないときと同じくキーの入れ直しを出す（PR #123 G3-B1 と、その後の独立確認）
- `LicenseManager`: **有効化の状態はローカルの記録だけで決める**。状態確認は結果を表示用に記録するだけ（期限後の `inactive` でも有効化は消さない）。無効化はサーバーが成功を返したときだけローカルの状態を消す（ローカルだけ消す手段は作らない）。
  有効化は有効化済みのサイトでも同じ instance で別のキーを試せる（**キーの交換**。期限後に新しいキーを買った人が、無効化できない古いキーを替えるため。期限内はサーバーが「同じ instance で有効化済み」と断るので先に無効化してもらう。2026-10-11 ユーザー決定）。
  **未有効化のサイトで有効化が失敗したら、入力したキーで状態確認をして、サーバーがこの instance を有効化済みと答えたら有効化として保存する**（サーバーが有効化を記録したのにタイムアウト・壊れた応答で受け取れなかったとき、以後の有効化が「同じ instance で有効化済み」で断られ続け、
  未有効化の画面からは抜けられないため。サーバーの状態確認は instance で有効化を見る。キーの交換では、前のキーの有効化を新しいキーで「有効」と読んでしまうので突き合わせない。review-loop R1-1）。
  未有効化でも、応答を受け取れなかったキーと別のキーで試し直したとき（instance を作った後に DB を複製したときも）は、別のキーの有効化を自分のものと読みうるが許容する（入力したキーにも期間内のリソースがあるので権利の迂回にならず、有効化数は無制限〔D14〕、
  無効化は instance で消すのでどちらのキーからも通る。食い違うのはサーバー側の帰属〔どちらの My Account に載るか〕だけ。review-loop R2-3）。販売サイトが応答しないときは有効化と突き合わせで待ちが最大約 30 秒（15 秒×2）になる
  （PHP の `max_execution_time` はネットワーク待ちを数えないが、壁時計の制限が 30 秒のホストでは通知の出ない 502 になりうる。何も保存しないので害は無い。backlog `r3-8a-license-client/R2-4`）。
  有効化済みでキーを復号できないときは、サーバーに問い合わせずにキーだけ保存し直せる。キーの形は `^[A-Za-z0-9_-]{1,190}\z`（API Manager の既定は 40 桁の 16 進数）。形の違うキー・未設定では要求を送らない。`is_activated()` は R3-8b の判定が使う
- `LicensePage`: WooCommerce メニューの下の「Cart Bridge JP Pro」（`manage_woocommerce`）と、プラグイン一覧の行の「License」。PHP で描く。転送の後の `exit` はコンストラクタで差し替えられる（テストで `exit` に届くと PHPUnit が終了コード 0 のまま止まり、残りのテストが黙って走らなくなるため。review-loop R2-1）。操作（有効化・無効化・状態確認・キーの入れ直し）は `admin-post.php` へのフォームで、権限と nonce を確かめてから行い（`admin_post_nopriv_` は登録しない）、
  結果の文はユーザーごとの transient（5 分）で画面へ渡す。入力したキーは `sanitize_text_field()` で整えず（`%XX` などを黙って取り除き、別のキーに変えて送りうる）、`normalize_key()` の正規表現で拒否する（review-loop R1-6）。
  有効化済みのサイトでサーバーが断ったときは、理由がキー・期限のどれでもありうるので「もし期限後なら〜」の形の案内を添える（期限後は状態確認・無効化がエラーになっても有効化は残る、キーの交換は期限内なら先に無効化・期限後なら先に状態確認。review-loop R1-2・R1-5）。
  表示はすべてエスケープし、キーは末尾 4 文字だけを出す。接続先が未設定のビルドでは、そのことを出してフォームを出さない。画面の説明は R3-8a の範囲だけ（dry-run だけの制限の説明は R3-8b で足す → 足した）

**アンインストール**: Pro は自分の option を消さない（期限後にプラグインを削除して入れ直したとき、有効化をやり直せないため）。ただし無料版の「アンインストールでデータを消す」（`cbjp_delete_data_on_uninstall`。`cbjp_%` の option を消す）を有効にして無料版を削除すると、
Pro の `cbjp_pro_license_*` も消える。無料版に Pro の名前を書かない（原則 7）ので、記録だけにする（利用者が全データの削除を選んだ場合）。

**確認**: 実測（上）と、dev サイトで画面からの有効化・状態確認・期限内のキーの交換の拒否（案内つき）・形の違うキー・期限切れの状態確認（有効化は残り、説明が出る）・期限後の無効化の拒否（状態は残る）・猶予期間中のキーの交換・復号できないキーの入れ直し・無効化。
終わった後、API Manager・そのテーブル・option・cron、作った製品・注文・顧客、一時 mu-plugin、Pro の option を dev サイトから消した。ガード（権限・nonce・`success === true`・`activated === true`・状態確認で状態を変えない・成功したときだけ保存/消去・`'yes' ===`・autoload・暗号化・通知のエスケープ・転送しない）は変異を入れてテストが落ちることを確かめた。

#### R3-8b の実装（2026-10-11。ブランチ `feat/r3-8b-dry-run-only-without-key`）

**ユーザー決定（計画）**: (1) キーが無い間の顧客・受注・クーポンは Import/Export タブで選べる（選んだものは dry-run に含める）。既定の選択は制限と独立で今までどおり: 取込みは全部、エクスポートはベータ（D24。ColorMe の受注）を除く（`defaultExportSelection()`。ベータは dry-run だけの間も既定で選ばない。PR #124 G1-1）。チェックボックスの下に無料版の汎用の注記（「Preview only: Run import skips this.」）と Pro の理由の文を出し、
Run import/export は選んだうち実行できる種類だけを送る（確認文もその種類だけ）。実行できる種類が 0 のときだけ実行のボタンが押せない（何も選んでいないときと同じ。無料版の機能を Pro の都合で灰色にしない）。
(2) 制限中の種類の取込み・エクスポートの**失敗したジョブの Retry もサーバーが断る**（dry-run のジョブは通す）。

**無料版の汎用の口**（ライセンスを知らない。`FreeScopeTest` が includes・src にライセンスの語が無いことを固定する）:
- `Entities\EntityType::dry_run_only_reason( PlatformAdapter ): ?string`（既定 null）。文字列を返すと、その種類は dry-run だけ（文は画面とエラーに出す。空でもよい）。`EntityTypeContractTest` の BASELINE に足した。
- `EntityTypeRegistry::dry_run_only_reason()`・`dry_run_only()`: **無料版の種類は呼ばずに null**（無料版の機能を拡張の都合で止めない。キーで見分けるので、無料版のキーを名乗るインスタンスにも効く）。外部の種類の例外は理由の無い制限（`''`）に倒す（原則 9。`_doing_it_wrong` は出さない）。文はタグと前後の空白を除く。
- `Sync\JobManager::start_run()`: 実際の取込み・エクスポート（dry-run でない種類の run）で、能力で絞った種類に制限中のものがあれば `Sync\DryRunOnlyException`（キー => 理由）で run 全体を断る（ジョブもアクションも作らない。非対応の種類は従来どおり黙って外す）。
  `retry()` もロックの中・busy の判定の後で同じ判定をする（その前にロックの中で状態を読み直し、ほぼ同時の別の Retry が先に failed でなくしていれば判定せずに false を返す。PR #124 G2-B1。種類か接続先が見つからないジョブは判定しない。拡張が無効になった種類は「dry-run だけ」が理由として誤りになるので、従来どおり処理の中で失敗させる）。
- REST: `GET /connections` の `entities.import[]`・`entities.export[]` に `dry_run_only`（bool）・`dry_run_only_reason`（string。種類ごとに 1 回だけ問い合わせて両方に載せる）。`POST /runs`・`POST /jobs/{id}/retry` は例外を `cbjp_dry_run_only`（400。種類の表示名を `wp_sprintf( '%l' )` で並べ、拡張の理由を画面の `joinSentences()` と同じ翻訳する書式〔`%1$s %2$s`〕で続ける。`data.entities`）にする（判定し直さず、例外が運ぶ値を使う）。
- 画面（`entity-options.ts`）: `dry_run_only` は `false` のときだけ外す（`beta` と同じ安全側の読み）。`runEntityOptions()`（実際の取込み・エクスポートは `writableOptions()` の種類だけ）が送る種類と Import の確認文の一覧を、`importOptionHelp()`・`exportOptionHelp()` が注記を組み立てる。
- `CBJP_EXTENSION_API_VERSION` を 3 にし、Pro の `CBJP_PRO_REQUIRED_EXTENSION_API` も 3 にした。

**Pro**: `License\LicenseGate::dry_run_only_reason()`（`LicenseStore::is_activated()`〔ローカルの記録の `'yes'` だけ〕でなければ「キーを WooCommerce > Cart Bridge JP Pro で有効化すると取り込める・送れる」の文）を、`CustomerType`・`OrderType`・`CouponType` が返す。
**呼ぶたびに読み、結果を保持しない**（無料版のレジストリは種類のインスタンスを静的に持つので、保持すると有効化の後も古い判定が残る）。設定画面にキーの有無でできることの説明を足した（R3-8a で「R3-8b で足す」とした文）。
Pro のテストで `start_run()` から実際の取込み・エクスポートを走らせるもの（`CommerceJobManagerTest` など 4 クラス）は、`Tests\Fixtures\ActivatesLicense` で有効化の記録を書いてから走らせる。

**範囲の限界**（§10.7「守ること」4: 破られない仕組みである必要はない）: 止めるのは run の作成と Retry したジョブだけで、実行中の run の続きのページと、Retry したジョブの後ろに残っていた同じ run の pending のジョブ（`complete_job_and_advance()` が始める）は止めない。
run を作る経路は `POST /runs` だけ（WP-CLI のコマンドは無い）。リンク再構築・push intent の解除は Woo・mapping の紐づけを直すだけで移行ではないので対象外。キーの判定はローカルの記録なので、DB を書き換えれば外れる（R3-8a と同じ）。

**検証スキル**: `rehearse-colorme` の `run` は、import/export の前に `/connections` の `dry_run_only` を見て、該当する種類があれば理由つきで止まる（宣言を読めない種類も止める）。販売サイトが決まるまでのビルドでは画面から有効化できないので、SKILL.md に有効化の記録の書き方と戻し方を書いた。

**確認**: 品質チェック一式（無料版 1277 件・Pro 757 件・Jest 99 件）。ガード 14 か所の変異（run の作成・Retry の判定、dry-run の素通し、例外→制限、無料版の種類の除外、タグの除去、REST の宣言、ライセンスの語、Pro の `is_activated()` と種類の上書き、画面の安全側の読み・送る種類・注記）がすべてテストで検出された。
dev サイト（Pro 有効・ColorMe 接続済み）で、未有効化では顧客・受注・クーポンの宣言が制限中・`POST /runs` の import/export が 400 でジョブが増えないこと、有効化の記録を書くと制限が外れること、Pro を無効にすると宣言が全部 false になることを `rest_do_request()` で確かめ（記録は消して戻した）、
Import/Export タブの注記と、プレビューだけの種類しか選んでいないとき Run import が押せずプレビューは押せること、Pro の設定画面の説明を目視した。

#### R3-8c の実装（2026-10-12。ブランチ `feat/r3-8c-pro-updates-and-release`）

**ユーザー決定（計画）**: (1) 実測は手元の API Manager **3.8.1**（販売サイトに入れる見込みの版）を dev サイトに一時的に入れて行い、更新 API に加えて R3-8a の流れも流し直す。
(2) `Update URI` は**販売サイトの URL が決まったときに入れる**（~~今は空~~ → 2026-10-23 に `https://wc.artws.info/` を入れ、製品 ID 41019 と一緒に Pro を 1.0.0 に上げた → どちらも誤りで、正しくは `https://wc4jp-pro.work/`・10551（2026-12-24 ユーザー訂正。Pro 1.0.1 で直した。issue #158））。(3) **キーを有効化していないサイトは更新を問い合わせない**（D30 の表「届かない」。キーを入れていないサイトから外へ通信しない）。
(4) DB の複製（backlog `r3-8a-license-client/R1-X1`）は**記録だけ**（下の「限界」。無効化の説明に一文足した）。

**実測（3.8.1。応答は Pro の `tests/fixtures/api-manager/update_*`・`information_*`）**:
- `update`（JSON）: `data.package` に `new_version`・`url`・`tested`・`upgrade_notice`・`package`（ダウンロードの URL）。package は**有効化済みの instance・キーで期限内のときだけ**付き、
  未有効化の instance・キー無し・期限後は空文字。URL はサイトの `?user_id=…&am_download_file=…&am_order=…&hname=…&hkey=…&hexpires=…`（約 7 日で切れる）で、転送なしに zip が返る
- `information`（JSON）: `data.info` に `name`・`version`・`author`（HTML）・`homepage`・`requires`・`tested`・`requires_php`・`last_updated`・`sections`。
  **節のキーは訳した表示名**（`Licensing_Product_Tab::label()`。en なら `Description`・`Changelog`・`Other notes`、販売サイトが ja なら同梱の訳の「説明」「変更履歴」「その他の注意点」など）で、
  WP の詳細の画面と「バージョン x の詳細」（`section=changelog`）が引く小文字の名前と違う → Pro が英語と ja の表示名の両方を WP の節の名前に直す（review-loop R1-1。最初は英語だけを小文字にしていて、ja の販売サイトでは節がすべて捨てられた）。
  公式のクライアントが使う `plugininformation` は PHP のシリアライズで返し、クライアントが `maybe_unserialize()` するので使わない（リモートの値を unserialize しない）
- **期限後の `update` で、サーバーはその instance・キーの有効化を消して package を空で返す**（状態確認と同じ。ソースのとおり）。WP は「自動更新は利用できません」と出す
- API Manager は応答を DB にキャッシュする（既定で有効・60 分）。有効化・無効化でそのキーのキャッシュは消えるが、期限で有効化が消えた後の状態確認は最大 60 分「active」のまま返りうる（表示だけの差。Pro は状態確認で有効化を変えない）
- **R3-8a の流れの 3.6.0 との差**: 応答の形と文はすべて同じ。違いは 1 つで、3.8.x は `is_instance_activated()` が instance・製品・キーの組で見るため、**期限内でも同じ instance で別のキーの有効化が通り**、
  サーバーに 2 つの有効化が残る（3.6.0 は「同じ instance で有効化済み」で断った）。無効化は送ったキーの有効化だけを消す。Pro の処理は変えない（キーの交換は成功として保存し、
  「期限内は先に無効化」の案内はどちらの版でも正しい手順。先に無効化しないと前のキーの有効化がサーバーに残るが、有効化数は無制限〔D14〕なので害は無い）。期限後の状態確認・無効化の拒否・猶予期間の新しい instance の有効化・期限後のキーの交換は 3.6.0 と同じ。
  猶予期間の後（リソースが消える）は API Manager の背景処理が要り、DB の書き換えでは再現できないので未実測のまま
- 実測の後、API Manager・テーブル・option・cron、作った製品・注文・顧客・ページ・ダウンロードの承認済みディレクトリ（承認のモードを戻した）・ファイル、一時 mu-plugin、Pro の option を dev サイトから消した
- この実測（入れる・測る・フィクスチャと比べる・更新の配信の E2E・消して消し残しが 0 か確かめる）は、プロジェクトスキル `/measure-api-manager` にした（issue #126。2026-10-12）。3.6.0 と 3.8.1 で、フィクスチャ 13 件が 3.8.1 の応答と一致すること（3.6.0 は information の節の名前だけが違う: `changelog` が小文字・説明の節が無い）、後片付けの後に dev サイトの全テーブルの行数・option・cron・予定が setup の前と同じことを確かめた

**更新の配信**（Pro。`License\UpdateChecker`・`LicenseClient::update()`/`information()`）:
- WP 5.8 からの `Update URI` の仕組み: ヘッダーの host の `update_plugins_{host}` で最新の版を返す（host はコアと同じ `wp_parse_url( sanitize_url( … ), PHP_URL_HOST )`。ヘッダーは `get_file_data()` で読む）。
  ヘッダーが wordpress.org 以外を指すと wordpress.org の更新の対象から外れる（同じスラッグのプラグインに上書きされない。backlog `r3-7-monorepo/R1-L4`）。要求は接続先の定数（`CBJP_PRO_LICENSE_API_URL`）へ送る
- **問い合わせるのは、ローカルの記録で有効化済み・キーを復号できる・instance があるときだけ**。送るのは R3-8a と同じく本文で（`api_key`・`instance`・`product_id`・`plugin_name`・`slug`・`version`・`object`）、転送しない。
  待ちは cron で 15 秒、画面の読み込みの中では 5 秒（販売サイトが応答しないとき、プラグインの一覧・更新の画面を長く止めない）
- 新しい版が無くても版の情報を返す（WP は `no_update` に入れ、自動更新の切り替えを出す）。失敗したら受け取った値をそのまま返す
- 応答はフェイルクローズ: 版は `^\d{1,4}(\.\d{1,4}){1,3}(-[0-9A-Za-z.]{1,20})?\z` でなければ失敗。package は http(s)・host あり・資格情報なし（**接続先が https なら https に限る**）でなければ空にする（版の情報は使い、自動更新だけやめる）。
  `url`・`homepage` は同じ URL の検証、`tested`・`requires`・`requires_php` は版の形、`upgrade_notice`・`name`・`last_updated` はタグと制御文字を除く、`author` は `a href` だけ残す、
  `sections` は既知の節（description・installation・faq・screenshots・changelog・other_notes・documentation）だけ `wp_kses_post()`（WP の詳細の画面も `wp_kses()` するが、Pro でも浄化してから渡す。
  `documentation` は WP の節の見出しの一覧に無いので、詳細の画面のタブ名は英語の「Documentation」のまま出る）
- `plugins_api`（`plugin_information`・スラッグ `cart-bridge-jp-pro`）は**必ず Pro が答える**（false を返すと WP が wordpress.org に同じスラッグを問い合わせ、別のプラグインの詳細が出うる）。ヘッダーが無い間も登録する。
  有効化していない・取得できないときは `WP_Error`
- package の無い更新（期限後など）には `disable_autoupdate` を付ける（自動更新を有効にしたサイトで、WP が新しい版ごとに取得を試みて失敗し、失敗のメールを送らないように。review-loop R1-4）。
  `in_plugin_update_message-{file}` で「更新は、このサイトで有効化したキーの更新期間内に届く」と設定画面へのリンク（期限後とは限らない。販売サイトのアカウントから有効化を外した場合も package は付かない。R1-9）を添える
- 有効化・無効化・キーの入れ直しが成功したら、WP の更新の情報（`update_plugins`）を捨てる（`LicenseManager`。無効化の後に前の確認の package〔約 7 日有効〕が最大 12 時間残って更新できる・有効化の直後に更新が出ない、を防ぐ。R1-3）。
  無効化はサーバーが成功を返した時点で捨てる（手元の記録に失敗して `NOT_RECORDED` を返すときも。PR #125 G2-B1）
- `Core\Plugin::boot()` が `UpdateChecker::create()->register()` を呼ぶ（ヘッダーの読み取りは要求ごとに 1 回）

**ヘッダーの検査**（`LicenseConfigTest`）: 版 1.0.0 以上でヘッダーの `Update URI` が無い・https でない・`CBJP_PRO_LICENSE_API_URL` の既定値と host が違う（大文字小文字は区別しない）なら止める。
ヘッダーを入れたら版にかかわらず接続先と合わせる。ヘッダーの `Version` と `CBJP_PRO_VERSION` の一致も止める（WP はヘッダーの版で比べ、Pro は定数の版を送る）。

**設定画面**: 接続先が設定されているビルドで、販売サイトへ送るもの（キー・サイトのアドレス・Pro の版）と用途（有効化・状態確認・更新の確認。更新はキーを有効化している間だけ）を host 付きで出す（backlog `r3-8a-license-client/R1-X2`）。
無効化の説明に「DB を複製したサイトで無効化すると、元のサイトもライセンスから外れ、元のサイトに更新が届かなくなる」を足した。新しい文字列は R3-8d でまとめて訳す。

**zip とリリース**: `bin/build-zip.sh --plugin cart-bridge-jp-pro`（JS のビルドなし。最上位は本体・`includes/`・`vendor/` だけ〔R3-8d で `languages/` を足した〕、`includes/` は追跡しているファイルと一致、
`vendor/` は autoload だけ。残りは `bin/check-pro-zip.php`〔WordPress を読み込まない PHP。Pro の `ProZipCheckTest` が固定〕が zip にする直前のディレクトリで確かめる:
**無料版の名前空間〔`CartBridgeJP\` で `Pro\` でないもの〕を宣言する PHP が無い**〔PHP のトークンで読む。改行・コメントを挟んだ宣言・小文字も拾い、コメントの中の文は拾わない。`CartBridgeJP\Pro` の宣言が 1 つも無いのも止める。
review-loop R1-5 の grep は PR #125 G1-B1 で複数行の宣言を見落とすと指摘され、トークンに替えた〕、**リリースの設定**〔ヘッダーの `Version` と `CBJP_PRO_VERSION` が同じ。版 1.0.0 以上では接続先の既定値が https・製品 ID が正の整数・
ヘッダーの `Update URI` が https で接続先と同じ host。`LicenseConfigTest` と同じ規則だが、`pro-v*` のタグのリリースは CI のテストを通らないので zip を作るときにも止める。PR #125 G1-1。
`define()` の既定値も PHP のトークンで読み、コメントアウトした設定を読まない・同じ名前が 2 回ある/値が式/名前が式や二重引用符の `define()` があるなら読めないとして止める
〔PR #125 G2-B2・G3-B1。実際に効く定義を読み飛ばして別のリテラルの定義を読まないため。`LicenseConfigTest` も同じ関数で読む〕〕）。Pro の `.distignore` を足した。`--version` を渡すとプラグインヘッダーの `Version` と照合し、違えば止める
（backlog `r3-7-monorepo/R1-L2`。無料版の `release.yml` にも効く）。CI の Distribution ジョブが両方の zip を作って検査する（ジョブ名を「Distribution (plugin zips)」にした。必須のチェックではない）。
`.github/workflows/release-pro.yml`: `pro-v*.*.*` のタグで zip を作り、GitHub Release に添付する（`make_latest: false`〔「Latest」は無料版のまま〕、自動のリリースノートは直前のタグ〔無料版のこともある〕からの変更が混ざるので使わない）。
タグ由来の版は `${{ }}` で `run` に埋め込まず環境変数で渡す（ref 名の `$(...)` がシェルに入らないように。無料版の `release.yml` も同じに直した。R1-7）。タグの push はユーザーの指示まで行わない。

**限界**（§10.7「守ること」4）:
- **DB の複製**: 複製先は同じ instance・キー・有効化の記録を持つので、Pro の機能も更新も使える。複製先で無効化すると、無効化は instance（3.8.1 はキーとの組）で消すので、元のサイトのサーバー側の有効化も消え、
  元のサイトの更新の確認は package の無い応答になる（元のサイトのローカルの有効化は残る。もう一度有効化すれば戻る）。有効化したサイトの URL を記録して見分ける案は採らなかった（2026-10-12 ユーザー決定）
- API Manager の応答のキャッシュ（上）により、期限の直後の最大 60 分は package が付きうる（キャッシュが残っていた場合）
- **マルチサイトは対象外**: WP の更新の情報（`update_plugins`）はネットワークで 1 つだが、キーの記録はサイトごとの option なので、どのサイトの cron・管理画面で確かめたかで更新が出たり消えたりする（review-loop R1-8）
- 更新の確認は Pro が起動したとき（WooCommerce と対応する版の無料版がある）だけ登録する。前提が欠けた Pro には更新が届かない（backlog `r3-8c-pro-updates-and-release/R1-L1`）

**残したこと**（`docs/10` R3-8 の「販売サイト」）: 本番の販売サイトでの実測のやり直し（その時点の版）、`Update URI` と `CBJP_PRO_LICENSE_API_URL`・`CBJP_PRO_LICENSE_PRODUCT_ID` の値（同じ host）、
API Manager の製品の版・`tested` などの入力と 0 円の商品に同じ zip を置けるかの確認。

**確認**: 品質チェック一式。dev サイト（3.8.1）で、作業ツリーに一時的に `Update URI` を入れて: 未有効化では `wp_update_plugins()` が販売サイトに要求を出さず、詳細は `WP_Error`。有効化すると更新の一覧に 0.1.1 と package が入り、
更新の行と詳細（節は小文字）が出る。package の URL から 0.1.1 の zip を取得できる。期限後は package が空になり、WP の「自動更新は利用できません」の下に理由が出て、サーバーの有効化は消え、ローカルの有効化は残る。
更新の実行（`Plugin_Upgrader`）は、プラグインのディレクトリがリポジトリのマウントなので dev サイトでは行っていない（一時 mu-plugin で自動更新とインストールを止めた）。

#### R3-8d の実装（2026-10-12。ブランチ `feat/r3-8d-pro-i18n`）

**目的**: Pro を有効にした日本語のサイトで、Pro の文言（R3-6c1 で無料版から移した種類名・マッピングの節・顧客/受注/クーポンの警告の説明・push intent の要約と、R3-8a〜c のライセンス画面・更新の配信・前提条件の通知）が
英語のまま出るのを直す（backlog `r3-7-monorepo/G1-1`・`r3-6c1-move-commerce-to-pro/R1-L4`）。Pro は wordpress.org の言語パックの対象外なので、無料版（§6「翻訳（R3-2）」）と同じ仕組みで日本語訳を同梱する。

- **読み込み**: Pro のヘッダーに `Domain Path: /languages`、`cbjp_pro_load_textdomain()`（`plugins_loaded`）が `load_plugin_textdomain( 'cart-bridge-jp-pro', … '/languages' )`。前提（WooCommerce・無料版・拡張点の版）を確かめる
  `cbjp_pro_bootstrap()` のガードの外に置く（中に置くと、前提が欠けた・無料版が古いときの通知が英語になる）。Pro の `__()` は `init` より後にしか走らない（dev サイトのサイトの言語を `ja` にして、表・REST・管理画面の入口・cron で
  早すぎる読み込みの通知が出ないことを確かめた）
- **ファイル**（`plugins/cart-bridge-jp-pro/languages/`。配布物に入る）: `cart-bridge-jp-pro.pot`・`-ja.po`・`-ja.mo`・`-ja.l10n.php`。Pro は JS を持たないので JSON は作らない。
  REST で無料版の画面に出る Pro の文言（種類名・dry-run だけの理由など）は PHP で訳され、`_locale=user`・CSV の `switch_to_user_locale()` もそのまま効く（dev サイトで `switch_to_locale( 'ja' )` の経路を確かめた）
- **訳**: 文字列 221 件。155 件は R3-6c1 直前（`514458d^`）と現行の無料版の `cart-bridge-jp-ja.po` から完全一致で引き継いだ（原文が同じなので訳も同じ）。新しく訳したのはライセンス画面・更新の配信・通知・ヘッダーの 66 件で、訳語を §6 の表に足した
- **道具**: `bin/i18n.sh <pot|po|compile|check> [--plugin <スラッグ>]`。`--plugin` が無ければ無料版 → Pro の順に両方（npm の `i18n:*`・CI の `npm run i18n:check`・`quality.sh` は両方）。プラグインごとの違い（PO のヘッダー・make-pot の除外・JS の有無）は
  `use_plugin()` の 1 か所に持つ。Pro の POT は make-pot が既定で入れる wordpress.org のサポートフォーラムの URL（`Report-Msgid-Bugs-To`）を空にする（Pro は wordpress.org に無い）。
  `pot` は作り直した POT が作成日時（`POT-Creation-Date`）のほかに違わなければ元の POT を残す（片方のプラグインの文字列だけを変えた PR に、もう片方の日時だけの差分を出さない）。`--plugin` は既知のスラッグ 1 語だけを受け付ける
- **zip**: `bin/build-zip.sh --plugin cart-bridge-jp-pro` の許可する最上位に `languages/` を足し、追跡しているファイルとちょうど同じかを確かめる（`bin/check-pro-zip.php` は `.l10n.php` も走査するが、名前空間を宣言しないので影響しない）
- **文のつなぎ**: 設定画面（`Admin\LicensePage`）が訳した文を `' '` でつないでいた 4 か所（状態の確認の文・更新期間・結果の文と理由・案内）を、無料版の `joinSentences()` と同じ翻訳する書式（`%1$s %2$s`。日本語は `%1$s%2$s`）にした（日本語で「。 」を残さない）。
  更新の行の「文＋空白＋リンク」（`UpdateChecker::render_update_message()`）は無料版と同じく対象外（§6「含めなかったもの」）
- **検査**: Pro の `TranslationsTest`（PO と POT の一致・訳の漏れと fuzzy・プレースホルダ・生成物と PO の一致・JS と JSON が無いこと・訳のパスの登録がガードの外・日本語での実行時の読み込みと前提の通知）、`LicensePageTest`（日本語で文を空白なしでつなぐ）、
  `bin/i18n.sh check`（両プラグインの POT の鮮度）。**Pro の文字列を変える PR も POT と ja.po の更新が必須**（無料版と同じ。`npm run i18n:pot` → `i18n:po` → 訳す → `i18n:compile`）

### 10.8 期間で絞る取込み（D31・v2.0。2026-10-11）

**目的**: 受注と顧客を期間で絞って取り込めるようにする（例: 過去 1 年の受注と、その期間に注文した顧客だけ）。
- 使わなくなった顧客の個人情報や、古い受注（キャンセル・テストの受注など）を新しいサイトへ持ち込まない（個人情報保護法の「必要な範囲」の観点でも説明しやすい）。
- キーを有効化した後、まず短い期間（例: 過去 1 週間）で本番の取込みを小さく試してから全期間を流せる（D30 で件数の試用をやめた後の「まず小さく試す」手段）。

**時期**: v2.0（2026-10-11 ユーザー判断）。BASE と一緒に設計する。v1.0 の公開後に足すので、拡張点は既定の実装を添えて互換を保つ形にし、`CBJP_EXTENSION_API_VERSION` を上げる（`CLAUDE.md` 原則 7・8）。

**API で分かっていること**（カラーミーは swagger で 2026-10-11 に確認）:
- カラーミーの受注 `GET /v1/sales`: `after`（＝`make_date_min`。注文日）・`before`・`update_date_min`/`update_date_max` で絞れる。
- カラーミーの顧客 `GET /v1/customers`: 日付で絞れるのは `make_date_min`/`make_date_max`（登録日）と `update_date_min`/`update_date_max`（更新日）だけ。最終購入日の項目・条件は無い（応答にあるのは `sales_count`）。
- カラーミーの受注の応答の `customer` に購入者の顧客情報が入っている（`id` を含む。非会員〔`member: false`〕も。フィクスチャ `sales.json`）。
- BASE: 受注一覧は期間で絞れる（`04-plan-base.md`）。顧客一覧 API が無く、顧客は受注の購入者から作る（D12）。

**仕様の案**（v2.0 の計画で確定する）:
1. 取込みの実行に「期間」を 1 つ持たせる（全期間〔既定〕／過去 1 年／過去 2 年／指定した日以降）。**受注と顧客に同じ期間を掛ける**（別々に選べると、受注の購入者が取り込まれず受注と顧客が結び付かない組み合わせを選べてしまう）。
2. 受注は期間内の注文。顧客は期間内に注文した顧客（会員・非会員とも）。登録日で絞る形は採らない（以前に登録して最近買った顧客が漏れる）。
3. クーポンと商品（無料版）には期間を掛けない。
4. 期間は実行を作った時点の日付で固定し、カーソルと一緒に保存する（中断・再開で「1 年前」の位置がずれない）。
5. dry-run にも同じ期間を掛ける（キーが無い間のプレビューを、実際に移す範囲に絞れる）。
6. 期間を広げて流し直すと、取り込み済みのものは今までどおり扱い（checksum が同じならスキップ）、増えた分だけ取り込む。狭めて流し直しても取り込み済みのデータは消さない（一方向の移行）。
7. 検証レポートの件数・金額の突合は期間の中で比べる。顧客を受注から集める取り方では総数が先に分からないので、`Page::$total` は null にする。
8. エクスポート（Woo → ASP）に期間を掛けるかは v2.0 の計画で決める。

**開発の形の見込み**: 無料版に、実体の種類が「実行のオプション」（期間など）を宣言する拡張点を足す（REST の宣言・画面の汎用の入力欄・`POST /runs` の宣言どおりの検証と保存。実体の名前で分岐しない）。
Pro に、カラーミーの受注の `after` と、期間内の受注の購入者から顧客を集める取り方を足す。BASE の受注・顧客（B4-4・B4-5）も同じ口を使う。

**要検証**（v2.0 の計画の前にテストショップで。§9 #23）: `customers.json?ids=` で一度に取れる件数と、日付の制限が掛からないか（受注の `ids` は直近 7 日の制限を受けた。§9 #18）。`after` に渡す日時の形式とタイムゾーン。

### 10.9 セキュリティ最終監査（R3-5b・2026-10-13。ブランチ `feat/r3-5b-security-audit`）

R3-4（wordpress.org 申請）の前に、無料版と Pro をまとめて監査した（2026-10-11 決定。R3-8a・c のライセンスキーの保存・API Manager との通信・更新の配信が新しい攻撃面になったので R3-8 の後）。

**方法**: 計画時に読み取りだけで監査し、指摘はこの環境の WooCommerce 11.2.0・WordPress のソースで裏取りした。
- 独立のエージェント 3 体で分担: (1) 無料版の入口（全 REST ルートの権限・`args`・`get_url_params()`・スカラー検査、OAuth のコールバック、CSV、`$_GET` 等・`admin_post`・出力のエスケープ、アンインストール）、
  (2) 無料版のデータ経路（外向きの HTTP・SSRF、秘密の保存、SQL、ログの個人情報、ASP のデータを保存するときの浄化〔保存型 XSS〕、CSV、画面の React）、
  (3) Pro（ライセンスの画面・クライアント・保存・更新の配信・ゲート、顧客・受注・クーポンの writer/reader、ログ、メインファイル）。計画は別のエージェントが敵対的に確かめた。
- Plugin Check 2.1.0（dev サイト。全チェック）、`composer audit`（実行時の依存なし）、`npm audit --omit=dev`（moderate 7 件は `@wordpress/*` の依存で、wp-scripts の externals により WP 本体のものを使うので同梱されない。`build/index.js` に含まれないことを確認）。

**直したもの**（ユーザー決定 2026-10-13 を含む）:

| 重大度 | 場所 | 内容 | 対処 |
|---|---|---|---|
| Medium | 無料版 `Woo\Support\SkuGuard` | ASP の型番が無害化されずに SKU になり、WooCommerce の `single-product/meta.php`・SKU のブロックがエスケープせずに出す（保存型 XSS。WooCommerce 自身の管理画面・REST は `wc_clean()` を掛ける） | `SkuGuard::normalize()`（`wc_clean()`）で保存する。SKU で引く `ProductResolver` は整形で変わらない型番だけを SKU で引く（`lookup_key()`。整形した値で引くと `AB` と `AB ` が同じ商品に当たり、空の値で引くと SKU の無い商品に当たる。review-loop R1-2・R1-L5） |
| Medium | 無料版 `Woo\Writer\ProductWriter` | バリエーションの軸名が生のまま属性の名前になり、`single-product/add-to-cart/variable.php` がエスケープせずに出す（WooCommerce の管理画面は `wc_clean( esc_html() )` で保存する前提） | 属性の名前を `HtmlText::from_plain()` で保存し、同じ値をバリエーションの属性のキーにも使う。エクスポートは `VariationAxisResolver::attribute_label()` が平文へ戻す（WooCommerce の管理画面で作った名前の `&amp;` が送られていた既存の問題も直る） |
| Medium | Pro `CustomerWriter` | メールが一致した既存の WP ユーザーを採用して氏名・住所を上書きし、以後の取込み（mapping 経由）でログイン用のメールまで ASP の値に同期した。ASP の会員登録がメールの持ち主を確かめないと、他人のメールで登録した顧客が既存のアカウントの住所を差し替え（チェックアウトの初期値）、ASP 側でメールを変えて乗っ取れる（パスワードの再設定） | **採用は紐づけだけ**（ユーザー決定）: プロフィール・住所・extras・メールを書くのは「取込みがその顧客のために作ったアカウント」だけ（`owns_profile()`: `_cbjp_created_by_import` がこのプラットフォームで、作成時の顧客 ID〔新しい不変の印 `_cbjp_created_remote_id`〕が一致）。それ以外は mapping と紐づけの印だけを書いて `skipped`（`unchanged` には数えない）、書いた結果に `customer_reused_existing`（保護したアカウント・その顧客のために作ったアカウントには付けない。review-loop R1-1）。メールは `is_email()` のときだけ同期。extras の印と同じ名前のキー（`platform`・`created_by_import`・`created_remote_id`）は書かない（アダプタは信頼境界。review-loop R2） |
| Medium | Pro `CustomerWriter::has_protected_role()` | 保護をロール名の固定の一覧（administrator など 5 つ）で判定し、`manage_woocommerce` を持つカスタムロールのスタッフ・ユーザーに直接付いた能力・マルチサイトの非メンバーが漏れた（受注がスタッフのアカウントに結び付き、エクスポートでスタッフの個人情報が送られうる） | 許可リストにした: このサイトのロールが空でなく `customer`・`subscriber` だけ、特権管理者でない、`STAFF_CAPABILITIES`（`manage_options`・`manage_woocommerce`・`edit_posts`・`view_admin_dashboard`・`edit_shop_orders`・`list_users`・`edit_users`）を持たない。`CustomerReader` はクエリ（`role__not_in`・`capability__not_in`・マルチサイトの `login__not_in`）で絞り、`user_has_cap` で足される能力（クエリでは見えない）で保護したアカウントは、送らない理由 `customer_account_protected`（エクスポートを止める印を足した）を付けて返す（review-loop R1-L7。結果から外すと件数と処理した数がずれ、理由も残らない。G2-2） |
| Low-Med | 無料版 `MediaImporter` | 画像の取得のフォールバックが、画像の拡張子でない URL のファイルも、実行するユーザーに許された種類として保存した（管理者の Cookie で動く非同期ランナーでは `x.html` も通り、サイトと同じオリジンに置かれる） | `image/` の種類で、`wp_get_image_mime()` も画像と答えるときだけ保存する（SVG は `wp_get_image_mime()` が判定できず、SVG を許すプラグインのあるサイトでは fileinfo の判定で通る。review-loop R1-L6）。取得は `download_url()`＋この判定＋`media_handle_sideload()` の 1 つの経路だけにした（`media_sideload_image()` は `image_sideload_extensions` の拡張子なら中身を確かめずに保存しうる。G1-1・G3-1） |
| Low | 無料版 `Support\HttpClient` | API の呼び出しがリダイレクトに追従し、WordPress の HTTP API は転送先へ Bearer トークン・トークン交換の client_secret を送り直す | `redirection => 0`（呼び出し元の引数でも変えられない）。3xx は実際の status の `ApiException`（context は `redirect` だけ） |
| Low | 無料版 `ColorMeOAuth::verify_state()` | 読んでから消すまでの間に同じ state の要求が重なると両方が通る | `delete_transient()` が消せた要求だけを通す。state は `bin2hex( random_bytes( 16 ) )`（`random_password` フィルターで変わらない）で、形の違う state は引かない |
| Low | 無料版 OAuth のコールバック・`ConnectionsTab` | エラーの文を URL のクエリ（`cbjp_connect_error`）に載せ、画面がそのまま通知に出した（誰でも任意の文を出させる管理画面のリンクを作れる。URL エンコードも無し） | **コードで渡す**（ユーザー決定。`RestController::OAUTH_ERROR_CODES` ＝ `src/oauth-status.ts`。一致はテストで確かめる）。例外の種類・status で分類し（`oauth_error_code()`）、画面がユーザーの言語で訳す（backlog `r3-2-i18n/plan-X2` も解消）。要再接続なら消去へ案内する（`credentials_unreadable`。review-loop R1-L8）。`cbjp_connected` も接続一覧に無い値は出さない |
| Low | 無料版 `PushIntentPresenter` | 拡張の種類が返す `edit_url` を文字列かどうかだけで画面の `href` にした | http(s) で host のある URL だけ（`wp_parse_url()` で確かめてから `esc_url_raw()`） |
| 規約 | 無料版 `/runs/{run_id}/report` | `run_id` が `sanitize_callback` だけで `validate_callback` が無かった（CLAUDE.md） | `rest_validate_request_arg` を足した |
| Plugin Check の ERROR | 無料版 45・Pro 11 | `WordPress.Security.EscapeOutput.ExceptionNotEscaped`（`phpcs.xml.dist` が除外していたので `composer lint` では出なかった。申請の Plugin Check では ERROR） | **この PR で直す**（ユーザー決定）: 式展開した文は `sprintf()` と `esc_html()`、文でない引数（コード・ID・context・元の例外）と ASP・WP の HTTP API の文（`esc_html()` すると画面に実体参照の文字のまま出る）は理由つきの `phpcs:ignore`/`disable`。`phpcs.xml.dist` の除外を外した（テスト・`bin`・`.claude` は除く。`bin/check-pro-zip.php` は WP を読み込まずに動く） |

**確認**: 品質チェック一式、直したガードの変異（修正前の形に戻す。実装時 38 か所のうち 37 か所が検出。残る 1 か所〔`edit_url` の scheme の許可リスト〕は直後の `esc_url_raw()` が同じ許可リストで弾く重複だったので外した。
review-loop R1 の修正 9 か所はすべて検出。backfill の条件を「空なら」に戻す変異は、作成時の顧客 ID を空でも読むようになったため等価〔同じ値を書き直すだけ〕で、backfill を外す変異で確かめた）、
dev サイトのストアフロント（Twenty Twenty-Five。店舗は「近日公開」なので管理者のセッションで取得）: 修正前と同じ値を CRUD で書いた商品は SKU のブロックが `<script>` をそのまま出し、`ProductWriter` で書いた商品は出さない
（軸名はこのブロックテーマでは除かれるが、クラシックのテンプレートは生のまま出す。単体テストで描いて確認）。配布 zip（`bin/build-zip.sh`）を展開して Plugin Check: 無料版は ERROR 0
（警告は自前のテーブルへの直接のクエリ・prepare 済みの動的な WHERE・アンインストールの DROP・`load_plugin_textdomain()`・`missing_composer_json_file`。後の 2 つは R3-4 で判断 → R3-4a で消した。§8「リリースと wordpress.org への配信」）、Pro は `no_plugin_readme` だけ（wordpress.org で配らない。1.0.0 で `Update URI` を入れてからは `plugin_updater_detected` も出るので、`bin/plugin-check-zip.sh` が両方を除く）。

**採らなかった・受け入れたもの**:
- OAuth の state をログイン中のユーザーに結び付ける: コールバックは REST の Cookie 認証の外（nonce が無いので現在のユーザーは 0）。ログインの Cookie を直接読めば結び付けられるが、`secure` の Cookie と http の home の組み合わせなどで正しい接続が壊れうる。前提（10 分以内に state が漏れる）が厳しいので受け入れた。
- CSV のリンクの URL に nonce が載る（WP の標準。アクセスログに残る）／`includes/` のクラスだけのファイルに ABSPATH のガードが無い（直接開いても何も実行しない。Plugin Check の `direct_file_access` は 0 件）／
  アンインストール時に既定でトークン（暗号文）を残す（readme の FAQ に記載。データを消す設定で消える）。
- Pro のライセンス操作（有効化・無効化・キーの差し替え）は `manage_woocommerce` のまま（ユーザー決定。取込み・エクスポートと同じ権限）。
- Pro の更新の package の host を固定しない（API Manager の外部ストレージと両立させる。TLS の検証は既定のまま）。ライセンスのゲートは run の作成と Retry だけ（§10.7「守ること」4）。
- エクスポートは Woo の説明の HTML を ColorMe へ送る（店舗の説明の移行そのもの）。OOB のコード入力・接続テストのエラーは自由文のまま（認証済みの経路で、REST の JSON を画面がテキストとして表示する）。
- 取込み済みの商品の SKU・属性の名前は、checksum が変わるまで書き直されない（v1.0 の公開版は無い。0.1.0 で取り込んだ店舗は ColorMe 側を変えるか、mapping を外して取り込み直す）。
- 0.1.0（作成の印 `_cbjp_created_by_import` は F1-7〔2026-09-11〕からで、0.1.0〔2026-09-08〕より後）で取り込んだ顧客は、Pro では紐づけだけになり更新されない（安全側。review-loop R1-L1）。
  作成の印があって作成時の顧客 ID の無いアカウント（F1-7〜R3-5b の未公開のビルド）だけ、`_cbjp_remote_id` を作成時の値とみなす（紐づけだけの経路は書き換える前に控える。空でも控え、空は誰のものでもない。R1-L2）。
- 残るリスク（review-loop R1-L3）: 取込みがその顧客のために作ったアカウントは、今もログイン用のメールを ASP の値に同期する。ASP がメールの持ち主を確かめないと、他人のメールで先に登録した ASP の顧客が
  「作成者」になり、後から来た本人（同じメールの別の ASP の顧客）は紐づけだけになって注文がそのアカウントに割り当たる。ColorMe の会員のメールはショップの中で一意で、取り込むのは会員だけなので、
  本人が既に会員なら起きない。
- SKU で引くのは整形で変わらない型番だけなので、整形で変わる型番（前後・連続の空白・`%XX`・`<`）のバリエーションの受注の明細は、オプション値が今の商品と合わない古い受注（R3-0n）だと
  SKU で救えず、`order_line_variation_unmatched` の行になる（警告つき。フェイルクローズ。review-loop R2-3）。
- 許可リストのトレードオフ（review-loop R1-L4）: ログインのときにロールを足すプラグイン（例: bbPress の `bbp_participant`）を使うサイトでは、その顧客も保護になる（プロフィールを更新しない・受注はゲスト・
  エクスポートの対象外）。そのプラグインを止めるとロールが未登録になって `WP_User::$roles` から消え、保護が外れる（その後は通常の顧客として扱う）。
- Pro 0.1.0 の zip の Plugin Check の警告 9 件（2026-10-14、`bin/plugin-check-zip.sh --plugin cart-bridge-jp-pro`。R3-5b の記録は無料版だけだった。ERROR は `no_plugin_readme` を除いて 0）は、いずれも設計どおりで受け入れた:
  `LicensePage::posted_key()` の `InputNotSanitized`・`MissingUnslash`（キーは `wp_unslash()` の後に `normalize_key()` の正規表現で確かめ、`sanitize_text_field()` を通さない。PR #123 R1-6）、
  `CustomerLinkSource::scan()` の `slow_db_query_meta_value`（管理者が明示的に実行する一回限りのツール）、`AccountLinks::expiration_seconds()` の `NonPrefixedHooknameFound`（WP コアの `password_reset_expiration` を適用しているだけ）、
  `cbjp/pro/commerce_adapters/register`・`cbjp/pro/password` の `NonPrefixedHooknameFound`・`InvalidPrefixPassed`（`cbjp/pro/…` は §10.0 の拡張点の命名）、`load_plugin_textdomainFound`（wordpress.org で配らないので自分で読む。R3-8d）、
  `missing_composer_json_file`（Pro の `.distignore` が除く。`bin/build-zip.sh`）、`plugin_header_requires_plugins_not_in_directory`（`Requires Plugins: cart-bridge-jp` が未公開。wordpress.org の承認後に消える）。

**backlog へ送ったもの**（`docs/review-backlog.md` の `r3-5b-security-audit/*`）: 画像の取得の応答サイズとタイムアウト、エクスポートの画像の取得の `wp_remote_get`（`wp_safe_remote_get` は dev サイトの localhost:10010 を拒否する）、
API のパスの remote_id のエンコード（管理者の入力の経路は既にエンコード済み）、`TokenStore` の鍵の用途分離（変えると既存の暗号文が読めない）、CSV の双方向制御文字・全角の `＝`、Pro の uninstall が無い、
Pro の応答サイズの上限、Woo で作った属性の値の `&amp;` が送られる、名前に `<` を含む既存の商品の書き直しで価格不正で見送ったバリエーションだけ古いキーが残る。

**安全と確かめた範囲**:
- REST: 全 24 エンドポイントが `manage_woocommerce`（`PUT /settings/uninstall` はさらに `delete_plugins`）。認証の要らないのは OAuth のコールバックだけで、state が正しいときだけ外部 API を呼ぶ。パスのリソースは全ハンドラーが `get_url_params()` で読み、スカラーを確かめる。転送先は `admin_url()` に固定。
- 入力・出力: `$_GET`・`$_POST`・`$_REQUEST`・`$_COOKIE`・`$_SERVER`・`filter_input` は無料版に無い。Pro のライセンス画面は権限 → 操作の許可リスト → nonce（`check_admin_referer`）の順で、転送先は固定、キーは `\z` の正規表現で確かめ、末尾 4 文字しか出さない。
  PHP の出力はすべてエスケープ済み。React に `dangerouslySetInnerHTML`・`RawHTML` は無い。
- SQL: 全件 `prepare()`（IN 句はプレースホルダーを並べる。LIKE は `esc_like()`。ORDER BY は固定。DROP は定数のテーブル名）。
- 秘密: トークン・ライセンスキーは `sodium_crypto_secretbox`（改ざん検知つき、nonce は毎回 `random_bytes`）。REST はマスクした値だけを返す。option は autoload なし。`sslverify` を無効にする箇所は無い。
- 外向きの HTTP: ColorMe の URL は固定。取込みの画像は `download_url()`（`wp_safe_remote_get`。内部アドレス・`file://`・リダイレクト先を検証）。Pro の `LicenseClient` は `wp_safe_remote_post`・`redirection => 0`・応答をフェイルクローズで解釈。
  `UpdateChecker` はキーを有効化していないサイトでは通信せず、WP へ渡す項目を検証済みのものに絞る（節は `wp_kses_post`）。
- 保存型 XSS: 商品名（実体参照）・説明（`sanitize_post_html()`）・ターム（WP が常に浄化）・画像のメタ（WP が kses）。Pro の受注の明細名・住所・クーポンの説明は WooCommerce が出力時に kses・`esc_html` する（HTML のタグは残りうる。既存の backlog）。
- ログ: `cbjp_logs` の context は ID・例外クラス・件数だけで、HTTP の本文・個人情報を記録しない。HPOS: Pro は受注を CRUD だけで扱い、`get_post_meta` を使わない。

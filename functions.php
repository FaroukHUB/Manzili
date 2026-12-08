<?php
// Add custom Theme Functions here

// ─── BADGE PERSONNALISÉ PAR PRODUIT ──────────────────────────────────────────

// 1. Ajouter le champ dans l'admin produit (onglet Général)
add_action( 'woocommerce_product_options_general_product_data', 'manzili_add_badge_field' );
function manzili_add_badge_field() {
    woocommerce_wp_text_input( [
        'id'          => '_custom_badge',
        'label'       => 'Badge personnalisé',
        'placeholder' => 'Ex: Nouveau, Exclusif, Édition limitée...',
        'desc_tip'    => true,
        'description' => 'Texte affiché en badge sur l\'image du produit. Laisser vide pour ne pas afficher.',
    ] );
}

// 2. Sauvegarder le champ
add_action( 'woocommerce_process_product_meta', 'manzili_save_badge_field' );
function manzili_save_badge_field( $post_id ) {
    $badge = isset( $_POST['_custom_badge'] ) ? sanitize_text_field( $_POST['_custom_badge'] ) : '';
    update_post_meta( $post_id, '_custom_badge', $badge );
}

// 3. Afficher le badge sur la boutique (liste de produits)
add_action( 'woocommerce_shop_loop_item_title', 'manzili_display_badge', 1 );
function manzili_display_badge() {
    global $product;
    $badge = get_post_meta( $product->get_id(), '_custom_badge', true );
    if ( $badge ) {
        echo '<span class="manzili-badge">' . esc_html( $badge ) . '</span>';
    }
}

// 4. Afficher le badge sur la page produit individuelle
add_action( 'woocommerce_before_single_product_summary', 'manzili_display_badge_single', 5 );
function manzili_display_badge_single() {
    global $product;
    $badge = get_post_meta( $product->get_id(), '_custom_badge', true );
    if ( $badge ) {
        echo '<span class="manzili-badge manzili-badge--single">' . esc_html( $badge ) . '</span>';
    }
}

// 5. CSS du badge (injecté dans le <head>)
add_action( 'wp_head', 'manzili_badge_styles' );
function manzili_badge_styles() {
    ?>
    <style>
        .manzili-badge {
            display: block;
            width: 100%;
            background: #f5f0e8;
            color: #1a1a1a;
            padding: 8px 0;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            text-align: center;
            box-sizing: border-box;
            pointer-events: none;
        }
        .manzili-badge--single {
            font-size: 13px;
            padding: 10px 0;
        }
    </style>
    <?php
}


// ─── PACK REVENDEUR — SÉLECTEUR DE RÉFÉRENCES PARFUMS ────────────────────────
//
// COMMENT ÇA MARCHE :
//   1. Sur chaque produit pack (variable), tu remplis le champ admin
//      "Parfums disponibles" avec les noms séparés par des virgules.
//   2. Sur la page produit, le client sélectionne sa variation (ex: 20 pcs),
//      puis coche les parfums voulus et saisit la quantité par référence.
//   3. Le total doit correspondre à la quantité du pack (validé avant panier).
//   4. Le détail des références apparaît dans le panier, la commande et l'admin.
//
// ─────────────────────────────────────────────────────────────────────────────

// ── ADMIN : champs liste des parfums + quantité du pack ──────────────────────

add_action( 'woocommerce_product_options_general_product_data', 'manzili_pack_parfums_field' );
function manzili_pack_parfums_field() {
    woocommerce_wp_text_input( [
        'id'          => '_pack_quantity',
        'label'       => 'Nombre de parfums à choisir',
        'placeholder' => 'Ex: 10',
        'description' => 'Nombre exact de parfums que le client doit sélectionner (ex: 10 pour un Pack 10).',
        'desc_tip'    => true,
        'type'        => 'number',
    ] );
    woocommerce_wp_textarea_input( [
        'id'          => '_pack_parfums',
        'label'       => 'Parfums disponibles dans ce pack',
        'placeholder' => 'AÏSHA, BAKARA, BLACK OP, BLUE MAGIC, ...',
        'description' => 'Noms séparés par des virgules. Affichés sous forme de cases à cocher sur la page produit.',
        'desc_tip'    => true,
        'rows'        => 5,
    ] );
}

add_action( 'woocommerce_process_product_meta', 'manzili_save_pack_parfums' );
function manzili_save_pack_parfums( $post_id ) {
    $qty = isset( $_POST['_pack_quantity'] ) ? absint( $_POST['_pack_quantity'] ) : 0;
    update_post_meta( $post_id, '_pack_quantity', $qty );
    $val = isset( $_POST['_pack_parfums'] ) ? sanitize_textarea_field( $_POST['_pack_parfums'] ) : '';
    update_post_meta( $post_id, '_pack_parfums', $val );
}

// ── FRONTEND : sélecteur parfums ─────────────────────────────────────────────

add_action( 'woocommerce_before_add_to_cart_button', 'manzili_display_parfum_selector' );
function manzili_display_parfum_selector() {
    global $product;

    $raw = get_post_meta( $product->get_id(), '_pack_parfums', true );
    if ( ! $raw ) return;

    $parfums     = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
    if ( empty( $parfums ) ) return;

    $pack_qty    = (int) get_post_meta( $product->get_id(), '_pack_quantity', true );
    $is_variable = $product->is_type( 'variable' );
    $max_display = ( ! $is_variable && $pack_qty > 0 ) ? $pack_qty : '—';
    ?>
    <div class="mzl-selector" data-pack-qty="<?php echo esc_attr( $pack_qty ); ?>" data-is-variable="<?php echo $is_variable ? '1' : '0'; ?>">

        <div class="mzl-header">
            <span class="mzl-title">CHOISISSEZ VOS PARFUMS <em>*</em></span>
            <span class="mzl-pill"><strong class="mzl-count">0</strong> / <span class="mzl-pack-max"><?php echo esc_html( $max_display ); ?></span> pcs</span>
        </div>

        <div class="mzl-search-wrap">
            <input type="text" class="mzl-search" placeholder="Rechercher un parfum…" autocomplete="off" spellcheck="false">
        </div>

        <div class="mzl-grid">
            <?php foreach ( $parfums as $parfum ) :
                $uid = 'mzl_' . sanitize_title( $parfum );
            ?>
            <div class="mzl-item" data-parfum="<?php echo esc_attr( $parfum ); ?>">
                <div class="mzl-left">
                    <input type="checkbox"
                           class="mzl-check"
                           name="manzili_parfums[]"
                           value="<?php echo esc_attr( $parfum ); ?>"
                           id="<?php echo esc_attr( $uid ); ?>">
                    <label for="<?php echo esc_attr( $uid ); ?>" class="mzl-name"><?php echo esc_html( $parfum ); ?></label>
                </div>
                <div class="mzl-stepper">
                    <button type="button" class="mzl-btn mzl-minus" aria-label="Moins">−</button>
                    <span class="mzl-qty-display">0</span>
                    <button type="button" class="mzl-btn mzl-plus" aria-label="Plus">+</button>
                    <input type="hidden" class="manzili-parfum-qty" name="manzili_qty[<?php echo esc_attr( $parfum ); ?>]" value="0">
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <p class="mzl-no-results">Aucun parfum ne correspond à votre recherche.</p>
        <p class="mzl-error" style="display:none;"></p>

    </div>
    <?php
}

// ── FRONTEND : JS + CSS ───────────────────────────────────────────────────────

add_action( 'wp_footer', 'manzili_pack_selector_assets' );
function manzili_pack_selector_assets() {
    if ( ! is_product() ) return;
    global $product;
    if ( ! $product ) return;
    if ( ! get_post_meta( $product->get_id(), '_pack_parfums', true ) ) return;
    ?>
    <style>
        /* ── Conteneur ── */
        .mzl-selector {
            margin: 28px 0 20px;
            font-family: inherit;
        }

        /* ── Recherche ── */
        .mzl-search-wrap {
            margin-bottom: 14px;
        }
        .mzl-search {
            width: 100%;
            box-sizing: border-box;
            padding: 9px 14px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 13px;
            outline: none;
            transition: border-color .2s;
        }
        .mzl-search:focus {
            border-color: #111;
        }
        .mzl-no-results {
            display: none;
            padding: 10px 0;
            font-size: 13px;
            color: #888;
            text-align: center;
        }

        /* ── En-tête ── */
        .mzl-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
            gap: 10px;
            flex-wrap: wrap;
        }
        .mzl-title {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #111;
        }
        .mzl-title em {
            color: #c0392b;
            font-style: normal;
        }
        .mzl-pill {
            font-size: 12px;
            color: #555;
            border: 1px solid #ccc;
            border-radius: 20px;
            padding: 4px 14px;
            white-space: nowrap;
        }
        .mzl-pill strong {
            color: #111;
            font-weight: 700;
        }

        /* ── Grille 2 colonnes ── */
        .mzl-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            border-top: 1px solid #e5e5e5;
            border-left: 1px solid #e5e5e5;
        }
        @media (max-width: 520px) {
            .mzl-grid { grid-template-columns: 1fr; }
        }

        /* ── Ligne parfum ── */
        .mzl-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 11px 14px;
            border-right: 1px solid #e5e5e5;
            border-bottom: 1px solid #e5e5e5;
            gap: 10px;
            transition: background 0.12s;
            min-height: 52px;
        }
        .mzl-item.is-active {
            background: #f7f7f7;
        }

        /* ── Partie gauche : checkbox + nom ── */
        .mzl-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
            min-width: 0;
        }
        .mzl-check {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
            cursor: pointer;
            accent-color: #111;
        }
        .mzl-name {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: #222;
            cursor: pointer;
            line-height: 1.3;
            margin: 0;
        }

        /* ── Stepper ── */
        .mzl-stepper {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
        }
        .mzl-btn {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            border: 1.5px solid #bbb;
            background: transparent;
            color: #888;
            font-size: 16px;
            line-height: 1;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            transition: border-color 0.12s, color 0.12s, background 0.12s;
            flex-shrink: 0;
        }
        .mzl-btn:hover {
            border-color: #111;
            color: #111;
        }
        .mzl-btn.mzl-plus {
            border-color: #111;
            color: #111;
            font-weight: 700;
        }
        .mzl-btn.mzl-minus:disabled {
            opacity: 0.3;
            cursor: default;
        }
        .mzl-qty-display {
            font-size: 13px;
            font-weight: 600;
            color: #111;
            min-width: 18px;
            text-align: center;
        }

        /* ── Erreur ── */
        .mzl-error {
            margin-top: 14px;
            padding: 11px 16px;
            background: #fff5f5;
            border-left: 3px solid #c0392b;
            color: #c0392b;
            font-size: 13px;
            border-radius: 0 4px 4px 0;
        }

    </style>

    <script>
    (function () {
        'use strict';

        var selector   = document.querySelector('.mzl-selector');
        if (!selector) return;

        var isVariable = selector.getAttribute('data-is-variable') === '1';
        var fixedQty   = parseInt(selector.getAttribute('data-pack-qty'), 10) || 0;

        function getPackQty() {
            if (!isVariable) return fixedQty;
            var selects = document.querySelectorAll('.variations select');
            for (var i = 0; i < selects.length; i++) {
                var opt = selects[i].options[selects[i].selectedIndex];
                if (!opt || !opt.value) continue;
                var m = opt.text.match(/(\d+)/);
                if (m) return parseInt(m[1], 10);
            }
            return 0;
        }

        function getTotal() {
            var total = 0;
            selector.querySelectorAll('.manzili-parfum-qty').forEach(function (inp) {
                total += parseInt(inp.value, 10) || 0;
            });
            return total;
        }

        function refreshCounter() {
            var total  = getTotal();
            var countEl = selector.querySelector('.mzl-count');
            if (countEl) countEl.textContent = total;
        }

        function updatePackMax() {
            var qty   = getPackQty();
            var maxEl = selector.querySelector('.mzl-pack-max');
            if (maxEl) maxEl.textContent = qty > 0 ? qty : '—';
        }

        function setItemQty(item, newQty) {
            var hidden  = item.querySelector('.manzili-parfum-qty');
            var display = item.querySelector('.mzl-qty-display');
            var check   = item.querySelector('.mzl-check');
            var minus   = item.querySelector('.mzl-minus');

            newQty = Math.max(0, newQty);
            hidden.value        = newQty;
            display.textContent = newQty;
            check.checked       = newQty > 0;
            minus.disabled      = newQty === 0;
            item.classList.toggle('is-active', newQty > 0);
            refreshCounter();
        }

        /* ── Boutons + et − ── */
        selector.addEventListener('click', function (e) {
            var btn  = e.target.closest('.mzl-btn');
            if (!btn) return;
            var item = btn.closest('.mzl-item');
            var cur  = parseInt(item.querySelector('.manzili-parfum-qty').value, 10) || 0;
            if (btn.classList.contains('mzl-plus')) {
                var packQty = getPackQty();
                if (packQty > 0 && getTotal() >= packQty) return;
                setItemQty(item, cur + 1);
            }
            if (btn.classList.contains('mzl-minus')) setItemQty(item, cur - 1);
        });

        /* ── Checkbox ── */
        selector.addEventListener('change', function (e) {
            var cb = e.target.closest('.mzl-check');
            if (!cb) return;
            var item = cb.closest('.mzl-item');
            var cur  = parseInt(item.querySelector('.manzili-parfum-qty').value, 10) || 0;
            if (!cb.checked) {
                setItemQty(item, 0);
            } else if (cur === 0) {
                setItemQty(item, 1);
            }
        });

        /* ── Variation change ── */
        var varForm = document.querySelector('form.variations_form');
        if (varForm) {
            varForm.addEventListener('found_variation', function () { updatePackMax(); refreshCounter(); });
            varForm.addEventListener('reset_data', function () {
                var maxEl = selector.querySelector('.mzl-pack-max');
                if (maxEl) maxEl.textContent = '—';
            });
        }

        /* ── Validation soumission ── */
        var cartForm = document.querySelector('form.cart');
        if (cartForm) {
            cartForm.addEventListener('submit', function (e) {
                var packQty = getPackQty();
                if (packQty <= 0) return;

                var total   = getTotal();
                var errorEl = selector.querySelector('.mzl-error');

                if (total !== packQty) {
                    e.preventDefault();
                    errorEl.textContent = 'Vous devez sélectionner exactement ' + packQty + ' pcs. Total actuel\u00a0: ' + total + '.';
                    errorEl.style.display = 'block';
                    errorEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                } else {
                    errorEl.style.display = 'none';
                }
            });
        }

        /* Init : désactiver tous les boutons − */
        selector.querySelectorAll('.mzl-minus').forEach(function (btn) { btn.disabled = true; });

        /* ── Recherche en temps réel ── */
        var searchInput  = selector.querySelector('.mzl-search');
        var noResults    = selector.querySelector('.mzl-no-results');
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                var q = this.value.trim().toLowerCase();
                var items = selector.querySelectorAll('.mzl-item');
                var visible = 0;
                items.forEach(function (item) {
                    var name = (item.getAttribute('data-parfum') || '').toLowerCase();
                    if (!q || name.indexOf(q) !== -1) {
                        item.style.display = '';
                        visible++;
                    } else {
                        item.style.display = 'none';
                    }
                });
                if (noResults) noResults.style.display = visible === 0 ? 'block' : 'none';
            });
        }

    })();
    </script>
    <?php
}

// ── PANIER : valider la quantité côté serveur ─────────────────────────────────

add_filter( 'woocommerce_add_to_cart_validation', 'manzili_validate_pack_qty', 10, 2 );
function manzili_validate_pack_qty( $passed, $product_id ) {
    if ( empty( $_POST['manzili_qty'] ) ) return $passed;

    $pack_qty = absint( get_post_meta( $product_id, '_pack_quantity', true ) );
    if ( $pack_qty <= 0 ) return $passed;

    $total = 0;
    foreach ( $_POST['manzili_qty'] as $qty ) {
        $total += absint( $qty );
    }

    if ( $total !== $pack_qty ) {
        wc_add_notice(
            sprintf(
                'Vous devez sélectionner exactement %d pcs. Total actuel : %d.',
                $pack_qty,
                $total
            ),
            'error'
        );
        return false;
    }

    return $passed;
}

// ── PANIER : sauvegarder la sélection ────────────────────────────────────────

add_filter( 'woocommerce_add_cart_item_data', 'manzili_save_parfums_to_cart', 10, 2 );
function manzili_save_parfums_to_cart( $cart_item_data, $product_id ) {
    if ( empty( $_POST['manzili_qty'] ) ) return $cart_item_data;

    $selection = [];
    foreach ( $_POST['manzili_qty'] as $parfum => $qty ) {
        $qty = absint( $qty );
        if ( $qty > 0 ) {
            $selection[ sanitize_text_field( wp_unslash( $parfum ) ) ] = $qty;
        }
    }

    if ( ! empty( $selection ) ) {
        $cart_item_data['manzili_parfums'] = $selection;
        $cart_item_data['manzili_unique_key'] = md5( serialize( $selection ) );
    }

    return $cart_item_data;
}

// ── PANIER : afficher le détail des références ────────────────────────────────

add_filter( 'woocommerce_get_item_data', 'manzili_display_parfums_in_cart', 10, 2 );
function manzili_display_parfums_in_cart( $item_data, $cart_item ) {
    if ( empty( $cart_item['manzili_parfums'] ) ) return $item_data;

    $lines = [];
    foreach ( $cart_item['manzili_parfums'] as $parfum => $qty ) {
        $lines[] = esc_html( $parfum ) . ' × ' . intval( $qty );
    }

    $item_data[] = [
        'name'  => 'Références choisies',
        'value' => implode( ', ', $lines ),
    ];

    return $item_data;
}

// ── COMMANDE : sauvegarder dans les méta de la ligne ─────────────────────────

add_action( 'woocommerce_checkout_create_order_line_item', 'manzili_save_parfums_to_order', 10, 4 );
function manzili_save_parfums_to_order( $item, $cart_item_key, $values, $order ) {
    if ( empty( $values['manzili_parfums'] ) ) return;

    $lines = [];
    foreach ( $values['manzili_parfums'] as $parfum => $qty ) {
        $lines[] = esc_html( $parfum ) . ' × ' . intval( $qty );
    }

    $item->add_meta_data( 'Références choisies', implode( "\n", $lines ), true );
}


/* =============================================
   MANZILI - SLIDER FRAGRANCES LUXURY
   Shortcode: [manzili_slider]
   ============================================= */
function manzili_fragrance_slider() {
    $slides = [
        /* 1 — Coton Frais (produit) */
        [
            'bg'          => 'https://www.collectionloriginal.com/wp-content/uploads/2026/03/bg-coton.png',
            'bg_color'    => '#d0dce8',
            'bottle'      => 'https://www.collectionloriginal.com/wp-content/uploads/2026/03/bot-coton.png',
            'bottle_blend'=> false,
            'label'       => "Collection Privée · L'Original",
            'title'       => 'Coton Frais',
            'title_size'  => 'font-size:clamp(30px,4.5vw,74px);',
            'watermark'   => 'Coton Frais',
            'desc'        => '',
            'notes'       => 'Coton · Musc Blanc · Iris · Bois de Santal',
            'link'        => 'https://www.collectionloriginal.com/product/coton-frais-coton-frais-collection-privee-loriginal/',
            'link_label'  => 'Découvrir',
            'link2'       => 'https://www.collectionloriginal.com/product-category/collection-privee-loriginal/',
            'link2_label' => 'Voir la collection',
            'has_bg_title'=> false,
        ],
        /* 3 — Collection Power · Bakkara */
        [
            'bg'          => 'https://www.collectionloriginal.com/wp-content/uploads/2026/07/ChatGPT-Image-31-juil.-2026-12_16_18.png',
            'bg_color'    => '#1a0d0a',
            'bg_pos'      => 'center bottom',
            'bottle'      => 'https://www.collectionloriginal.com/wp-content/uploads/2026/07/powerbakkara.png',
            'bottle_blend'=> false,
            'label'       => 'Collection Power',
            'title'       => 'Power',
            'title_size'  => '',
            'watermark'   => 'Bakkara',
            'desc'        => "Des fragrances à l'intensité captivante, aux accords oud et boisés précieux. Une collection pour ceux qui osent affirmer leur caractère avec puissance et élégance.",
            'notes'       => 'Safran · Jasmin · Ambre Gris · Cèdre',
            'link'        => 'https://www.collectionloriginal.com/product-category/collection-power/',
            'link_label'  => 'Voir la collection',
            'link2'       => '',
            'link2_label' => '',
            'has_bg_title'=> false,
        ],
        /* 4 — Collection Privée Intense · Dima Morocco */
        [
            'bg'          => 'https://www.collectionloriginal.com/wp-content/uploads/2026/03/bg-dima.png',
            'bg_color'    => '#7a4020',
            'bottle'      => 'https://www.collectionloriginal.com/wp-content/uploads/2026/03/bot-dima.png',
            'bottle_blend'=> false,
            'label'       => 'Collection Privée · Intense',
            'title'       => 'Intense',
            'title_size'  => 'font-size:clamp(36px,5.5vw,88px);',
            'watermark'   => 'Dima Morocco',
            'desc'        => "Des sillages d'une intensité captivante, pour ceux qui osent s'affirmer. Une collection orientale et puissante, dont chaque fragrance révèle un caractère inoubliable.",
            'notes'       => 'Oriental · Intense · Captivant · Envoûtant',
            'link'        => 'https://www.collectionloriginal.com/product-category/collection-privee-intense/',
            'link_label'  => 'Voir la collection',
            'link2'       => 'https://www.collectionloriginal.com/product/dima-maghreb-althair-collection-privee-lintense/',
            'link2_label' => 'Dima Morocco',
            'has_bg_title'=> false,
        ],
        /* 5 — Pistachio (produit · titre flottant derrière la brume) */
        [
            'bg'          => 'https://www.collectionloriginal.com/wp-content/uploads/2026/03/bg-pistachio.png',
            'bg_color'    => '#7aad6a',
            'bottle'      => 'https://www.collectionloriginal.com/wp-content/uploads/2026/03/bot-pistachio.png',
            'bottle_blend'=> false,
            'label'       => "Collection Privée · L'Original",
            'title'       => 'Pistachio',
            'title_size'  => '',
            'watermark'   => 'Pistachio',
            'desc'        => '',
            'notes'       => 'Pistache · Caramel · Vanille · Musc Blanc',
            'link'        => 'https://www.collectionloriginal.com/product/pistachio-pistachio-collection-privee-loriginal/',
            'link_label'  => 'Découvrir',
            'link2'       => 'https://www.collectionloriginal.com/product-category/collection-privee-loriginal/',
            'link2_label' => 'Voir la collection',
            'has_bg_title'=> true,
            'deco_imgs'   => [
                ['url'=>'https://www.collectionloriginal.com/wp-content/uploads/2026/03/p9-1.png', 'alt'=>'Pistache', 'float'=>'slow', 'delay'=>'0.8s',  'style'=>'width:50px;left:41%;top:28%;'],
                ['url'=>'https://www.collectionloriginal.com/wp-content/uploads/2026/03/p7.png',   'alt'=>'Pistache', 'float'=>'med',  'delay'=>'1.0s',  'style'=>'width:48px;right:41%;top:24%;'],
                ['url'=>'https://www.collectionloriginal.com/wp-content/uploads/2026/03/p3.png',   'alt'=>'Pistache', 'float'=>'fast', 'delay'=>'1.2s',  'style'=>'width:52px;right:41%;bottom:20%;'],
            ],
        ],
        /* 6 — Rose Vanille (produit) */
        [
            'bg'          => 'https://www.collectionloriginal.com/wp-content/uploads/2026/03/bg-rose.png',
            'bg_color'    => '#6b3040',
            'bottle'      => 'https://www.collectionloriginal.com/wp-content/uploads/2026/03/bot-rose.png',
            'bottle_blend'=> false,
            'label'       => 'Collection Privée · Intense',
            'title'       => 'Rose Vanille',
            'title_size'  => 'font-size:clamp(30px,4.5vw,74px);',
            'watermark'   => 'Rose Vanille',
            'desc'        => '',
            'notes'       => 'Rose de Grasse · Jasmin · Vanille · Musc Blanc',
            'link'        => 'https://www.collectionloriginal.com/product/rose-vanille-roses-vanille-collection-privee-lintense/',
            'link_label'  => 'Découvrir',
            'link2'       => 'https://www.collectionloriginal.com/product-category/collection-privee-intense/',
            'link2_label' => 'Voir la collection',
            'has_bg_title'=> false,
        ],
    ];
    ob_start(); ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@100;200;300;400;700;900&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">

    <div class="lx-wrap">
      <div class="lx-slider" id="lxSlider">

        <?php foreach ( $slides as $i => $s ) : ?>
        <div class="lx-slide<?php echo $i === 0 ? ' is-active' : ''; ?>" data-index="<?php echo $i; ?>">
          <div class="lx-bg" style="background-image:url('<?php echo esc_url($s['bg']); ?>'); background-color:<?php echo esc_attr($s['bg_color']); ?>; background-position:<?php echo esc_attr( $s['bg_pos'] ?? 'center' ); ?>; transform:scale(1.03);"></div>
          <div class="lx-overlay"></div>
          <div class="lx-overlay-bottom"></div>
          <div class="lx-grain"></div>
          <div class="lx-watermark"><?php echo esc_html($s['watermark']); ?></div>

          <div class="lx-layout">
            <div class="lx-content">
              <div class="lx-label"><?php echo esc_html($s['label']); ?></div>
              <h2 class="lx-title" data-title="<?php echo esc_attr($s['title']); ?>"<?php if($s['title_size']) echo ' style="'.esc_attr($s['title_size']).'"'; ?>></h2>
              <div class="lx-divider"></div>
              <?php if ( ! empty($s['desc']) ) : ?>
              <p class="lx-desc"><?php echo esc_html($s['desc']); ?></p>
              <?php endif; ?>
              <div class="lx-notes"><?php echo esc_html($s['notes']); ?></div>
              <div class="lx-ctas">
                <a href="<?php echo esc_url($s['link']); ?>" class="lx-cta">
                  <span><?php echo esc_html($s['link_label']); ?></span>
                  <span class="lx-arrow"></span>
                </a>
                <?php if ( ! empty($s['link2']) ) : ?>
                <a href="<?php echo esc_url($s['link2']); ?>" class="lx-cta lx-cta--ghost">
                  <span><?php echo esc_html($s['link2_label']); ?></span>
                  <span class="lx-arrow"></span>
                </a>
                <?php endif; ?>
              </div>
            </div>
            <div class="lx-bottle-col">
              <?php if ( $s['has_bg_title'] ) : ?>
              <div class="lx-bg-title"><?php echo esc_html($s['title']); ?></div>
              <?php endif; ?>
              <?php if ( ! empty($s['deco_imgs']) ) : foreach ( $s['deco_imgs'] as $d ) : ?>
              <img class="lx-deco lx-deco--<?php echo esc_attr($d['float']); ?>"
                   src="<?php echo esc_url($d['url']); ?>"
                   alt="<?php echo esc_attr($d['alt']); ?>"
                   data-side="<?php echo (strpos($d['style'],'left:') !== false) ? 'left' : 'right'; ?>"
                   style="<?php echo esc_attr($d['style']); ?> transition-delay:<?php echo esc_attr($d['delay']); ?>;">
              <?php endforeach; endif; ?>
              <div class="lx-bottle-wrap">
              <img class="lx-bottle<?php echo $s['bottle_blend'] ? ' lx-bottle--light' : ''; ?>"
                   src="<?php echo esc_url($s['bottle']); ?>"
                   alt="<?php echo esc_attr($s['title'].' — '.$s['label']); ?>">
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>

        <nav class="lx-dots" id="lxDots">
          <?php foreach ( $slides as $i => $s ) : ?>
          <button class="lx-dot<?php echo $i === 0 ? ' is-active' : ''; ?>" data-slide="<?php echo $i; ?>" aria-label="Slide <?php echo $i+1; ?>"></button>
          <?php endforeach; ?>
        </nav>

        <div class="lx-arrows">
          <button class="lx-arrow-btn" id="lxPrev" aria-label="Précédent">
            <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
          </button>
          <button class="lx-arrow-btn" id="lxNext" aria-label="Suivant">
            <svg viewBox="0 0 24 24"><polyline points="9 6 15 12 9 18"/></svg>
          </button>
        </div>

        <div class="lx-progress" id="lxProgress"></div>
        <h1 class="lx-seo-h1">Parfums inspirés des grandes signatures à prix accessible</h1>
      </div>
    </div>
    <style>
    .lx-seo-h1 {
      position:absolute;
      bottom:28px; left:0; right:0;
      text-align:center;
      font-family:'Montserrat', sans-serif;
      font-size:clamp(9px,1.1vw,13px);
      font-weight:300;
      letter-spacing:0.28em;
      text-transform:uppercase;
      color:rgba(255,255,255,0.38);
      margin:0; padding:0;
      z-index:50;
      pointer-events:none;
    }
    @media(max-width:48em) {
      .lx-seo-h1 { bottom:52px; font-size:9px; letter-spacing:0.18em; }
    }
    /* ── LUXURY SLIDER ── */
    :root {
      --lx-gold:      #c9a96e;
      --lx-gold-lt:   #e8d5a3;
      --lx-white:     #ffffff;
      --lx-ease:      cubic-bezier(0.76, 0, 0.24, 1);
      --lx-ease-out:  cubic-bezier(0.16, 1, 0.3, 1);
    }
    .lx-wrap { width:100%; overflow:hidden; }
    .lx-slider {
      position:relative;
      width:100%;
      height:90vh;
      min-height:520px;
      background:#000;
    }

    /* ── SLIDE ── */
    .lx-slide {
      position:absolute; inset:0;
      visibility:hidden;
      z-index:1;
    }
    .lx-slide.is-active { visibility:visible; z-index:2; }

    /* Background */
    .lx-bg {
      position:absolute; inset:0;
      background-size:cover;
      background-position:center;
      will-change:transform;
      transition:transform 10s cubic-bezier(0.25,0.46,0.45,0.94);
    }
    .lx-slide.is-active .lx-bg { transform:scale(1) !important; }

    /* Overlays */
    .lx-overlay {
      position:absolute; inset:0;
      background:linear-gradient(to right,
        rgba(0,0,0,0.88) 0%,
        rgba(0,0,0,0.60) 30%,
        rgba(0,0,0,0.22) 55%,
        rgba(0,0,0,0.00) 72%
      );
    }
    .lx-overlay-bottom {
      position:absolute;
      bottom:0; left:0; right:0;
      height:30%;
      background:linear-gradient(to top, rgba(0,0,0,0.40) 0%, transparent 100%);
    }

    /* Grain */
    .lx-grain {
      position:absolute; inset:0;
      opacity:0.03;
      background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='300'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='300' height='300' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E");
      background-size:300px;
      pointer-events:none;
    }

    /* ── WATERMARK ── */
    .lx-watermark {
      position:absolute;
      top:50%; left:50%;
      font-family:'Montserrat', sans-serif;
      font-size:clamp(28px,6vw,90px);
      font-weight:900;
      letter-spacing:0.28em;
      text-transform:uppercase;
      color:rgba(255,255,255,0.08);
      -webkit-text-stroke:1.5px rgba(255,255,255,0.35);
      white-space:nowrap;
      pointer-events:none;
      z-index:3;
      opacity:0;
      transform:translate(-50%,-50%);
      transition:opacity 1.2s 0.2s;
    }
    .lx-slide.is-active .lx-watermark {
      opacity:1;
      animation:lxWmFloat 14s ease-in-out infinite alternate;
    }
    @keyframes lxWmFloat {
      0%   { transform:translate(calc(-50% - 45px),-50%); }
      100% { transform:translate(calc(-50% + 45px),-50%); }
    }

    /* ── BG TITLE (Pistachio — titre flottant derrière la brume) ── */
    .lx-bg-title {
      position:absolute;
      top:50%; left:50%;
      transform:translate(-50%,-50%);
      font-family:'Montserrat', sans-serif;
      font-size:clamp(55px,10vw,155px);
      font-weight:900;
      letter-spacing:0.1em;
      text-transform:uppercase;
      color:transparent;
      -webkit-text-stroke:1.5px rgba(255,255,255,0.09);
      white-space:nowrap;
      pointer-events:none;
      opacity:0;
      transition:opacity 1.5s 1s;
      z-index:4;
    }
    .lx-slide.is-active .lx-bg-title {
      opacity:1;
      animation:lxBgFloat 10s ease-in-out infinite alternate;
    }
    @keyframes lxBgFloat {
      0%   { transform:translate(calc(-50% - 30px),-50%); }
      100% { transform:translate(calc(-50% + 30px),-50%); }
    }

    /* ── LAYOUT ── */
    .lx-layout {
      position:absolute; inset:0;
      z-index:5;
    }

    /* ── CONTENT (left — absolute) ── */
    .lx-content {
      position:absolute;
      left:0; top:0; bottom:0;
      width:46%;
      display:flex;
      flex-direction:column;
      justify-content:center;
      padding:8% 5% 6% 7%;
      z-index:3;
    }

    /* Label */
    .lx-label {
      font-family:'Montserrat', sans-serif;
      font-size:10px;
      letter-spacing:7px;
      text-transform:uppercase;
      color:#ffffff;
      margin-bottom:20px;
      opacity:0;
      transform:translateY(18px);
      transition:opacity 0.7s 0.35s var(--lx-ease-out), transform 0.7s 0.35s var(--lx-ease-out);
    }
    .lx-slide.is-active .lx-label { opacity:1; transform:translateY(0); }

    /* Title */
    .lx-title {
      font-family:'Montserrat', sans-serif;
      font-size:clamp(38px,6vw,96px);
      font-weight:100;
      letter-spacing:0.08em;
      text-transform:uppercase;
      color:#ffffff;
      line-height:0.92;
      margin-bottom:26px;
      overflow:visible;
      white-space:nowrap;
    }
    .lx-char-wrap {
      display:inline-block;
      overflow:hidden;
      line-height:1.05;
      vertical-align:top;
    }
    .lx-char {
      display:inline-block;
      transform:translateY(105%);
      transition:transform 0.75s var(--lx-ease-out);
    }
    .lx-slide.is-active .lx-char { transform:translateY(0); }

    /* Divider */
    .lx-divider {
      width:0; height:1px;
      background:linear-gradient(to right, var(--lx-gold), transparent);
      margin-bottom:20px;
      transition:width 1.1s 0.65s var(--lx-ease-out);
    }
    .lx-slide.is-active .lx-divider { width:80px; }

    /* Collection desc paragraph */
    .lx-desc {
      font-family:'Lato', sans-serif;
      font-size:13px;
      line-height:1.75;
      color:rgba(255,255,255,0.62);
      margin-bottom:22px;
      max-width:340px;
      opacity:0;
      transform:translateY(10px);
      transition:opacity 0.7s 0.78s var(--lx-ease-out), transform 0.7s 0.78s var(--lx-ease-out);
    }
    .lx-slide.is-active .lx-desc { opacity:1; transform:translateY(0); }

    /* Fragrance notes */
    .lx-notes {
      font-family:'Lato', sans-serif;
      font-size:10px;
      letter-spacing:4px;
      text-transform:uppercase;
      color:rgba(232,213,163,0.75);
      margin-bottom:26px;
      opacity:0;
      transition:opacity 0.7s 0.9s;
    }
    .lx-slide.is-active .lx-notes { opacity:1; }

    /* CTAs */
    .lx-ctas {
      display:flex;
      gap:14px;
      flex-wrap:wrap;
      opacity:0;
      transform:translateY(14px);
      transition:opacity 0.7s 1.15s var(--lx-ease-out), transform 0.7s 1.15s var(--lx-ease-out);
    }
    .lx-slide.is-active .lx-ctas { opacity:1; transform:translateY(0); }

    .lx-cta {
      position:relative;
      display:inline-flex;
      align-items:center;
      gap:16px;
      padding:13px 30px;
      border:1px solid rgba(201,169,110,0.85);
      color:#ffffff;
      text-decoration:none;
      font-family:'Lato', sans-serif;
      font-size:9px;
      letter-spacing:5px;
      text-transform:uppercase;
      overflow:hidden;
      transition:color 0.45s var(--lx-ease);
    }
    .lx-cta::before {
      content:'';
      position:absolute; inset:0;
      background:var(--lx-gold);
      transform:scaleX(0);
      transform-origin:left;
      transition:transform 0.5s var(--lx-ease);
    }
    .lx-cta:hover { color:#000; }
    .lx-cta:hover::before { transform:scaleX(1); }
    .lx-cta span { position:relative; z-index:1; }

    .lx-arrow {
      position:relative; z-index:1;
      display:flex; align-items:center;
    }
    .lx-arrow::before {
      content:'';
      display:block;
      width:20px; height:1px;
      background:currentColor;
      transition:width 0.35s var(--lx-ease);
    }
    .lx-arrow::after {
      content:'';
      display:block;
      width:5px; height:5px;
      border-right:1px solid currentColor;
      border-top:1px solid currentColor;
      transform:rotate(45deg);
      margin-left:-1px;
    }
    .lx-cta:hover .lx-arrow::before { width:30px; }

    .lx-cta--ghost {
      border-color:rgba(255,255,255,0.30);
      color:rgba(255,255,255,0.80);
    }
    .lx-cta--ghost::before { background:rgba(255,255,255,0.12); }
    .lx-cta--ghost:hover { color:#ffffff; }

    /* ── BOTTLE (posée au sol) ── */
    .lx-bottle-col {
      position:absolute;
      inset:0;
      display:flex;
      align-items:flex-end;
      justify-content:center;
      padding-bottom:10%;
      z-index:2;
      pointer-events:none;
    }
    /* Ombre au sol — s'anime avec le flottement */
    .lx-bottle-col::after {
      content:'';
      position:absolute;
      bottom:4%; left:50%;
      transform:translateX(-50%) scaleX(1);
      width:18%; height:14px;
      background:radial-gradient(ellipse at center, rgba(0,0,0,0.60) 0%, rgba(0,0,0,0) 70%);
      border-radius:50%;
      pointer-events:none;
      filter:blur(7px);
      transition:none;
    }
    .lx-slide.is-active .lx-bottle-col::after {
      animation:lxShadowFloat 4s ease-in-out 1.8s infinite;
    }
    @keyframes lxShadowFloat {
      0%,100% { transform:translateX(-50%) scaleX(1);   opacity:0.85; }
      50%      { transform:translateX(-50%) scaleX(0.6); opacity:0.40; }
    }

    /* Wrapper float — ne perturbe pas l'animation d'entrée de l'image */
    .lx-bottle-wrap {
      display:flex;
      align-items:center;
      justify-content:center;
      position:relative;
      z-index:6;
    }
    .lx-slide.is-active .lx-bottle-wrap {
      animation:lxBottleFloat 4s ease-in-out 1.8s infinite;
    }
    @keyframes lxBottleFloat {
      0%,100% { transform:translateY(0);    }
      50%      { transform:translateY(-14px); }
    }

    .lx-bottle {
      height:clamp(300px,65vh,600px);
      width:auto; max-width:90%;
      object-fit:contain;
      filter:
        drop-shadow(0 30px 45px rgba(0,0,0,0.65))
        drop-shadow(0  8px 18px rgba(0,0,0,0.45))
        brightness(1.05) contrast(1.02);
      opacity:0;
      transform:translateY(40px) scale(0.94);
      transition:opacity 1.3s 0.5s var(--lx-ease-out), transform 1.3s 0.5s var(--lx-ease-out);
      position:relative; z-index:5;
    }
    .lx-slide.is-active .lx-bottle { opacity:1; transform:translateY(0) scale(1); }
    .lx-bottle--light { mix-blend-mode:multiply; }

    /* ── DOTS ── */
    .lx-dots {
      position:absolute;
      right:3.5%; top:50%;
      transform:translateY(-50%);
      display:flex; flex-direction:column;
      gap:14px; z-index:100;
    }
    .lx-dot {
      position:relative;
      width:28px; height:28px;
      display:flex; align-items:center; justify-content:center;
      cursor:pointer; background:transparent; border:none; padding:0;
    }
    .lx-dot::before {
      content:'';
      width:4px; height:4px;
      border-radius:50%;
      background:rgba(255,255,255,0.30);
      transition:background 0.4s, transform 0.4s;
    }
    .lx-dot.is-active::before { background:var(--lx-gold); transform:scale(1.8); }
    .lx-dot.is-active::after {
      content:'';
      position:absolute; inset:4px;
      border-radius:50%;
      border:1px solid rgba(201,169,110,0.4);
      animation:lxRingPulse 2s ease-in-out infinite;
    }
    @keyframes lxRingPulse {
      0%,100% { transform:scale(1); opacity:1; }
      50%     { transform:scale(1.3); opacity:0.4; }
    }

    /* ── ARROWS ── */
    .lx-arrows {
      position:absolute;
      bottom:36px; right:5%;
      display:flex; gap:10px; z-index:100;
    }
    .lx-arrow-btn {
      width:48px; height:48px;
      border:1px solid rgba(255,255,255,0.18);
      display:flex; align-items:center; justify-content:center;
      cursor:pointer;
      transition:border-color 0.3s, background 0.3s;
      background:rgba(0,0,0,0.2);
      backdrop-filter:blur(6px);
    }
    .lx-arrow-btn:hover { border-color:var(--lx-gold); background:rgba(201,169,110,0.12); }
    .lx-arrow-btn svg { width:14px; height:14px; stroke:#fff; fill:none; stroke-width:1.5; stroke-linecap:round; stroke-linejoin:round; }

    /* ── PROGRESS ── */
    .lx-progress {
      position:absolute;
      bottom:0; left:0;
      height:2px;
      background:linear-gradient(to right, var(--lx-gold), var(--lx-gold-lt));
      z-index:100; width:0%;
      transition:width linear;
      box-shadow:0 0 8px rgba(201,169,110,0.5);
    }

    /* ── DECO INGREDIENT IMAGES ── */
    .lx-deco {
      position:absolute;
      pointer-events:none;
      opacity:0;
      transition:opacity 1.3s var(--lx-ease-out);
      z-index:3;
      object-fit:contain;
      filter:drop-shadow(0 8px 20px rgba(0,0,0,0.50));
    }
    .lx-slide.is-active .lx-deco { opacity:1; }
    @keyframes lxDecoSlow {
      from { transform:translateY(0)    rotate(-4deg); }
      to   { transform:translateY(-18px) rotate(4deg); }
    }
    @keyframes lxDecoMed {
      from { transform:translateY(0)    rotate(3deg); }
      to   { transform:translateY(-12px) rotate(-3deg); }
    }
    @keyframes lxDecoFast {
      from { transform:translateY(-6px) rotate(-2deg); }
      to   { transform:translateY(10px)  rotate(3deg); }
    }
    .lx-deco--slow { animation:lxDecoSlow 8s ease-in-out infinite alternate; }
    .lx-deco--med  { animation:lxDecoMed  6s ease-in-out infinite alternate; }
    .lx-deco--fast { animation:lxDecoFast 5s ease-in-out infinite alternate; }

    /* ── RESPONSIVE MOBILE ── */
    @media (max-width:768px) {
      .lx-slider { height:100svh; min-height:580px; }

      /* Overlay : sombre haut (texte lisible), transparent milieu (bouteille visible), sombre bas */
      .lx-overlay {
        background:linear-gradient(to bottom,
          rgba(0,0,0,0.78) 0%,
          rgba(0,0,0,0.38) 30%,
          rgba(0,0,0,0.12) 55%,
          rgba(0,0,0,0.72) 100%
        );
      }

      /* Content : pleine hauteur en flex column
         → les éléments s'empilent verticalement sans se chevaucher
         → .lx-notes avec flex:1 pousse les CTAs en bas naturellement */
      .lx-content {
        position:absolute;
        top:0; left:0; right:0; bottom:0;
        width:100%;
        padding:46px 6% 70px;
        justify-content:flex-start;
        z-index:10;
      }

      /* Description masquée */
      .lx-desc { display:none; }

      /* Textes compacts */
      .lx-label   { margin-bottom:8px;  font-size:8px;  letter-spacing:4px; }
      .lx-title   { font-size:clamp(22px,8vw,40px) !important; margin-bottom:10px; white-space:normal; line-height:1.0; }
      .lx-divider { margin-bottom:10px; }
      /* flex:1 = espace élastique qui pousse les CTAs tout en bas */
      .lx-notes   { font-size:7.5px; letter-spacing:2.5px; margin-bottom:0; flex:1; }

      /* CTAs : dans le flux flex (pas position:absolute), poussés en bas */
      .lx-ctas {
        position:static;
        flex-direction:row;
        flex-wrap:nowrap;
        gap:8px;
        transform:none !important;
      }
      .lx-cta {
        flex:1;
        justify-content:center;
        padding:10px 8px;
        font-size:7px;
        letter-spacing:2.5px;
        gap:0;
        text-align:center;
      }
      /* Flèche décorative masquée sur mobile */
      .lx-cta .lx-arrow { display:none; }

      /* Bouteille : visible, centrée */
      .lx-bottle-col {
        display:flex;
        align-items:flex-end;
        justify-content:center;
        padding-bottom:18%;
        z-index:4;
      }
      .lx-bottle-col::after { bottom:9%; width:26%; }
      .lx-bottle { height:clamp(180px,38vh,300px); }

      /* Décos : repositionnées collées au flacon sur mobile */
      .lx-deco { width:28px !important; }
      .lx-deco[data-side="left"]  { left:29% !important; right:auto !important; }
      .lx-deco[data-side="right"] { right:29% !important; left:auto !important; }

      /* Watermark réduit */
      .lx-watermark { font-size:clamp(18px,5vw,42px); }

      /* Dots masqués, flèches centrées en bas */
      .lx-dots { display:none; }
      .lx-arrows { bottom:18px; right:50%; transform:translateX(50%); }
    }
    </style>
    <script>
    (function(){
      'use strict';
      var AUTO = 6000, DUR = 900;
      var wrap     = document.getElementById('lxSlider');
      if(!wrap) return;
      var slides   = Array.from(wrap.querySelectorAll('.lx-slide'));
      var dots     = Array.from(wrap.querySelectorAll('.lx-dot'));
      var bar      = document.getElementById('lxProgress');
      var cur      = 0, animating = false, timer;

      /* ── Char split ── */
      wrap.querySelectorAll('.lx-title[data-title]').forEach(function(el){
        var text = el.dataset.title;
        el.innerHTML = '';
        Array.from(text).forEach(function(ch, i){
          var w = document.createElement('div');
          w.className = 'lx-char-wrap';
          var s = document.createElement('span');
          s.className = 'lx-char';
          s.style.transitionDelay = (0.45 + i * 0.055) + 's';
          s.textContent = ch === ' ' ? '\u2009' : ch;
          w.appendChild(s);
          el.appendChild(w);
        });
      });

      /* ── Progress ── */
      function startBar(){
        bar.style.transition = 'none';
        bar.style.width = '0%';
        void bar.offsetWidth;
        bar.style.transition = 'width ' + AUTO + 'ms linear';
        bar.style.width = '100%';
      }
      function resetBar(){
        bar.style.transition = 'none';
        bar.style.width = '0%';
      }

      /* ── Go to slide ── */
      function goTo(next, dir){
        if(animating || next === cur) return;
        animating = true;
        clearTimeout(timer);
        resetBar();
        var prev = cur; cur = next;
        slides[next].style.zIndex = '1';
        slides[prev].style.zIndex = '2';
        slides[next].classList.add('is-active');
        slides[next].querySelector('.lx-bg').style.transform = 'scale(1.03)';
        setTimeout(function(){
          slides[prev].classList.remove('is-active');
          slides[next].style.zIndex = '2';
          slides[prev].style.zIndex = '1';
          dots.forEach(function(d, i){ d.classList.toggle('is-active', i === next); });
          animating = false;
          startBar();
          timer = setTimeout(function(){ goTo((cur+1)%slides.length,'next'); }, AUTO);
        }, DUR);
      }

      /* ── Init ── */
      slides.forEach(function(s, i){
        s.style.zIndex = i === 0 ? '2' : '1';
        s.querySelector('.lx-bg').style.transform = i === 0 ? 'scale(1)' : 'scale(1.03)';
      });
      startBar();
      timer = setTimeout(function(){ goTo(1,'next'); }, AUTO);

      /* ── Controls ── */
      document.getElementById('lxNext').addEventListener('click', function(){
        clearTimeout(timer); goTo((cur+1)%slides.length,'next');
      });
      document.getElementById('lxPrev').addEventListener('click', function(){
        clearTimeout(timer); goTo((cur-1+slides.length)%slides.length,'prev');
      });
      dots.forEach(function(d, i){
        d.addEventListener('click', function(){
          clearTimeout(timer); goTo(i, i > cur ? 'next' : 'prev');
        });
      });
      /* Swipe */
      var sx = 0;
      wrap.addEventListener('touchstart', function(e){ sx = e.touches[0].clientX; },{passive:true});
      wrap.addEventListener('touchend', function(e){
        var diff = sx - e.changedTouches[0].clientX;
        if(Math.abs(diff) > 50){ clearTimeout(timer); goTo(diff>0?(cur+1)%slides.length:(cur-1+slides.length)%slides.length, diff>0?'next':'prev'); }
      });
      /* Keyboard */
      document.addEventListener('keydown', function(e){
        if(e.key==='ArrowRight'){ clearTimeout(timer); goTo((cur+1)%slides.length,'next'); }
        if(e.key==='ArrowLeft') { clearTimeout(timer); goTo((cur-1+slides.length)%slides.length,'prev'); }
      });
    })();
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode( 'manzili_slider', 'manzili_fragrance_slider' );


// ── GARANTIES : barre icônes luxe ─────────────────────────────────────────────

add_shortcode( 'manzili_garanties', 'manzili_render_garanties' );
function manzili_render_garanties() {
    ob_start(); ?>
    <div class="mzl-gars">

        <div class="mzl-gar">
            <div class="mzl-gar-icon">
                <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M16 3L5 7.5v7c0 7.5 5 12.5 11 14.5 6-2 11-7 11-14.5v-7L16 3z" stroke="#c9a84c" stroke-width="1.2" stroke-linejoin="round"/>
                    <clipPath id="mzl-fr-clip"><path d="M16 3L5 7.5v7c0 7.5 5 12.5 11 14.5 6-2 11-7 11-14.5v-7L16 3z"/></clipPath>
                    <rect x="5" y="3" width="8" height="26" fill="#1844c9" opacity="0.55" clip-path="url(#mzl-fr-clip)"/>
                    <rect x="13" y="3" width="6" height="26" fill="#ffffff" opacity="0.35" clip-path="url(#mzl-fr-clip)"/>
                    <rect x="19" y="3" width="8" height="26" fill="#c0112f" opacity="0.55" clip-path="url(#mzl-fr-clip)"/>
                </svg>
            </div>
            <span class="mzl-gar-label">Fabriqué en France</span>
        </div>

        <div class="mzl-gar-sep"></div>

        <div class="mzl-gar">
            <div class="mzl-gar-icon">
                <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <line x1="1" y1="13" x2="4" y2="13" stroke="#c9a84c" stroke-width="1.2" stroke-linecap="round"/>
                    <line x1="1" y1="16" x2="3" y2="16" stroke="#c9a84c" stroke-width="1.2" stroke-linecap="round"/>
                    <rect x="4" y="9" width="17" height="13" rx="1" stroke="#c9a84c" stroke-width="1.2"/>
                    <path d="M21 13h7l3 5v4H21V13z" stroke="#c9a84c" stroke-width="1.2" stroke-linejoin="round"/>
                    <circle cx="9" cy="24" r="2.5" stroke="#c9a84c" stroke-width="1.2"/>
                    <circle cx="25" cy="24" r="2.5" stroke="#c9a84c" stroke-width="1.2"/>
                </svg>
            </div>
            <span class="mzl-gar-label">Livraison Rapide</span>
        </div>

        <div class="mzl-gar-sep"></div>

        <div class="mzl-gar">
            <div class="mzl-gar-icon">
                <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M16 2L4 7v8c0 7.5 5.5 13 12 15 6.5-2 12-7.5 12-15V7L16 2z" stroke="#c9a84c" stroke-width="1.2" stroke-linejoin="round"/>
                    <rect x="11" y="15" width="10" height="8" rx="1.5" stroke="#c9a84c" stroke-width="1.2"/>
                    <path d="M13 15v-2.5a3 3 0 0 1 6 0V15" stroke="#c9a84c" stroke-width="1.2"/>
                    <circle cx="16" cy="19" r="1.2" fill="#c9a84c"/>
                </svg>
            </div>
            <span class="mzl-gar-label">Paiement sécurisé</span>
        </div>

        <div class="mzl-gar-sep"></div>

        <div class="mzl-gar">
            <div class="mzl-gar-icon">
                <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M7 19v-3a9 9 0 0 1 18 0v3" stroke="#c9a84c" stroke-width="1.2"/>
                    <rect x="4" y="17" width="5" height="8" rx="2.5" stroke="#c9a84c" stroke-width="1.2"/>
                    <rect x="23" y="17" width="5" height="8" rx="2.5" stroke="#c9a84c" stroke-width="1.2"/>
                    <path d="M27 25v2a4 4 0 0 1-4 4h-5" stroke="#c9a84c" stroke-width="1.2"/>
                    <circle cx="18" cy="31" r="1.5" stroke="#c9a84c" stroke-width="1.2"/>
                </svg>
            </div>
            <span class="mzl-gar-label">Service Client 24/7</span>
        </div>

    </div>
    <style>
    .mzl-gars {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: clamp(12px, 3vw, 48px);
        padding: 18px 20px;
        background: #0c0c0c;
        flex-wrap: wrap;
    }
    .mzl-gar {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .mzl-gar-icon {
        width: 54px;
        height: 54px;
        border-radius: 50%;
        background: radial-gradient(circle at 38% 35%, #2c2c2c, #080808);
        border: 1.5px solid #c9a84c;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 0 14px rgba(201,168,76,0.18);
    }
    .mzl-gar-icon svg { width: 26px; height: 26px; }
    .mzl-gar-label {
        color: #fff;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .mzl-gar-sep {
        width: 1px;
        height: 36px;
        background: #333;
        flex-shrink: 0;
    }
    @media (max-width: 640px) {
        .mzl-gars { flex-direction: column; align-items: flex-start; gap: 14px; }
        .mzl-gar-sep { display: none; }
        .mzl-gar-label { white-space: normal; }
    }
    </style>
    <?php
    return ob_get_clean();
}


// ── STOCK : décrémenter les parfums individuels lors d'une commande pack ───────

add_action( 'woocommerce_payment_complete',          'manzili_decrement_pack_stock' );
add_action( 'woocommerce_order_status_processing',   'manzili_decrement_pack_stock' );
function manzili_decrement_pack_stock( $order_id ) {
    if ( get_post_meta( $order_id, '_manzili_stock_done', true ) ) return;
    update_post_meta( $order_id, '_manzili_stock_done', '1' );

    $order = wc_get_order( $order_id );
    if ( ! $order ) return;

    foreach ( $order->get_items() as $item ) {
        $product_id = $item->get_product_id();
        if ( ! get_post_meta( $product_id, '_pack_quantity', true ) ) continue;

        $selection = $item->get_meta( 'Références choisies' );
        if ( empty( $selection ) || false !== strpos( $selection, '⭐' ) ) continue;

        foreach ( explode( "\n", $selection ) as $line ) {
            $line = trim( $line );
            if ( ! $line || ! preg_match( '/^(.+)\s×\s(\d+)$/', $line, $m ) ) continue;

            $qty = (int) $m[2];
            if ( $qty <= 0 ) continue;

            $main = trim( preg_replace( '/\s*\(.*\)$/', '', $m[1] ) );

            global $wpdb;
            $pid = $wpdb->get_var( $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts}
                 WHERE post_type = 'product'
                 AND post_status = 'publish'
                 AND post_title LIKE %s
                 LIMIT 1",
                '%' . $wpdb->esc_like( $main ) . '%'
            ) );

            if ( ! $pid ) continue;

            $product = wc_get_product( $pid );
            if ( ! $product || ! $product->managing_stock() ) continue;

            wc_update_product_stock( $product, $qty, 'decrease' );
        }
    }
}


// ── LIVRAISON GRATUITE entre 49€ et 129€ ─────────────────────────────────────
// Dans cette plage : Mondial Relay uniquement à 0€ — hors packs revendeurs
// Les packs revendeurs ne bénéficient jamais de la livraison gratuite

add_filter( 'woocommerce_package_rates', 'manzili_free_shipping_range', 10, 2 );
function manzili_free_shipping_range( $rates, $package ) {
    $min = 49;
    $max = 129;

    // Packs revendeurs : on supprime la livraison gratuite native, tarifs normaux s'appliquent
    foreach ( WC()->cart->get_cart() as $item ) {
        if ( get_post_meta( $item['product_id'], '_pack_quantity', true ) ) {
            foreach ( $rates as $rate_id => $rate ) {
                if ( 'free_shipping' === $rate->method_id ) {
                    unset( $rates[ $rate_id ] );
                }
            }
            return $rates;
        }
    }

    $total = WC()->cart->get_subtotal();

    if ( $total >= $min && $total < $max ) {
        foreach ( $rates as $rate_id => $rate ) {
            if ( false !== stripos( $rate->label, 'Mondial Relay' ) ) {
                $rates[ $rate_id ]->cost  = 0;
                $rates[ $rate_id ]->taxes = [];
            } else {
                unset( $rates[ $rate_id ] );
            }
        }
    }

    return $rates;
}


// ═══════════════════════════════════════════════════════════════════════════════
// OFFRE 2+1 — Collection Dubaï Miraj
// Produits éligibles : tag WooCommerce "offre-2plus1"
// ═══════════════════════════════════════════════════════════════════════════════

// ── Drapeau sur les vignettes (pages catégorie / boutique) ───────────────────
add_action( 'woocommerce_before_shop_loop_item', 'manzili_bogo_loop_flag', 5 );
function manzili_bogo_loop_flag() {
    global $product;
    if ( ! $product || ! has_term( 'offre-2plus1', 'product_tag', $product->get_id() ) ) return;
    echo '<span class="mzl-bogo-flag">2 achetés = 1 offert</span>';
}
add_action( 'wp_head', 'manzili_bogo_flag_style' );
function manzili_bogo_flag_style() {
    if ( ! is_shop() && ! is_product_category() && ! is_product_tag() ) return;
    ?>
    <style>
    .woocommerce ul.products li.product { position: relative; overflow: visible; }
    .mzl-bogo-flag {
        position: absolute;
        top: 14px;
        left: 0;
        background: #111;
        color: #c9a84c;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 1.2px;
        text-transform: uppercase;
        padding: 5px 14px 5px 10px;
        line-height: 1;
        z-index: 20;
        pointer-events: none;
        clip-path: polygon(0 0, 100% 0, calc(100% - 8px) 50%, 100% 100%, 0 100%);
    }
    </style>
    <?php
}

// ── Badge sur la fiche produit ────────────────────────────────────────────────
add_action( 'woocommerce_single_product_summary', 'manzili_bogo_badge', 25 );
function manzili_bogo_badge() {
    global $product;
    if ( ! has_term( 'offre-2plus1', 'product_tag', $product->get_id() ) ) return;
    echo '
    <div class="mzl-bogo">
        <div class="mzl-bogo-left">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M20 12v9H4v-9"/><path d="M22 7H2v5h20V7z"/><path d="M12 22V7"/><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/></svg>
        </div>
        <div class="mzl-bogo-right">
            <strong>2 achetés = 1 offert</strong>
            <span>Le moins cher offert automatiquement — Collection Dubaï Miraj</span>
        </div>
    </div>';
}

// ── Remise automatique dans le panier ─────────────────────────────────────────
add_action( 'woocommerce_cart_calculate_fees', 'manzili_bogo_discount' );
function manzili_bogo_discount( $cart ) {
    if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;

    $eligible_prices = [];

    foreach ( $cart->get_cart() as $item ) {
        if ( ! has_term( 'offre-2plus1', 'product_tag', $item['product_id'] ) ) continue;
        $price = (float) $item['data']->get_price();
        for ( $i = 0; $i < (int) $item['quantity']; $i++ ) {
            $eligible_prices[] = $price;
        }
    }

    $total_qty  = count( $eligible_prices );
    $free_count = (int) floor( $total_qty / 3 );
    if ( $free_count < 1 ) return;

    sort( $eligible_prices ); // les moins chers en premier
    $discount = array_sum( array_slice( $eligible_prices, 0, $free_count ) );

    if ( $discount > 0 ) {
        $cart->add_fee( '🎁 Offre 2+1 — Dubaï Miraj', -$discount );
    }
}


// ── Badge Qualité du magasin Google Merchant Center ───────────────────────────
add_action( 'wp_footer', 'manzili_google_store_badge' );
function manzili_google_store_badge() {
    ?>
    <script src="https://www.google.com/shopping/stores/qualify/api/api.js" async></script>
    <div class="g-storequalitybadge"
         data-merchant-id="5787219288"
         data-position="BOTTOM_LEFT">
    </div>
    <?php
}


// ── Styles des descriptions produits Collection L'Original ───────────────────
function clo_enqueue_product_description_styles() {
    if ( ! function_exists( 'is_product' ) || ! is_product() ) {
        return;
    }

    $relative_path = '/assets/css/clo-products.css';
    $file_path     = get_stylesheet_directory() . $relative_path;

    if ( ! is_readable( $file_path ) ) {
        return;
    }

    wp_enqueue_style(
        'clo-product-descriptions',
        get_stylesheet_directory_uri() . $relative_path,
        array(),
        (string) filemtime( $file_path )
    );
}
add_action( 'wp_enqueue_scripts', 'clo_enqueue_product_description_styles', 30 );

// ── Barre de recherche parfums sur les pages catégorie ───────────────────────

add_action( 'woocommerce_before_shop_loop', 'manzili_parfum_search_bar', 5 );
function manzili_parfum_search_bar(): void {
    if ( ! is_shop() && ! is_product_category() && ! is_product_tag() ) {
        return;
    }
    ?>
    <form class="mzl-cat-search-wrap" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
        <input type="hidden" name="post_type" value="product">
        <div class="mzl-cat-search-inner">
            <svg class="mzl-cat-search-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="search" name="s" class="mzl-cat-search" placeholder="Rechercher un parfum…" autocomplete="off" spellcheck="false" value="<?php echo esc_attr( get_search_query() ); ?>">
        </div>
    </form>
    <style>
        .mzl-cat-search-wrap {
            margin: 0 0 40px;
            text-align: center;
        }
        .mzl-cat-search-inner {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            border-bottom: 1.5px solid #c9a84c;
            padding: 10px 4px;
            width: 100%;
            max-width: 500px;
        }
        .mzl-cat-search-icon { flex-shrink: 0; opacity: .85; }
        input.mzl-cat-search {
            flex: 1;
            border: none !important;
            border-radius: 0 !important;
            outline: none !important;
            box-shadow: none !important;
            background: transparent !important;
            padding: 0 !important;
            margin: 0 !important;
            font-size: 13px !important;
            font-weight: 400 !important;
            letter-spacing: 1.5px !important;
            text-transform: uppercase !important;
            color: #111 !important;
        }
        input.mzl-cat-search::placeholder {
            color: #aaa !important;
            text-transform: none !important;
            letter-spacing: 0.5px !important;
            font-weight: 300 !important;
            font-style: italic !important;
        }
        .mzl-cat-search-inner:focus-within { border-bottom-color: #b8901e; }
    </style>
    <?php
}

// ── Quiz parfum Collection L'Original ────────────────────────────────────────
$clo_quiz_file = get_stylesheet_directory() . '/clo-quiz-parfum.php';
if ( is_readable( $clo_quiz_file ) ) {
    require_once $clo_quiz_file;
}

// ── CLO Template System ───────────────────────────────────────────────────────
require_once get_stylesheet_directory() . '/includes/clo-meta-box.php';
require_once get_stylesheet_directory() . '/includes/clo-template.php';
require_once get_stylesheet_directory() . '/includes/clo-site-popup.php';

add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
	if ( isset( $tabs['description'] ) ) {
		$tabs['description']['callback'] = 'clo_product_description_tab_callback';
	}
	return $tabs;
}, 98 );

function clo_product_description_tab_callback(): void {
	global $product;
	if ( ! $product ) {
		return;
	}
	if ( get_post_meta( $product->get_id(), '_clo_enabled', true ) ) {
		echo clo_render_product_description( $product->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} else {
		wc_get_template( 'single-product/tabs/description.php' );
	}
}


// ── Bandeau de réassurance sous le bouton ATC ─────────────────────────────────

add_action( 'woocommerce_after_add_to_cart_form', 'clo_reassurance_badges', 20 );
function clo_reassurance_badges(): void {
    if ( ! is_product() ) return;
    ?>
    <div class="clo-reassurance">
        <div class="clo-reassurance__item">
            <span class="clo-reassurance__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </span>
            <span class="clo-reassurance__label">Paiement sécurisé</span>
            <span class="clo-reassurance__sub">CB, PayPal, virement</span>
        </div>
        <div class="clo-reassurance__item">
            <span class="clo-reassurance__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 5v3h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            </span>
            <span class="clo-reassurance__label">Expédition 24/48h</span>
            <span class="clo-reassurance__sub">Colissimo &amp; Mondial Relay</span>
        </div>
        <div class="clo-reassurance__item">
            <span class="clo-reassurance__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            </span>
            <span class="clo-reassurance__label">Fragrances premium</span>
            <span class="clo-reassurance__sub">Inspirées des grandes maisons</span>
        </div>
        <div class="clo-reassurance__item">
            <span class="clo-reassurance__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            </span>
            <span class="clo-reassurance__label">Offres exclusives</span>
            <span class="clo-reassurance__sub">Jusqu'à −40&nbsp;% en bundle</span>
        </div>
    </div>
    <style>
    .clo-reassurance{display:grid;grid-template-columns:1fr 1fr;gap:1px;margin-top:14px;background:#e8e0d0;border:1px solid #e8e0d0}
    .clo-reassurance__item{display:flex;flex-direction:column;align-items:center;text-align:center;padding:14px 10px;background:#faf7f0;gap:6px}
    .clo-reassurance__icon{width:28px;height:28px;color:#c9a04a;flex-shrink:0}
    .clo-reassurance__icon svg{width:100%;height:100%}
    .clo-reassurance__label{font-size:11px;font-weight:700;color:#111;letter-spacing:.04em;line-height:1.2}
    .clo-reassurance__sub{font-size:10px;color:#7a6a58;letter-spacing:.02em;line-height:1.3}
    @media(min-width:600px){.clo-reassurance{grid-template-columns:repeat(4,1fr)}}
    </style>
    <?php
}



// ── Bundle multi-collections — configuration centrale ────────────────────────

function clo_bundle_configs(): array {
    return [
        'collection-power' => [
            'label'    => 'Collection Power',
            'bundle_2' => 13.80,
            'bundle_3' => 17.90,
        ],
        'parfums-50-ml-collection-privee-intense' => [
            'label'    => 'Collection Intense',
            'bundle_2' => 19.90,
            'bundle_3' => 25.90,
        ],
        'parfums-50-ml-collection-privee-loriginal' => [
            'label'    => 'Collection Original',
            'bundle_2' => 22.90,
            'bundle_3' => 29.90,
        ],
    ];
}

function clo_product_bundle_config( int $pid ): array|false {
    foreach ( clo_bundle_configs() as $slug => $cfg ) {
        if ( has_term( $slug, 'product_cat', $pid ) ) {
            return array_merge( $cfg, [ 'slug' => $slug ] );
        }
    }
    return false;
}

// ── AJAX : ajouter bundle au panier ──────────────────────────────────────────

add_action( 'wp_ajax_clo_bundle_add_to_cart',        'clo_bundle_add_to_cart_handler' );
add_action( 'wp_ajax_nopriv_clo_bundle_add_to_cart', 'clo_bundle_add_to_cart_handler' );
function clo_bundle_add_to_cart_handler(): void {
    check_ajax_referer( 'clo_bundle_nonce', 'nonce' );
    $ids = isset( $_POST['ids'] ) ? array_map( 'absint', (array) $_POST['ids'] ) : [];
    $count = count( $ids );
    if ( $count < 1 || $count > 3 ) {
        wp_send_json_error( [ 'message' => 'Sélection invalide.' ] );
    }
    $collection = null;
    foreach ( $ids as $id ) {
        $cfg = clo_product_bundle_config( $id );
        if ( ! $cfg ) {
            wp_send_json_error( [ 'message' => 'Produit non autorisé.' ] );
        }
        if ( $collection && $collection !== $cfg['slug'] ) {
            wp_send_json_error( [ 'message' => 'Mélange de collections non autorisé.' ] );
        }
        $collection = $cfg['slug'];
    }
    foreach ( $ids as $id ) {
        if ( ! WC()->cart->add_to_cart( $id, 1 ) ) {
            wp_send_json_error( [ 'message' => 'Impossible d\'ajouter ce produit au panier.' ] );
        }
    }
    wp_send_json_success( [ 'redirect' => wc_get_cart_url() ] );
}

// ── Widget bundle ─────────────────────────────────────────────────────────────

add_action( 'woocommerce_after_single_product_summary', 'clo_bundle_ui', 5 );
function clo_bundle_ui(): void {
    if ( ! is_product() ) return;
    global $product;
    if ( ! $product ) return;
    if ( get_post_meta( $product->get_id(), '_pack_parfums', true ) ) return;

    $cfg = clo_product_bundle_config( $product->get_id() );
    if ( ! $cfg ) return;

    $all_products = wc_get_products( [
        'category' => [ $cfg['slug'] ],
        'status'   => 'publish',
        'limit'    => -1,
        'orderby'  => 'title',
        'order'    => 'ASC',
    ] );

    $items = [];
    foreach ( $all_products as $p ) {
        if ( get_post_meta( $p->get_id(), '_pack_parfums', true ) ) continue;
        $img_id  = $p->get_image_id();
        $img_url = '';
        if ( $img_id ) {
            $img_url = wp_get_attachment_image_url( $img_id, 'medium' )
                    ?: wp_get_attachment_url( $img_id );
        }
        if ( ! $img_url ) { $img_url = wc_placeholder_img_src(); }
        $raw   = $p->get_name();
        $short = preg_replace( '/\s*[-–]\s*(eau de parfum|collection (power|intense|original|privee|l.original)|50\s*ml).*/i', '', $raw );
        $items[] = [
            'id'    => $p->get_id(),
            'name'  => $short ?: $raw,
            'img'   => $img_url ?: '',
            'price' => (float) $p->get_price(),
        ];
    }
    if ( empty( $items ) ) return;

    $current_id = $product->get_id();
    $nonce      = wp_create_nonce( 'clo_bundle_nonce' );
    $ajax_url   = admin_url( 'admin-ajax.php' );
    $b2         = $cfg['bundle_2'];
    $b3         = $cfg['bundle_3'];
    $b2_fmt     = number_format( $b2, 2, ',', '' );
    $b3_fmt     = number_format( $b3, 2, ',', '' );
    ?>
    <div class="clo-bndl" id="cloBndlWrap">

        <div class="clo-bndl__head">
            <div class="clo-bndl__head-left">
                <span class="clo-bndl__eyebrow"><?php echo esc_html( $cfg['label'] ); ?> · 50 ml</span>
                <span class="clo-bndl__title">Économisez en composant votre collection</span>
                <span class="clo-bndl__subtitle">Choisissez 2 ou 3 parfums et bénéficiez de remises exclusives — livrés ensemble, dans les mêmes délais.</span>
            </div>
            <div class="clo-bndl__head-badges" aria-hidden="true">
                <span class="clo-bndl__head-badge">2 parfums = <?php echo esc_html( $b2_fmt ); ?>&nbsp;€</span>
                <span class="clo-bndl__head-badge clo-bndl__head-badge--gold">3 parfums = <?php echo esc_html( $b3_fmt ); ?>&nbsp;€</span>
            </div>
        </div>

        <div class="clo-bndl__tiers">
            <label class="clo-bndl__tier-lbl">
                <input type="radio" name="clo_bndl_tier" value="1" checked class="clo-bndl__tier-radio">
                <span class="clo-bndl__tier-box">
                    <span class="clo-bndl__tier-qty">Acheter 1</span>
                    <span class="clo-bndl__tier-price" data-tier="1"></span>
                </span>
            </label>
            <label class="clo-bndl__tier-lbl">
                <input type="radio" name="clo_bndl_tier" value="2" class="clo-bndl__tier-radio">
                <span class="clo-bndl__tier-box">
                    <span class="clo-bndl__tier-qty">Achetez-en 2</span>
                    <span class="clo-bndl__tier-price" data-tier="2"></span>
                    <span class="clo-bndl__tier-save" id="cloBndlSave2"></span>
                </span>
            </label>
            <label class="clo-bndl__tier-lbl">
                <input type="radio" name="clo_bndl_tier" value="3" class="clo-bndl__tier-radio">
                <span class="clo-bndl__tier-box">
                    <span class="clo-bndl__tier-qty">Achetez-en 3</span>
                    <span class="clo-bndl__tier-price" data-tier="3"></span>
                    <span class="clo-bndl__tier-save" id="cloBndlSave3"></span>
                </span>
            </label>
        </div>

        <div class="clo-bndl__slots" id="cloBndlSlots" style="display:none">
            <?php for ( $s = 0; $s < 3; $s++ ) : ?>
            <div class="clo-bndl__slot" id="cloBndlSlot<?php echo $s; ?>" data-slot="<?php echo $s; ?>" style="display:none">
                <span class="clo-bndl__slot-num"><?php echo $s + 1; ?></span>
                <div class="clo-bndl__slot-pick" id="cloBndlPick<?php echo $s; ?>" role="button" tabindex="0" aria-haspopup="listbox" aria-expanded="false">
                    <img class="clo-bndl__slot-img" src="" alt="" id="cloBndlImg<?php echo $s; ?>">
                    <span class="clo-bndl__slot-name" id="cloBndlName<?php echo $s; ?>">Choisir un parfum</span>
                    <svg class="clo-bndl__slot-arrow" viewBox="0 0 10 6" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M1 1l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <div class="clo-bndl__panel" id="cloBndlPanel<?php echo $s; ?>" style="display:none" role="listbox">
                    <div class="clo-bndl__search">
                        <input type="search" placeholder="Rechercher un parfum..." class="clo-bndl__search-input" id="cloBndlSearch<?php echo $s; ?>" aria-label="Rechercher">
                    </div>
                    <ul class="clo-bndl__list" id="cloBndlList<?php echo $s; ?>"></ul>
                </div>
            </div>
            <?php endfor; ?>
        </div>

        <div class="clo-bndl__footer" id="cloBndlFooter">
            <span class="clo-bndl__total" id="cloBndlTotal"></span>
            <button type="button" class="clo-bndl__cta" id="cloBndlCta" disabled>Ajouter au panier</button>
        </div>
        <p class="clo-bndl__err" id="cloBndlErr"></p>

    </div>
    <style>
    .clo-bndl{margin:32px 0 0;background:#111;color:#e8e0d0;font-size:13px}
    .clo-bndl *{box-sizing:border-box}
    /* Header */
    .clo-bndl__head{padding:22px 24px 20px;border-bottom:1px solid #252525;display:flex;align-items:flex-start;justify-content:space-between;gap:20px;flex-wrap:wrap}
    .clo-bndl__head-left{flex:1;min-width:0}
    .clo-bndl__head-badges{display:flex;flex-direction:column;gap:6px;flex-shrink:0;align-items:flex-end}
    .clo-bndl__head-badge{padding:5px 11px;border:1px solid #333;background:#1a1a1a;color:#888;font-size:10px;font-weight:700;letter-spacing:.06em;white-space:nowrap}
    .clo-bndl__head-badge--gold{background:#c9a04a;border-color:#c9a04a;color:#111}
    .clo-bndl__eyebrow{display:block;color:#c9a04a;font-size:10px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;margin-bottom:6px}
    .clo-bndl__title{display:block;font-family:Georgia,serif;font-size:20px;color:#fff;font-weight:400;letter-spacing:.01em;margin-bottom:6px;line-height:1.3}
    .clo-bndl__subtitle{display:block;font-size:12px;color:#8a7a68;line-height:1.6;max-width:520px}
    /* Tiers */
    .clo-bndl__tiers{display:flex;border-bottom:1px solid #252525}
    .clo-bndl__tier-radio{position:absolute;opacity:0;width:0;height:0;pointer-events:none}
    .clo-bndl__tier-lbl{flex:1;display:block;cursor:pointer}
    .clo-bndl__tier-lbl:not(:last-child) .clo-bndl__tier-box{border-right:1px solid #252525}
    .clo-bndl__tier-box{display:flex;flex-direction:column;align-items:center;padding:16px 10px 14px;text-align:center;background:#111;border-top:2px solid transparent;transition:background .12s,border-color .12s}
    .clo-bndl__tier-radio:checked+.clo-bndl__tier-box{background:#1c1508;border-top-color:#c9a04a}
    .clo-bndl__tier-qty{font-size:13px;font-weight:700;color:#ccc;letter-spacing:.02em}
    .clo-bndl__tier-radio:checked+.clo-bndl__tier-box .clo-bndl__tier-qty{color:#fff}
    .clo-bndl__tier-price{font-size:15px;font-weight:700;color:#e8e0d0;margin-top:5px;min-height:18px}
    .clo-bndl__tier-save{font-size:10px;font-weight:800;color:#c9a04a;letter-spacing:.05em;margin-top:4px;text-transform:uppercase}
    /* Slots */
    .clo-bndl__slots{padding:12px 16px;border-bottom:1px solid #252525;display:flex;flex-direction:column;gap:8px}
    .clo-bndl__slot{display:flex;align-items:center;gap:10px;position:relative}
    .clo-bndl__slot-num{width:22px;height:22px;border-radius:50%;background:#c9a04a;color:#111;font-size:10px;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0;line-height:1}
    .clo-bndl__slot-pick{flex:1;display:flex;align-items:center;gap:9px;padding:9px 11px;border:1px solid #333;background:#1a1a1a;cursor:pointer;transition:border-color .12s;min-width:0}
    .clo-bndl__slot-pick:hover,.clo-bndl__slot-pick.is-open{border-color:#c9a04a;background:#1c1508}
    .clo-bndl__slot-pick:focus-visible{outline:2px solid #c9a04a;outline-offset:1px}
    .clo-bndl__slot-img{width:38px;height:38px;object-fit:contain;flex-shrink:0;display:block;background:#222}
    .clo-bndl__slot-name{flex:1;font-size:12px;color:#ccc;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .clo-bndl__slot-arrow{width:10px;height:6px;color:#c9a04a;flex-shrink:0;transition:transform .15s}
    .clo-bndl__slot-pick.is-open .clo-bndl__slot-arrow{transform:rotate(180deg)}
    /* Dropdown panel */
    .clo-bndl__panel{position:absolute;left:32px;right:0;top:100%;margin-top:1px;z-index:200;background:#fff;border:1px solid #c9a04a;box-shadow:0 8px 24px rgba(0,0,0,.35)}
    .clo-bndl__search{padding:7px 8px;border-bottom:1px solid #eee}
    .clo-bndl__search-input{width:100%;padding:5px 9px;border:1px solid #ddd;font-size:12px;outline:none;background:#fff;color:#111}
    .clo-bndl__search-input:focus{border-color:#c9a04a}
    .clo-bndl__list{list-style:none;margin:0;padding:0;max-height:220px;overflow-y:auto}
    .clo-bndl__list::-webkit-scrollbar{width:4px}
    .clo-bndl__list::-webkit-scrollbar-thumb{background:#c9a04a;border-radius:2px}
    .clo-bndl__list-item{display:flex;align-items:center;gap:9px;padding:7px 10px;cursor:pointer;border-bottom:1px solid #f5f0ea;transition:background .1s}
    .clo-bndl__list-item:hover{background:#faf7f0}
    .clo-bndl__list-item:last-child{border-bottom:none}
    .clo-bndl__list-img{width:36px;height:36px;object-fit:contain;flex-shrink:0}
    .clo-bndl__list-name{flex:1;font-size:11px;color:#222;line-height:1.3}
    .clo-bndl__list-btn{padding:4px 10px;background:#c9a04a;color:#111;border:none;font-size:10px;font-weight:700;letter-spacing:.05em;cursor:pointer;white-space:nowrap;flex-shrink:0}
    .clo-bndl__list-btn:hover{background:#dfbd73}
    /* Footer */
    .clo-bndl__footer{display:flex;align-items:center;justify-content:flex-end;gap:14px;padding:14px 16px;flex-wrap:wrap}
    .clo-bndl__total{font-size:15px;font-weight:700;color:#fff;font-family:Georgia,serif}
    .clo-bndl__cta{padding:13px 26px;background:#c9a04a;color:#111;border:none;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;cursor:pointer;transition:background .15s}
    .clo-bndl__cta:disabled{background:#2a2a2a;color:#555;cursor:not-allowed}
    .clo-bndl__cta:not(:disabled):hover{background:#dfbd73}
    .clo-bndl__err{margin:0;padding:0 16px 10px;color:#e07070;font-size:11px;min-height:0}
    @media(max-width:420px){.clo-bndl__tier-qty{font-size:10px}.clo-bndl__tier-save{font-size:8px}}
    </style>
    <script>
    (function(){
        var ITEMS    = <?php echo wp_json_encode( $items ); ?>;
        var CUR_ID   = <?php echo (int) $current_id; ?>;
        var AJAX_URL = <?php echo wp_json_encode( $ajax_url ); ?>;
        var NONCE    = <?php echo wp_json_encode( $nonce ); ?>;
        var BUNDLE   = [0, 0, <?php echo $b2; ?>, <?php echo $b3; ?>];

        var wrap    = document.getElementById('cloBndlWrap');
        if (!wrap) return;
        var slotsEl = document.getElementById('cloBndlSlots');
        var totalEl = document.getElementById('cloBndlTotal');
        var cta     = document.getElementById('cloBndlCta');
        var errEl   = document.getElementById('cloBndlErr');
        var tier    = 1;
        var chosen  = [null, null, null];

        var byId = {};
        ITEMS.forEach(function(it){ byId[it.id] = it; });

        function fmt(n){ return n.toFixed(2).replace('.',',')+' €'; }

        function updateTierPrices(){
            var ref = byId[CUR_ID] || ITEMS[0];
            var refPrice = ref ? ref.price : 0;
            wrap.querySelectorAll('.clo-bndl__tier-price').forEach(function(el){
                var t = parseInt(el.getAttribute('data-tier'),10);
                if (t===1) el.textContent = ref ? fmt(ref.price) : '';
                else el.textContent = fmt(BUNDLE[t]/t)+' / u';
            });
            var s2 = document.getElementById('cloBndlSave2');
            var s3 = document.getElementById('cloBndlSave3');
            if (s2 && refPrice > 0) s2.textContent = 'économisez '+fmt(refPrice*2 - BUNDLE[2]);
            if (s3 && refPrice > 0) s3.textContent = 'économisez '+fmt(refPrice*3 - BUNDLE[3]);
        }

        function updateTotal(){
            var filled = countChosen();
            if (filled !== tier){ totalEl.textContent = ''; return; }
            var total;
            if (tier === 1){
                var it1 = byId[chosen[0]];
                total = it1 ? it1.price : 0;
            } else {
                total = BUNDLE[tier];
            }
            totalEl.textContent = total > 0 ? 'Total : '+fmt(total) : '';
        }

        function countChosen(){ var c=0; for(var i=0;i<tier;i++) if(chosen[i]) c++; return c; }

        function refreshCta(){
            var n = countChosen(), ok = (n === tier);
            cta.disabled = !ok;
            if (!ok) cta.textContent = 'Choisissez vos parfums';
            else if (tier===1) cta.textContent = 'Ajouter au panier';
            else cta.textContent = 'Ajouter '+tier+' parfums au panier';
        }

        function closeAllPanels(){
            for (var i=0;i<3;i++){
                var p=document.getElementById('cloBndlPanel'+i);
                var pi=document.getElementById('cloBndlPick'+i);
                if (p) p.style.display='none';
                if (pi){ pi.classList.remove('is-open'); pi.setAttribute('aria-expanded','false'); }
            }
        }

        function renderList(slotIdx, query){
            var ul = document.getElementById('cloBndlList'+slotIdx);
            if (!ul) return;
            var q = query.toLowerCase().trim();
            ul.innerHTML = '';
            ITEMS.forEach(function(it){
                if (q && it.name.toLowerCase().indexOf(q) < 0) return;
                var li = document.createElement('li');
                li.className = 'clo-bndl__list-item';
                li.setAttribute('role','option');
                var img = document.createElement('img');
                img.className = 'clo-bndl__list-img';
                img.src = it.img; img.alt = ''; img.loading = 'lazy';
                var nameEl = document.createElement('span');
                nameEl.className = 'clo-bndl__list-name';
                nameEl.textContent = it.name;
                var btn = document.createElement('button');
                btn.type = 'button'; btn.className = 'clo-bndl__list-btn';
                btn.textContent = (chosen[slotIdx]===it.id) ? 'Selectionne' : 'Choisir';
                if (chosen[slotIdx]===it.id) btn.disabled = true;
                btn.addEventListener('click', function(e){
                    e.stopPropagation();
                    selectItem(slotIdx, it.id);
                });
                li.appendChild(img); li.appendChild(nameEl); li.appendChild(btn);
                ul.appendChild(li);
            });
        }

        function selectItem(slotIdx, id){
            chosen[slotIdx] = id;
            var it = byId[id];
            var imgEl  = document.getElementById('cloBndlImg'+slotIdx);
            var nameEl = document.getElementById('cloBndlName'+slotIdx);
            if (imgEl)  imgEl.src = it.img;
            if (nameEl) nameEl.textContent = it.name;
            closeAllPanels();
            updateTotal(); refreshCta();
            errEl.textContent = '';
        }

        function openPanel(slotIdx){
            var panel = document.getElementById('cloBndlPanel'+slotIdx);
            var pick  = document.getElementById('cloBndlPick'+slotIdx);
            if (!panel) return;
            var isOpen = panel.style.display !== 'none';
            closeAllPanels();
            if (isOpen) return;
            panel.style.display = 'block';
            pick.classList.add('is-open');
            pick.setAttribute('aria-expanded','true');
            var searchEl = document.getElementById('cloBndlSearch'+slotIdx);
            if (searchEl){ searchEl.value=''; renderList(slotIdx,''); searchEl.focus(); }
        }

        function fillSlotDOM(slotIdx, id){
            var it = byId[id];
            if (!it) return;
            var imgEl  = document.getElementById('cloBndlImg'+slotIdx);
            var nameEl = document.getElementById('cloBndlName'+slotIdx);
            if (imgEl)  imgEl.src = it.img;
            if (nameEl) nameEl.textContent = it.name;
        }

        function setTier(t){
            tier = t;
            if (t === 1){
                slotsEl.style.display = 'none';
                chosen[0] = CUR_ID; chosen[1] = null; chosen[2] = null;
            } else {
                slotsEl.style.display = 'flex';
                for (var i=0;i<3;i++){
                    var sl = document.getElementById('cloBndlSlot'+i);
                    if (sl) sl.style.display = (i < t) ? 'flex' : 'none';
                }
                for (var i=0;i<t;i++){
                    if (!chosen[i]) chosen[i] = CUR_ID;
                    fillSlotDOM(i, chosen[i]);
                }
                for (var i=t;i<3;i++){
                    chosen[i] = null;
                    var imgEl3  = document.getElementById('cloBndlImg'+i);
                    var nameEl3 = document.getElementById('cloBndlName'+i);
                    if (imgEl3)  imgEl3.src = '';
                    if (nameEl3) nameEl3.textContent = 'Choisir un parfum';
                }
            }
            updateTotal(); refreshCta();
        }

        wrap.querySelectorAll('.clo-bndl__tier-radio').forEach(function(r){
            r.addEventListener('change', function(){
                if (r.checked) setTier(parseInt(r.value, 10));
            });
        });

        for (var i=0;i<3;i++){
            (function(si){
                var pick   = document.getElementById('cloBndlPick'+si);
                var search = document.getElementById('cloBndlSearch'+si);
                if (pick){
                    pick.addEventListener('click', function(){ openPanel(si); });
                    pick.addEventListener('keydown', function(e){
                        if (e.key==='Enter'||e.key===' '){ e.preventDefault(); openPanel(si); }
                    });
                }
                if (search) search.addEventListener('input', function(){ renderList(si, this.value); });
            })(i);
        }

        document.addEventListener('click', function(e){ if (!wrap.contains(e.target)) closeAllPanels(); });
        document.addEventListener('keydown', function(e){ if (e.key==='Escape') closeAllPanels(); });

        cta.addEventListener('click', function(){
            var ids = [];
            for (var i=0;i<tier;i++){ if (chosen[i]) ids.push(chosen[i]); }
            if (ids.length !== tier) return;
            cta.disabled = true; cta.textContent = 'Ajout en cours...'; errEl.textContent = '';
            var body = new URLSearchParams({ action:'clo_bundle_add_to_cart', nonce:NONCE });
            ids.forEach(function(id){ body.append('ids[]', id); });
            fetch(AJAX_URL, { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:body.toString() })
            .then(function(r){ return r.json(); })
            .then(function(d){
                if (d.success){ window.location.href = d.data.redirect; }
                else { errEl.textContent = (d.data && d.data.message) || 'Une erreur est survenue.'; cta.disabled=false; refreshCta(); }
            })
            .catch(function(){ errEl.textContent='Erreur reseau, veuillez reessayer.'; cta.disabled=false; refreshCta(); });
        });

        updateTierPrices();
        setTier(1);
    }());
    </script>
    <?php
}


// ── Teaser bundle sous le bouton ATC ─────────────────────────────────────────

add_action( 'woocommerce_after_add_to_cart_form', 'clo_bundle_teaser', 15 );
function clo_bundle_teaser(): void {
    if ( ! is_product() ) return;
    global $product;
    if ( ! $product ) return;
    if ( get_post_meta( $product->get_id(), '_pack_parfums', true ) ) return;

    $cfg = clo_product_bundle_config( $product->get_id() );
    if ( ! $cfg ) return;

    $b2_fmt = number_format( $cfg['bundle_2'], 2, ',', '' );
    $b3_fmt = number_format( $cfg['bundle_3'], 2, ',', '' );
    ?>
    <a href="#cloBndlWrap" class="clo-teaser" id="cloBndlTeaser">
        <span class="clo-teaser__icon" aria-hidden="true">✦</span>
        <span class="clo-teaser__text">
            <strong>Offre multi-parfums</strong>
            <span class="clo-teaser__prices">2 = <?php echo esc_html( $b2_fmt ); ?>&nbsp;€&nbsp;&nbsp;·&nbsp;&nbsp;3 = <?php echo esc_html( $b3_fmt ); ?>&nbsp;€</span>
        </span>
        <span class="clo-teaser__cta">Composer mon offre ↓</span>
    </a>
    <style>
    .clo-teaser{display:flex;align-items:center;gap:12px;margin-top:12px;padding:13px 16px;background:#111;text-decoration:none;transition:background .15s;cursor:pointer}
    .clo-teaser:hover{background:#1c1c1c}
    .clo-teaser__icon{color:#c9a04a;font-size:16px;flex-shrink:0;line-height:1}
    .clo-teaser__text{flex:1;min-width:0}
    .clo-teaser__text strong{display:block;font-size:10px;font-weight:800;color:#c9a04a;letter-spacing:.12em;text-transform:uppercase;line-height:1;margin-bottom:3px}
    .clo-teaser__prices{font-size:12px;color:#e8e0d0;letter-spacing:.02em}
    .clo-teaser__cta{flex-shrink:0;padding:7px 14px;background:#c9a04a;color:#111;font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap}
    </style>
    <script>
    (function(){
        var a = document.getElementById('cloBndlTeaser');
        if (!a) return;
        a.addEventListener('click', function(e){
            e.preventDefault();
            var target = document.getElementById('cloBndlWrap');
            if (!target) return;
            target.scrollIntoView({behavior:'smooth', block:'start'});
            target.style.transition = 'box-shadow .3s';
            target.style.boxShadow = '0 0 0 2px #c9a04a';
            setTimeout(function(){ target.style.boxShadow = ''; }, 1800);
        });
    }());
    </script>
    <?php
}


// ── Remise automatique bundle dans le panier (toutes collections) ─────────────

add_action( 'woocommerce_cart_calculate_fees', 'clo_bundle_auto_discount' );
function clo_bundle_auto_discount( WC_Cart $cart ): void {
    if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;

    foreach ( clo_bundle_configs() as $slug => $cfg ) {
        $col_total = 0.0;
        $col_qty   = 0;
        foreach ( $cart->get_cart() as $item ) {
            $pid = (int) $item['product_id'];
            if ( has_term( $slug, 'product_cat', $pid ) && ! get_post_meta( $pid, '_pack_parfums', true ) ) {
                $col_total += (float) $item['line_total'];
                $col_qty   += (int)   $item['quantity'];
            }
        }
        if ( $col_qty < 2 ) continue;

        $sets_of_3    = intdiv( $col_qty, 3 );
        $remaining    = $col_qty % 3;
        $bundle_total = $sets_of_3 * $cfg['bundle_3'];
        if ( $remaining === 2 ) {
            $bundle_total += $cfg['bundle_2'];
        } elseif ( $remaining === 1 ) {
            $bundle_total += round( $col_total / $col_qty, 2 );
        }
        $discount = round( $bundle_total - $col_total, 2 );
        if ( $discount >= 0 ) continue;

        $label = 'Offre ' . $cfg['label'] . ' (' . $col_qty . ' parfum' . ( $col_qty > 1 ? 's' : '' ) . ')';
        $cart->add_fee( $label, $discount, false );
    }
}



// ── Encadré code promo sous l'image produit ───────────────────────────────────

add_action( 'woocommerce_after_add_to_cart_form', 'clo_promo_code_banner', 10 );
function clo_promo_code_banner(): void {
	if ( ! is_product() ) {
		return;
	}
	?>
	<div class="clo-promo-banner" id="cloPromoBanner">
		<span class="clo-promo-label">Code de bienvenue</span>
		<div class="clo-promo-code-row">
			<span class="clo-promo-code" id="cloPromoCode">BIENVENUE</span>
			<button class="clo-promo-copy" id="cloPromoCopy" type="button" aria-label="Copier le code promo">
				<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
				<span class="clo-promo-copy-text">Copier</span>
			</button>
		</div>
		<span class="clo-promo-desc">−5&nbsp;€ sur votre première commande</span>
	</div>
	<style>
	.clo-promo-banner{margin-top:14px;padding:14px 16px;border:1px solid #c9a04a;background:#faf7f0;text-align:center;box-sizing:border-box}
	.clo-promo-label{display:block;margin-bottom:8px;color:#7a5c1e;font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase}
	.clo-promo-code-row{display:flex;align-items:center;justify-content:center;gap:10px;margin-bottom:7px}
	.clo-promo-code{padding:5px 14px;border:1.5px dashed #c9a04a;background:#fff;color:#111;font-size:17px;font-weight:800;letter-spacing:.12em;font-family:Georgia,serif}
	.clo-promo-copy{display:inline-flex;align-items:center;gap:5px;padding:5px 11px;border:1px solid #c9a04a;background:#c9a04a;color:#17130c;font-size:11px;font-weight:700;letter-spacing:.06em;cursor:pointer;transition:background .2s,color .2s}
	.clo-promo-copy:hover{background:#dfbd73;border-color:#dfbd73}
	.clo-promo-copy.copied{background:#2d6a2d;border-color:#2d6a2d;color:#fff}
	.clo-promo-desc{display:block;color:#7a5c1e;font-size:11px;letter-spacing:.03em}
	</style>
	<script>
	(function(){
		var btn  = document.getElementById('cloPromoCopy');
		var code = document.getElementById('cloPromoCode');
		if (!btn || !code) return;
		btn.addEventListener('click', function(){
			var text = code.textContent.trim();
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text).then(function(){ showCopied(); }).catch(function(){ fallback(text); });
			} else {
				fallback(text);
			}
		});
		function fallback(text){
			var ta = document.createElement('textarea');
			ta.value = text; ta.style.position='fixed'; ta.style.opacity='0';
			document.body.appendChild(ta); ta.focus(); ta.select();
			try{ document.execCommand('copy'); showCopied(); }catch(e){}
			document.body.removeChild(ta);
		}
		function showCopied(){
			var span = btn.querySelector('.clo-promo-copy-text');
			btn.classList.add('copied');
			if (span) span.textContent = 'Copié !';
			setTimeout(function(){
				btn.classList.remove('copied');
				if (span) span.textContent = 'Copier';
			}, 2200);
		}
	}());
	</script>
	<?php
}

// ─── MEGA MENU ULTRA-MODERNE ─────────────────────────────────────────────────
add_action( 'wp_head', 'clo_megamenu_ultramodern_css', 999 );
function clo_megamenu_ultramodern_css(): void {
	?>
	<style id="clo-megamenu-css">
	/* ── Backdrop dropdown ──────────────────────────────────────── */
	#main-nav .nav-dropdown,
	#mobile-menu .nav-dropdown {
		background: #0d0d0d !important;
		border: none !important;
		border-top: 2px solid #c9a04a !important;
		border-radius: 0 0 8px 8px !important;
		box-shadow: 0 28px 70px rgba(0,0,0,.75) !important;
	}

	/* ── Toutes les colonnes ────────────────────────────────────── */
	#main-nav .nav-dropdown-col {
		padding: 0 !important;
		border: none !important;
	}

	#main-nav .nav-dropdown-col + .nav-dropdown-col {
		border-left: 1px solid rgba(201,160,74,.12) !important;
	}

	/* ── Titre de colonne (lien direct enfant de col) ───────────── */
	#main-nav .nav-dropdown-col > a,
	#main-nav .nav-dropdown > ul > li > a {
		display: block !important;
		font-size: 9px !important;
		font-weight: 800 !important;
		letter-spacing: .22em !important;
		text-transform: uppercase !important;
		color: #c9a04a !important;
		padding: 20px 22px 12px !important;
		border-bottom: 1px solid rgba(201,160,74,.18) !important;
		margin-bottom: 4px !important;
		background: transparent !important;
		transition: none !important;
		line-height: 1 !important;
	}

	#main-nav .nav-dropdown-col > a:hover,
	#main-nav .nav-dropdown > ul > li > a:hover {
		color: #d4aa55 !important;
		background: transparent !important;
	}

	/* ── Listes de sous-items ───────────────────────────────────── */
	#main-nav .nav-dropdown ul,
	#main-nav .nav-dropdown-col ul {
		list-style: none !important;
		margin: 0 !important;
		padding: 8px 0 18px !important;
	}

	#main-nav .nav-dropdown ul li,
	#main-nav .nav-dropdown-col ul li {
		margin: 0 !important;
		padding: 0 !important;
	}

	/* ── Chaque lien de sous-item ───────────────────────────────── */
	#main-nav .nav-dropdown ul li a,
	#main-nav .nav-dropdown-col ul li a,
	#main-nav .nav-dropdown-col ul li > a {
		display: flex !important;
		align-items: center !important;
		padding: 10px 22px !important;
		font-size: 13px !important;
		font-weight: 400 !important;
		letter-spacing: .03em !important;
		color: #fff !important;
		text-transform: none !important;
		text-decoration: none !important;
		background: transparent !important;
		transition: color .18s ease, padding-left .18s ease !important;
		position: relative !important;
		line-height: 1.3 !important;
		opacity: 1 !important;
	}

	/* Barre gauche dorée au hover */
	#main-nav .nav-dropdown-col ul li a::before,
	#main-nav .nav-dropdown ul li a::before {
		content: '' !important;
		position: absolute !important;
		left: 0 !important;
		top: 50% !important;
		height: 50% !important;
		width: 2px !important;
		background: #c9a04a !important;
		border-radius: 2px !important;
		transform: translateY(-50%) scaleY(0) !important;
		transition: transform .18s ease !important;
	}

	#main-nav .nav-dropdown-col ul li a:hover,
	#main-nav .nav-dropdown ul li a:hover {
		color: #c9a04a !important;
		padding-left: 30px !important;
		background: rgba(201,160,74,.05) !important;
	}

	#main-nav .nav-dropdown-col ul li a:hover::before,
	#main-nav .nav-dropdown ul li a:hover::before {
		transform: translateY(-50%) scaleY(1) !important;
	}

	/* Item actif */
	#main-nav .nav-dropdown-col ul li.current-menu-item > a,
	#main-nav .nav-dropdown-col ul li.current-menu-ancestor > a {
		color: #c9a04a !important;
	}

	/* ── Responsive ─────────────────────────────────────────────── */
	@media (max-width: 849px) {
		#main-nav .nav-dropdown-col ul li a {
			padding: 12px 18px !important;
			font-size: 14px !important;
		}
	}
	/* ── Badge de collection ────────────────────────────────────── */
	#main-nav .clo-badge {
		display: inline-flex;
		margin: 14px 20px 4px;
		font-size: 8px;
		font-weight: 800;
		letter-spacing: .18em;
		text-transform: uppercase;
		color: #0d0d0d;
		background: #c9a04a;
		padding: 3px 8px;
		border-radius: 2px;
	}
	</style>
	<?php
}

// ─── CRÉATION COFFRETS + PACKS REVENDEURS COFFRETS ───────────────────────────
//
// Phase 1 : crée les 10 coffrets en BROUILLON (à compléter : prix, images, puis publier)
// Phase 2 : crée les packs revendeurs coffrets (3, 5, 10 pcs) en BROUILLON
// Script one-shot : chaque phase ne tourne qu'une seule fois.
//
// ─────────────────────────────────────────────────────────────────────────────

add_action( 'admin_init', 'clo_create_coffrets_phase1' );
function clo_create_coffrets_phase1(): void {
    if ( get_option( 'clo_coffrets_phase1_done' ) ) return;
    if ( ! current_user_can( 'manage_woocommerce' ) ) return;

    // ── Trouver la catégorie "Coffrets" ──────────────────────────────────────
    $coffrets_term = get_term_by( 'slug', 'coffrets', 'product_cat' );
    $cat_ids       = $coffrets_term ? [ $coffrets_term->term_id ] : [];

    // ── Liste des coffrets à créer ───────────────────────────────────────────
    // Descriptions : uniquement les faits visibles sur l'emballage.
    $gel   = '1 Eau de Parfum 100ml + 1 Gel Douche 250ml – Collection Privée L\'Original.';
    $brume = '1 Eau de Parfum 100ml + 1 Brume Corps & Cheveux 250ml – Collection Privée L\'Original.';

    $coffrets = [
        [ 'name' => 'Coffret Bakara + Gel Douche',              'short' => $gel   ],
        [ 'name' => 'Coffret Mula + Gel Douche',                'short' => $gel   ],
        [ 'name' => 'Coffret Princesse d\'Arabie + Gel Douche', 'short' => $gel   ],
        [ 'name' => 'Coffret Infini + Gel Douche',              'short' => $gel   ],
        [ 'name' => 'Coffret Aïsha + Gel Douche',               'short' => $gel   ],
        [ 'name' => 'Coffret Savane + Gel Douche',              'short' => $gel   ],
        [ 'name' => 'Coffret Raya + Gel Douche',                'short' => $gel   ],
        [ 'name' => 'Coffret Princesse d\'Arabie + Brume',      'short' => $brume ],
        [ 'name' => 'Coffret Aïsha + Brume',                    'short' => $brume ],
        [ 'name' => 'Coffret Cherry\'s + Brume',                'short' => $brume ],
    ];

    foreach ( $coffrets as $data ) {
        $product = new WC_Product_Simple();
        $product->set_name( $data['name'] );
        $product->set_status( 'draft' );
        $product->set_short_description( $data['short'] );
        $product->set_description( '' );
        if ( ! empty( $cat_ids ) ) {
            $product->set_category_ids( $cat_ids );
        }
        $product->save();
    }

    update_option( 'clo_coffrets_phase1_done', true );
}

add_action( 'admin_init', 'clo_create_coffrets_phase2' );
function clo_create_coffrets_phase2(): void {
    if ( get_option( 'clo_coffrets_phase2_done' ) ) return;
    if ( ! current_user_can( 'manage_woocommerce' ) ) return;

    // ── Trouver / créer la catégorie "Packs Coffrets" sous "Packs Revendeurs" ─
    $parent_term = get_term_by( 'slug', 'packs-revendeurs', 'product_cat' );
    $parent_id   = $parent_term ? $parent_term->term_id : 0;

    $packs_term = get_term_by( 'slug', 'packs-coffrets', 'product_cat' );
    if ( ! $packs_term ) {
        $inserted   = wp_insert_term( 'Packs Coffrets', 'product_cat', [
            'slug'   => 'packs-coffrets',
            'parent' => $parent_id,
        ] );
        $packs_cat_id = is_wp_error( $inserted ) ? 0 : $inserted['term_id'];
    } else {
        $packs_cat_id = $packs_term->term_id;
    }

    $cat_ids = $packs_cat_id ? [ $packs_cat_id ] : [];

    // ── Liste des coffrets disponibles dans le sélecteur ────────────────────
    $parfums_list = implode( ', ', [
        'Coffret Bakara + Gel Douche',
        'Coffret Mula + Gel Douche',
        "Coffret Princesse d'Arabie + Gel Douche",
        'Coffret Infini + Gel Douche',
        'Coffret Aïsha + Gel Douche',
        'Coffret Savane + Gel Douche',
        'Coffret Raya + Gel Douche',
        "Coffret Princesse d'Arabie + Brume",
        'Coffret Aïsha + Brume',
        "Coffret Cherry's + Brume",
    ] );

    // ── Packs à créer (tailles) ──────────────────────────────────────────────
    $packs = [
        [ 'name' => 'Pack Revendeurs Coffrets – 3 pcs',  'qty' => 3  ],
        [ 'name' => 'Pack Revendeurs Coffrets – 5 pcs',  'qty' => 5  ],
        [ 'name' => 'Pack Revendeurs Coffrets – 10 pcs', 'qty' => 10 ],
    ];

    foreach ( $packs as $data ) {
        $product = new WC_Product_Simple();
        $product->set_name( $data['name'] );
        $product->set_status( 'draft' );
        $product->set_short_description(
            'Pack revendeur de ' . $data['qty'] . ' coffrets à choisir parmi la gamme Collection Privée L\'Original.'
        );
        $product->set_description( '' );
        if ( ! empty( $cat_ids ) ) {
            $product->set_category_ids( $cat_ids );
        }
        $id = $product->save();
        // Méta du sélecteur (système existant)
        update_post_meta( $id, '_pack_quantity', $data['qty'] );
        update_post_meta( $id, '_pack_parfums',  $parfums_list );
    }

    update_option( 'clo_coffrets_phase2_done', true );
}

// ─── NOTICE ADMIN : confirmation création coffrets ────────────────────────────
add_action( 'admin_notices', 'clo_coffrets_creation_notice' );
function clo_coffrets_creation_notice(): void {
    $p1 = get_option( 'clo_coffrets_phase1_done' );
    $p2 = get_option( 'clo_coffrets_phase2_done' );
    if ( ! $p1 && ! $p2 ) return;
    if ( get_option( 'clo_coffrets_notice_dismissed' ) ) return;

    $dismiss_url = add_query_arg( 'clo_dismiss_coffrets', '1' );
    echo '<div class="notice notice-success is-dismissible"><p>';
    if ( $p1 ) echo '<strong>✅ Coffrets créés en brouillon</strong> – Allez dans Produits pour ajouter prix et images, puis publier. ';
    if ( $p2 ) echo '<strong>✅ Packs Revendeurs Coffrets créés en brouillon</strong> (3, 5, 10 pcs) dans la catégorie "Packs Coffrets". ';
    echo '<a href="' . esc_url( $dismiss_url ) . '">Masquer ce message</a>';
    echo '</p></div>';
}

add_action( 'admin_init', 'clo_coffrets_notice_dismiss' );
function clo_coffrets_notice_dismiss(): void {
    if ( isset( $_GET['clo_dismiss_coffrets'] ) ) {
        update_option( 'clo_coffrets_notice_dismissed', true );
    }
}

// ─── REMPLISSAGE CLO TEMPLATE COFFRETS ───────────────────────────────────────
//
// Script one-shot : active le template CLO sur chaque coffret,
// remplit les champs intro + faits (contenu factuel),
// et copie les sections olfactives depuis le parfum individuel existant.
//
// ─────────────────────────────────────────────────────────────────────────────

add_action( 'admin_init', 'clo_fill_coffrets_template' );
function clo_fill_coffrets_template(): void {
    if ( get_option( 'clo_coffrets_template_done' ) ) return;
    if ( ! current_user_can( 'manage_woocommerce' ) ) return;

    // ── Helper : trouver un produit parfum individuel par mot-clé ─────────────
    $find_parfum = function ( string $keyword ): int {
        $q = new WP_Query( [
            'post_type'      => 'product',
            'post_status'    => [ 'publish', 'draft' ],
            'posts_per_page' => 1,
            'orderby'        => 'relevance',
            's'              => $keyword,
            'tax_query'      => [ [
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => 'coffrets',
                'operator' => 'NOT IN',
            ] ],
        ] );
        return ( $q->have_posts() ) ? (int) $q->posts[0]->ID : 0;
    };

    // ── Helper : lire un meta du parfum source ────────────────────────────────
    $gm = fn( int $id, string $key ): string => (string) get_post_meta( $id, $key, true );

    // ── Champs à copier tels quels depuis le parfum individuel ────────────────
    $fields_to_copy = [
        '_clo_notes_kicker', '_clo_notes_h2', '_clo_notes_intro',
        '_clo_note_1_index', '_clo_note_1_h3', '_clo_note_1_text',
        '_clo_note_2_index', '_clo_note_2_h3', '_clo_note_2_text',
        '_clo_note_3_index', '_clo_note_3_h3', '_clo_note_3_text',
        '_clo_apply_kicker', '_clo_apply_h2', '_clo_apply_intro',
        '_clo_step_1_strong', '_clo_step_1_span', '_clo_step_2_strong', '_clo_step_2_span',
        '_clo_step_3_strong', '_clo_step_3_span', '_clo_step_4_strong', '_clo_step_4_span',
        '_clo_step_5_strong', '_clo_step_5_span',
        '_clo_tip_label', '_clo_tip_text',
        '_clo_night_kicker', '_clo_night_h2', '_clo_night_p',
        '_clo_season_1_label', '_clo_season_1_text', '_clo_season_2_label', '_clo_season_2_text',
        '_clo_season_3_label', '_clo_season_3_text', '_clo_season_4_label', '_clo_season_4_text',
        '_clo_guide_kicker', '_clo_guide_h2', '_clo_guide_intro',
        '_clo_guide_1_icon', '_clo_guide_1_h3', '_clo_guide_1_text',
        '_clo_guide_2_icon', '_clo_guide_2_h3', '_clo_guide_2_text',
        '_clo_guide_3_icon', '_clo_guide_3_h3', '_clo_guide_3_text',
        '_clo_guide_4_icon', '_clo_guide_4_h3', '_clo_guide_4_text',
        '_clo_forwho_kicker', '_clo_forwho_h2', '_clo_forwho_p',
        '_clo_check_1', '_clo_check_2', '_clo_check_3',
        '_clo_check_4', '_clo_check_5', '_clo_check_6',
        '_clo_honest_label', '_clo_honest_text',
        '_clo_faq_kicker', '_clo_faq_h2', '_clo_faq_intro',
        '_clo_faq_1_q', '_clo_faq_1_a', '_clo_faq_2_q', '_clo_faq_2_a',
        '_clo_faq_3_q', '_clo_faq_3_a', '_clo_faq_4_q', '_clo_faq_4_a',
        '_clo_faq_5_q', '_clo_faq_5_a', '_clo_faq_6_q', '_clo_faq_6_a',
        '_clo_faq_7_q', '_clo_faq_7_a', '_clo_faq_8_q', '_clo_faq_8_a',
        '_clo_disc_h2', '_clo_disc_p',
        '_clo_link_1_text', '_clo_link_1_href', '_clo_link_2_text', '_clo_link_2_href',
        '_clo_disclaimer',
    ];

    // ── Définition des 10 coffrets ────────────────────────────────────────────
    // keyword = mot-clé pour trouver le parfum source ; type = gel_douche | brume
    $coffrets = [
        [ 'name' => 'Coffret Bakara + Gel Douche',              'keyword' => 'Bakara',            'type' => 'gel' ],
        [ 'name' => 'Coffret Mula + Gel Douche',                'keyword' => 'Mula',              'type' => 'gel' ],
        [ 'name' => "Coffret Princesse d'Arabie + Gel Douche",  'keyword' => "Princesse d'Arabie",'type' => 'gel' ],
        [ 'name' => 'Coffret Infini + Gel Douche',              'keyword' => 'Infini',            'type' => 'gel' ],
        [ 'name' => 'Coffret Aïsha + Gel Douche',               'keyword' => 'Aïsha',             'type' => 'gel' ],
        [ 'name' => 'Coffret Savane + Gel Douche',              'keyword' => 'Savane',            'type' => 'gel' ],
        [ 'name' => 'Coffret Raya + Gel Douche',                'keyword' => 'Raya',              'type' => 'gel' ],
        [ 'name' => "Coffret Princesse d'Arabie + Brume",       'keyword' => "Princesse d'Arabie",'type' => 'brume' ],
        [ 'name' => 'Coffret Aïsha + Brume',                    'keyword' => 'Aïsha',             'type' => 'brume' ],
        [ 'name' => "Coffret Cherry's + Brume",                 'keyword' => "Cherry",            'type' => 'brume' ],
    ];

    foreach ( $coffrets as $data ) {
        // Trouver le produit coffret créé en brouillon
        $coffret_q = new WP_Query( [
            'post_type'      => 'product',
            'post_status'    => [ 'publish', 'draft' ],
            'posts_per_page' => 1,
            'title'          => $data['name'],
        ] );
        if ( ! $coffret_q->have_posts() ) continue;
        $coffret_id = (int) $coffret_q->posts[0]->ID;

        // Contenu factuel selon type
        $contenu   = $data['type'] === 'gel'
            ? '1 Eau de Parfum 100ml + 1 Gel Douche 250ml'
            : '1 Eau de Parfum 100ml + 1 Brume Corps & Cheveux 250ml';
        $h2_coffret = $data['type'] === 'gel'
            ? 'Coffret Cadeau Parfum + Gel Douche'
            : 'Coffret Cadeau Parfum + Brume Corps & Cheveux';
        $lead = $data['type'] === 'gel'
            ? "Un duo exclusif pour prolonger votre fragrance du matin au soir : l'Eau de Parfum Collection Privée L'Original accompagnée de son gel douche assorti."
            : "Un duo exclusif pour envelopper votre peau de votre fragrance préférée : l'Eau de Parfum Collection Privée L'Original accompagnée de sa brume corps & cheveux assortie.";
        $meta_desc = $data['name'] . ' – ' . $contenu . '. Collection Privée L\'Original, Paris.';

        // ── Remplir les champs intro (factuel) ───────────────────────────────
        update_post_meta( $coffret_id, '_clo_enabled',    '1' );
        update_post_meta( $coffret_id, '_clo_kicker',     "Collection Privée L'Original" );
        update_post_meta( $coffret_id, '_clo_intro_h2',   $h2_coffret );
        update_post_meta( $coffret_id, '_clo_lead',       $lead );
        update_post_meta( $coffret_id, '_clo_intro_p2',   '' );
        // Caractéristiques
        update_post_meta( $coffret_id, '_clo_fact_1_label', 'Contenu' );
        update_post_meta( $coffret_id, '_clo_fact_1_value', $contenu );
        update_post_meta( $coffret_id, '_clo_fact_2_label', 'Format' );
        update_post_meta( $coffret_id, '_clo_fact_2_value', 'Coffret cadeau' );
        update_post_meta( $coffret_id, '_clo_fact_3_label', 'Marque' );
        update_post_meta( $coffret_id, '_clo_fact_3_value', "Collection Privée L'Original" );
        update_post_meta( $coffret_id, '_clo_fact_4_label', 'Origine' );
        update_post_meta( $coffret_id, '_clo_fact_4_value', 'Paris' );

        // ── RankMath SEO ─────────────────────────────────────────────────────
        update_post_meta( $coffret_id, 'rank_math_description', $meta_desc );

        // ── Copier les sections olfactives depuis le parfum source ────────────
        $parfum_id = $find_parfum( $data['keyword'] );
        if ( $parfum_id ) {
            foreach ( $fields_to_copy as $field ) {
                $val = $gm( $parfum_id, $field );
                if ( $val !== '' ) {
                    update_post_meta( $coffret_id, $field, $val );
                }
            }
        }
    }

    update_option( 'clo_coffrets_template_done', true );
}

// ─── BADGES MEGA MENU (injection JS) ─────────────────────────────────────────
add_action( 'wp_footer', 'clo_megamenu_badges_js', 20 );
function clo_megamenu_badges_js(): void {
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var badges = { 'original': 'Original', 'intense': 'Intense', 'power': 'Power' };
        document.querySelectorAll('#main-nav .nav-dropdown-col').forEach(function (col) {
            if (col.querySelector('.clo-badge')) return;
            var link = col.querySelector('a');
            if (!link) return;
            var key = link.textContent.trim().toLowerCase();
            Object.keys(badges).forEach(function (k) {
                if (key.indexOf(k) === -1) return;
                var badge = document.createElement('span');
                badge.className = 'clo-badge';
                badge.textContent = badges[k];
                col.insertBefore(badge, col.firstChild);
            });
        });
    });
    </script>
    <?php
}

// ─── CORRECTION MEGA MENU PACKS REVENDEURS ───────────────────────────────────
//
// Problème : la colonne "Dubai Miraj" apparaît à tort dans le dropdown
// "Packs Revendeurs", et les colonnes Intense / Power ont de mauvais liens.
//
// Solution codée : JS injecté en footer qui :
//   1. Supprime la colonne Dubai Miraj du dropdown Packs Revendeurs
//   2. Replace le contenu des colonnes Intense et Power par les bons liens
//      (URLs récupérées dynamiquement côté PHP pour être toujours exactes)
//
// ─────────────────────────────────────────────────────────────────────────────

add_action( 'wp_footer', 'clo_fix_packs_megamenu_js', 25 );
function clo_fix_packs_megamenu_js(): void {
    $intense_parfums = get_term_link( 'packs-parfums-intense', 'product_cat' );
    $intense_spray   = get_term_link( 'packs-spray-intense',   'product_cat' );
    $power_parfums   = get_term_link( 'packs-parfums-power',   'product_cat' );
    $packs_coffrets  = get_term_link( 'packs-coffrets',        'product_cat' );

    if ( is_wp_error( $intense_parfums ) || is_wp_error( $intense_spray ) || is_wp_error( $power_parfums ) ) return;

    $coffrets_url = ! is_wp_error( $packs_coffrets ) ? $packs_coffrets : '';
    ?>
    <style>
    /* Fond doré sur le lien Packs Revendeurs dans la nav */
    #main-nav > ul > li.clo-packs-gold > a {
        background-color: #c9a84c !important;
        color: #1a1510 !important;
        font-weight: 600 !important;
        border-radius: 3px;
        padding-left: 0.85em !important;
        padding-right: 0.85em !important;
    }
    #main-nav > ul > li.clo-packs-gold > a:hover {
        background-color: #b8952d !important;
        color: #fff !important;
    }
    </style>
    <script>
    (function () {
        'use strict';

        var INTENSE_PARFUMS = <?php echo wp_json_encode( $intense_parfums ); ?>;
        var INTENSE_SPRAY   = <?php echo wp_json_encode( $intense_spray ); ?>;
        var POWER_PARFUMS   = <?php echo wp_json_encode( $power_parfums ); ?>;
        var COFFRETS_URL    = <?php echo wp_json_encode( $coffrets_url ); ?>;

        function fixMenu() {
            // Trouver le <li> "Packs Revendeurs" dans la nav principale
            var packsItem = null;
            document.querySelectorAll('#main-nav > ul > li').forEach(function (li) {
                var a = li.querySelector(':scope > a');
                if (a && a.textContent.trim().toLowerCase().indexOf('packs revendeurs') !== -1) {
                    packsItem = li;
                }
            });
            if (!packsItem) return;

            // 1. Fond doré sur le lien Packs Revendeurs
            packsItem.classList.add('clo-packs-gold');

            // 2. Corriger les colonnes du mega menu
            packsItem.querySelectorAll('.nav-dropdown-col').forEach(function (col) {
                var firstLink = col.querySelector('a');
                if (!firstLink) return;
                var text = firstLink.textContent.trim().toLowerCase();
                var ul   = col.querySelector('ul');
                if (!ul) return;

                // Colonne Dubai : renommer l'en-tête, égaliser Dubai Miraj + Parfums Dubai
                if (text.indexOf('dubai') !== -1) {
                    var links           = ul.querySelectorAll('a');
                    var dubaiMirajUrl   = links[0] ? links[0].getAttribute('href') : '#';
                    var parfumsDubaiUrl = links[1] ? links[1].getAttribute('href') : '#';
                    ul.innerHTML =
                        '<li class="nav-title"><a href="' + dubaiMirajUrl + '">Packs Dubai</a></li>' +
                        '<li><a href="' + dubaiMirajUrl   + '">Dubai Miraj</a></li>' +
                        '<li><a href="' + parfumsDubaiUrl + '">Parfums Dubai</a></li>';

                // Colonne L'Original : ajouter Packs Coffrets à la fin
                } else if (text.indexOf('original') !== -1) {
                    if (COFFRETS_URL && !ul.querySelector('a[href*="packs-coffrets"]')) {
                        var li = document.createElement('li');
                        li.innerHTML = '<a href="' + COFFRETS_URL + '">Packs Coffrets</a>';
                        ul.appendChild(li);
                    }

                // Colonne Intense : garder l'en-tête, corriger les sous-éléments
                } else if (text.indexOf('intense') !== -1) {
                    var headerLi = ul.querySelector('li:first-child');
                    ul.innerHTML = '';
                    if (headerLi) ul.appendChild(headerLi);
                    var li1 = document.createElement('li');
                    li1.innerHTML = '<a href="' + INTENSE_PARFUMS + '">Packs Parfums Intense</a>';
                    var li2 = document.createElement('li');
                    li2.innerHTML = '<a href="' + INTENSE_SPRAY + '">Packs Spray Intense</a>';
                    ul.appendChild(li1);
                    ul.appendChild(li2);

                // Colonne Power : garder l'en-tête, corriger le sous-élément
                } else if (text.indexOf('power') !== -1) {
                    var headerLi = ul.querySelector('li:first-child');
                    ul.innerHTML = '';
                    if (headerLi) ul.appendChild(headerLi);
                    var li1 = document.createElement('li');
                    li1.innerHTML = '<a href="' + POWER_PARFUMS + '">Packs Parfums Power</a>';
                    ul.appendChild(li1);
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fixMenu);
        } else {
            fixMenu();
        }
    })();
    </script>
    <?php
}

// ─── CHECKOUT : PRÉNOM / NOM SÉPARÉS + TÉLÉPHONE OBLIGATOIRE ─────────────────
//
// Problème : les clients mettent "Jean Dupont" dans le champ Prénom
// et n'indiquent pas leur téléphone.
// Solution :
//   1. Placeholders explicites sur les champs
//   2. Validation serveur (bloque si Nom vide ou Téléphone vide)
//   3. Avertissement live JS : si espace dans Prénom et Nom vide → message rouge
//
// ─────────────────────────────────────────────────────────────────────────────

add_filter( 'woocommerce_billing_fields', 'clo_checkout_billing_fields' );
function clo_checkout_billing_fields( array $fields ): array {
    $fields['billing_first_name']['placeholder'] = 'Prénom uniquement · ex : Jean';
    $fields['billing_last_name']['placeholder']  = 'Nom de famille · ex : Dupont';
    $fields['billing_last_name']['required']     = true;
    $fields['billing_phone']['required']         = true;
    $fields['billing_phone']['placeholder']      = 'ex : 06 12 34 56 78';
    return $fields;
}

add_action( 'woocommerce_checkout_process', 'clo_validate_checkout_fields' );
function clo_validate_checkout_fields(): void {
    $last  = sanitize_text_field( wp_unslash( $_POST['billing_last_name'] ?? '' ) );
    $phone = sanitize_text_field( wp_unslash( $_POST['billing_phone'] ?? '' ) );

    if ( empty( trim( $last ) ) ) {
        wc_add_notice( 'Merci de saisir votre <strong>nom de famille</strong> dans le champ « Nom ».', 'error' );
    }
    if ( empty( trim( $phone ) ) ) {
        wc_add_notice( 'Le <strong>numéro de téléphone</strong> est obligatoire pour préparer votre livraison.', 'error' );
    }
}

add_action( 'wp_footer', 'clo_checkout_name_hint_js' );
function clo_checkout_name_hint_js(): void {
    if ( ! is_checkout() ) return;
    ?>
    <script>
    (function () {
        document.addEventListener('DOMContentLoaded', function () {
            var firstInput = document.getElementById('billing_first_name');
            var lastInput  = document.getElementById('billing_last_name');
            if (!firstInput || !lastInput) return;

            var hint = document.createElement('p');
            hint.style.cssText = 'color:#c0392b;font-size:12px;margin:4px 0 0;display:none;';
            hint.textContent   = 'Merci de mettre uniquement votre prénom ici et votre nom de famille dans le champ « Nom » ci-dessous.';
            firstInput.parentNode.appendChild(hint);

            firstInput.addEventListener('input', function () {
                var hasSpace   = this.value.indexOf(' ') !== -1;
                var lastEmpty  = lastInput.value.trim() === '';
                hint.style.display = (hasSpace && lastEmpty) ? 'block' : 'none';
            });

            lastInput.addEventListener('input', function () {
                if (this.value.trim() !== '') hint.style.display = 'none';
            });
        });
    })();
    </script>
    <?php
}


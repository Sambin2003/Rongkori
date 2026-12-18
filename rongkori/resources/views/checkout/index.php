<?php
declare(strict_types=1);

$lang = $currentLang ?? current_lang();
$items = $summary['items'] ?? [];
$insideDhaka = (float) ($summary['inside_dhaka'] ?? 60);
$outsideDhaka = (float) ($summary['outside_dhaka'] ?? 120);
$freeShipping = (bool) ($summary['free_shipping'] ?? false);
$netMerchandise = max(0.00, (float) ($summary['subtotal'] ?? 0) - (float) ($summary['discount'] ?? 0));
$old = $old ?? [];
$selectedMethod = (string) ($old['payment_method'] ?? 'cod');
?>

<section class="page-banner">
    <div class="container">
        <h1><?= e(t('checkout.title')) ?></h1>
        <p><?= e(t('checkout.subtitle')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <form action="<?= e(url('/checkout')) ?>" method="post" enctype="multipart/form-data" class="checkout-layout" id="checkoutForm"
              data-inside-dhaka="<?= e((string) $insideDhaka) ?>"
              data-outside-dhaka="<?= e((string) $outsideDhaka) ?>"
              data-free-shipping="<?= $freeShipping ? '1' : '0' ?>"
              data-net-merchandise="<?= e((string) $netMerchandise) ?>">
            <?= csrf_field() ?>

            <div class="checkout-form-col">
                <div class="checkout-card">
                    <h2><?= e(t('checkout.delivery_info')) ?></h2>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="coName"><?= e(t('checkout.full_name')) ?> *</label>
                            <input type="text" id="coName" name="customer_name" value="<?= e($old['customer_name'] ?? '') ?>" required maxlength="140">
                        </div>

                        <div class="form-group">
                            <label for="coMobile"><?= e(t('checkout.mobile')) ?> *</label>
                            <input type="tel" id="coMobile" name="customer_mobile" value="<?= e($old['customer_mobile'] ?? '') ?>" required placeholder="017XXXXXXXX" maxlength="20">
                            <small class="field-hint"><?= e(t('checkout.mobile_hint')) ?></small>
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="coEmail"><?= e(t('checkout.email_optional')) ?></label>
                            <input type="email" id="coEmail" name="customer_email" value="<?= e($old['customer_email'] ?? '') ?>" maxlength="150">
                        </div>

                        <div class="form-group">
                            <label for="coDivision"><?= e(t('checkout.division')) ?> *</label>
                            <select id="coDivision" name="division" required>
                                <option value=""><?= e(t('checkout.select_division')) ?></option>
                                <?php foreach ($divisions as $val => $label): ?>
                                    <option value="<?= e($val) ?>" <?= ($old['division'] ?? '') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="coDistrict"><?= e(t('checkout.district')) ?> *</label>
                            <input type="text" id="coDistrict" name="district" value="<?= e($old['district'] ?? '') ?>" required placeholder="<?= e($lang === 'bn' ? 'যেমন: ঢাকা' : 'e.g. Dhaka') ?>" maxlength="80">
                        </div>

                        <div class="form-group">
                            <label for="coUpazila"><?= e(t('checkout.upazila')) ?> *</label>
                            <input type="text" id="coUpazila" name="upazila_thana" value="<?= e($old['upazila_thana'] ?? '') ?>" required placeholder="<?= e($lang === 'bn' ? 'যেমন: ধানমন্ডি' : 'e.g. Dhanmondi') ?>" maxlength="100">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="coAddress"><?= e(t('checkout.full_address')) ?> *</label>
                        <textarea id="coAddress" name="delivery_address" rows="3" required><?= e($old['delivery_address'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="coNotes"><?= e(t('checkout.order_notes')) ?></label>
                        <textarea id="coNotes" name="order_notes" rows="2"><?= e($old['order_notes'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="checkout-card">
                    <h2><?= e(t('checkout.payment_method')) ?></h2>

                    <div class="payment-options">
                        <label class="payment-option-card">
                            <input type="radio" name="payment_method" value="cod" <?= $selectedMethod === 'cod' ? 'checked' : '' ?>>
                            <div>
                                <strong><?= e(t('checkout.cod')) ?></strong>
                                <p><?= e(t('checkout.cod_desc')) ?></p>
                            </div>
                        </label>

                        <label class="payment-option-card">
                            <input type="radio" name="payment_method" value="bkash_manual" <?= $selectedMethod === 'bkash_manual' ? 'checked' : '' ?>>
                            <div>
                                <strong><?= e(t('checkout.bkash_manual')) ?></strong>
                                <p><?= e(setting('bkash_number')) ?></p>
                            </div>
                        </label>

                        <label class="payment-option-card">
                            <input type="radio" name="payment_method" value="nagad_manual" <?= $selectedMethod === 'nagad_manual' ? 'checked' : '' ?>>
                            <div>
                                <strong><?= e(t('checkout.nagad_manual')) ?></strong>
                                <p><?= e(setting('nagad_number')) ?></p>
                            </div>
                        </label>

                        <label class="payment-option-card">
                            <input type="radio" name="payment_method" value="bank_transfer" <?= $selectedMethod === 'bank_transfer' ? 'checked' : '' ?>>
                            <div>
                                <strong><?= e(t('checkout.bank_transfer')) ?></strong>
                                <p><?= e($lang === 'bn' ? setting('bank_details_bn') : setting('bank_details_en')) ?></p>
                            </div>
                        </label>
                    </div>

                    <div class="manual-payment-fields" id="manualPaymentFields" <?= $selectedMethod === 'cod' ? 'hidden' : '' ?>>
                        <div class="manual-instruction-box" id="manualInstructionText"></div>
                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="coTrxId"><?= e(t('checkout.trx_id')) ?> *</label>
                                <input type="text" id="coTrxId" name="transaction_id" value="<?= e($old['transaction_id'] ?? '') ?>" maxlength="120">
                            </div>
                            <div class="form-group">
                                <label for="coSender"><?= e(t('checkout.sender_number')) ?></label>
                                <input type="text" id="coSender" name="sender_number" value="<?= e($old['sender_number'] ?? '') ?>" maxlength="30">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="coProof"><?= e(t('checkout.payment_proof')) ?></label>
                            <input type="file" id="coProof" name="payment_proof" accept="image/jpeg,image/png,image/webp">
                        </div>
                    </div>
                </div>
            </div>

            <aside class="summary-card">
                <h2><?= e(t('cart.summary_title')) ?></h2>

                <ul class="checkout-items-list">
                    <?php foreach ($items as $entry): ?>
                        <li>
                            <span><?= e(localized($entry['product'], 'title')) ?> &times; <?= e((string) $entry['quantity']) ?></span>
                            <strong><?= e(money($entry['line_total'])) ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <dl class="summary-rows">
                    <div>
                        <dt><?= e(t('cart.items_subtotal')) ?></dt>
                        <dd><?= e(money($summary['subtotal'])) ?></dd>
                    </div>
                    <?php if ((float) $summary['discount'] > 0): ?>
                        <div class="discount-row">
                            <dt><?= e(t('cart.discount')) ?></dt>
                            <dd>- <?= e(money($summary['discount'])) ?></dd>
                        </div>
                    <?php endif; ?>
                    <div>
                        <dt><?= e(t('cart.estimated_shipping')) ?></dt>
                        <dd id="checkoutShippingVal"><?= $freeShipping ? e(t('cart.free_shipping')) : e(money($summary['shipping'])) ?></dd>
                    </div>
                    <div class="summary-total">
                        <dt><?= e(t('cart.total')) ?></dt>
                        <dd id="checkoutTotalVal"><?= e(money($summary['total'])) ?></dd>
                    </div>
                </dl>

                <button type="submit" class="btn btn-primary btn-lg btn-full">
                    <i data-lucide="check-circle" class="icon-sm"></i>
                    <span><?= e(t('checkout.place_order')) ?></span>
                </button>
                <a href="<?= e(url('/cart')) ?>" class="btn btn-outline btn-full mt-sm">
                    <?= e(t('checkout.back_to_cart')) ?>
                </a>
            </aside>
        </form>
    </div>
</section>

<script>
window.RONGKORI_PAYMENT_INSTRUCTIONS = {
    bkash_manual: <?= json_encode(($lang === 'bn' ? setting('bkash_instructions_bn') : setting('bkash_instructions_en')) . ' — ' . setting('bkash_number'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
    nagad_manual: <?= json_encode(($lang === 'bn' ? setting('nagad_instructions_bn') : setting('nagad_instructions_en')) . ' — ' . setting('nagad_number'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
    bank_transfer: <?= json_encode($lang === 'bn' ? setting('bank_details_bn') : setting('bank_details_en'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>
};
</script>

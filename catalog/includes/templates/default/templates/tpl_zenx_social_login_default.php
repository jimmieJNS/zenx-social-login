<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
$p = $zenx_social_profile ?? [];
$a = $zenx_social_address ?? [];
$addressMode = !empty($zenx_social_address_mode);
$errors = $zenx_social_errors ?? [];
$esc = static function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$invalid = static function ($field) use ($errors) {
    return in_array($field, $errors, true) ? ' is-invalid' : '';
};
?>
<div class="centerColumn" id="zenxSocialLoginDefault">
  <h1><?php echo $addressMode ? HEADING_TITLE_ADDRESS : HEADING_TITLE; ?></h1>
  <?php if (!empty($zenx_social_error)) { ?>
    <div class="alert alert-danger"><?php echo $esc($zenx_social_error); ?></div>
  <?php } ?>
  <?php if (!$addressMode) { ?>
  <p><?php echo TEXT_COMPLETE_PROFILE; ?></p>
  <?php echo zen_draw_form('zenxSocialComplete', zen_href_link('zenx_social_login', 'action=complete', 'SSL'), 'post'); ?>
  <input type="hidden" name="securityToken" value="<?php echo $esc($_SESSION['securityToken'] ?? ''); ?>">
  <div class="form-group mb-3">
    <label for="zenx-social-firstname"><?php echo ENTRY_FIRST_NAME; ?></label>
    <input class="form-control" id="zenx-social-firstname" name="firstname" required maxlength="32"
      value="<?php echo $esc($p['first_name'] ?? ''); ?>">
  </div>
  <div class="form-group mb-3">
    <label for="zenx-social-lastname"><?php echo ENTRY_LAST_NAME; ?></label>
    <input class="form-control" id="zenx-social-lastname" name="lastname" required maxlength="32"
      value="<?php echo $esc($p['last_name'] ?? ''); ?>">
  </div>
  <div class="form-group mb-3">
    <label for="zenx-social-email"><?php echo ENTRY_EMAIL_ADDRESS; ?></label>
    <input class="form-control" id="zenx-social-email" name="email_address" type="email" required maxlength="96"
      value="<?php echo $esc($p['email'] ?? ''); ?>">
  </div>
  <button class="btn btn-primary" type="submit">Finish signing in</button>
  <?php echo '</form>'; ?>
  <?php } else { ?>
  <p><?php echo TEXT_COMPLETE_ADDRESS; ?></p>
  <?php echo zen_draw_form('zenxSocialAddress', zen_href_link('zenx_social_login', 'action=address', 'SSL'), 'post'); ?>
  <input type="hidden" name="securityToken" value="<?php echo $esc($_SESSION['securityToken'] ?? ''); ?>">
  <div class="row">
    <div class="col-md-6 form-group mb-3">
      <label for="zenx-social-firstname"><?php echo ENTRY_FIRST_NAME; ?></label>
      <input class="form-control<?php echo $invalid('first_name'); ?>" id="zenx-social-firstname"
        name="firstname" required maxlength="32" autocomplete="given-name"
        value="<?php echo $esc($a['first_name'] ?? ($p['first_name'] ?? '')); ?>">
    </div>
    <div class="col-md-6 form-group mb-3">
      <label for="zenx-social-lastname"><?php echo ENTRY_LAST_NAME; ?></label>
      <input class="form-control<?php echo $invalid('last_name'); ?>" id="zenx-social-lastname"
        name="lastname" required maxlength="32" autocomplete="family-name"
        value="<?php echo $esc($a['last_name'] ?? ($p['last_name'] ?? '')); ?>">
    </div>
  </div>
  <div class="form-group mb-3">
    <label for="zenx-social-email"><?php echo ENTRY_EMAIL_ADDRESS; ?></label>
    <input class="form-control" id="zenx-social-email" type="email" readonly
      value="<?php echo $esc($a['email'] ?? ($p['email'] ?? '')); ?>">
  </div>
  <div class="form-group mb-3">
    <label for="zenx-social-company"><?php echo TEXT_SOCIAL_COMPANY; ?></label>
    <input class="form-control" id="zenx-social-company" name="company" maxlength="64"
      autocomplete="organization" value="<?php echo $esc($a['company'] ?? ''); ?>">
  </div>
  <div class="form-group mb-3">
    <label for="zenx-social-street"><?php echo TEXT_SOCIAL_STREET; ?></label>
    <input class="form-control<?php echo $invalid('street_address'); ?>" id="zenx-social-street"
      name="street_address" required maxlength="128" autocomplete="street-address"
      value="<?php echo $esc($a['street_address'] ?? ''); ?>">
  </div>
  <div class="form-group mb-3">
    <label for="zenx-social-suburb"><?php echo TEXT_SOCIAL_SUBURB; ?></label>
    <input class="form-control" id="zenx-social-suburb" name="suburb" maxlength="128"
      autocomplete="address-line2" value="<?php echo $esc($a['suburb'] ?? ''); ?>">
  </div>
  <div class="row">
    <div class="col-md-5 form-group mb-3">
      <label for="zenx-social-city"><?php echo TEXT_SOCIAL_CITY; ?></label>
      <input class="form-control<?php echo $invalid('city'); ?>" id="zenx-social-city"
        name="city" required maxlength="128" autocomplete="address-level2"
        value="<?php echo $esc($a['city'] ?? ''); ?>">
    </div>
    <div class="col-md-4 form-group mb-3">
      <?php
        $selectedCountry = (int)($a['country_id'] ?? 0);
        $zones = $selectedCountry > 0 ? zen_get_country_zones($selectedCountry) : [];
      ?>
      <label for="zenx-social-state"><?php echo TEXT_SOCIAL_STATE; ?></label>
      <?php if ($zones !== []) { ?>
      <select class="form-select form-control<?php echo $invalid('zone_id'); ?>" id="zenx-social-state"
        name="zone_id" required autocomplete="address-level1">
        <option value=""><?php echo TEXT_SOCIAL_SELECT_STATE; ?></option>
        <?php foreach ($zones as $zone) { ?>
        <option value="<?php echo (int)$zone['id']; ?>"
          <?php echo (int)($a['zone_id'] ?? 0) === (int)$zone['id'] ? 'selected' : ''; ?>>
          <?php echo $esc($zone['text']); ?></option>
        <?php } ?>
      </select>
      <?php } else { ?>
      <input class="form-control<?php echo $invalid('state'); ?>" id="zenx-social-state"
        name="state" required maxlength="128" autocomplete="address-level1"
        value="<?php echo $esc($a['state'] ?? ''); ?>">
      <?php } ?>
    </div>
    <div class="col-md-3 form-group mb-3">
      <label for="zenx-social-postcode"><?php echo TEXT_SOCIAL_POSTCODE; ?></label>
      <input class="form-control<?php echo $invalid('postcode'); ?>" id="zenx-social-postcode"
        name="postcode" required maxlength="64" autocomplete="postal-code"
        value="<?php echo $esc($a['postcode'] ?? ''); ?>">
    </div>
  </div>
  <div class="row">
    <div class="col-md-6 form-group mb-3">
      <label for="zenx-social-country"><?php echo TEXT_SOCIAL_COUNTRY; ?></label>
      <select class="form-select form-control<?php echo $invalid('country_id'); ?>" id="zenx-social-country"
        name="zone_country_id" required autocomplete="country">
        <?php foreach (zen_get_countries() as $country) { ?>
        <option value="<?php echo (int)$country['countries_id']; ?>"
          <?php echo $selectedCountry === (int)$country['countries_id'] ? 'selected' : ''; ?>>
          <?php echo $esc($country['countries_name']); ?></option>
        <?php } ?>
      </select>
    </div>
    <div class="col-md-6 form-group mb-3">
      <label for="zenx-social-telephone"><?php echo TEXT_SOCIAL_TELEPHONE; ?></label>
      <input class="form-control<?php echo $invalid('telephone'); ?>" id="zenx-social-telephone"
        name="telephone" type="tel" required maxlength="32" autocomplete="tel"
        value="<?php echo $esc($a['telephone'] ?? ''); ?>">
    </div>
  </div>
  <button class="btn btn-primary" type="submit"><?php echo TEXT_SOCIAL_SAVE_ADDRESS; ?></button>
  <?php echo '</form>'; ?>
  <?php } ?>
</div>

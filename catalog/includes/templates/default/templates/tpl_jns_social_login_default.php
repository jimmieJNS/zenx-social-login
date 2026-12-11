<?php $p = $jns_social_profile ?? []; ?>
<div class="centerColumn" id="jnsSocialLoginDefault">
  <h1><?php echo HEADING_TITLE; ?></h1>
  <?php if (!empty($jns_social_error)) { ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($jns_social_error, ENT_QUOTES, 'UTF-8'); ?></div>
  <?php } ?>
  <p><?php echo TEXT_COMPLETE_PROFILE; ?></p>
  <?php echo zen_draw_form('jnsSocialComplete', zen_href_link('jns_social_login', 'action=complete', 'SSL'), 'post'); ?>
  <input type="hidden" name="securityToken" value="<?php echo htmlspecialchars((string)($_SESSION['securityToken'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
  <div class="form-group">
    <label for="jns-social-firstname"><?php echo ENTRY_FIRST_NAME; ?></label>
    <input class="form-control" id="jns-social-firstname" name="firstname" required maxlength="32"
      value="<?php echo htmlspecialchars((string)($p['first_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
  </div>
  <div class="form-group">
    <label for="jns-social-lastname"><?php echo ENTRY_LAST_NAME; ?></label>
    <input class="form-control" id="jns-social-lastname" name="lastname" required maxlength="32"
      value="<?php echo htmlspecialchars((string)($p['last_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
  </div>
  <div class="form-group">
    <label for="jns-social-email"><?php echo ENTRY_EMAIL_ADDRESS; ?></label>
    <input class="form-control" id="jns-social-email" name="email_address" type="email" required maxlength="96"
      value="<?php echo htmlspecialchars((string)($p['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
  </div>
  <button class="btn btn-primary" type="submit">Finish signing in</button>
  <?php echo '</form>'; ?>
</div>

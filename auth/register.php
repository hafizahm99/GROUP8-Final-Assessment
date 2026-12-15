<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_check.php';
require_once __DIR__ . '/../config/validation.php';

$errors = [];
$old = ['full_name'=>'','email'=>'','contact_number'=>'','delivery_address'=>'','postcode'=>'','city'=>'','state'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Invalid request. Please refresh the page.';
    } else {
        foreach ($old as $k => $_) $old[$k] = trim((string)($_POST[$k] ?? ''));
        $old['email'] = normalize_email($old['email']);
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        foreach ([
            validate_full_name($old['full_name']),
            validate_email_address($old['email']),
            validate_mobile_number($old['contact_number']),
            validate_delivery_address($old['delivery_address']),
            validate_postcode($old['postcode']),
            validate_city($old['city']),
            validate_state($old['state']),
            validate_password_strength($password),
            validate_password_confirmation($password, $confirm),
        ] as $v) if ($v !== true) $errors[] = $v;
    }

    if (!$errors) {
        $st = $conn->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
        $st->bind_param('s', $old['email']); $st->execute();
        if ($st->get_result()->num_rows > 0) $errors[] = 'This email is already registered.';
        $st->close();
    }

    if (!$errors) {
        $hash  = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $phone = normalize_mobile_number($old['contact_number']);
        $conn->begin_transaction();
        try {
            $st = $conn->prepare("INSERT INTO users (full_name, email, contact_number, delivery_address, postcode, city, state, password_hash, role)
                                  VALUES (?,?,?,?,?,?,?,?, 'member')");
            $st->bind_param('ssssssss', $old['full_name'], $old['email'], $phone, $old['delivery_address'],
                            $old['postcode'], $old['city'], $old['state'], $hash);
            if (!$st->execute()) throw new RuntimeException($st->error);
            $uid = (int)$st->insert_id; $st->close();

            $st = $conn->prepare('INSERT INTO carts (user_id) VALUES (?)');
            $st->bind_param('i', $uid);
            if (!$st->execute()) throw new RuntimeException($st->error);
            $st->close();

            $conn->commit();
            header('Location: ' . u('/auth/login.php?registered=1')); exit;
        } catch (Throwable $ex) {
            $conn->rollback();
            error_log('Registration error: ' . $ex->getMessage());
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}
$title = 'Register';
require __DIR__ . '/../includes/header.php';
?>
<h1>Create an account</h1>
<?php if ($errors): ?><div class="notice err"><ul><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="form" id="regForm" novalidate>
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <label>Full name <input name="full_name" value="<?= e($old['full_name']) ?>" required minlength="3" maxlength="100"></label>
  <label>Email <input type="email" name="email" value="<?= e($old['email']) ?>" required maxlength="100"></label>
  <label>Contact number <input name="contact_number" value="<?= e($old['contact_number']) ?>" placeholder="0128765432" required></label>
  <label>Delivery address <input name="delivery_address" value="<?= e($old['delivery_address']) ?>" placeholder="Lot 12, Jalan Muara Tuang" required minlength="10" maxlength="200"></label>
  <label>Postcode <input name="postcode" value="<?= e($old['postcode']) ?>" required pattern="[0-9]{5}" maxlength="5" inputmode="numeric"></label>
  <label>City <input name="city" value="<?= e($old['city']) ?>" required maxlength="60"></label>
  <label>State
    <select name="state" required>
      <option value="">Choose...</option>
      <?php foreach (MY_STATES as $s): ?><option <?= $old['state'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select></label>
  <label>Password <input type="password" name="password" required minlength="10" maxlength="64" autocomplete="new-password"></label>
  <label>Confirm password <input type="password" name="confirm_password" required maxlength="64" autocomplete="new-password"></label>
  <button type="submit">Register</button>
</form>
<script>
// Client-side check for quick feedback. The server enforces every rule again.
document.getElementById('regForm').addEventListener('submit', function (ev) {
  const f = ev.target, pw = f.password.value;
  let msg = '';
  if (f.full_name.value.trim().length < 3) msg = 'Full name must be at least 3 characters.';
  else if (!/^01\d{8,9}$/.test(f.contact_number.value.replace(/[\s-]/g, '').replace(/^\+?60/, '0'))) msg = 'Enter a valid Malaysian mobile number, e.g. 0128765432.';
  else if (!/^\d{5}$/.test(f.postcode.value)) msg = 'Postcode must be 5 digits.';
  else if (!f.state.value) msg = 'Choose a state.';
  else if (pw.length < 10 || !/[A-Z]/.test(pw) || !/[a-z]/.test(pw) || !/\d/.test(pw) || !/[^A-Za-z0-9]/.test(pw)) msg = 'Password needs 10-64 characters with uppercase, lowercase, number and special character.';
  else if (pw !== f.confirm_password.value) msg = 'Passwords do not match.';
  if (msg) { ev.preventDefault(); alert(msg); }
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>

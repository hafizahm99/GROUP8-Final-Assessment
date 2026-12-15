<?php /* Shared admin product form. Expects $values, $categories (array), $errors, $isEdit */ ?>
<?php if ($errors): ?><div class="notice err"><ul><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="form">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <label>Category
    <select name="category_id" required>
      <option value="">Choose...</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int)$c['category_id'] ?>" <?= (string)$values['category_id'] === (string)$c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
      <?php endforeach; ?>
    </select></label>
  <label>Product name <input name="product_name" required minlength="3" maxlength="100" value="<?= e($values['product_name']) ?>"></label>
  <label>Description (20-1000 characters) <textarea name="description" rows="5" required minlength="20" maxlength="1000"><?= e($values['description']) ?></textarea></label>
  <label>Price (RM) <input type="number" name="price" min="0.01" max="99999.99" step="0.01" required value="<?= e($values['price']) ?>"></label>
  <label>Stock <input type="number" name="stock" min="0" max="9999" step="1" required value="<?= e($values['stock']) ?>"></label>
  <label>Image (JPG, PNG or WebP, max 2 MB)<?= $isEdit ? ' - leave empty to keep the current image' : '' ?>
    <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" <?= $isEdit ? '' : 'required' ?>></label>
  <?php if ($isEdit && $values['image_path']): ?><p class="muted">Current image:</p><div class="thumb"><?= product_img($values['image_path'], $values['product_name']) ?></div><?php endif; ?>
  <button type="submit"><?= $isEdit ? 'Update product' : 'Add product' ?></button>
</form>

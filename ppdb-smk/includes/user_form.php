<form method="post" class="row g-3"><?= csrf_field() ?>
  <div class="col-md-6"><label class="form-label">Nama</label><input name="nama" class="form-control" value="<?= e($d['nama']) ?>" required></div>
  <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($d['email']) ?>" required></div>
  <div class="col-md-6"><label class="form-label">Role</label>
    <select name="role" class="form-select" required>
      <?php foreach (ROLES as $r): ?><option value="<?= $r ?>" <?= $d['role'] === $r ? 'selected' : '' ?>><?= e(ROLE_LABEL[$r]) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-md-6"><label class="form-label">Password<?= $edit ? ' (kosongkan jika tidak diubah)' : '' ?></label>
    <input type="password" name="password" class="form-control" minlength="8" <?= $edit ? '' : 'required' ?>></div>
  <div class="col-12"><button class="btn btn-primary">Simpan</button> <a href="users.php" class="btn btn-outline-secondary">Batal</a></div>
</form>

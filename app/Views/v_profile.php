<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="card-title">
  <h5>Profile</h5>
</div>

<div class="card shadow-sm border">
  <div class="card-body">
    <h6 class="fw-bold mb-3">Profile Information</h6>
    <table class="table table-borderless mb-0" style="max-width: 480px;">
      <tbody>
        <tr>
          <td style="width:130px; color:#4154f1; font-weight:500;">Username</td>
          <td><?= esc(session()->get('username')) ?></td>
        </tr>
        <tr>
          <td style="color:#4154f1; font-weight:500;">Role</td>
          <td>
            <span class="badge bg-danger px-3 py-2"><?= esc(session()->get('role')) ?></span>
          </td>
        </tr>
        <tr>
          <td style="color:#4154f1; font-weight:500;">Email</td>
          <td><?= esc(session()->get('email')) ?></td>
        </tr>
        <tr>
          <td style="color:#4154f1; font-weight:500;">Login Time</td>
          <td><?= esc(session()->get('login_time')) ?></td>
        </tr>
        <tr>
          <td style="color:#4154f1; font-weight:500;">Status</td>
          <td>
            <span class="badge bg-success px-3 py-2">
              <i class="bi bi-check-circle me-1"></i> Sudah Login
            </span>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<?= $this->endSection() ?>

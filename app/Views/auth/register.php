<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('auth/_auth_shell', ['mode' => 'register']) ?>
<?= $this->endSection() ?>

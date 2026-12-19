<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'HomeController::index');

// Webhook Payment Gateway (Midtrans Server-to-Server)
$routes->post('payment/webhook/midtrans', 'PaymentWebhookController::midtrans');

// Autentikasi
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::attemptLogin');
$routes->get('register', 'AuthController::register');
$routes->post('register', 'AuthController::attemptRegister');
$routes->get('forgot-password', 'AuthController::forgotPassword');
$routes->post('forgot-password', 'AuthController::sendResetLink');
$routes->get('reset-password/(:segment)', 'AuthController::resetPasswordForm/$1');
$routes->post('reset-password/(:segment)', 'AuthController::processResetPassword/$1');
$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);

// Area Terautentikasi (Peserta & Admin)
$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'DashboardController::index');

    // Modul Materi Belajar + Unduh PDF
    $routes->get('materi', 'MaterialController::index');
    $routes->get('materi/(:segment)/pdf', 'MaterialController::downloadPdf/$1');
    $routes->get('materi/(:segment)', 'MaterialController::show/$1');
    $routes->post('materi/(:num)/toggle-complete', 'MaterialController::toggleComplete/$1');

    // Modul Latihan Soal Per Sub-Materi & Review
    $routes->get('latihan', 'PracticeController::index');
    $routes->get('latihan/sesi', 'PracticeController::session');
    $routes->get('latihan/review', 'PracticeController::review');
    $routes->post('latihan/check-answer', 'PracticeController::checkAnswer');
    $routes->post('soal/bookmark/(:num)', 'PracticeController::toggleBookmark/$1');
    $routes->post('soal/bookmark/(:num)/note', 'PracticeController::saveBookmarkNote/$1');

    // Modul Try Out & Simulasi CAT
    $routes->get('tryout', 'TryoutController::index');
    $routes->post('exam/start/(:num)', 'ExamController::start/$1');
    $routes->get('exam/take/(:num)', 'ExamController::take/$1');
    $routes->post('exam/(:num)/save-answer', 'ExamController::saveAnswer/$1');
    $routes->get('exam/(:num)/sync-time', 'ExamController::syncTime/$1');
    $routes->post('exam/(:num)/submit', 'ExamController::submit/$1');
    $routes->get('exam/(:num)/result', 'ExamController::result/$1');

    // Ranking Nasional & Statistik SKD
    $routes->get('ranking', 'RankingController::index');

    // Upgrade Premium & Pembayaran Peserta
    $routes->get('upgrade', 'UpgradeController::index');
    $routes->get('upgrade/qris', 'UpgradeController::qrisImage');
    $routes->post('upgrade/voucher', 'UpgradeController::applyVoucher');
    $routes->post('upgrade/voucher/clear', 'UpgradeController::clearVoucher');
    $routes->post('upgrade/pay', 'UpgradeController::createMidtransPayment');
    $routes->get('upgrade/invoice/(:segment)', 'UpgradeController::invoice/$1');
    $routes->get('upgrade/check/(:segment)', static fn () => redirect()->to('/upgrade'));
    $routes->post('upgrade/check/(:segment)', 'UpgradeController::checkMidtransStatus/$1');
    $routes->post('upgrade/submit', 'UpgradeController::submitOrder');

    // Profil Peserta
    $routes->get('profile', 'ProfileController::index');
    $routes->post('profile/update', 'ProfileController::updateProfile');
    $routes->post('profile/password', 'ProfileController::updatePassword');
    $routes->post('profile/referral/generate', 'ProfileController::generateReferral');
});

// Area Khusus Admin
$routes->group('admin', ['filter' => ['auth', 'role:admin'], 'namespace' => 'App\Controllers\Admin'], static function (RouteCollection $routes): void {
    // Kelola Materi
    $routes->get('materials', 'MaterialController::index');
    $routes->get('materials/create', 'MaterialController::create');
    $routes->post('materials/store', 'MaterialController::store');
    $routes->get('materials/(:num)/edit', 'MaterialController::edit/$1');
    $routes->post('materials/(:num)/update', 'MaterialController::update/$1');
    $routes->post('materials/(:num)/delete', 'MaterialController::delete/$1');

    // Kelola Bank Soal & Import PDF
    $routes->get('questions', 'QuestionController::index');
    $routes->get('questions/import', 'QuestionImportController::index');
    $routes->post('questions/import/parse', 'QuestionImportController::parse');
    $routes->post('questions/import/commit', 'QuestionImportController::commit');
    $routes->get('questions/create', 'QuestionController::create');
    $routes->post('questions/store', 'QuestionController::store');
    $routes->get('questions/(:num)/edit', 'QuestionController::edit/$1');
    $routes->post('questions/(:num)/update', 'QuestionController::update/$1');
    $routes->post('questions/(:num)/delete', 'QuestionController::delete/$1');
    $routes->post('questions/clear-all', 'QuestionController::clearAll');

    // Kelola Paket Try Out & Passing Grade
    $routes->get('packages', 'TryoutPackageController::index');
    $routes->get('packages/create', 'TryoutPackageController::create');
    $routes->post('packages/store', 'TryoutPackageController::store');
    $routes->get('packages/(:num)/questions', 'TryoutPackageController::manageQuestions/$1');
    $routes->post('packages/(:num)/questions', 'TryoutPackageController::syncQuestions/$1');
    $routes->post('packages/(:num)/update', 'TryoutPackageController::update/$1');
    $routes->post('packages/(:num)/toggle-access', 'TryoutPackageController::toggleAccess/$1');
    $routes->post('categories/passing-grade', 'TryoutPackageController::updatePassingGrades');

    // Verifikasi Pembayaran, Rekap Hasil & Kelola Pengguna
    $routes->get('orders', 'OrderController::index');
    $routes->post('orders/settings', 'OrderController::saveSettings');
    $routes->post('orders/vouchers/store', 'OrderController::storeVoucher');
    $routes->post('orders/vouchers/(:num)/toggle', 'OrderController::toggleVoucher/$1');
    $routes->post('orders/vouchers/(:num)/delete', 'OrderController::deleteVoucher/$1');
    $routes->post('orders/(:num)/approve', 'OrderController::approve/$1');
    $routes->post('orders/(:num)/reject', 'OrderController::reject/$1');
    $routes->get('orders/(:num)/proof', 'OrderController::viewProof/$1');
    $routes->get('results', 'ResultController::index');
    $routes->get('results/(:num)/detail', 'ResultController::detail/$1');
    $routes->get('users', 'UserController::index');
    $routes->post('users/email-settings', 'UserController::saveEmailSettings');
    $routes->post('users/(:num)/update', 'UserController::update/$1');
    $routes->post('users/(:num)/toggle-active', 'UserController::toggleActive/$1');
    $routes->post('users/(:num)/toggle-premium', 'UserController::togglePremium/$1');
});

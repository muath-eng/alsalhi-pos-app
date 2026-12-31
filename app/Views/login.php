<?php
/**
 * @var bool $hasErrors
 * @var bool $isLatest
 * @var bool $isNewInstall
 * @var string $latestVersion
 * @var bool $gcaptchaEnabled
 * @var CodeIgniter\HTTP\IncomingRequest $request
 * @var array $config
 * @var $validation
 */

use Config\Services;
use App\Libraries\StoreBrand;
require_once __DIR__.'/../Libraries/StoreBrand.php';

$request = Services::request();
?>

<!doctype html>
<html lang="<?= current_language_code() ?>" dir="<?= str_starts_with(current_language_code(), 'ar') ? 'rtl' : 'ltr' ?>">

<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title><?= esc(StoreBrand::name($config)) . ' | ' . esc(lang('Login.login')) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="<?= esc(StoreBrand::image($config), 'attr') ?>">
    <?php
    $theme = (empty($config['theme'])
        || 'paper' == $config['theme']
        || 'readable' == $config['theme']
        ? 'flatly'
        : $config['theme']);
    ?>
    <link rel="stylesheet" href="resources/bootswatch5/<?= esc($theme, 'attr') ?>/bootstrap.min.css">
    <link rel="stylesheet" href="css/login.css">
    <meta name="theme-color" content="#372117">
<style>
html[dir=rtl] body{font-family:Tahoma,"Segoe UI",Arial,sans-serif;direction:rtl}
html[dir=rtl] :is(input,button,select,textarea,.btn,.modal-title,.dropdown-menu,.popover,.tooltip,.bootstrap-table){font-family:inherit}
html[dir=rtl] :is(.dropdown-menu,.modal-body,.panel-body,.form-control:not([type=number]),th:not([style*="text-align"]),.ui-autocomplete,.list-group-item){text-align:right}
html[dir=rtl] :is(input[type=email],input[type=tel],input[type=number],input[type=date],input[type=time],input[type=url],#barcode,.barcode,code,pre,#liveclock){direction:ltr;unicode-bidi:isolate}
html[dir=rtl] .modal-header .close{float:left}
html[dir=rtl] .modal-footer{text-align:left}
html[dir=rtl] .modal-footer .btn+.btn{margin-right:5px}
html[dir=rtl] :is(.checkbox,.radio) label{padding-left:0;padding-right:22px}
html[dir=rtl] :is(.checkbox,.radio) input{margin-left:0;margin-right:-20px}
html[dir=rtl] .navbar-nav>li>a{padding-inline:8px;white-space:normal}
html[dir=rtl] .input-group{direction:rtl}
html[dir=rtl] .dropdown-menu:not(.dropdown-menu-left){right:0;left:auto}
html[dir=rtl] .table-responsive{overflow-x:auto}
html[dir=rtl] :is(.datepicker,.daterangepicker,.chartist,.ct-chart,.pagination){direction:ltr}
@media(min-width:768px){html[dir=rtl] .navbar-nav>li,html[dir=rtl] .form-group>[class*="col-"],html[dir=rtl] .modal-body .row>[class*="col-"]{float:right}html[dir=rtl] .form-horizontal .control-label{text-align:left}}
@media(max-width:767px){html[dir=rtl] .modal-dialog{max-width:calc(100vw - 20px)}html[dir=rtl] .nav-tabs>li{float:right}}
</style>
<script>
try{localStorage.setItem('alsalhi-login-screen',Date.now().toString())}catch(e){}
</script>
<style>
body.bg-secondary-subtle{background:radial-gradient(ellipse at 50% 10%,#fffdf7,#f5efe5 66%,#efe6d8)!important;color:#352319}
body main{padding:clamp(12px,3vh,36px) 0}
main .container-login.container-fluid{display:flex!important;flex-direction:column!important;padding:0!important;min-height:0;width:min(460px,calc(100% - 32px));max-width:460px;overflow:hidden;border:1px solid #ded1bd;border-radius:18px!important;box-shadow:0 15px 44px #5129021f!important;background:white!important;margin:0 auto!important}
.container-login .box-logo,.container-login .box-login{width:100%}
.container-login .dh-welcome{display:block;width:100%;height:auto;aspect-ratio:1100/460;object-fit:contain}
.container-login .box-login{padding:22px clamp(18px,6vw,34px) 27px!important}
#form-heading{color:#452716;font-size:1.32rem;font-weight:700}
#login-fields :is(label,input){font-size:16px}
html[dir=rtl] #login-fields .form-floating>label{left:auto;right:0;transform-origin:100% 0}
#login-fields .form-control:focus{box-shadow:0 0 0 3px #ca973d33;border-color:#b07c2c}
#login-form #submit-button{background:#4c2817;color:#fff6e1;border:1px solid #4c2817;border-radius:9px;font-weight:bold;font-size:17px;min-height:45px}
#login-form #submit-button:hover{background:#683918}
#login-form #submit-button:focus-visible{outline:3px solid #cc9645;outline-offset:2px}
body footer .footer.container-fluid{background:none!important;box-shadow:none!important;font-size:12px;color:#796450;padding:8px!important;margin-bottom:12px!important}
body footer .footer .text-primary{color:#876139!important}
@media (max-height:650px) and (min-width:768px){
 main .container-login.container-fluid{max-width:880px;width:94%;flex-direction:row!important}
 .container-login .box-logo{display:flex;align-items:center;background:#260f05;width:55%}
 .container-login .box-login{width:45%;padding:22px!important}
}

</style>
</head>

<body class="bg-secondary-subtle d-flex flex-column">
    <main class="d-flex justify-content-around align-items-center flex-grow-1">
        <div class="container-login container-fluid d-flex flex-column flex-md-row bg-body shadow rounded m-3 p-4 p-md-0">
            <div class="box-logo">
                <img class="dh-welcome" src="<?= esc(StoreBrand::image($config, true), 'attr') ?>" width="1100" height="460" alt="<?= esc(StoreBrand::name($config), 'attr') ?>">
            </div>
            <section class="box-login d-flex flex-column justify-content-center align-items-center p-md-4">
                <?= form_open('login', ['id' => 'login-form']) ?>

                <h3 id="form-heading" class="text-center m-0">
                    <?php if ($isNewInstall): ?>
                        <?= lang('Login.initialization_required') ?>
                    <?php elseif (!$isLatest): ?>
                        <?= lang('Login.migration_required') ?>
                    <?php else: ?>
                        تسجيل الدخول
                    <?php endif; ?>
                </h3>

                <div id="migration-warning" class="alert alert-warning mt-3<?= ($isNewInstall || !$isLatest) ? '' : ' d-none' ?>">
                    <strong>
                        <?php if ($isNewInstall): ?>
                            <?= lang('Login.initialization_message') ?>
                        <?php else: ?>
                            <?= lang('Login.migration_auth_message', [$latestVersion]) ?>
                        <?php endif; ?>
                    </strong>
                </div>

                <?php if ($hasErrors): ?>
                    <?php foreach ($validation->getErrors() as $error): ?>
                        <div class="alert alert-danger mt-3">
                            <?= esc($error) ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div id="migration-success" class="alert alert-success d-none mt-3">
                    <strong><?= lang('Login.migration_complete') ?></strong> <?= lang('Login.migration_complete_login') ?>
                </div>

                <div id="migration-progress" class="d-none mt-4">
                    <h3 class="text-center mb-4"><?= lang('Login.migration_initializing') ?></h3>
                    <div class="progress mb-3" style="height: 30px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                             role="progressbar"
                             style="width: 100%">
                        </div>
                    </div>
                    <p class="text-center text-muted" id="migration-status">
                        <?= lang('Login.migration_running') ?>
                    </p>
                </div>

                <div id="migration-error" class="alert alert-danger d-none mt-3" role="alert">
                    <strong>تعذّر إكمال التحديث</strong> <span id="migration-error-message"></span>
                </div>

                <div id="login-fields" class="w-100<?= $isNewInstall ? ' d-none' : '' ?>">
                    <?php if (empty($config['login_form']) || 'floating_labels' == ($config['login_form'])): ?>
                        <div class="form-floating mt-3">
                            <input class="form-control" id="input-username" name="username" type="text" placeholder="<?= lang('Login.username') ?>" <?php if (ENVIRONMENT == "testing") echo 'value="admin"'; ?>>
                            <label for="input-username"><?= lang('Login.username') ?></label>
                        </div>
                        <div class="form-floating mb-3">
                            <input class="form-control" id="input-password" name="password" type="password" placeholder="<?= lang('Login.password') ?>" <?php if (ENVIRONMENT == "testing") echo 'value="pointofsale"'; ?>>
                            <label for="input-password"><?= lang('Login.password') ?></label>
                        </div>
                    <?php elseif ('input_groups' == ($config['login_form'])): ?>
                        <div class="input-group mt-3">
                            <span class="input-group-text" id="addon-username">
                                <svg class="bi bi-person-fill" fill="currentColor" viewBox="0 0 16 16" xmlns="http://www.w3.org/2000/svg">
                                    <title><?= lang('Common.icon') . '&nbsp;' . lang('Login.username') ?></title>
                                    <path d="M3 14s-1 0-1-1 1-4 6-4 6 3 6 4-1 1-1 1zm5-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6" />
                                </svg>
                            </span>
                            <input class="form-control" id="input-username" name="username" type="text" placeholder="<?= lang('Login.username'); ?>" aria-label="<?= lang('Login.username') ?>" aria-describedby="addon-username" <?php if (ENVIRONMENT == "testing") echo 'value="admin"'; ?>>
                        </div>
                        <div class="input-group mb-3">
                            <span class="input-group-text" id="addon-password">
                                <svg class="bi bi-key-fill" fill="currentColor" viewBox="0 0 16 16" xmlns="http://www.w3.org/2000/svg">
                                    <title><?= lang('Common.icon') . '&nbsp;' . lang('Login.password') ?></title>
                                    <path d="M3.5 11.5a3.5 3.5 0 1 1 3.163-5H14L15.5 8 14 9.5l-1-1-1 1-1-1-1 1-1-1-1 1H6.663a3.5 3.5 0 0 1-3.163 2M2.5 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2" />
                                </svg>
                            </span>
                            <input class="form-control" id="input-password" name="password" type="password" placeholder="<?= lang('Login.password') ?>" aria-label="<?= lang('Login.password') ?>" aria-describedby="addon-password" <?php if (ENVIRONMENT == "testing") echo 'value="pointofsale"'; ?>>
                        </div>
                    <?php endif; ?>

                    <?php if ($gcaptchaEnabled): ?>
                        <script src="https://www.google.com/recaptcha/api.js"></script>
                        <div class="g-recaptcha mb-3" style="text-align: center;" data-sitekey="<?= esc($config['gcaptcha_site_key']) ?>"></div>
                    <?php endif; ?>
                </div>

                <div class="d-grid">
                    <button id="submit-button" class="btn btn-lg btn-primary" name="login-button" type="submit">
                        <?php if ($isNewInstall): ?>
                            <?= lang('Login.initialize') ?>
                        <?php elseif (!$isLatest): ?>
                            <?= lang('Module.migrate') ?>
                        <?php else: ?>
                            <?= lang('Login.go') ?>
                        <?php endif; ?>
                    </button>
                </div>
                <?= form_close() ?>
            </section>
        </div>
    </main>

    <footer class="d-flex justify-content-center flex-shrink-0 text-center">
        <div class="footer container-fluid bg-body rounded shadow p-3 mb-md-4 mx-md-3">
            <span class="text-primary">
                <svg height="1.25em" role="img" viewBox="0 0 308.57998 308.57997" xmlns="http://www.w3.org/2000/svg">
                    <title><?= 'Open Source Point of Sale ' . lang('Common.logo') ?></title>
                    <circle cx="154.28999" cy="154.28999" r="154.28999" fill="currentColor" />
                    <path fill="#fff" d="M154.88998 145.66999c-.03-1.26-.03-3.29.19-4.29 4.6-11.1 15.57-18.82 28.3-18.82h.41v58.3c0 .12-.03.78-.04.9-.54 16.46-14.01 29.7-30.59 29.7v27.08c21 0 39.17-11.27 49.29-28.07l.07-.11c2.9.45 5.86.75 8.9.75 31.95 0 57.81-26 57.81-57.81 0-30.87-24.37-56.46-55.1-57.81h-30.74c-17.18 0-32.61 7.64-43.22 19.63-10.59-11.92-25.86-19.59-43.02-19.59-31.86 0-57.77 25.91-57.77 57.77 0 31.86 25.91 57.77 57.77 57.77 31.86 0 57.77-25.91 57.77-57.77v-3.68c-.01.01-.02-3.31-.03-3.95zm-57.75 38.33c-16.92 0-30.69-13.77-30.69-30.69s13.77-30.69 30.69-30.69 30.69 13.77 30.69 30.69-13.77 30.69-30.69 30.69zm142.96-19.87c-4.33 11.64-15.57 19.9-28.7 19.9h-.54v-61.47h.54c13.13 0 24.37 8.26 28.7 19.9 1.35 3.25 2.03 6.91 2.03 10.83s-.67 7.59-2.03 10.84z" />
                </svg>
            </span>
            <span>Open Source Point of Sale</span>
        </div>
    </footer>

    <?php if (ENVIRONMENT == 'development' || get_cookie('debug') == 'true' || $request->getGet('debug') == 'true') : ?>
        <!-- inject:login:debug:js -->
        <script src="resources/js/jquery-12e87d2f3a.js"></script>
        <!-- endinject -->
    <?php else : ?>
        <!-- inject:login:prod:js -->
        <script src="resources/jquery-2c872dbe60.min.js"></script>
        <!-- endinject -->
    <?php endif; ?>
    <script>
        // @noinspection JSInitializingVariableWithUndefined
        const APP_STATE = {
            isNewInstall: <?= $isNewInstall ? 'true' : 'false' ?>,
            isLatest: <?= $isLatest ? 'true' : 'false' ?>,
            csrfToken: '<?= csrf_token() ?>',
            csrfHash: '<?= csrf_hash() ?>',
            migrateUrl: '<?= site_url('migrate') ?>',
            loginUrl: '<?= site_url('login') ?>',
            i18n: {
                welcome: <?= json_encode('تسجيل الدخول') ?>,
                initialize: <?= json_encode(lang('Login.initialize')) ?>,
                initializationRequired: <?= json_encode(lang('Login.initialization_required')) ?>,
                initializationMessage: <?= json_encode(lang('Login.initialization_message')) ?>,
                migrate: <?= json_encode(lang('Module.migrate')) ?>,
                go: <?= json_encode(lang('Login.go')) ?>,
                migrationRequired: <?= json_encode(lang('Login.migration_required')) ?>,
                migrationInitializing: <?= json_encode(lang('Login.migration_initializing')) ?>,
                migratingDatabase: <?= json_encode(lang('Login.migrating_database')) ?>,
                migrationRunning: <?= json_encode(lang('Login.migration_running')) ?>,
                migrationComplete: <?= json_encode(lang('Login.migration_complete')) ?>,
                migrationCompleteMigrate: <?= json_encode(lang('Login.migration_complete_migrate')) ?>,
                migrationCompleteLogin: <?= json_encode(lang('Login.migration_complete_login')) ?>,
                migrationFailed: <?= json_encode(lang('Login.migration_failed')) ?>,
                migrationErrorConnection: <?= json_encode(lang('Login.migration_error_connection')) ?>
            }
        };

        $(document).ready(function() {
            const $form = $('#login-form');
            const $heading = $('#form-heading');
            const $warning = $('#migration-warning');
            const $success = $('#migration-success');
            const $progress = $('#migration-progress');
            const $error = $('#migration-error');
            const $errorMessage = $('#migration-error-message');
            const $loginFields = $('#login-fields');
            const $submitButton = $('#submit-button');

            function showMigrationRequired() {
                if (APP_STATE.isNewInstall) {
                    $heading.text(APP_STATE.i18n.initializationRequired);
                    $submitButton.text(APP_STATE.i18n.initialize);
                    $loginFields.addClass('d-none');
                } else {
                    $heading.text(APP_STATE.i18n.migrationRequired);
                    $submitButton.text(APP_STATE.i18n.migrate);
                    $loginFields.removeClass('d-none');
                }
                $warning.removeClass('d-none');
                $success.addClass('d-none');
                $progress.addClass('d-none');
                $error.addClass('d-none');
            }

            function showMigrationProgress() {
                $warning.addClass('d-none');
                $success.addClass('d-none');
                $error.addClass('d-none');
                $loginFields.addClass('d-none');
                $progress.find('h3').text(APP_STATE.isNewInstall ? APP_STATE.i18n.migrationInitializing : APP_STATE.i18n.migratingDatabase);
                $progress.removeClass('d-none');
                $submitButton.prop('disabled', true);
            }

            function showMigrationSuccess() {
                $progress.addClass('d-none');
                $error.addClass('d-none');
                $warning.addClass('d-none');
                $success.find('strong').text(APP_STATE.isNewInstall ? APP_STATE.i18n.migrationComplete : APP_STATE.i18n.migrationCompleteMigrate);
                $success.removeClass('d-none');
                $heading.text(APP_STATE.i18n.welcome);
                $loginFields.removeClass('d-none');
                $submitButton.text(APP_STATE.i18n.go);
                $submitButton.prop('disabled', false);
            }

            function showMigrationError(message) {
                $progress.addClass('d-none');
                $success.addClass('d-none');
                $errorMessage.text(message);
                $error.removeClass('d-none');
                $warning.addClass('d-none');
                if (APP_STATE.isNewInstall) {
                    $loginFields.addClass('d-none');
                    $submitButton.text(APP_STATE.i18n.initialize);
                } else {
                    $loginFields.removeClass('d-none');
                    $submitButton.text(APP_STATE.i18n.migrate);
                }
                $submitButton.prop('disabled', false);
            }

            function showLoginForm() {
                $heading.text(APP_STATE.i18n.welcome);
                $warning.addClass('d-none');
                $progress.addClass('d-none');
                $error.addClass('d-none');
                $success.addClass('d-none');
                $loginFields.removeClass('d-none');
                $submitButton.text(APP_STATE.i18n.go);
            }

            if (!APP_STATE.isNewInstall && APP_STATE.isLatest) {
                showLoginForm();
            } else {
                showMigrationRequired();
            }

            $form.on('submit', function(e) {
                if (APP_STATE.isNewInstall || !APP_STATE.isLatest) {
                    e.preventDefault();

                    showMigrationProgress();

                    $.ajax({
                        url: APP_STATE.migrateUrl,
                        type: 'POST',
                        dataType: 'json',
                        timeout: 3600000,
                        data: {
                            [APP_STATE.csrfToken]: APP_STATE.csrfHash,
                            username: $('#input-username').val(),
                            password: $('#input-password').val(),
                        },
                        success: function(response) {
                            if (response.success) {
                                APP_STATE.isNewInstall = false;
                                APP_STATE.isLatest = true;
                                showMigrationSuccess();
                            } else {
                                showMigrationError(response.message || APP_STATE.i18n.migrationFailed);
                            }
                        },
                        error: function(xhr, status, error) {
                            let message = APP_STATE.i18n.migrationErrorConnection;
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                message = xhr.responseJSON.message;
                            }
                            showMigrationError(message);
                        }
                    });
                }
            });
        });
    </script>
</body>

</html>

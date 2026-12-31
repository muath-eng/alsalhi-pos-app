<?php
/**
 * @var string $dbVersion
 * @var array $config
 */

use Config\OSPOS;

?>

<form id="config_wrapper" class="form-horizontal">
    <p><?= lang('Config.server_notice') ?></p>

    <div id="issuetemplate">
        <div class="form-group form-group-sm">
            <label class="control-label col-xs-3 col-sm-2">General Info</label>
            <div class="text-left col-xs-9 col-sm-10">
                <?= lang('Config.ospos_info') . ':' ?>
                <?= esc(config('App')->application_version) ?> - <?= esc(substr(config(OSPOS::class)->commit_sha1, 0, 6)) ?><br>
                Language Code: <?= current_language_code() ?><br><br>
                <div id="timeerror"></div>
                Extensions & Modules:<br>
                <?php
                    echo "&#187; GD: ", extension_loaded('gd') ? '<span class="text-success">&#x2713 Enabled</span>' : '<span class="text-danger">&#x2717 Disabled</span>', '<br>';
                    echo "&#187; BC Math: ", extension_loaded('bcmath') ? '<span class="text-success">&#x2713 Enabled</span>' : '<span class="text-danger">&#x2717 Disabled</span>', '<br>';
                    echo "&#187; intl: ", extension_loaded('intl') ? '<span class="text-success">&#x2713 Enabled</span>' : '<span class="text-danger">&#x2717 Disabled</span>', '<br>';
                    echo "&#187; OpenSSL: ", extension_loaded('openssl') ? '<span class="text-success">&#x2713 Enabled</span>' : '<span class="text-danger">&#x2717 Disabled</span>', '<br>';
                    echo "&#187; Multibyte String: ", extension_loaded('mbstring') ? '<span class="text-success">&#x2713 Enabled</span>' : '<span class="text-danger">&#x2717 Disabled</span>', '<br>';
                    echo "&#187; cURL: ", extension_loaded('curl') ? '<span class="text-success">&#x2713 Enabled</span>' : '<span class="text-danger">&#x2717 Disabled</span>', '<br>';
                    echo "&#187; JSON: ", extension_loaded('json') ? '<span class="text-success">&#x2713 Enabled</span>' : '<span class="text-danger">&#x2717 Disabled</span>', '<br>';
                    echo "&#187; XML: ", extension_loaded('xml') ? '<span class="text-success">&#x2713 Enabled</span>' : '<span class="text-danger">&#x2717 Disabled</span>', '<br><br>';
                ?>
            </div>
        </div>

        <div class="form-group form-group-sm">
            <label class="control-label col-xs-3 col-sm-2">User Setup</label>
            <div class="text-left col-xs-9 col-sm-10">
                Browser:
                <?php
                /**
                 * @param string $userAgent
                 * @return string
                 */
                function getBrowserNameAndVersion(string $userAgent): string
                {
                    $browser = match (true) {
                        strpos($userAgent, 'Opera')   !== false || strpos($userAgent, 'OPR/') !== false => 'Opera',
                        strpos($userAgent, 'Edge')    !== false => 'Edge',
                        strpos($userAgent, 'Chrome')  !== false => 'Chrome',
                        strpos($userAgent, 'Safari')  !== false => 'Safari',
                        strpos($userAgent, 'Firefox') !== false => 'Firefox',
                        strpos($userAgent, 'MSIE')    !== false || strpos($userAgent, 'Trident/7') !== false => 'Internet Explorer',
                        default                       => 'Other',
                    };

                    $version = match ($browser) {
                        'Opera'             => preg_match('/(Opera|OPR)\/([0-9.]+)/', $userAgent, $matches) ? $matches[2] : '',
                        'Edge'              => preg_match('/Edge\/([0-9.]+)/', $userAgent, $matches) ? $matches[1] : '',
                        'Chrome'            => preg_match('/Chrome\/([0-9.]+)/', $userAgent, $matches) ? $matches[1] : '',
                        'Safari'            => preg_match('/Version\/([0-9.]+)/', $userAgent, $matches) ? $matches[1] : '',
                        'Firefox'           => preg_match('/Firefox\/([0-9.]+)/', $userAgent, $matches) ? $matches[1] : '',
                        'Internet Explorer' => preg_match('/(MSIE|rv:)([0-9.]+)/', $userAgent, $matches) ? $matches[2] : '',
                        default             => '',
                    };

                    return $browser . ($version ? ' ' . $version : '');
                }
                echo esc(getBrowserNameAndVersion($_SERVER['HTTP_USER_AGENT'] ?? ''));
                ?><br>
                Server Software: <?= esc($_SERVER['SERVER_SOFTWARE'] ?? '') ?><br>
                PHP Version: <?= PHP_VERSION ?><br>
                DB Version: <?= esc($dbVersion) ?><br>
                Server Port: <?= esc($_SERVER['SERVER_PORT'] ?? '') ?><br>
                OS: <?= php_uname('s') . ' ' . php_uname('r') ?><br><br>
            </div>
        </div>

        <div class="form-group form-group-sm">
            <label class="control-label col-xs-3 col-sm-2">صلاحيات الملفات</label>
            <div class="text-left col-xs-9 col-sm-10">
                <?php
                // A diagnostic must never prevent access to the rest of Settings.
                // Windows access checks are not equivalent to Unix permission bits.
                $checks = [
                    ['writable/logs', WRITEPATH . 'logs', true],
                    ['public/uploads', FCPATH . 'uploads', true],
                    ['public/uploads/item_pics', FCPATH . 'uploads/item_pics', true],
                    ['writable/uploads/importCustomers.csv', WRITEPATH . 'uploads/importCustomers.csv', false],
                ];
                foreach ($checks as [$label, $path, $directory]):
                    $present = $directory ? is_dir($path) : is_file($path);
                    $accessible = $present && ($directory ? is_writable($path) : is_readable($path));
                    $message = !$present
                        ? ($directory ? 'المجلد غير موجود أو غير متاح' : 'نموذج الاستيراد غير متاح')
                        : ($directory
                            ? ($accessible ? 'متاح للكتابة' : 'تعذّرت الكتابة')
                            : ($accessible ? 'متاح للقراءة' : 'تعذّرت القراءة'));
                    $detail = '';
                    $style = $accessible ? 'text-success' : 'text-danger';
                    if ($present && PHP_OS_FAMILY !== 'Windows') {
                        try {
                            $flags = fileperms($path);
                        } catch (\ErrorException $e) {
                            $flags = false;
                        }
                        if ($flags === false) {
                            $detail = 'تعذّر تحديد الصلاحيات';
                            $style = 'text-danger';
                        } else {
                            $mode = sprintf('%04o', $flags & 07777);
                            $detail = $mode;
                            if (!in_array($mode, $directory ? ['0750'] : ['0640', '0660'], true)) {
                                $detail .= ' · ' . lang('Config.security_issue');
                                $style = 'text-danger';
                            }
                        }
                    }
                ?>
                    <div><code dir="ltr"><?= esc($label) ?></code>
                    <span class="<?= $style ?>"><?= esc($message) ?></span>
                    <?php if ($detail !== ''): ?><span class="<?= $style ?>"><?= esc($detail) ?></span><?php endif ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</form>

<div class="row">
    <div class="col-xs-12 text-center">
        <br>
        <a class="copy" role="button" data-clipboard-action="copy" data-clipboard-target="#issuetemplate"><?= lang('Config.system_info_copy') ?></a> | <a href="https://github.com/opensourcepos/opensourcepos/issues/new?template=bug+report.yml" target="_blank"> <?= lang('Config.report_an_issue') ?></a>
        <script type="text/javascript">
            const clipboard = new ClipboardJS('.copy');

            clipboard.on('success', function(e) {
                document.getSelection().removeAllRanges();
                $.notify({
                    message: '<?= esc(lang('Config.system_info_copy_success'), 'js') ?>'
                }, {
                    type: 'success'
                });
            });

            clipboard.on('error', function(e) {
                $.notify({
                    message: '<?= esc(lang('Config.system_info_copy_error'), 'js') ?>'
                }, {
                    type: 'danger'
                });
            });

            const userTimezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
            const osTimezone = '<?= esc(!empty($config['timezone']) ? $config['timezone'] : date_default_timezone_get()) ?>';

            if (userTimezone !== osTimezone) {
                document.getElementById("timeerror").innerHTML = '<div><span class="text-danger"><?= lang('Config.timezone_error') ?></span><br><?= lang('Config.user_timezone') ?> <strong>' + userTimezone + '</strong><br><?= lang('Config.os_timezone') ?> <strong>' + osTimezone + '</strong></div><br>';
            }
        </script>
    </div>
</div>

<?php
// SPDX-FileCopyrightText: © 2026 Nfrastack <code@nfrastack.com>
//
// SPDX-License-Identifier: MIT

$cmd = $argv[1] ?? '';
if ($cmd === 'ensure-mjs') { exit(nfx_ensure_mjs($argv[2] ?? '')); }

function nfx_env(string $name, string $default = ''): string
{
    $v = getenv($name);
    return $v === false ? $default : $v;
}

function nfx_bool(string $name, bool $default = false): bool
{
    $v = getenv($name);
    if ($v === false) {
        return $default;
    }
    return filter_var($v, FILTER_VALIDATE_BOOLEAN);
}

function nfx_int(string $name, int $default = 0): int
{
    $v = getenv($name);
    if ($v === false || $v === '') {
        return $default;
    }
    return (int) $v;
}

function nfx_version_gt(string $ver1, string $ver2): bool
{
    $main1 = '';
    $main2 = '';
    if (preg_match('/^[0-9.]*/', $ver1, $m)) {
        $main1 = $m[0];
    }
    if (preg_match('/^[0-9.]*/', $ver2, $m)) {
        $main2 = $m[0];
    }
    $pre1 = substr($ver1, strlen($main1));
    $pre2 = substr($ver2, strlen($main2));
    if ($main1 !== $main2) {
        return version_compare($main1, $main2) > 0;
    }
    if ($pre1 === '' && $pre2 !== '') {
        return true;
    }
    if ($pre1 !== '' && $pre2 === '') {
        return false;
    }
    return version_compare($pre1, $pre2) > 0;
}

function nfx_cut3(string $ver): string
{
    $parts = explode('.', $ver);
    return implode('.', array_slice($parts, 0, 3));
}

function nfx_image_version(): string
{
    $versionFile = '/container/data/nextcloud/install/version.php';
    if (is_file($versionFile)) {
        $saved = error_reporting(0);
        include $versionFile;
        error_reporting($saved);
        if (isset($OC_Version) && is_array($OC_Version)) {
            return implode('.', $OC_Version);
        }
    }
    $logFile = '/container/build/nfrastack_nextcloud/build.log';
    if (is_file($logFile)) {
        $lines = file($logFile);
        if ($lines !== false) {
            foreach ($lines as $line) {
                if (preg_match('/ADD: Nextcloud (\S+)/', $line, $m)) {
                    return $m[1];
                }
            }
        }
    }
    return '';
}

function nfx_installed_version(): string
{
    $configFile = nfx_env('CONFIG_FILE');
    if ($configFile !== '' && is_file($configFile)) {
        $raw = file_get_contents($configFile);
        if ($raw !== false && preg_match("/'version'\s*=>\s*'([0-9][^']*)'/", $raw, $m)) {
            return $m[1];
        }
    }
    $userData = rtrim(nfx_env('USERDATA_PATH'), '/');
    $versionFile = $userData . '/.version';
    if ($userData !== '' && is_file($versionFile)) {
        $fh = fopen($versionFile, 'r');
        if ($fh !== false) {
            $line = fgets($fh);
            fclose($fh);
            if ($line !== false) {
                $first = preg_split('/\s+/', trim($line), 2);
                if (isset($first[0]) && $first[0] !== '') {
                    return $first[0];
                }
            }
        }
    }
    return '';
}

function nfx_config_merge(): int
{
    $configFile = nfx_env('CONFIG_FILE');
    if ($configFile === '') {
        fwrite(STDERR, "CONFIG_FILE not set\n");
        return 1;
    }
    $CONFIG = [];
    if (is_file($configFile)) {
        $saved = error_reporting(0);
        include $configFile;
        error_reporting($saved);
        if (!is_array($CONFIG)) {
            $CONFIG = [];
        }
    }

    $CONFIG['maintenance'] = false;
    $CONFIG['allow_user_to_change_display_name'] = nfx_bool('ENABLE_DISPLAY_NAME_CHANGE');
    $CONFIG['appcodechecker'] = nfx_bool('ENABLE_APP_CODE_CHECKER');
    $CONFIG['appstoreenabled'] = nfx_bool('ENABLE_APP_STORE');
    $CONFIG['auth.bruteforce.protection.enabled'] = nfx_bool('ENABLE_BRUTEFORCE_PROTECTION');
    $CONFIG['cache_chunk_gc_ttl'] = nfx_env('CACHE_CHUNK_GC_TTL');
    $CONFIG['cache_path'] = nfx_env('CACHE_PATH');
    $CONFIG['check_data_path_permissions'] = true;
    $CONFIG['check_for_working_htaccess'] = false;
    $CONFIG['check_for_working_wellknown_setup'] = nfx_bool('ENABLE_CHECK_WELLKNOWN');
    $CONFIG['cipher'] = nfx_env('CIPHER');
    $CONFIG['debug'] = nfx_bool('DEBUG_MODE');
    $CONFIG['default_language'] = nfx_env('DEFAULT_LANGUAGE');
    $CONFIG['default_locale'] = nfx_env('DEFAULT_LOCALE');
    $CONFIG['defaultapp'] = nfx_env('DEFAULT_APPLICATION');
    $CONFIG['default_phone_region'] = nfx_env('ISO_CODE');
    $CONFIG['enable_previews'] = nfx_bool('ENABLE_PREVIEWS');
    $CONFIG['filelocking.debug'] = nfx_bool('FILE_LOCKING_DEBUG');
    $CONFIG['filelocking.enabled'] = nfx_bool('ENABLE_FILE_LOCKING');
    $CONFIG['filesystem_check_changes'] = nfx_bool('ENABLE_FILESYSTEM_CHECK_CHANGES') ? 1 : 0;
    $CONFIG['force_language'] = nfx_env('FORCE_LANGUAGE');
    $CONFIG['force_locale'] = nfx_env('FORCE_LOCALE');
    $CONFIG['forwarded_for_headers'] = array('HTTP_X_FORWARDED', 'HTTP_FORWARDED_FOR', 'HTTP_X_FORWARDED_FOR');
    $CONFIG['hashingCost'] = nfx_int('HASHING_COST');
    $CONFIG['knowledgebaseenabled'] = nfx_bool('ENABLE_KNOWLEDGE_BASE');
    $CONFIG['ldapUserCleanupInterval'] = nfx_int('LDAP_CLEANUP_INTERVAL');
    $CONFIG['log_query'] = nfx_bool('ENABLE_LOG_QUERY');
    $CONFIG['log_type'] = 'file';
    $CONFIG['logdateformat'] = nfx_env('LOG_DATE_FORMAT');
    $CONFIG['logfile'] = rtrim(nfx_env('LOG_PATH'), '/') . '/' . nfx_env('LOG_FILE');
    $CONFIG['logfilemode'] = 0640;
    $CONFIG['login_form_autocomplete'] = nfx_bool('ENABLE_LOGIN_FORM_AUTOCOMPLETE');
    $CONFIG['loglevel'] = nfx_int('LOG_LEVEL');
    $CONFIG['logtimezone'] = nfx_env('LOG_TIMEZONE');
    $CONFIG['mail_domain'] = nfx_env('SMTP_DOMAIN');
    $CONFIG['mail_from_address'] = nfx_env('SMTP_FROM');
    $CONFIG['mail_send_plaintext_only'] = nfx_bool('SMTP_SEND_PLAINTEXT_ONLY');
    $CONFIG['mail_sendmailmode'] = 'smtp';
    $CONFIG['mail_smtpauth'] = nfx_bool('ENABLE_SMTP_AUTHENTICATION');
    $CONFIG['mail_smtpauthtype'] = nfx_env('SMTP_AUTHENTICATION_TYPE');
    $CONFIG['mail_smtpdebug'] = nfx_bool('SMTP_DEBUG');
    $CONFIG['mail_smtphost'] = nfx_env('SMTP_HOST');
    $CONFIG['mail_smtpmode'] = 'smtp';
    $CONFIG['mail_smtpname'] = nfx_env('SMTP_USER');
    $CONFIG['mail_smtppassword'] = nfx_env('SMTP_PASS');
    $CONFIG['mail_smtpport'] = nfx_int('SMTP_PORT');
    $CONFIG['mail_smtpsecure'] = nfx_env('SMTP_SECURE');
    $CONFIG['mail_smtptimeout'] = nfx_int('SMTP_TIMEOUT');
    $CONFIG['max_filesize_animated_gifs_public_sharing'] = nfx_int('ANIMATED_GIFS_MAX_FILESIZE');
    $CONFIG['mysql.utf8mb4'] = nfx_bool('ENABLE_MYSQL_UTF8MB4');
    $CONFIG['overwrite.cli.url'] = nfx_env('OVERWRITE_CLI_URL');
    $CONFIG['overwritehost'] = nfx_env('OVERWRITE_HOST');
    $CONFIG['overwriteprotocol'] = nfx_env('OVERWRITE_PROTOCOL');
    $CONFIG['part_file_in_storage'] = nfx_bool('ENABLE_PARTFILE_UPLOADS_STORAGE');
    $CONFIG['preview_libreoffice_path'] = '/usr/bin/libreoffice';
    $CONFIG['preview_max_filesize_image'] = 50;
    $CONFIG['preview_max_x'] = nfx_int('PREVIEW_MAX_X');
    $CONFIG['preview_max_y'] = nfx_int('PREVIEW_MAX_Y');
    $CONFIG['session_keepalive'] = nfx_bool('ENABLE_SESSION_KEEPALIVE');
    $CONFIG['share_folder'] = nfx_env('SHARE_FOLDER');
    $CONFIG['sharing.maxAutocompleteResults'] = nfx_int('SHARING_MAX_AUTOCOMPLETE_RESULTS');
    $CONFIG['sharing.minSearchStringLength'] = nfx_int('SHARING_MIN_SEARCHSTRING_LENGTH');
    $CONFIG['sharing.enable_share_accept'] = nfx_bool('SHARING_ENABLE_ACCEPT');
    $CONFIG['sharing.force_share_accept'] = nfx_bool('SHARING_FORCE_ACCEPT');
    $CONFIG['sharing.enable_share_mail'] = nfx_bool('SHARING_ENABLE_MAIL');
    $CONFIG['simpleSignUpLink.shown'] = nfx_bool('ENABLE_SIGN_UP');
    $CONFIG['skeletondirectory'] = nfx_env('SKELETON_PATH');
    $CONFIG['sort_groups_by_name'] = nfx_bool('SORT_GROUPS_BY_NAME');
    $CONFIG['sqlite.journal_mode'] = 'DELETE';
    $CONFIG['tempdirectory'] = nfx_env('TEMP_PATH');
    $CONFIG['theme'] = nfx_env('THEME');
    $CONFIG['token_auth_enforced'] = nfx_bool('ENABLE_TOKEN_AUTH_ENFORCED');
    $CONFIG['trashbin_retention_obligation'] = nfx_env('TRASHBIN_RETENTION');
    $CONFIG['updatechecker'] = true;
    $CONFIG['upgrade.disable-web'] = false;
    $CONFIG['versions_retention_obligation'] = nfx_env('VERSIONS_RETENTION');

    if (nfx_bool('ENABLE_CACHE')) {
        $CONFIG['memcache.local'] = '\OC\Memcache\APCu';
        $redisHost = nfx_env('REDIS_HOST');
        if ($redisHost !== '') {
            $CONFIG['memcache.distributed'] = '\OC\Memcache\Redis';
            $CONFIG['memcache.locking'] = '\OC\Memcache\Redis';
            $redis = array(
                'host' => $redisHost,
                'port' => nfx_int('REDIS_PORT'),
                'timeout' => 0.0,
            );
            $redisPass = nfx_env('REDIS_PASS');
            if ($redisPass !== '') {
                $redis['password'] = $redisPass;
            }
            $redis['dbindex'] = nfx_int('REDIS_DB');
            $CONFIG['redis'] = $redis;
        }
    }

    $content = "<?php\n" . '$CONFIG = ' . var_export($CONFIG, true) . ';';
    $tmp = $configFile . '.tmp.' . getmypid();
    if (file_put_contents($tmp, $content) === false) {
        fwrite(STDERR, "failed to write $tmp\n");
        return 1;
    }
    @chmod($tmp, 0640);
    if (!@rename($tmp, $configFile)) {
        @unlink($tmp);
        fwrite(STDERR, "failed to move $tmp to $configFile\n");
        return 1;
    }
    $user = nfx_env('NEXTCLOUD_USER');
    $group = nfx_env('NEXTCLOUD_GROUP');
    if ($user !== '') {
        @chown($configFile, $user);
    }
    if ($group !== '') {
        @chgrp($configFile, $group);
    }
    return 0;
}

function nfx_applist_diff(): int
{
    $pre = nfx_env('NCC_PRE');
    $post = nfx_env('NCC_POST');
    $enabled = function (string $raw): array {
        $parts = preg_split('/^Disabled:/m', $raw, 2);
        $section = $parts[0] ?? '';
        $apps = [];
        if (preg_match_all('/^\s*-\s+([^:]+):/m', $section, $m)) {
            foreach ($m[1] as $app) {
                $apps[trim($app)] = true;
            }
        }
        return $apps;
    };
    $preApps = $enabled($pre);
    $postApps = $enabled($post);
    $disabled = [];
    foreach ($preApps as $app => $_) {
        if (!isset($postApps[$app])) {
            $disabled[] = $app;
        }
    }
    if ($disabled) {
        echo implode("\n", $disabled) . "\n";
    }
    return 0;
}

function nfx_prepend_version(): int
{
    $userData = rtrim(nfx_env('USERDATA_PATH'), '/');
    $line = nfx_env('NCC_LINE');
    if ($userData === '' || $line === '') {
        fwrite(STDERR, "USERDATA_PATH or NCC_LINE not set\n");
        return 1;
    }
    $file = $userData . '/.version';
    $current = is_file($file) ? (string) file_get_contents($file) : '';
    $tmp = $file . '.tmp.' . getmypid();
    if (file_put_contents($tmp, $line . "\n" . $current) === false) {
        fwrite(STDERR, "failed to write $tmp\n");
        return 1;
    }
    $user = nfx_env('NEXTCLOUD_USER');
    $group = nfx_env('NEXTCLOUD_GROUP');
    if ($user !== '') {
        @chown($tmp, $user);
    }
    if ($group !== '') {
        @chgrp($tmp, $group);
    }
    if (!@rename($tmp, $file)) {
        @unlink($tmp);
        fwrite(STDERR, "failed to move $tmp to $file\n");
        return 1;
    }
    return 0;
}

$rc = 0;
switch ($cmd) {
    case 'image-version':
        echo nfx_image_version();
        break;
    case 'installed-version':
        echo nfx_installed_version();
        break;
    case 'version-gt':
        echo nfx_version_gt(nfx_env('NCC_VER1'), nfx_env('NCC_VER2')) ? '1' : '0';
        break;
    case 'release':
        echo nfx_cut3(nfx_env('NCC_VER'));
        break;
    case 'config-merge':
        $rc = nfx_config_merge();
        break;
    case 'applist-diff':
        $rc = nfx_applist_diff();
        break;
    case 'prepend-version':
        $rc = nfx_prepend_version();
        break;
    default:
        fwrite(STDERR, "unknown command: $cmd\n");
        $rc = 2;
        break;
}
exit($rc);

function nfx_ensure_mjs(string $file): int
{
    if ($file === '' || !is_file($file)) {
        return 0;
    }
    $lines = file($file, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        return 0;
    }
    foreach ($lines as $l) {
        if (preg_match('/^\s*application\/javascript\s+mjs;/', $l)) {
            return 0;
        }
    }
    $out = [];
    $inserted = false;
    foreach ($lines as $l) {
        $out[] = $l;
        if (!$inserted && preg_match('/^\s*application\/javascript\b.*\bjs;/', $l)) {
            $out[] = '    application/javascript                           mjs;';
            $inserted = true;
        }
    }
    if (!$inserted) {
        return 0;
    }
    file_put_contents($file, implode("\n", $out) . "\n");
    return 0;
}

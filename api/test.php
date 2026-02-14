<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$results = [
    'timestamp' => date('Y-m-d H:i:s'),
    'host_info' => [],
    'php' => [],
    'server' => [],
    'database' => [],
    'javascript' => [],
    'nodejs' => [],
    'python' => [],
    'features' => []
];

$results['php'] = testPHP();
$results['server'] = testServer();
$results['database'] = testDatabase();
$results['features'] = testFeatures();
$results['nodejs'] = testNodeJS();
$results['python'] = testPython();

echo json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

function testPHP() {
    $php = [];
    $php['version'] = PHP_VERSION;
    $php['version_int'] = (int)str_replace('.', '', PHP_VERSION);
    
    $required_extensions = ['curl', 'gd', 'mbstring', 'json', 'pdo', 'mysqli', 'xml', 'zip', 'openssl'];
    $optional_extensions = ['imagick', 'redis', 'memcached', 'apcu', 'bcmath', 'intl', 'soap', 'xsl', 'exif', 'ftp'];
    
    $php['extensions']['required'] = [];
    foreach ($required_extensions as $ext) {
        $loaded = extension_loaded($ext);
        $php['extensions']['required'][$ext] = [
            'loaded' => $loaded,
            'status' => $loaded ? 'supported' : 'unsupported'
        ];
    }
    
    $php['extensions']['optional'] = [];
    foreach ($optional_extensions as $ext) {
        $loaded = extension_loaded($ext);
        $php['extensions']['optional'][$ext] = [
            'loaded' => $loaded,
            'status' => $loaded ? 'supported' : 'unsupported'
        ];
    }
    
    $php['config'] = [
        'memory_limit' => ini_get('memory_limit'),
        'max_execution_time' => ini_get('max_execution_time'),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'display_errors' => ini_get('display_errors') ? true : false,
        'allow_url_fopen' => ini_get('allow_url_fopen') ? true : false,
        'allow_url_include' => ini_get('allow_url_include') ? true : false,
        'fsockopen' => function_exists('fsockopen') ? true : false,
        'curl' => function_exists('curl_init') ? true : false
    ];
    
    return $php;
}

function testServer() {
    $server = [];
    
    $server['software'] = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
    $server['os'] = PHP_OS;
    $server['document_root'] = $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown';
    $server['temp_dir'] = sys_get_temp_dir();
    $server['cwd'] = getcwd();
    
    if (strpos($server['software'], 'Apache') !== false) {
        $server['type'] = 'Apache';
    } elseif (strpos($server['software'], 'nginx') !== false) {
        $server['type'] = 'Nginx';
    } elseif (strpos($server['software'], 'LiteSpeed') !== false) {
        $server['type'] = 'LiteSpeed';
    } else {
        $server['type'] = 'Unknown';
    }
    
    $server['php_sapi'] = php_sapi_name();
    
    return $server;
}

function testDatabase() {
    $db = [];
    
    $db['mysqli']['supported'] = function_exists('mysqli_connect');
    $db['pdo_mysql']['supported'] = extension_loaded('pdo_mysql');
    $db['pdo_pgsql']['supported'] = extension_loaded('pdo_pgsql');
    $db['pdo_sqlite']['supported'] = extension_loaded('pdo_sqlite');
    $db['postgres']['supported'] = function_exists('pg_connect');
    
    foreach ($db as $key => &$value) {
        $value['status'] = $value['supported'] ? 'supported' : 'unsupported';
    }
    
    return $db;
}

function testFeatures() {
    $features = [];
    
    $features['https']['supported'] = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
                                        ($_SERVER['SERVER_PORT'] ?? 80) == 443;
    
    $features['ssl']['supported'] = defined('OPENSSL_VERSION_TEXT');
    $features['openssl_version'] = defined('OPENSSL_VERSION_TEXT') ? OPENSSL_VERSION_TEXT : 'N/A';
    
    $features['gzip']['supported'] = ini_get('zlib.output_compression') || 
                                      in_array('gzip', ob_list_handlers()) ||
                                      (function_exists('ini_get') && ini_get('zlib.output_compression'));
    
    $http_protocol = $_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1';
    $features['http2']['supported'] = strpos($http_protocol, '2') !== false;
    
    $features['cron']['detected'] = is_writable('/etc/cron.d') || 
                                    file_exists('/var/spool/cron') ||
                                    file_exists('/var/spool/cron/crontabs');
    
    $features['mail']['supported'] = function_exists('mail');
    
    $features['sendmail_path'] = ini_get('sendmail_path');
    $features['smtp']['supported'] = !empty($features['sendmail_path']) || 
                                     ini_get('SMTP') || 
                                     function_exists('fsockopen');
    
    return $features;
}

function testNodeJS() {
    $node = [];
    $node['available'] = false;
    $node['version'] = 'Not detected';
    
    if (function_exists('exec') && !ini_get('disable_functions')) {
        @exec('node --version 2>/dev/null', $nodeOutput, $nodeResult);
        if ($nodeResult === 0 && !empty($nodeOutput)) {
            $node['available'] = true;
            $node['version'] = trim($nodeOutput[0]);
            
            @exec('npm --version 2>/dev/null', $npmOutput, $npmResult);
            $node['npm_available'] = ($npmResult === 0);
            $node['npm_version'] = $npmResult === 0 ? trim($npmOutput[0]) : 'Not detected';
            
            @exec('npx --version 2>/dev/null', $npxOutput, $npxResult);
            $node['npx_available'] = ($npxResult === 0);
        }
    }
    
    $node['status'] = $node['available'] ? 'supported' : 'unsupported';
    
    return $node;
}

function testPython() {
    $python = [];
    $python['available'] = false;
    $python['version'] = 'Not detected';
    
    if (function_exists('exec') && !ini_get('disable_functions')) {
        @exec('python3 --version 2>/dev/null', $py3Output, $py3Result);
        if ($py3Result === 0 && !empty($py3Output)) {
            $python['available'] = true;
            $python['version'] = trim(implode(' ', $py3Output));
            $python['python3'] = true;
            
            @exec('pip3 --version 2>/dev/null', $pipOutput, $pipResult);
            $python['pip_available'] = ($pipResult === 0);
            $python['pip_version'] = $pipResult === 0 ? trim($pipOutput[0]) : 'Not detected';
        } else {
            @exec('python --version 2>/dev/null', $pyOutput, $pyResult);
            if ($pyResult === 0 && !empty($pyOutput)) {
                $python['available'] = true;
                $python['version'] = trim(implode(' ', $pyOutput));
                $python['python2'] = true;
                
                @exec('pip --version 2>/dev/null', $pipOutput, $pipResult);
                $python['pip_available'] = ($pipResult === 0);
                $python['pip_version'] = $pipResult === 0 ? trim($pipOutput[0]) : 'Not detected';
            }
        }
    }
    
    $python['status'] = $python['available'] ? 'supported' : 'unsupported';
    
    return $python;
}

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
$results['recommendations'] = generateRecommendations($results);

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

function generateRecommendations($results) {
    $recs = [
        'overall_score' => 0,
        'overall_grade' => 'F',
        'strengths' => [],
        'weaknesses' => [],
        'recommended_technologies' => [],
        'priorities' => [],
        'use_cases' => [],
        'warnings' => []
    ];
    
    $score = 0;
    $maxScore = 100;
    
    $phpVer = (float)$results['php']['version'];
    if ($phpVer >= 8.2) $score += 20;
    elseif ($phpVer >= 8.1) $score += 17;
    elseif ($phpVer >= 8.0) $score += 14;
    elseif ($phpVer >= 7.4) $score += 10;
    elseif ($phpVer >= 7.3) $score += 7;
    else $score += 3;
    
    if ($phpVer >= 8.1) {
        $recs['strengths'][] = 'Modern PHP 8.1+ verzió - Használj attribútumokat, readonly properties, enum-okat';
    } elseif ($phpVer >= 8.0) {
        $recs['strengths'][] = 'PHP 8.0 elérhető - Használj named arguments, match expression-t';
    } elseif ($phpVer >= 7.4) {
        $recs['strengths'][] = 'PHP 7.4 támogatott - Használhatsz arrow functions-t';
    } else {
        $recs['weaknesses'][] = 'Elavult PHP verzió - Frissíts legalább 7.4-re';
        $recs['warnings'][] = 'Biztonsági kockázat: a PHP verzió nem kap már frissítéseket';
    }
    
    $requiredExt = $results['php']['extensions']['required'];
    $loadedRequired = count(array_filter($requiredExt, fn($e) => $e['loaded']));
    $score += ($loadedRequired / count($requiredExt)) * 15;
    
    if ($loadedRequired === count($requiredExt)) {
        $recs['strengths'][] = 'Minden kötelező PHP bővítmény telepítve';
        $recs['recommended_technologies'][] = 'WordPress, Laravel, Symfony, CodeIgniter - bármely népszerű PHP keretrendszer';
    } else {
        $missing = array_keys(array_filter($requiredExt, fn($e) => !$e['loaded']));
        $recs['weaknesses'][] = 'Hiányzó bővítmények: ' . implode(', ', $missing);
    }
    
    $optionalExt = $results['php']['extensions']['optional'];
    if (!empty($optionalExt['imagick']['loaded'])) {
        $recs['strengths'][] = 'ImageMagick támogatás - Kiváló képfeldolgozáshoz';
        $recs['recommended_technologies'][] = 'Képgenerálás, thumbnail készítés, grafikonok (Chart.js, Intervention Image)';
    }
    if (!empty($optionalExt['redis']['loaded']) || !empty($optionalExt['memcached']['loaded'])) {
        $recs['strengths'][] = 'Cache bővítmény elérhető (Redis/Memcached)';
        $recs['recommended_technologies'][] = 'Laravel cache, session store, valós idejű alkalmazások';
        $recs['priorities'][] = 'Implementálj caching réteget a teljesítményhez';
    }
    if (!empty($optionalExt['bcmath']['loaded'])) {
        $recs['recommended_technologies'][] = 'Precíz számítások (pénzügyi alkalmazások, fizetésintegráció)';
    }
    
    $db = $results['database'];
    if (!empty($db['pdo_mysql']['supported']) || !empty($db['mysqli']['supported'])) {
        $score += 12;
        $recs['strengths'][] = 'MySQL/MariaDB támogatás';
        $recs['recommended_technologies'][] = 'WordPress, Magento, bármely MySQL-alapú alkalmazás';
        if (!empty($db['pdo_mysql']['supported'])) {
            $recs['recommended_technologies'][] = 'PDO használata az adatbázis műveletekhez (biztonságosabb)';
        }
    }
    if (!empty($db['pdo_pgsql']['supported'])) {
        $score += 10;
        $recs['strengths'][] = 'PostgreSQL támogatás - Komplex adatkezeléshez';
        $recs['recommended_technologies'][] = 'Laravel (PostgreSQL), Django, Rails - ha PostgreSQL preferált';
    }
    if (!empty($db['pdo_sqlite']['supported'])) {
        $score += 5;
        $recs['recommended_technologies'][] = 'Kis alkalmazások, prototípusok SQLite-dal';
    }
    if (!$db['pdo_mysql']['supported'] && !$db['mysqli']['supported']) {
        $recs['weaknesses'][] = 'Nincs MySQL támogatás - Korlátozott az alkalmazásválasztás';
    }
    
    $node = $results['nodejs'];
    if ($node['available']) {
        $score += 15;
        $recs['strengths'][] = "Node.js elérhető ({$node['version']})";
        $recs['recommended_technologies'][] = 'Express.js, NestJS, API backend';
        $recs['recommended_technologies'][] = 'Real-time alkalmazások (Socket.io, WebSocket)';
        $recs['recommended_technologies'][] = 'Serverless funkciók, Lambda style functions';
        $recs['priorities'][] = 'Építs API-t Node.js-szel a gyorsabb válaszidőkért';
        if (!empty($node['npm_available'])) {
            $recs['strengths'][] = 'NPM package manager elérhető';
        }
    }
    
    $python = $results['python'];
    if ($python['available']) {
        $score += 12;
        $pyVer = $python['version'];
        $recs['strengths'][] = "Python elérhető ($pyVer)";
        if (strpos($pyVer, '3.1') !== false || (strpos($pyVer, '3.') !== false && strpos($pyVer, '3.0') === false)) {
            $recs['recommended_technologies'][] = 'Django, Flask - modern web alkalmazások';
            $recs['recommended_technologies'][] = 'FastAPI - gyors API fejlesztés';
            $recs['recommended_technologies'][] = 'Data science, ML integráció (TensorFlow, PyTorch)';
        }
        if (!empty($python['pip_available'])) {
            $recs['strengths'][] = 'Pip package manager elérhető';
        }
    }
    
    $features = $results['features'];
    if (!empty($features['https']['supported'])) {
        $score += 8;
        $recs['strengths'][] = 'HTTPS támogatás - Biztonságos kapcsolat';
        $recs['priorities'][] = 'Kényszerítsd a HTTPS használatát (.htaccess, nginx config)';
    } else {
        $recs['weaknesses'][] = 'Nincs HTTPS konfigurálva';
        $recs['warnings'][] = 'SSL tanúsítvány beállítása szükséges (Let\'s Encrypt)';
    }
    
    if (!empty($features['http2']['supported'])) {
        $score += 8;
        $recs['strengths'][] = 'HTTP/2 támogatás - Gyorsabb oldalbetöltés';
    }
    
    if (!empty($features['gzip']['supported'])) {
        $score += 5;
        $recs['strengths'][] = 'GZIP tömörítés engedélyezve';
    }
    
    if (!empty($features['cron']['detected'])) {
        $score += 5;
        $recs['strengths'][] = 'Cron elérhető - Ütemezett feladatokhoz';
        $recs['recommended_technologies'][] = 'Email küldés, backup, cache tisztítás ütemezése';
    }
    
    if (!empty($features['mail']['supported']) || !empty($features['smtp']['supported'])) {
        $score += 5;
        $recs['strengths'][] = 'Email támogatás';
        $recs['recommended_technologies'][] = 'Newsletter, user registration, password reset';
    } else {
        $recs['warnings'][] = 'Email funkció nem elérhető - külső SMTP szükséges (pl. SendGrid, Mailgun)';
    }
    
    $phpConfig = $results['php']['config'];
    $memory = $phpConfig['memory_limit'];
    $execTime = $phpConfig['max_execution_time'];
    $uploadSize = $phpConfig['upload_max_filesize'];
    
    $memValue = (int)$memory;
    if (strpos($memory, 'G') !== false) $memValue *= 1024;
    
    if ($memValue >= 256) {
        $score += 5;
        $recs['strengths'][] = "Bőséges memória limit ($memory)";
        $recs['recommended_technologies'][] = 'Nagy alkalmazások, komplex feldolgozás';
    } elseif ($memValue >= 128) {
        $score += 3;
        $recs['strengths'][] = "Megfelelő memória limit ($memory)";
    } elseif ($memValue < 64) {
        $recs['weaknesses'][] = "Alacsony memória limit ($memory) - korlátozza az alkalmazást";
        $recs['warnings'][] = 'Memory limit emelése szükséges lehet nagyobb alkalmazásokhoz';
    }
    
    if ($execTime >= 300) {
        $score += 3;
        $recs['strengths'][] = "Hosszú execution time ($execTime s) - háttérben futó feladatokhoz";
    } elseif ($execTime < 30) {
        $recs['warnings'][] = "Alacsony max execution time ($execTime s) - hosszú folyamatokhoz cron javasolt";
    }
    
    $uploadValue = (int)$uploadSize;
    if (strpos($uploadSize, 'M') !== false) $uploadValue = $uploadValue;
    elseif (strpos($uploadSize, 'G') !== false) $uploadValue *= 1024;
    
    if ($uploadValue >= 64) {
        $score += 3;
        $recs['strengths'][] = "Nagy fájl feltöltés támogatott ($uploadSize)";
    }
    
    $serverType = $results['server']['type'];
    if ($serverType === 'Apache') {
        $score += 5;
        $recs['strengths'][] = 'Apache szerver - .htaccess támogatás, rugalmas konfiguráció';
        $recs['recommended_technologies'][] = 'WordPress, Laravel (ottisan) - egyszerű .htaccess rewrite';
    } elseif ($serverType === 'Nginx') {
        $score += 7;
        $recs['strengths'][] = 'Nginx szerver - Kiváló teljesítmény, alacsony memória';
        $recs['recommended_technologies'][] = 'High-traffic alkalmazások, API-k';
        $recs['priorities'][] = 'Nginx + PHP-FPM konfiguráció optimalizálása';
    } elseif ($serverType === 'LiteSpeed') {
        $score += 8;
        $recs['strengths'][] = 'LiteSpeed - Apache kompatibilitás, kiváló teljesítmény';
        $recs['recommended_technologies'][] = 'WordPress (LSCache), e-commerce oldalak';
    }
    
    $js = $results['javascript'];
    $jsScore = 0;
    if (!empty($js['fetch']['supported'])) $jsScore += 2;
    if (!empty($js['localStorage']['supported'])) $jsScore += 2;
    if (!empty($js['webSocket']['supported'])) $jsScore += 3;
    if (!empty($js['serviceWorker']['supported'])) $jsScore += 3;
    $score += $jsScore;
    
    if ($jsScore >= 6) {
        $recs['strengths'][] = 'Modern JavaScript API-k támogatottak';
        $recs['recommended_technologies'][] = 'React, Vue, Angular - modern SPA keretrendszerek';
        if (!empty($js['serviceWorker']['supported'])) {
            $recs['recommended_technologies'][] = 'PWA (Progressive Web App) fejlesztés';
        }
    }
    
    if ($score >= 85) {
        $recs['overall_grade'] = 'A';
        $recs['use_cases'][] = 'Professzionális web alkalmazások';
        $recs['use_cases'][] = 'E-commerce megoldások';
        $recs['use_cases'][] = 'High-traffic oldalak';
    } elseif ($score >= 70) {
        $recs['overall_grade'] = 'B';
        $recs['use_cases'][] = 'Blog, portfólió oldalak';
        $recs['use_cases'][] = 'Kis-közepes web alkalmazások';
        $recs['use_cases'][] = 'WordPress oldalak';
    } elseif ($score >= 55) {
        $recs['overall_grade'] = 'C';
        $recs['use_cases'][] = 'Egyszerű web oldalak';
        $recs['use_cases'][] = 'Landing page-ek';
    } elseif ($score >= 40) {
        $recs['overall_grade'] = 'D';
        $recs['use_cases'][] = 'Alapvető web prezentációk';
        $recs['warnings'][] = 'Fejlesztés előtt javasolt a tárhely paramétereinek javítása';
    } else {
        $recs['overall_grade'] = 'F';
        $recs['use_cases'][] = 'Statikus HTML oldalak';
        $recs['warnings'][] = 'Javasolt másik tárhely szolgáltató választása';
    }
    
    $recs['overall_score'] = min(100, $score);
    
    if (empty($recs['strengths'])) {
        $recs['strengths'][] = 'Alapvető PHP futtatás elérhető';
    }
    
    if (empty($recs['recommended_technologies'])) {
        $recs['recommended_technologies'][] = 'Statikus web oldalak';
        $recs['recommended_technologies'][] = 'Egyszerű HTML/CSS/JS';
    }
    
    return $recs;
}

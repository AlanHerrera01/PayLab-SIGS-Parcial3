<?php
function config_value($key, $default = null)
{
    static $config = null;
    if ($config === null) {
        $config = require dirname(__DIR__) . '/config.php';
    }
    return isset($config[$key]) ? $config[$key] : $default;
}

function db()
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . config_value('db_host') . ';dbname=' . config_value('db_name') . ';charset=' . config_value('db_charset', 'utf8');
    $pdo = new PDO($dsn, config_value('db_user'), config_value('db_pass'), array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ));
    return $pdo;
}

function ad_db()
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . config_value('db_host') . ';dbname=' . config_value('ad_db_name', 'mini_ad_rrhh') . ';charset=' . config_value('db_charset', 'utf8');
    $pdo = new PDO($dsn, config_value('db_user'), config_value('db_pass'), array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ));
    return $pdo;
}

function fetch_one($sql, $params = array())
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ? $row : null;
}

function fetch_ad_one($sql, $params = array())
{
    $stmt = ad_db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ? $row : null;
}

function fetch_ad_all($sql, $params = array())
{
    $stmt = ad_db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function fetch_all($sql, $params = array())
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function execute_sql($sql, $params = array())
{
    $stmt = db()->prepare($sql);
    return $stmt->execute($params);
}

function app_setting($key, $default = null)
{
    try {
        $row = fetch_one('SELECT setting_value FROM app_settings WHERE setting_key = ?', array($key));
        return $row ? $row['setting_value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

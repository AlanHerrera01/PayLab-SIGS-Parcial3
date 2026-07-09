<?php
function config_value($key, $default = null)
{
    static $config = null;
    if ($config === null) {
        $config = require dirname(__DIR__) . '/config.php';
    }
    return isset($config[$key]) ? $config[$key] : $default;
}

function make_pdo($db_name)
{
    $dsn = 'mysql:host=' . config_value('db_host') . ';dbname=' . $db_name . ';charset=' . config_value('db_charset', 'utf8');
    return new PDO($dsn, config_value('db_user'), config_value('db_pass'), array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ));
}

function ad_db()
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = make_pdo(config_value('ad_db_name', 'mini_ad_rrhh'));
    }
    return $pdo;
}

function paylab_db()
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = make_pdo(config_value('paylab_db_name', 'paylab'));
    }
    return $pdo;
}

function ad_fetch_one($sql, $params = array())
{
    $stmt = ad_db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ? $row : null;
}

function ad_fetch_all($sql, $params = array())
{
    $stmt = ad_db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function ad_execute($sql, $params = array())
{
    $stmt = ad_db()->prepare($sql);
    return $stmt->execute($params);
}

function paylab_fetch_one($sql, $params = array())
{
    $stmt = paylab_db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ? $row : null;
}

function paylab_fetch_all($sql, $params = array())
{
    $stmt = paylab_db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function paylab_execute($sql, $params = array())
{
    $stmt = paylab_db()->prepare($sql);
    return $stmt->execute($params);
}


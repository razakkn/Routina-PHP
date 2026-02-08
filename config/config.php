<?php
$env = getenv('APP_ENV') ?: getenv('ROUTINA_ENV') ?: 'prod';
$env = strtolower(trim($env));
$base = __DIR__;

$configFile = $base . DIRECTORY_SEPARATOR . "config.$env.php";
if (!is_file($configFile)) {
    throw new RuntimeException("Missing config file for env '$env': $configFile");
}

$config = require $configFile;

$local = $base . DIRECTORY_SEPARATOR . 'config.local.php';
if (is_file($local)) {
    $localConfig = require $local;
    if (is_array($localConfig)) {
        $config = array_replace_recursive($config, $localConfig);
    }
}

return $config;

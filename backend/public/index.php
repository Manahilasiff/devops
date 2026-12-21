<?php

declare(strict_types=1);

// Front controller: every request ends up here (see docker/apache.conf).

use Nids\AnalysisStore;
use Nids\App;
use Nids\Config;
use Nids\CsvValidator;
use Nids\MlClient;
use Nids\Request;

require __DIR__ . '/../vendor/autoload.php';

$config = Config::fromEnvironment();
$app = new App(
    $config,
    new MlClient($config->mlServiceUrl),
    new AnalysisStore($config->storageDir),
    CsvValidator::fromFile(__DIR__ . '/../config/features.json'),
);

$app->handle(Request::fromGlobals())->send();

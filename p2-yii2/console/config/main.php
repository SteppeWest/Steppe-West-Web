<?php

$params = array_merge(
	require __DIR__ . '/../../common/config/params.php',
	require __DIR__ . '/../../common/config/params-local.php',
	require __DIR__ . '/params.php',
	require __DIR__ . '/params-local.php'
);

$config = [
	'id' => 'app-console',
	'basePath' => dirname(__DIR__),
	'bootstrap' => ['log'],
	'controllerNamespace' => 'console\controllers',
	'aliases' => [
		'@bower' => '@vendor/bower-asset',
		'@npm'   => '@vendor/npm-asset',
	],
	'controllerMap' => [
		'migrate' => [
			'class' => \yii\console\controllers\MigrateController::class,
			'migrationPath' => [
				'@app/migrations',
				'@yii/rbac/migrations', // Just in case you forgot to run it on console (see next note)
			],
			'migrationNamespaces' => [
				'Da\User\Migration',
			],
		],
		'fixture' => [
			'class' => \yii\console\controllers\FixtureController::class,
			'namespace' => 'common\fixtures',
		  ],
	],
	'components' => [
		'log' => [
			'targets' => [
				[
					'class' => \yii\log\FileTarget::class,
					'levels' => ['error', 'warning'],
				],
			],
		],
	],
	'params' => $params,
];

return \yii\helpers\ArrayHelper::merge(
	$config,
	require __DIR__ . '/../../vendor/p2made/p2y2-contacts/config/console-demo.php'
);

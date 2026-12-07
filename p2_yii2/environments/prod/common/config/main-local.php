<?php
/**
 * app/common/config/main-local.php
 */

// This file runs either in environments/{dev,prod}/common/config or common/config.
$projectRoot = basename(dirname(__DIR__, 3)) === 'environments'
	? dirname(__DIR__, 5)
	: dirname(__DIR__, 3);
$loadDatabase = require $projectRoot . '/p2_yii2/common/config/private-db.php';
return [
	'components' => [
		'db' => $loadDatabase('prod'),
		'mailer' => [
			'class' => \yii\symfonymailer\Mailer::class,
			'viewPath' => '@common/mail',
			// send all mails to a file by default.
			'useFileTransport' => true,
			// You have to set
			//
			// 'useFileTransport' => false,
			//
			// and configure a transport for the mailer to send real emails.
			//
			// SMTP server example:
			//    'transport' => [
			//        'scheme' => 'smtps',
			//        'host' => '',
			//        'username' => '',
			//        'password' => '',
			//        'port' => 465,
			//        'dsn' => 'native://default',
			//    ],
			//
			// DSN example:
			//    'transport' => [
			//        'dsn' => 'smtp://user:pass@smtp.example.com:25',
			//    ],
			//
			// See: https://symfony.com/doc/current/mailer.html#using-built-in-transports
			// Or if you use a 3rd party service, see:
			// https://symfony.com/doc/current/mailer.html#using-a-3rd-party-transport
		],
	],
];

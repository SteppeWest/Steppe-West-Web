<?php
/**
 * app/common/config/main-local.php
 */
return [
	'components' => [
		'db' => [
			'class' => \yii\db\Connection::class,
			//'class' => 'yii\db\Connection',
			'dsn' => 'mysql:host=localhost;dbname=u746306670_sw_v2',
			'username' => 'u746306670_sw_v2',
			'password' => 'rhrVEzbLKV53qbv7C2cvqfRZY3SrqXHP',
			//'dsn' => 'mysql:host=localhost;dbname=u746306670_sw',
			//'username' => 'u746306670_sw',
			//'password' => 'f3BXp3gaQxU9s2xBw7ft789TuEA8Bw6m',
			'charset' => 'utf8mb4',
			'tablePrefix' => 'sw_',
		],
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

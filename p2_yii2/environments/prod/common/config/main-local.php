<?php

return [
	'components' => [
		'db' => [
			'class' => \yii\db\Connection::class,
			'dsn' => 'mysql:host=localhost;dbname=yii2advanced',
			'username' => 'root',
			'password' => '',
			'charset' => 'utf8mb4',
			'tablePrefix' => 'sw_',
		],
		'mailer' => [
			'class' => \yii\symfonymailer\Mailer::class,
			'viewPath' => '@common/mail',
		],
	],
];

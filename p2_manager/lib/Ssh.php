#!/usr/bin/env php
<?php
// p2_manager/lib/Ssh.php

class Ssh
{
	/**
	 * Run a command locally or remotely.
	 *
	 * @param string $cmd            The shell command to run.
	 * @param bool   $remote         If true, run over SSH; otherwise run locally.
	 * @param string $remoteDir      Working dir on the remote host (relative to home).
	 * @param bool   $allocateTty    Whether to allocate a TTY (-t) for ANSI colours.
	 * @return int                   Exit code.
	 */
	public static function run(string $cmd, bool $remote = false, ?string $remoteDir = null, bool $allocateTty = true): int
	{
		if ($remote) {
			passthru(self::command($cmd, $remoteDir, $allocateTty), $code);
		} else {
			passthru($cmd, $code);
		}
		return $code;
	}

	/** Build one quoted SSH command without opening a connection. */
	public static function command(string $cmd, ?string $remoteDir = null, bool $allocateTty = true): string
	{
		require_once __DIR__ . '/Credentials.php';
		Credentials::load();
		if (!defined('SSH_ALIAS') || !is_string(SSH_ALIAS) || SSH_ALIAS === '' || str_starts_with(SSH_ALIAS, '-')) {
			throw new RuntimeException('Configure a valid SSH_ALIAS.');
		}
		$remoteDir ??= defined('SSH_REMOTE_DIR') ? SSH_REMOTE_DIR : '';
		if (str_starts_with($remoteDir, '~/')) $remoteDir = substr($remoteDir, 2);
		$parts = explode('/', trim($remoteDir, '/'));
		if ($remoteDir === '' || $remoteDir === '/' || in_array('..', $parts, true)
			|| in_array('.', $parts, true) || preg_match('/[\\x00-\\x1f]/', $remoteDir)) {
			throw new RuntimeException('Configure a specific remote project directory, not the home/root directory.');
		}
		$directory = str_starts_with($remoteDir, '/')
			? escapeshellarg($remoteDir)
			: '"$HOME"/' . escapeshellarg($remoteDir);
		$ssh = 'ssh' . ($allocateTty ? ' -t' : '');
		if (defined('SSH_PORT')) {
			$port = filter_var(SSH_PORT, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
			if ($port === false) throw new RuntimeException('Invalid SSH_PORT.');
			$ssh .= ' -p ' . $port;
		}
		return $ssh . ' -- ' . escapeshellarg(SSH_ALIAS) . ' '
			. escapeshellarg('cd ' . $directory . ' && ' . $cmd);
	}

	/**
	 * Copy a file from remote to local via scp.
	 *
	 * @param string $remotePath   Path on the remote host (with ~/ or absolute).
	 * @param string $localPath    Destination on local filesystem.
	 * @return int                 Exit code.
	 */
	public static function scpGet(string $remotePath, string $localPath): int
	{
		require_once __DIR__ . '/Credentials.php'; Credentials::load();
		$scp = sprintf(
			'scp %s:%s %s',
			SSH_ALIAS,
			escapeshellarg($remotePath),
			escapeshellarg($localPath)
		);
		passthru($scp, $code);
		return $code;
	}
}

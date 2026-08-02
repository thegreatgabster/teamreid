<?php
declare(strict_types=1);

/**
 * The single PDO handle for the whole site. Every query goes through here.
 *
 * The database deliberately lives in data/, a sibling of the webroot, so it is
 * unreachable over HTTP no matter what Apache is configured to do.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $path = dirname(__DIR__) . '/data/teamreid.sqlite';
    if (!file_exists($path)) {
        throw new RuntimeException("Database missing at $path — run bin/init-db.sh");
    }

    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    // WAL lets reads continue while someone else is writing — the difference
    // between a snappy site and one that stalls when two friends click at once.
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');

    return $pdo;
}

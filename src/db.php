<?php
declare(strict_types=1);

/**
 * The single PDO handle for the whole site. Every query goes through here.
 *
 * The database deliberately lives in data/, a sibling of the webroot, so it is
 * unreachable over HTTP no matter what Apache is configured to do. It is
 * created on first use and kept up to date by migrate().
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $pdo = new PDO('sqlite:' . dirname(__DIR__) . '/data/teamreid.sqlite', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    // WAL lets reads continue while someone else is writing — the difference
    // between a snappy site and one that stalls when two friends click at once.
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');

    migrate($pdo);
    return $pdo;
}

/**
 * Apply any db/migrations/NNN_*.sql newer than the database, oldest first.
 * The database remembers the last one it ran in PRAGMA user_version, so each
 * file runs exactly once. All pending files run in one transaction: if any
 * fails, nothing changes and the error goes to the Apache log.
 */
function migrate(PDO $pdo): void
{
    $files = glob(dirname(__DIR__) . '/db/migrations/*.sql');
    sort($files);
    $latest = $files ? (int) basename(end($files)) : 0;

    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() >= $latest) {
        return; // the common case: one integer read, nothing to do
    }

    $pdo->exec('BEGIN IMMEDIATE'); // a second request waits here until we finish
    try {
        $current = (int) $pdo->query('PRAGMA user_version')->fetchColumn(); // re-check under the lock
        foreach ($files as $file) {
            $number = (int) basename($file);
            if ($number > $current) {
                $pdo->exec(file_get_contents($file));
                $pdo->exec("PRAGMA user_version = $number");
            }
        }
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }
}

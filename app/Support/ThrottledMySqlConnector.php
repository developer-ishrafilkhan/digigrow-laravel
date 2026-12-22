<?php

namespace App\Support;

use Illuminate\Database\Connectors\MySqlConnector;
use PDOException;
use Throwable;

/**
 * Opens MySQL connections no faster than the hosting allows.
 *
 * Hostinger refuses every connection above 20 NEW connections per second for the whole hosting account, all
 * its websites together (~/.logs/mysql_connection_limit.log). PHP then gets "[2002] Operation not permitted".
 * At 09:00 AM more members than that arrive in the same second.
 *
 * So requests queue here for a moment instead of failing: all PHP processes share one small file that says when
 * the next connection may start. Outside a rush nobody waits. If a connection is refused anyway (another
 * website of the account used up the limit) it is tried again. Nothing has run on the database at that
 * point, so trying again can never repeat a purchase.
 */
class ThrottledMySqlConnector extends MySqlConnector
{
    /** At most RATE + BURST connections in any one second; the rest of the 20 is left for the other websites. */
    public const RATE = 12;

    public const BURST = 3;

    /** Seconds a request may spend getting its connection before it gives up. */
    public const MAX_WAIT = 20.0;

    public function createConnection($dsn, array $config, array $options)
    {
        $giveUpAt = microtime(true) + self::MAX_WAIT;

        while (true) {
            $this->waitForTurn($giveUpAt);

            try {
                return parent::createConnection($dsn, $config, $options);
            } catch (PDOException $e) {
                if (! self::isConnectionRefusal($e) || microtime(true) >= $giveUpAt) {
                    throw $e;
                }
                usleep(random_int(200_000, 600_000));
            }
        }
    }

    /** True when the connection was turned away because of a limit, not because of wrong settings. */
    public static function isConnectionRefusal(Throwable $e): bool
    {
        return (bool) preg_match(
            '/\[2002\] (Operation not permitted|Resource temporarily unavailable)|\[1040\]|\[1203\]|\[1226\]/',
            $e->getMessage()
        );
    }

    /** Books the next free start time and sleeps until then. */
    protected function waitForTurn(float $giveUpAt): void
    {
        $file = @fopen(storage_path('framework/db-connect.gate'), 'c+');
        if (! $file) {
            return;
        }

        try {
            if (! flock($file, LOCK_EX)) {
                return;
            }
            $now = microtime(true);
            $next = (float) stream_get_contents($file);
            // A time far ahead can only come from a clock change or a damaged file.
            if ($next > $now + 60) {
                $next = $now;
            }
            $next = max($next, $now);
            $startAt = min($next - self::BURST / self::RATE, $giveUpAt);

            ftruncate($file, 0);
            rewind($file);
            fwrite($file, sprintf('%.6F', $next + 1 / self::RATE));
            fflush($file);
            flock($file, LOCK_UN);
        } finally {
            fclose($file);
        }

        $wait = $startAt - microtime(true);
        if ($wait > 0) {
            usleep((int) ($wait * 1_000_000));
        }
    }
}

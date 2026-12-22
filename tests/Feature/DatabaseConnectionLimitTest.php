<?php

namespace Tests\Feature;

use App\Support\ThrottledMySqlConnector;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;
use PDO;
use PDOException;
use Tests\TestCase;

class DatabaseConnectionLimitTest extends TestCase
{
    private const REFUSED = 'SQLSTATE[HY000] [2002] Operation not permitted';

    /** @param array<int, string> $failures messages of the first attempts; later attempts succeed */
    private function connector(array $failures): ThrottledMySqlConnector
    {
        return new class($failures) extends ThrottledMySqlConnector
        {
            public int $attempts = 0;

            public function __construct(private array $failures)
            {
            }

            protected function createPdoConnection($dsn, $username, $password, $options)
            {
                $this->attempts++;
                if ($this->failures) {
                    throw new PDOException(array_shift($this->failures));
                }

                return new PDO('sqlite::memory:');
            }
        };
    }

    public function test_mysql_uses_the_throttled_connector(): void
    {
        $this->assertInstanceOf(ThrottledMySqlConnector::class, app('db.connector.mysql'));
    }

    public function test_a_refused_connection_is_tried_again(): void
    {
        $c = $this->connector([self::REFUSED, self::REFUSED]);
        $this->assertInstanceOf(PDO::class, $c->createConnection('x', [], []));
        $this->assertSame(3, $c->attempts);
    }

    public function test_wrong_settings_fail_at_once(): void
    {
        $c = $this->connector(['SQLSTATE[HY000] [1045] Access denied', 'x']);
        try {
            $c->createConnection('x', [], []);
            $this->fail('Expected an exception');
        } catch (PDOException) {
            $this->assertSame(1, $c->attempts);
        }
    }

    public function test_busy_page_replaces_the_error_page(): void
    {
        $refuse = fn () => throw new QueryException('mysql', 'select 1', [], new PDOException(self::REFUSED));
        Route::get('/_busy', $refuse);
        Route::post('/_busy', $refuse);

        $this->get('/_busy')->assertStatus(503)->assertSee('open by itself')->assertSee('location.reload');
        $this->post('/_busy')->assertStatus(503)->assertSee('check your dashboard')->assertDontSee('location.reload');
        $this->getJson('/_busy')->assertStatus(503)->assertJson(['message' => 'Server busy']);
    }
}

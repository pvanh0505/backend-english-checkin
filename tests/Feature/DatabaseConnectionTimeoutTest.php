<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PDOException;
use Tests\TestCase;

class DatabaseConnectionTimeoutTest extends TestCase
{
    public function test_refused_mysql_connection_fails_within_three_seconds(): void
    {
        if (! extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('pdo_mysql is required.');
        }

        // Reserve an unused local port, then close it to force connection refusal.
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
        $this->assertIsResource($socket);
        $address = stream_socket_get_name($socket, false);
        fclose($socket);

        config(['database.connections.timeout_probe' => array_replace(
            config('database.connections.mysql'),
            ['url' => null, 'host' => '127.0.0.1', 'port' => (int) substr(strrchr($address, ':'), 1),
                'unix_socket' => '', 'username' => 'timeout_probe', 'password' => '', 'database' => 'timeout_probe'],
        )]);

        $started = microtime(true);

        try {
            DB::connection('timeout_probe')->getPdo();
            $this->fail('Expected a refused database connection.');
        } catch (PDOException $exception) {
            $this->assertSame(2002, $exception->errorInfo[1]);
            $this->assertLessThan(3.0, microtime(true) - $started);
        } finally {
            DB::purge('timeout_probe');
        }
    }
}

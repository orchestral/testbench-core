<?php

namespace Orchestra\Testbench\Tests\Foundation\Process;

use Illuminate\Filesystem\Filesystem;
use Orchestra\Testbench\Attributes\WithConfig;
use Orchestra\Testbench\Foundation\Process\RemoteWebServer;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Symfony\Component\Process\Process;

use function Orchestra\Testbench\default_skeleton_path;
use function Orchestra\Testbench\in_parallel_testing;
use function Orchestra\Testbench\phpunit_version_compare;

#[Group('commander')]
#[RequiresOperatingSystem('Linux|DAR')]
#[WithConfig('app.key', 'SECXIvnK5r28GVIWUAxmbBSjTsmF')]
class RemoteWebServerTest extends TestCase
{
    /**
     * Indicates whether the test has an environment file.
     *
     * @var bool
     */
    protected bool $hasEnvironmentFile = false;

    /** {@inheritDoc} */
    #[\Override]
    protected function setUp(): void
    {
        $filesystem = new Filesystem;

        if (! $filesystem->exists(default_skeleton_path('.env'))) {
            $this->beforeApplicationDestroyed(function () use ($filesystem) {
                $filesystem->delete(default_skeleton_path('.env'));
            });
        }

        parent::setUp();
    }

    /** {@inheritDoc} */
    protected function defineEnvironment($app)
    {
        $this->markTestSkippedWhen(in_parallel_testing(), 'Testbench CLI uses `.env` from skeleton instead of environment variables from PHPUnit');

        parent::defineEnvironment($app);
    }

    #[Test]
    public function it_can_start_and_stop_a_remote_web_server()
    {
        $server = new RemoteWebServer(port: $this->getAvailablePort());

        try {
            $server->start();

            $process = $server->getProcess();

            $this->assertInstanceOf(Process::class, $process);
            $this->assertTrue($process->isRunning());
            $this->assertSame('Hello world', file_get_contents("http://{$server->host}:{$server->port}/hello-world"));
        } finally {
            $server->stop();
        }

        $stoppedProcess = $server->getProcess();

        $this->assertInstanceOf(Process::class, $stoppedProcess);
        $this->assertFalse($stoppedProcess->isRunning());
    }

    #[Test]
    public function it_cannot_start_when_a_server_is_already_running_on_the_port()
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errorNumber, $errorString);

        $this->assertNotFalse($socket, 'Unable to reserve a local TCP port.');

        $address = stream_socket_get_name($socket, false);
        $this->assertIsString($address);

        $port = parse_url("tcp://{$address}", PHP_URL_PORT);
        $this->assertIsInt($port);

        try {
            $this->expectException(RuntimeException::class);

            if (phpunit_version_compare('13.3', '>=')) {
                $this->expectExceptionMessageIsOrContains("127.0.0.1:{$port}");
            } else {
                $this->expectExceptionMessage("127.0.0.1:{$port}");
            }

            (new RemoteWebServer(port: $port))->start();
        } finally {
            fclose($socket);
        }
    }

    #[Test]
    public function it_throws_unable_to_start_when_the_process_exits_with_output_disabled()
    {
        $port = $this->getAvailablePort();

        $server = new class(port: $port) extends RemoteWebServer
        {
            /** {@inheritDoc} */
            #[\Override]
            protected function createWebServerProcess(): Process
            {
                return new Process([PHP_BINARY, '-r', 'fwrite(STDERR, "boot failure"); exit(1);']);
            }
        };

        $this->expectException(RuntimeException::class);

        if (phpunit_version_compare('13.3', '>=')) {
            $this->expectExceptionMessageIsOrContains("Unable to start web server on 127.0.0.1:{$port}.");
        } else {
            $this->expectExceptionMessage("Unable to start web server on 127.0.0.1:{$port}.");
        }

        $server->start();
    }

    #[Test]
    #[RequiresPhpExtension('pcntl')]
    #[RequiresPhpExtension('posix')]
    public function it_waits_for_child_processes_to_release_the_port_when_stopping()
    {
        $port = $this->getAvailablePort();

        // The child shares the listening socket and keeps serving on it for a while after the
        // server process has exited, as PHP CLI server workers do once orphaned.
        $server = new class(port: $port) extends RemoteWebServer
        {
            /** {@inheritDoc} */
            #[\Override]
            protected function createWebServerProcess(): Process
            {
                return new Process([PHP_BINARY, '-r', <<<'PHP'
                    $socket = stream_socket_server('tcp://127.0.0.1:'.$argv[1]);
                    $parent = getmypid();
                    $serve = static function () use ($socket) {
                        if ($connection = @stream_socket_accept($socket, 0.01)) {
                            fclose($connection);
                        }
                    };

                    if (pcntl_fork() === 0) {
                        while (posix_getppid() === $parent) {
                            $serve();
                        }

                        $deadline = hrtime(true) + 500_000_000;

                        while (hrtime(true) < $deadline) {
                            $serve();
                        }

                        exit(0);
                    }

                    while (true) {
                        $serve();
                    }
                    PHP, '--', (string) $this->port]);
            }
        };

        $server->start();
        $server->stop();

        $this->assertFalse($this->isListening($port), 'The port was still bound after the server stopped.');
    }

    #[Test]
    public function it_does_not_wait_on_the_port_when_stopping_a_server_that_already_stopped()
    {
        $port = $this->getAvailablePort();

        $server = new class(port: $port) extends RemoteWebServer
        {
            /** {@inheritDoc} */
            #[\Override]
            protected function createWebServerProcess(): Process
            {
                return RemoteWebServerTest::listeningProcess($this->port);
            }
        };

        $server->start();
        $server->stop();

        // Another server has since bound the port, as when the shutdown handler of a stale
        // server runs after a new server has started on the same port.
        $other = static::listeningProcess($port);
        $other->start();

        try {
            $deadline = hrtime(true) + 5_000_000_000;

            while (! $this->isListening($port) && hrtime(true) < $deadline) {
                usleep(10_000);
            }

            $this->assertTrue($this->isListening($port), 'Unable to start another server on the released port.');

            $startedAt = hrtime(true);

            $server->stop();

            $this->assertLessThan(1_000_000_000, hrtime(true) - $startedAt);
        } finally {
            $other->stop();
        }
    }

    /**
     * Create a process that serves on the given port until stopped.
     *
     * @param  int  $port
     * @return \Symfony\Component\Process\Process
     */
    public static function listeningProcess(int $port): Process
    {
        return new Process([PHP_BINARY, '-r', <<<'PHP'
            $socket = stream_socket_server('tcp://127.0.0.1:'.$argv[1]);

            while (true) {
                if ($connection = @stream_socket_accept($socket, 1)) {
                    fclose($connection);
                }
            }
            PHP, '--', (string) $port]);
    }

    /**
     * Determine if a server is accepting connections on the given port.
     *
     * @param  int  $port
     * @return bool
     */
    private function isListening(int $port): bool
    {
        $socket = @fsockopen('127.0.0.1', $port, $errorNumber, $errorString, 0.1);

        if ($socket === false) {
            return false;
        }

        fclose($socket);

        return true;
    }

    /**
     * Get an available TCP port on the local machine.
     *
     * @return int
     */
    private function getAvailablePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errorNumber, $errorString);

        $this->assertNotFalse($socket, 'Unable to reserve a local TCP port.');

        try {
            $address = stream_socket_get_name($socket, false);
            $this->assertIsString($address);

            $port = parse_url("tcp://{$address}", PHP_URL_PORT);
            $this->assertIsInt($port);

            return $port;
        } finally {
            fclose($socket);
        }
    }
}

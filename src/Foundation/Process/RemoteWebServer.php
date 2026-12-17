<?php

namespace Orchestra\Testbench\Foundation\Process;

use RuntimeException;
use Symfony\Component\Process\Process;

use function Orchestra\Testbench\remote;

class RemoteWebServer
{
    /**
     * The timeout in seconds to wait for the remote web server to accept connections when starting.
     *
     * @var int
     */
    private const int STARTUP_TIMEOUT = 10;

    /**
     * The timeout in seconds to wait for the remote web server to release its port when stopping.
     *
     * @var int
     */
    private const int SHUTDOWN_TIMEOUT = 5;

    /**
     * The process decorator instance.
     *
     * @var \Symfony\Component\Process\Process|null
     */
    protected ?Process $process = null;

    /**
     * Construct a new web server.
     *
     * @param  string  $host
     * @param  int  $port
     * @param  int  $timeout
     */
    public function __construct(
        public readonly string $host = '127.0.0.1',
        public readonly int $port = 8001,
        public readonly int $timeout = 6000,
    ) {}

    /**
     * Start a php server in a separate process.
     *
     * @return void
     *
     * @throws \RuntimeException
     */
    public function start(): void
    {
        $this->stop();

        $this->startServer();

        register_shutdown_function(function (): void {
            $this->stop();
        });
    }

    /**
     * Stop the php server.
     *
     * @return void
     */
    public function stop(): void
    {
        if (\is_null($this->process)) {
            return;
        }

        // Only wait on a server that was still running, so a later stop (such as the shutdown
        // handler) never waits on a port that another server has bound since.
        $wasRunning = $this->process->isRunning();

        $this->process->stop();

        if ($wasRunning) {
            $this->waitUntilWebserverIsStopped();
        }
    }

    /**
     * Handle the web server startup process.
     *
     * @return void
     */
    protected function startServer(): void
    {
        $this->guardHostAndPortBeforeStartingWebServer();

        $this->process = $this->createWebServerProcess();

        $this->process->disableOutput();
        $this->process->start();

        $this->waitUntilWebserverIsRunning();
    }

    /**
     * Clear the php server output.
     *
     * No-op when output was disabled at start (the default), since
     * Symfony Process redirects those streams to /dev/null.
     *
     * @return void
     */
    public function clearOutput(): void
    {
        if (\is_null($this->process) || $this->process->isOutputDisabled()) {
            return;
        }

        $this->process->clearOutput();
        $this->process->clearErrorOutput();
    }

    /**
     * Get the current process.
     *
     * @return \Symfony\Component\Process\Process|null
     */
    public function getProcess(): ?Process
    {
        return $this->process;
    }

    /**
     * Create and start the web server process.
     *
     * @return \Symfony\Component\Process\Process
     */
    protected function createWebServerProcess(): Process
    {
        $remote = remote("serve --host={$this->host} --port={$this->port}");

        $remote->setTimeout($this->timeout);

        return $remote->process;
    }

    /**
     * Wait until the web server is accepting connections.
     *
     * @return void
     */
    protected function waitUntilWebserverIsRunning(): void
    {
        $deadline = hrtime(true) + self::STARTUP_TIMEOUT * 1_000_000_000;

        do {
            $socket = @fsockopen($this->host, $this->port, $errorNumber, $errorString, 0.1);

            if ($socket !== false) {
                fclose($socket);

                return;
            }

            if (\is_null($this->process) || ! $this->process->isRunning()) {
                $output = \is_null($this->process) || $this->process->isOutputDisabled()
                    ? ''
                    : trim($this->process->getErrorOutput().$this->process->getOutput());

                throw new RuntimeException(\sprintf(
                    'Unable to start web server on %s:%d.%s',
                    $this->host,
                    $this->port,
                    $output === '' ? '' : "\n{$output}",
                ));
            }

            usleep(50_000);
        } while (hrtime(true) < $deadline);

        throw new RuntimeException(\sprintf(
            'Timed out waiting for web server on %s:%d after %d seconds.',
            $this->host,
            $this->port,
            self::STARTUP_TIMEOUT,
        ));
    }

    /**
     * Wait until the web server has released its port.
     *
     * Child processes of the web server (such as PHP CLI server workers) may still
     * hold the port after the server process has exited. Until they have exited,
     * the next server started on the same port would be refused.
     *
     * @return void
     */
    protected function waitUntilWebserverIsStopped(): void
    {
        $deadline = hrtime(true) + self::SHUTDOWN_TIMEOUT * 1_000_000_000;

        do {
            $socket = @fsockopen($this->host, $this->port, $errorNumber, $errorString, 0.1);

            if ($socket === false) {
                return;
            }

            fclose($socket);

            usleep(10_000);
        } while (hrtime(true) < $deadline);
    }

    /**
     * Verify that there isn't an existing server on the host and port
     * that we want to use.  Sometimes a server can be left oped when
     * PHP drops out, or the user may have another service running.
     *
     * @return void
     *
     * @throws \RuntimeException
     */
    protected function guardHostAndPortBeforeStartingWebServer(): void
    {
        /** @var resource|null $socket */
        $socket = rescue(function () {
            $errorNumber = 0;
            $errorString = '';
            $timeout = 1;

            return @fsockopen($this->host, $this->port, $errorNumber, $errorString, $timeout);
        }, null, false);

        if ($socket) {
            fclose($socket);

            $this->throwUnableToStartWebServer();
        }
    }

    /**
     * Throw when another server is already running on the configured host and port.
     *
     * @return never
     *
     * @throws \RuntimeException
     */
    protected function throwUnableToStartWebServer(): void
    {
        throw new RuntimeException(
            "A server is already running on {$this->host}:{$this->port}. Please stop it before proceeding. \n".
            "It is likely to be a php server, so you can search your existing processes for 'php -L'. \n".
            'Alternatively you can change the setup for your tests to use a different host or port.'
        );
    }
}

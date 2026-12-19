<?php

declare(strict_types=1);

namespace App\Engine\Shell\Signals;

use Generator;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Redis;

/**
 * Reads the signals agents' commands added to the signals Redis, oldest first.
 */
final class SignalStream
{
    /**
     * The list the signals are added to.
     */
    private const string NAME = 'signals';

    /**
     * The user that may read and remove signals.
     */
    private const string USER = 'journal';

    /**
     * The most signals read at once.
     */
    private const int BATCH_LIMIT = 100;

    /**
     * How long one read waits for a signal, in seconds.
     */
    private const int WAIT_SECONDS = 5;

    /**
     * How long a connection or an answer may take beyond that wait, in seconds.
     */
    private const int CONNECT_SECONDS = 2;

    /**
     * The open connection.
     */
    private Redis $redis;

    public function __construct(
        private readonly Filesystem $files,
        #[Config('journal.signals.host')]
        private readonly string $host,
        #[Config('journal.signals.port')]
        private readonly int $port,
        #[Config('journal.signals.password_file')]
        private readonly string $passwordFile,
    ) {}

    /**
     * Opens the connection, with the password the Redis made at its last start.
     */
    public function connect(): void
    {
        $password = $this->files->get($this->passwordFile);

        $this->redis = new Redis();

        $this->redis->connect($this->host, $this->port, self::CONNECT_SECONDS);
        $this->redis->setOption(Redis::OPT_READ_TIMEOUT, self::WAIT_SECONDS + self::CONNECT_SECONDS);
        $this->redis->auth([self::USER, $password]);
    }

    /**
     * Waits for signals and gives the fields of each with its id, removing it once it was used; none when none came.
     *
     * @return Generator<string, array<string, string>>
     */
    public function read(): Generator
    {
        $read = $this->redis->xRead([self::NAME => '0-0'], self::BATCH_LIMIT, self::WAIT_SECONDS * 1000);

        if (! is_array($read) || $read === []) {
            return;
        }

        foreach ($read[self::NAME] as $id => $fields) {
            yield $id => $fields;

            $this->redis->xDel(self::NAME, [$id]);
        }
    }
}

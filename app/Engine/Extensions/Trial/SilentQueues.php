<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Trial;

use Illuminate\Contracts\Config\Repository;

/**
 * Has every queue connection drop its jobs, for a try on a copy, which has no queue. The driver is the text null:
 * the empty value of the settings would become a real null, and a job that names its connection would pass it by.
 */
final readonly class SilentQueues
{
    private const string SILENT_DRIVER = 'null';

    public function __construct(private Repository $config) {}

    /**
     * Sets the driver of every connection, before anything asks for a queue.
     */
    public function silence(): void
    {
        $connections = $this->config->get('queue.connections', []);

        foreach (array_keys($connections) as $name) {
            $this->config->set("queue.connections.{$name}.driver", self::SILENT_DRIVER);
        }
    }
}

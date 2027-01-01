<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\DockerUsage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Container\Attributes\Scoped;

/**
 * Asks the agents' Docker once in a job what it keeps, as it measures every file for it.
 */
#[Scoped]
final class DockerUsageReader
{
    /**
     * @var Option<DockerUsage>
     */
    private Option $read;

    public function __construct(private readonly DockerService $docker)
    {
        $this->read = new None();
    }

    /**
     * Has the next read ask Docker again.
     */
    public function forget(): void
    {
        $this->read = new None();
    }

    /**
     * What Docker keeps.
     */
    public function read(): DockerUsage
    {
        if ($this->read->isEmpty()) {
            $this->read = new Some($this->docker->usage());
        }

        return $this->read->get();
    }
}

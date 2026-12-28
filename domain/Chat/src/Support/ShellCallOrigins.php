<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\RunOrigin;
use Illuminate\Container\Attributes\Scoped;

/**
 * Where the run that made a shell call works, read once for all the commands of the call.
 */
#[Scoped]
final class ShellCallOrigins
{
    /**
     * The origins found, by the id of their call.
     *
     * @var array<string, RunOrigin>
     */
    private array $found = [];

    public function __construct(private readonly DriverRunStore $runs) {}

    /**
     * Where the run of the call works; none for a call of no run.
     *
     * @param  string  $callId
     * @return Option<RunOrigin>
     */
    public function originOf(string $callId): Option
    {
        if (array_key_exists($callId, $this->found)) {
            return new Some($this->found[$callId]);
        }

        foreach ($this->runs->findFirst(DriverRunFilters::byShellCall($callId)) as $run) {
            return new Some($this->found[$callId] = $run->origin());
        }

        return new None();
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Data\Health;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The restart of Docker an alert on its priority offers, and the projects that stop while it restarts.
 */
#[TypeScript]
final class DockerRestartData extends JournalData
{
    /**
     * @param  string  $href  where the restart is asked for
     * @param  list<string>  $projects
     */
    public function __construct(
        public readonly string $href,
        public readonly array $projects,
    ) {}
}

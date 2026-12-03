<?php

declare(strict_types=1);

namespace App\Scripts\Rehearsal;

use App\Profiles\Data\ProfileAuthorization;
use App\Scripts\Data\CompiledScript;
use App\Scripts\ScriptCatalogue;
use App\Scripts\ScriptMomentExecution;
use App\Support\CommandRegistry;

final readonly class ScriptRehearsal
{
    public function __construct(private ScriptMomentExecution $moments, private CommandRegistry $commands) {}

    /** @return array{list<string>, list<string>} */
    public function effects(
        CompiledScript $compiled,
        string $trigger,
        object $input,
        ProfileAuthorization $authorization,
    ): array {
        $allowed = [];
        $refused = [];
        foreach ($this->moments->dispatches($compiled, $trigger, $input) as $command) {
            $key = ScriptCatalogue::nameOf($command::class);
            $grant = $this->commands->applicationAuthorizeOf($command::class);

            if ($grant->isDefined() && $authorization->admits($command::class, $grant->get())->isAllowed) {
                $allowed[] = $key;
            } else {
                $refused[] = $key;
            }

        }

        return [$allowed, $refused];
    }
}

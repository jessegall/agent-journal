<?php

declare(strict_types=1);

namespace App\Scripts\Rehearsal;

use App\Profiles\Data\ProfileAuthorization;
use App\Scripts\Data\CompiledScript;
use App\Scripts\Data\ScriptTestReceipt;
use App\Scripts\ScriptCatalogue;
use App\Scripts\ScriptMomentExecution;
use App\Support\CommandRegistry;

final readonly class ScriptRehearsal
{
    public function __construct(private ScriptMomentExecution $moments, private CommandRegistry $commands) {}

    /**
     * @param array<string, bool> $responses
     * @return array{list<string>, list<string>, list<ScriptTestReceipt>}
     */
    public function effects(
        CompiledScript $compiled,
        string $trigger,
        object $input,
        ProfileAuthorization $authorization,
        array $responses,
    ): array {
        $allowed = [];
        $refused = [];
        $receipts = [];
        foreach ($this->moments->dispatches($compiled, $trigger, $input) as $command) {
            $key = ScriptCatalogue::nameOf($command::class);
            $grant = $this->commands->applicationAuthorizeOf($command::class);

            $admitted = $grant->isDefined() && $authorization->admits($command::class, $grant->get())->isAllowed;
            $arguments = get_object_vars($command);
            $receipts[] = new ScriptTestReceipt($key, $arguments, $admitted, $responses[$key] ?? null);

            if ($admitted) {
                $allowed[] = $key;
            } else {
                $refused[] = $key;
            }
        }

        return [$allowed, $refused, $receipts];
    }
}

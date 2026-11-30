<?php

declare(strict_types=1);

namespace App\Access\Values;

use JsonSerializable;

/**
 * What the shell bridge may run for one admitted shell call: the admission, bound to the exact command the driver
 * will run, the folder it runs in, its dialect and the native call that asked; the hook registers it with the local
 * runner before the driver runs the command, and the bridge's shell claims it once.
 */
final readonly class BridgeReservation implements JsonSerializable
{
    public function __construct(
        public string $admissionId,
        public string $command,
        public string $workingFolder,
        public string $dialect,
        public string $callId,
    ) {}

    /**
     * @return array{admission_id: string, command: string, cwd: string, dialect: string, call_id: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'admission_id' => $this->admissionId,
            'command' => $this->command,
            'cwd' => $this->workingFolder,
            'dialect' => $this->dialect,
            'call_id' => $this->callId,
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Values;

/**
 * The Docker daemon a binding's relay probed on its machine: its id, the relay's generation of the probe, which rises
 * each time it probes afresh, and what the daemon proved it can do.
 */
final readonly class BindingDocker
{
    /**
     * The capability a relay reports once its probe of the daemon passed.
     */
    public const string CONTAINER_RUNTIME = 'container-runtime';

    /**
     * @param  list<string>  $capabilities
     */
    public function __construct(
        public string $daemonId,
        public int $bootGeneration,
        public array $capabilities,
    ) {}
}

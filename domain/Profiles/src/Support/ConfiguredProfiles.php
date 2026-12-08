<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use Illuminate\Container\Attributes\Config;

/**
 * The profiles the journal's configuration declares, with the built-in ones.
 */
final readonly class ConfiguredProfiles
{
    /**
     * @param  array<string, mixed>  $profiles
     */
    public function __construct(
        #[Config('journal.profiles')]
        private array $profiles,
    ) {}

    /**
     * The proposal that activates the configured profiles beside the built-in ones.
     */
    public function proposal(): ProfileProposal
    {
        $configured = ProfileProposal::fromConfiguration($this->profiles);

        return $configured->withBuiltIns();
    }
}

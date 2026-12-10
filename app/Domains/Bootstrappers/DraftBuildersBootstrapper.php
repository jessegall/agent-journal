<?php

declare(strict_types=1);

namespace App\Domains\Bootstrappers;

use App\Domains\Contracts\DomainBootstrapper;
use App\Domains\DomainEntry;
use App\Http\Navigation\Contracts\DraftBuilderProvider;
use App\Http\Navigation\Support\DraftBuilderRegistry;

/**
 * Registers the draft builders a domain declares, so its nouns offer guided creation; a noun claimed twice is refused.
 *
 * @deprecated
 */
final readonly class DraftBuildersBootstrapper implements DomainBootstrapper
{
    public function __construct(private DraftBuilderRegistry $builders) {}

    public function __invoke(DomainEntry $domain): void
    {
        $provider = $domain->domain;

        if (! $this->providesDraftBuilders($provider)) {
            return;
        }

        foreach ($provider->draftBuilders() as $noun => $class) {
            $this->builders->register($noun, $class);
        }
    }

    /** @phpstan-assert-if-true DraftBuilderProvider $provider */
    private function providesDraftBuilders(object $provider): bool
    {
        return $provider instanceof DraftBuilderProvider;
    }
}

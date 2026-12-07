<?php

declare(strict_types=1);

namespace App\Domains\Bootstrappers;

use App\Domains\Contracts\DomainBootstrapper;
use App\Domains\DomainEntry;
use App\Http\Navigation\Contracts\DraftBuilderProvider;
use App\Http\Navigation\Support\DraftBuilderRegistry;
use App\Support\Reflection\Reflector;

/**
 * Registers the draft builders a domain declares, so its nouns offer guided creation; a noun claimed twice is refused.
 */
final readonly class DraftBuildersBootstrapper implements DomainBootstrapper
{
    public function __construct(private DraftBuilderRegistry $builders) {}

    public function __invoke(DomainEntry $domain): void
    {
        $provider = Reflector::of(DraftBuilderProvider::class)->asInstance($domain->domain);

        if ($provider->isEmpty()) {
            return;
        }

        foreach ($provider->get()->draftBuilders() as $noun => $class) {
            $this->builders->register($noun, $class);
        }
    }
}

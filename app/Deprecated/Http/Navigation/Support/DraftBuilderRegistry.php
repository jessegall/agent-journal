<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Support;

use App\Deprecated\Http\Navigation\Contracts\DraftBuilder;
use App\Deprecated\Http\Navigation\Contracts\DraftBuilderRegistry as DraftProducersContract;
use App\Deprecated\Support\Exceptions\DraftBuilderMissing;
use App\Deprecated\Support\Exceptions\DraftBuilderRepeated;
use App\Deprecated\Support\Registry;
use Illuminate\Container\Container;

/**
 * The draft producer of each noun that offers guided creation, registered at boot. A page offers its guided entry only
 * for a noun that has one, so with none registered no page offers it.
 *
 * @deprecated
 */
final class DraftBuilderRegistry implements DraftProducersContract
{
    /**
     * @var Registry<class-string<DraftBuilder>>
     */
    private readonly Registry $builders;

    public function __construct(private readonly Container $container)
    {
        $this->builders = Registry::once(DraftBuilderMissing::forNoun(...), DraftBuilderRepeated::forNoun(...));
    }

    /**
     * @param  class-string<DraftBuilder>  $class
     *
     * @throws DraftBuilderRepeated
     */
    public function register(string $noun, string $class): void
    {
        $this->builders->put($noun, $class);
    }

    public function offersGuided(string $noun): bool
    {
        return $this->builders->has($noun);
    }

    /**
     * @throws DraftBuilderMissing
     */
    public function builderFor(string $noun): DraftBuilder
    {
        return $this->container->make($this->builders->get($noun));
    }
}

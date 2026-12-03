<?php

declare(strict_types=1);

namespace App\Http\Navigation\Support;

use App\Http\Navigation\Contracts\DraftProducer;
use App\Http\Navigation\Contracts\DraftProducers as DraftProducersContract;
use App\Support\Exceptions\DraftProducerMissing;
use App\Support\Exceptions\DraftProducerRepeated;
use App\Support\Registry;
use Illuminate\Container\Container;

/**
 * The draft producer of each noun that offers guided creation, registered at boot. A page offers its guided entry only
 * for a noun that has one, so with none registered no page offers it.
 */
final class DraftProducers implements DraftProducersContract
{
    /**
     * @var Registry<class-string<DraftProducer>>
     */
    private readonly Registry $producers;

    public function __construct()
    {
        $this->producers = Registry::once(DraftProducerMissing::forNoun(...), DraftProducerRepeated::forNoun(...));
    }

    /**
     * @param  class-string<DraftProducer>  $class
     *
     * @throws DraftProducerRepeated
     */
    public function register(string $noun, string $class): void
    {
        $this->producers->put($noun, $class);
    }

    public function offersGuided(string $noun): bool
    {
        return $this->producers->has($noun);
    }

    /**
     * @throws DraftProducerMissing
     */
    public function producerFor(string $noun): DraftProducer
    {
        return Container::getInstance()->make($this->producers->get($noun));
    }
}

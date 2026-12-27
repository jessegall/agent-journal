<?php

declare(strict_types=1);

namespace Tests\Engine\Bus;

use App\Engine\Bus\CauseChain;
use App\Engine\Bus\Data\ChainData;
use Illuminate\Log\Context\Repository;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CauseChain::class)]
final class CauseChainTest extends EngineTestCase
{
    public function test_work_follows_from_its_cause_until_it_ends(): void
    {
        $chain = $this->app->make(CauseChain::class);
        $cause = ChainData::startedBy('run', 'automation:first');

        $during = $chain->during($cause, $chain->current(...));

        $this->assertSame($cause, $during->get());
        $this->assertTrue($chain->current()->isEmpty());

        $this->assertThrows(
            static fn () => $chain->during($cause, static fn () => throw new RuntimeException('It broke.')),
            RuntimeException::class,
        );
        $this->assertTrue($chain->current()->isEmpty());
    }

    public function test_a_step_deeper_makes_the_chain_longer_and_starts_none(): void
    {
        $chain = $this->app->make(CauseChain::class);

        $this->assertTrue($chain->deeper($chain->current(...))->isEmpty());

        $chain->follow(ChainData::startedBy('run', 'automation:first'));

        $this->assertSame(2, $chain->deeper($chain->current(...))->get()->depth);
        $this->assertSame(1, $chain->current()->get()->depth);
    }

    public function test_a_job_the_work_queued_knows_the_cause(): void
    {
        $chain = $this->app->make(CauseChain::class);
        $context = $this->app->make(Repository::class);

        $queued = $chain->during(ChainData::startedBy('run', 'automation:first'), $context->dehydrate(...));

        $context->hydrate($queued);

        $this->assertSame(['automation:first'], $chain->current()->get()->steps);
    }
}

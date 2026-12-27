<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Actors\ActorOriginReader;
use App\Engine\Actors\Dto\ActorOrigin;
use Override;
use Tests\Engine\Fixtures\KnownOrigins;
use Tests\Engine\Fixtures\OutsidersDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ActorOriginReader::class)]
final class ActorOriginReaderTest extends EngineTestCase
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [OutsidersDomain::class];
    }

    public function test_only_who_a_domain_let_in_from_another_journal_has_an_origin(): void
    {
        $origin = new ActorOrigin('Journal of Ada', isAgent: true);
        $known = $this->newActor()->actorId();

        KnownOrigins::$origins[$known] = $origin;

        $reader = $this->app->make(ActorOriginReader::class);

        $this->assertSame([$known => $origin], $reader->originsOf([$known, $this->actor()->actorId()]));
        $this->assertSame([], $reader->originsOf([]));
    }
}

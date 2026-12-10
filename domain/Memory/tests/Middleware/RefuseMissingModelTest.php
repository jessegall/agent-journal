<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Middleware;

use App\Bus\Middleware\RefuseMissingModel;
use App\Records\Exceptions\RecordUnavailable;
use Domain\Memory\Commands\RemoveMemory\RemoveMemoryCommand;
use Domain\Memory\MemoryDomain;
use Domain\Memory\Models\Memory;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMiddleware;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A row a command's model cannot find is answered as the command's refusal: the record does not exist or is not
 * available to the actor, worded the same either way.
 */
#[TestsMiddleware(RefuseMissingModel::class)]
final class RefuseMissingModelTest extends TestCase
{
    use RefreshHookDatabase;

    /**
     * Memory, whose commands find their rows the way this middleware answers: core's own commands throw none.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(MemoryDomain::class);
    }

    public function test_a_missing_record_is_refused_as_unavailable_to_the_actor(): void
    {
        $this->journal->owner()->agent('Ada')->actAs('Ada');

        $this->assertThrows(
            fn () => $this->journal->run(new RemoveMemoryCommand('memory-1')),
            RecordUnavailable::class,
            RecordUnavailable::forModel(Memory::class, 'memory-1')->getMessage(),
        );
    }
}

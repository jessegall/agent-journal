<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Seeding;

use App\Deprecated\Domains\DomainEntry;
use Closure;
use Tests\Deprecated\Support\Seeding\FixtureRegistry;

/**
 * One booted domain registering its fixture builders: each is kept under the domain that owns it.
 */
final readonly class FixtureRegistration
{
    public function __construct(private DomainEntry $owner, private FixtureRegistry $registry) {}

    /**
     * @param  class-string  $fixtures
     * @param  Closure(TestJournal): object  $maker
     */
    public function register(string $fixtures, Closure $builder): void
    {
        $this->registry->register($this->owner, $fixtures, $builder);
    }
}

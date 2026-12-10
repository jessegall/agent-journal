<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Machinery\Seeding;

use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
use Domain\Rules\RulesDomain;
use Domain\Rules\Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Fixtures\Modules\Notes\Tests\Fixtures\NoteFixtureBuilder;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Seeding\Enums\FixtureRefusalType;
use Tests\Deprecated\Support\Seeding\Exceptions\FixtureRefused;
use Tests\Deprecated\Support\Seeding\FixtureRegistry;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The fixture registry keeps each domain's own builders: one built object per class, a foreign or second registration
 * and a maker of the wrong type refused before anything is kept, and a class no booted domain registered refused by
 * name without a query.
 */
#[TestsMachinery(FixtureRegistry::class)]
final class FixtureRegistryTest extends TestCase
{
    /**
     * Rules, which the Notes test domain requires and which stands for a foreign domain; Plans stays unbooted, as a
     * domain whose builders are refused.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(RulesDomain::class);
    }

    public function test_a_builder_is_made_once_and_handed_the_journal(): void
    {
        $registry = $this->registry();

        $registry->register(
            $this->notes(),
            NoteFixtureBuilder::class,
            fn (TestJournal $journal) => new NoteFixtureBuilder($journal),
        );

        $first = $registry->fixtures(NoteFixtureBuilder::class, $this->journal);

        $this->assertSame($first, $registry->fixtures(NoteFixtureBuilder::class, $this->journal));
        $this->assertSame($this->journal, $first->journal);
    }

    public function test_a_foreign_or_second_registration_is_refused(): void
    {
        $registry = $this->registry();
        $rules = DomainEntry::fromClass(RulesDomain::class);
        $builder = fn (TestJournal $journal) => new NoteFixtureBuilder($journal);

        $this->assertThrows(
            fn () => $registry->register($rules, NoteFixtureBuilder::class, $builder),
            fn (FixtureRefused $refused) => $refused->type === FixtureRefusalType::Foreign,
        );

        $registry->register($this->notes(), NoteFixtureBuilder::class, $builder);

        $this->assertThrows(
            fn () => $registry->register($this->notes(), NoteFixtureBuilder::class, $builder),
            FixtureRefused::class,
            'twice',
        );
    }

    public function test_a_builder_of_the_wrong_type_keeps_nothing(): void
    {
        $registry = $this->registry();
        $registry->register($this->notes(), NoteFixtureBuilder::class, fn () => new \stdClass());

        $this->assertThrows(
            fn () => $registry->fixtures(NoteFixtureBuilder::class, $this->journal),
            fn (FixtureRefused $refused) => $refused->type === FixtureRefusalType::WrongResult,
        );

        $this->assertThrows(
            fn () => $registry->fixtures(NoteFixtureBuilder::class, $this->journal),
            fn (FixtureRefused $refused) => $refused->type === FixtureRefusalType::WrongResult,
        );
    }

    public function test_a_builder_of_a_domain_not_booted_is_refused_by_name_without_a_query(): void
    {
        $queries = 0;

        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        $this->assertThrows(
            fn () => $this->journal->fixtures('Domain\\Unbooted\\Tests\\Fixtures\\UnbootedFixtures'),
            fn (FixtureRefused $refused) => $refused->type === FixtureRefusalType::DomainNotBooted,
        );

        $this->assertSame(0, $queries);
    }

    public function test_a_fixture_scope_reaches_the_builder_the_getter_reaches(): void
    {
        $this->assertThrows(
            fn () => $this->journal->withFixtures('Domain\\Unbooted\\Tests\\Fixtures\\UnbootedFixtures', fn () => null),
            fn (FixtureRefused $refused) => $refused->type === FixtureRefusalType::DomainNotBooted,
        );
    }

    private function registry(): FixtureRegistry
    {
        return new FixtureRegistry($this->app->make(DomainRegistry::class));
    }

    private function notes(): DomainEntry
    {
        return DomainEntry::fromClass(NotesDomain::class);
    }
}

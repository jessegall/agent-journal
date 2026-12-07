<?php

declare(strict_types=1);

namespace Tests\Unit\Actors;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Dtos\PolicyDefinition;
use App\Access\Exceptions\ActorNotAllowed;
use App\Access\Exceptions\GrantNotRegistered;
use App\Access\Exceptions\PolicyDefinitionConflict;
use App\Agents\Enums\AccessType;
use App\Domains\Contracts\DomainAvailability;
use App\Domains\Domain;
use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
use App\Profiles\Data\PolicyGrant;
use Tests\Fixtures\Modules\Notes\Models\Note;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Fixtures\Modules\Notes\Policies\NotePolicy;
use Tests\Fixtures\Policies\Moved\NotePolicy as MovedNotePolicy;
use Tests\Fixtures\Policies\OtherNotePolicy;
use Tests\TestCase;

final class PolicyCatalogueTest extends TestCase
{
    /**
     * It reads what every installed domain declares, so it boots them all.
     *
     * @return list<class-string<Domain>>
     */
    protected static function bootedDomains(): array
    {
        return DomainRegistry::installedClasses(dirname(__DIR__, 3));
    }

    private bool $notesEnabled = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(DomainAvailability::class, new class($this) implements DomainAvailability
        {
            public function __construct(private readonly PolicyCatalogueTest $test) {}

            public function isEnabled(string $owner): bool
            {
                return $owner !== 'Notes' || $this->test->notesEnabled();
            }
        });
    }

    public function notesEnabled(): bool
    {
        return $this->notesEnabled;
    }

    public function test_a_module_registers_a_grant_only_policy_that_names_its_model(): void
    {
        $this->registerNotes();

        $this->app->make(PolicyCatalogue::class)->assertGrantable(NotePolicy::class, AccessType::Edit);
        $this->assertSame(Note::class, $this->app->make(PolicyCatalogue::class)->definitionOf(NotePolicy::class)->model());
    }

    public function test_two_owners_registering_the_same_model_fail_naming_both(): void
    {
        $this->registerNotes();

        $this->expectException(PolicyDefinitionConflict::class);
        $this->expectExceptionMessage(PolicyDefinitionConflict::forModel(Note::class, 'Notes', 'Cards')->getMessage());

        $this->app->make(PolicyCatalogue::class)->register(
            'Cards',
            new PolicyDefinition(OtherNotePolicy::class, [AccessType::Read, AccessType::Create, AccessType::Edit, AccessType::Delete]),
        );
    }

    public function test_a_second_policy_of_the_same_name_is_refused_as_grants_are_kept_by_name(): void
    {
        $this->registerNotes();

        $this->expectExceptionObject(PolicyDefinitionConflict::forName('NotePolicy', NotePolicy::class, MovedNotePolicy::class));

        $this->app->make(PolicyCatalogue::class)->register('Notes', new PolicyDefinition(MovedNotePolicy::class, [AccessType::Read]));
    }

    public function test_a_grant_kept_under_a_class_path_that_moved_reads_as_the_policy_of_its_name(): void
    {
        $this->registerNotes();

        $grant = PolicyGrant::from(['policy' => 'Old\\Place\\NotePolicy', 'access' => AccessType::Edit->value]);

        $this->assertSame(NotePolicy::class, $grant->policy);
        $this->assertSame('NotePolicy', $grant->toArray()['policy']);
    }

    public function test_an_access_the_policy_does_not_accept_is_not_grantable(): void
    {
        $this->registerNotes();

        $this->expectException(GrantNotRegistered::class);

        $this->app->make(PolicyCatalogue::class)->assertGrantable(NotePolicy::class, AccessType::Build);
    }

    public function test_a_switched_off_module_grants_nothing(): void
    {
        $this->registerNotes();
        $this->notesEnabled = false;

        $this->expectException(GrantNotRegistered::class);

        $this->app->make(PolicyCatalogue::class)->assertGrantable(NotePolicy::class, AccessType::Read);
    }

    public function test_a_refused_actor_is_replied_as_forbidden(): void
    {
        $response = ActorNotAllowed::to(AccessType::Read, 'task')->render();

        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame(['message' => ActorNotAllowed::to(AccessType::Read, 'task')->getMessage()], $response->getData(true));
    }

    public function test_a_second_policy_of_the_same_owner_cannot_guard_the_same_model(): void
    {
        $this->registerNotes();

        $this->expectExceptionObject(
            PolicyDefinitionConflict::forModelPolicy(Note::class, NotePolicy::class, OtherNotePolicy::class),
        );

        $catalogue = $this->app->make(PolicyCatalogue::class);
        $catalogue->register('Notes', new PolicyDefinition(OtherNotePolicy::class, [AccessType::Read]));
    }

    public function test_saved_share_grants_keep_their_distinct_abilities(): void
    {
        $ownerGrant = PolicyGrant::from(['policy' => 'SharingPolicy', 'access' => AccessType::Create->value]);
        $requestGrant = PolicyGrant::from(['policy' => 'ShareRequestPolicy', 'access' => AccessType::Create->value]);

        $this->assertSame($ownerGrant->policy, $requestGrant->policy);
        $this->assertSame(AccessType::CreateShares, $ownerGrant->access);
        $this->assertSame(AccessType::RequestShare, $requestGrant->access);
        $this->assertSame(AccessType::RequestShare, PolicyGrant::from($requestGrant->toArray())->access);
    }

    public function test_a_saved_run_grant_cannot_become_a_task_authoring_grant(): void
    {
        $run = PolicyGrant::from(['policy' => 'TaskRunPolicy', 'access' => AccessType::Edit->value]);
        $text = PolicyGrant::from(['policy' => 'TaskPolicy', 'access' => AccessType::Edit->value]);

        $this->assertSame($text->policy, $run->policy);
        $this->assertSame(AccessType::ChangeTaskRun, $run->access);
        $this->assertSame(AccessType::Edit, $text->access);
    }

    public function test_an_unsupported_access_on_an_old_policy_still_fails(): void
    {
        $this->expectException(GrantNotRegistered::class);

        PolicyGrant::from(['policy' => 'TaskRunPolicy', 'access' => AccessType::Admin->value]);
    }

    private function registerNotes(): void
    {
        foreach (DomainEntry::fromClass(NotesDomain::class)->policies() as $definition) {
            $this->app->make(PolicyCatalogue::class)->register('Notes', $definition);
        }
    }
}

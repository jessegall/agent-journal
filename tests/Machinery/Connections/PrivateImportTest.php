<?php

declare(strict_types=1);

namespace Tests\Machinery\Connections;

use App\Connections\Exceptions\InstanceAddressRefused;
use App\Connections\Exceptions\IntegrationRefreshPending;
use App\Connections\Integrations\ImportAccounts;
use App\Connections\Integrations\IntegrationRegistry;
use App\Models\Connections\ExternalAuthorization;
use App\Models\Connections\IntegrationAccount;
use App\Models\Projects\ProjectImport;
use App\Models\Projects\ProjectImportBinding;
use App\Projects\AnonymousImport;
use App\Projects\Exceptions\ProjectImportRefused;
use App\Projects\ProjectImportReservations;
use App\Support\ActorReference;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Connections\ArrangesConnectAttempts;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An import through an account is bound to the account and its approved instance: the same submission is one import,
 * another account under the same key is refused, and a repository off the instance or hidden behind an encoding is
 * refused before any credential is touched, while GitLab's subgroups are kept.
 */
#[TestsMachinery(ImportAccounts::class)]
final class PrivateImportTest extends TestCase
{
    use ArrangesConnectAttempts;
    use RefreshHookDatabase;

    private const string REPOSITORY = 'https://gitlab.com/acme/platform/shop.git';

    private IntegrationAccount $account;

    protected function setUp(): void
    {
        parent::setUp();

        $authorization = ExternalAuthorization::create($this->connectOwner(), 'https://gitlab.com', 'client-1', '42', ExternalAuthorization::NO_TENANT);
        $this->account = IntegrationAccount::create($this->connectOwner(), $this->connectApplication(), $authorization, 'ada', ['read_api'], 'grant-1');
        $this->journal->owner()->enrollContainedHost('Box', [base_path()]);
    }

    public function test_a_repeated_submission_through_the_account_is_one_import_bound_to_its_instance(): void
    {
        [$access, $repository] = $this->accounts()->accessFor($this->connectOwner(), $this->account->id, self::REPOSITORY);

        $first = $this->reservations()->reserve($this->connectOwner(), 'key-1', $repository, $access);
        $again = $this->reservations()->reserve($this->connectOwner(), 'key-1', $repository, $access);

        $this->assertSame($first->id, $again->id);
        $this->assertSame(self::REPOSITORY, $repository);
        $binding = ProjectImportBinding::findOfImport($first->id)[0]->repository_binding;
        $this->assertSame(['42', 'https://gitlab.com'], [$binding->subjectId, $binding->instance]);
    }

    public function test_another_way_in_under_the_same_key_is_refused(): void
    {
        [$access, $repository] = $this->accounts()->accessFor($this->connectOwner(), $this->account->id, self::REPOSITORY);
        $this->reservations()->reserve($this->connectOwner(), 'key-1', $repository, new AnonymousImport());

        $this->assertThrows(
            fn () => $this->reservations()->reserve($this->connectOwner(), 'key-1', $repository, $access),
            ProjectImportRefused::class,
        );
    }

    public function test_a_repository_off_the_instance_or_behind_an_encoding_is_refused_before_any_credential(): void
    {
        foreach ([
            'https://github.com/acme/shop.git',
            'https://gitlab.com:8443/acme/shop.git',
            'https://gitlab.com/acme/%2e%2e/shop.git',
            'https://gitlab.com/acme/../shop.git',
            'https://ada@gitlab.com/acme/shop.git',
            'https://gitlab.com/acme/shop.git#main',
            'https://gitlab.com/shop.git',
        ] as $repository) {
            $this->assertThrows(
                fn () => $this->accounts()->accessFor($this->connectOwner(), $this->account->id, $repository),
                InstanceAddressRefused::class,
            );
        }

        $this->assertSame(0, ProjectImport::query()->count());
    }

    public function test_another_owner_or_a_disconnected_account_reads_nothing(): void
    {
        $this->assertThrows(
            fn () => $this->accounts()->accessFor(ActorReference::forUser('01JOTHER000000000000000002'), $this->account->id, self::REPOSITORY),
            ModelNotFoundException::class,
        );

        $this->account->disconnect(1);

        $this->assertThrows(
            fn () => $this->accounts()->accessFor($this->connectOwner(), $this->account->id, self::REPOSITORY),
            IntegrationRefreshPending::class,
        );
    }

    public function test_only_the_owners_connected_accounts_that_read_repositories_are_offered(): void
    {
        $this->assertSame([$this->account->id], array_map(fn ($account) => $account->id, $this->accounts()->eligibleOf($this->connectOwner())));
        $this->assertSame([], $this->accounts()->eligibleOf(ActorReference::forUser('01JOTHER000000000000000002')));

        $this->account->disconnect(1);

        $this->assertSame([], $this->accounts()->eligibleOf($this->connectOwner()));
    }

    public function test_the_gitlab_search_answers_a_bounded_list_read_only_by_its_pointers(): void
    {
        $search = $this->app->make(IntegrationRegistry::class)->get('gitlab')->action('repository.search');

        $this->assertTrue($search->answersList);
        $this->assertSame(['id', 'path', 'address', 'visibility'], array_map(fn ($output) => $output->name, $search->outputs));
    }

    private function reservations(): ProjectImportReservations
    {
        return $this->app->make(ProjectImportReservations::class);
    }

    private function accounts(): ImportAccounts
    {
        return $this->app->make(ImportAccounts::class);
    }
}

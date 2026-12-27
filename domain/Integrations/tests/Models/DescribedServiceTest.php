<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Models;

use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Integrations\Commands\AcceptIntegrationProposal\AcceptIntegrationProposalCommand;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\IntegrationReach;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Integrations\Tests\Support\SeedsProposedChanges;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(DescribedService::class)]
final class DescribedServiceTest extends EngineTestCase
{
    use AutomatesChats;
    use SeedsIntegrations;
    use SeedsProposedChanges;

    public function test_an_account_and_its_service_each_hold_the_other_once(): void
    {
        $this->approvedChange();

        $account = $this->account->refresh();
        $service = $account->describedService;

        $this->assertTrue($service->relationLoaded('account'));

        $fromAccount = $account->asResource()->describedService->get();
        $fromService = $service->asResource()->account->get();

        $this->assertSame($service->id, $fromAccount->id);
        $this->assertTrue($fromAccount->account->isEmpty());
        $this->assertSame($account->id, $fromService->id);
    }

    #[WritesRecords('the chats of a service in the columns an older version kept them in')]
    public function test_the_migration_moves_the_service_with_its_versions_and_proposals_and_leaves_the_account(): void
    {
        $proposal = $this->approvedChange();
        $accountId = $this->account->id;
        $forecast = $this->nameOf($this->account, 'forecast');
        $before = $this->serviceOf($this->account);

        DB::table('described_services')->where('account_id', $accountId)->update([
            'inbox_id' => $this->chatId,
            'allowed_chats' => json_encode([$this->chatId], JSON_THROW_ON_ERROR),
        ]);

        $this->migration()->down();

        $kept = DB::table('integration_accounts')->find($accountId);

        $this->assertSame('described', $kept->type);
        $this->assertSame(2, $kept->version);
        $this->assertSame($this->chatId, $kept->inbox_id);
        $this->assertSame([$this->chatId], json_decode($kept->allowed_chats));
        $this->assertSame(2, DB::table('integration_versions')->where('account_id', $accountId)->count());
        $this->assertSame(2, DB::table('integration_proposals')->where('account_id', $accountId)->count());
        $this->assertFalse(Schema::hasTable('described_services'));

        $this->migration()->up();

        $moved = $this->serviceOf($this->account);

        $this->assertEquals($before->definition, $moved->definition);
        $this->assertSame(2, $moved->version);
        $this->assertSame($this->chatId, $moved->inbox_id->get());
        $this->assertSame([$this->chatId], $moved->allowed_chats);
        $this->assertSame([1, 2], $moved->versions()->orderBy('number')->pluck('number')->all());
        $this->assertCount(2, $moved->proposals()->get());
        $this->assertTrue($proposal->fresh()->getService()->is($moved));
        $this->assertSame($forecast, $this->nameOf($this->account, 'forecast'));
        $this->assertSame(IntegrationReadiness::Connected, $this->account->fresh()->readiness());
        $this->assertFalse(Schema::hasColumn('integration_accounts', 'type'));
    }

    public function test_the_migration_leaves_an_account_of_a_shipped_service_as_it_is(): void
    {
        $this->setUpSeedsIntegrations();

        $this->fakeSecrets();
        $this->fakeGithub();

        $accountId = $this->connectedAccount($this->actor())->id;
        $before = IntegrationAccount::query()->findOrFail($accountId);

        $this->migration()->down();

        $kept = DB::table('integration_accounts')->find($accountId);

        $this->assertSame('shipped', $kept->type);
        $this->assertNull($kept->definition);

        $this->migration()->up();

        $moved = $before->fresh();

        $this->assertSame(0, DescribedService::query()->count());
        $this->assertSame($before->getAttributes(), $moved->getAttributes());
        $this->assertSame($before->readiness(), $moved->readiness());
        $this->assertSame($before->service_name, $moved->service_name);
    }

    #[WritesRecords('a version whose account is gone, as an older version left it')]
    public function test_the_migration_changes_nothing_when_a_version_is_of_an_account_without_a_service(): void
    {
        $this->setUpSeedsIntegrations();

        $this->fakeSecrets();
        $this->fakeGithub();

        $accountId = $this->connectedAccount($this->actor())->id;

        $this->migration()->down();

        DB::table('integration_versions')->insert([
            'id' => '01jaaaaaaaaaaaaaaaaaaaaaaa',
            'account_id' => $accountId,
            'number' => 1,
            'approver_actor_id' => $this->actor()->actorId(),
            'name' => 'Weather',
            'definition' => '{}',
            'created_at' => now(),
        ]);

        $this->assertThrows(fn () => DB::transaction(fn () => $this->migration()->up()), QueryException::class);

        $this->assertFalse(Schema::hasTable('described_services'));
        $this->assertDatabaseHas('integration_versions', ['account_id' => $accountId]);
        $this->assertTrue(Schema::hasColumn('integration_accounts', 'definition'));
    }

    /**
     * The weather service an agent proposed for one chat and then changed, which allows everything there; gives back the
     * change.
     */
    private function approvedChange(): IntegrationProposal
    {
        $this->account = $this->approvedIntegration(IntegrationReach::OneChat);

        $this->proposeChange()->assertHasNoErrors();

        $change = IntegrationProposal::query()->waiting()->sole();
        $service = $this->changeDraft($change)->toService('Weather', ActionChoiceData::from(['isAll' => true]));

        $this->dispatch(new AcceptIntegrationProposalCommand($change->id, $service));

        $this->dispatch(new SetChatAccountCommand($this->account->id, SetChatAccountData::new($this->chatId, ChatAccountAccess::AtOnce)));

        return $change->fresh();
    }

    /**
     * The migration that gives described services a table.
     */
    private function migration(): Migration
    {
        return require base_path(
            'domain/Integrations/database/migrations/2027_01_17_120000_create_described_services_table.php',
        );
    }
}

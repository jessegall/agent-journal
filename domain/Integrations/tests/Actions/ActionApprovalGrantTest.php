<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Actions;

use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Actions\ActionApprovalGrant;
use Domain\Integrations\Actions\ReadActionsGrant;
use Domain\Integrations\Tests\Support\OffersActions;
use Domain\Integrations\Tests\Support\SeedsServices;
use Domain\Profiles\Mcp\Tools\CreateProfileTool;
use Domain\Profiles\Mcp\Tools\UpdateProfileTool;
use Domain\Profiles\Models\Profile;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ActionApprovalGrant::class)]
final class ActionApprovalGrantTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use OffersActions;
    use SeedsServices;

    #[TestWith([false], 'of another user')]
    #[TestWith([true], 'of the user the agent works for')]
    public function test_the_tool_that_changes_a_profile_gives_it_no_action(bool $isOfAgentUser): void
    {
        $this->fakeSecrets();

        $user = $this->actor();
        $agent = $this->newActor();
        $profileId = $this->offer($agent);
        $chosen = Profile::query()->findOrFail($profileId)->access->grants;
        $owner = $isOfAgentUser ? $user : $this->newActor();
        $forecast = $this->nameOf($this->weatherAccount($owner), 'forecast');

        $this->domain(InboxesApi::class)->createFor($user, 'Garden', [$user, $agent]);

        $this->asActor($agent, fn () => JournalServer::tool(UpdateProfileTool::class, [
            'profile' => $profileId,
            'access' => ['grants' => [ReadActionsGrant::KEY => [$forecast]]],
        ])->assertHasErrors()->assertSee('access.grants'));

        $this->assertSame($chosen, Profile::query()->findOrFail($profileId)->access->grants);
    }

    #[TestWith([false], 'of another user')]
    #[TestWith([true], 'of the user the agent works for')]
    public function test_the_tool_that_makes_a_profile_gives_it_no_action(bool $isOfAgentUser): void
    {
        $this->fakeSecrets();

        $user = $this->actor();
        $agent = $this->newActor();
        $owner = $isOfAgentUser ? $user : $this->newActor();
        $forecast = $this->nameOf($this->weatherAccount($owner), 'forecast');

        $this->domain(InboxesApi::class)->createFor($user, 'Garden', [$user, $agent]);

        $this->asActor($agent, fn () => JournalServer::tool(CreateProfileTool::class, [
            'name' => 'Forecaster',
            'driver' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Read the forecast.',
            'access' => ['grants' => [ReadActionsGrant::KEY => [$forecast]]],
        ])->assertHasErrors()->assertSee('access.grants'));

        $this->assertDatabaseMissing('profiles', ['name' => 'Forecaster']);
    }

    public function test_an_access_sent_as_text_gives_no_action_either(): void
    {
        $this->fakeSecrets();

        $agent = $this->newActor();
        $forecast = $this->nameOf($this->weatherAccount($this->actor()), 'forecast');
        $profileId = $this->offer($agent);
        $access = json_encode(['grants' => [ReadActionsGrant::KEY => [$forecast]]], JSON_THROW_ON_ERROR);

        $this->asActor($agent, fn () => JournalServer::tool(UpdateProfileTool::class, [
            'profile' => $profileId,
            'access' => $access,
        ]));

        $this->asActor($agent, fn () => JournalServer::tool(CreateProfileTool::class, [
            'name' => 'Forecaster',
            'driver' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Read the forecast.',
            'access' => $access,
        ]));

        foreach (Profile::query()->get() as $profile) {
            $this->assertSame([], $profile->access->chosenOf(ReadActionsGrant::KEY));
        }
    }

    public function test_a_tool_that_changes_what_a_profile_allows_keeps_the_actions_the_user_chose(): void
    {
        $this->fakeSecrets();

        $agent = $this->newActor();
        $forecast = $this->nameOf($this->weatherAccount($this->actor()), 'forecast');
        $profileId = $this->offer($agent, reads: [$forecast]);

        $this->asActor($agent, fn () => JournalServer::tool(UpdateProfileTool::class, [
            'profile' => $profileId,
            'access' => ['folders' => ['docs']],
        ])->assertHasNoErrors());

        $access = Profile::query()->findOrFail($profileId)->access;

        $this->assertSame(['docs'], $access->folders);
        $this->assertSame([$forecast], $access->chosenOf(ReadActionsGrant::KEY));
    }

    public function test_a_profile_offers_every_action_to_ask_for_and_only_reads_without_asking(): void
    {
        $this->fakeSecrets();

        $user = $this->actor();
        $account = $this->weatherAccount($user);
        $second = $this->weatherAccount($user);
        $forecast = $this->nameOf($account, 'forecast');
        $alert = $this->nameOf($account, 'createAlert');
        $secondForecast = $this->nameOf($second, 'forecast');
        $secondAlert = $this->nameOf($second, 'createAlert');
        $readsOffered = [$forecast, $secondForecast];
        $actionsOffered = [$forecast, $alert, $secondForecast, $secondAlert];
        $profileId = $this->offer($this->newActor(), reads: [$forecast]);

        $show = fn () => $this->get("/profiles/{$profileId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('profile.access.grants.'.ReadActionsGrant::KEY, [$forecast])
            ->where('profileOptions.choices.grants', static function (
                Collection $grants,
            ) use ($readsOffered, $actionsOffered): bool {
                $keyed = $grants->keyBy('key');
                $prepared = array_column($keyed[ActionApprovalGrant::KEY]['options'], 'value');
                $reads = array_column($keyed[ReadActionsGrant::KEY]['options'], 'value');

                return $prepared === $actionsOffered && $reads === $readsOffered;
            })
            ->etc());

        $services = [];

        $showAndCount = function () use ($show, &$services): void {
            $services = $this->queriesOn('described_services', $show);
        };

        $queries = $this->queriesOn('integration_accounts', $showAndCount);

        $accounts = array_filter(
            $queries,
            static fn (string $sql): bool => str_starts_with(
                $sql,
                'select * from "integration_accounts" where "integration_accounts".',
            ),
        );

        $this->assertCount(1, $services, implode("\n", $services));
        $this->assertCount(1, $accounts, implode("\n", $queries));
    }

    public function test_the_page_of_a_profile_saves_what_was_chosen_and_takes_nothing_else(): void
    {
        $this->fakeSecrets();

        $this->withExceptionHandling();

        $account = $this->weatherAccount($this->actor());
        $forecast = $this->nameOf($account, 'forecast');
        $alert = $this->nameOf($account, 'createAlert');
        $profileId = $this->offer($this->newActor());

        $this->post(route('profiles.update', $profileId), [
            'access' => ['grants' => [ReadActionsGrant::KEY => [$alert]]],
        ])->assertSessionHasErrors('access.grants.'.ReadActionsGrant::KEY.'.0');

        $this->post(route('profiles.update', $profileId), [
            'access' => ['grants' => [ReadActionsGrant::KEY => [$forecast]]],
        ])->assertSessionHasNoErrors();

        $grants = Profile::query()->findOrFail($profileId)->access->grants;

        $this->assertSame([ReadActionsGrant::KEY => [$forecast]], $grants);
    }
}

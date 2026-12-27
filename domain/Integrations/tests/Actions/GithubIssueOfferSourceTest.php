<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Actions;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Actions\ActionRequestBuilder;
use Domain\Integrations\Actions\ActionSender;
use Domain\Integrations\Actions\GithubIssueOfferSource;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Mcp\Tools\CallIntegrationActionTool;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Support\ChatAccess;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Laravel\Mcp\Server\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubIssueOfferSource::class)]
final class GithubIssueOfferSourceTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsIntegrations;

    private Actor $owner;

    private Actor $agent;

    private string $chatId = '';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();

        Http::fake(['api.github.com/repos/octo-test/hello/issues' => Http::response(['number' => 12], 201)]);

        $this->fakeGithub();

        $this->owner = $this->actor();
        $this->agent = $this->agentActor();
        $this->chatId = $this->domain(InboxesApi::class)->createFor($this->owner, 'Work', [$this->owner, $this->agent])->id;

        $this->workInRun($this->agent, $this->chatId);
    }

    public function test_an_issue_waits_for_the_owner_and_goes_out_with_the_account_of_the_chat(): void
    {
        $this->chooseAccount();

        [$offer] = $this->offers();

        $this->assertTrue($offer->needsApproval);

        $request = $this->app->make(ActionRequestBuilder::class)->build($offer->action, [
            'owner' => 'octo-test',
            'repository' => 'hello',
            'title' => 'A rule reports a loop that runs once',
            'body' => 'The exact text.',
        ]);

        $permit = $this->app->make(ChatAccess::class)->permitToCall($this->agent->actorId(), $offer);
        $output = $this->app->make(ActionSender::class)->send($offer, $permit, $request, static function (): void {});

        $this->assertSame('{"number":12}', $output->text);

        Http::assertSent(static fn (Request $sent): bool => $sent->method() === 'POST'
            && $sent->hasHeader('Authorization', 'Bearer '.self::FAKE_TOKEN)
            && $sent->data() === [
                'title' => 'A rule reports a loop that runs once',
                'body' => 'The exact text.',
            ]);
    }

    public function test_the_owner_reads_the_text_as_it_goes_out(): void
    {
        $this->chooseAccount();

        [$offer] = $this->offers();

        $this->asActor($this->agent, function () use ($offer): void {
            $this->workInRun($this->agent, $this->chatId);

            JournalServer::tool(CallIntegrationActionTool::class, [
                'action' => $offer->reference(),
                'arguments' => [
                    'owner' => 'octo-test',
                    'repository' => 'hello',
                    'title' => 'A rule reports a loop that runs once',
                    'body' => "The first line.\nThe second line.",
                ],
            ])->assertHasNoErrors();
        });

        $change = IntegrationChange::query()->sole();

        $page = $this->get("/integrations/changes/{$change->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('decision.allow.label', __('integrations.change.allow')));

        $content = json_encode($page->inertiaProps('decision'), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        $this->assertStringContainsString('POST https://api.github.com/repos/octo-test/hello/issues', $content);
        $this->assertStringContainsString('The second line.', $content);
        $this->assertStringNotContainsString(self::FAKE_TOKEN, $content);
    }

    public function test_an_issue_goes_only_to_a_repository_the_chat_opens_when_it_is_prepared_and_when_it_is_sent(): void
    {
        $this->chooseAccount();

        $account = IntegrationAccount::query()->sole();
        $address = RepositoryAddress::on('github.com', 'octo-test/hello')->get();
        $access = $this->app->make(ChatAccess::class);

        $this->seedAsCommand(fn () => ChatAccount::create($account, $this->chatId, ChatAccountAccess::Chosen));

        $this->prepareIssue()->assertHasErrors();
        $this->assertDatabaseCount('integration_changes', 0);

        $listed = $this->seedAsCommand(
            fn (): ChatRepository => ChatRepository::create($this->chatId, $this->owner->actorId(), $address),
        );

        $this->prepareIssue()->assertHasNoErrors();

        $change = IntegrationChange::query()->sole();

        $this->assertSame($account->id, $access->permitToSend($change)->accountId);

        $this->seedAsCommand(static fn () => $listed->delete());

        $this->assertThrows(static fn () => $access->permitToSend($change), ActionRefused::class);
    }

    public function test_an_agent_without_an_account_in_its_chats_cannot_prepare_one(): void
    {
        $this->assertSame([], $this->offers());

        $this->chooseAccount();

        $this->assertCount(1, $this->offers());

        $this->dispatch(new RemoveInboxMemberCommand($this->chatId, $this->owner->actorId()));

        $this->assertSame([], $this->offers());
    }

    /**
     * What the agent is told when it prepares an issue.
     */
    private function prepareIssue(): TestResponse
    {
        [$offer] = $this->offers();

        return $this->asActor($this->agent, fn (): TestResponse => JournalServer::tool(CallIntegrationActionTool::class, [
            'action' => $offer->reference(),
            'arguments' => [
                'owner' => 'octo-test',
                'repository' => 'hello',
                'title' => 'A rule reports a loop that runs once',
                'body' => 'The exact text.',
            ],
        ]));
    }

    /**
     * Chooses an account of the owner in the chat.
     */
    private function chooseAccount(): void
    {
        $account = $this->connectedAccount($this->owner);

        $this->dispatch(new SetChatAccountCommand($account->id, SetChatAccountData::new($this->chatId, ChatAccountAccess::All)));
    }

    /**
     * Every action the agent may use.
     *
     * @return list<OfferedAction>
     */
    private function offers(): array
    {
        return $this->app->make(OfferedActionReader::class)->all($this->agent->actorId());
    }
}

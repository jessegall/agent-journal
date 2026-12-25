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
use Domain\Integrations\Commands\ChooseChatGithubAccount\ChooseChatGithubAccountCommand;
use Domain\Integrations\Mcp\Tools\CallIntegrationActionTool;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Support\ChatAccess;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(GithubIssueOfferSource::class)]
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

    public function test_an_agent_without_an_account_in_its_chats_cannot_prepare_one(): void
    {
        $this->assertSame([], $this->offers());

        $this->chooseAccount();

        $this->assertCount(1, $this->offers());

        $this->dispatch(new RemoveInboxMemberCommand($this->chatId, $this->owner->actorId()));

        $this->assertSame([], $this->offers());
    }

    /**
     * Chooses an account of the owner in the chat.
     */
    private function chooseAccount(): void
    {
        $account = $this->connectedAccount($this->owner);

        $this->dispatch(new ChooseChatGithubAccountCommand($account->id, $this->chatId));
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

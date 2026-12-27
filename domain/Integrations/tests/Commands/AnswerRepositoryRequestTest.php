<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Actions\ReaderActionAddress;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Integrations\Commands\AnswerRepositoryRequest\AnswerRepositoryRequestCommand;
use Domain\Integrations\Commands\CreateRepositoryRequest\CreateRepositoryRequestCommand;
use Domain\Integrations\Data\RequestedRepositoryData;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\RepositoryAnswer;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Support\ChatAccountReader;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Illuminate\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(AnswerRepositoryRequestCommand::class)]
final class AnswerRepositoryRequestTest extends EngineTestCase
{
    use SeedsChatAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_allowing_opens_that_one_repository_and_its_agent_gets_the_answer_in_the_chat(): void
    {
        $chatId = $this->chatOf($this->ada);

        $this->setIn($chatId, ChatAccountAccess::Chosen);

        $request = $this->askedFor($this->agent, $chatId, 'acme/shop', 'acme/tools');

        $this->answer($this->ada, $request, RepositoryAnswer::OneChat, 'acme/shop')->assertRedirect();

        $this->assertTrue($this->opens($chatId, 'acme/shop'));
        $this->assertFalse($this->opens($chatId, 'acme/tools'));
        $this->assertTrue($request->fresh()->isWaiting());

        $this->answer($this->ada, $request, RepositoryAnswer::Denied)->assertRedirect();

        $this->assertFalse($this->opens($chatId, 'acme/tools'));
        $this->assertFalse($request->fresh()->isWaiting());

        $said = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($chatId)->last(1))->sole();

        $this->assertStringContainsString('acme/shop', $said->body);
        $this->assertStringContainsString('acme/tools', $said->body);
    }

    public function test_nobody_but_the_user_of_the_account_answers(): void
    {
        $chatId = $this->chatOf($this->bob, $this->ada);
        $request = $this->askedFor($this->agent, $chatId, 'acme/shop');

        $this->answer($this->bob, $request, RepositoryAnswer::OneChat)
            ->assertSessionHasErrors(['form' => __('core.policy.read_only')]);

        $this->assertFalse($this->opens($chatId, 'acme/shop'));
    }

    public function test_what_somebody_else_asked_for_opens_in_one_chat_or_in_every_chat_with_it_on_the_list(): void
    {
        [$first, $second] = [$this->chatOf($this->bob), $this->chatOf($this->bob)];

        foreach ([$first, $second] as $chatId) {
            $address = RepositoryAddress::on('github.com', 'acme/shop')->get();

            $this->seedAsCommand(fn () => ChatRepository::create($chatId, $this->bob->actorId(), $address));
        }

        $this->answer($this->ada, $this->askedFor($this->bob, $first, 'acme/shop'), RepositoryAnswer::OneChat);

        $this->assertTrue($this->opens($first, 'acme/shop'));
        $this->assertFalse($this->opens($second, 'acme/shop'));

        $this->answer($this->ada, $this->askedFor($this->bob, $second, 'acme/shop'), RepositoryAnswer::EveryChat);

        $this->assertTrue($this->opens($second, 'acme/shop'));
        $this->assertFalse($this->opens($second, 'acme/tools'));
    }

    /**
     * What the user of the account is asked for the chat.
     */
    private function askedFor(Actor $actor, string $chatId, string ...$repositories): RepositoryRequest
    {
        foreach ($repositories as $repository) {
            $waiting = RequestedRepositoryData::waiting(RepositoryAddress::on('github.com', $repository)->get(), true);
            $command = new CreateRepositoryRequestCommand($this->account->id, $chatId, $waiting);

            $this->asActor($actor, fn () => $this->dispatch($command));
        }

        return RepositoryRequest::query()->forChat($chatId)->sole();
    }

    /**
     * Answers as the user, for one repository or for each that waits.
     */
    private function answer(
        Actor $user,
        RepositoryRequest $request,
        RepositoryAnswer $answer,
        string $repository = '',
    ): TestResponse {
        $values = ['answer' => $answer, 'repository' => $repository];
        $address = ReaderActionAddress::of(AnswerRepositoryRequestCommand::class, $request->id, $values);

        return $this->withExceptionHandling()->actingAs($user)->post($address);
    }

    /**
     * Whether the agents of the chat reach the repository with the account of Ada.
     */
    private function opens(string $chatId, string $repository): bool
    {
        $address = RepositoryAddress::on('github.com', $repository)->get();

        return $this->app->make(ChatAccountReader::class)->opensIn([$chatId], $this->account->fresh(), $address);
    }
}

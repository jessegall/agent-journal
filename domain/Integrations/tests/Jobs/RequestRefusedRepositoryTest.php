<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Commands\AnswerRepositoryRequest\AnswerRepositoryRequestCommand;
use Domain\Integrations\Data\AnswerRepositoryRequestData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\RepositoryAnswer;
use Domain\Integrations\Jobs\RequestRefusedRepository;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\RepositoryRefusal;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Tests\Support\PlaysGitServer;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(RequestRefusedRepository::class)]
final class RequestRefusedRepositoryTest extends EngineTestCase
{
    use PlaysGitServer;
    use SeedsChatAccounts;

    /**
     * The repository GitHub has no time for.
     */
    private const string UNREACHABLE_REPOSITORY = 'acme/slow';

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['api.github.com/repos/'.self::UNREACHABLE_REPOSITORY => Http::response('', 503)]);

        $this->seedAda();
    }

    public function test_the_user_is_asked_once_for_what_their_account_reaches_and_never_for_a_made_up_name(): void
    {
        $chatId = $this->chatOf($this->ada);

        $this->setIn($chatId, ChatAccountAccess::Chosen);

        $this->refuse($chatId, 'acme/made-up');
        $this->assertSame(0, RepositoryRequest::query()->count());

        $this->refuse($chatId, self::READABLE_REPOSITORY);
        $this->refuse($chatId, self::READABLE_REPOSITORY);

        $request = RepositoryRequest::query()->sole();

        $this->assertSame($chatId, $request->inbox_id);
        $this->assertFalse($request->is_for_others);
        $this->assertCount(1, $request->waitingRepositories());
    }

    public function test_a_repository_that_is_there_costs_github_as_many_requests_as_one_that_is_not(): void
    {
        $chatId = $this->chatOf($this->ada);

        $this->setIn($chatId, ChatAccountAccess::Chosen);

        foreach ([self::READABLE_REPOSITORY, 'acme/made-up'] as $repository) {
            foreach (range(1, 5) as $time) {
                $this->refuse($chatId, $repository);
            }

            $this->assertCount(1, self::requestsFor($repository), $repository);
        }
    }

    public function test_a_refusal_while_github_does_not_answer_is_looked_up_again(): void
    {
        $chatId = $this->chatOf($this->ada);

        $this->setIn($chatId, ChatAccountAccess::Chosen);

        $this->refuse($chatId, self::UNREACHABLE_REPOSITORY);
        $this->refuse($chatId, self::UNREACHABLE_REPOSITORY);

        $this->assertCount(2, self::requestsFor(self::UNREACHABLE_REPOSITORY));

        $this->assertSame(0, RepositoryRefusal::query()->count());
    }

    public function test_an_agent_that_makes_up_names_has_twenty_looked_up_in_an_hour(): void
    {
        $chatId = $this->chatOf($this->ada);

        $this->setIn($chatId, ChatAccountAccess::Chosen);

        foreach (range(1, 21) as $number) {
            $this->refuse($chatId, "acme/made-up-{$number}");
        }

        $this->assertCount(1, self::requestsFor('acme/made-up-20'));
        $this->assertCount(0, self::requestsFor('acme/made-up-21'));

        $this->travel(61)->minutes();
        $this->refuse($chatId, 'acme/made-up-21');

        $this->assertCount(1, self::requestsFor('acme/made-up-21'));
    }

    public function test_a_refused_repository_is_not_requested_again_in_other_capitals(): void
    {
        $this->playGitServer();

        $chatId = $this->chatOf($this->ada);

        $this->accountOnServer($this->ada);
        $this->refuse($chatId, self::SERVER.'/'.self::WRITABLE);

        $request = RepositoryRequest::query()->sole();
        $denial = AnswerRepositoryRequestData::new(RepositoryAnswer::Denied, self::SERVER.'/'.self::WRITABLE);

        $this->asActor($this->ada, fn () => $this->dispatch(
            new AnswerRepositoryRequestCommand($request->id, $denial),
        ));

        $this->refuse($chatId, self::SERVER.'/'.mb_strtoupper(self::WRITABLE));
        $this->refuse($chatId, self::SERVER.'/'.mb_strtolower(self::WRITABLE));

        $this->assertSame(1, RepositoryRequest::query()->count());
        $this->assertSame(1, RepositoryRefusal::query()->count());
    }

    public function test_nobody_is_asked_for_an_account_that_is_off_or_a_repository_the_user_took_off_the_list(): void
    {
        $off = $this->chatOf($this->ada);

        $this->setIn($off, ChatAccountAccess::Off);
        $this->refuse($off, self::READABLE_REPOSITORY);

        $chatId = $this->chatOf($this->ada);

        $this->setIn($chatId, ChatAccountAccess::Chosen);
        $this->listIn($chatId, self::READABLE_REPOSITORY);
        $this->seedAsCommand(fn () => ChatRepository::query()->sole()->remove($this->ada));
        $this->refuse($chatId, self::READABLE_REPOSITORY);

        $this->assertSame(0, RepositoryRequest::query()->count());
    }

    /**
     * What GitHub was requested about the repository.
     *
     * @param  string  $repository
     * @return Collection<int, array{Request, Response}>
     */
    private static function requestsFor(string $repository): Collection
    {
        return Http::recorded(static fn (Request $sent): bool => str_ends_with($sent->url(), "/{$repository}"));
    }

    /**
     * Runs what follows once the agent was refused the repository in the chat.
     */
    private function refuse(string $chatId, string $repository): void
    {
        $refused = new RequestRefusedRepository($this->agent->actorId(), [$chatId], $repository);

        $this->app->make(Dispatcher::class)->dispatchSync($refused);
    }
}

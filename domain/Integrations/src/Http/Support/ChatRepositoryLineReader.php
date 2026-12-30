<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\EveryById;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Commands\AskForChatRepository\AskForChatRepositoryCommand;
use Domain\Integrations\Commands\RemoveChatRepository\RemoveChatRepositoryCommand;
use Domain\Integrations\Commands\RestoreChatRepository\RestoreChatRepositoryCommand;
use Domain\Integrations\Data\ChatRepositoryLineData;
use Domain\Integrations\Enums\RepositoryAnswer;
use Domain\Integrations\Models\ChatProject;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Policies\ChatRepositoryPolicy;
use Domain\Integrations\Support\ChatAccountReader;
use Domain\Integrations\Support\RepositoryLenderReader;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;

/**
 * Reads the repositories the agents of a chat reach as lines: every one of an account that is on for all, and the list of
 * the chat.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatRepositoryLineReader
{
    public function __construct(
        private ChatRepositoryPolicy $policy,
        private ProjectsApi $projects,
        private RepositoryLenderReader $lenders,
        private ChatAccountReader $chatAccounts,
        private ActorNameReader $names,
    ) {}

    /**
     * A line for each account that is on for every repository.
     *
     * @param  list<IntegrationAccount>  $accounts
     * @param  bool  $isNamed  whether the line says which account it is
     * @return list<ChatRepositoryLineData>
     */
    public function linesOfAll(array $accounts, bool $isNamed): array
    {
        return array_map(self::lineOfAll(?, $isNamed), $accounts);
    }

    /**
     * The list of the chat, with the projects that have no repository yet.
     *
     * @param  string  $chatId
     * @param  Actor  $viewer
     * @return list<ChatRepositoryLineData>
     */
    public function linesOfList(string $chatId, Actor $viewer): array
    {
        $listed = ChatRepository::query()->listedIn($chatId)->oldest('id')->get();
        $lines = $listed->map($this->lineWithLenderOf(?, $viewer))->values()->all();

        return [...$lines, ...$this->linesOfProjects($chatId)];
    }

    /**
     * The lines of the list that need the account of somebody else, for a chat in which no account uses the list.
     *
     * @param  string  $chatId
     * @param  Actor  $viewer
     * @return list<ChatRepositoryLineData>
     */
    public function linesOfLenders(string $chatId, Actor $viewer): array
    {
        $lines = [];

        foreach (ChatRepository::query()->listedIn($chatId)->oldest('id')->get() as $line) {
            $lender = $this->lenders->lenderOf($line);

            if ($lender->isDefined()) {
                $lines[] = $this->lineOf($line, $viewer, $lender);
            }
        }

        return $lines;
    }

    /**
     * What is on the list while no account uses it; empty when nothing is.
     *
     * @param  string  $chatId
     * @return Option<string>
     */
    public function keptNote(string $chatId): Option
    {
        $count = ChatRepository::query()->listedIn($chatId)->count();

        if ($count === 0) {
            return new None();
        }

        return new Some(__('integrations.chat_panel.kept', ['count' => $count]));
    }

    /**
     * One line of the list, with the account of somebody else it needs when it needs one.
     */
    private function lineWithLenderOf(ChatRepository $repository, Actor $viewer): ChatRepositoryLineData
    {
        return $this->lineOf($repository, $viewer, $this->lenders->lenderOf($repository));
    }

    /**
     * One line of the list, with the cross for who may take it off.
     *
     * @param  ChatRepository  $repository
     * @param  Actor  $viewer
     * @param  Option<IntegrationAccount>  $lender  the account of somebody else it needs
     * @return ChatRepositoryLineData
     */
    private function lineOf(
        ChatRepository $repository,
        Actor $viewer,
        Option $lender = new None(),
    ): ChatRepositoryLineData {
        $isWhole = $repository->name->isEmpty();
        $all = __('integrations.chat_panel.of_owner', ['owner' => $repository->ownerName()]);
        $name = $repository->name->getOrElse($all);
        $owner = Option::when(! $isWhole, "{$repository->ownerName()}/");
        $canRemove = $this->policy->delete($viewer, $repository);
        $label = __('integrations.chat_panel.remove', ['repository' => $name]);
        $answer = $lender->flatMap($this->answerOf($repository, ?));

        $lineBy = $this->lenderLineOf($repository, ?);

        return ChatRepositoryLineData::from([
            'key' => $repository->id,
            'owner' => $owner,
            'name' => $name,
            'line' => $lender->map($lineBy),
            'note' => match (true) {
                $answer->isDefined() => $answer,
                $isWhole => new Some(__('integrations.chat_panel.new_ones_too')),
                $repository->project_id->isDefined() => new Some(__('integrations.chat_panel.project')),
                default => new None(),
            },
            'remove' => Option::when($canRemove, static fn (): PageActionData => PageActionData::ofCommand(
                $label,
                RemoveChatRepositoryCommand::class,
                $repository->id,
            )),
            'undo' => Option::when($canRemove, static fn (): PageActionData => PageActionData::ofCommand(
                __('integrations.chat_panel.undo'),
                RestoreChatRepositoryCommand::class,
                $repository->id,
            )),
            'ask' => $lender->flatMap($this->askOf($repository, $viewer, ?)),
        ]);
    }

    /**
     * Whose account the repository is reached with, or still needs.
     */
    private function lenderLineOf(ChatRepository $repository, IntegrationAccount $account): string
    {
        $words = $this->isOpenTo($repository, $account) ? 'uses_account' : 'needs_account';

        return __("integrations.chat_panel.{$words}", ['name' => $this->names->nameOrGone($account->owner_actor_id)]);
    }

    /**
     * How the asking for the account stands; none when nobody asked, and once it was given.
     *
     * @param  ChatRepository  $repository
     * @param  IntegrationAccount  $account
     * @return Option<string>
     */
    private function answerOf(ChatRepository $repository, IntegrationAccount $account): Option
    {
        if ($this->isOpenTo($repository, $account)) {
            return new None();
        }

        $name = $this->names->nameOrGone($account->owner_actor_id);

        return $this->lenders->requestFor($repository, $account)
            ->flatMap(static fn (RepositoryRequest $request): Option => $repository->address()
                ->map($request->answerTo(...)))
            ->map(static fn (RepositoryAnswer $answer): string => $answer->is(RepositoryAnswer::Waiting)
                ? __('integrations.repository_request.waits_for', ['name' => $name])
                : __('integrations.chat_panel.said_no', ['name' => $name]));
    }

    /**
     * Asking for the account, once, for who may write in the chat.
     *
     * @param  ChatRepository  $repository
     * @param  Actor  $viewer
     * @param  IntegrationAccount  $account
     * @return Option<PageActionData>
     */
    private function askOf(ChatRepository $repository, Actor $viewer, IntegrationAccount $account): Option
    {
        $label = __('integrations.chat_panel.ask', ['name' => $this->names->nameOrGone($account->owner_actor_id)]);

        return Option::when($this->canAsk(
            $repository,
            $viewer,
            $account,
        ), static fn (): PageActionData => PageActionData::ofCommand(
            $label,
            AskForChatRepositoryCommand::class,
            $repository->id,
        ));
    }

    /**
     * Whether it can ask.
     *
     * @param  ChatRepository  $repository
     * @param  Actor  $viewer
     * @param  IntegrationAccount  $account
     * @return bool
     */
    private function canAsk(ChatRepository $repository, Actor $viewer, IntegrationAccount $account): bool
    {
        return ! $account->isOwnedBy($viewer)
            && ! $this->isOpenTo($repository, $account)
            && $this->lenders->requestFor($repository, $account)->isEmpty()
            && $this->policy->use($viewer, $repository);
    }

    /**
     * Whether the agents of the chat reach the repository with the account.
     */
    private function isOpenTo(ChatRepository $repository, IntegrationAccount $account): bool
    {
        return $repository->address()
            ->map($this->chatAccounts->opensIn([$repository->inbox_id], $account, ?))
            ->getOrElse(false);
    }

    /**
     * The projects of the chat whose repository is not there yet.
     *
     * @param  string  $chatId
     * @return list<ChatRepositoryLineData>
     */
    private function linesOfProjects(string $chatId): array
    {
        $listed = ChatRepository::query()->forChat($chatId)->whereNotNull('project_id')->select('project_id');
        $givenIds = ChatProject::query()->forChat($chatId)->whereNotIn('project_id', $listed)->textsOf('project_id');

        if ($givenIds === []) {
            return [];
        }

        $filters = ProjectFilters::all()->withRepository()->only($givenIds);

        return $this->projects->findMany($filters, new EveryById())
            ->map(static fn (ProjectContract $project): ChatRepositoryLineData => ChatRepositoryLineData::from([
                'key' => $project->id,
                'owner' => new None(),
                'name' => $project->name,
                'line' => __('integrations.chat_panel.no_repository'),
                'note' => __('integrations.chat_panel.project'),
                'remove' => new None(),
                'undo' => new None(),
                'ask' => new None(),
            ]))
            ->values()
            ->all();
    }

    /**
     * The line of an account that is on for every repository.
     */
    private static function lineOfAll(IntegrationAccount $account, bool $isNamed): ChatRepositoryLineData
    {
        $as = __('integrations.chat_panel.as', ['account' => $account->shortName()]);

        return ChatRepositoryLineData::from([
            'key' => $account->id,
            'owner' => new None(),
            'name' => __('integrations.chat_panel.all_repositories'),
            'line' => Option::when($isNamed, $as),
            'note' => __('integrations.chat_panel.new_ones_too'),
            'remove' => new None(),
            'undo' => new None(),
            'ask' => new None(),
        ]);
    }
}

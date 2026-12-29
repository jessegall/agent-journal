<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Engine\Actors\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\AnswerRepositoryRequest\AnswerRepositoryRequestCommand;
use Domain\Integrations\Data\RepositoryDecisionData;
use Domain\Integrations\Data\RequestedRepositoryData;
use Domain\Integrations\Data\RequestedRepositoryLineData;
use Domain\Integrations\Enums\RepositoryAnswer;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Policies\RepositoryRequestPolicy;

/**
 * Reads what the viewer can answer to the repositories somebody wants to reach.
 */
final readonly class RepositoryDecisionReader
{
    public function __construct(
        private CurrentActor $current,
        private RepositoryRequestPolicy $policy,
        private InboxesApi $inboxes,
    ) {}

    /**
     * The names of the chats that are still there, by their ids, read at once.
     *
     * @param  list<string>  $inboxIds
     * @return array<string, string>
     */
    public function chatNamesOf(array $inboxIds): array
    {
        return $this->inboxes->findManyById($inboxIds)
            ->mapWithKeys(static fn (InboxContract $chat): array => [$chat->id => $chat->label])
            ->all();
    }

    /**
     * The repositories that wait, with their answers, and those that got one; none for anyone but the user of the account.
     *
     * @param  RepositoryRequest  $request
     * @param  array<string, string>  $chatNames
     * @return RepositoryDecisionData
     */
    public function decisionOf(RepositoryRequest $request, array $chatNames): RepositoryDecisionData
    {
        if (! $this->policy->update($this->current->actor(), $request)) {
            return RepositoryDecisionData::from([
                'repositories' => [],
                'answersForAll' => [],
                'decided' => [],
            ]);
        }

        $waiting = $request->waitingRepositories();
        $isSingle = count($waiting) === 1;
        $chatName = Option::fromArraysValue($chatNames, $request->inbox_id)->getOrElse('');
        $lines = array_map($this->lineOf($request, ?, $chatName), $waiting);

        return RepositoryDecisionData::from([
            'repositories' => $lines,
            'consequence' => self::consequenceOf($request, $isSingle),
            'answersForAll' => match (true) {
                count($waiting) < 2 => [],
                default => self::buttonsOf($request),
            },
            'decided' => $request->decidedRepositories(),
        ]);
    }

    /**
     * One repository with what the account may do there.
     */
    private function lineOf(
        RepositoryRequest $request,
        RequestedRepositoryData $repository,
        string $chatName,
    ): RequestedRepositoryLineData {
        $rights = $repository->canWrite ? 'read_and_write' : 'read_only';

        $lineKey = $request->is_for_others
            ? 'integrations.repository_request.for_chat'
            : 'integrations.repository_request.as';

        $line = __($lineKey, [
            'account' => $request->account->shortName(),
            'chat' => $chatName,
            'rights' => __("integrations.repository_request.{$rights}"),
        ]);

        $name = $repository->address()->displayName();

        return RequestedRepositoryLineData::from([
            'repository' => $name,
            'line' => $line,
            'answers' => self::buttonsOf($request, new Some($name)),
        ]);
    }

    /**
     * What allowing does, in a line.
     */
    private static function consequenceOf(RepositoryRequest $request, bool $isSingle): string
    {
        if ($request->is_for_others) {
            return __('integrations.repository_request.works_as', ['account' => $request->account->shortName()]);
        }

        if ($isSingle) {
            return __('integrations.repository_request.opens_one');
        }

        return __('integrations.repository_request.opens_these');
    }

    /**
     * The answers there are for the repository, or for each that waits when none is given.
     *
     * @param  RepositoryRequest  $request
     * @param  Option<string>  $repository
     * @return list<PageActionData>
     */
    private static function buttonsOf(RepositoryRequest $request, Option $repository = new None()): array
    {
        $answers = $request->is_for_others
            ? [RepositoryAnswer::Denied, RepositoryAnswer::EveryChat, RepositoryAnswer::OneChat]
            : [RepositoryAnswer::Denied, RepositoryAnswer::OneChat];

        $named = $repository->map(static fn (string $name): array => ['repository' => $name])->getOrElse([]);
        $group = $request->is_for_others ? 'answer_for_others' : 'answer';
        $words = $repository->isDefined() ? $group : "{$group}_all";

        return array_map(static fn (RepositoryAnswer $answer): PageActionData => PageActionData::ofCommand(
            __("integrations.repository_request.{$words}.{$answer->value}"),
            AnswerRepositoryRequestCommand::class,
            $request->id,
            [
                'answer' => $answer,
                ...$named,
            ],
        ), $answers);
    }
}

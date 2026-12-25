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
     * The repositories that wait, with their answers, and those that got one; none for anyone but the user of the account.
     */
    public function decisionOf(RepositoryRequest $request): RepositoryDecisionData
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
        $lines = array_map($this->lineOf($request, ?), $waiting);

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
    private function lineOf(RepositoryRequest $request, RequestedRepositoryData $repository): RequestedRepositoryLineData
    {
        $rights = $repository->canWrite ? 'read_and_write' : 'read_only';

        $line = __($request->is_for_others
            ? 'integrations.repository_request.for_chat'
            : 'integrations.repository_request.as', [
                'account' => $request->account->shortName(),
                'chat' => $this->chatNameOf($request),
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
     * The name of the chat it is asked for.
     */
    private function chatNameOf(RepositoryRequest $request): string
    {
        return $this->inboxes->findById($request->inbox_id)
            ->map(static fn (InboxContract $chat): string => $chat->label)
            ->getOrElse('');
    }

    /**
     * What allowing does, in a line.
     */
    private static function consequenceOf(RepositoryRequest $request, bool $isSingle): string
    {
        if ($request->is_for_others) {
            return __('integrations.repository_request.works_as', ['account' => $request->account->shortName()]);
        }

        return $isSingle
            ? __('integrations.repository_request.opens_one')
            : __('integrations.repository_request.opens_these');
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

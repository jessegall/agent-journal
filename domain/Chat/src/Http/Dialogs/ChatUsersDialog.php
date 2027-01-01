<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Dialogs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Command;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DialogComponent;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use App\Http\Data\ReaderSettingData;
use App\Http\Data\ShareSectionData;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use Domain\Chat\Contracts\AgentAccessSource;
use Domain\Chat\Contracts\ChatShareSource;
use Domain\Chat\Data\AgentAccessLineData;
use Domain\Chat\Data\ChatUsersData;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\InboxFilters;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads who a chat can be shared with: every other user, with the choice to invite them to read along or to take part,
 * and to take the invitation back, with what its agents work with there. Only for a user who takes part in the chat,
 * and without choices for one who may not change it.
 */
#[DialogComponent('components/dialog/ChatUsersDialog')]
final readonly class ChatUsersDialog implements PageDialog
{
    public function __construct(
        private DialogRequest $request,
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private UserReader $users,
        private Journal $journal,
        private ChatPolicy $policy,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): ChatUsersData
    {
        $chatId = $this->request->recordId();
        $viewerId = $this->current->actor()->actorId();
        $filters = InboxFilters::all()->withMembers()->only($chatId);
        $chat = $this->inboxes->findMany($filters)->get($chatId) ?? throw new NotFoundHttpException();

        if ($chat->memberAccessOf($viewerId)->select(InboxAccess::Full)->isEmpty()) {
            throw new NotFoundHttpException();
        }

        $mayChange = $this->policy->update($chatId);
        $users = $this->changeableUsers($mayChange, $chat, $viewerId);

        return ChatUsersData::from([
            'line' => self::lineFor($users, $mayChange),
            'users' => $users,
            'accesses' => $this->accessesIn($chatId),
            'section' => $this->sectionFor($chatId),
        ]);
    }

    /**
     * The second way to share the chat; none while no domain has one for it.
     *
     * @param  string  $chatId
     * @return Option<ShareSectionData>
     */
    private function sectionFor(string $chatId): Option
    {
        foreach ($this->journal->extensions()->implementing(ChatShareSource::class)->make() as $source) {
            foreach ($source->sectionFor($chatId) as $section) {
                return new Some($section);
            }
        }

        return new None();
    }

    /**
     * What each other user may do in the chat, with the other choices.
     *
     * @param  InboxContract  $chat
     * @param  string  $viewerId
     * @return list<ReaderSettingData>
     */
    private function settingsOfOthers(InboxContract $chat, string $viewerId): array
    {
        $others = array_filter($this->users->all(), static fn (Actor $user): bool => $user->actorId() !== $viewerId);
        $settings = array_map($this->settingOf($chat, ?), $others);

        return array_values($settings);
    }

    /**
     * What an invitation does, why there is none to give, or that there is nobody to invite.
     *
     * @param  list<ReaderSettingData>  $users
     * @param  bool  $mayChange
     * @return string
     */
    private static function lineFor(array $users, bool $mayChange): string
    {
        if (! $mayChange) {
            return __('chat.users.owner_only');
        }

        if ($users === []) {
            return __('chat.users.nobody');
        }

        return __('chat.users.line');
    }

    /**
     * What the agents of the chat work with there, from every domain that gives them something.
     *
     * @param  string  $chatId
     * @return list<AgentAccessLineData>
     */
    private function accessesIn(string $chatId): array
    {
        $lines = [];

        foreach ($this->journal->extensions()->implementing(AgentAccessSource::class)->make() as $source) {
            $lines = [...$lines, ...$source->accessesIn($chatId, $this->current->actor())];
        }

        return $lines;
    }

    /**
     * The user with what they may do in the chat now, and the other choices.
     */
    private function settingOf(InboxContract $chat, Actor $user): ReaderSettingData
    {
        $userId = $user->actorId();
        $currentAccess = $chat->memberAccessOf($userId);
        $isMember = $currentAccess->isDefined();

        $choices = [self::choiceOf(
            __('chat.users.not_invited'),
            RemoveInboxMemberCommand::class,
            $chat->id,
            ['member' => $userId],
            ! $isMember,
        )];

        $command = $isMember ? ChangeInboxAccessCommand::class : AddInboxMemberCommand::class;

        foreach ([InboxAccess::Read, InboxAccess::Full] as $access) {
            $isCurrent = $currentAccess->select($access)->isDefined();

            $choices[] = self::choiceOf(
                $access->label(),
                $command,
                $chat->id,
                [
                    'member' => $userId,
                    'access' => $access->value,
                ],
                $isCurrent,
            );
        }

        return ReaderSettingData::from([
            'title' => $user->name(),
            'choices' => $choices,
        ]);
    }

    /**
     * One choice of what a user may do.
     *
     * @param  string  $label
     * @param  class-string<Command>  $command
     * @param  string  $chatId
     * @param  array<string, string>  $values
     * @param  bool  $isCurrent
     * @return ReaderChoiceData
     */
    private static function choiceOf(
        string $label,
        string $command,
        string $chatId,
        array $values,
        bool $isCurrent,
    ): ReaderChoiceData {
        return ReaderChoiceData::ofAction(PageActionData::ofCommand($label, $command, $chatId, $values), $isCurrent);
    }

    /**
     * The users whose settings may be changed.
     *
     * @param  bool  $mayChange
     * @param  InboxContract  $chat
     * @param  string  $viewerId
     * @return list<ReaderSettingData>
     */
    private function changeableUsers(bool $mayChange, InboxContract $chat, string $viewerId): array
    {
        if (! $mayChange) {
            return [];
        }

        return $this->settingsOfOthers($chat, $viewerId);
    }
}

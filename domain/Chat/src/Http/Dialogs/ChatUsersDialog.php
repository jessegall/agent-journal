<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Dialogs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Actors\CurrentActor;
use App\Http\Attributes\DialogComponent;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use App\Http\Data\ReaderSettingData;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use Domain\Chat\Data\ChatUsersData;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\InboxFilters;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads who a chat can be shared with: every other user, with the choice to invite them to read along or to take part,
 * and to take the invitation back. Only for a user who takes part in the chat.
 */
#[DialogComponent('components/dialog/ChatUsersDialog')]
final readonly class ChatUsersDialog implements PageDialog
{
    public function __construct(
        private DialogRequest $request,
        private InboxesApi $inboxes,
        private ChatPolicy $policy,
        private CurrentActor $current,
        private UserReader $users,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): ChatUsersData
    {
        $chatId = $this->request->recordId();

        if (! $this->policy->write($chatId)) {
            throw new NotFoundHttpException();
        }

        $viewerId = $this->current->actor()->actorId();
        $others = array_filter($this->users->all(), static fn (Actor $user): bool => $user->actorId() !== $viewerId);
        $settings = array_map($this->settingOf($chatId, ?), $others);

        return ChatUsersData::from(['users' => array_values($settings)]);
    }

    /**
     * The user with what they may do in the chat now, and the other choices.
     */
    private function settingOf(string $chatId, Actor $user): ReaderSettingData
    {
        $userId = $user->actorId();
        $isMember = in_array($userId, $this->inboxes->memberActorIds($chatId), true);
        $mayWrite = $this->inboxes->findMany(InboxFilters::writableBy($user)->only($chatId))->isNotEmpty();

        $choices = [self::choiceOf(
            __('chat.users.not_invited'),
            RemoveInboxMemberCommand::class,
            $chatId,
            ['member' => $userId],
            ! $isMember,
        )];

        foreach ([InboxAccess::Read, InboxAccess::Full] as $access) {
            $choices[] = self::choiceOf(
                $access->label(),
                $isMember ? ChangeInboxAccessCommand::class : AddInboxMemberCommand::class,
                $chatId,
                [
                    'member' => $userId,
                    'access' => $access->value,
                ],
                $isMember && $mayWrite === $access->is(InboxAccess::Full),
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
     * @param  class-string  $command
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
}

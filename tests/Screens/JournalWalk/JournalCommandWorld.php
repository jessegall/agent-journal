<?php

declare(strict_types=1);

namespace Tests\Screens\JournalWalk;

use App\Engine\Domains\Concerns\ComparesSelf;
use Tests\Support\ScreenWalk\ScreenMove;
use Tests\Support\ScreenWalk\WalkedScreen;

/**
 * What a user finds when they type journal in a project's folder.
 */
enum JournalCommandWorld: string
{
    use ComparesSelf;

    case NotLinked = 'a folder without a journal';
    case ConnectedMachine = 'Journal Connect outside a linked folder';
    case UnknownFolder = 'a folder with a link the user did not make on this machine';
    case FirstChat = 'a linked folder without a chat';
    case SeveralJournals = 'a folder linked to two journals';
    case AllowedChat = 'a folder with an earlier chat its owner allows to go on';
    case UnansweredChat = 'a folder with an earlier chat whose owner does not answer in time';
    case BrokenChats = 'a journal that cannot give the chats of a folder';
    case JournalDown = 'a journal that does not answer until it is tried again';
    case LeftoverLogins = 'a folder that still holds logins of old chats';
    case NewerClient = 'a journal that runs a newer journal command';
    case AllowAgents = 'journal agents allow';
    case SwitchKey = 'journal switch-key';
    case Updates = 'journal updates';
    case ProjectFiles = 'journal tools';
    case UnsentFiles = 'journal tools with files the journal does not have';
    case RunningChat = 'journal settings beside a running chat';
    case RunningChats = 'journal settings beside two running chats';
    case EndedChat = 'a chat the journal ended while its driver ran';
    case ResumableSession = 'journal in a folder with an earlier Claude Code session';

    /**
     * What the user types after journal.
     *
     * @return list<string>
     */
    public function arguments(): array
    {
        return match ($this) {
            self::AllowAgents => ['agents', 'allow', '--image', 'an-image'],
            self::UnansweredChat => ['--continue'],
            self::SwitchKey => ['switch-key'],
            self::Updates => ['updates'],
            self::ProjectFiles, self::UnsentFiles => ['tools'],
            self::RunningChat, self::RunningChats => ['settings'],
            default => [],
        };
    }

    /**
     * The move on a screen the world's walks only pass, and the way out when it shows again; none on one they tour.
     */
    public function passingMove(WalkedScreen $screen, int $visit): ScreenMove|null
    {
        if ($this->is(self::ConnectedMachine)) {
            $choice = match ($screen->key) {
                'machine-home' => $visit === 1 ? 'item:open' : 'item:stop',
                'machine-window' => 'key:text:b',
                'machine-confirmation' => 'item:accept',
                default => 'key:escape',
            };

            return $screen->move($choice);
        }

        $moves = match ($this) {
            self::NotLinked,
            self::ConnectedMachine,
            self::FirstChat,
            self::SwitchKey,
            self::Updates,
            self::ProjectFiles,
            self::RunningChat,
            self::AllowAgents => [],
            self::AllowedChat, self::BrokenChats => ['start' => 'key:text:c'],
            self::UnknownFolder, self::UnansweredChat => ['start' => 'key:escape'],
            self::LeftoverLogins, self::EndedChat => ['start' => 'item:start'],
            self::UnsentFiles => [
                'project-files' => 'item:send',
                'failure' => 'key:escape',
            ],
            self::ResumableSession => ['start' => 'key:text:s'],
            self::RunningChats => ['settings' => 'key:escape'],
            self::SeveralJournals, self::JournalDown, self::NewerClient => ['start' => 'key:escape'],
        };

        if (! isset($moves[$screen->key])) {
            return null;
        }

        if ($visit === 1) {
            return $screen->move($moves[$screen->key]);
        }

        return $screen->exitMove();
    }

    /**
     * The screens a tour of the world has to show, by their keys.
     *
     * @return list<string>
     */
    public function screens(): array
    {
        return match ($this) {
            self::NotLinked => ['folder-not-connected'],
            self::ConnectedMachine => ['machine-home', 'machine-window', 'machine-confirmation'],
            self::UnknownFolder => ['unknown-folder'],
            self::FirstChat => ['start', 'start-choice model', 'connection', 'project-files', 'profiles', 'chats'],
            self::SeveralJournals => ['choose-server'],
            self::AllowedChat => ['chats', 'waiting-for-owner'],
            self::UnansweredChat => ['waiting-for-owner', 'failure'],
            self::BrokenChats => ['failure'],
            self::JournalDown => ['journal-offline'],
            self::LeftoverLogins => ['leftover-logins'],
            self::NewerClient => ['renew-client'],
            self::AllowAgents => ['allow-agents'],
            self::SwitchKey => ['switch-key'],
            self::Updates => ['updates'],
            self::ProjectFiles => ['project-files', 'open-page', 'comparing'],
            self::UnsentFiles => ['transfer', 'confirm-send', 'moving'],
            self::RunningChat => ['settings', 'start-choice model'],
            self::RunningChats => ['running-conversations'],
            self::EndedChat => ['disconnected'],
            self::ResumableSession => ['driver-sessions'],
        };
    }
}

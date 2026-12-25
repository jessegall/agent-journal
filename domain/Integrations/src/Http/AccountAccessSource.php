<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\AgentAccessSource;
use Domain\Chat\Data\AgentAccessLineData;
use Domain\Integrations\Commands\LimitChats\LimitChatsCommand;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Http\Support\ChatAccountLineReader;
use Domain\Integrations\Models\IntegrationAccount;
use Override;

/**
 * The accounts the agents of a chat work with, so who invites somebody sees what that user reaches through them.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class AccountAccessSource implements AgentAccessSource
{
    public function __construct(private ChatAccountLineReader $accounts) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accessesIn(string $chatId, Actor $viewer): array
    {
        $lines = [];

        foreach ($this->accounts->accountsIn($chatId, $viewer) as $account) {
            $access = $this->accounts->accessOf($account, $chatId);

            if ($access->isNot(ChatAccountAccess::Off)) {
                $lines[] = AgentAccessLineData::from([
                    'title' => $account->title(),
                    'line' => self::lineOf($access),
                    'action' => self::limitingOf($account, $access, $chatId, $viewer),
                ]);
            }
        }

        return $lines;
    }

    /**
     * How far the agents may go.
     */
    private static function lineOf(ChatAccountAccess $access): string
    {
        return match ($access) {
            ChatAccountAccess::All => __('integrations.chat_panel.all_repositories'),
            ChatAccountAccess::Chosen => __('integrations.chat_panel.chosen_repositories'),
            default => $access->label(),
        };
    }

    /**
     * Limiting an account of the viewer that opens every repository to that of the project of the chat.
     *
     * @param  IntegrationAccount  $account
     * @param  ChatAccountAccess  $access
     * @param  string  $chatId
     * @param  Actor  $viewer
     * @return Option<PageActionData>
     */
    private static function limitingOf(
        IntegrationAccount $account,
        ChatAccountAccess $access,
        string $chatId,
        Actor $viewer,
    ): Option {
        if ($access->isNot(ChatAccountAccess::All) || ! $account->isOwnedBy($viewer)) {
            return new None();
        }

        $label = __('integrations.limit_chats.action');

        return new Some(
            PageActionData::ofCommand($label, LimitChatsCommand::class, $account->id, ['inboxIds' => [$chatId]]),
        );
    }
}

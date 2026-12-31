<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Integrations\Commands\DeleteRepositoryGrant\DeleteRepositoryGrantCommand;
use Domain\Integrations\Models\RepositoryGrant;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A repository others reach with an account, on the page of that account.
 */
#[TypeScript]
final class AccountGrantLineData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $name
     * @param  string  $line  where they reach it
     * @param  PageActionData  $stop  takes it back
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $line,
        public readonly PageActionData $stop,
    ) {}

    /**
     * What one grant gives, with the button that stops it.
     *
     * @param  RepositoryGrant  $grant
     * @param  array<string, string>  $chatNames
     * @return self
     */
    public static function ofGrant(RepositoryGrant $grant, array $chatNames): AccountGrantLineData
    {
        $chatName = $grant->inbox_id->map(
            static fn (string $inboxId): string => Option::fromArraysValue($chatNames, $inboxId)
                ->getOrElse(__('integrations.account_chats.deleted_chat')),
        );

        return self::from([
            'key' => $grant->id,
            'name' => $grant->displayName(),
            'line' => $chatName->getOrElse(__('integrations.account_chats.every_chat')),
            'stop' => PageActionData::ofCommand(
                __('integrations.account_chats.stop'),
                DeleteRepositoryGrantCommand::class,
                $grant->id,
            ),
        ]);
    }
}

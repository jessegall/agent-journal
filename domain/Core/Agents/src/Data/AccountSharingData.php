<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ReaderSettingData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The choices an account's owner can make about who may use it.
 */
#[TypeScript]
final class AccountSharingData extends JournalData
{
    /**
     * @param  ReaderSettingData  $everyone
     * @param  bool  $isForEveryone
     * @param  list<ReaderSettingData>  $users  each user with the choice of whether they may use the account
     */
    public function __construct(
        public readonly ReaderSettingData $everyone,
        public readonly bool $isForEveryone,
        #[DataCollectionOf(ReaderSettingData::class)]
        public readonly array $users,
    ) {}
}

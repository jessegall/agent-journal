<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Http\Data\CreationOptionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The new chat form: its texts, the profiles, projects and accounts to choose from, and the address it posts to.
 */
#[TypeScript]
final class NewChatFormData extends Data
{
    /**
     * @param  list<NewChatProfileData>  $profiles
     * @param  list<CreationOptionData>  $projects
     * @param  list<NewChatAccountData>  $accounts
     */
    public function __construct(
        public readonly string $title,
        public readonly string $nameLabel,
        public readonly string $namePlaceholder,
        public readonly string $profileLabel,
        public readonly string $noProfileLabel,
        #[DataCollectionOf(NewChatProfileData::class)]
        public readonly array $profiles,
        public readonly string $projectLabel,
        public readonly string $noProjectLabel,
        #[DataCollectionOf(CreationOptionData::class)]
        public readonly array $projects,
        public readonly string $agentLabel,
        #[DataCollectionOf(NewChatAccountData::class)]
        public readonly array $accounts,
        public readonly string $modelLabel,
        public readonly string $effortLabel,
        public readonly string $noAccountText,
        public readonly string $addAccountLabel,
        public readonly string $addAccountHref,
        public readonly string $startLabel,
        public readonly string $url,
    ) {}
}

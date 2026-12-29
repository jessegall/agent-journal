<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Chat\ChatDomain;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the agents of a chat may use: the accounts with what they may do with each, and the repositories they reach.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatIntegrationsData extends JournalData
{
    /**
     * @param  list<ChatIntegrationData>  $accounts
     * @param  bool  $hasRepositories  whether one of the accounts has repositories, so their list is shown
     * @param  list<ChatRepositoryLineData>  $repositories
     * @param  Option<string>  $emptyNote  what is kept for later while no account uses the list
     * @param  bool  $canAdd  whether the viewer can put a repository on the list
     * @param  bool  $isOnMachine  whether an agent works in a terminal on the computer of its user, with the sign-in there
     * @param  string  $manageHref  the Integrations page
     */
    public function __construct(
        #[DataCollectionOf(ChatIntegrationData::class)]
        public readonly array $accounts,
        public readonly bool $hasRepositories,
        #[DataCollectionOf(ChatRepositoryLineData::class)]
        public readonly array $repositories,
        public readonly Option $emptyNote,
        public readonly bool $canAdd,
        public readonly bool $isOnMachine,
        public readonly string $manageHref,
    ) {}
}

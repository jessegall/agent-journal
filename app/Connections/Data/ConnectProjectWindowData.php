<?php

declare(strict_types=1);

namespace App\Connections\Data;

use App\Web\Creation\Buildable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Connected projects window: the server a line connects to, by name and origin, whether it may issue lines now,
 * what the current release offers, the projects a Join line can join, the owner's install attempts, and every
 * connected folder. An issued line is never part of it, so it never enters the page's history.
 */
#[TypeScript]
final class ConnectProjectWindowData extends Data
{
    /** @use Buildable<ConnectProjectWindowDataFields> */
    use Buildable;

    protected const string FIELDS = ConnectProjectWindowDataFields::class;

    /**
     * @param  list<IntegrationAccountData>  $importAccounts  the owner's connected accounts that can read repositories
     * @param  list<IntegrationRepositoryData>  $repositories  what the owner's search through one of them found
     * @param  list<string>  $pauseReasons  why the server issues no install line now, one sentence each
     * @param  list<JoinTargetData>  $projects
     */
    public function __construct(
        public readonly string $serverName,
        public readonly string $origin,
        public readonly bool $canIssue,
        public readonly array $pauseReasons,
        public readonly ReleaseOfferData $release,
        #[DataCollectionOf(JoinTargetData::class)]
        public readonly array $projects,
        public readonly InstallAttemptListData $attempts,
        public readonly BindingListData $bindings,
        public readonly ProjectImportListData $imports,
        #[DataCollectionOf(IntegrationAccountData::class)]
        public readonly array $importAccounts,
        #[DataCollectionOf(IntegrationRepositoryData::class)]
        public readonly array $repositories,
    ) {}
}

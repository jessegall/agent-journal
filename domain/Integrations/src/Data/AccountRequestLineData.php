<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What somebody asks of an account, on the page of that account.
 */
#[TypeScript]
final class AccountRequestLineData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $line  who asks, and for which chat
     * @param  RequestedRepositoryLineData  $repository
     */
    public function __construct(
        public readonly string $key,
        public readonly string $line,
        public readonly RequestedRepositoryLineData $repository,
    ) {}
}

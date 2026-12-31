<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * That the provider of an account is busy, and until when the card says so.
 */
#[TypeScript]
final class AccountBusyData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly CarbonImmutable $until,
    ) {}

    /**
     * The busy provider by its name.
     */
    public static function ofProvider(string $provider, CarbonImmutable $until): self
    {
        return new self(__('agents.account.provider_busy', ['provider' => $provider]), $until);
    }
}

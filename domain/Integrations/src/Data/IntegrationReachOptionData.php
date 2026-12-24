<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\IntegrationReach;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One choice of where an integration is used.
 */
#[TypeScript]
final class IntegrationReachOptionData extends JournalData
{
    public function __construct(
        public readonly IntegrationReach $value,
        public readonly string $label,
    ) {}

    /**
     * Every choice, the narrowest first.
     *
     * @return list<self>
     */
    public static function choices(): array
    {
        return array_map(
            static fn (IntegrationReach $reach): self => new self($reach, $reach->label()),
            IntegrationReach::cases(),
        );
    }
}

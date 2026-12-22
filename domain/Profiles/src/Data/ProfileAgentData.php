<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an agent of a profile runs on, and every driver it could run on instead.
 */
#[TypeScript]
final class ProfileAgentData extends JournalData
{
    /**
     * @param  string  $driver
     * @param  string  $model
     * @param  string  $effort
     * @param  list<ProfileDriverData>  $drivers
     */
    public function __construct(
        public readonly string $driver,
        public readonly string $model,
        public readonly string $effort,
        #[DataCollectionOf(ProfileDriverData::class)]
        public readonly array $drivers,
    ) {}
}

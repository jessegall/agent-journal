<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The model a profile's agents run on one driver, and how hard it thinks.
 */
#[TypeScript]
final class DriverChoiceData extends JournalData
{
    /**
     * @param  string  $driver  the key of the driver's provider
     * @param  string  $model
     * @param  string  $effort
     */
    public function __construct(
        #[Max(32)]
        public readonly string $driver,
        #[Max(64)]
        public readonly string $model,
        #[Max(32)]
        public readonly string $effort,
    ) {}
}

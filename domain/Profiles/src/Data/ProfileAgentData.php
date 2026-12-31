<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Http\Attributes\ChangedBy;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The driver an agent of a profile runs on, and every driver there is with the model and effort chosen for it.
 */
#[TypeScript]
#[ChangedBy(AccountEvent::class)]
final class ProfileAgentData extends JournalData
{
    /**
     * @param  string  $driver
     * @param  list<ProfileDriverData>  $drivers
     */
    public function __construct(
        public readonly string $driver,
        #[DataCollectionOf(ProfileDriverData::class)]
        public readonly array $drivers,
    ) {}
}

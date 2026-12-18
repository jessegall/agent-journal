<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Whether one domain is switched on or off, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class DomainSwitchResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $domain
     * @param  bool  $isOn
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $domain,
        public readonly bool $isOn,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}

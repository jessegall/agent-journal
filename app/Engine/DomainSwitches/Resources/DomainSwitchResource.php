<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Whether one domain is switched on or off, as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class DomainSwitchResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $domain,
        public readonly bool $isOn,
    ) {}
}

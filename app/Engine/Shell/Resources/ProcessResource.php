<?php

declare(strict_types=1);

namespace App\Engine\Shell\Resources;

use App\Casts\OptionCast;
use App\Engine\Data\JournalResource;
use App\Engine\Shell\Enums\ProcessStatus;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A process as it is sent out: its output left out until it finished.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProcessResource extends JournalResource
{
    /**
     * @param  Option<string>  $output
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $command,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $output,
        public readonly ProcessStatus $status,
    ) {}
}

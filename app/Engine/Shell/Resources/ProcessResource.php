<?php

declare(strict_types=1);

namespace App\Engine\Shell\Resources;

use App\Casts\OptionCast;
use App\Engine\Shell\Enums\ProcessState;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A process as it is sent out: its output left out until it finished.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProcessResource extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $command,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $output,
        public readonly ProcessState $state,
    ) {}
}

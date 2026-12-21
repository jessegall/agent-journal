<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Data;

use App\Engine\Data\CommandData;
use App\Engine\Records\Attributes\ExternalId;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * The next whole lines of a text an agent shows in its terminal: which text they belong to, and their place in it.
 */
final class RunTextPieceData extends CommandData
{
    /**
     * @param  string  $textId  the driver's own id of the text
     * @param  int  $index  the place of the lines among the pieces of the text, from zero
     * @param  string  $words  empty when the text ended with the piece before
     */
    public function __construct(
        #[ExternalId('the driver')]
        public readonly string $textId,
        #[Min(0)]
        public readonly int $index,
        #[Present, Max(100_000)]
        public readonly string $words,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $textId, int $index, string $words): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}

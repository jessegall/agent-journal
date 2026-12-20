<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\CommandData;
use App\Engine\Sessions\Attributes\WithoutKey;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a message's body is changed to.
 */
final class UpdateMessageData extends CommandData
{
    public function __construct(
        #[Max(20000), WithoutKey]
        public readonly string $body,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $body): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}

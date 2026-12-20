<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Drivers\DisposableAgents\Reply;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * A reply that is a short name.
 */
final class NamedReply extends Reply
{
    public function __construct(
        #[Max(60)]
        public readonly string $name,
    ) {}
}

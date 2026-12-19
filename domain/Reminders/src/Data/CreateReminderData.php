<?php

declare(strict_types=1);

namespace Domain\Reminders\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Carbon\CarbonImmutable;
use Laravel\Mcp\Request;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;

/**
 * What a new reminder is made with.
 */
final class CreateReminderData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(400)]
        public readonly string $title,
        #[WithCast(DateTimeInterfaceCast::class, format: ['Y-m-d\\TH:i:sP', 'Y-m-d H:i'])]
        public readonly CarbonImmutable $dueAt,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $title, CarbonImmutable $dueAt): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The value class built from the tool's arguments, read its own way and checked by its rules.
     */
    #[Override]
    public static function fromTool(Request $request): static
    {
        return self::validateAndCreate([
            'title' => $request->string('title')->toString(),
            'dueAt' => $request->string('due_at')->toString(),
        ]);
    }
}

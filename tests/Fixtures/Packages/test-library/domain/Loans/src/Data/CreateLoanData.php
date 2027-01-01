<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Laravel\Mcp\Request;
use Override;
use Spatie\LaravelData\Attributes\Validation\Exists;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a new record is made with.
 */
final class CreateLoanData extends CommandData
{
    public function __construct(
        #[Ulid, Exists('test_library_shelves', 'id')]
        public readonly string $shelfId,
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
    ) {}

    /**
     * The values checked by their rules.
     */
    public static function new(string $shelfId, string $title): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The shelf and the title as the tool names them.
     */
    #[Override]
    public static function fromTool(Request $request): static
    {
        return self::new($request->string('shelf')->toString(), $request->string('title')->toString());
    }
}

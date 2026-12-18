<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Domain\Toolkits\Contracts\ToolkitHolder;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An image a toolkit can be put on, and whether it was saved with it.
 */
#[TypeScript]
final class ImageChoiceData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $recordId,
        public readonly string $name,
        public readonly string $href,
        public readonly bool $hasToolkit,
    ) {}

    /**
     * The image as a choice for the toolkit of the key.
     */
    public static function of(ToolkitHolder $holder, string $toolkitKey): self
    {
        $image = $holder->image();

        return new self($holder->recordId(), $holder->name(), $holder->href(), $image->holds($toolkitKey));
    }
}

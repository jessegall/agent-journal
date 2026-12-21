<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Domain\Chat\Attributes\PinnableDestination;
use Domain\Chat\Dto\PinDestination;
use Illuminate\Container\Container;
use Laravel\Mcp\Request;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What to pin at the top of a chat: the words that say what is there, and the web address, record or message they open.
 */
final class CreateChatPinData extends CommandData
{
    /**
     * The most characters the words of a pin hold.
     */
    public const int TEXT_LIMIT = 120;

    public function __construct(
        #[Trimmed]
        #[Max(self::TEXT_LIMIT)]
        public readonly string $text,
        #[Trimmed]
        #[Max(2000), PinnableDestination]
        public readonly string $destination,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $text, string $destination): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The words and what they open as the tool gives them, a record named by its number refused.
     */
    #[Override]
    public static function fromTool(Request $request): static
    {
        $destination = $request->string('destination')->trim()->toString();

        foreach (new PinDestination($destination)->reference() as $reference) {
            self::assertNamedById($reference);
        }

        return self::new($request->string('text')->toString(), $destination);
    }

    /**
     * Fails for a record named by its number.
     */
    private static function assertNamedById(RecordReference $reference): void
    {
        Container::getInstance()->make(RecordTypeRegistry::class)->referenceOf($reference->toText());
    }
}

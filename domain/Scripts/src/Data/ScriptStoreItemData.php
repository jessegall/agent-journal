<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use App\Http\Support\ViewerTimeZone;
use Domain\Scripts\Models\ScriptStoreValue;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One value a script keeps, as the Store panel shows it: its name, whose it is, the value and when it changed.
 */
#[TypeScript]
final class ScriptStoreItemData extends JournalData
{
    /**
     * How the panel writes when a value last changed.
     */
    private const string CHANGED_FORMAT = 'j M Y, H:i';

    /**
     * @param  string  $key
     * @param  string  $name
     * @param  string  $owner  the actor's name, or every script for a shared value
     * @param  string  $value
     * @param  string  $changed
     * @param  PageActionData|Optional  $clear  Clear for a shared value, which asks first; left out for a value of this script
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $owner,
        public readonly string $value,
        public readonly string $changed,
        public readonly PageActionData|Optional $clear = new Optional(),
    ) {}

    /**
     * The kept value as the panel shows it, with whose it is.
     */
    public static function ofValue(ScriptStoreValue $value, string $owner, ViewerTimeZone $zone): self
    {
        $resource = $value->asResource();
        $changed = $zone->timeOf($resource->updatedAt->toImmutable())->format(self::CHANGED_FORMAT);

        return new self($value->id, $value->name, $owner, self::textOf($resource->value->value), $changed);
    }

    /**
     * A text as it is written, and a number or yes or no as JSON, without escaped slashes, accents or quotes.
     */
    private static function textOf(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        return (string) json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * A shared value as the panel shows it, with its own Clear.
     */
    public static function ofSharedValue(
        ScriptStoreValue $value,
        string $owner,
        PageActionData $clear,
        ViewerTimeZone $zone,
    ): self {
        $item = self::ofValue($value, $owner, $zone);

        return new self(
            $item->key,
            $item->name,
            $item->owner,
            $item->value,
            $item->changed,
            $clear,
        );
    }
}

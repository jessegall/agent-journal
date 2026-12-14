<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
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
     * @param  string  $whose  the actor's name, or every script for a shared value
     * @param  string  $value
     * @param  string  $changed
     * @param  string|Optional  $sharedNote  the scripts that use a shared value; left out for a value of this script
     * @param  string|Optional  $clearHref  the address that clears a shared value; left out for a value of this script
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $whose,
        public readonly string $value,
        public readonly string $changed,
        public readonly string|Optional $sharedNote = new Optional(),
        public readonly string|Optional $clearHref = new Optional(),
    ) {}

    /**
     * The kept value as the panel shows it, with whose it is.
     */
    public static function ofValue(ScriptStoreValue $value, string $whose): self
    {
        $resource = $value->asResource();
        $changed = $resource->updatedAt->format(self::CHANGED_FORMAT);

        return new self($value->id, $value->name, $whose, (string) json_encode($resource->value->value), $changed);
    }

    /**
     * A shared value as the panel shows it, with the scripts that use it and the address of its own Clear.
     */
    public static function ofSharedValue(
        ScriptStoreValue $value,
        string $whose,
        string $sharedNote,
        string $clearHref,
    ): self {
        $item = self::ofValue($value, $whose);

        return new self(
            $item->key,
            $item->name,
            $item->whose,
            $item->value,
            $item->changed,
            $sharedNote,
            $clearHref,
        );
    }
}

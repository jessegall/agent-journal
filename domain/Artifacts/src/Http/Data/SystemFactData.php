<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a short list: a name and what it is.
 */
#[TypeScript]
final class SystemFactData extends JournalData
{
    /**
     * @param  string  $label
     * @param  Option<string>  $value
     * @param  bool  $isGood
     */
    public function __construct(
        public readonly string $label,
        public readonly Option $value,
        public readonly bool $isGood,
    ) {}

    /**
     * A line with what it is, marked as in order or not.
     */
    public static function judged(string $label, string $value, bool $isGood): self
    {
        return self::from([
            'label' => $label,
            'value' => $value,
            'isGood' => $isGood,
        ]);
    }

    /**
     * A line with what it is, which is in order.
     */
    public static function good(string $label, string $value): self
    {
        return self::judged($label, $value, true);
    }

    /**
     * A line with what it is, which is not marked as in order.
     */
    public static function plain(string $label, string $value): self
    {
        return self::judged($label, $value, false);
    }

    /**
     * A line that is only its name.
     */
    public static function bare(string $label): self
    {
        return self::from([
            'label' => $label,
            'value' => new None(),
            'isGood' => false,
        ]);
    }
}

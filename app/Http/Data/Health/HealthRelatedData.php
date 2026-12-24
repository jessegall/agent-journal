<?php

declare(strict_types=1);

namespace App\Http\Data\Health;

use App\Engine\Data\JournalData;
use App\Engine\Health\Dto\MeasureState;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Another measure of the same alert: the one that causes it, or one that is slower because of it.
 */
#[TypeScript]
final class HealthRelatedData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $value
     * @param  Option<string>  $since  an ISO 8601 time
     * @param  string  $href
     */
    public function __construct(
        public readonly string $name,
        public readonly string $value,
        public readonly Option $since,
        public readonly string $href,
    ) {}

    /**
     * The measure that leads the alert, by what went wrong.
     */
    public static function ofLead(MeasureState $state): self
    {
        return self::named($state->measure()->alertTitle(), $state);
    }

    /**
     * A measure that is part of the alert, by what is measured.
     */
    public static function fromMeasureState(MeasureState $state): self
    {
        return self::named($state->measure()->label(), $state);
    }

    /**
     * The measure under the name.
     */
    private static function named(string $name, MeasureState $state): self
    {
        $measure = $state->measure();
        $value = $measure->unit()->write($state->point->value);

        return new self($name, $value, $state->since(), route('settings.health.show', $measure));
    }
}

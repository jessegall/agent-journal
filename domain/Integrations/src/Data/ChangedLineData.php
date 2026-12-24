<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\LineChange;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A line about an action in the review of a change: a value it takes or what it says, and whether that came or went.
 */
#[TypeScript]
final class ChangedLineData extends JournalData
{
    /**
     * @param  string  $text
     * @param  LineChange  $change
     * @param  Option<string>  $name  the name of a value the action takes
     */
    public function __construct(
        public readonly string $text,
        public readonly LineChange $change,
        public readonly Option $name = new None(),
    ) {}

    /**
     * What a text of an action was and what it is now; the text itself when it stayed.
     *
     * @param  Option<string>  $before
     * @param  Option<string>  $after
     * @return list<self>
     */
    public static function ofTexts(Option $before, Option $after): array
    {
        if ($before->isSameAs($after)) {
            return self::ofText($after, LineChange::Kept);
        }

        return [...self::ofText($before, LineChange::Removed), ...self::ofText($after, LineChange::Added)];
    }

    /**
     * The values both take that are not in the other one, the older ones first.
     *
     * @param  list<ActionFieldData>  $before
     * @param  list<ActionFieldData>  $after
     * @return list<self>
     */
    public static function ofChangedFields(array $before, array $after): array
    {
        $old = array_values(ActionFieldLineData::collect($before));
        $new = array_values(ActionFieldLineData::collect($after));

        return [
            ...self::ofFields(self::missingFrom($new, $old), LineChange::Removed),
            ...self::ofFields(self::missingFrom($old, $new), LineChange::Added),
        ];
    }

    /**
     * A line for each value.
     *
     * @param  list<ActionFieldLineData>  $fields
     * @param  LineChange  $change
     * @return list<self>
     */
    public static function ofFields(array $fields, LineChange $change): array
    {
        $lines = [];

        foreach ($fields as $field) {
            $lines[] = self::from([
                'text' => $field->type,
                'change' => $change,
                'name' => $field->name,
            ]);
        }

        return $lines;
    }

    /**
     * The line of the text, when there is one.
     *
     * @param  Option<string>  $text
     * @param  LineChange  $change
     * @return list<self>
     */
    private static function ofText(Option $text, LineChange $change): array
    {
        $lines = [];

        foreach ($text as $line) {
            $lines[] = self::from([
                'text' => $line,
                'change' => $change,
            ]);
        }

        return $lines;
    }

    /**
     * The values that do not stand in the others with the same name and type.
     *
     * @param  list<ActionFieldLineData>  $others
     * @param  list<ActionFieldLineData>  $fields
     * @return list<ActionFieldLineData>
     */
    private static function missingFrom(array $others, array $fields): array
    {
        $known = array_column($others, 'type', 'name');

        return array_values(array_filter(
            $fields,
            static fn (ActionFieldLineData $field): bool => ($known[$field->name] ?? null) !== $field->type,
        ));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Plugins\Dashboards;

use App\Engine\Options\Option;
use Domain\Plugins\Enums\DashboardBarOrder;
use Domain\Plugins\Enums\DashboardBlockType;
use Domain\Plugins\Enums\DashboardTone;
use Domain\Plugins\Enums\DashboardValueType;
use Domain\Plugins\Exceptions\DashboardRefused;

/**
 * The fields an object in the JSON of a dashboard may have. Any other field is refused.
 */
final readonly class BlockShape
{
    /**
     * The most characters of a title or a label, of a note beside it, of a button, of a text and of code.
     */
    public const int LABEL_LIMIT = 120;

    private const int NOTE_LIMIT = 200;

    private const int BUTTON_LIMIT = 40;

    private const int TEXT_LIMIT = 20_000;

    private const int CODE_LIMIT = 100_000;

    /**
     * The most entries of a list or a table.
     */
    private const int ENTRIES_LIMIT = 1_000;

    private const int COLUMNS_LIMIT = 12;

    /**
     * The field of an entry that names the page it opens, which no column of a table can be.
     */
    private const string OPEN = 'open';

    /**
     * @param  array<string, BlockField>  $fields
     */
    public function __construct(private array $fields) {}

    /**
     * What a block of this type may hold.
     */
    public static function ofType(DashboardBlockType $type): self
    {
        $title = ['title' => BlockField::text(self::LABEL_LIMIT)->optional()];

        $fields = match ($type) {
            DashboardBlockType::SideBySide => ['blocks' => BlockField::anything()],
            DashboardBlockType::Card => [
                ...$title,
                'blocks' => BlockField::anything(),
            ],
            DashboardBlockType::Heading => ['text' => BlockField::text(self::LABEL_LIMIT)],
            DashboardBlockType::Text => ['text' => BlockField::text(self::TEXT_LIMIT)],
            DashboardBlockType::Number => [
                'label' => BlockField::text(self::LABEL_LIMIT),
                'value' => BlockField::value()->optional(),
                'note' => BlockField::text(self::NOTE_LIMIT)->optional(),
                'since' => BlockField::date()->optional(),
                ...self::markedLink(),
            ],
            DashboardBlockType::Bars => [
                ...$title,
                'order' => BlockField::choice(DashboardBarOrder::class)->optional(),
                'items' => self::entriesOf([
                    'label' => BlockField::text(self::LABEL_LIMIT),
                    'value' => BlockField::amount(),
                    'note' => BlockField::text(self::NOTE_LIMIT)->optional(),
                    self::OPEN => BlockField::page()->optional(),
                ]),
            ],
            DashboardBlockType::Progress => [
                ...$title,
                'items' => self::entriesOf([
                    'label' => BlockField::text(self::LABEL_LIMIT),
                    'value' => BlockField::amount(),
                    'of' => BlockField::amount(),
                    ...self::markedLink(),
                ]),
            ],
            DashboardBlockType::Table => [
                ...$title,
                'columns' => BlockField::listOf(self::column(), self::COLUMNS_LIMIT),
                'rows' => BlockField::anything(),
                'sortable' => BlockField::switch()->optional(),
            ],
            DashboardBlockType::List => [
                ...$title,
                'items' => self::entriesOf([
                    'title' => BlockField::text(self::LABEL_LIMIT),
                    'note' => BlockField::text(self::NOTE_LIMIT)->optional(),
                    ...self::markedLink(),
                ]),
            ],
            DashboardBlockType::Facts => [
                ...$title,
                'items' => self::entriesOf([
                    'label' => BlockField::text(self::LABEL_LIMIT),
                    'value' => BlockField::value(),
                    'type' => BlockField::choice(DashboardValueType::class)->optional(),
                ]),
            ],
            DashboardBlockType::Code => [
                ...$title,
                'text' => BlockField::text(self::CODE_LIMIT),
                'firstLine' => BlockField::lineNumber()->optional(),
                'marked' => BlockField::lineNumbers()->optional(),
            ],
            DashboardBlockType::File => [
                'path' => BlockField::path(),
                'line' => BlockField::lineNumber()->optional(),
            ],
            DashboardBlockType::Trend => [
                ...$title,
                'of' => BlockField::name(),
                'lessIsBetter' => BlockField::switch()->optional(),
            ],
            DashboardBlockType::Button => [
                'label' => BlockField::text(self::BUTTON_LIMIT),
                'tool' => BlockField::tool(),
                'fields' => BlockField::anything()->optional(),
            ],
            DashboardBlockType::Unsupported => [],
        };

        return new self([
            'type' => BlockField::anything(),
            ...$fields,
        ]);
    }

    /**
     * The entries of a table with these columns: a value or nothing for each, and the page an entry opens.
     *
     * @param  list<array{key: string, type?: string}>  $columns
     * @param  DashboardPosition  $position
     * @return BlockField
     */
    public static function entriesWith(array $columns, DashboardPosition $position): BlockField
    {
        $fields = [];

        foreach ($columns as $number => $column) {
            if ($column['key'] === self::OPEN || isset($fields[$column['key']])) {
                throw DashboardRefused::wrongAt($position->at($number)->at('key'));
            }

            $type = DashboardValueType::from($column['type'] ?? DashboardValueType::Text->value);

            $fields[$column['key']] = BlockField::valueOf($type)->optional();
        }

        $fields[self::OPEN] = BlockField::page()->optional();

        return self::entriesOf($fields);
    }

    /**
     * Refuses a value that is no object, has an unknown field, lacks one it needs, or holds a value that does not fit.
     */
    public function assertFits(mixed $value, DashboardPosition $position): void
    {
        if (! is_array($value)) {
            throw DashboardRefused::wrongAt($position);
        }

        foreach (array_keys(array_diff_key($value, $this->fields)) as $name) {
            throw DashboardRefused::wrongAt($position->at($name));
        }

        foreach ($this->fields as $name => $field) {
            $given = Option::given($value[$name] ?? null);

            foreach ($given as $part) {
                $field->assertFits($part, $position->at($name));
            }

            if ($given->isEmpty() && $field->isRequired) {
                throw DashboardRefused::wrongAt($position->at($name));
            }
        }
    }

    /**
     * What a column of a table may hold.
     */
    private static function column(): self
    {
        return new self([
            'key' => BlockField::name(),
            'label' => BlockField::text(self::LABEL_LIMIT),
            'type' => BlockField::choice(DashboardValueType::class)->optional(),
        ]);
    }

    /**
     * Entries that each have these fields.
     *
     * @param  array<string, BlockField>  $fields
     * @return BlockField
     */
    private static function entriesOf(array $fields): BlockField
    {
        return BlockField::listOf(new self($fields), self::ENTRIES_LIMIT);
    }

    /**
     * The sign beside a value and the page it opens, both of which may be left out.
     *
     * @return array<string, BlockField>
     */
    private static function markedLink(): array
    {
        return [
            'tone' => BlockField::choice(DashboardTone::class)->optional(),
            self::OPEN => BlockField::page()->optional(),
        ];
    }
}

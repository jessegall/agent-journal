<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\JournalDto;
use App\Engine\States\ActorState;
use Illuminate\Database\Eloquent\Model;
use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\StoredValueScan;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Data\StoredOptionCastWriter;

/**
 * Requires a cast for a saved Option that holds a journal value instead of a plain scalar.
 *
 * @phpstan-import-type StoredType from StoredValueScan
 *
 * @phpstan-type MissingCast array{class: string, property: string, value: string}
 *
 * @extends CodeValidator<StoredType>
 */
final readonly class StoredOptionCastValidator extends CodeValidator
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        return StoredValueScan::factsOf($file->statements);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/StoredValueScan.php'),
            base_path('tests/Architecture/Support/DocumentNameResolver.php'),
            base_path('tools/refactoring/PHP/Support/DocumentationComment.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $missing = self::missingCasts(array_merge([], ...array_values($facts)));

        return array_map(self::findingOf(...), $missing);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Name the value of every saved Option with #[WithCast(OptionCast::class, Value::class)]. '
            .'Use php tools/refactor stored-option-casts --apply.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new StoredOptionCastWriter();
    }

    /**
     * The promoted saved Options missing a cast of their documented value.
     *
     * @param  list<StoredType>  $facts
     * @return list<MissingCast>
     */
    public static function missingCasts(array $facts): array
    {
        $types = array_column($facts, null, 'name');
        $pending = self::storageRoots($types);
        $visited = [];
        $missing = [];

        while ($pending !== []) {
            $name = array_pop($pending);
            $type = $types[$name] ?? null;

            if ($type === null || isset($visited[$name])) {
                continue;
            }

            $visited[$name] = true;

            if (! $type['isTrait'] && ! self::isJournalValue($name, $types)) {
                continue;
            }

            array_push($pending, $type['parent'], ...$type['holds'], ...$type['traits']);

            foreach ($type['options'] as $option) {
                $value = $option['value'];

                if (! $option['hasCast'] && self::isJournalValue($value, $types)) {
                    $missing[] = ['class' => $name, 'property' => $option['property'], 'value' => $value];
                }
            }
        }

        usort(
            $missing,
            static fn (array $left, array $right): int => self::findingOf($left) <=> self::findingOf($right),
        );

        return $missing;
    }

    /**
     * The types named by model casts or by public instance properties of states.
     *
     * @param  array<string, StoredType>  $types
     * @return list<string>
     */
    private static function storageRoots(array $types): array
    {
        $roots = [];

        foreach (array_keys($types) as $name) {
            if (self::descendsFrom($name, Model::class, $types)) {
                array_push($roots, ...self::membersAndTraitsOf($name, 'casts', $types));
            }

            if (self::descendsFrom($name, ActorState::class, $types)) {
                array_push($roots, ...self::membersAndTraitsOf($name, 'holds', $types));
            }
        }

        return array_values(array_unique($roots));
    }

    /**
     * The types named by a declaration's relevant members, including those supplied by traits.
     *
     * @param  string  $name
     * @param  'casts'|'holds'  $member
     * @param  array<string, StoredType>  $types
     * @return list<string>
     */
    private static function membersAndTraitsOf(string $name, string $member, array $types): array
    {
        $type = $types[$name];
        $named = $type[$member];

        foreach ($type['traits'] as $trait) {
            if (isset($types[$trait])) {
                array_push($named, ...self::membersAndTraitsOf($trait, $member, $types));
            }
        }

        return $named;
    }

    /**
     * Whether the declaration is a journal Data, Dto or an enum defined in the scanned code.
     *
     * @param  string  $name
     * @param  array<string, StoredType>  $types
     */
    private static function isJournalValue(string $name, array $types): bool
    {
        return ($types[$name]['isEnum'] ?? false)
            || self::descendsFrom($name, JournalData::class, $types)
            || self::descendsFrom($name, JournalDto::class, $types);
    }

    /**
     * Whether the parsed class ancestry reaches the named base.
     *
     * @param  string  $name
     * @param  string  $base
     * @param  array<string, StoredType>  $types
     */
    private static function descendsFrom(string $name, string $base, array $types): bool
    {
        $seen = [];

        while ($name !== '' && ! isset($seen[$name])) {
            if ($name === $base) {
                return true;
            }

            $seen[$name] = true;
            $name = $types[$name]['parent'] ?? '';
        }

        return false;
    }

    /**
     * The missing cast with its exact property and expected value type.
     *
     * @param  MissingCast  $missing
     */
    private static function findingOf(array $missing): string
    {
        return sprintf('%s::$%s needs a cast for %s', $missing['class'], $missing['property'], $missing['value']);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'only values kept through a model cast or a public state property require the matching cast',
                        [
                            'tests/Fixtures/StoredOptionCasts/Sources.php',
                            'tests/Fixtures/StoredOptionCasts/Values.php',
                        ],
                        [
                            'Tests\Fixtures\StoredOptionCasts\DriverImageData::$sealPaths needs a cast for '
                                .'Tests\Fixtures\StoredOptionCasts\SealPaths',
                            'Tests\Fixtures\StoredOptionCasts\SavedDetail::$mode needs a cast for '
                                .'Tests\Fixtures\StoredOptionCasts\Mode',
                            'Tests\Fixtures\StoredOptionCasts\StateValue::$detail needs a cast for '
                                .'Tests\Fixtures\StoredOptionCasts\SavedDetail',
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}

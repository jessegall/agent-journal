<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use App\Deprecated\Bus\Command;
use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use App\Deprecated\Data\Attributes\Rules\ExternalId;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\Validation\Uuid;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every id a Data, Dto or Resource holds as text carries the rule of what it holds: #[Ulid] for a ULID, #[Uuid] for a
 * UUID, #[ExternalId] for an id another program makes. A value a command carries is left out: the bus never reads its
 * rules and refuses them, unless the value is marked ValidationOnRead.
 *
 * @phpstan-type ClassFacts array{
 *     class: string, isCommand: bool, held: list<string>, missing: list<string>
 * }
 *
 * @extends ArchitectureValidator<ClassFacts>
 */
final readonly class IdPropertyRuleValidator extends ArchitectureValidator
{
    private const string ID_NAME = '/(^id$|Id$)/';

    private const string ITEM_TYPE = '/list<([\\\\\w]+)>|array<[^,>]+,\s*([\\\\\w]+)>/';

    private const array RULES = [Ulid::class, Uuid::class, ExternalId::class];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'id-property-rule:1';
    }

    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach ($file->reflectors() as $class) {
            if (! $class->isClass()) {
                continue;
            }

            $fact = [
                'class' => $class->name(),
                'isCommand' => $class->isSubclassOf(Command::class),
                'held' => $this->heldBy($class),
                'missing' => $this->missingIn($class),
            ];

            if ($fact['isCommand'] || $fact['held'] !== [] || $fact['missing'] !== []) {
                $facts[] = $fact;
            }
        }

        return $facts;
    }

    public function validate(array $facts): array
    {
        $classes = array_merge([], ...array_values($facts));
        $held = array_column($classes, 'held', 'class');
        $commands = array_column(array_filter($classes, fn (array $fact) => $fact['isCommand']), 'class');
        $carried = $this->carriedBy($commands, $held);
        $missing = [];

        foreach ($classes as $fact) {
            if (! isset($carried[$fact['class']])) {
                array_push($missing, ...$fact['missing']);
            }
        }

        sort($missing);

        return $missing;
    }

    public function message(): string
    {
        return 'Give each id the rule of what it holds (#[Ulid], #[Uuid] or #[ExternalId]), or name the text for what '
            .'it is.';
    }

    /**
     * Every class a command holds, directly or inside another held class.
     *
     * @param  list<string>  $commands
     * @param  array<string, list<string>>  $held
     * @return array<string, true>
     */
    private function carriedBy(array $commands, array $held): array
    {
        $carried = [];

        foreach ($commands as $command) {
            $pending = $held[$command] ?? [];
            $seen = [$command => true];

            while ($pending !== []) {
                $next = array_pop($pending);

                if (isset($seen[$next])) {
                    continue;
                }

                $seen[$next] = true;
                $carried[$next] = true;
                array_push($pending, ...($held[$next] ?? []));
            }
        }

        return $carried;
    }

    /**
     * The classes the class holds that no reader validates: its properties' declared types and the item types their
     * doc comments list.
     *
     * @param  Reflector<object>  $class
     * @return list<string>
     */
    private function heldBy(Reflector $class): array
    {
        $held = [];

        foreach ($class->properties() as $property) {
            array_push($held, ...$this->classesOf($property));
        }

        $unvalidated = array_filter($held, fn (string $name) => ! $this->isValidatedOnRead($name));

        return array_values(array_unique($unvalidated));
    }

    /**
     * @return list<string>
     */
    private function classesOf(ReflectedProperty $property): array
    {
        $names = $property->type()->map(fn (DeclaredType $type) => $type->classNames())->getOrElse([]);
        $namespace = $property->declaringClass()->namespaceName();
        $comment = $property->documentationComment()->getOrElse('');
        self::regexMatchAll(self::ITEM_TYPE, $comment, $items);
        $itemNames = array_filter([...$items[1], ...$items[2]]);

        foreach ($itemNames as $item) {
            $names[] = ParsedFile::isExistingClass($item) ? $item : "{$namespace}\\{$item}";
        }

        return array_values(array_filter($names, ParsedFile::isExistingClass(...)));
    }

    private function isValidatedOnRead(string $class): bool
    {
        return ParsedFile::reflectionOf($class)->hasAttribute(ValidationOnRead::class);
    }

    /**
     * Each public id property the class declares as text without its rule, as Class::property.
     *
     * @param  Reflector<object>  $class
     * @return list<string>
     */
    private function missingIn(Reflector $class): array
    {
        if (! $class->isSubclassOf(BaseData::class)) {
            return [];
        }

        $public = array_filter($class->declaredProperties(), fn (ReflectedProperty $property) => $property->isPublic());
        $without = array_filter($public, $this->lacksItsRule(...));

        return array_values(array_map(
            fn (ReflectedProperty $property) => "{$class->name()}::{$property->name()}",
            $without,
        ));
    }

    private function lacksItsRule(ReflectedProperty $property): bool
    {
        if (self::regexMatch(self::ID_NAME, $property->name()) !== 1 || ! $this->holdsText($property)) {
            return false;
        }

        return ! array_any(self::RULES, fn (string $rule) => $property->hasAttribute($rule));
    }

    private function holdsText(ReflectedProperty $property): bool
    {
        return $property->type()->map(
            fn (DeclaredType $type) => in_array('string', $type->names(), true),
        )->getOrElse(false);
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('an id without its rule is listed and a ruled one passes', ['tests/Deprecated/Fixtures/IdProperties'], ['Tests\Fixtures\IdProperties\IdWithoutRule::agentId', 'Tests\Fixtures\IdProperties\IdWithoutRule::id'])];
            }
        };
    }
}

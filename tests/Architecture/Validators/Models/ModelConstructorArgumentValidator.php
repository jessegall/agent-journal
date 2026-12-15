<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalData;
use App\Engine\Data\JournalDto;
use App\Engine\Data\JournalResource;
use App\Engine\Records\RecordReference;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpOption\Option;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A model's create or create... takes the records it depends on and one Data or Dto, last, never an id of a record it
 * may name nor a loose value; its own id may stand first. Each fault is "path:line<TAB>Class::method takes what".
 *
 * @phpstan-type Fact array{
 *     type: string,
 *     name: string,
 *     text: string,
 * }
 *
 * @extends CodeValidator<Fact>
 */
final readonly class ModelConstructorArgumentValidator extends CodeValidator
{
    /**
     * The tiers whose models a model of each tier may take: the engine names no domain, a core domain only core ones.
     */
    private const array TIERS_REACHING = [
        'engine' => [
            'engine',
            'core',
            'domain',
        ],
        'core' => [
            'core',
            'domain',
        ],
        'domain' => [
            'domain',
        ],
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'model-constructor-arguments:8';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if ($name === '' || ! ParsedFile::extendsType($name, Model::class)) {
                continue;
            }

            $facts[] = self::fact('model', $class->name?->toString() ?? '', self::tierOf($name));

            foreach ($class->getMethods() as $method) {
                if (self::isStaticConstructor($method)) {
                    $facts = [
                        ...$facts,
                        ...self::factsOf($class, $method, $relative, self::tierOf($name)),
                    ];
                }
            }
        }

        return $facts;
    }

    /**
     * @param  array<string, list<Fact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));

        $records = [
            'engine' => [
                'Actor',
            ],
            'core' => [
                'Actor',
            ],
            'domain' => [
                'Actor',
            ],
        ];

        foreach ($all as $fact) {
            if ($fact['type'] === 'model') {
                foreach (self::TIERS_REACHING[$fact['text']] as $tier) {
                    $records[$tier][] = $fact['name'];
                }
            }
        }

        $faults = [];

        foreach ($all as $fact) {
            $isModelId = str_starts_with($fact['type'], 'id:')
                && self::endsWithAny(ucfirst($fact['name']), $records[substr($fact['type'], 3)]);

            if ($isModelId || $fact['type'] === 'order') {
                $faults[] = $fact['text'];
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Take the model itself, an Option of it when it may be missing, and the Data last.';
    }

    /**
     * Whether the method is a constructor: static, named create or create..., and giving back a new row of the model.
     */
    private static function isStaticConstructor(ClassMethod $method): bool
    {
        $returned = $method->returnType;
        $isSelf = $returned instanceof Name && in_array($returned->toLowerString(), ['self', 'static'], true);

        return $method->isStatic() && $method->isPublic() && $isSelf && str_starts_with($method->name->toString(), 'create');
    }

    /**
     * What the constructor may take wrongly: each id with the name of what it names, and anything after its Data.
     *
     * @param  Class_  $class
     * @param  ClassMethod  $method
     * @param  string  $relative
     * @param  string  $tier
     * @return list<Fact>
     */
    private static function factsOf(Class_ $class, ClassMethod $method, string $relative, string $tier): array
    {
        $prefix = ($class->name?->toString() ?? '').'::'.$method->name->toString();
        $facts = [];
        $hasData = false;

        foreach ($method->params as $parameter) {
            $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';
            $type = self::typeOf($parameter);
            $location = "{$relative}:{$parameter->getStartLine()}";

            if ($name === 'id') {
                continue;
            }

            if (str_ends_with($name, 'Id') && in_array($type, ['string', 'Option'], true)) {
                $named = substr($name, 0, -2);

                $facts[] = self::fact("id:{$tier}", $named, "{$location}\t{$prefix} takes the id {$name}");
            } elseif (self::isLooseValue($parameter)) {
                $facts[] = self::fact('order', $name, "{$location}\t{$prefix} takes the loose value {$name}");
            }

            if (str_ends_with($type, 'Data')) {
                $hasData = true;
            } elseif ($hasData) {
                $facts[] = self::fact('order', $name, "{$location}\t{$prefix} takes {$name} after its Data");
            }
        }

        return $facts;
    }

    /**
     * Whether the parameter is a loose value: no record, no list of them, no Option and no Data or Dto.
     */
    private static function isLooseValue(Param $parameter): bool
    {
        $type = $parameter->type;

        if ($type instanceof Identifier) {
            return ! in_array($type->toLowerString(), ['array', 'iterable'], true);
        }

        if (! $type instanceof Name) {
            return false;
        }

        $class = DomainDependencyReader::fullNameOf($type);

        if (! ParsedFile::isLoadable($class)) {
            return false;
        }

        $isRecord = ParsedFile::matchesType($class, Model::class)
            || ParsedFile::matchesType($class, Actor::class)
            || ParsedFile::matchesType($class, RecordReference::class)
            || ParsedFile::matchesType($class, JournalResource::class);

        $isWrapper = ParsedFile::matchesType($class, Option::class)
            || ParsedFile::matchesType($class, JournalData::class)
            || ParsedFile::matchesType($class, JournalDto::class);

        return ! $isRecord && ! $isWrapper;
    }

    /**
     * The tier of a class: the engine, a core domain or another domain.
     */
    private static function tierOf(string $class): string
    {
        if (str_starts_with($class, 'App\\')) {
            return 'engine';
        }

        if (str_starts_with($class, 'Domain\\Core\\')) {
            return 'core';
        }

        return 'domain';
    }

    /**
     * Whether the name ends with one of the record names.
     *
     * @param  string  $name
     * @param  list<string>  $records
     * @return bool
     */
    private static function endsWithAny(string $name, array $records): bool
    {
        foreach ($records as $record) {
            if ($record !== '' && str_ends_with($name, $record)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  string  $type  model, order, or id: with the tier of the constructor's class
     * @param  string  $name
     * @param  string  $text
     * @return Fact
     */
    private static function fact(string $type, string $name, string $text): array
    {
        return [
            'type' => $type,
            'name' => $name,
            'text' => $text,
        ];
    }

    /**
     * The short name of the parameter's type; empty when it has none or several.
     */
    private static function typeOf(Param $parameter): string
    {
        $type = $parameter->type;

        if ($type instanceof Identifier) {
            return $type->toString();
        }

        if ($type instanceof Name) {
            return $type->getLast();
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                        'a static constructor taking ids, or its Data before a model, is found; models, an Option of one and '
                            .'the Data last are kept, and so is a method that is no constructor',
                        [
                            'tests/Fixtures/ModelConstructorArgumentValidator',
                        ],
                        [
                            "tests/Fixtures/ModelConstructorArgumentValidator/Lamp.php:12\tLamp::create takes ownerId after its Data",
                            "tests/Fixtures/ModelConstructorArgumentValidator/Lamp.php:12\tLamp::create takes roomId after its Data",
                            "tests/Fixtures/ModelConstructorArgumentValidator/Lamp.php:12\tLamp::create takes the id roomId",
                        ],
                    ),
                ];
            }
        };
    }
}

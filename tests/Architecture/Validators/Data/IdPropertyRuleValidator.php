<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use App\Engine\Data\JournalResource;
use App\Engine\Records\Attributes\ExternalId;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use Override;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\Validation\Uuid;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every id a Data or Dto holds as text carries the rule of what it holds: #[Ulid] for a ULID, #[Uuid] for a
 * UUID, #[ExternalId] for an id another program makes. A Resource is made from its model alone and never validated.
 *
 * @extends CodeValidator<string>
 */
final readonly class IdPropertyRuleValidator extends CodeValidator
{
    /**
     * The id name.
     */
    private const string ID_NAME = '/(^id$|Id$)/';

    /**
     * The rules.
     */
    private const array RULES = [
        Ulid::class,
        Uuid::class,
        ExternalId::class,
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'id-property-rule:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $missing = [];

        foreach ($file->reflectors() as $class) {
            if ($class->isClass()) {
                array_push($missing, ...$this->missingIn($class));
            }
        }

        return $missing;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $missing = array_merge([], ...array_values($facts));

        sort($missing);

        return $missing;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Give each id the rule of what it holds (#[Ulid], #[Uuid] or #[ExternalId]), or name the text for what '
            .'it is.';
    }

    /**
     * Each public id property the class declares as text without its rule, as Class::property.
     *
     * @param  Reflector<object>  $class
     * @return list<string>
     */
    private function missingIn(Reflector $class): array
    {
        if (! $class->isSubclassOf(BaseData::class) || $class->isSubclassOf(JournalResource::class)) {
            return [];
        }

        $public = array_filter($class->declaredProperties(), fn (ReflectedProperty $property) => $property->isPublic());
        $without = array_filter($public, $this->lacksItsRule(...));

        return array_values(array_map(
            fn (ReflectedProperty $property) => "{$class->name()}::{$property->name()}",
            $without,
        ));
    }

    /**
     * @param  ReflectedProperty  $property
     * @return bool
     */
    private function lacksItsRule(ReflectedProperty $property): bool
    {
        if (self::regexMatch(self::ID_NAME, $property->name()) !== 1 || ! $this->holdsText($property)) {
            return false;
        }

        return ! array_any(self::RULES, $property->hasAttribute(?));
    }

    /**
     * @param  ReflectedProperty  $property
     * @return bool
     */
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
                    new FixtureCase('an id without its rule is listed and a ruled one passes', ['tests/Fixtures/IdProperties'], [
                        'Tests\Fixtures\IdProperties\IdWithoutRule::agentId',
                        'Tests\Fixtures\IdProperties\IdWithoutRule::id',
                    ]),
                ];
            }
        };
    }
}

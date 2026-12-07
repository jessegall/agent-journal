<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Exceptions\CommandDeclarationInvalid;
use App\Bus\Support\Validation\ValidationOnRead;
use App\Support\Reflection\AttributeEntry;
use App\Support\Reflection\AttributeList;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedProperty;
use App\Support\Reflection\Reflector;
use Illuminate\Support\Arr;
use Spatie\LaravelData\Attributes\Validation\ActiveUrl;
use Spatie\LaravelData\Attributes\Validation\Confirmed;
use Spatie\LaravelData\Attributes\Validation\CurrentPassword;
use Spatie\LaravelData\Attributes\Validation\Dimensions;
use Spatie\LaravelData\Attributes\Validation\Exists;
use Spatie\LaravelData\Attributes\Validation\File;
use Spatie\LaravelData\Attributes\Validation\Image;
use Spatie\LaravelData\Attributes\Validation\Mimes;
use Spatie\LaravelData\Attributes\Validation\MimeTypes;
use Spatie\LaravelData\Attributes\Validation\StringValidationAttribute;
use Spatie\LaravelData\Attributes\Validation\Unique;
use Spatie\LaravelData\Support\Validation\References\FieldReference;
use Spatie\LaravelData\Support\Validation\RuleDenormalizer;
use Spatie\LaravelData\Support\Validation\ValidationPath;
use Spatie\LaravelData\Support\Validation\ValidationRule;
use Throwable;

/**
 * Reads the validation attributes on a command's properties into Laravel rules, the type rule first, and refuses an
 * attribute that could never work. It runs once per command at start-up.
 */
final readonly class PropertyRuleReader
{
    /**
     * Rules that read the database, a file, the request or the network rather than the command's input.
     */
    private const array READ_RULES = [
        Exists::class,
        Unique::class,
        CurrentPassword::class,
        Confirmed::class,
        ActiveUrl::class,
        File::class,
        Image::class,
        Mimes::class,
        MimeTypes::class,
        Dimensions::class,
    ];

    /**
     * The Laravel rule that makes size rules count a value of each PHP type the way it reads.
     */
    private const array TYPE_RULES = [
        'string' => 'string',
        'int' => 'integer',
        'float' => 'numeric',
        'bool' => 'boolean',
        'array' => 'array',
    ];

    public function __construct(private RuleDenormalizer $denormalizer, private ReflectorFactory $reflectors) {}

    /**
     * Each ruled property's Laravel rules, the type rule first; a property with no attribute has no entry.
     *
     * @param  Reflector<object>  $command
     * @return array<string, list<string|object>>
     */
    public function of(Reflector $command): array
    {
        $rules = [];

        foreach ($command->properties() as $property) {
            $this->refuseRulesInsideValue($command, $property, []);
            $attributes = $property->attributesImplementing(ValidationRule::class);

            if ($this->hasNoAttributes($attributes)) {
                continue;
            }

            $rules[$property->name()] = [
                $this->typeRuleOf($command, $property),
                ...$this->rulesOf($command, $property, $attributes->entries()),
            ];
        }

        return $rules;
    }

    /**
     * @param  Reflector<object>  $command
     */
    private function typeRuleOf(Reflector $command, ReflectedProperty $property): string
    {
        $name = $property->namedType()->getOrElse('');

        if ($this->hasEnumType($name)) {
            $problem = sprintf(
                '%s is the enum %s, whose cases already limit it; take its validation attributes off',
                $property->name(),
                $name,
            );

            throw CommandDeclarationInvalid::for($command->name(), $problem);
        }

        if (! $this->hasTypeRule($name)) {
            $problem = sprintf(
                '%s holds the value %s, which checks itself in its factory; take its validation attributes off',
                $property->name(),
                $name,
            );

            throw CommandDeclarationInvalid::for($command->name(), $problem);
        }

        return self::TYPE_RULES[$name];
    }

    /**
     * @param  Reflector<object>  $command
     * @param  list<AttributeEntry<ValidationRule>>  $attributes
     * @return list<string|object>
     */
    private function rulesOf(Reflector $command, ReflectedProperty $property, array $attributes): array
    {
        $rules = [];

        foreach ($attributes as $attribute) {
            $this->assertReadAllowed($command, $property, $attribute->name());
            $rule = $this->builtRule($command, $property, $attribute);
            $this->refuseUnknownFields($command, $property, $rule);
            array_push($rules, ...$this->denormalized($command, $property, $rule));
        }

        return $rules;
    }

    /**
     * @param  Reflector<object>  $command
     */
    private function assertReadAllowed(Reflector $command, ReflectedProperty $property, string $attribute): void
    {
        if (! $this->isReadRule($attribute)) {
            return;
        }

        $problem = "{$property->name()} uses ".class_basename($attribute).', which reads the database, a file, the request or the network; look it up in the handler instead';

        throw CommandDeclarationInvalid::for($command->name(), $problem);
    }

    /**
     * A new build of the rule for each read: the denormalizer rewrites some rules, such as In, as it reads them.
     *
     * @param  Reflector<object>  $command
     * @param  AttributeEntry<ValidationRule>  $attribute
     */
    private function builtRule(
        Reflector $command,
        ReflectedProperty $property,
        AttributeEntry $attribute,
    ): ValidationRule {
        try {
            return $attribute->freshInstance();
        } catch (Throwable $failure) {
            throw CommandDeclarationInvalid::ruleUnreadable($command->name(), $property->name(), $failure);
        }
    }

    /**
     * @param  Reflector<object>  $command
     * @return list<string|object>
     */
    private function denormalized(Reflector $command, ReflectedProperty $property, ValidationRule $rule): array
    {
        try {
            return array_values($this->denormalizer->execute($rule, ValidationPath::create()));
        } catch (Throwable $failure) {
            throw CommandDeclarationInvalid::ruleUnreadable($command->name(), $property->name(), $failure);
        }
    }

    /**
     * A rule naming another field, such as RequiredWithout('brief'), names one of the command's own properties.
     *
     * @param  Reflector<object>  $command
     */
    private function refuseUnknownFields(Reflector $command, ReflectedProperty $property, ValidationRule $rule): void
    {
        if (! $this->isStringValidationAttribute($rule)) {
            return;
        }

        foreach (Arr::flatten($rule->parameters()) as $parameter) {
            if (! $this->hasUnknownField($command, $parameter)) {
                continue;
            }

            $problem = "{$property->name()} names the field {$parameter->name}, which the command does not have";

            throw CommandDeclarationInvalid::for($command->name(), $problem);
        }
    }

    /**
     * A value a command carries checks itself, so a validation attribute on one of its properties is never read; one
     * validated where it is read has its rules checked before the command is made.
     *
     * @param  Reflector<object>  $command
     * @param  list<string>  $seen  the value classes already walked, so a value holding itself ends
     */
    private function refuseRulesInsideValue(Reflector $command, ReflectedProperty $property, array $seen): void
    {
        $names = $property->type()->map(fn (DeclaredType $type) => $type->classNames())->getOrElse([]);

        foreach ($names as $name) {
            if ($this->isUnknownOrSeenType($name, $seen)) {
                continue;
            }

            $value = $this->reflectors->make($name);

            if ($this->hasNoReadValidation($value)) {
                $this->refuseRulesOnValueProperties($command, $property, $value, [...$seen, $name]);
            }
        }
    }

    /**
     * @param  Reflector<object>  $command
     * @param  Reflector<object>  $value
     * @param  list<string>  $seen
     */
    private function refuseRulesOnValueProperties(
        Reflector $command,
        ReflectedProperty $property,
        Reflector $value,
        array $seen,
    ): void {
        $name = $value->name();

        foreach ($value->properties() as $inside) {
            if ($this->hasValidationRules($inside)) {
                $problem = sprintf(
                    "%s holds %s, whose property %s has a validation attribute that is never read; check it in %s's factory",
                    $property->name(),
                    $name,
                    $inside->name(),
                    $name,
                );

                throw CommandDeclarationInvalid::for($command->name(), $problem);
            }

            $this->refuseRulesInsideValue($command, $inside, $seen);
        }
    }

    /** @phpstan-assert-if-true StringValidationAttribute $rule */
    private function isStringValidationAttribute(ValidationRule $rule): bool
    {
        return $rule instanceof StringValidationAttribute;
    }

    private function isReadRule(string $attribute): bool
    {
        return in_array($attribute, self::READ_RULES, true);
    }

    /** @param  \App\Support\Reflection\AttributeList<*>  $attributes */
    private function hasNoAttributes(AttributeList $attributes): bool
    {
        return count($attributes) === 0;
    }

    /**
     * @param  Reflector<object>  $command
     *
     * @phpstan-assert-if-true =FieldReference $parameter
     */
    private function hasUnknownField(Reflector $command, mixed $parameter): bool
    {
        return $parameter instanceof FieldReference && ! $command->hasProperty($parameter->name);
    }

    /**
     * @param  list<string>  $seen
     *
     * @phpstan-assert-if-false =class-string $name
     */
    private function isUnknownOrSeenType(string $name, array $seen): bool
    {
        return ! Reflector::exists($name) || in_array($name, $seen, true);
    }

    /** @param Reflector<object> $value */
    private function hasNoReadValidation(Reflector $value): bool
    {
        return $value->isClass() && ! $value->hasAttribute(ValidationOnRead::class);
    }

    private function hasValidationRules(ReflectedProperty $property): bool
    {
        return count($property->attributesImplementing(ValidationRule::class)) > 0;
    }

    private function hasEnumType(string $name): bool
    {
        return Reflector::exists($name) && $this->reflectors->make($name)->isEnum();
    }

    private function hasTypeRule(string $name): bool
    {
        return isset(self::TYPE_RULES[$name]);
    }
}

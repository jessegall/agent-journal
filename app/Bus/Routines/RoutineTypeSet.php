<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Enums\ScalarType;
use App\Bus\Routines\Exceptions\RoutineSignatureInvalid;
use App\Support\Reflection\Reflector;

final readonly class RoutineTypeSet
{
    /**
     * @param  non-empty-list<string>  $names
     */
    private function __construct(public array $names) {}

    /**
     * @param  string|list<string>  $types
     */
    public static function from(string|array $types): self
    {
        $list = is_string($types) ? [$types] : $types;
        $unique = array_unique($list);
        $names = array_values($unique);

        if (! self::hasNames($names)) {
            throw RoutineSignatureInvalid::forMethod(self::class, 'from');
        }

        self::assertNames($names);
        sort($names);

        return new self($names);
    }

    /**
     * @param  non-empty-list<string>  $names
     */
    private static function assertNames(array $names): void
    {
        foreach ($names as $name) {
            if (self::hasUnknownType($name)) {
                throw RoutineSignatureInvalid::forMethod(self::class, 'from');
            }
        }
    }

    public function accepts(self $incoming): bool
    {
        return array_all($incoming->names, $this->acceptsName(...));
    }

    private function acceptsName(string $name): bool
    {
        foreach ($this->names as $declared) {
            if ($this->acceptsDeclaredType($name, $declared)) {
                return true;
            }
        }

        return false;
    }

    /** @phpstan-assert-if-true !array{} $names */
    private static function hasNames(mixed $names): bool
    {
        return ! ($names === []);
    }

    private static function hasUnknownType(string $name): bool
    {
        return ScalarType::tryFrom($name) === null && ! Reflector::exists($name);
    }

    private function acceptsDeclaredType(string $name, string $declared): bool
    {
        return $name === $declared || Reflector::isTypeAssignableTo($name, $declared);
    }
}

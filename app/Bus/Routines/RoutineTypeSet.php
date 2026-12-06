<?php

declare(strict_types=1);

namespace App\Bus\Routines;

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

        if ($names === []) {
            throw RoutineSignatureInvalid::forMethod(self::class, 'from');
        }

        foreach ($names as $name) {
            if (ScalarType::tryFrom($name) === null && ! Reflector::exists($name)) {
                throw RoutineSignatureInvalid::forMethod(self::class, 'from');
            }
        }

        sort($names);

        return new self($names);
    }

    public function accepts(self $incoming): bool
    {
        return array_all($incoming->names, $this->acceptsName(...));
    }

    private function acceptsName(string $name): bool
    {
        foreach ($this->names as $declared) {
            if ($name === $declared || Reflector::isTypeAssignableTo($name, $declared)) {
                return true;
            }
        }

        return false;
    }
}

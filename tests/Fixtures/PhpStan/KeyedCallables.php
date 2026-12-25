<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan;

use App\Engine\Options\Option;
use Illuminate\Support\Collection;

/**
 * Hands functions of PHP to a collection, of which PHPStan must report those that get the key as an argument.
 */
final class KeyedCallables
{
    /**
     * @param  Collection<int, string>  $names
     * @return list<Collection<int, mixed>>
     */
    public function reported(Collection $names): array
    {
        return [
            $names->map(mb_strtolower(...)),
            $names->filter(is_numeric(...)),
        ];
    }

    /**
     * @param  Collection<int, string>  $names
     * @param  Option<string>  $name
     * @return list<mixed>
     */
    public function allowed(Collection $names, Option $name): array
    {
        return [
            $names->map(mb_strtolower(?)),
            $names->map(strval(...)),
            $names->map($this->shorten(...)),
            $name->map(mb_strtolower(...)),
        ];
    }

    private function shorten(string $name): string
    {
        return substr($name, 0, 3);
    }
}

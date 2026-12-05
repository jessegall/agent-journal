<?php

declare(strict_types=1);

namespace App\Support\Types;

use App\Support\ClientDeclarations;
use App\Support\Declarations\RegisteredLoader;
use Illuminate\Support\Str;

/**
 * The browser's view of every declared loader: one descriptor each, named for its key, typed by its input and answer
 * Data, and the generated types those come from, by owner.
 */
final readonly class LoaderTypes
{
    public function __construct(private ClientDeclarations $declarations, private TypeOwners $owners) {}

    /**
     * The input and answer types to import, by the owner whose generated module holds them.
     *
     * @return array<string, list<string>>
     */
    public function imports(): array
    {
        $imports = [];

        foreach ($this->declarations->loaders() as $loader) {
            foreach ([
                $loader->inputClass,
                $loader->outputClass,
            ] as $dataClass) {
                $imports[$this->owners->ownerOf($dataClass)][] = class_basename($dataClass);
            }
        }

        ksort($imports);

        return array_map(self::uniqueNames(...), $imports);
    }

    /**
     * Each loader's descriptor: its export name, such as planRows for plans.rows, its key, reply key and types.
     *
     * @return list<array{name: string, key: string, replyKey: string, input: string, answer: string}>
     */
    public function descriptors(): array
    {
        return array_map(fn (RegisteredLoader $loader) => [
            'name' => Str::camel(str_replace('.', '-', $loader->key)),
            'key' => $loader->key,
            'replyKey' => $loader->replyKey,
            'input' => class_basename($loader->inputClass),
            'answer' => class_basename($loader->outputClass),
        ], $this->declarations->loaders());
    }

    /**
     * @param  list<string>  $names
     * @return list<string>
     */
    private static function uniqueNames(array $names): array
    {
        $unique = array_unique($names);

        return array_values($unique);
    }
}

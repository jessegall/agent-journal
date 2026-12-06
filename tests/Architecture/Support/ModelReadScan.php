<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * What a file says about who reads which model: "read:Model::method" for a static method of a model that queries and
 * makes no row, "root:Model" for a model marked RootModel, and "resolver:Model" for a model resolver.
 *
 * @implements FileScan<string>
 */
final readonly class ModelReadScan implements FileScan
{
    private const string QUERIES = '/::(query|where\w*|find\w*|first\w*|count|exists)\(|->(newQuery|where\w*|first|get|exists|count|pluck|value|max|min|sum)\(/';

    private const string MAKES = '/(self|static)::(create|forceCreate|firstOrCreate|updateOrCreate|insert\w*)\(|->(save\w*|create)\(|new (self|static)\b/';

    public function key(): string
    {
        return 'model-reads-3';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $facts = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Class_::class) as $class) {
            array_push($facts, ...self::factsOf($class, $file));
        }

        sort($facts);

        return array_values(array_unique($facts));
    }

    /**
     * @return list<string>
     */
    private static function factsOf(Class_ $class, ParsedFile $file): array
    {
        $name = (string) $class->name?->toString();

        return match (true) {
            str_contains($file->path, '/Models/') => [...self::rootOf($class, $name), ...self::staticReadsOf($class, $name, $file->code)],
            str_ends_with($name, 'Resolver') && str_contains($file->path, '/Resolvers/') => self::resolverOf($class, $name),
            default => [],
        };
    }

    /**
     * @return list<string>
     */
    private static function staticReadsOf(Class_ $class, string $name, string $code): array
    {
        $reads = [];

        foreach ($class->getMethods() as $method) {
            $body = substr($code, $method->getStartFilePos(), $method->getEndFilePos() - $method->getStartFilePos() + 1);
            $isRead = preg_match(self::QUERIES, $body) === 1 && preg_match(self::MAKES, $body) !== 1;

            if ($method->isStatic() && $isRead) {
                $reads[] = "read:{$name}::{$method->name->toString()}";
            }
        }

        return $reads;
    }

    /**
     * @return list<string>
     */
    private static function resolverOf(Class_ $class, string $name): array
    {
        if ($class->isAbstract() || $class->getMethod('modelClass') === null) {
            return [];
        }

        return ['resolver:'.substr($name, 0, -strlen('Resolver'))];
    }

    /**
     * @return list<string>
     */
    private static function rootOf(Class_ $class, string $name): array
    {
        $implemented = array_map(static fn (Name $contract) => $contract->getLast(), $class->implements);

        return in_array('RootModel', $implemented, true) ? ["root:{$name}"] : [];
    }
}

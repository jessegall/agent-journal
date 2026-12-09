<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Contracts\CommandHandler;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Finds every call into a model change made outside a command handler and the models: a public model method that
 * writes its rows, a model's or trait's method that reaches one, or one of Eloquent's own writes on a model or query.
 *
 * @phpstan-import-type GraphFact from CallGraphScan
 */
final class ModelChangeCallerValidator
{
    /**
     * Eloquent's own methods that write rows, on a model or a query.
     */
    private const array ELOQUENT_WRITES = [
        'save', 'saveQuietly', 'saveOrFail', 'push', 'pushQuietly', 'delete', 'deleteQuietly', 'deleteOrFail',
        'forceDelete', 'update', 'updateQuietly', 'updateOrFail', 'increment', 'decrement', 'touch', 'insert',
        'insertOrIgnore', 'insertGetId', 'upsert', 'create', 'forceCreate', 'firstOrCreate', 'updateOrCreate', 'restore',
    ];

    /**
     * The bus and the model machinery keep rows of their own, which belong to no command.
     */
    private const array MACHINERY = ['App\\Bus\\', 'App\\Models\\Support\\'];

    /**
     * @var list<array{from: string, to: string}>
     */
    private array $edges = [];

    /**
     * @var array<string, true>
     */
    private array $changes = [];

    /**
     * @param  list<string>  $folders
     */
    public function __construct(array $folders)
    {
        foreach (ArchitectureTester::findings(CallGraphScan::class, DomainFileReader::in($folders)) as $fact) {
            $this->add($fact);
        }

        $this->addChangesReachedByModels();
    }

    /**
     * Each method outside a handler and the models that calls a change, as "Caller::method calls Model::change".
     *
     * @return list<string>
     */
    public function findings(): array
    {
        $findings = [];

        foreach ($this->edges as $edge) {
            if ($this->isChange($edge['to']) && ! self::isAllowedToChange(self::classOf($edge['from']))) {
                $findings[] = "{$edge['from']} calls ".self::shortNameOf($edge['to']);
            }
        }

        $findings = array_values(array_unique($findings));
        sort($findings);

        return $findings;
    }

    // ----------[ Internals ]----------

    /**
     * @param  GraphFact  $fact
     */
    private function add(array $fact): void
    {
        match ($fact['kind']) {
            'edge' => $this->edges[] = ['from' => $fact['from'], 'to' => $fact['to']],
            'change' => $this->changes[$fact['from']] = true,
            'entry' => null,
        };
    }

    /**
     * A model's or a model trait's method that calls a change is a change too, such as a generated API method.
     */
    private function addChangesReachedByModels(): void
    {
        do {
            $added = false;

            foreach ($this->edges as $edge) {
                $isNew = ! isset($this->changes[$edge['from']]) && self::isModelCode(self::classOf($edge['from']));

                if ($isNew && $this->isChange($edge['to'])) {
                    $this->changes[$edge['from']] = true;
                    $added = true;
                }
            }
        } while ($added);
    }

    private function isChange(string $method): bool
    {
        if (isset($this->changes[$method])) {
            return true;
        }

        $class = self::classOf($method);

        if (! Reflector::exists($class)) {
            return false;
        }

        $isEloquent = Reflector::matchesType($class, Model::class) || Reflector::matchesType($class, Builder::class)
            || Reflector::matchesType($class, QueryBuilder::class);

        return $isEloquent && in_array(self::nameOf($method), self::ELOQUENT_WRITES, true);
    }

    private static function isAllowedToChange(string $class): bool
    {
        foreach (self::MACHINERY as $prefix) {
            if (str_starts_with($class, $prefix)) {
                return true;
            }
        }

        return Reflector::extendsType($class, CommandHandler::class) || self::isModelCode($class);
    }

    /**
     * Whether the class is a model or a trait of the models.
     */
    private static function isModelCode(string $class): bool
    {
        return Reflector::extendsType($class, Model::class) || str_contains($class, '\\Models\\');
    }

    private static function classOf(string $method): string
    {
        return explode('::', $method)[0];
    }

    private static function nameOf(string $method): string
    {
        return explode('::', $method)[1] ?? '';
    }

    private static function shortNameOf(string $method): string
    {
        $names = explode('\\', $method);

        return end($names);
    }
}

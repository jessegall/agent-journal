<?php

declare(strict_types=1);

namespace App\Support\Reads;

use App\Support\Reads\Dtos\ReadCounts;
use PhpOption\Option;

/**
 * The running counts of one open measurement.
 */
final class ReadTally
{
    private int $modelsLoaded = 0;

    private int $queriesRun = 0;

    private int $queriesRefused = 0;

    private int $queriesCompleted = 0;

    /**
     * @var array<class-string, int>
     */
    private array $modelsByClass = [];

    /**
     * @var array<string, int>
     */
    private array $queriesByConnection = [];

    /**
     * @var array{read: int, write: int}
     */
    private array $queriesByCategory = [
        'read' => 0,
        'write' => 0,
    ];

    public function addQuery(string $connection, bool $writes): void
    {
        $this->queriesRun++;
        $this->queriesByConnection[$connection] = (Option::fromArraysValue($this->queriesByConnection, $connection)->getOrElse(0)) + 1;
        $this->queriesByCategory[$writes ? 'write' : 'read']++;
    }

    public function addRefusedQuery(): void
    {
        $this->queriesRefused++;
    }

    public function addCompletedQuery(): void
    {
        $this->queriesCompleted++;
    }

    /**
     * @param  class-string  $model
     */
    public function addModel(string $model): void
    {
        $this->modelsLoaded++;
        $this->modelsByClass[$model] = (Option::fromArraysValue($this->modelsByClass, $model)->getOrElse(0)) + 1;
    }

    public function counts(): ReadCounts
    {
        return new ReadCounts(
            modelsLoaded: $this->modelsLoaded,
            queriesRun: $this->queriesRun,
            queriesRefused: $this->queriesRefused,
            queriesCompleted: $this->queriesCompleted,
            modelsByClass: $this->modelsByClass,
            queriesByConnection: $this->queriesByConnection,
            queriesByCategory: $this->queriesByCategory,
        );
    }
}

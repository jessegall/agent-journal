<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Setups;

use App\Deprecated\Http\Navigation\Contracts\MenuRecord;
use App\Deprecated\Setups\Enums\SetupStatus;

/**
 * The owner's setup run a row's menu opens on: its status decides which actions the menu offers, and its revision is
 * the one they act on.
 */
final readonly class SetupMenuSubject implements MenuRecord
{
    public function __construct(
        public string $runId,
        public SetupStatus $status,
        public int $revision,
    ) {}

    public function routeValue(): string
    {
        return $this->runId;
    }

    /**
     * The query an action of the menu sends, so it acts on the revision the menu was read from.
     *
     * @return array<string, string>
     */
    public function revisionQuery(): array
    {
        return ['revision' => (string) $this->revision];
    }
}

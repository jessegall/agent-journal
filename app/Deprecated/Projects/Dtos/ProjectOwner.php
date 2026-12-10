<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Dtos;

use App\Deprecated\Projects\Exceptions\ProjectNotSelected;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Dto;

/**
 * Who a record belongs to: one project, or Global, which every project sees and which is no project itself.
 *
 * @deprecated
 */
final class ProjectOwner extends Dto
{
    /**
     * The key a Global owner is written as, where a project id would stand.
     */
    public const string GLOBAL_KEY = 'global';

    /**
     * @param  Option<string>  $project
     */
    private function __construct(private readonly Option $project) {}

    public static function forProject(string $projectId): self
    {
        return new self(new Some($projectId));
    }

    public static function global(): self
    {
        return new self(None::create());
    }

    /**
     * The owner a key names: Global for the Global key, else the project of that id.
     */
    public static function fromKey(string $key): self
    {
        if ($key === self::GLOBAL_KEY) {
            return self::global();
        }

        return self::forProject($key);
    }

    public function isGlobal(): bool
    {
        return $this->project->isEmpty();
    }

    /**
     * @throws ProjectNotSelected when the owner is Global
     */
    public function projectId(): string
    {
        return $this->project->getOrThrow(ProjectNotSelected::forSelection());
    }

    /**
     * The owner as one word a command carries: the project id, or the Global key.
     */
    public function key(): string
    {
        return $this->project->getOrElse(self::GLOBAL_KEY);
    }

    /**
     * Whether a record of this owner may be joined to one of the other: both of one project, or the other Global.
     */
    public function canJoin(self $other): bool
    {
        if ($other->isGlobal()) {
            return true;
        }

        return $this->project->filter(fn (string $id) => $id === $other->projectId())->isDefined();
    }
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Dtos;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Dto;

/**
 * The query a list shows, as the event that asks its viewers to read it again: the global list, or the list of one
 * project.
 *
 * @deprecated
 */
final class ListSubject extends Dto
{
    /**
     * @param  Option<string>  $projectId
     */
    private function __construct(public readonly PageData $data, private readonly Option $projectId) {}

    /**
     * The list over every project.
     */
    public static function of(PageData $data): self
    {
        return new self($data, None::create());
    }

    /**
     * The list of one project.
     */
    public static function forProject(PageData $data, string $projectId): self
    {
        return new self($data, new Some($projectId));
    }

    /**
     * The list the selection picks: one project's list when it names a project, else the global list.
     */
    public static function inSelection(PageData $data, ProjectSelection $selection): self
    {
        $projectId = $selection->owner()->map(static fn (ProjectOwner $owner): string => $owner->projectId());

        return new self($data, $projectId);
    }

    public function eventName(): string
    {
        return $this->projectId->map($this->data->eventNameFor(...))->getOrCall($this->data->eventName(...));
    }
}

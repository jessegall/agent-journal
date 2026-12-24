<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Core\Inboxes\Enums\FileFilter;
use Domain\Core\Inboxes\Models\Upload;
use Override;

/**
 * Which files to read, the newest first.
 *
 * @extends ResourceFilters<Upload>
 */
final readonly class UploadFilters extends ResourceFilters
{
    /**
     * The newest first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->latest()->latest('id'));
    }

    /**
     * The files given in the inbox.
     */
    public static function inInbox(string $inboxId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->inInbox($inboxId));
    }

    /**
     * The files given in the inboxes the actor is a member of.
     */
    public static function forActor(Actor $actor): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->inInboxOf($actor));
    }

    /**
     * Keeps the files of one sort, such as images.
     */
    public function matching(FileFilter $filter): self
    {
        return $this->where(static function (ModelQuery $query) use ($filter): void {
            $filter->filter($query);
        });
    }

    /**
     * Keeps the files whose name holds the words; no words keep every one.
     */
    public function nameContains(string $words): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->containingWords($words));
    }
}

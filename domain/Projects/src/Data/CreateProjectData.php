<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\ChildValue;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Optional;

/**
 * What a new project is made with.
 */
final class CreateProjectData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $folder
     * @param  bool  $startsChat
     * @param  bool  $startsRepository
     * @param  string|Optional  $remote  the address of the Git repository the project is cloned from; left out for any other
     */
    public function __construct(
        #[Trimmed]
        #[Max(120)]
        public readonly string $name,
        #[ChildValue]
        #[Present, Max(400)]
        public readonly string $folder,
        #[ChildValue]
        public readonly bool $startsChat = false,
        #[ChildValue]
        public readonly bool $startsRepository = false,
        #[Max(1000)]
        public readonly string|Optional $remote = new Optional(),
    ) {}

    /**
     * A new project of the name, whose files the journal keeps in a Git repository of its own.
     */
    public static function newRepository(string $name): self
    {
        return self::from(['name' => $name, 'folder' => '', 'startsRepository' => true]);
    }

    /**
     * A project cloned from the Git repository at the address, named after it, with no folder of its own yet.
     */
    public static function clonedFrom(string $remote): self
    {
        return self::from(['name' => basename($remote, '.git'), 'folder' => '', 'remote' => $remote]);
    }
}

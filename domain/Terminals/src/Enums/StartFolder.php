<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

/**
 * Where a new chat works: in this folder, or in a separate copy of it.
 */
enum StartFolder: string
{
    case Here = 'here';
    case Copy = 'copy';

    /**
     * The folders a chat can work in, a copy only of one in a git repository.
     *
     * @param  bool  $isGitRepository
     * @return list<self>
     */
    public static function offeredIn(bool $isGitRepository): array
    {
        return $isGitRepository ? self::cases() : [self::Here];
    }

    /**
     * Its name.
     */
    public function label(): string
    {
        return match ($this) {
            self::Here => __('terminals.menus.start.folder_here'),
            self::Copy => __('terminals.menus.start.folder_copy'),
        };
    }

    /**
     * What working there does.
     */
    public function line(): string
    {
        return match ($this) {
            self::Here => __('terminals.menus.start.folder_here_line'),
            self::Copy => __('terminals.menus.start.folder_copy_line'),
        };
    }
}

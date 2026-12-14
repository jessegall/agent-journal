<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Sections;

use App\Engine\Data\JournalData;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Enums\MenuRole;
use Spatie\LaravelData\Attributes\Computed;

/**
 * A sentence with its sign in the colour of what it means.
 */
final class MenuNoticeData extends JournalData implements MenuSection
{
    #[Computed]
    public string $type {
        get => 'notice';
    }

    public function __construct(
        public readonly PageNoticeData $notice,
        public readonly MenuRole $role,
    ) {}

    /**
     * The notice in the colour of its role.
     */
    public static function of(PageNoticeData $notice, MenuRole $role): self
    {
        return new self($notice, $role);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Skills\Marks;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ToolMark;
use Domain\Skills\Listeners\MarkLoadedSkill;
use Override;

/**
 * The mark of a skill an agent's driver loaded by itself, not through the journal.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class LoadedSkillMark extends ToolMark
{
    /**
     * The key of the mark.
     */
    public const string KEY = 'skills.loaded';

    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[Override]
    public function line(): string
    {
        return __('skills.mark.read');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Book;
    }

    #[Override]
    public function isInline(): bool
    {
        return true;
    }

    #[Override]
    public function groupLine(): Option
    {
        return new Some(__('skills.mark.read_group'));
    }

    #[Override]
    public function writer(): Option
    {
        return new Some(MarkLoadedSkill::class);
    }
}

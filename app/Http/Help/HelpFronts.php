<?php

declare(strict_types=1);

namespace App\Http\Help;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Help\HelpSubject;
use App\Http\Help\Contracts\HelpFrontExtension;
use Illuminate\Container\Attributes\Scoped;

/**
 * The first pages the extensions fill in the help.
 */
#[Scoped]
final class HelpFronts
{
    public function __construct(private readonly Journal $journal) {}

    /**
     * Each front, in the order their extensions were installed.
     *
     * @return list<HelpFrontExtension>
     */
    public function all(): array
    {
        return $this->journal->extensions()->implementing(HelpFrontExtension::class)->make();
    }

    /**
     * Whether any extension fills the first page.
     */
    public function exist(): bool
    {
        return $this->all() !== [];
    }

    /**
     * Whether the subject stands on a front.
     */
    public function holds(HelpSubject $subject): bool
    {
        return array_any(
            $this->all(),
            static fn (HelpFrontExtension $front): bool => in_array($subject->key, $front->subjects(), true),
        );
    }
}

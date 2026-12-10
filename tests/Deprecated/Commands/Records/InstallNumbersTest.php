<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Records;

use App\Deprecated\Records\Commands\InstallNumbers\InstallNumbersCommand;
use App\Deprecated\Records\Models\GlobalGroup;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Installing the journal's numbers makes its one number group, and installing again keeps that one.
 */
#[TestsCommand(InstallNumbersCommand::class)]
final class InstallNumbersTest extends TestCase
{
    use RefreshHookDatabase;

    private const string TRUSTED_ENTRY = 'number install';

    public function test_the_journal_number_group_is_made_once(): void
    {
        GlobalGroup::query()->delete();

        $this->journal->asSystem(new InstallNumbersCommand(), self::TRUSTED_ENTRY);
        $this->journal->asSystem(new InstallNumbersCommand(), self::TRUSTED_ENTRY);

        $this->assertSame(1, GlobalGroup::query()->where('name', GlobalGroup::JOURNAL)->count());
    }
}

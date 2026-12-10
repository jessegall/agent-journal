<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Machinery\Hooks;

use App\Domains\DomainEntry;
use Domain\Rules\RulesDomain;
use Domain\Rules\Tests\TestCase;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Fixtures\Modules\Notes\WriteNoteState;
use Tests\Deprecated\Support\CommittedHookStack;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;

/**
 * A module outside the domain folder, such as a paid or third-party one, declares its own state in its Domain class and
 * plugs it
 * into the core without the core naming it.
 */
#[TestsMachinery(DomainEntry::class)]
final class DomainEntryOutsideModuleStatesTest extends TestCase
{
    protected static function bootedDomains(): array
    {
        // The notes module requires the rules domain, which its entry checks as it is read.
        return [RulesDomain::class];
    }

    use CommittedHookStack;

    private const string NOTE_REASON = 'Finish the note first.';

    public function test_a_module_outside_the_domains_registers_and_pushes_its_state(): void
    {
        $this->journal->pushState($this->target, new WriteNoteState());

        $this->assertSame([
            'core.root',
            'rules.rules',
            'core.profile',
            'core.sessions.turn',
            'core.messages.root',
            'core.projects.root',
            'core.tools.root',
            'notes.writing',
        ], $this->storedTypeKeys());

        $this->assertSame(
            json_encode(['decision' => 'block', 'reason' => self::NOTE_REASON]),
            $this->replyStop(),
        );
    }

    /**
     * The module boots with the application, before the start builds the state registry once.
     */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        DomainEntry::fromClass(NotesDomain::class)->boot($this->app);
    }
}

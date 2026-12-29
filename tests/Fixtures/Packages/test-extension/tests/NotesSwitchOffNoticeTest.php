<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Support\NotesSwitchOffNotice;
use Domain\TestExtension\TestExtensionDomain;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An extension says what stops for good before it is switched off.
 */
#[TestSubject(NotesSwitchOffNotice::class)]
final class NotesSwitchOffNoticeTest extends EngineTestCase
{
    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);
    }

    public function test_the_switch_of_the_extension_says_what_stops(): void
    {
        $this->actor();

        $this->dispatch(new CreateTestNoteCommand(CreateNoteData::new('Buy paint')));

        $this->assertStoppingLines([trans_choice('test_extension.switch_off_notes', 1, ['count' => 1])]);
    }

    public function test_the_switch_carries_no_line_while_there_are_no_notes(): void
    {
        $this->actor();

        $this->assertStoppingLines([]);
    }

    /**
     * Opens the settings page of the extension and expects the lines on its switch.
     *
     * @param  list<string>  $lines
     * @return void
     */
    private function assertStoppingLines(array $lines): void
    {
        $this->get(route('settings.domains.show', 'test-extension'))->assertInertia(
            static fn (AssertableInertia $page) => $page->where('domainSwitch.stoppingLines', $lines)->etc(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}

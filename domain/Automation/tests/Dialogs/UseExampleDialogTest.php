<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Dialogs;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Http\Data\DialogReferenceData;
use Domain\Automation\Http\Dialogs\UseExampleDialog;
use Domain\Automation\Models\Automation;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Models\Inbox;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UseExampleDialog::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class UseExampleDialogTest extends EngineTestCase
{
    use UsesAutomationTools;

    public function test_it_lists_the_examples_with_what_one_lacks_in_the_chat_and_makes_nothing(): void
    {
        [, $home] = $this->workingHome();

        $this->assertDialog(
            '/automations',
            DialogReferenceData::to(UseExampleDialog::class),
            static fn (AssertableInertia $page) => $page
                ->has('dialog.examples', 3)
                ->where('dialog.obstacles', ['tests' => __('automation.use_example.needs_project')])
                ->where('dialog.place', self::chatPlace($home)),
        );

        $this->assertSame(0, Automation::query()->count());
    }

    public function test_another_chat_is_chosen_only_when_the_user_can_start_one_there(): void
    {
        [$agent, $home, $user] = $this->workingHome();

        $second = $this->chatOf($user, $agent);
        $hidden = $this->chatOf($this->newActor());

        foreach ([$second => $second, $hidden => null] as $chosen => $shown) {
            $dialog = $this->assertDialog(
                '/automations',
                DialogReferenceData::to(UseExampleDialog::class),
                static fn (AssertableInertia $page) => $page->has('dialog.places', 2),
                ['place' => self::chatPlace($chosen)],
            );

            $this->assertContains($dialog['place'], array_map(self::chatPlace(...), $shown ? [$shown] : [$home, $second]));
        }
    }

    public function test_without_a_chat_nothing_can_be_made(): void
    {
        $this->actor();

        $this->assertDialog(
            '/automations',
            DialogReferenceData::to(UseExampleDialog::class),
            static fn (AssertableInertia $page) => $page->where('dialog.place', null)->has('dialog.places', 0),
        );
    }

    /**
     * The chat as an automation names the record it stands in.
     */
    private static function chatPlace(string $chatId): string
    {
        return RecordReference::to(Inbox::class, $chatId)->toText();
    }
}

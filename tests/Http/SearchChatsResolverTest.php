<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\AppContext\Resolvers\SearchChatsResolver;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Http\NotesVisibility;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(SearchChatsResolver::class)]
final class SearchChatsResolverTest extends EngineTestCase
{
    use MigratesFixtures;
    use SeedsInbox;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new TestExtensionDomain()->migrations());
    }

    public function test_it_lists_the_chats_of_the_viewer_the_open_one_first_and_narrows_them_by_words(): void
    {
        $user = $this->actor();
        $other = $this->newActor();

        $paint = $this->openInbox('Paint orders', $user);
        $stock = $this->openInbox('Stock', $user);

        $this->openInbox('Paint of another', $other);

        $this->assertChats('/tasks', [$stock->label, $paint->label]);
        $this->assertChats("/chats/{$paint->id}", [$paint->label, $stock->label]);
        $this->assertChats('/tasks?chatWords=paint', [$paint->label]);
    }

    public function test_a_chat_whose_page_is_hidden_from_the_viewer_is_not_listed(): void
    {
        $user = $this->actor();

        $this->openInbox('Paint', $user);
        $this->dispatch(new CreateTestNoteCommand(CreateNoteData::new(NotesVisibility::FOCUS)));

        $this->assertChats('/tasks', []);
    }

    /**
     * The list holds the chats of these names, in this order.
     *
     * @param  string  $address
     * @param  list<string>  $labels
     */
    private function assertChats(string $address, array $labels): void
    {
        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('searchChats', fn (AssertableInertia $reload) => $reload
                ->where('searchChats', function (Collection $chats) use ($labels): bool {
                    $this->assertSame($labels, $chats->pluck('label')->all());

                    return true;
                })));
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

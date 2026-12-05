<?php

declare(strict_types=1);

namespace Tests\Unit\Web;

use App\Access\Dtos\InboxMemberAuthority;
use App\Access\Dtos\OwnerAuthority;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActorSetter;
use App\Domains\DomainEntry;
use App\Http\Exceptions\LoaderInputUnreadable;
use App\Http\Navigation\Contracts\ClientOwnerAvailability;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\Loader;
use App\Http\Responses\LoaderProps;
use App\Inboxes\Contracts\InboxMemberRoutes;
use App\Notifications\Exceptions\NotificationCursorInvalid;
use App\Support\ClientDeclarations;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use RuntimeException;
use Tests\Fixtures\ClientDeclarations\Library\BookcaseItemsData;
use Tests\Fixtures\ClientDeclarations\Library\BookcaseItemsInput;
use Tests\Fixtures\ClientDeclarations\Library\BookcaseItemsLoader;
use Tests\Fixtures\ClientDeclarations\Library\LibraryDomain;
use Tests\Fixtures\ClientDeclarations\Library\NobodySees;
use Tests\Fixtures\ClientDeclarations\Library\RefusingLoader;
use Tests\TestCase;

/**
 * The loader call a partial reload names is answered in the shared props: nothing without its header, a bad request
 * for an unreadable input, the same unavailable answer for every viewer or key that may not call it, the field errors
 * of an invalid input without the reader, and the reader's answer under the loader's prop. It reads no database.
 */
final class LoaderPropsTest extends TestCase
{
    private const string OWNER = 'user-1';

    private bool $isLibraryOn = true;

    protected function setUp(): void
    {
        parent::setUp();

        $library = DomainEntry::fromClass(LibraryDomain::class);
        $this->app->instance(ClientDeclarations::class, ClientDeclarations::check([$library->declaring(
            types: [BookcaseItemsInput::class, BookcaseItemsData::class],
            loaders: [
                Loader::make('bookcase-rows', BookcaseItemsLoader::class),
                Loader::make('page-rows', BookcaseItemsLoader::class)->onPage('library.bookcase'),
                Loader::make('hidden-rows', BookcaseItemsLoader::class)->visibleWhen(NobodySees::class),
                Loader::make('refusing', RefusingLoader::class),
            ],
        )]));
        $this->app->instance(ClientOwnerAvailability::class, new class($this) implements ClientOwnerAvailability
        {
            public function __construct(private readonly LoaderPropsTest $test) {}

            public function isAvailable(DomainClient $owner): bool
            {
                return $this->test->isLibraryOn();
            }
        });
        $this->app->make(InboxMemberRoutes::class)->open('library.bookcase');
        $this->actAs(new OwnerAuthority('test'));
    }

    public function isLibraryOn(): bool
    {
        return $this->isLibraryOn;
    }

    public function test_a_request_without_the_header_gets_nothing(): void
    {
        $this->assertSame([], $this->loaders()->of(Request::create('/')));
    }

    public function test_an_unreadable_input_is_a_bad_request(): void
    {
        $request = Request::create('/', server: ['HTTP_X_JOURNAL_LOADER' => 'library.bookcase-rows']);

        $this->expectExceptionObject(LoaderInputUnreadable::notEncoded());

        $this->loaders()->of($request);
    }

    public function test_the_reader_replies_under_the_loaders_prop(): void
    {
        $this->assertSame(
            ['load_library_bookcase_rows' => ['token' => 't1', 'status' => 'ok', 'value' => ['titles' => ['s-1']]]],
            $this->replied('library.bookcase-rows', ['bookcaseId' => 's-1']),
        );
    }

    public function test_every_call_the_viewer_can_not_make_is_unavailable_alike(): void
    {
        $unavailable = ['loaderFailure' => ['token' => 't1', 'status' => 'unavailable']];

        $this->assertSame($unavailable, $this->replied('library.unknown', ['bookcaseId' => 's-1']));
        $this->assertSame($unavailable, $this->replied('library.hidden-rows', ['bookcaseId' => 's-1']));

        $this->isLibraryOn = false;
        $this->assertSame($unavailable, $this->replied('library.bookcase-rows', ['bookcaseId' => 's-1']));
        $this->isLibraryOn = true;

        $this->app->make(CurrentActorSetter::class)->clear();
        $this->assertSame($unavailable, $this->replied('library.bookcase-rows', ['bookcaseId' => 's-1']));

        $this->actAs(new InboxMemberAuthority('test'));
        $this->assertSame($unavailable, $this->replied('library.refusing', ['bookcaseId' => 's-1']));
        $this->assertArrayHasKey(
            'load_library_bookcase_rows',
            $this->replied('library.bookcase-rows', ['bookcaseId' => 's-1']),
        );
    }

    public function test_a_page_loader_is_only_available_on_its_declared_page(): void
    {
        $input = ['bookcaseId' => 's-1'];

        $this->assertSame(
            ['loaderFailure' => ['token' => 't1', 'status' => 'unavailable']],
            $this->replied('library.page-rows', $input, 'library.index'),
        );
        $this->assertArrayHasKey(
            'load_library_page_rows',
            $this->replied('library.page-rows', $input, 'library.bookcase'),
        );
    }

    public function test_an_invalid_input_gives_its_field_errors_and_the_reader_is_not_called(): void
    {
        $reply = $this->replied('library.refusing', []);

        $this->assertSame(['token', 'status', 'errors'], array_keys($reply['loaderFailure']));
        $this->assertSame('invalid', $reply['loaderFailure']['status']);
        $this->assertArrayHasKey('bookcaseId', $reply['loaderFailure']['errors']);
    }

    public function test_a_field_the_reader_refuses_is_invalid_with_its_message(): void
    {
        $this->assertSame(
            ['loaderFailure' => [
                'token' => 't1',
                'status' => 'invalid',
                'errors' => ['cursor' => NotificationCursorInvalid::create()->getMessage()],
            ]],
            $this->replied('library.refusing', ['bookcaseId' => 'bad-cursor']),
        );
    }

    public function test_a_refusal_or_a_missing_record_or_page_from_the_reader_is_unavailable_and_a_fault_is_not(): void
    {
        $unavailable = ['loaderFailure' => ['token' => 't1', 'status' => 'unavailable']];

        $this->assertSame($unavailable, $this->replied('library.refusing', ['bookcaseId' => 'refused']));
        $this->assertSame($unavailable, $this->replied('library.refusing', ['bookcaseId' => 'no-row']));
        $this->assertSame($unavailable, $this->replied('library.refusing', ['bookcaseId' => 'no-page']));

        $this->expectExceptionObject(new RuntimeException('The bookcase broke.'));

        $this->replied('library.refusing', ['bookcaseId' => 'broken']);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function replied(string $key, array $input, string|null $page = null): array
    {
        $json = (string) json_encode(['token' => 't1', 'input' => $input]);
        $header = rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
        $request = Request::create('/', server: [
            'HTTP_X_JOURNAL_LOADER' => $key,
            'HTTP_X_JOURNAL_LOADER_INPUT' => $header,
        ]);

        if ($page !== null) {
            $route = new Route('GET', '/', []);
            $route->name($page);
            $request->setRouteResolver(fn () => $route);
        }

        return array_map(fn ($reply) => $reply->toArray(), $this->loaders()->of($request));
    }

    private function loaders(): LoaderProps
    {
        return $this->app->make(LoaderProps::class);
    }

    private function actAs(OwnerAuthority|InboxMemberAuthority $authority): void
    {
        $this->app->make(CurrentActorSetter::class)->set(ActorReference::forUser(self::OWNER), $authority);
    }
}

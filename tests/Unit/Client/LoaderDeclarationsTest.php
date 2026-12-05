<?php

declare(strict_types=1);

namespace Tests\Unit\Client;

use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\Loader;
use App\Http\Navigation\Exceptions\ClientResolverInvalid;
use App\Support\ClientDeclarations;
use App\Support\Exceptions\ClientKeyRepeated;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\ClientDeclarations\Library\BookcaseItemsData;
use Tests\Fixtures\ClientDeclarations\Library\BookcaseItemsInput;
use Tests\Fixtures\ClientDeclarations\Library\BookcaseItemsLoader;
use Tests\Fixtures\ClientDeclarations\Library\BorrowedReplyLoader;
use Tests\Fixtures\ClientDeclarations\Library\InputlessLoader;
use Tests\Fixtures\ClientDeclarations\RecentNotesData;

/**
 * A loader is checked at start-up with the other declarations: its key once within its owner, its browser prop once
 * among every prop, and its reader an invokable of the owner taking one of the owner's Data and answering another.
 */
final class LoaderDeclarationsTest extends TestCase
{
    private const string NAMESPACE = 'Tests\\Fixtures\\ClientDeclarations\\Library';

    public function test_a_loader_is_registered_with_its_key_reply_reader_and_data(): void
    {
        $declarations = ClientDeclarations::check([
            $this->owner('Library', Loader::make('bookcase-rows', BookcaseItemsLoader::class)),
        ]);

        $loader = $declarations->loader('library.bookcase-rows')->get();

        $this->assertSame(
            ['library.bookcase-rows', 'load_library_bookcase_rows', BookcaseItemsInput::class, BookcaseItemsData::class, null],
            [$loader->key, $loader->replyKey, $loader->inputClass, $loader->outputClass, $loader->visibility],
        );
        $this->assertTrue($declarations->loader('library.unknown')->isEmpty());
    }

    public function test_a_key_declared_twice_by_one_owner_is_refused(): void
    {
        $this->expectExceptionObject(ClientKeyRepeated::inDomain('Library', 'loader', 'bookcase-rows'));

        ClientDeclarations::check([$this->owner(
            'Library',
            Loader::make('bookcase-rows', BookcaseItemsLoader::class),
            Loader::make('bookcase-rows', BookcaseItemsLoader::class),
        )]);
    }

    public function test_two_loaders_whose_props_come_out_the_same_are_refused_naming_both(): void
    {
        $this->expectExceptionObject(
            ClientKeyRepeated::replyKey('load_library_rows_bookcase', 'library.rows-bookcase', 'library-rows.bookcase'),
        );

        ClientDeclarations::check([
            $this->owner('Library', Loader::make('rows-bookcase', BookcaseItemsLoader::class)),
            $this->owner('LibraryRows', Loader::make('bookcase', BookcaseItemsLoader::class)),
        ]);
    }

    public function test_a_reader_that_takes_no_input_data_is_refused(): void
    {
        $this->expectExceptionObject(ClientResolverInvalid::loaderShape('library.inputless', InputlessLoader::class));

        ClientDeclarations::check([$this->owner('Library', Loader::make('inputless', InputlessLoader::class))]);
    }

    public function test_a_reader_replying_another_owners_data_is_refused(): void
    {
        $this->expectExceptionObject(
            ClientResolverInvalid::loaderTypeNotOwned('library.borrowed', RecentNotesData::class, 'Library'),
        );

        ClientDeclarations::check([$this->owner('Library', Loader::make('borrowed', BorrowedReplyLoader::class))]);
    }

    public function test_a_reader_outside_the_owner_is_refused(): void
    {
        $this->expectExceptionObject(ClientResolverInvalid::loaderNotOwned('desk.items', BookcaseItemsLoader::class));

        ClientDeclarations::check([DomainClient::declaring(
            'Desk',
            'Tests\\Fixtures\\ClientDeclarations\\Desk',
            __DIR__,
            loaders: [Loader::make('items', BookcaseItemsLoader::class)],
        )]);
    }

    private function owner(string $name, Loader ...$loaders): DomainClient
    {
        return DomainClient::declaring(
            $name,
            self::NAMESPACE,
            __DIR__,
            types: [BookcaseItemsInput::class, BookcaseItemsData::class],
            loaders: array_values($loaders),
        );
    }
}

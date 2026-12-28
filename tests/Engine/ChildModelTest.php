<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Exceptions\ChildModelReadRefused;
use App\Engine\Records\Models\Link;
use Tests\Engine\Fixtures\Book;
use Tests\Engine\Fixtures\Box;
use Tests\Engine\Fixtures\StockBoxCommand;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(ChildModel::class)]
final class ChildModelTest extends TestDomainTestCase
{
    public function test_a_child_is_never_read_alone(): void
    {
        $this->assertThrows(fn () => Book::query(), ChildModelReadRefused::class);
        $this->assertThrows(fn () => Book::find('01JABCDEFGHJKMNPQRSTVWXYZ0'), ChildModelReadRefused::class);
        $this->assertThrows(fn () => Book::all(), ChildModelReadRefused::class);
    }

    public function test_a_child_is_read_under_a_record_of_its_root_s_class_alone(): void
    {
        $box = $this->dispatch(new StockBoxCommand('Winter'));
        $book = Book::create(Box::query()->findOrFail($box->id), 'Snow');

        $this->assertTrue(Book::findUnder($book->root, $book->id)->is($book));
        $this->assertSame([$book->id], Book::queryUnder(Box::query())->pluck('id')->all());
        $this->assertStringNotContainsString('where', Book::queryUnder(Box::query())->toSql());
        $this->assertSame([], Book::queryUnder(Box::query()->whereKey('none'))->pluck('id')->all());
        $this->assertThrows(static fn () => Book::findUnder($book, $book->id), ChildModelReadRefused::class);
        $this->assertThrows(static fn () => Book::queryUnder(Link::query()), ChildModelReadRefused::class);
    }
}

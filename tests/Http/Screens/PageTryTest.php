<?php

declare(strict_types=1);

namespace Tests\Http\Screens;

use App\Http\Screens\PageTry;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Route;
use Override;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PageTry::class)]
final class PageTryTest extends EngineTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // A browser gets an answer for what a page throws.
        $this->withExceptionHandling();
    }

    public function test_a_page_that_answers_after_a_redirect_is_opened(): void
    {
        Route::get('/try/first', static fn () => redirect('/try/second'));
        Route::get('/try/second', static fn (): string => 'here');

        $tried = $this->app->make(PageTry::class)->open('/try/first');

        $this->assertTrue($tried->isTried);
        $this->assertTrue($tried->fault->isEmpty());
    }

    public function test_a_page_that_throws_has_failed(): void
    {
        Route::get('/try/broken', static fn () => throw new RuntimeException('no such method'));

        $tried = $this->app->make(PageTry::class)->open('/try/broken');

        $this->assertSame('no such method', $tried->fault->getOrElse(''));
    }

    public function test_a_page_that_cannot_read_a_sealed_value_is_not_tried(): void
    {
        Route::get('/try/sealed', static fn () => throw new RuntimeException(
            'wrapped',
            previous: new DecryptException('The MAC is invalid.'),
        ));

        $tried = $this->app->make(PageTry::class)->open('/try/sealed');

        $this->assertFalse($tried->isTried);
        $this->assertTrue($tried->fault->isEmpty());
    }
}

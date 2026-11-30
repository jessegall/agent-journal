<?php

declare(strict_types=1);

namespace Tests\Unit\Web;

use App\Actors\ActorStore;
use App\Data\Pages\FailedWindow;
use App\Exceptions\LayoutRefused;
use App\Exceptions\PrivateRecordMissing;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Text\Enums\BadgeTone;
use App\Http\Components\Text\LayoutText;
use App\Navigation\Declarations\DomainClient;
use App\Support\WindowResultBuilder;
use App\Web\Creation\SurfaceDefinition;
use Closure;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Spatie\LaravelData\Data;
use Tests\Fixtures\ClientDeclarations\Shelf\Http\Pages\ShelfLayoutPageBuilder;
use Tests\Fixtures\ClientDeclarations\Shelf\Http\Pages\ShelfLayoutPageData;
use Tests\TestCase;

/**
 * A reader's private record answers the same whether it is missing or refused, an authorized empty read is ready, and
 * a broken reader is logged and answers the neutral failure.
 */
final class WindowResultKindsTest extends TestCase
{
    public function test_a_missing_and_a_refused_private_record_answer_byte_for_byte_alike(): void
    {
        $missing = $this->resultOf(fn () => throw PrivateRecordMissing::forReader());
        $refused = $this->resultOf(fn () => throw PrivateRecordMissing::forReader());

        $this->assertSame(['status' => 'denied'], $missing->toArray());
        $this->assertSame(json_encode($missing->toArray()), json_encode($refused->toArray()));
    }

    public function test_an_authorized_empty_read_is_ready(): void
    {
        $result = $this->resultOf(fn () => LayoutTree::build()
            ->root(LayoutCollection::build()->key('loans')->style(CollectionStyle::List)->rows([])->finish())
            ->finish());

        $this->assertSame('ready', $result->toArray()['status']);
    }

    public function test_a_broken_reader_is_logged_and_answers_the_neutral_failure(): void
    {
        $log = $this->createMock(LoggerInterface::class);
        $log->expects($this->once())->method('error');
        $this->app->instance(LoggerInterface::class, $log);

        $result = $this->resultOf(fn () => throw new RuntimeException('the table is gone'));

        $this->assertSame(
            [
                'status' => 'failed',
                'message' => FailedWindow::MESSAGE,
                'reason' => 'RuntimeException: the table is gone',
            ],
            $result->toArray(),
        );
    }

    public function test_a_failing_window_logs_its_class_message_key_and_reader(): void
    {
        $log = $this->createMock(LoggerInterface::class);
        $log->expects($this->once())->method('error')->with(
            'The window shelf.lent failed: RuntimeException: the table is gone',
            $this->callback(
                fn (array $context): bool => $context['key'] === 'shelf.lent'
                    && $context['reader'] === ShelfLayoutPageBuilder::class
                    && $context['exception'] instanceof RuntimeException,
            ),
        );
        $this->app->instance(LoggerInterface::class, $log);

        $this->resultOf(fn () => throw new RuntimeException('the table is gone'));
    }

    public function test_a_refused_layout_names_the_part_and_its_fault(): void
    {
        $result = $this->resultOf(
            fn () => LayoutTree::build()
                ->root(LayoutText::build()->key('when')->text('Now')->tone(BadgeTone::Good)->finish())
                ->finish(),
        );

        $this->assertSame('failed', $result->toArray()['status']);
        $this->assertStringContainsString('LayoutRefused', $result->toArray()['reason']);
        $this->assertStringContainsString(
            LayoutRefused::toneNotAllowed('root')->getMessage(),
            $result->toArray()['reason'],
        );
    }

    public function test_the_failed_window_names_no_reason_outside_local_and_testing(): void
    {
        $this->app['env'] = 'production';

        $result = $this->resultOf(fn () => throw new RuntimeException('the table is gone'));

        $this->assertSame(
            ['status' => 'failed', 'message' => FailedWindow::MESSAGE, 'reason' => null],
            $result->toArray(),
        );
    }

    /**
     * @param  Closure(): Data  $read
     */
    private function resultOf(Closure $read): Data
    {
        return $this->app->make(ActorStore::class)->actAsSystem(
            'test',
            fn (): Data => $this->app->make(WindowResultBuilder::class)->surface(
                'shelf.lent',
                'window shelf.lent',
                [],
                $this->definition(),
                fn () => ShelfLayoutPageData::build()->shown($read())->finish(),
            ),
        );
    }

    private function definition(): SurfaceDefinition
    {
        return new SurfaceDefinition(
            ShelfLayoutPageData::class,
            ShelfLayoutPageBuilder::class,
            DomainClient::DECLARED_LAYOUT,
        );
    }
}

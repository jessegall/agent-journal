<?php

declare(strict_types=1);

namespace Tests\Engine\SystemLog;

use App\Engine\SystemLog\Enums\LogSeverity;
use App\Engine\SystemLog\Models\SystemLogEntry;
use App\Engine\SystemLog\SystemLogHandler;
use App\Engine\Utils\SensitiveTextMasker;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\DatabaseManager;
use Illuminate\Log\LogManager;
use LogicException;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SystemLogHandler::class)]
final class SystemLogHandlerTest extends EngineTestCase
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // Only the real exception handler reports what is thrown.
        $this->withExceptionHandling();

        config(['logging.default' => 'journal']);
    }

    public function test_an_exception_that_is_reported_is_kept_with_where_it_was_thrown(): void
    {
        $failure = new LogicException('broken');

        $this->app->make(ExceptionHandler::class)->report($failure);

        $entry = SystemLogEntry::query()->sole();
        $exception = $entry->exception->get();

        $this->assertTrue($entry->severity->is(LogSeverity::Error));
        $this->assertSame('broken', $entry->message);
        $this->assertSame(LogicException::class, $exception->class);
        $this->assertSame($failure->getLine(), $exception->line);
        $this->assertStringContainsString(__FUNCTION__, implode('|', $exception->trace));
    }

    public function test_a_password_a_key_and_a_login_in_an_address_are_never_kept(): void
    {
        $key = 'sk-'.str_repeat('a', 24);

        $this->logger()->warning("refused {$key}", [
            'password' => 'fake-password',
            'nested' => [
                'apiKey' => 'fake-key',
                'exit_code' => 7,
            ],
            'address' => 'https://someone:fake-login@example.com/one.git',
        ]);

        $entry = SystemLogEntry::query()->sole();

        $mask = SensitiveTextMasker::MASK;

        $this->assertSame("refused {$mask}", $entry->message);

        $actual = json_decode($entry->data->get(), true);

        $this->assertSame([
            'password' => $mask,
            'nested' => [
                'apiKey' => $mask,
                'exit_code' => 7,
            ],
            'address' => "https://{$mask}@example.com/one.git",
        ], $actual);
    }

    public function test_a_failed_query_is_kept_without_the_values_it_was_given(): void
    {
        $database = $this->app->make(DatabaseManager::class);

        rescue(static fn () => $database->transaction(
            static fn () => $database->select('select * from missing_table where name = ?', ['a-private-value']),
        ));

        $entry = SystemLogEntry::query()->sole();

        $this->assertStringContainsString('missing_table', $entry->message);
        $this->assertStringNotContainsString('a-private-value', $entry->toJson());
    }

    /**
     * The logger of the journal, with the system log as its channel.
     */
    private function logger(): LogManager
    {
        return $this->app->make(LogManager::class);
    }
}

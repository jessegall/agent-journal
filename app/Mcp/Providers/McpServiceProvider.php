<?php

declare(strict_types=1);

namespace App\Mcp\Providers;

use App\Agents\AgentContext;
use App\Agents\Contracts\Domains\JournalToolNames;
use App\Mcp\Console\ContractSnapshotCommand;
use App\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Mcp\Contracts\JobPermissionReader as JobPermissionReaderContract;
use App\Mcp\Contracts\McpCall as McpCallContract;
use App\Mcp\Contracts\NumberedPageReader as NumberedPageReaderContract;
use App\Mcp\Contracts\TextFieldPager as TextFieldPagerContract;
use App\Mcp\Models\RetainedPage;
use App\Mcp\Support\JobPermissionReader;
use App\Mcp\Support\McpCall;
use App\Mcp\Support\McpCatalogue;
use App\Mcp\Support\McpReadContinuationCodec;
use App\Mcp\Support\NumberedPageReader;
use App\Mcp\Support\TextFieldPager;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Container\Container;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use PhpOption\Option;

/**
 * Serves the journal's MCP server on its signed route, limits each agent session to 120 calls a minute and prunes
 * expired retained pages daily.
 */
final class McpServiceProvider extends ServiceProvider
{
    private const int CALLS_PER_MINUTE = 120;

    public function register(): void
    {
        $this->app->bind(JobPermissionReaderContract::class, JobPermissionReader::class);
        $this->app->bind(TextFieldPagerContract::class, TextFieldPager::class);
        $this->app->bind(ContinuationCodecContract::class, McpReadContinuationCodec::class);
        $this->app->bind(McpCallContract::class, McpCall::class);
        $this->app->bind(NumberedPageReaderContract::class, NumberedPageReader::class);
        $this->app->bind(JournalToolNames::class, McpCatalogue::class);
    }

    public function boot(RateLimiter $limiter): void
    {
        $this->loadRoutesFrom(dirname(__DIR__).'/Routes/mcp.php');

        $this->commands([ContractSnapshotCommand::class]);

        $this->callAfterResolving(
            Schedule::class,
            fn (Schedule $schedule) => $schedule->command('model:prune', ['--model' => [RetainedPage::class]])->daily(),
        );

        // The calling agent lives in the container of the request in hand, which under a long-lived worker is not
        // the one this provider was booted with.
        $limiter->for('journal-mcp', self::callLimit(...));
    }

    private static function callLimit(Request $request): Limit
    {
        return Limit::perMinute(self::CALLS_PER_MINUTE)
            ->by(Container::getInstance()->make(AgentContext::class)->sessionId)
            ->response(fn (Request $request, array $headers) => new JsonResponse(
                [
                    'message' => 'Too many calls.',
                    'retry_after_seconds' => (int) Option::fromArraysValue($headers, 'Retry-After')->get(),
                ],
                JsonResponse::HTTP_TOO_MANY_REQUESTS,
                $headers,
            ));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Handover\OneTimeCode;
use App\Deprecated\Http\Handover\ScriptLine;
use Carbon\CarbonImmutable;
use Domain\Integrations\Commands\IssueGithubHandover\IssueGithubHandoverCommand;
use Domain\Integrations\Models\GithubHandover;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\JsonResponse;

/**
 * Makes the one line that hands the GitHub CLI's login to the journal: over its own no-store request, so the code it
 * holds reaches no page prop, history entry or log.
 *
 * @deprecated
 */
final readonly class IssueGithubHandoverController
{
    #[DispatchesCommand(IssueGithubHandoverCommand::class)]
    public function __invoke(CommandBus $commands, OneTimeCode $codes, UrlGenerator $urls): JsonResponse
    {
        $code = $codes->make();
        $digest = $codes->digestOf($code);
        $handoverId = $commands->run(new IssueGithubHandoverCommand($digest))->get();
        $scriptAddress = $urls->route('integrations.github-handover-script', ['code' => $code]);
        $expiresAt = CarbonImmutable::now()->addMinutes(GithubHandover::MINUTE_LIMIT)->toIso8601String();
        $codeLine = ScriptLine::for($scriptAddress);

        return new JsonResponse(
            ['handoverId' => $handoverId, 'codeLine' => $codeLine, 'expiresAt' => $expiresAt],
            headers: ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache'],
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use App\Deprecated\Projects\CurrentProject;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Resolvers\Sharing\SharePreviewResolver;
use App\Deprecated\Sharing\Contracts\ShareScopeCommand;
use App\Deprecated\Sharing\Models\SharePreview;
use App\Deprecated\Sharing\Support\Share\ShareRecordRegistry;
use App\Deprecated\Support\Data\RecordIdentity;
use Closure;
use PhpOption\None;
use PhpOption\Option;

/**
 * Runs a share command in the projects its root reaches, so the share's linked records are found however the actor
 * selected its project.
 *
 * @deprecated
 */
final readonly class PinShareReach implements CommandMiddleware
{
    public function __construct(

        private CurrentProject $projects,
        private ShareRecordRegistry $shareRecords,

    ) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        $root = $this->rootOf($call->original());

        if ($root->isEmpty()) {
            return $next($call);
        }

        $reach = $this->reachOf($root->get());

        return $this->projects->within($reach, static fn (): mixed => $next($call));
    }

    /**
     * The record the command shares: the one it names, or its preview's.
     *
     * @return Option<RecordIdentity>
     */
    private function rootOf(object $command): Option
    {
        if (! $this->isShareScopeCommand($command)) {
            return None::create();
        }

        $previewRoot = $command->sharePreviewId()->flatMap($this->storedPreviewRootOf(...));

        return $command->namedShareRoot()->orElse($previewRoot);
    }

    /**
     * @return Option<RecordIdentity>
     */
    private function storedPreviewRootOf(string $previewId): Option
    {
        return SharePreviewResolver::option($previewId)->resolve()->map($this->previewRootOf(...));
    }

    private function previewRootOf(SharePreview $preview): RecordIdentity
    {
        return $preview->root;
    }

    private function reachOf(RecordIdentity $root): ProjectSelection
    {
        $provider = $this->shareRecords->provider($root->type);

        return ProjectSelection::reachableFrom($provider->ownerOf($root));
    }

    /**
     * @phpstan-assert-if-true ShareScopeCommand $command
     */
    private function isShareScopeCommand(object $command): bool
    {
        return $command instanceof ShareScopeCommand;
    }
}

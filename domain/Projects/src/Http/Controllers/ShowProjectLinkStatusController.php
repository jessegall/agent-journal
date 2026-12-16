<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Where a reported folder stands, requested by the link script with its code: waiting for the owner,
 * or confirmed with the key and nothing else. A code that was cancelled or ran out is not found.
 */
final readonly class ShowProjectLinkStatusController
{
    /**
     * The status of the report, one name=value a line.
     */
    public function __invoke(string $code): Response
    {
        $project = Project::query()->reportedWithLinkCode($code)->option()->getOrThrow(new NotFoundHttpException());
        $body = implode("\n", self::linesOf($project->getLink()))."\n";

        return new Response($body, 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }

    /**
     * The lines of the link: waiting for the owner, or confirmed with its key.
     *
     * @param  ProjectLink  $link
     * @return list<string>
     */
    private static function linesOf(ProjectLink $link): array
    {
        if ($link->status->isNot(ProjectLinkStatus::Linked)) {
            return [
                'status=waiting',
            ];
        }

        return [
            'status=confirmed',
            'key='.$link->key()->get(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Response;
use PhpOption\Option;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Where a reported folder stands, asked by the link script with its code: waiting for the owner, or confirmed with the key and
 * the folder of the journal's copy. A code that was cancelled or ran out is not found.
 */
final readonly class ShowProjectLinkStatusController
{
    public function __construct(
        #[Config('journal.projects.host_folder')]
        private string|null $hostFolder = null,
    ) {}

    /**
     * The status of the report, one name=value a line.
     */
    public function __invoke(string $code): Response
    {
        $project = Project::query()->reportedWithLinkCode($code)->option()->getOrThrow(new NotFoundHttpException());
        $body = implode("\n", $this->linesOf($project->getLink(), $project->number))."\n";

        return new Response($body, 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }

    /**
     * The lines of the link: waiting for the owner, or confirmed.
     *
     * @return list<string>
     */
    private function linesOf(ProjectLink $link, int $number): array
    {
        if ($link->status !== ProjectLinkStatus::Linked) {
            return [
                'status=waiting',
            ];
        }

        return $this->confirmedLinesOf($link, $number);
    }

    /**
     * The lines of a confirmed link: the key, and the folder of the journal's copy when the installation names its projects
     * folder.
     *
     * @return list<string>
     */
    private function confirmedLinesOf(ProjectLink $link, int $number): array
    {
        $lines = [
            'status=confirmed',
            'key='.$link->key()->get(),
        ];

        foreach (Option::fromValue($this->hostFolder)->filter(self::isNamed(...)) as $root) {
            $lines[] = "copy={$root}/project-{$number}";
        }

        return $lines;
    }

    /**
     * Whether the setting names a folder.
     */
    private static function isNamed(string $folder): bool
    {
        return $folder !== '';
    }
}

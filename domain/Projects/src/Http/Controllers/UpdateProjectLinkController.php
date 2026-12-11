<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Actors\KeyedActor;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Http\Requests\LinkFolderRequest;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\ProjectsStore;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Response;
use PhpOption\Option;

/**
 * Links the project whose code the link script sends to the folder it reports, and answers the script with the key it
 * keeps and the folder it copies the project into, one value a line.
 */
final readonly class UpdateProjectLinkController
{
    private const int REFUSED = 403;

    public function __construct(
        #[Config('journal.projects.host_folder')]
        private string|null $hostFolder,
        private ProjectsStore $projects,
    ) {}

    /**
     * Links the project and answers the key and the copy's folder.
     */
    public function __invoke(LinkFolderRequest $request): Response
    {
        try {
            $code = $request->code();
            $project = $this->projects->findWaitingOnLinkCode($code)->getOrThrow(ProjectRefused::linkCodeRefused());
            $data = UpdateProjectLinkData::from(['code' => $code, ...$request->reported()]);
            $this->projects->updateLink(new KeyedActor($project->actor_id), $project->id, $data);
            $link = $this->projects->linkOf($project)->getOrThrow(ProjectRefused::linkCodeRefused());
        } catch (ProjectRefused $refused) {
            return new Response($refused->getMessage(), self::REFUSED, ['Content-Type' => 'text/plain']);
        }

        return new Response($this->answerFor($link, $project->number), 200, ['Content-Type' => 'text/plain']);
    }

    /**
     * The script's answer: the key, and the folder of the journal's copy when the installation names its projects
     * folder.
     */
    private function answerFor(ProjectLink $link, int $number): string
    {
        $lines = ['key='.$link->key()->get()];
        $folder = Option::fromValue($this->hostFolder)->filter(self::isNamed(...));

        foreach ($folder as $root) {
            $lines[] = "copy={$root}/project-{$number}";
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * Whether the setting names a folder.
     */
    private static function isNamed(string $folder): bool
    {
        return $folder !== '';
    }
}

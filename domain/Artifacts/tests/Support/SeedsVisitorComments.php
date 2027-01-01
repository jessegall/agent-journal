<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use Domain\Artifacts\Commands\SwitchVisitorComments\SwitchVisitorCommentsCommand;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Models\ArtifactVisitorComment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Comments of visitors, written the one way there is: by the viewer, through its function.
 */
trait SeedsVisitorComments
{
    use SharesByLink;

    /**
     * Shares the artifact with comments on, as the signed-in person does, under a running viewer.
     */
    private function openForComments(string $artifactId): void
    {
        $this->sharedLink($artifactId);
        $this->dispatch(new SwitchVisitorCommentsCommand($artifactId, true));
        $this->runViewerBuild('fixture');
    }

    /**
     * Sends a comment as the viewer does; whether it was taken.
     *
     * @param  string  $artifactId
     * @param  string  $name
     * @param  string  $words
     * @param  array<string, mixed>  $instead  what the viewer gives in place of the usual
     * @return bool
     */
    private function sendAsVisitor(
        string $artifactId,
        string $name = 'Noa',
        string $words = 'Nice',
        array $instead = [],
    ): bool {
        $values = array_replace($this->ticketOf($artifactId), ['name' => $name, 'words' => $words], $instead);
        $statement = 'SELECT artifact_viewer.add_comment(?, ?, ?, ?, ?, ?, ?, ?, ?, ?) AS added';

        return $this->asViewer($statement, array_values($values))[0]->added;
    }

    /**
     * What the viewer gives to add a comment on the link, in the order it gives it.
     *
     * @param  string  $artifactId
     * @return array<string, mixed>
     */
    private function ticketOf(string $artifactId): array
    {
        $link = $this->linkOf($artifactId);

        return [
            'link' => hash('sha256', 'first secret'),
            'origin' => self::ORIGIN,
            'door' => 'direct',
            'release' => $link->release_id->getOrElse(''),
            'generation' => $link->generation,
            'build' => 'fixture',
            'password' => null,
            'id' => Str::lower((string) Str::ulid()),
            'name' => 'Noa',
            'words' => 'Nice',
        ];
    }

    /**
     * A comment a visitor left on the artifact.
     */
    private function visitorComment(string $artifactId): ArtifactVisitorComment
    {
        $this->openForComments($artifactId);
        $this->assertTrue($this->sendAsVisitor($artifactId));

        return ArtifactVisitorComment::query()->forArtifact($artifactId)->firstOrFail();
    }

    /**
     * Writes the build of the viewer that runs on the lease of the journal.
     */
    #[WritesRecords('the build of a running viewer, which only a started viewer writes')]
    private function runViewerBuild(string $build): void
    {
        ArtifactLinkLease::query()->whereKey('journal')->update(['viewer_build' => $build]);
    }

    /**
     * Runs the statement as the viewer's database user.
     *
     * @param  string  $statement
     * @param  list<mixed>  $values
     * @return list<object>
     */
    private function asViewer(string $statement, array $values): array
    {
        return DB::transaction(static function () use ($statement, $values): array {
            DB::statement('SET LOCAL ROLE artifact_viewer');

            try {
                return DB::select($statement, $values);
            } finally {
                DB::statement('RESET ROLE');
            }
        });
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Dialogs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Projects\Contracts\CheckoutFileReader;
use App\Engine\Projects\Exceptions\CheckoutFileRefused;
use App\Engine\Sessions\MessageKeyFilter;
use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use Domain\Chat\Data\SearchFileData;
use Domain\Chat\Support\ChatMarkReader;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The file around a result from a search the viewer may see.
 */
#[DialogComponent('components/dialog/SearchFileDialog')]
final readonly class SearchFileDialog implements PageDialog
{
    public function __construct(
        private DialogRequest $request,
        private CurrentActor $current,
        private ChatMarkReader $marks,
        private ActorResolver $actors,
        private CheckoutFileReader $files,
        private AccountProviderRegistry $providers,
    ) {}

    #[Override]
    public function content(): SearchFileData
    {
        $mark = $this->marks->find($this->request->recordId(), $this->current->actor())
            ->getOrThrow(new NotFoundHttpException());
        $search = $mark->foundSearch()->getOrThrow(new NotFoundHttpException());
        $index = $this->request->integer('hit', -1);
        $hit = Option::fromArraysValue($search->hits, $index)->getOrThrow(new NotFoundHttpException());
        $source = $hit->file->flatMap($this->sourceOf($mark->actor_id, ?));
        $line = $hit->line->getOrElse(1);
        $first = max(1, $line - 8);

        foreach ($source as $text) {
            $lines = preg_split('/\R/', $text) ?: [];
            $excerpt = array_slice($lines, $first - 1, 24);

            if ($excerpt !== []) {
                return new SearchFileData($hit->title, $excerpt, $first, $hit->line);
            }
        }

        return new SearchFileData($hit->title, [...$hit->excerpt], $line, $hit->line);
    }

    /**
     * A file the agent's checkout can still show without opening private files.
     *
     * @return Option<string>
     */
    private function sourceOf(string $actorId, string $path): Option
    {
        $actor = $this->actors->actorOf($actorId);

        try {
            return $this->files->readImported($actor, $path, $this->providers->privateFiles())
                ->filter(MessageKeyFilter::allows(...));
        } catch (CheckoutFileRefused) {
            return new None();
        }
    }
}

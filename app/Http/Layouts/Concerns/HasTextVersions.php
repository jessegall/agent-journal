<?php

declare(strict_types=1);

namespace App\Http\Layouts\Concerns;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\EditorVersionData;
use App\Http\Support\TextVersionReader;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * A panel page of an editor that lists every version of its text, with the one that is read marked.
 */
trait HasTextVersions
{
    #[Hidden, FromContainer(TextVersionReader::class)]
    public TextVersionReader $versionReader;

    /**
     * Every version, the newest first, read again after each change of this text.
     *
     * @var LiveProp|list<EditorVersionData>
     */
    #[Computed]
    #[DataCollectionOf(EditorVersionData::class)]
    public LiveProp|array $versions {
        get => DataResolver::liveReadOfNamedEvents($this->readVersions(...), $this->versionEvents(...));
    }

    /**
     * The events that change this text, worked out when the versions are sent, as they need the text itself.
     *
     * @return list<string>
     */
    private function versionEvents(): array
    {
        $text = RecordReference::of($this->textRequest()->record());

        return DataResolver::broadcastNamesAt($this->reloadSignals(), [$text]);
    }

    /**
     * The versions as they are now.
     *
     * @return list<EditorVersionData>
     */
    private function readVersions(): array
    {
        $request = $this->textRequest();
        $shown = Option::when($request->namesRevision(), static fn (): int => $request->revision()->number);

        return $this->versionReader->versionsOf($request->record(), $this->routeName(), $this->routeValues(), $shown);
    }
}

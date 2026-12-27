<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\RequestLog\Resources\RequestLogEntryResource;
use App\Http\Data\LabelledTextData;
use App\Http\Data\RequestActorData;
use App\Http\Data\RequestLogEntryPanelData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\RequestActorSource;
use App\Http\Requests\SettingRequestLogRequest;
use Override;

/**
 * The served request the address names, with the labels of its details.
 *
 * @implements PageResolver<RequestLogEntryPanelData>
 */
final readonly class RequestLogEntryPanelDataResolver implements PageResolver
{
    public function __construct(
        private SettingRequestLogRequest $request,
        private ActorResolver $actors,
        private UserActorType $users,
        private Journal $journal,
    ) {}

    /**
     * The request and the labels of its method, path, status, duration and time.
     */
    #[Override]
    public function resolve(): RequestLogEntryPanelData
    {
        $record = $this->request->record();
        $entry = $record->asResource();
        $contents = $this->contentsOf($entry);
        $actor = $entry->actorId->flatMap($this->actors->findActor(...))->flatMap($this->actorOf(...));

        return RequestLogEntryPanelData::from([
            'entry' => $entry,
            'methodLabel' => __('core.pages.settings.request_log.method_label'),
            'pathLabel' => __('core.pages.settings.request_log.path_label'),
            'statusLabel' => __('core.pages.settings.request_log.status_label'),
            'durationLabel' => __('core.pages.settings.request_log.duration_label'),
            'timeLabel' => __('core.pages.settings.request_log.time_label'),
            'actorLabel' => __('core.pages.settings.request_log.actor_label'),
            'noActor' => __('core.pages.settings.request_log.no_actor'),
            'actor' => $actor,
            'contents' => $contents,
        ]);
    }

    /**
     * The actor's display details; none when no domain describes actors of its type.
     *
     * @param  Actor  $actor
     * @return Option<RequestActorData>
     */
    private function actorOf(Actor $actor): Option
    {
        if ($this->users->includes($actor)) {
            $data = RequestActorData::from([
                'name' => $actor->name(),
                'kind' => __('core.pages.settings.request_log.user'),
                'href' => route('users.index').'#user-'.$actor->actorId(),
            ]);

            return new Some($data);
        }

        foreach ($this->journal->extensions()->implementing(RequestActorSource::class)->make() as $source) {
            $data = $source->describe($actor);

            if ($data->isDefined()) {
                return $data;
            }
        }

        return new None();
    }

    /**
     * What was sent and answered, each under its heading; what is not there is left out.
     *
     * @param  RequestLogEntryResource  $entry
     * @return list<LabelledTextData>
     */
    private function contentsOf(RequestLogEntryResource $entry): array
    {
        $texts = [
            'payload' => $entry->requestBody,
            'response' => $entry->responseBody,
            'request_headers' => $entry->requestHeaders,
            'response_headers' => $entry->responseHeaders,
        ];

        $contents = [];

        foreach ($texts as $name => $text) {
            foreach ($text as $kept) {
                $contents[] = LabelledTextData::from([
                    'heading' => __("core.pages.settings.request_log.{$name}"),
                    'text' => $kept,
                ]);
            }
        }

        return $contents;
    }
}

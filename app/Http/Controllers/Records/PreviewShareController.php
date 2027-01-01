<?php

declare(strict_types=1);

namespace App\Http\Controllers\Records;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\Exceptions\SharedPageRefused;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Records\RecordReference;
use App\Engine\Records\SharedPage;
use App\Engine\Sharing\Commands\KeepSharedCopy\KeepSharedCopyCommand;
use App\Engine\Sharing\Contracts\PublicAddressSource;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Dto\ReviewedPage;
use App\Engine\Sharing\PublicLinks;
use App\Engine\Texts\UnseenCharacters;
use App\Engine\Updates\NetworkAddress;
use App\Http\Data\SharedPreviewData;
use App\Http\Requests\PreviewShareRequest;
use App\Http\Support\PublicShareRecordReader;
use App\Http\Support\SharedPageFile;
use App\Http\Support\SharedPageWriter;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Writes the page a reader of a public link would get and shows it to the person who is about to share it.
 */
final readonly class PreviewShareController
{
    public function __construct(
        private PublicShareRecordReader $records,
        private SharedPageWriter $writer,
        private Journal $journal,
        private PublicLinks $links,
        private Factory $disks,
        private CommandBus $commands,
        private Repository $config,
        private NetworkAddress $network,
        private ActorNameReader $names,
    ) {}

    /**
     * Answers the file itself, or why there is none; not found for a record that is hidden, a draft or one this person
     * may not share.
     */
    public function __invoke(PreviewShareRequest $request): JsonResponse
    {
        $record = $request->reference();

        foreach ($this->records->find($record) as $shared) {
            foreach ($shared->sharedPage() as $page) {
                try {
                    return new JsonResponse($this->previewOf($record, $page)->toArray());
                } catch (SharedPageRefused $refusal) {
                    return $this->refused($refusal);
                }
            }
        }

        throw new NotFoundHttpException();
    }

    /**
     * The refusal with its reason, as the screen reads it.
     */
    private function refused(SharedPageRefused $refusal): JsonResponse
    {
        return new JsonResponse(['errors' => ['form' => $refusal->getMessage()]], Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * The page written, kept for review and described.
     */
    private function previewOf(RecordReference $record, SharedPage $page): SharedPreviewData
    {
        $address = $this->address();
        $file = $this->writer->write($page, $this->hostsWith($address), $this->namesIn($page));
        $id = Str::lower((string) Str::ulid());
        $digest = hash('sha256', $file->html);
        $manifest = hash('sha256', "{$id}:{$digest}");

        $this->disks->disk(SharedCopy::DISK)->put("{$id}/1", $file->html);

        $bytes = strlen($file->html);
        $fingerprint = $page->fingerprint();
        $reviewed = new ReviewedPage($id, $record, $fingerprint, $address, $manifest, $digest, $bytes, $file->title);

        foreach ($this->commands->dispatch(new KeepSharedCopyCommand($reviewed)) as $replaced) {
            $this->disks->disk(SharedCopy::DISK)->deleteDirectory($replaced);
        }

        return new SharedPreviewData(
            $id,
            $manifest,
            $file->html,
            $file->words,
            $this->omissionsOf($file),
            $address->origin,
        );
    }

    /**
     * The address a link would be made with; refused while links are off or there is none.
     */
    private function address(): LinkAddress
    {
        if (! $this->links->areOn()) {
            throw SharedPageRefused::off();
        }

        foreach ($this->links->address() as $address) {
            return $address;
        }

        throw SharedPageRefused::noAddress();
    }

    /**
     * The hosts the journal is opened at.
     *
     * @param  LinkAddress  $address
     * @return list<string>
     */
    private function hostsWith(LinkAddress $address): array
    {
        $own = (string) parse_url((string) $this->config->get('app.url'), PHP_URL_HOST);

        $public = (string) parse_url($address->origin, PHP_URL_HOST);

        $home = $this->network->opened()
            ->map(static fn (string $opened): string => (string) parse_url($opened, PHP_URL_HOST));

        return array_values(array_unique(array_filter([$own, $public, ...$home, ...$this->hostsOfSources()])));
    }

    /**
     * The hosts of every address the journal can be reached at.
     *
     * @return list<string>
     */
    private function hostsOfSources(): array
    {
        $hosts = [];

        foreach ($this->journal->extensions()->implementing(PublicAddressSource::class)->make() as $source) {
            array_push($hosts, ...$source->hosts());
        }

        return $hosts;
    }

    /**
     * The names of users and agents the page mentions, also where marks stand inside one.
     *
     * @param  SharedPage  $page
     * @return list<string>
     */
    private function namesIn(SharedPage $page): array
    {
        $written = implode("\n", [$page->title, ...$page->summary, ...$page->body]);
        $unmarked = implode((array) preg_split('/[*_~`]+/', $written));
        $unseen = implode((array) preg_split(UnseenCharacters::IN_PROSE, $unmarked));
        $spaced = (string) preg_replace('/[\s\p{Z}]+/u', ' ', $unseen);

        return $this->names->mentionedIn("{$written}\n{$spaced}");
    }

    /**
     * A line for the hidden characters, the images, the attached files, the links into the journal and the
     * blocks of raw HTML left out.
     *
     * @param  SharedPageFile  $file
     * @return list<string>
     */
    private function omissionsOf(SharedPageFile $file): array
    {
        $counts = [
            'hidden' => $file->hidden,
            'images' => $file->images,
            'attachments' => $file->attachments,
            'records' => $file->journalLinks,
            'html' => $file->htmlBlocks,
        ];

        $lines = [];

        foreach (array_filter($counts) as $name => $count) {
            $lines[] = trans_choice("core.share.preview.{$name}", $count, ['count' => $count]);
        }

        return $lines;
    }
}

<?php

// Makes, changes and ends the public link of a small artifact and document inside the trial's app container, for
// try-link.sh.
// The screens are written by the journal's own programs, run in this process instead of in containers of their own.

declare(strict_types=1);

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Records\Models\SharedLink;
use App\Engine\Records\RecordReference;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Sharing\Commands\EndSharedLink\EndSharedLinkCommand;
use App\Engine\Sharing\Commands\IssueSharedLink\IssueSharedLinkCommand;
use App\Engine\Sharing\Commands\KeepSharedCopy\KeepSharedCopyCommand;
use App\Engine\Sharing\Commands\RenewSharedLinkLease\RenewSharedLinkLeaseCommand;
use App\Engine\Sharing\Commands\UpdateSharedLink\UpdateSharedLinkCommand;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Dto\ReviewedPage;
use App\Engine\Sharing\Dto\SharedLinkIssue;
use App\Engine\Sharing\Dto\SharedLinkUpdate;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Engine\Sharing\Enums\ShareLifetime;
use App\Engine\Sharing\Models\SharedLinkLease;
use App\Engine\Sharing\PublicLinks;
use App\Http\Support\SharedPageWriter;
use App\Models\User;
use Domain\Artifacts\Commands\CreateArtifact\CreateArtifactCommand;
use Domain\Artifacts\Commands\EndArtifactLink\EndArtifactLinkCommand;
use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Commands\PrepareArtifactRelease\PrepareArtifactReleaseCommand;
use Domain\Artifacts\Commands\RenewArtifactLinkLease\RenewArtifactLinkLeaseCommand;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Data\PublishArtifactData;
use Domain\Artifacts\Data\SentFileData;
use Domain\Artifacts\Dto\LinkIssue;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Enums\LinkLifetime;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Release\ReleaseRun;
use Domain\Artifacts\Still\ScreenRun;
use Domain\Artifacts\Still\ScreenShell;
use Domain\Artifacts\Support\ArtifactPublisher;
use Domain\Artifacts\Support\ReleaseRules;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Models\Document;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Models\JournalTunnel;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

require '/app/vendor/autoload.php';

$app = require '/app/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$work = '/tmp/artifact-work';
config(['filesystems.disks.artifact-work.root' => $work]);
File::ensureDirectoryExists($work);

$app->instance(ShortLivedContainerRunner::class, new class($work) implements ShortLivedContainerRunner
{
    public function __construct(private string $work) {}

    public function run(ShortLivedContainer $container): ContainerResult
    {
        $folder = File::directories($this->work)[0];
        $environment = $container->start->environment;
        $shell = new ScreenShell(File::get('/app/domain/Artifacts/resources/still/shell.html'));
        $contentOf = static fn (string $file): string => (string) file_get_contents("{$folder}/in/{$file}");

        foreach (range(1, (int) $environment->valueOf('SCREENS')->get()) as $number) {
            $isRelease = $environment->valueOf('PROGRAM')->getOrElse('') === 'release';
            $writer = $isRelease ? new ReleaseRun($shell) : new ScreenRun($shell);
            $page = $writer->run($contentOf, $number);

            foreach ($page->files as $at => $file) {
                file_put_contents("{$folder}/out/{$number}".['.html', '.words'][$at], $file);
            }

            file_put_contents("{$folder}/out/{$number}.json", $page->report);
        }

        return new ContainerResult(new Some(0), '');
    }

    public function probeImage($start, int $seconds, Closure $receive): Option
    {
        return new None();
    }
});

// The trial has no credentials container: a sealed key is only written another way, which outlives this process.
$app->instance(SecretStorage::class, new class implements SecretStorage
{
    public function seal(#[SensitiveParameter] string $secret, string $owner): string
    {
        return 'trial.'.base64_encode($secret);
    }

    public function open(string $reference, string $owner): string
    {
        return (string) base64_decode(substr($reference, 6), true);
    }

    public function erase(string $reference): void {}
});

$bus = $app->make(CommandBus::class);
$actors = $app->make(CurrentActor::class);

/**
 * Gives the journal the tunnel the web server's door stands for, as running, and leases it to the shared pages.
 */
$openDocuments = static function () use ($bus): LinkAddress {
    config(['app.url' => 'http://localhost']);

    $tunnel = JournalTunnel::query()->forProvider('trial')->option()->getOrElse(new JournalTunnel());

    $tunnel->forceFill([
        'provider' => 'trial',
        'name' => 'journal-trial',
        'code_expires_at' => now(),
        'is_chosen' => true,
        'is_turned_on' => true,
        'is_service_on' => true,
        'state' => TunnelStatus::Open,
        'printed_address' => new Some('https://journal.example'),
        'address' => new Some('https://journal.example'),
        'signed_in_at' => new Some(now()->toDateTimeString()),
        'seen_at' => new Some(now()->addDay()->toDateTimeString()),
    ])->saveQuietly();

    $address = new LinkAddress('https://journal.example', LinkDoor::Tunnel);
    $bus->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, true));
    $bus->dispatch(new RenewSharedLinkLeaseCommand($address, 3600, SharedLinkLease::currentRevision(), 'trial'));

    return $address;
};

/**
 * Writes the page of the document and keeps it for review, as Preview does.
 */
$reviewOf = static function (Document $document, LinkAddress $address) use ($app, $bus): ReviewedPage {
    $page = $document->sharedPage()->get();
    $file = $app->make(SharedPageWriter::class)->write($page, ['journal.example'], []);
    $id = Str::lower((string) Str::ulid());
    $digest = hash('sha256', $file->html);

    Storage::disk(SharedCopy::DISK)->put("{$id}/1", $file->html);

    $reviewed = new ReviewedPage(
        $id,
        new RecordReference('document', $document->id),
        $page->fingerprint(),
        $address,
        hash('sha256', "{$id}:{$digest}"),
        $digest,
        strlen($file->html),
        $file->title,
    );
    $bus->dispatch(new KeepSharedCopyCommand($reviewed));

    return $reviewed;
};

/**
 * Makes, updates or ends the link of the trial's one document.
 */
$documentStep = static function (array $argv) use ($bus, $openDocuments, $reviewOf): void {
    $step = $argv[1];
    $address = $openDocuments();

    if ($step === 'document-issue') {
        [, , $secret, $password] = $argv;
        $made = $bus->dispatch(new CreateDocumentCommand(
            CreateDocumentData::new(title: 'Orders', abstract: 'A trial.', body: 'First version.'),
        ));
        $reviewed = $reviewOf(Document::query()->findOrFail($made->id), $address);

        $bus->dispatch(new IssueSharedLinkCommand($reviewed->record, new SharedLinkIssue(
            $reviewed->id,
            $reviewed->manifest,
            hash('sha256', $secret),
            $secret,
            ShareLifetime::Week,
            0,
            (string) Str::uuid(),
            new Some(hash('sha256', hash_pbkdf2('sha256', $password, $secret, 600_000, 64))),
        )));

        return;
    }

    $link = SharedLink::query()->where('record_type', 'document')->firstOrFail();

    if ($step === 'document-end') {
        $record = new RecordReference('document', $link->record_id);
        $bus->dispatch(new EndSharedLinkCommand($record, $link->generation));

        return;
    }

    $bus->dispatch(new UpdateDocumentCommand($link->record_id, UpdateDocumentData::new(body: 'Second version.')));
    $reviewed = $reviewOf(Document::query()->findOrFail($link->record_id), $address);

    $bus->dispatch(new UpdateSharedLinkCommand($reviewed->record, new SharedLinkUpdate(
        $reviewed->id,
        $reviewed->manifest,
        $link->generation,
        (string) Str::uuid(),
    )));
};

/**
 * The person who shares, made the first time.
 */
$person = User::query()->first() ?? tap(new User(), static function (User $user): void {
    $user->name = 'Trial';
    $user->email = 'trial@example.com';
    $user->password = Str::random(32);
    $user->is_owner = true;

    $user->save();
});

// Only a person who is signed in makes a link.
Auth::login($person);

$actors->actingAs($person->actorId(), static function () use ($argv, $app, $bus, $documentStep): void {
    [, $step] = $argv;

    if (str_starts_with($step, 'document-')) {
        $documentStep($argv);

        return;
    }

    $bus->dispatch(new RenewArtifactLinkLeaseCommand(
        new LinkAddress('https://journal.example', LinkDoor::Tunnel),
        $app->make(ReleaseRules::class)->number(),
        3600,
        ArtifactLinkLease::currentRevision(),
        'trial',
        ReleaseRules::OLDEST_SAFE_COPY,
    ));

    if ($step === 'revoke') {
        $link = ArtifactLink::query()->firstOrFail();

        $bus->dispatch(new EndArtifactLinkCommand($link->artifact_id, $link->generation));

        return;
    }

    [, , $secret] = $argv;
    $artifact = Artifact::query()->first();

    if ($artifact === null) {
        $made = $bus->dispatch(new CreateArtifactCommand(
            CreateArtifactData::new(type: ArtifactType::Design, title: 'Trial screens'),
        ));

        $files = [
            SentFileData::new(path: 'artifact.json', text: json_encode(['rows' => [['screens' => [
                [
                    'name' => 'home',
                    'title' => 'Home',
                ],
                [
                    'name' => 'stock',
                    'title' => 'Stock',
                ],
            ]]]], JSON_THROW_ON_ERROR)),
            SentFileData::new(path: 'screens/home.html', text: '<h1>Orders</h1>'),
            SentFileData::new(path: 'screens/stock.html', text: '<h1>Stock</h1>'),
        ];

        $app->make(ArtifactPublisher::class)->publish(
            Artifact::query()->findOrFail($made->id),
            PublishArtifactData::new(0, $files, 'First version.', []),
        );

        $artifact = Artifact::query()->findOrFail($made->id);
    }

    $prepared = $bus->dispatch(new PrepareArtifactReleaseCommand($artifact->id, $artifact->version, new None()));
    $release = ArtifactRelease::query()->findOrFail($prepared->id);
    $password = $argv[3] ?? null;

    $digest = $password === null
        ? new None()
        : new Some(hash('sha256', hash_pbkdf2('sha256', $password, $secret, 600_000, 64)));

    $bus->dispatch(new IssueArtifactLinkCommand($artifact->id, new LinkIssue(
        $release->id,
        $release->manifest_hash->get(),
        hash('sha256', $secret),
        LinkLifetime::Week,
        ArtifactLink::findById($artifact->id)->map(static fn (ArtifactLink $link): int => $link->generation)->getOrElse(0),
        (string) Str::uuid(),
        $digest,
    )));
});

exec('chmod -R a+rX '.escapeshellarg((string) config('filesystems.disks.artifact-releases.root')));
exec('chmod -R a+rX '.escapeshellarg((string) config('filesystems.disks.shared-copies.root')));

<?php

// Makes, replaces and ends the public link of a small artifact inside the trial's app container, for try-link.sh.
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
use App\Models\User;
use Domain\Artifacts\Commands\CreateArtifact\CreateArtifactCommand;
use Domain\Artifacts\Commands\EndArtifactLink\EndArtifactLinkCommand;
use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Commands\PrepareArtifactRelease\PrepareArtifactReleaseCommand;
use Domain\Artifacts\Commands\RenewArtifactLinkLease\RenewArtifactLinkLeaseCommand;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Data\PublishArtifactData;
use Domain\Artifacts\Data\SentFileData;
use Domain\Artifacts\Dto\LinkAddress;
use Domain\Artifacts\Dto\LinkIssue;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Enums\LinkDoor;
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
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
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

$bus = $app->make(CommandBus::class);
$actors = $app->make(CurrentActor::class);

/** The person who shares, made the first time. */
$person = User::query()->first() ?? tap(new User(), static function (User $user): void {
    $user->name = 'Trial';
    $user->email = 'trial@example.com';
    $user->password = Str::random(32);
    $user->is_owner = true;
    $user->save();
});

// Only a person who is signed in makes a link.
Auth::login($person);

$actors->actingAs($person->actorId(), static function () use ($argv, $app, $bus): void {
    [, $step] = $argv;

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
                ['name' => 'home', 'title' => 'Home'],
                ['name' => 'stock', 'title' => 'Stock'],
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

<?php

// Makes the owner and one playable design for each trial inside the trial's app container, for try-play.sh. The screens
// are written by the journal's own programs, run in this process instead of in containers of their own.
// php seed.php <journal origin> <door origin> <folder with designs.json> prints the id of each design by its name.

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
use Domain\Artifacts\Commands\AskToPlay\AskToPlayCommand;
use Domain\Artifacts\Commands\CreateArtifact\CreateArtifactCommand;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Data\PublishArtifactData;
use Domain\Artifacts\Data\SentFileData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Still\PlayRun;
use Domain\Artifacts\Still\PlayShell;
use Domain\Artifacts\Still\ScreenRun;
use Domain\Artifacts\Still\ScreenShell;
use Domain\Artifacts\Support\ArtifactPublisher;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

require '/app/vendor/autoload.php';

$app = require '/app/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $journal, $door, $folder] = $argv;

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
        $still = new ScreenShell(File::get('/app/domain/Artifacts/resources/still/shell.html'));
        $contentOf = static fn (string $file): string => (string) file_get_contents("{$folder}/in/{$file}");

        if ($environment->valueOf('PROGRAM')->getOrElse('') === 'play') {
            $shell = new PlayShell(
                File::get('/app/domain/Artifacts/resources/still/play.html'),
                File::get('/app/domain/Artifacts/resources/still/play.js'),
            );

            $this->keep($folder, 1, new PlayRun($still, $shell)->run($contentOf));

            return new ContainerResult(new Some(0), '');
        }

        foreach (range(1, (int) $environment->valueOf('SCREENS')->get()) as $number) {
            $this->keep($folder, $number, new ScreenRun($still)->run($contentOf, $number));
        }

        return new ContainerResult(new Some(0), '');
    }

    public function probeImage($start, int $seconds, Closure $receive): Option
    {
        return new None();
    }

    private function keep(string $folder, int $number, object $page): void
    {
        foreach ($page->files as $at => $file) {
            file_put_contents("{$folder}/out/{$number}".['.html', '.words'][$at], $file);
        }

        file_put_contents("{$folder}/out/{$number}.json", $page->report);
    }
});

$bus = $app->make(CommandBus::class);
$actors = $app->make(CurrentActor::class);

$person = tap(new User(), static function (User $user): void {
    $user->name = 'Trial';
    $user->email = 'trial@example.com';
    $user->password = 'trial-of-play-password';
    $user->is_owner = true;

    $user->save();
});

Auth::login($person);

$actors->actingAs($person->actorId(), static function () use ($app, $bus, $journal, $door, $folder): void {
    $designs = json_decode((string) file_get_contents("{$folder}/designs.json"), true, flags: JSON_THROW_ON_ERROR);
    $ids = [];

    foreach ($designs as $name => $screen) {
        $made = $bus->dispatch(new CreateArtifactCommand(
            CreateArtifactData::new(type: ArtifactType::Design, title: "Trial {$name}"),
        ));

        $index = json_encode(['rows' => [['screens' => [['name' => 'home', 'title' => 'Home']]]]], JSON_THROW_ON_ERROR);

        $app->make(ArtifactPublisher::class)->publish(
            Artifact::query()->findOrFail($made->id),
            PublishArtifactData::new(0, [
                SentFileData::new(path: 'artifact.json', text: $index),
                SentFileData::new(path: 'screens/home.html', text: $screen),
            ], 'First version.', []),
        );

        $version = Artifact::query()->findOrFail($made->id)->version;

        // The first press has the playing file written, which the queue of this process does at once.
        $bus->dispatch(new AskToPlayCommand($made->id, $version, $journal, $door));

        $ids[$name] = $made->id;
    }

    echo json_encode($ids, JSON_THROW_ON_ERROR), PHP_EOL;
});

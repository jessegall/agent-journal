<?php

// One step of try-scratch.sh, run inside the trial's app container: the journal's own program for a project folder's
// Docker, against the machine's Docker.
// php try-scratch-step.php start <root> <storage> <generation> <writer container> [<scratch volume>]
// php try-scratch-step.php reached|stop-scratch|remove <root> <storage> <generation> [<actor>]

declare(strict_types=1);

use App\Engine\Docker\Dto\Mount;
use App\Engine\Projects\WorkingFolderReader;
use Domain\Projects\Support\ProjectDockerDaemonLauncher;
use Domain\Projects\Support\ProjectDockerFolder;
use Illuminate\Contracts\Console\Kernel;

require '/app/vendor/autoload.php';

$app = require '/app/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $step, $root, $storage, $generation] = $argv;

$folder = new ProjectDockerFolder($root, $storage, $generation);
$launcher = $app->make(ProjectDockerDaemonLauncher::class);
$scratch = WorkingFolderReader::SCRATCH_FOLDER;

if ($step === 'start') {
    if (! is_dir($folder->socket())) {
        mkdir($folder->socket(), 0777, true);
    }

    chmod($folder->socket(), 0777);

    $mounts = isset($argv[6]) ? [Mount::writable($argv[6], $scratch)] : [];

    $launcher->start($folder, $argv[5], $mounts);
}

if ($step === 'reached') {
    echo $launcher->isReachedBesides($folder, $argv[5]) ? 'yes' : 'no';
}

if ($step === 'stop-scratch') {
    $launcher->stopWhenMounting($folder, $scratch);
}

if ($step === 'remove') {
    $launcher->removeData($folder);
}

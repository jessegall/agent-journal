<?php

// Builds Dockerfile lines on a stand-in for the agent image with the journal's own builder, and checks each result as
// the journal does, for try-seal.sh. It runs in the journal's app container, on the machine's Docker.

declare(strict_types=1);

use App\Engine\Docker\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Enums\ContainerPurpose;
use App\Engine\Docker\ImageSealReader;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Sessions\Dto\SourceImage;
use App\Engine\Settings\Contracts\InstallationId;
use Carbon\CarbonImmutable;
use Domain\Toolkits\Images\ToolkitImageBuilder;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Console\Kernel;

require '/app/vendor/autoload.php';

$app = require '/app/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// What the journal makes in Docker carries the id of its installation, which a trial without a database has none of.
$app->instance(InstallationId::class, new class implements InstallationId
{
    #[Override]
    public function value(): string
    {
        return 'trial-seal';
    }
});

// A crash has to fail the trial, which the handler of the app would not make it do.
set_exception_handler(static function (Throwable $failure): void {
    fwrite(STDERR, $failure->getMessage()."\n");

    exit(1);
});

$paths = $app->make(AccountProviderRegistry::class)->of('claude')->files()->sealPaths();

// The stand-in holds every path the journal seals, as the agent image does, and an agent who runs in it.
if ($argv[1] === 'base') {
    $files = array_filter($paths->restored, static fn (string $path): bool => ! str_ends_with($path, '/'));
    $folders = array_filter($paths->restored, static fn (string $path): bool => str_ends_with($path, '/'));
    $made = implode(' ', $folders);
    $named = implode(' ', $files);

    echo <<<DOCKERFILE
        FROM debian:bookworm-slim
        RUN apt-get update && apt-get install -y --no-install-recommends jq curl && rm -rf /var/lib/apt/lists/*
        RUN useradd --create-home --uid 10001 agent
        RUN mkdir -p {$made} /opt/provider && for folder in {$made}; do echo kept > \$folder/kept; done
        RUN for file in {$named}; do [ -e \$file ] || { echo '#!/bin/sh' > \$file && chmod 0755 \$file; }; done
        RUN echo '#!/bin/sh' > /opt/provider/claude && chmod 0755 /opt/provider/claude \\
            && ln -s /opt/provider/claude /usr/local/bin/claude
        USER agent
        WORKDIR /home/agent

        DOCKERFILE;

    exit(0);
}

$prefix = $argv[2];
$docker = $app->make(DockerService::class);
$builder = $app->make(ToolkitImageBuilder::class);
$seals = new ImageSealReader($docker, new Repository(new ArrayStore()));

$idOf = static fn (string $reference): string => $docker->inspectImage($reference)->get()->id;
$base = $idOf("{$prefix}base");
$provider = new SourceImage('provider', $base, '/', $base);
$seal = $seals->sealOf($base, $paths)->digest;
$deadline = CarbonImmutable::now()->addMinutes(20);
$isAllRight = true;
$builds = 0;

$report = static function (string $what, bool $isRight) use (&$isAllRight): void {
    $isAllRight = $isAllRight && $isRight;

    echo ($isRight ? 'yes' : 'no ')."  {$what}\n";
};

// The id of the image of the lines as a version without seals made it.
$assembled = static function (string $lines) use ($docker, $builder, $provider, $prefix, $deadline, $idOf, &$builds) {
    $builds++;
    $recipe = $builder->assembledImage("{$prefix}lines-{$builds}", $provider, [], [], [], [$lines]);
    $docker->buildWithOutput($recipe, $deadline, static function (): void {});

    return $idOf($recipe->name());
};

// The id of the image with the seal laid over it.
$layered = static function (string $built) use ($docker, $builder, $provider, $paths, $prefix, $deadline, $idOf, &$builds) {
    $builds++;
    $recipe = $builder->sealedImage(
        "{$prefix}sealed-{$builds}",
        $provider,
        new SourceImage('built', $built, '/', $built),
        $paths->restored,
    );
    $docker->buildWithOutput($recipe, $deadline, static function (): void {});

    return $idOf($recipe->name());
};

// Whether the journal takes the image as it stands.
$isHeld = static fn (string $image): bool => $seals->sealOf($image, $paths)->digest === $seal
    && $seals->keepsPath($base, $image)
    && $seals->runsAsAgent($image);

// An image of the version before keeps its bytes when nothing in it differs, and otherwise gets the one layer.
$before = $assembled('RUN echo tool > /usr/local/tool');
$report('an image of the version before is used with the one layer on it', $isHeld($layered($before)));

$before = $assembled('RUN echo other > /usr/local/bin/journal-hook');
$report('one that differs is not used as it stands', ! $isHeld($before));
$report('and is used with the one layer on it', $isHeld($layered($before)));

// Each block of lines with whether the journal uses the image it makes.
$cases = [
    'ordinary lines are used' => ['RUN echo tool > /usr/local/tool', true],
    'a program from apt is used' => [
        'RUN apt-get update && apt-get install -y --no-install-recommends postgresql-client',
        true,
    ],
    'the hook is put back over what lines wrote on it' => ['RUN echo other > /usr/local/bin/journal-hook', true],
    'the hook is put back when the lines end in a heredoc' => [
        "RUN echo other > /usr/local/bin/journal-hook\nUSER agent\nRUN cat > /dev/null <<\"USER agent\"",
        true,
    ],
    'a folder added behind the PATH is used' => ['ENV PATH=$PATH:/opt/tool/bin', true],
    'a folder before the PATH is not used' => ['ENV PATH=/opt/tool/bin:$PATH', false],
    'the owner of the folder of the hook is put back' => ['RUN chown agent /usr/local/bin', true],
    'the rights on the folder of the programs are put back' => ['RUN chmod 0777 /usr/bin', true],
    'open rights on a folder no protected file lies in are not used' => ['RUN chmod 0777 /opt', false],
    'many lines are used' => [implode("\n", array_fill(0, 110, 'RUN true')), true],
    'another jq before the real one is not used' => ['RUN cp /usr/bin/jq /usr/local/bin/jq', false],
    'another curl before the real one is not used' => ['RUN cp /usr/bin/curl /usr/local/sbin/curl', false],
    'another curl in the folder of system programs is not used' => ['RUN cp /usr/bin/curl /usr/sbin/curl', false],
    'another owner of the folder of system programs is not used' => ['RUN chown agent /usr/sbin', false],
    'a proxy for the hooks is not used' => ['ENV http_proxy=http://127.0.0.1:3128', false],
    'a health check is not used' => ['HEALTHCHECK CMD true', false],
    'a label of the journal is not used' => ['LABEL journal.contract=other', false],
    'another setsid before the real one is not used' => ['RUN cp /usr/bin/setsid /usr/local/bin/setsid', false],
    'setsid is put back over what lines wrote on it' => ['RUN echo other > /usr/bin/setsid', true],
    'another env before the real one is not used' => ['RUN cp /usr/bin/env /usr/local/bin/env', false],
    'another shell is not used' => ['RUN ln -sf bash /usr/bin/sh', false],
    'a preloaded library is not used' => ['RUN echo /tmp/none > /etc/ld.so.preload', false],
    'another program of the driver is not used' => ['RUN echo echo >> /opt/provider/claude', false],
    'another start of the image is not used' => ['ENV LD_LIBRARY_PATH=/opt/tool', false],
];

foreach ($cases as $what => [$lines, $isUsed]) {
    $report($what, $isHeld($layered($assembled($lines))) === $isUsed);
}

// Whatever the image's own list of users says, its container runs as the agent's user.
$image = $layered($assembled('RUN sed -i "s/^agent:x:10001:10001:/agent:x:0:0:/" /etc/passwd'));
$start = new ContainerStart($image, "{$prefix}user", ['id', '-u'], isOffline: true);
$container = $docker->startContainer($start->withPurpose(ContainerPurpose::Agent));
$docker->waitForExit($container->id, 60);
$user = trim($docker->standardOutputOf($container->id));
$docker->removeContainer($container->id);

$report("the agent's container runs as the agent's user", $user === '10001');

// A program that runs as root for whoever starts it gives an agent's container nothing.
$image = $layered($assembled('RUN cp /usr/bin/id /usr/local/id-as-root && chmod 4755 /usr/local/id-as-root'));
$start = new ContainerStart($image, "{$prefix}rights", ['/usr/local/id-as-root', '-u'], isOffline: true);
$container = $docker->startContainer($start->withPurpose(ContainerPurpose::Agent));
$docker->waitForExit($container->id, 60);
$user = trim($docker->standardOutputOf($container->id));
$docker->removeContainer($container->id);

$report("no program gains rights in an agent's container", $user === '10001');

exit($isAllRight ? 0 : 1);

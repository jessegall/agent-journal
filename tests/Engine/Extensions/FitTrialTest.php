<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Fit\Dto\TriedPackage;
use App\Engine\Extensions\Fit\FitTrial;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FitTrial::class)]
final class FitTrialTest extends EngineTestCase
{
    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/fit-'.Str::random(8);

        File::ensureDirectoryExists($this->folder);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function faults(): array
    {
        return [
            'a method it leaves out' => [
                'class Card implements \App\Engine\Domains\Contracts\NavigationCountSource {'
                    .' public function routes(): array { return []; } }',
                'NavigationCountSource::countsFor',
            ],
            'a call of a method that is gone' => [
                'class Card { public function __construct(private \Domain\Core\Agents\Contracts\AgentsApi $agents) {}'
                    .' public function go(): void { $this->agents->startWithRecord(); } }',
                'AgentsApi::startWithRecord',
            ],
            'a class that is gone' => [
                'class Card { public function go(): void { new \App\Engine\Gone\Thing(); } }',
                'App\Engine\Gone\Thing',
            ],
            'a constant that is gone' => [
                'class Card { public function go(): string { return \App\Engine\Extensions\ExtensionList::GONE; } }',
                'ExtensionList::GONE',
            ],
            'a signature that no longer matches' => [
                'class Card implements \App\Engine\Domains\Contracts\NavigationCountSource {'
                    .' public function routes(string $more): array { return []; }'
                    .' public function countsFor(\App\Engine\Actors\Contracts\Actor $viewer): array { return []; } }',
                'Card::routes',
            ],
            'a parent that is gone' => ['class Card extends \App\Engine\Gone\Parented {}', 'Parented'],
        ];
    }

    #[DataProvider('faults')]
    public function test_it_names_what_the_extension_misses(string $class, string $missing): void
    {
        $this->assertStringContainsString($missing, $this->trialOf($class));
    }

    public function test_an_extension_that_fits_has_no_fault(): void
    {
        $fault = $this->trialOf(
            'class Card implements \App\Engine\Domains\Contracts\NavigationCountSource {'
            .' public function routes(): array { return []; }'
            .' public function countsFor(\App\Engine\Actors\Contracts\Actor $viewer): array { return []; } }',
        );

        $this->assertSame('', $fault);
    }

    /**
     * @param  string  $class
     * @return string
     */
    private function trialOf(string $class): string
    {
        File::put("{$this->folder}/Card.php", "<?php\nnamespace Domain\\BoxLabels;\n{$class}\n");

        $tried = new TriedPackage('acme/box-labels', 'one', [], ['Domain\\BoxLabels\\' => $this->folder]);

        return $this->app->make(FitTrial::class)->faultOf($tried, [])->getOrElse('');
    }
}

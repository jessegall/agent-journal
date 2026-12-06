<?php

declare(strict_types=1);

namespace Tests\Unit\Processes;

use App\Bus\Contracts\PipelineRunner as PipelineRunnerContract;
use App\Bus\Pipelines\Support\PipelineRunner;
use App\Processes\Dtos\ProgramIdentity;
use App\Processes\Enums\ShellDialect;
use App\Shell\Data\ProgramSpelling;
use App\Shell\Dtos\UnresolvedFact;
use App\Shell\Enums\UnresolvedType;
use App\Shell\ProgramNameResolver;
use App\Support\Reflection\CatalogueReflectorFactory;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Syntax\TreeParser;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\Container as ContainerContract;
use Tests\TestCase;

/**
 * Program names drop their path prefix and map only declared spellings.
 */
final class ProgramIdentityTest extends TestCase
{
    private const string SPACED_PROGRAM = 'my tool';

    public function test_a_path_and_a_bare_name_share_the_family_and_keep_their_token(): void
    {
        $byPath = $this->program('/opt/tools/acme verify');
        $byName = $this->program('acme verify');

        $this->assertSame(['acme', 'acme'], [$byPath->family, $byName->family]);
        $this->assertSame(['/opt/tools/acme', 'acme'], [$byPath->original, $byName->original]);
        $spaced = $this->program('"/Users/x/a dir/'.self::SPACED_PROGRAM.'" --flag');

        $this->assertSame(self::SPACED_PROGRAM, $spaced->family);
    }

    public function test_operands_and_options_do_not_change_the_program(): void
    {
        $this->assertSame($this->program('git branch')->family, $this->program('git branch -D old')->family);
    }

    public function test_only_a_declared_spelling_maps_to_its_family_and_a_near_miss_is_a_hint(): void
    {
        $php = new ProgramSpelling('php', ['php8.3']);

        $this->assertSame('php', $this->program('php8.3 artisan', [$php])->family);
        $this->assertSame('php8.4', $this->program('php8.4 artisan', [$php])->family);
        $this->assertSame(['php'], new ProgramNameResolver()->proposalHints($this->program('php8.4 artisan', [$php]), [$php]));
        $this->assertSame(
            'something-old',
            $this->program('something-old run', [new ProgramSpelling('something')])->family,
        );
    }

    public function test_a_word_known_only_at_run_time_is_an_unresolved_executable(): void
    {
        $tree = $this->parser()->parse('$TOOL --help', ShellDialect::Bash);
        $segment = $tree->executableSegments()[0];

        $result = new ProgramNameResolver()->canonical($segment->words[0], $segment->id, []);

        $this->assertInstanceOf(UnresolvedFact::class, $result);
        $this->assertSame(UnresolvedType::UnresolvedExecutable, $result->type);
    }

    /**
     * @param  list<ProgramSpelling>  $spellings
     */
    private function program(string $line, array $spellings = []): ProgramIdentity
    {
        $segment = $this->parser()->parse($line, ShellDialect::Bash)->executableSegments()[0];
        $program = new ProgramNameResolver()->canonical($segment->words[0], $segment->id, $spellings);
        $this->assertInstanceOf(ProgramIdentity::class, $program);

        return $program;
    }

    private function parser(): TreeParser
    {
        $container = new Container();
        $container->instance(PipelineRunnerContract::class, new PipelineRunner(new CatalogueReflectorFactory(), []));
        $container->bind(ReflectorFactory::class, CatalogueReflectorFactory::class);
        $container->instance(ContainerContract::class, $container);

        return $container->make(TreeParser::class);
    }
}

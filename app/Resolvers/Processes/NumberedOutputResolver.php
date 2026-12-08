<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Dtos\Support\OutputNumberSelection;
use App\Processes\Models\ProcessOutput;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The process output with this number; none when no output has it.
 *
 * @extends AbstractResolver<Option<ProcessOutput>>
 */
final class NumberedOutputResolver extends AbstractResolver
{
    /**
     * @param  ProcessOutputResolver<Option<ProcessOutput>>  $output
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ProcessOutputResolver::NUMBERED)]
        private readonly ProcessOutputResolver $output,

    ) {}

    /**
     * The resolver of the output with this number.
     */
    public static function of(int $number): self
    {
        $selection = new OutputNumberSelection($number);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<ProcessOutput>
     */
    protected function resolveValue(): Option
    {
        return $this->output->resolve();
    }
}

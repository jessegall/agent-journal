<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\Option;
use App\Engine\Shell\Lines\Dto\Argument;
use App\Engine\Shell\Lines\Dto\ArgumentValue;
use App\Engine\Shell\Lines\Dto\CommandSegment;
use App\Engine\Shell\Lines\Dto\Redirect;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\Shell\Lines\Enums\ArgumentValueType;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Illuminate\Support\Str;

/**
 * Fills in the variables of a shell line that the line itself gives a value, such as `D=/srv/app; ls $D`. A variable whose
 * value is known only when the line runs stays as it is.
 */
final class LineVariableResolver
{
    /**
     * The commands that give a variable a value in their arguments.
     */
    private const array DECLARATIONS = ['export', 'readonly', 'local', 'declare', 'typeset'];

    /**
     * The most bytes of values filled into one line, as in the program in Rust.
     */
    private const int FILLED_BYTES_LIMIT = 4 * 1024 * 1024;

    /**
     * How many bytes of values were filled in so far.
     */
    private int $filled = 0;

    /**
     * The value of each variable so far, by its name. The home folder and the current one are written the short way.
     *
     * @var array<string, string>
     */
    private array $values = [
        'HOME' => '~',
        'PWD' => '.',
    ];

    private function __construct(private readonly string $source) {}

    /**
     * The line with the values filled in, command by command, as a shell does.
     */
    public static function resolve(ShellLine $line): ShellLine
    {
        $resolver = new self($line->source);

        $segments = array_map($resolver->resolveSegment(...), $line->segments);
        $redirects = array_map($resolver->resolveRedirect(...), $line->compoundRedirects);

        return $line->withSegments($segments)->withCompoundRedirects($redirects);
    }

    /**
     * The command with the values known before it, after which its own assignments count for the commands behind it.
     */
    private function resolveSegment(CommandSegment $segment): CommandSegment
    {
        $assignments = array_map($this->resolveArgument(...), $segment->assignments);
        $arguments = array_merge(...array_map($this->wordsOf(...), $segment->arguments));
        $redirects = array_map($this->resolveRedirect(...), $segment->redirects);
        $program = $segment->program->map($this->resolveArgument(...));
        $resolved = $segment->withWords($assignments, $arguments, $redirects, $program);

        $isDeclaration = $resolved->programName()->filter(in_array(?, self::DECLARATIONS, true))->isDefined();

        if ($resolved->program->isEmpty()) {
            $this->assign($segment->assignments, $resolved->assignments);
        } elseif ($isDeclaration) {
            $this->assign($segment->arguments, array_map($this->resolveArgument(...), $segment->arguments));
        }

        return $resolved;
    }

    /**
     * Keeps the value of each assignment, and forgets that of a variable whose new value is not written out.
     *
     * @param  list<Argument>  $written  the assignments as the line wrote them
     * @param  list<Argument>  $resolved  the same ones with their values filled in
     * @return void
     */
    private function assign(array $written, array $resolved): void
    {
        foreach ($written as $index => $assignment) {
            $name = strstr($assignment->span->slice($this->source), '=', true);

            if ($name === false) {
                continue;
            }

            unset($this->values[$name]);

            foreach ($resolved[$index]->literal() as $literal) {
                $this->values[$name] = substr($literal, strlen($name) + 1);
            }
        }
    }

    /**
     * The words the argument stands for: a variable without quotes is split at its spaces, as a shell does.
     *
     * @param  Argument  $argument
     * @return list<Argument>
     */
    private function wordsOf(Argument $argument): array
    {
        $resolved = $this->resolveArgument($argument);

        $isVariableAlone = count($argument->values) === 1
            && $argument->values[0]->type->is(ArgumentValueType::Parameter);

        if (! $isVariableAlone || $resolved->literal()->isEmpty()) {
            return [$resolved];
        }

        $words = explode(' ', Str::squish($resolved->literal()->get()));

        return array_map(Argument::plain(...), $words);
    }

    /**
     * The redirect with its target filled in.
     */
    private function resolveRedirect(Redirect $redirect): Redirect
    {
        return $redirect->withTarget($this->resolveArgument($redirect->target));
    }

    /**
     * The argument with its values filled in.
     */
    private function resolveArgument(Argument $argument): Argument
    {
        return $argument->withValues(array_map($this->resolveValue(...), $argument->values));
    }

    /**
     * The value with its variable filled in, also between double quotes.
     */
    private function resolveValue(ArgumentValue $value): ArgumentValue
    {
        if ($value->type->isNot(ArgumentValueType::Parameter)) {
            return $value->withValues(array_map($this->resolveValue(...), $value->values));
        }

        $name = trim($value->span->slice($this->source), '${}');

        foreach (Option::fromArraysValue($this->values, $name) as $filled) {
            $this->filled += strlen($filled);

            if ($this->filled > self::FILLED_BYTES_LIMIT) {
                throw AgentRefused::lineTooLarge();
            }
        }

        return Option::fromArraysValue($this->values, $name)
            ->map(ArgumentValue::ofText($value->span, ?))
            ->getOrElse($value);
    }
}

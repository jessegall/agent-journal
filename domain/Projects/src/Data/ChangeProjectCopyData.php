<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The owner-chosen command and ignored files sent with new machine copies of a project.
 */
final class ChangeProjectCopyData extends CommandData
{
    private const string RELATIVE_PATH = '~\A(?!/|.*/{2})(?!(?:[^/]+/)*(?:\.{1,2}|\.git|\.journal)(?:/|\z))[^\\\\\p{C}]+(?<!/)\z~u';

    /**
     * @param  list<string>  $alsoSend
     * @param  Option<string>  $prepareCommand
     */
    public function __construct(
        public readonly array $alsoSend,
        #[Max(4096)]
        public readonly Option $prepareCommand = new None(),
    ) {}

    /**
     * Rules for a bounded list of concrete paths within the copy.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'alsoSend' => ['present', 'array', 'list', 'max:100'],
            'alsoSend.*' => ['required', 'string', 'distinct', 'max:1000', 'regex:'.self::RELATIVE_PATH],
        ];
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    #[Override]
    public static function prepareForPipeline(array $properties): array
    {
        return [
            'alsoSend' => [],
            'prepareCommand' => new None(),
            ...$properties,
        ];
    }
}

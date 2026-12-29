<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\Option;
use Domain\Artifacts\Support\ArtifactLimits;
use Domain\Artifacts\System\SystemTokens;
use Illuminate\Support\Str;

/**
 * What a file of an artifact is, as its name says.
 */
enum ArtifactFileType: string
{
    use ComparesSelf;

    case Index = 'index';
    case Style = 'style';
    case Screen = 'screen';
    case Part = 'part';
    case Data = 'data';
    case Font = 'font';

    /**
     * The rules of a design system.
     */
    case Rules = 'rules';

    /**
     * The colours and sizes of a design system.
     */
    case Tokens = 'tokens';

    /**
     * The stylesheet of a design system.
     */
    case Bundle = 'bundle';

    /**
     * The text of a component of a design system.
     */
    case Guide = 'guide';

    /**
     * The preview of a component of a design system.
     */
    case Preview = 'preview';

    /**
     * A page of a design system beside its components.
     */
    case Page = 'page';

    /**
     * Another file a design system keeps and does not show.
     */
    case Extra = 'extra';

    /**
     * A finished still screen, which the journal writes and no publish can name.
     */
    case Finished = 'finished';

    /**
     * The folder whose files are pictures, which an artifact does not take.
     */
    public const string PICTURES = 'pictures/';

    /**
     * The name of a component of a design system.
     */
    private const string COMPONENT = '[A-Za-z0-9][A-Za-z0-9_-]{0,99}';

    /**
     * The type of the file of the name in an artifact of that type; none for a name it does not take.
     *
     * @param  string  $name
     * @param  ArtifactType  $artifact
     * @return Option<self>
     */
    public static function ofName(string $name, ArtifactType $artifact = ArtifactType::Design): Option
    {
        return Option::fromValue(array_find(
            self::cases(),
            static fn (self $type): bool => $type->belongsTo($artifact) && $type->takes($name),
        ));
    }

    /**
     * The most bytes a file of this type holds.
     */
    public function byteLimit(): int
    {
        return match ($this) {
            self::Bundle => ArtifactLimits::BUNDLE_BYTE_LIMIT,
            self::Tokens => SystemTokens::BYTE_LIMIT,
            default => ArtifactLimits::FILE_BYTE_LIMIT,
        };
    }

    /**
     * Whether only a design system holds files of this type.
     */
    public function isOfSystemAlone(): bool
    {
        return in_array($this, [
            self::Rules,
            self::Tokens,
            self::Bundle,
            self::Guide,
            self::Preview,
            self::Page,
            self::Extra,
        ], true);
    }

    /**
     * Whether an artifact of the type holds files of this type.
     */
    private function belongsTo(ArtifactType $artifact): bool
    {
        if ($this === self::Font) {
            return true;
        }

        return $this->isOfSystemAlone() === $artifact->is(ArtifactType::System);
    }

    /**
     * Whether a file of the name is of this type.
     */
    private function takes(string $name): bool
    {
        return Str::isMatch($this->pattern(), $name);
    }

    /**
     * What the whole name of a file of this type looks like, which leaves no way out of its folder.
     */
    private function pattern(): string
    {
        return match ($this) {
            self::Index => '/\Aartifact\.json\z/',
            self::Style => '/\Astyle\.css\z/',
            self::Screen => '/\Ascreens\/[A-Za-z0-9][A-Za-z0-9_-]{0,99}\.html\z/',
            self::Part => '/\Aparts\/[A-Za-z0-9][A-Za-z0-9_-]{0,99}\.html\z/',
            self::Data => '/\Adata\/[A-Za-z0-9][A-Za-z0-9._-]{0,99}\z/',
            self::Font => '/\Afonts\/[A-Za-z0-9][A-Za-z0-9_-]{0,99}\.woff2\z/',
            self::Finished => '/(?!)/',
            self::Rules => '/\AREADME\.md\z/',
            self::Tokens => '/\Atokens\.json\z/',
            self::Bundle => '/\A(components\/)?bundle\.css\z/',
            self::Guide => '/\Acomponents\/'.self::COMPONENT.'\/README\.md\z/',
            self::Preview => '/\Acomponents\/'.self::COMPONENT.'\/preview\.html\z/',
            self::Page => '/\A[A-Za-z0-9][A-Za-z0-9_-]{0,89}\.html\z/',
            self::Extra => '/\A'.self::COMPONENT.'\.(json|md)\z/',
        };
    }
}

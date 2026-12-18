<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\LazyPageValues;

use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use Spatie\LaravelData\Attributes\Computed;

final class LetterPage extends PageObject
{
    #[DataResolver(LetterResolver::class)]
    public LetterData $letter;

    #[Computed]
    public LetterFormData $form {
        get => LetterFormData::from([]);
    }

    #[Computed]
    public StampData|null $stamp {
        get => $this->stampOf()->getOrElse(null);
    }

    #[Computed]
    public Option $sender {
        get => $this->draft()->sender;
    }

    #[Computed]
    public string $label {
        get => 'Letter';
    }
}

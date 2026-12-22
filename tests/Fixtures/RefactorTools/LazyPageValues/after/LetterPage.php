<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\LazyPageValues;

use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

final class LetterPage extends PageObject
{
    #[DataResolver(LetterResolver::class)]
    public LetterData $letter;

    #[Computed]
    public ClosureLazy|LetterFormData $form {
        get => Lazy::closure(fn(): LetterFormData => LetterFormData::from([]));
    }

    #[Computed]
    public ClosureLazy|StampData|null $stamp {
        get => Lazy::closure(fn(): StampData|null => $this->stampOf()->getOrElse(null));
    }

    #[Computed]
    public ClosureLazy|Option $sender {
        get => DataResolver::lazyReadOf(fn(): Option => $this->draft()->sender);
    }

    #[Computed]
    public ClosureLazy|string $label {
        get => Lazy::closure(fn(): string => 'Letter');
    }
}

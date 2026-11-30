<?php

declare(strict_types=1);

namespace App\Declarations;

use App\Navigation\Enums\Icon;
use App\Web\Creation\Exceptions\MissingFields;

final class PageFields
{
    private string $key;

    private string $title;

    private Icon $icon;

    /** @var class-string|array{class-string, string} */
    private string|array $controller;

    public function key(string $key): self
    {
        $this->key = $key;

        return $this;
    }

    public function title(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function icon(Icon $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    /**
     * The page is a controller, or one method of it, that renders its page object; its Vue page decides what is shown
     * (doc 183).
     *
     * @param  class-string|array{class-string, string}  $controller
     */
    public function controller(string|array $controller): self
    {
        $this->controller = $controller;

        return $this;
    }

    public function finish(): Page
    {
        foreach (['key', 'title', 'icon', 'controller'] as $field) {
            if (! isset($this->{$field})) {
                throw MissingFields::forType(Page::class, $field);
            }
        }

        return new Page(
            key: $this->key,
            title: $this->title,
            icon: $this->icon,
            path: '',
            controller: $this->controller,
        );
    }
}

# Screenshots

An owner reads the page of your extension before installing it. Pictures tell them more than words.

Put them in the folder `screenshots/` at the root of your repository:

```text
screenshots/01-cookbook.png
screenshots/02-week-plan.webp
```

They are shown in the order of their names. A caption stands in a language file of `lang/en`, under
`screenshots.` and the file name without its ending:

**`lang/en/recipes.php`**

```php
return [
    'screenshots.01-cookbook' => 'Every recipe in one place',
    'screenshots.02-week-plan' => 'The week, planned',
];
```

## What the journal takes

- PNG or WebP, told by the content of the file, not by its name. No SVG.
- At most 6, each at most 1 MB, 3840 pixels wide and 2400 high.
- File names of letters, digits, dots, dashes and underscores, directly in `screenshots/`.
- A wide picture fits best: the row shows each at 8 by 5.

The journal serves the files as they are, to owners only. A file it does not take is left out of the page, and the
extension still installs. `composer extension:check` names each one and says why.

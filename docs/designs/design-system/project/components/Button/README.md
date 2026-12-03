Button is the journal's text action: a word, or an icon and a word, on a 7 px radius.

## Use

- **Buttons are small.** Use `size="sm"` (24 px, text-small, padding 0 9 px) for page header actions, row trails and inline actions. `md` (28 px, text-field) is the component default and belongs in dialog footers and the composer. `large` (36 px) is for a lone call to action on an empty page.
- One `primary` per view at most: the brand fill (near black in light, near white in dark) with on-brand text.
- `bordered` is the normal secondary action; `ghost` is the quiet one (Cancel). `danger` outlines in the danger colour and fills faintly on hover.
- `word` is a 20 px text link-button in text-badge, for "Show all" and similar.
- `pressed` marks an on state: border-3, the sel fill and full text.
- A pending Button keeps its width and draws a Spinner over its hidden label. A disabled Button takes no pointer (opacity .45), so its reason goes in a Tooltip around it.
- An action that is only an icon is an IconButton, never a Button with an empty label.

## Props

`variant`: ghost (default) · bordered · primary · quiet-to-primary (the Send button: quiet until `filled`) · danger · icon · word · bare. `size`: sm · md (default) · large. `href` makes it an Inertia Link. `pending`, `disabled`, `pressed`. Slots: `icon`, default.

Hand-written from resources/js/components/library/Button.vue.

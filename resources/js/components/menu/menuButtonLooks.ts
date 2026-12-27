/** What the button of a menu can look like, by its name. */
export const MENU_BUTTON_LOOKS = {
    icon: "size-7 justify-center rounded-full text-text-3 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus aria-expanded:bg-sel aria-expanded:text-text",
    chosen: "h-7 gap-1.5 rounded-l-full bg-sel pr-0.5 pl-2 text-small text-text",
    bordered:
        "inline-flex h-7 items-center gap-1.5 rounded-button border border-border-2 bg-bg px-2.5 text-field text-text hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus aria-expanded:bg-sel pointer-coarse:h-8",
    fitted: "inline-flex h-7 items-center gap-1.5 rounded-button border border-border-2 bg-bg px-2.5 text-field text-text hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus aria-expanded:bg-sel pointer-coarse:h-8 max-w-full min-w-0",
    value: "-mr-1.5 inline-flex h-6 max-w-45 min-w-0 items-center gap-1.5 rounded-control border border-transparent pr-[5px] pl-[7px] text-field text-text hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus aria-expanded:border-border-3 aria-expanded:bg-bg-2",
    select: "h-6 max-w-full gap-1 rounded-control border border-transparent pr-[5px] pl-[7px] text-field text-text hover:bg-hover in-[[role=menu]]:hover:bg-sel focus-visible:border-border-3 focus-visible:bg-bg-2 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus aria-expanded:border-border-3 aria-expanded:bg-bg-2",
    fact: "-mx-2 min-h-7 rounded-control px-2 text-left text-body text-text hover:bg-sel focus-visible:outline-2 focus-visible:outline-focus aria-expanded:bg-sel pointer-coarse:min-h-11 pointer-coarse:text-empty",
    chip: "h-7 gap-1.75 rounded-button border border-border-2 bg-sel pr-2 pl-2.5 text-field text-text hover:border-border-3 hover:bg-chip focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus aria-expanded:border-border-3 aria-expanded:bg-chip pointer-coarse:h-11 pointer-coarse:text-empty",
    tool: "h-7 gap-1.5 rounded-button px-2 text-field text-text-2 hover:bg-sel hover:text-text focus-visible:outline-2 focus-visible:outline-focus aria-expanded:bg-sel aria-expanded:text-text pointer-coarse:h-11 pointer-coarse:text-empty",
    heading:
        "h-7 gap-1.5 rounded-control px-1.5 text-body font-normal text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus aria-expanded:bg-sel pointer-coarse:h-11",
    small: "h-6 gap-1.5 rounded-control px-[7px] text-small text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus aria-expanded:bg-sel aria-expanded:text-text",
    quiet: "h-7 gap-1.5 rounded-control px-2 text-field text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus aria-expanded:bg-sel",
    card: "min-h-14 w-full gap-3 rounded-card border border-border-2 px-2.5 py-2 text-left hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus aria-expanded:border-border-3 aria-expanded:bg-bg-2",
    "empty-card":
        "min-h-14 w-full gap-3 rounded-card border border-border-2 px-2.5 py-2 text-left hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus aria-expanded:border-border-3 aria-expanded:bg-bg-2 border-dashed",
    "mark-compact":
        "relative justify-center rounded-control hover:bg-sel focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-expanded:bg-sel pointer-coarse:after:absolute pointer-coarse:after:-inset-y-2 pointer-coarse:after:inset-x-0 h-5.5 w-6",
    mark: "relative justify-center rounded-control hover:bg-sel focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-expanded:bg-sel pointer-coarse:after:absolute pointer-coarse:after:-inset-y-2 pointer-coarse:after:inset-x-0 size-7",
    "mark-large":
        "relative justify-center rounded-control hover:bg-sel focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-expanded:bg-sel pointer-coarse:after:absolute pointer-coarse:after:-inset-y-2 pointer-coarse:after:inset-x-0 size-8",
    journal:
        "min-w-0 rounded-button text-text transition-colors duration-(--duration-hover) hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-expanded:bg-sel max-[760px]:min-h-11 max-[760px]:gap-[9px] max-[760px]:px-2 min-h-7 max-w-full gap-[7px] px-1.5 py-1 text-left",
    "journal-small":
        "min-w-0 rounded-button text-text transition-colors duration-(--duration-hover) hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-expanded:bg-sel max-[760px]:min-h-11 max-[760px]:gap-[9px] max-[760px]:px-2 size-8 justify-center",
    split: "h-6 rounded-l-none rounded-r-button border border-l-0 px-1.5 focus-visible:z-10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand border-border-2 bg-background text-text hover:bg-hover",
    "split-strong":
        "h-6 rounded-l-none rounded-r-button border border-l-0 px-1.5 focus-visible:z-10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand border-brand border-l-[color-mix(in_srgb,var(--on-brand)_20%,var(--brand))] bg-brand text-on-brand hover:brightness-112",
} as const;

export type MenuButtonLook = keyof typeof MENU_BUTTON_LOOKS;

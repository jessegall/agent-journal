import type { UrlMethodPair } from "@inertiajs/core";

/**
 * What every button takes: a button or a link when it has an address, with a spinner while it is pending.
 */
export type ButtonProps = {
    type?: "button" | "submit";
    href?: string | UrlMethodPair;
    pending?: boolean;
    disabled?: boolean;
    download?: boolean;
};

/**
 * What a button with words in a frame takes too.
 */
export type FramedButtonProps = ButtonProps & { size?: "small" | "normal" };

import type { UrlMethodPair } from "@inertiajs/core";

/**
 * What every button takes: a button or a link when it has an address, with a spinner while it is pending, beside its
 * pending label when it has one.
 */
export type ButtonProps = {
    type?: "button" | "submit";
    href?: string | UrlMethodPair;
    pending?: boolean;
    pendingLabel?: string;
    disabled?: boolean;
    download?: boolean;
};

/**
 * What a button with words in a frame takes too: its size, where touch is small with a mouse and easy to hit with a finger, and whether it fills its place with its words centred.
 */
export type FramedButtonProps = ButtonProps & {
    size?: "small" | "touch" | "normal" | "large";
    isWide?: boolean;
};

import type { ProfileShowPage } from "@generated/types/profiles";

/**
 * The values of a page that together are the form of a profile, each read again for its own changes.
 */
export type FormParts = "profile" | "profileAgent" | "profileImage" | "addressRequests" | "profileOptions";

/** Whether the page is one of a profile, whose form stands there whole; a page for a new one has none of it. */
export function holdsForm<Values extends { profile?: ProfileShowPage["profile"] }>(
    values: Values,
): values is Values & Pick<ProfileShowPage, FormParts> {
    return values.profile !== undefined;
}

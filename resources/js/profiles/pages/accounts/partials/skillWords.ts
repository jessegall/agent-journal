/**
 * A profile's name after "a" or "an", as a note about one of its agents reads it: an Agent, a Writing subagent.
 */
export function oneOf(label: string): string {
    return /^[aeiou]/i.test(label) ? `an ${label}` : `a ${label}`;
}

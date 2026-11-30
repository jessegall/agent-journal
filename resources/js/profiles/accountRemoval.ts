import type { AccountListPageData } from '@library/CoreTypes';

/**
 * The account list with the account's row reading Removing, when the page lists accounts; any other page is left as
 * it is.
 */
export function markedRemoving(
    accounts: AccountListPageData | undefined,
    id: string,
): { accounts: AccountListPageData } | Record<string, never> {
    if (accounts === undefined) {
        return {};
    }

    return {
        accounts: {
            ...accounts,
            rows: accounts.rows.map((row) => (row.id === id ? { ...row, state: 'removing' as const } : row)),
        },
    };
}

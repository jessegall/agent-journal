// The list query helper, which owns the list's page number in the query.
export function pageOf(address: string): string | null {
    return new URL(address).searchParams.get("page");
}

export function fillText(pattern: string, fields: Record<string, number | string>): string {
    return pattern.replace(/:([a-z]+)/g, (token, key: string) => key in fields ? String(fields[key]) : token);
}

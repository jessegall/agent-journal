import type { ServiceListItemData } from '@generated/types/settings';

export function invented<Output>(page: { props: Record<string, unknown> }, element: HTMLElement) {
    const key = element.dataset.key ?? '';
    const records = page.props.records ?? [];
    const count = page.props.count ?? 0;
    const labels = page.props.labels ?? {};
    const service: ServiceListItemData = { name: 'engine' };
    const value = page.props.loaderValue as Output;
    const double = page.props.loaderValue as unknown as string;
    return { key, records, count, labels, service, value, double };
}

export const optional = (input: string | undefined) => input ?? '';

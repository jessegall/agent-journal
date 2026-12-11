import { useHttp } from "@inertiajs/vue3";

export function readServiceLog(service: string) {
    return useHttp({}).get(`/settings/services/${service}/log`);
}

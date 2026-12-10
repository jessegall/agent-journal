import { router } from "@inertiajs/vue3";

router.visit = () => undefined;
Object.assign(router, { prefetch: () => undefined });

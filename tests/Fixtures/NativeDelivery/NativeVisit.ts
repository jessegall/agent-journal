import { createInertiaApp, router } from "@inertiajs/vue3";

createInertiaApp({
    defaults: { visitOptions: () => ({ preserveScroll: true }) },
});

router.reload({ only: ["rows"] });

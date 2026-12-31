<script setup lang="ts">
import SettingsBand from "@components/settings/SettingsBand.vue";

/**
 * One fact of a settings page: its term with the value beside it. The facts of a part stand together in a dl.
 */

// ----------[ Setup ]----------

defineProps<{
    term: string;
}>();
</script>

<template>
    <SettingsBand data-settings-fact>
        <div class="flex min-h-10 items-center gap-x-4 py-2 text-field">
            <dt class="w-32 flex-none text-text-3 @2xl/page:w-40">{{ term }}</dt>
            <dd class="m-0 min-w-0 flex-1 wrap-anywhere text-text"><slot /></dd>
        </div>
    </SettingsBand>
</template>

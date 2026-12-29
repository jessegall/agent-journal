<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import QuietSelect from "@components/form/QuietSelect.vue";
import SettingLine from "@components/form/SettingLine.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import type { ProjectSelectData } from "@generated/types/projects";

/**
 * A setting of a project with a few values, changed where it stands.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    choice: ProjectSelectData;
}>();

// ----------[ Methods ]----------

function save(value: string): void {
    router.post(props.choice.save, { [props.choice.key]: value }, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <section class="px-4 py-3" :data-project-choice="choice.key">
        <SettingLine :label="choice.label">
            <QuietSelect
                :model-value="choice.value"
                :label="choice.label"
                :options="choice.options"
                @update:model-value="save"
            >
                <template #after>
                    <MenuSeparator />
                    <MenuItem @click="router.visit(choice.linkHref)">{{ choice.linkLabel }}</MenuItem>
                </template>
            </QuietSelect>
        </SettingLine>
    </section>
</template>

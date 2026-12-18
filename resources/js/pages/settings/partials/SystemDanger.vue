<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingItem from "@components/display/SettingItem.vue";
import { provideActionScope } from "@/composables/usePageActions";
import type { DangerSectionData } from "@/generated/types/core";

/**
 * The Danger section at the end of the System page: each action that cannot be undone, with the line that says what it
 * does and its button, which asks first or opens its dialog.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    danger: DangerSectionData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Lifecycle ]----------

provideActionScope({
    forms: () => props.danger.forms,
});
</script>

<template>
    <div class="flex max-w-190 flex-col px-8 pb-10" data-system-danger>
        <SettingGroup :title="danger.title">
            <template v-for="item in danger.actions" :key="item.title">
                <SettingItem :title="item.title" :hint="item.line">
                    <PageActionButton :action="item.action" />
                </SettingItem>
            </template>
        </SettingGroup>
    </div>
</template>

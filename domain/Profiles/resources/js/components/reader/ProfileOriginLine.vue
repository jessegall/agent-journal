<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import IconCornerMark from "@components/icon/IconCornerMark.vue";
import type { CornerMark } from "@components/icon/cornerMarks";
import type { ShippedStateData } from "@generated/types/core";
import type { ProfileOriginData } from "@generated/types/profiles";

/** Shows the profile's origin and the actions for a changed profile. */

// ----------[ Setup ]----------

defineProps<{
    origin: ProfileOriginData;
    shipped: ShippedStateData | null;
}>();

const emit = defineEmits<{
    view: [];
}>();
</script>

<template>
    <div class="mt-2 flex items-center gap-2 text-small text-text-3">
        <IconCornerMark :mark="origin.mark as CornerMark" is-inline />
        <span>{{ origin.label }}</span>
        <template v-if="shipped && !shipped.isNewVersion">
            <GhostButton size="small" @click="emit('view')">{{ shipped.viewLabel }}</GhostButton>
            <PageActionButton v-if="shipped.reset" :action="shipped.reset" is-ghost />
        </template>
    </div>
</template>

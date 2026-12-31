<script setup lang="ts">
import type { ProfileTopData } from "@generated/types/profiles";
import ProfileWords from "./ProfileWords.vue";
import type { ShippedStateData } from "@generated/types/core";
import ProfileOriginLine from "./ProfileOriginLine.vue";

/**
 * The top of a profile's page: its name and what it is for, written in place.
 */

// ----------[ Setup ]----------

defineProps<{
    top: ProfileTopData;
    shipped: ShippedStateData | null;
}>();

const emit = defineEmits<{
    view: [];
}>();
</script>

<template>
    <div class="px-[15px] pt-5 pb-3" data-profile-top>
        <ProfileWords :parts="['name', 'description']" :name="top.name" :description="top.description ?? ''" />
        <ProfileOriginLine v-if="top.origin" :origin="top.origin" :shipped="shipped" @view="emit('view')" />
    </div>
</template>

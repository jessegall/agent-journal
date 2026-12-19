<script setup lang="ts">
import CommandChips from "@components/display/CommandChips.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * The base image: the commands every agent has, under a lock as nothing takes them away.
 */

// ----------[ Setup ]----------

defineProps<{
    line: string;
    commands: readonly string[];
}>();
</script>

<template>
    <div class="flex items-start gap-1.5 bg-chip pt-3 pr-4 pb-3.5 pl-3" data-image-base>
        <span class="grid h-5.5 w-6.5 flex-none place-items-center text-text-3"><Icon name="lock" :size="15" /></span>
        <div class="min-w-0 flex-1">
            <p class="text-body">
                <span class="font-medium">{{ translate("profiles.frontend.image.base") }}</span>
                {{ " " }}
                <span class="text-small text-text-3">{{ line }}</span>
            </p>
            <CommandChips class="mt-1.5" :commands="commands" />
        </div>
    </div>
</template>

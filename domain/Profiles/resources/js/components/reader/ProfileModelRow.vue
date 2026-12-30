<script setup lang="ts">
import QuietSelect from "@components/form/QuietSelect.vue";
import Icon from "@components/icon/Icon.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import type { ProfileDriverData } from "@generated/types/profiles";
import { useProfileWords } from "../../composables/profileWords";

/**
 * One driver of a profile: its model, its effort and, where there is another one to choose, whether it is preferred. On
 * a phone the three stand below its name.
 */

// ----------[ Setup ]----------

defineProps<{
    driver: ProfileDriverData;
    hasChoice: boolean;
    isPreferred: boolean;
}>();

const emit = defineEmits<{
    change: [values: { model?: string; effort?: string }];
    prefer: [];
}>();

// ----------[ Composables ]----------

const word = useProfileWords();
</script>

<template>
    <div
        class="grid min-h-13 items-center gap-y-1 border-t border-line py-1 @max-xl/page:grid-cols-[minmax(0,1fr)_auto]"
        :class="
            hasChoice
                ? 'grid-cols-[minmax(0,1fr)_8.25rem_8.25rem_4.75rem]'
                : 'grid-cols-[minmax(0,1fr)_8.25rem_6.375rem]'
        "
        :data-driver="driver.value"
    >
        <span class="flex min-w-0 items-center gap-2.5 @max-xl/page:order-1">
            <span class="grid w-5 flex-none place-items-center"><DriverIcon :mark="driver.mark" /></span>
            <span class="min-w-0">
                <span class="block truncate text-card font-medium">{{ driver.label }}</span>
                <template v-if="driver.usedUp">
                    <span class="flex items-center gap-1.5 text-small text-text-2" data-used-up>
                        <Icon name="clock" :size="12" class="text-tone-warn" />
                        {{ driver.usedUp }}
                    </span>
                </template>
                <template v-if="driver.runsNow">
                    <span class="block text-small text-text-3" data-runs-now>
                        {{ word("profile_models.runs_now") }}
                    </span>
                </template>
            </span>
        </span>
        <div
            class="flex items-center justify-between gap-2 @max-xl/page:order-3 @max-xl/page:col-span-2 @max-xl/page:pl-7.5"
        >
            <span class="hidden text-text-2 @max-xl/page:block" aria-hidden="true">
                {{ word("profile_models.model") }}
            </span>
            <QuietSelect
                :label="word('profile_models.model_of', { driver: driver.label })"
                :options="driver.models"
                :model-value="driver.model"
                @update:model-value="(model: string) => emit('change', { model })"
            />
        </div>
        <div
            class="flex items-center justify-between gap-2 @max-xl/page:order-4 @max-xl/page:col-span-2 @max-xl/page:pl-7.5"
        >
            <span class="hidden text-text-2 @max-xl/page:block" aria-hidden="true">
                {{ word("profile_models.effort") }}
            </span>
            <QuietSelect
                :label="word('profile_models.effort_of', { driver: driver.label })"
                :options="driver.efforts"
                :model-value="driver.effort"
                @update:model-value="(effort: string) => emit('change', { effort })"
            />
        </div>
        <template v-if="hasChoice">
            <label
                class="flex min-h-11 items-center justify-end gap-2 pr-2 text-small text-text-3 @max-xl/page:order-2"
            >
                <span class="hidden @max-xl/page:inline" :class="{ invisible: !isPreferred }">
                    {{ word("profile_models.preferred") }}
                </span>
                <input
                    type="radio"
                    name="preferred-driver"
                    class="size-4 accent-brand"
                    :aria-label="word('profile_models.prefer', { driver: driver.label })"
                    :checked="isPreferred"
                    @change="emit('prefer')"
                />
            </label>
        </template>
    </div>
</template>

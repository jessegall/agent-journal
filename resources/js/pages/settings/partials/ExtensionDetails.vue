<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { useFold } from "@/composables/useFold";
import type { ExtensionFactData } from "@/generated/types/core";

/**
 * Everything a careful reader wants of a version, folded away at first; a text for agents opens in place.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    rows: ExtensionFactData[];
}>();

// ----------[ State ]----------

const openText = ref<string | null>(null);

// ----------[ Composables ]----------

const { isOpen, contentId, toggle } = useFold();

// ----------[ Methods ]----------

function toggleText(name: string): void {
    openText.value = openText.value === name ? null : name;
}
</script>

<template>
    <section data-extension-details>
        <BaseButton
            class="-ml-5 flex h-9 items-center gap-2 text-body text-text-2 hover:text-text"
            :aria-expanded="isOpen"
            :aria-controls="contentId"
            @click="toggle"
        >
            <Icon
                name="chevron"
                :size="12"
                class="transition-transform duration-(--duration-hover) motion-reduce:transition-none"
                :class="{ 'rotate-90': isOpen }"
            />
            {{ title }}
        </BaseButton>
        <div :id="contentId">
            <template v-if="isOpen">
                <dl class="m-0 mt-1">
                    <template v-for="row in rows" :key="row.label">
                        <div class="flex flex-col gap-x-4 py-1 text-field @2xl/page:flex-row">
                            <dt class="w-36 flex-none text-text-3">
                                {{ row.label }}
                                <template v-if="row.count !== null">
                                    <span class="ml-1 tabular-nums">{{ row.count }}</span>
                                </template>
                            </dt>
                            <dd class="m-0 min-w-0 flex-1 text-text-2">
                                {{ row.value }}
                                <template v-if="row.href">
                                    <Link :href="row.href" class="ml-1 text-text underline">{{ row.linkLabel }}</Link>
                                </template>
                                <template v-for="text in row.texts" :key="text.name">
                                    <BaseButton
                                        class="mr-3 text-text underline"
                                        :aria-expanded="openText === text.name"
                                        @click="toggleText(text.name)"
                                    >
                                        {{ text.name }}
                                    </BaseButton>
                                    <template v-if="openText === text.name">
                                        <p class="my-1 whitespace-pre-wrap">{{ text.text }}</p>
                                    </template>
                                </template>
                            </dd>
                        </div>
                    </template>
                </dl>
            </template>
        </div>
    </section>
</template>

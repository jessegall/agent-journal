<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";
import type { ExtensionFetchData, SetupOptionData } from "@/generated/types/core";

/**
 * What a look could not read, and the accounts: those to read it with, those that could not see it, and another one.
 */

// ----------[ Setup ]----------

defineProps<{
    fetch: ExtensionFetchData;
}>();

const emit = defineEmits<{
    choose: [account: SetupOptionData];
}>();
</script>

<template>
    <section class="rounded-card border border-border-2 px-4 pt-4" aria-live="polite" data-extension-accounts>
        <h3 class="m-0 text-empty font-semibold text-text">{{ fetch.title }}</h3>
        <template v-if="fetch.text">
            <p class="m-0 text-field text-text-3">{{ fetch.text }}</p>
        </template>
        <div class="mt-4">
            <template v-for="account in fetch.choices" :key="account.choice">
                <BaseButton
                    class="flex min-h-15 w-full items-center gap-3 border-t border-line text-left hover:bg-hover"
                    data-extension-account
                    @click="emit('choose', account)"
                >
                    <IconTile :icon="account.icon" />
                    <span class="min-w-0 flex-1">
                        <b class="block text-body font-medium text-text">{{ account.title }}</b>
                        <span class="block text-field text-text-3">{{ account.line }}</span>
                    </span>
                    <Icon name="chevron" :size="14" class="text-text-3" />
                </BaseButton>
            </template>
            <template v-for="account in fetch.accounts" :key="account.name">
                <div class="flex min-h-15 items-center gap-3 border-t border-line">
                    <span class="relative flex">
                        <IconTile :icon="fetch.icon" />
                        <span class="absolute -right-1 -bottom-1 flex size-3.5 items-center justify-center rounded-full bg-bg">
                            <Icon name="close" :size="10" class="text-danger" />
                        </span>
                    </span>
                    <span class="min-w-0 flex-1">
                        <b class="block text-body font-medium text-text-3">{{ account.name }}</b>
                        <span class="block text-field text-text-3">{{ account.line }}</span>
                    </span>
                </div>
            </template>
            <template v-if="fetch.connectHref">
                <Link :href="fetch.connectHref" class="flex min-h-15 items-center gap-3 border-t border-line hover:bg-hover">
                    <IconTile icon="plus" />
                    <span class="min-w-0 flex-1">
                        <b class="block text-body font-medium text-text">{{ fetch.connectLabel }}</b>
                        <span class="block text-field text-text-3">{{ fetch.connectLine }}</span>
                    </span>
                    <Icon name="chevron" :size="14" class="text-text-3" />
                </Link>
            </template>
        </div>
    </section>
</template>

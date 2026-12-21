<script setup lang="ts">
import Chip from "@components/display/Chip.vue";
import { translate } from "@shared/translate";
import type { UserItemData } from "@/generated/types/core";
import PersonFace from "./PersonFace.vue";
import PersonFact from "./PersonFact.vue";
import PersonMenu from "./PersonMenu.vue";

/**
 * Someone who can sign in: who they are, their role, what only they have and since when they take part.
 */

// ----------[ Setup ]----------

defineProps<{
    user: UserItemData;
}>();
</script>

<template>
    <article
        class="flex min-w-0 flex-col gap-3.5 rounded-card border border-border bg-bg p-3.5"
        :aria-label="user.name"
        data-user
    >
        <header class="flex min-w-0 items-center gap-3">
            <PersonFace :user="user" />
            <div class="min-w-0 flex-1">
                <div class="flex min-w-0 items-center gap-1.5">
                    <h3 class="m-0 truncate text-empty font-semibold text-text">{{ user.name }}</h3>
                    <template v-if="user.isYou">
                        <Chip>{{ translate("core.frontend.users.you") }}</Chip>
                    </template>
                </div>
                <p class="m-0 truncate text-small text-text-3">{{ user.email }}</p>
            </div>
            <PersonMenu class="flex-none self-start" :user="user" />
        </header>
        <div class="grid border-t border-line pt-2">
            <PersonFact :label="translate('core.frontend.users.fact_role')">{{ user.role }}</PersonFact>
            <PersonFact :label="translate('core.frontend.users.fact_owns')">
                {{ user.belongings ?? translate("core.frontend.users.nothing") }}
            </PersonFact>
            <PersonFact :label="translate('core.frontend.users.fact_joined')">{{ user.joinedOn }}</PersonFact>
        </div>
    </article>
</template>

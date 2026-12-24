<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import type { PluginCheckLineData } from "@generated/types/plugins";
import { dayTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import { numberText } from "../../composables/findingNumbers";

/**
 * The last checks of a project, each with how many findings it had, which open their page; the one that is
 * shown stands out.
 */

// ----------[ Setup ]----------

defineProps<{
    checks: readonly PluginCheckLineData[];
    shownId: string;
}>();

// ----------[ Composables ]----------

const now = useNow();
</script>

<template>
    <section :aria-label="translate('plugins.frontend.findings.last_checks')" data-finding-checks>
        <header class="flex h-7 items-center px-4 sm:px-6">
            <h2 class="text-[13.5px] font-semibold text-text">
                {{ translate("plugins.frontend.findings.last_checks") }}
            </h2>
        </header>
        <ul class="m-0 list-none p-0">
            <template v-for="check in checks" :key="check.id">
                <li>
                    <Link
                        :href="check.href"
                        :class="{ 'bg-sel': check.id === shownId }"
                        :aria-current="check.id === shownId ? 'page' : undefined"
                        class="mx-1.5 flex min-h-11 items-center gap-3 rounded-button px-2.5 text-body text-text outline-none hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus sm:mx-3 sm:h-9 sm:min-h-0 sm:px-3"
                    >
                        <Icon
                            :name="check.count === 0 ? 'tick' : 'flag'"
                            :size="14"
                            class="flex-none"
                            :class="check.count === 0 ? 'text-tone-good' : 'text-text-3'"
                        />
                        <span class="flex-1 tabular-nums">{{ dayTime(check.at, now) }}</span>
                        <span class="font-medium tabular-nums">{{ numberText(check.count) }}</span>
                    </Link>
                </li>
            </template>
        </ul>
    </section>
</template>

<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import Button from "@library/Button";
import EmptyState from "@library/EmptyState";
import PageHeader from "@library/PageHeader";
import StateBadge from "@library/StateBadge";
import { terminal } from "@generated/routes/web";
import type { RuntimesPage } from "@library/CoreTypes";
import RuntimeCard from "./RuntimeCard.vue";
import RuntimeRefusal from "./RuntimeRefusal.vue";

/**
 * Every runtime the journal runs, each with where it stands, how long ago it was seen, and its driver requests.
 */
defineProps<{ runtimes: NonNullable<RuntimesPage["runtimes"]> }>();

setLayoutProps({ title: "Runtimes" });
</script>

<template>
    <div class="h-full overflow-y-auto" scroll-region>
        <PageHeader title="Runtimes" />
        <div class="space-y-3 px-4 pb-4">
            <RuntimeRefusal error-key="review" />
            <template v-if="runtimes.length === 0">
                <EmptyState title="No active runtimes." />
            </template>
            <template v-for="entry in runtimes" :key="entry.status.runtimeId">
                <article class="space-y-2 rounded-card border border-line p-3" :data-runtime="entry.status.runtimeId">
                    <div class="flex flex-wrap items-center gap-3 text-small">
                        <code>{{ entry.status.driver }}</code>
                        <span>{{ entry.status.activity }}</span>
                        <span class="text-text-3">hold: {{ entry.status.hold }}</span>
                        <template v-if="entry.status.isStale">
                            <StateBadge
                                :label="`${entry.status.observationAgeSeconds === null ? 'never observed' : `observed ${entry.status.observationAgeSeconds}s ago`}, stale`"
                                tone="warn"
                            />
                        </template>
                        <template v-else>
                            <span class="text-text-3">{{
                                entry.status.observationAgeSeconds === null
                                    ? "never observed"
                                    : `observed ${entry.status.observationAgeSeconds}s ago`
                            }}</span>
                        </template>
                        <template v-if="entry.status.hasScreen">
                            <Button :href="terminal.url(entry.status.agentId)" variant="ghost" size="small"
                                >Watch terminal</Button
                            >
                        </template>
                        <template v-if="entry.status.watchers > 0">
                            <span class="text-text-3">{{ entry.status.watchers }} watching</span>
                        </template>
                    </div>
                    <RuntimeCard :status="entry.status" :requests="entry.requests" />
                </article>
            </template>
        </div>
    </div>
</template>

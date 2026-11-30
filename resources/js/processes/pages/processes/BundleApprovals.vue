<script setup lang="ts">
import Button from '@library/Button';
import type {
    BundleListPartData,
    BundleRowData,
} from '@generated/types/processes';
import { usePage } from '@inertiajs/vue3';
import { computed, nextTick, reactive, useTemplateRef } from 'vue';
import { useHostProp } from '@/framework/hostProp';
import { keyedPost } from '@/framework/keyedPost';
import { approveRuleBundle } from '@generated/routes/processes';

/**
 * The module rule bundles waiting for activation, as a native part of the review list: each at its exact digest, with
 * its rules, activated with its own idempotency key; a refused activation shows above them.
 */
defineProps<BundleListPartData>();

const page = usePage<{ errors: Record<string, string> }>();
const host = useHostProp();
const requests = new Map<string, string>();
const pending = reactive(new Set<string>());
const alert = useTemplateRef<HTMLElement>('alert');
const refusal = computed(() => page.props.errors.review ?? '');

function approveBundle(bundle: BundleRowData): void {
    if (pending.has(bundle.digest)) {
        return;
    }

    const request = requests.get(bundle.digest) ?? crypto.randomUUID();
    requests.set(bundle.digest, request);
    pending.add(bundle.digest);
    keyedPost(
        approveRuleBundle.url(),
        {
            module: bundle.module,
            version: bundle.version,
            digest: bundle.digest,
        },
        request,
        {
            onAccepted: () => { requests.delete(bundle.digest); },
            onRefused: () => {
                requests.delete(bundle.digest);
                void nextTick(() => alert.value?.focus());
            },
            onUncertain: () => {},
            onFinish: () => { pending.delete(bundle.digest); },
        },
        [host],
    );
}
</script>

<template>
    <section class="flex flex-col gap-2" aria-label="Module bundles waiting">
        <h2 class="text-heading">Module bundles waiting</h2>
        <template v-if="refusal !== ''">
            <p ref="alert" role="alert" tabindex="-1">{{ refusal }}</p>
        </template>
        <template v-if="bundles.length === 0">
            <p class="text-text-3">No module bundle is waiting.</p>
        </template>
        <template v-else>
            <ul class="flex flex-col gap-1">
                <template
                    v-for="bundle in bundles"
                    :key="`${bundle.module}@${bundle.digest}`"
                >
                    <li class="flex flex-wrap items-center gap-2">
                        <span
                            >{{ bundle.module }} {{ bundle.version }} ({{
                                bundle.digest.slice(0, 12)
                            }}):</span
                        >
                        <span>{{ bundle.rules.join(', ') }}</span>
                        <Button variant="bordered" :pending="pending.has(bundle.digest)" @click="approveBundle(bundle)">
                            Activate this bundle
                        </Button>
                    </li>
                </template>
            </ul>
        </template>
    </section>
</template>

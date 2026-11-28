// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import type { ProblemSummaryData } from '@/types/generated';
import ProblemPill from './ProblemPill.vue';

function summary(extra: Partial<ProblemSummaryData> = {}): ProblemSummaryData {
    return { errors: 0, warnings: 0, fixing: 0, fixingLabel: null, ...extra } as ProblemSummaryData;
}

function pill(props: { summary: ProblemSummaryData; pulse?: string; notice?: string }) {
    return mount(ProblemPill, { props: { pulse: '', notice: '', ping: false, ...props } });
}

describe('the Problems pill', () => {
    it('shows one warning in words', () => {
        expect(pill({ summary: summary({ warnings: 1 }) }).text()).toContain('1 · 1 warning');
    });

    it('shows errors and warnings together on one line, its mark the most severe', () => {
        const view = pill({ summary: summary({ errors: 5, warnings: 4 }) });

        expect(view.text()).toContain('9 · 5 errors, 4 warnings');
        expect(view.html()).toContain('text-danger');
    });

    it('names the repair while it waits, and the fix for its pulse', () => {
        expect(pill({ summary: summary({ fixing: 1, fixingLabel: 'Fixing build-2…' }) }).text()).toContain('Fixing build-2…');
        expect(pill({ summary: summary(), pulse: 'Fixed · build-2 runs 6.2.0 now' }).text()).toContain('Fixed · build-2');
    });

    it('is not there with nothing open, fixing or pulsing, and announces politely', () => {
        const view = pill({ summary: summary(), notice: 'New problem' });

        expect(view.find('[data-problem-pill]').exists()).toBe(false);
        expect(view.find('[aria-live="polite"]').text()).toBe('New problem');
    });
});

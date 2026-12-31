import { expect, it } from 'vitest';
import { format } from './format';

it('shows a price', () => expect(format(2)).toBe('€ 2'));

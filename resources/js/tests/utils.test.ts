import { describe, it, expect } from 'vitest';
import { cn } from '@/utils/cn';

describe('cn utility', () => {
    it('merges class names correctly', () => {
        const result = cn('px-4 py-2', 'bg-blue-600');
        expect(result).toContain('px-4');
        expect(result).toContain('py-2');
        expect(result).toContain('bg-blue-600');
    });

    it('handles Tailwind conflicts', () => {
        const result = cn('px-4', 'px-8');
        expect(result).toContain('px-8');
        expect(result).not.toContain('px-4 px-8');
    });

    it('handles conditional classes', () => {
        const condition = true;
        const result = cn(
            condition && 'bg-blue-600',
            !condition && 'bg-red-600',
        );
        expect(result).toContain('bg-blue-600');
        expect(result).not.toContain('bg-red-600');
    });
});

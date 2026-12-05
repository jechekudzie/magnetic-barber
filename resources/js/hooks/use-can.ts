import { usePage } from '@inertiajs/react';

/**
 * Answers the same question the route's `can:` middleware will answer.
 *
 * The permissions come from the server already resolved for the branch the
 * user is acting in, because roles here are held per branch. This is for
 * hiding things that would 403 anyway, never for securing them: the gate on
 * the route is the thing that does that.
 */
export function useCan(): (permission?: string) => boolean {
    const abilities = usePage().props.auth?.can;

    return (permission?: string): boolean => {
        if (permission === undefined) {
            return true;
        }

        return abilities?.[permission] === true;
    };
}

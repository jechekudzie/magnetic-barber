import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
    /** Key into the shared `counts` prop, rendered as a badge. */
    badge?: string;
    /**
     * The permission this item's route is gated on. Left out, the item shows
     * to anyone who can reach the admin at all.
     */
    permission?: string;
};

/**
 * A labelled run of nav items. The label is what somebody is doing, not the
 * table behind it, and a group whose every item is hidden renders nothing.
 */
export type NavGroup = {
    label: string;
    items: NavItem[];
};

import { Link } from '@inertiajs/react';
import {
    Banknote,
    BellRing,
    CalendarCheck,
    CalendarRange,
    FolderTree,
    Gem,
    Globe,
    LayoutGrid,
    MapPin,
    Scissors,
    Star,
    Tags,
    TrendingUp,
    UserSearch,
    Users,
    Wallet,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavGroup } from '@/types';

/**
 * Grouped by what somebody is doing, not by table name, and every item
 * carries the permission its route is gated on in routes/web.php.
 *
 * Those two things are the same list on purpose: a barber who opens the
 * admin should see the handful of pages that will actually load for him, not
 * fifteen links where eleven answer 403. The permission strings have to stay
 * in step with HandleInertiaRequests::NAV_PERMISSIONS, which is what the
 * server resolves and shares; a test asserts the two agree.
 */
const navGroups: NavGroup[] = [
    {
        label: 'The floor',
        items: [
            { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
            {
                title: 'Front desk',
                href: '/admin/desk',
                icon: UserSearch,
                permission: 'appointment.checkin',
            },
            {
                title: 'Bookings',
                href: '/admin/bookings',
                icon: CalendarCheck,
                permission: 'appointment.view.branch',
            },
            {
                title: 'Reminders',
                href: '/admin/reminders',
                icon: BellRing,
                badge: 'reminders',
                permission: 'client.view',
            },
        ],
    },
    {
        label: 'Money',
        items: [
            {
                title: 'Till',
                href: '/admin/till',
                icon: Banknote,
                badge: 'till',
                permission: 'payment.take',
            },
            {
                title: 'Earnings',
                href: '/admin/earnings',
                icon: TrendingUp,
                permission: 'staff.commission.view',
            },
            {
                title: 'Pricing',
                href: '/admin/pricing',
                icon: Wallet,
                permission: 'price.view',
            },
        ],
    },
    {
        label: 'What we sell',
        items: [
            {
                title: 'Services',
                href: '/admin/services',
                icon: Tags,
                permission: 'service.view',
            },
            {
                title: 'Categories',
                href: '/admin/categories',
                icon: FolderTree,
                permission: 'service.view',
            },
            {
                title: 'Style gallery',
                href: '/admin/styles',
                icon: Scissors,
                permission: 'service.view',
            },
            {
                title: 'Plans',
                href: '/admin/plans',
                icon: CalendarRange,
                permission: 'plan.manage',
            },
            {
                title: 'Loyalty',
                href: '/admin/loyalty',
                icon: Gem,
                permission: 'loyalty.view',
            },
        ],
    },
    {
        label: 'The shop',
        items: [
            {
                title: 'Team',
                href: '/admin/team',
                icon: Users,
                permission: 'staff.view',
            },
            {
                title: 'Reviews',
                href: '/admin/reviews',
                icon: Star,
                permission: 'review.view',
            },
            {
                title: 'Branches',
                href: '/admin/branches',
                icon: MapPin,
                permission: 'branch.view',
            },
        ],
    },
];

const footerNavItems = [{ title: 'View the site', href: '/', icon: Globe }];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain groups={navGroups} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}

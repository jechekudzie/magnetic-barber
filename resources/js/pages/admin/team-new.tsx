import { Head, router, useForm } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import { FormSection, SelectField, TextField } from '@/components/admin/form';
import { AdminPage } from '@/components/admin/page';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import type { Branch } from '@/types/catalog';

type Option = { value: string; label: string };

type NewMember = {
    name: string;
    phone: string;
    email: string;
    role: string;
    branch: string;
    password: string;
    commission_rate: string;
};

type Props = {
    branchContext: { current: Branch | null; available: Branch[] };
    branches: Option[];
    roles: Option[];
    defaultCommission: number;
    browserRoles: string[];
};

export default function TeamNew({
    branchContext,
    branches,
    roles,
    defaultCommission,
    browserRoles,
}: Props) {
    const form = useForm<NewMember>({
        name: '',
        phone: '',
        email: '',
        role: roles[0]?.value ?? 'barber',
        branch: branchContext.current?.slug ?? branches[0]?.value ?? '',
        password: '',
        commission_rate: String(defaultCommission),
    });

    // A barber signs into the app with their phone; a manager works the admin
    // in a browser and so must have an email. The server enforces this; the
    // hint just says so before they submit.
    const emailRequired = browserRoles.includes(form.data.role);
    const earnsCommission =
        form.data.role === 'barber' || form.data.role === 'aesthetician';

    return (
        <>
            <Head title="New team member" />

            <AdminPage
                title="New team member"
                lede="Create their account, set the branch they work at and the role they hold there."
            >
                <div className="grid gap-4 lg:grid-cols-2">
                    <FormSection title="Who they are">
                        <TextField
                            label="Full name"
                            required
                            value={form.data.name}
                            error={form.errors.name}
                            onChange={(value) => form.setData('name', value)}
                            placeholder="Blessing Ncube"
                        />
                        <TextField
                            label="Mobile number"
                            required
                            value={form.data.phone}
                            error={form.errors.phone}
                            onChange={(value) => form.setData('phone', value)}
                            placeholder="078 187 9820"
                            hint="How a barber signs into the app."
                        />
                        <TextField
                            label="Email"
                            type="email"
                            required={emailRequired}
                            value={form.data.email}
                            error={form.errors.email}
                            onChange={(value) => form.setData('email', value)}
                            placeholder="name@magneticbarber.co.zw"
                            hint={
                                emailRequired
                                    ? 'Required: this role signs into the admin in a browser.'
                                    : 'Optional for a barber — the phone number is enough.'
                            }
                        />
                    </FormSection>

                    <FormSection title="Where and what">
                        <SelectField
                            label="Role at this branch"
                            required
                            value={form.data.role}
                            error={form.errors.role}
                            onChange={(value) => form.setData('role', value)}
                            options={roles}
                        />
                        <SelectField
                            label="Branch"
                            required
                            value={form.data.branch}
                            error={form.errors.branch}
                            onChange={(value) => form.setData('branch', value)}
                            options={branches}
                        />
                        <TextField
                            label="Commission %"
                            type="number"
                            min="0"
                            max="100"
                            step="1"
                            value={form.data.commission_rate}
                            error={form.errors.commission_rate}
                            onChange={(value) =>
                                form.setData('commission_rate', value)
                            }
                            hint={
                                earnsCommission
                                    ? 'Share of every service they personally render.'
                                    : 'Only earned by barbers and aestheticians.'
                            }
                        />
                        <TextField
                            label="Password"
                            type="password"
                            required
                            value={form.data.password}
                            error={form.errors.password}
                            onChange={(value) =>
                                form.setData('password', value)
                            }
                            hint="At least 12 characters, with letters and numbers. Give it to them over a channel you trust."
                        />
                    </FormSection>
                </div>

                <div className="flex gap-3">
                    <Button
                        onClick={() => form.post('/admin/team')}
                        disabled={form.processing}
                    >
                        {form.processing && (
                            <Loader2
                                className="size-4 animate-spin"
                                aria-hidden="true"
                            />
                        )}
                        Add to the team
                    </Button>
                    <Button
                        variant="outline"
                        onClick={() => router.get('/admin/team')}
                    >
                        Cancel
                    </Button>
                </div>
            </AdminPage>
        </>
    );
}

TeamNew.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Team', href: '/admin/team' },
        { title: 'New', href: '/admin/team/new' },
    ],
};

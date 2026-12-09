import { Head } from '@inertiajs/react';
import {
    Car,
    Clock,
    Instagram,
    MapPin,
    MessageCircle,
    Phone,
} from 'lucide-react';
import { SiteLink } from '@/components/site/button';
import { PageHero } from '@/components/site/page-hero';
import { Container, Section } from '@/components/site/section';
import { StaffCard } from '@/components/site/staff-card';
import { dayName, friendlyTime, isProbablyOpenNow } from '@/lib/hours';
import type { Money, SiteShared, StaffMember } from '@/types/catalog';

type VisitProps = {
    site: SiteShared;
    team: StaffMember[];
    fromPrice: Money | null;
};

const WEEK = [1, 2, 3, 4, 5, 6, 0];

export default function Visit({ site, team, fromPrice }: VisitProps) {
    const branch = site.branch;

    if (!branch) {
        return (
            <Section>
                <p className="text-smoke">No branch is published yet.</p>
            </Section>
        );
    }

    const openNow = isProbablyOpenNow(branch);

    return (
        <>
            <Head title="Visit us">
                <meta
                    name="description"
                    content="Magnetic Barbershop, Devonshire House Room 6, corner Josiah Chinamano and Blackstone Avenue, Harare Avenues."
                />
            </Head>

            <PageHero image="/images/clients/cut-04.webp" focus="center 45%">
                <Container className="py-16 sm:py-20">
                    <p className="site-eyebrow mb-4">Find us</p>
                    <h1 className="site-display max-w-2xl text-4xl sm:text-5xl lg:text-6xl">
                        {branch.name}
                    </h1>
                    {branch.tagline && (
                        <p className="mt-3 text-lg text-gold">
                            {branch.tagline}
                        </p>
                    )}

                    <div className="mt-8 flex flex-wrap items-center gap-4">
                        <span className="site-panel inline-flex items-center gap-2.5 px-4 py-2 text-sm">
                            <span
                                className={
                                    openNow
                                        ? 'size-2 rounded-full bg-go'
                                        : 'size-2 rounded-full bg-smoke'
                                }
                                aria-hidden="true"
                            />
                            {openNow ? 'Open now' : 'Closed now'}
                        </span>
                        {fromPrice && (
                            <span className="text-sm text-smoke">
                                Cuts from{' '}
                                <span className="font-semibold text-gold">
                                    {fromPrice.formatted}
                                </span>
                            </span>
                        )}
                        {branch.chair_count > 0 && (
                            <span className="text-sm text-smoke">
                                {branch.chair_count} chairs
                            </span>
                        )}
                    </div>
                </Container>
            </PageHero>

            <Section>
                <div className="grid gap-6 lg:grid-cols-3">
                    {/* Address */}
                    <article className="site-panel p-6 sm:p-7">
                        <span className="mb-5 inline-flex size-11 items-center justify-center rounded-full bg-gold/12 text-gold">
                            <MapPin className="size-5" aria-hidden="true" />
                        </span>
                        <h2 className="site-display text-2xl">The shop</h2>
                        <address className="mt-3 text-sm leading-relaxed text-smoke not-italic">
                            {branch.address.line}
                            <br />
                            {branch.address.area}
                            <br />
                            {branch.address.city}
                        </address>
                        {branch.address.directions_note && (
                            <p className="mt-4 border-t border-bone/8 pt-4 text-sm leading-relaxed text-bone/75">
                                {branch.address.directions_note}
                            </p>
                        )}
                        {branch.address.map_url && (
                            <SiteLink
                                href={branch.address.map_url}
                                variant="outline"
                                size="sm"
                                external
                                className="mt-5"
                            >
                                Open in Maps
                            </SiteLink>
                        )}
                    </article>

                    {/* Hours */}
                    <article className="site-panel p-6 sm:p-7">
                        <span className="mb-5 inline-flex size-11 items-center justify-center rounded-full bg-gold/12 text-gold">
                            <Clock className="size-5" aria-hidden="true" />
                        </span>
                        <h2 className="site-display text-2xl">Hours</h2>
                        <dl className="mt-4 space-y-2">
                            {WEEK.map((day) => {
                                const open =
                                    branch.hours.days_open.includes(day);

                                return (
                                    <div
                                        key={day}
                                        className="flex justify-between gap-4 text-sm"
                                    >
                                        <dt className="text-bone/85">
                                            {dayName(day)}
                                        </dt>
                                        <dd
                                            className={
                                                open
                                                    ? 'text-smoke tabular-nums'
                                                    : 'text-smoke/50'
                                            }
                                        >
                                            {open
                                                ? `${friendlyTime(branch.hours.opens_at)} – ${friendlyTime(branch.hours.closes_at)}`
                                                : 'Closed'}
                                        </dd>
                                    </div>
                                );
                            })}
                        </dl>
                    </article>

                    {/* Reach us */}
                    <article className="site-panel p-6 sm:p-7">
                        <span className="mb-5 inline-flex size-11 items-center justify-center rounded-full bg-gold/12 text-gold">
                            <MessageCircle
                                className="size-5"
                                aria-hidden="true"
                            />
                        </span>
                        <h2 className="site-display text-2xl">Reach us</h2>
                        <ul className="mt-4 space-y-3 text-sm">
                            {branch.phone && (
                                <li>
                                    <a
                                        href={`tel:${branch.phone}`}
                                        className="inline-flex items-center gap-2.5 text-bone/85 transition-colors hover:text-gold"
                                    >
                                        <Phone
                                            className="size-4 text-gold"
                                            aria-hidden="true"
                                        />
                                        {branch.phone_display ?? branch.phone}
                                    </a>
                                </li>
                            )}
                            {branch.whatsapp_link && (
                                <li>
                                    <a
                                        href={branch.whatsapp_link}
                                        target="_blank"
                                        rel="noreferrer noopener"
                                        className="inline-flex items-center gap-2.5 text-bone/85 transition-colors hover:text-gold"
                                    >
                                        <MessageCircle
                                            className="size-4 text-gold"
                                            aria-hidden="true"
                                        />
                                        WhatsApp us
                                    </a>
                                </li>
                            )}
                            {site.instagram_url && (
                                <li>
                                    <a
                                        href={site.instagram_url}
                                        target="_blank"
                                        rel="noreferrer noopener"
                                        className="inline-flex items-center gap-2.5 text-bone/85 transition-colors hover:text-gold"
                                    >
                                        <Instagram
                                            className="size-4 text-gold"
                                            aria-hidden="true"
                                        />
                                        Instagram
                                    </a>
                                </li>
                            )}
                        </ul>

                        {branch.house_call_enabled && (
                            <p className="mt-5 flex gap-2.5 border-t border-bone/8 pt-5 text-sm leading-relaxed text-smoke">
                                <Car
                                    className="mt-0.5 size-4 shrink-0 text-gold"
                                    aria-hidden="true"
                                />
                                House calls within {branch.house_call_radius_km}{' '}
                                km. Travel fee is shown before you confirm.
                            </p>
                        )}
                    </article>
                </div>
            </Section>

            {team.length > 0 && (
                <Section
                    className="bg-panel/30"
                    eyebrow="The chairs"
                    title="Who is cutting here"
                >
                    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        {team.map((member) => (
                            <StaffCard key={member.slug} member={member} />
                        ))}
                    </div>
                </Section>
            )}
        </>
    );
}

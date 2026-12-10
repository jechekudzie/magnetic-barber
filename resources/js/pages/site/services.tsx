import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { SiteLink } from '@/components/site/button';
import { PageHero } from '@/components/site/page-hero';
import { PriceRow } from '@/components/site/price-row';
import { Container, Section } from '@/components/site/section';
import { cn } from '@/lib/utils';
import type { Audience, ServiceCategory, SiteShared } from '@/types/catalog';

type ServicesProps = {
    site: SiteShared;
    categories: ServiceCategory[];
    /** The house-call card: its own menu and prices, all in. */
    houseCallCategories: ServiceCategory[];
};

type CardKey = Audience | 'house';

/**
 * The shop hands out two cards, and they charge differently for the same job
 * — a dye is $10 on the men's and $15 on the ladies'. One merged list is
 * therefore wrong rather than merely long: it shows two dyes at two prices
 * with nothing to say which is yours. The app splits them the same way.
 */
const CARDS: Array<{ key: CardKey; label: string }> = [
    { key: 'men', label: "Men's" },
    { key: 'women', label: 'Ladies' },
];

/**
 * The house-call card is a third menu, not a surcharge on the other two:
 * a standard cut is $40 at the door, and it prices kids' combinations the
 * shop card does not have. It reads Men, Ladies, Kids like the printed card.
 */
const HOUSE_GROUPS: Array<{ key: Audience; label: string }> = [
    { key: 'men', label: 'Men' },
    { key: 'women', label: 'Ladies' },
    { key: 'kids', label: 'Kids' },
];

export default function Services({
    site,
    categories,
    houseCallCategories,
}: ServicesProps) {
    const [card, setCard] = useState<CardKey>('men');
    const [active, setActive] = useState<string>('all');
    const branch = site.branch;

    const cards =
        houseCallCategories.length > 0
            ? [...CARDS, { key: 'house' as const, label: 'House calls' }]
            : CARDS;
    const onHouseCard = card === 'house';

    const houseGroups = HOUSE_GROUPS.map((group) => ({
        ...group,
        services: houseCallCategories
            .flatMap((category) => category.services ?? [])
            .filter((service) => service.audience === group.key),
    })).filter((group) => group.services.length > 0);

    // The chosen card, anything priced the same on both, and the kids cut,
    // which the shop prints on the men's card.
    const onThisCard = (audience: Audience): boolean =>
        audience === card ||
        audience === 'unisex' ||
        (audience === 'kids' && card === 'men');

    const forCard = categories
        .map((category) => ({
            ...category,
            services: (category.services ?? []).filter((service) =>
                onThisCard(service.audience),
            ),
        }))
        .filter((category) => category.services.length > 0);

    const visible =
        active === 'all'
            ? forCard
            : forCard.filter((category) => category.slug === active);

    return (
        <>
            <Head title="Services and prices">
                <meta
                    name="description"
                    content="The full Magnetic Barbershop price list: cuts, beards, wash and steam, colour, facials and house calls."
                />
            </Head>

            <PageHero image="/images/clients/cut-03.webp" focus="center 40%">
                <Container className="py-16 sm:py-20">
                    <p className="site-eyebrow mb-4">
                        The men's and ladies' price cards
                    </p>
                    <h1 className="site-display max-w-2xl text-4xl sm:text-5xl lg:text-6xl">
                        Prices, in full, before you sit down.
                    </h1>
                    <p className="mt-5 max-w-xl leading-relaxed text-smoke">
                        {branch
                            ? `Showing ${branch.name}. Prices and times are set per branch and update here the moment they change.`
                            : 'Prices are set per branch and update here the moment they change.'}
                    </p>
                </Container>
            </PageHero>

            {categories.length === 0 ? (
                <Section>
                    <p className="text-smoke">
                        The price list for this branch is not published yet.
                    </p>
                </Section>
            ) : (
                <Section>
                    {/* Category filter. Scrolls sideways on a phone rather
                        than wrapping into a wall of chips. */}
                    {/* Which card first, because it changes the prices
                        underneath and not merely what is listed. */}
                    <div
                        role="tablist"
                        aria-label="Price card"
                        className="mb-8 flex max-w-md rounded-full border border-bone/8 bg-panel p-1"
                    >
                        {cards.map((option) => (
                            <button
                                key={option.key}
                                type="button"
                                role="tab"
                                aria-selected={card === option.key}
                                onClick={() => {
                                    setCard(option.key);
                                    setActive('all');
                                }}
                                className={cn(
                                    'flex-1 rounded-full px-5 py-2.5 text-sm font-semibold transition-colors',
                                    card === option.key
                                        ? 'bg-gold text-ink'
                                        : 'text-smoke hover:text-gold',
                                )}
                            >
                                {option.label}
                            </button>
                        ))}
                    </div>

                    {onHouseCard ? (
                        <div className="space-y-12">
                            <p className="max-w-xl text-smoke">
                                We come to you. These prices are all in: the
                                trip is included, so what you see is what you
                                pay.
                            </p>
                            {houseGroups.map((group) => (
                                <div key={group.key}>
                                    <h2 className="site-display mb-5 text-2xl sm:text-3xl">
                                        {group.label}
                                    </h2>
                                    <ul className="site-panel px-5 sm:px-7">
                                        {group.services.map((service) => (
                                            <PriceRow
                                                key={service.slug}
                                                service={service}
                                            />
                                        ))}
                                    </ul>
                                </div>
                            ))}
                        </div>
                    ) : (
                        <>
                            <div className="-mx-5 mb-10 scrollbar-none flex gap-2 overflow-x-auto px-5 sm:mx-0 sm:flex-wrap sm:px-0">
                                <FilterChip
                                    label="Everything"
                                    active={active === 'all'}
                                    onClick={() => setActive('all')}
                                />
                                {forCard.map((category) => (
                                    <FilterChip
                                        key={category.slug}
                                        label={category.name}
                                        active={active === category.slug}
                                        onClick={() => setActive(category.slug)}
                                    />
                                ))}
                            </div>

                            <div className="space-y-12">
                                {visible.map((category) => (
                                    <div key={category.slug}>
                                        <div className="mb-5">
                                            <h2 className="site-display text-2xl sm:text-3xl">
                                                {category.name}
                                            </h2>
                                            {category.tagline && (
                                                <p className="mt-1.5 text-sm text-smoke">
                                                    {category.tagline}
                                                </p>
                                            )}
                                        </div>
                                        <ul className="site-panel px-5 sm:px-7">
                                            {(category.services ?? []).map(
                                                (service) => (
                                                    <PriceRow
                                                        key={service.slug}
                                                        service={service}
                                                    />
                                                ),
                                            )}
                                        </ul>
                                    </div>
                                ))}
                            </div>
                        </>
                    )}

                    <div className="site-panel mt-12 flex flex-col items-start gap-5 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
                        <div>
                            <h2 className="site-display text-2xl">
                                Ready when you are.
                            </h2>
                            <p className="mt-1.5 text-sm text-smoke">
                                Book a chair, or message us and we will sort it.
                            </p>
                        </div>
                        <SiteLink href="/book" size="lg">
                            Book a chair
                        </SiteLink>
                    </div>
                </Section>
            )}
        </>
    );
}

function FilterChip({
    label,
    active,
    onClick,
}: {
    label: string;
    active: boolean;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={active}
            className={cn(
                'shrink-0 rounded-full border px-4 py-2 text-sm font-medium whitespace-nowrap transition-colors',
                active
                    ? 'border-gold bg-gold text-ink'
                    : 'border-bone/15 text-bone/75 hover:border-gold/50 hover:text-gold',
            )}
        >
            {label}
        </button>
    );
}

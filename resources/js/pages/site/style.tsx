import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Clock, Scissors } from 'lucide-react';
import { useState } from 'react';
import { SiteLink } from '@/components/site/button';
import { Container, Section } from '@/components/site/section';
import { StyleCard } from '@/components/site/style-card';
import { cn } from '@/lib/utils';
import type { SiteShared, Style } from '@/types/catalog';

type StyleProps = {
    site: SiteShared;
    style: Style;
    related: Style[];
};

/**
 * The cut from every angle on file: one large photo, and a row of the other
 * angles to switch between. A style with only a cover shows just the cover.
 */
function StyleViews({ style }: { style: Style }) {
    const [active, setActive] = useState(0);
    const current = style.views[active] ?? style.views[0];

    if (!current) {
        return (
            <div className="site-panel overflow-hidden bg-panel-alt">
                <div
                    className="site-glow flex aspect-4/5 w-full items-center justify-center"
                    aria-hidden="true"
                >
                    <Scissors className="size-20 text-gold/25" />
                </div>
            </div>
        );
    }

    return (
        <div>
            <div className="site-panel relative overflow-hidden bg-panel-alt">
                <img
                    src={current.url}
                    alt={`${style.name}, ${current.label.toLowerCase()}`}
                    className="aspect-4/5 w-full object-cover"
                />
                {style.views.length > 1 && (
                    <span className="absolute bottom-3 left-3 rounded-full bg-ink/80 px-3 py-1 text-xs font-semibold tracking-wide text-bone uppercase">
                        {current.label}
                    </span>
                )}
            </div>

            {style.views.length > 1 && (
                <div
                    className="mt-3 grid grid-cols-4 gap-3"
                    role="group"
                    aria-label="Angles of this cut"
                >
                    {style.views.map((view, index) => (
                        <button
                            key={view.view}
                            type="button"
                            onClick={() => setActive(index)}
                            aria-pressed={index === active}
                            className={cn(
                                'site-panel overflow-hidden border-2 transition-colors',
                                index === active
                                    ? 'border-gold'
                                    : 'border-transparent hover:border-bone/30',
                            )}
                        >
                            <img
                                src={view.url}
                                alt=""
                                loading="lazy"
                                className="aspect-square w-full object-cover object-top"
                            />
                            <span className="block py-1.5 text-[0.65rem] font-semibold tracking-wide text-smoke uppercase">
                                {view.label}
                            </span>
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
}

export default function StyleDetail({ site, style, related }: StyleProps) {
    const price = style.service?.price;

    return (
        <>
            <Head title={`${style.code} ${style.name}`}>
                <meta
                    name="description"
                    content={
                        style.description ??
                        `${style.name} at Magnetic Barbershop.`
                    }
                />
            </Head>

            <Container className="pt-8">
                <Link
                    href="/styles"
                    className="inline-flex items-center gap-2 text-sm text-smoke transition-colors hover:text-gold"
                >
                    <ArrowLeft className="size-4" aria-hidden="true" />
                    All styles
                </Link>
            </Container>

            <Section className="pt-8">
                <div className="grid gap-10 lg:grid-cols-2">
                    <StyleViews style={style} />

                    <div>
                        <span className="site-display inline-flex rounded-full bg-gold px-3 py-1 text-sm text-ink tabular-nums">
                            {style.code}
                        </span>

                        <h1 className="site-display mt-5 text-4xl sm:text-5xl">
                            {style.name}
                        </h1>

                        {style.description && (
                            <p className="mt-5 text-lg leading-relaxed text-smoke">
                                {style.description}
                            </p>
                        )}

                        <dl className="mt-8 grid gap-5 border-y border-bone/8 py-6 sm:grid-cols-2">
                            {style.typical_duration_minutes && (
                                <div>
                                    <dt className="text-xs tracking-wide text-smoke uppercase">
                                        Usually takes
                                    </dt>
                                    <dd className="site-display mt-1 flex items-center gap-2 text-xl">
                                        <Clock
                                            className="size-4 text-gold"
                                            aria-hidden="true"
                                        />
                                        {style.typical_duration_minutes} min
                                    </dd>
                                </div>
                            )}
                            {price && (
                                <div>
                                    <dt className="text-xs tracking-wide text-smoke uppercase">
                                        {site.branch
                                            ? `From, at ${site.branch.name}`
                                            : 'From'}
                                    </dt>
                                    <dd className="site-display mt-1 text-xl text-gold">
                                        {price.formatted}
                                    </dd>
                                </div>
                            )}
                            {style.gender_label && (
                                <div>
                                    <dt className="text-xs tracking-wide text-smoke uppercase">
                                        Suits
                                    </dt>
                                    <dd className="mt-1 text-xl">
                                        {style.gender_label}
                                    </dd>
                                </div>
                            )}
                            {style.hair_type_tag.length > 0 && (
                                <div>
                                    <dt className="text-xs tracking-wide text-smoke uppercase">
                                        Hair type
                                    </dt>
                                    <dd className="mt-2 flex flex-wrap gap-1.5">
                                        {style.hair_type_tag.map((type) => (
                                            <span
                                                key={type}
                                                className="rounded-full border border-bone/12 px-2.5 py-1 text-xs text-bone/75"
                                            >
                                                {type}
                                            </span>
                                        ))}
                                    </dd>
                                </div>
                            )}
                        </dl>

                        {style.service && (
                            <p className="mt-6 text-sm text-smoke">
                                Booked as{' '}
                                <span className="font-medium text-bone">
                                    {style.service.name}
                                </span>
                                .
                            </p>
                        )}

                        <div className="mt-8 flex flex-wrap gap-3">
                            <SiteLink
                                href={`/book?style=${style.id}`}
                                size="lg"
                            >
                                Book this cut
                            </SiteLink>
                            {site.whatsapp_link && (
                                <SiteLink
                                    href={`${site.whatsapp_link}?text=${encodeURIComponent(`Hi Magnetic, I would like number ${style.code}, the ${style.name}.`)}`}
                                    variant="outline"
                                    size="lg"
                                    external
                                >
                                    Ask on WhatsApp
                                </SiteLink>
                            )}
                        </div>
                    </div>
                </div>
            </Section>

            {related.length > 0 && (
                <Section
                    className="bg-panel/30"
                    eyebrow="More from the gallery"
                    title="Other cuts"
                >
                    <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                        {related.map((item) => (
                            <StyleCard key={item.slug} style={item} />
                        ))}
                    </div>
                </Section>
            )}
        </>
    );
}

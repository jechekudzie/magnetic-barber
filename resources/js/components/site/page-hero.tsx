import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type PageHeroProps = {
    /** A photo the shop owns. Portrait shots work: it fills the right side. */
    image: string;
    /** CSS object-position, so a face or the logo wall stays in frame. */
    focus?: string;
    className?: string;
    children: ReactNode;
};

/**
 * The header band at the top of each inner page: the page's own words on the
 * left, a photo from the shop fading in on the right.
 *
 * The photos are ~900px portrait phone shots, so on wide screens they sit in
 * the right part of the band rather than stretching edge to edge, where they
 * would go soft. On a phone the text sits over the whole photo, so it is
 * dimmed further to keep the words readable.
 */
export function PageHero({
    image,
    focus = 'center 30%',
    className,
    children,
}: PageHeroProps) {
    return (
        <section
            className={cn(
                'bg-ink border-bone/8 relative isolate overflow-hidden border-b',
                className,
            )}
        >
            <img
                src={image}
                alt=""
                aria-hidden="true"
                decoding="async"
                fetchPriority="high"
                className="absolute inset-y-0 right-0 -z-20 h-full w-full object-cover opacity-50 lg:w-[55%] lg:opacity-90"
                style={{
                    objectPosition: focus,
                    // Fades the photo's left edge into the panel so there is
                    // no hard seam where it starts.
                    maskImage:
                        'linear-gradient(to right, transparent, black 45%)',
                    WebkitMaskImage:
                        'linear-gradient(to right, transparent, black 45%)',
                }}
            />
            <div
                aria-hidden="true"
                className="from-ink via-ink/85 to-ink/40 lg:via-ink/75 absolute inset-0 -z-10 bg-gradient-to-r lg:to-transparent"
            />
            <div
                aria-hidden="true"
                className="from-ink absolute inset-x-0 bottom-0 -z-10 h-20 bg-gradient-to-t to-transparent"
            />
            {children}
        </section>
    );
}

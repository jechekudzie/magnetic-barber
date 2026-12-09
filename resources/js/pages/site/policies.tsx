import { Head } from '@inertiajs/react';
import { Container } from '@/components/site/section';
import { LegalHeader } from '@/components/site/legal';
import type { SiteShared } from '@/types/catalog';

type PolicyDocument = {
    slug: string;
    title: string;
    summary: string;
    view_url: string;
    download_url: string;
};

type PoliciesProps = {
    site: SiteShared;
    documents: PolicyDocument[];
};

/** A small inline icon set, so the cards need no icon dependency. */
function ReadIcon() {
    return (
        <svg
            viewBox="0 0 24 24"
            className="size-4"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M4 5a2 2 0 0 1 2-2h7l5 5v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2z" />
            <path d="M13 3v5h5" />
        </svg>
    );
}

function DownloadIcon() {
    return (
        <svg
            viewBox="0 0 24 24"
            className="size-4"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M12 3v12m0 0 4-4m-4 4-4-4" />
            <path d="M5 21h14" />
        </svg>
    );
}

export default function Policies({ documents }: PoliciesProps) {
    return (
        <>
            <Head title="Policies">
                <meta
                    name="description"
                    content="Magnetic Barbershop's policies — privacy, terms, cookies, payment and refunds, data deletion and accessibility. Read them here or download the PDF."
                />
            </Head>

            <LegalHeader
                eyebrow="Policies"
                title="Everything in writing."
                lede="Our policies, in plain language and on the shop's letterhead. Read any of them here, or download the PDF to keep."
                updated="9 December 2026"
            />

            <Container className="py-14 sm:py-20">
                <div className="grid gap-5 sm:grid-cols-2">
                    {documents.map((doc) => (
                        <article
                            key={doc.slug}
                            className="flex flex-col rounded-2xl border border-bone/8 bg-panel p-6 transition-colors hover:border-gold/40"
                        >
                            <h2 className="site-display text-xl sm:text-2xl">
                                {doc.title}
                            </h2>
                            <p className="mt-3 flex-1 leading-relaxed text-smoke">
                                {doc.summary}
                            </p>

                            <div className="mt-6 flex flex-wrap items-center gap-3">
                                <a
                                    href={doc.view_url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex items-center gap-2 rounded-full bg-gold px-4 py-2 text-sm font-semibold text-ink transition-opacity hover:opacity-90"
                                >
                                    <ReadIcon />
                                    Read
                                </a>
                                <a
                                    href={doc.download_url}
                                    className="inline-flex items-center gap-2 rounded-full border border-bone/15 px-4 py-2 text-sm font-semibold text-bone transition-colors hover:border-gold/40 hover:text-gold"
                                >
                                    <DownloadIcon />
                                    Download PDF
                                </a>
                            </div>
                        </article>
                    ))}
                </div>
            </Container>
        </>
    );
}

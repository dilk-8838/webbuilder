<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Str;

class SiteTemplates
{
    /** @return array<string, string> */
    public static function sectionLabels(): array
    {
        return [
            'navbar' => 'Navigation',
            'hero' => 'Hero',
            'features' => 'Features',
            'testimonials' => 'Testimonials',
            'pricing' => 'Pricing',
            'faq' => 'FAQ',
            'contact' => 'Contact Form',
            'cta' => 'Call to Action',
            'footer' => 'Footer',
        ];
    }

    /** @return array<string, list<string>> */
    public static function sectionVariants(): array
    {
        return [
            'navbar' => ['simple', 'centered'],
            'hero' => ['split', 'centered', 'minimal'],
            'features' => ['grid-3', 'alternating'],
            'testimonials' => ['cards', 'spotlight'],
            'pricing' => ['tiers-3', 'simple'],
            'faq' => ['accordion', 'two-column'],
            'contact' => ['split-form', 'compact'],
            'cta' => ['banner', 'card'],
            'footer' => ['columns', 'minimal'],
        ];
    }

    public static function makeSectionId(string $type): string
    {
        return $type.'-'.Str::lower(Str::random(6));
    }

    /** @return list<array{id: string, name: string, tagline: string, presetId: string}> */
    public static function catalog(): array
    {
        return [
            [
                'id' => 'saas',
                'name' => 'Product Landing',
                'tagline' => 'Software, waitlists, and digital services.',
                'presetId' => 'nordic-slate',
            ],
            [
                'id' => 'portfolio',
                'name' => 'Personal Portfolio',
                'tagline' => 'Designers, developers, writers, and consultants.',
                'presetId' => 'atelier-paper',
            ],
            [
                'id' => 'local-business',
                'name' => 'Local Business',
                'tagline' => 'Cafes, clinics, studios, salons, and trades.',
                'presetId' => 'terracotta-studio',
            ],
            [
                'id' => 'event',
                'name' => 'Event & Workshop',
                'tagline' => 'Meetups, launches, cohorts, and live sessions.',
                'presetId' => 'obsidian-draft',
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function defaultSection(string $type, string $brand = 'Your Brand'): array
    {
        $id = self::makeSectionId($type);
        $year = date('Y');

        return match ($type) {
            'navbar' => [
                'id' => $id,
                'type' => 'navbar',
                'variant' => 'simple',
                'props' => [
                    'brand' => $brand,
                    'links' => [
                        ['label' => 'Features', 'href' => '#features'],
                        ['label' => 'Pricing', 'href' => '#pricing'],
                        ['label' => 'FAQ', 'href' => '#faq'],
                    ],
                    'ctaLabel' => 'Contact',
                    'ctaHref' => '#contact',
                ],
            ],
            'hero' => [
                'id' => $id,
                'type' => 'hero',
                'variant' => 'split',
                'props' => [
                    'headline' => "{$brand}, built to turn visits into action.",
                    'subheadline' => 'Explain what you offer clearly in one short sentence and guide visitors to the next step.',
                    'primaryCtaLabel' => 'Get started',
                    'primaryCtaHref' => '#contact',
                    'secondaryCtaLabel' => 'Learn more',
                    'secondaryCtaHref' => '#features',
                    'imageUrl' => '',
                    'imageAlt' => "{$brand} overview",
                ],
            ],
            'features' => [
                'id' => $id,
                'type' => 'features',
                'variant' => 'grid-3',
                'props' => [
                    'heading' => 'Why people choose us',
                    'subheading' => 'Straightforward outcomes without unnecessary complexity.',
                    'items' => [
                        ['title' => 'Fast turnaround', 'description' => 'Launch quickly with a clear process from first call to delivery.'],
                        ['title' => 'Transparent scope', 'description' => 'Know exactly what is included, when it arrives, and what it costs.'],
                        ['title' => 'Built to last', 'description' => 'Reliable quality that holds up as your needs grow.'],
                    ],
                ],
            ],
            'testimonials' => [
                'id' => $id,
                'type' => 'testimonials',
                'variant' => 'cards',
                'props' => [
                    'heading' => 'Trusted by customers',
                    'items' => [
                        ['quote' => 'Clear communication from start to finish and results in the first week.', 'author' => 'Maya Patel', 'role' => 'Founder, Northline'],
                        ['quote' => 'Replaced three separate tools and saved our team hours every week.', 'author' => 'Daniel Cho', 'role' => 'Operations Lead'],
                    ],
                ],
            ],
            'pricing' => [
                'id' => $id,
                'type' => 'pricing',
                'variant' => 'tiers-3',
                'props' => [
                    'heading' => 'Simple pricing',
                    'subheading' => 'Start small and upgrade when your needs expand.',
                    'tiers' => [
                        [
                            'name' => 'Starter',
                            'price' => '$19/mo',
                            'description' => 'Essentials to get off the ground.',
                            'features' => ['Core setup included', 'Email support', 'Export anytime'],
                            'ctaLabel' => 'Start Starter',
                            'ctaHref' => '#contact',
                            'highlighted' => false,
                        ],
                        [
                            'name' => 'Growth',
                            'price' => '$49/mo',
                            'description' => 'Best for active teams.',
                            'features' => ['Everything in Starter', 'Priority turnaround', 'Custom domain'],
                            'ctaLabel' => 'Start Growth',
                            'ctaHref' => '#contact',
                            'highlighted' => true,
                        ],
                        [
                            'name' => 'Studio',
                            'price' => '$129/mo',
                            'description' => 'Dedicated support and scale.',
                            'features' => ['Everything in Growth', 'Onboarding session', 'Multi-site controls'],
                            'ctaLabel' => 'Talk to us',
                            'ctaHref' => '#contact',
                            'highlighted' => false,
                        ],
                    ],
                ],
            ],
            'faq' => [
                'id' => $id,
                'type' => 'faq',
                'variant' => 'accordion',
                'props' => [
                    'heading' => 'Common questions',
                    'items' => [
                        ['question' => 'How quickly can we get started?', 'answer' => 'Most customers launch their first version the same day.'],
                        ['question' => 'Can I update content myself later?', 'answer' => 'Yes. Every heading, button, image, and section stays editable.'],
                        ['question' => 'What if I want to switch plans?', 'answer' => 'Change or cancel at any time with no lock-in fees.'],
                    ],
                ],
            ],
            'contact' => [
                'id' => $id,
                'type' => 'contact',
                'variant' => 'split-form',
                'props' => [
                    'heading' => 'Get in touch',
                    'subheading' => 'Send a short note and we will reply within one business day.',
                    'email' => 'hello@example.com',
                    'location' => 'Remote & Worldwide',
                    'submitLabel' => 'Send message',
                ],
            ],
            'cta' => [
                'id' => $id,
                'type' => 'cta',
                'variant' => 'banner',
                'props' => [
                    'heading' => 'Ready to take the next step?',
                    'subheading' => 'Start in minutes and keep full control over every detail.',
                    'buttonLabel' => 'Get started',
                    'buttonHref' => '#contact',
                ],
            ],
            default => [
                'id' => $id,
                'type' => 'footer',
                'variant' => 'columns',
                'props' => [
                    'brand' => $brand,
                    'tagline' => 'Clear, fast, and built with care.',
                    'links' => [
                        ['label' => 'Features', 'href' => '#features'],
                        ['label' => 'Pricing', 'href' => '#pricing'],
                        ['label' => 'Contact', 'href' => '#contact'],
                    ],
                    'copyright' => "© {$year} {$brand}. All rights reserved.",
                ],
            ],
        };
    }

    /** @return array<string, mixed> */
    public static function build(string $category): array
    {
        return match ($category) {
            'portfolio' => [
                'version' => 1,
                'siteName' => 'Aarav Mehta',
                'category' => 'portfolio',
                'seo' => [
                    'title' => 'Aarav Mehta — Product Designer & Frontend Builder',
                    'description' => 'Independent designer helping early-stage teams ship clear interfaces and fast marketing sites.',
                ],
                'theme' => ThemePresets::getTokens('atelier-paper'),
                'pages' => [[
                    'id' => 'home',
                    'path' => '/',
                    'title' => 'Home',
                    'sections' => [
                        [
                            'id' => 'nav-1',
                            'type' => 'navbar',
                            'variant' => 'simple',
                            'props' => [
                                'brand' => 'Aarav Mehta',
                                'links' => [
                                    ['label' => 'Work', 'href' => '#features'],
                                    ['label' => 'Notes', 'href' => '#testimonials'],
                                    ['label' => 'Contact', 'href' => '#contact'],
                                ],
                                'ctaLabel' => 'Book a call',
                                'ctaHref' => '#contact',
                            ],
                        ],
                        [
                            'id' => 'hero-1',
                            'type' => 'hero',
                            'variant' => 'minimal',
                            'props' => [
                                'headline' => 'Designing clear web products that earn trust on the first scroll.',
                                'subheadline' => 'Independent product designer and frontend engineer partnering with founders on launches, redesigns, and design systems.',
                                'primaryCtaLabel' => 'Start a project',
                                'primaryCtaHref' => '#contact',
                                'secondaryCtaLabel' => 'Selected work',
                                'secondaryCtaHref' => '#features',
                                'imageUrl' => '',
                                'imageAlt' => 'Selected interface work',
                            ],
                        ],
                        [
                            'id' => 'features-1',
                            'type' => 'features',
                            'variant' => 'alternating',
                            'props' => [
                                'heading' => 'Selected projects',
                                'subheading' => 'Recent product launches and focused two-week sprints.',
                                'items' => [
                                    ['title' => 'Kova Finance — Web onboarding redesign', 'description' => 'Simplified a 9-step signup into 3 clear screens, raising completed accounts by 34%.'],
                                    ['title' => 'Fieldbook — Component library', 'description' => 'Built 42 accessible UI blocks shared across marketing pages and the customer dashboard.'],
                                    ['title' => 'Harbor Health — Appointment flow', 'description' => 'Reworked mobile booking so patients pick a doctor and confirm in under 40 seconds.'],
                                ],
                            ],
                        ],
                        [
                            'id' => 'testimonials-1',
                            'type' => 'testimonials',
                            'variant' => 'spotlight',
                            'props' => [
                                'heading' => 'Kind words from founders',
                                'items' => [
                                    ['quote' => 'Aarav turned a messy prototype into a site our investors and customers immediately understood.', 'author' => 'Hannah Lind', 'role' => 'CEO, Fieldbook'],
                                ],
                            ],
                        ],
                        [
                            'id' => 'cta-1',
                            'type' => 'cta',
                            'variant' => 'card',
                            'props' => [
                                'heading' => 'Available for one sprint next month',
                                'subheading' => 'Share your timeline and goals — I reply to every inquiry within 24 hours.',
                                'buttonLabel' => 'Get in touch',
                                'buttonHref' => '#contact',
                            ],
                        ],
                        [
                            'id' => 'contact-1',
                            'type' => 'contact',
                            'variant' => 'compact',
                            'props' => [
                                'heading' => 'Say hello',
                                'subheading' => 'Tell me briefly what you are building.',
                                'email' => 'aarav@example.com',
                                'location' => 'Bengaluru · Working globally',
                                'submitLabel' => 'Send note',
                            ],
                        ],
                        [
                            'id' => 'footer-1',
                            'type' => 'footer',
                            'variant' => 'minimal',
                            'props' => [
                                'brand' => 'Aarav Mehta',
                                'tagline' => 'Design & frontend engineering.',
                                'links' => [
                                    ['label' => 'Work', 'href' => '#features'],
                                    ['label' => 'Contact', 'href' => '#contact'],
                                ],
                                'copyright' => '© 2026 Aarav Mehta.',
                            ],
                        ],
                    ],
                ]],
            ],
            'local-business' => [
                'version' => 1,
                'siteName' => 'Bramble Bakery',
                'category' => 'local-business',
                'seo' => [
                    'title' => 'Bramble Bakery — Neighborhood sourdough & morning coffee',
                    'description' => 'Fresh naturally leavened loaves, seasonal pastries, and espresso baked daily on Oak Street.',
                ],
                'theme' => ThemePresets::getTokens('terracotta-studio'),
                'pages' => [[
                    'id' => 'home',
                    'path' => '/',
                    'title' => 'Home',
                    'sections' => [
                        [
                            'id' => 'nav-1',
                            'type' => 'navbar',
                            'variant' => 'centered',
                            'props' => [
                                'brand' => 'Bramble Bakery',
                                'links' => [
                                    ['label' => 'Menu', 'href' => '#features'],
                                    ['label' => 'Hours', 'href' => '#faq'],
                                    ['label' => 'Visit', 'href' => '#contact'],
                                ],
                                'ctaLabel' => 'Order ahead',
                                'ctaHref' => '#contact',
                            ],
                        ],
                        [
                            'id' => 'hero-1',
                            'type' => 'hero',
                            'variant' => 'centered',
                            'props' => [
                                'headline' => 'Fresh sourdough and warm pastries, out of the oven at 7am.',
                                'subheadline' => 'Neighborhood baking with stone-milled flour, slow fermentation, and single-origin espresso on Oak Street.',
                                'primaryCtaLabel' => 'Order for pickup',
                                'primaryCtaHref' => '#contact',
                                'secondaryCtaLabel' => 'Daily menu',
                                'secondaryCtaHref' => '#features',
                                'imageUrl' => '',
                                'imageAlt' => 'Freshly baked sourdough bread',
                            ],
                        ],
                        [
                            'id' => 'features-1',
                            'type' => 'features',
                            'variant' => 'grid-3',
                            'props' => [
                                'heading' => 'Baked every morning',
                                'subheading' => 'Simple ingredients, zero shortcuts.',
                                'items' => [
                                    ['title' => 'Country sourdough', 'description' => 'Fermented for 30 hours for a crisp crust and tender open crumb.'],
                                    ['title' => 'Seasonal galettes', 'description' => 'Flaky butter pastry topped with fruit sourced from nearby orchards.'],
                                    ['title' => 'Morning espresso', 'description' => 'Small-batch roast dialed in daily with organic whole and oat milk.'],
                                ],
                            ],
                        ],
                        [
                            'id' => 'faq-1',
                            'type' => 'faq',
                            'variant' => 'two-column',
                            'props' => [
                                'heading' => 'Good to know',
                                'items' => [
                                    ['question' => 'What are your opening hours?', 'answer' => 'Wednesday through Sunday, 7:00 AM to 3:00 PM (or until sold out).'],
                                    ['question' => 'Do you take custom cake or catering orders?', 'answer' => 'Yes — send a message at least 48 hours ahead via the form below.'],
                                    ['question' => 'Where should I park?', 'answer' => 'Free 2-hour street parking is available along Oak Street and Cedar Ave.'],
                                    ['question' => 'Do you offer vegan options?', 'answer' => 'Our country loaves, olive focaccia, and oat-milk drinks are always plant-based.'],
                                ],
                            ],
                        ],
                        [
                            'id' => 'contact-1',
                            'type' => 'contact',
                            'variant' => 'split-form',
                            'props' => [
                                'heading' => 'Pre-order or visit us',
                                'subheading' => 'Questions about bulk orders, allergens, or weekend pickup.',
                                'email' => 'orders@bramblebakery.local',
                                'location' => '214 Oak Street · Wed–Sun 7am–3pm',
                                'submitLabel' => 'Send request',
                            ],
                        ],
                        [
                            'id' => 'footer-1',
                            'type' => 'footer',
                            'variant' => 'columns',
                            'props' => [
                                'brand' => 'Bramble Bakery',
                                'tagline' => 'Baked fresh on Oak Street.',
                                'links' => [
                                    ['label' => 'Menu', 'href' => '#features'],
                                    ['label' => 'Hours', 'href' => '#faq'],
                                    ['label' => 'Contact', 'href' => '#contact'],
                                ],
                                'copyright' => '© 2026 Bramble Bakery.',
                            ],
                        ],
                    ],
                ]],
            ],
            'event' => [
                'version' => 1,
                'siteName' => 'BuildDay 2026',
                'category' => 'event',
                'seo' => [
                    'title' => 'BuildDay 2026 — One-day workshop for indie makers',
                    'description' => 'A focused single-day event on shipping practical products, design clarity, and sustainable growth.',
                ],
                'theme' => ThemePresets::getTokens('obsidian-draft'),
                'pages' => [[
                    'id' => 'home',
                    'path' => '/',
                    'title' => 'Home',
                    'sections' => [
                        [
                            'id' => 'nav-1',
                            'type' => 'navbar',
                            'variant' => 'simple',
                            'props' => [
                                'brand' => 'BuildDay 2026',
                                'links' => [
                                    ['label' => 'Schedule', 'href' => '#features'],
                                    ['label' => 'Tickets', 'href' => '#pricing'],
                                    ['label' => 'FAQ', 'href' => '#faq'],
                                ],
                                'ctaLabel' => 'Reserve seat',
                                'ctaHref' => '#contact',
                            ],
                        ],
                        [
                            'id' => 'hero-1',
                            'type' => 'hero',
                            'variant' => 'centered',
                            'props' => [
                                'headline' => 'One focused day to go from rough idea to shipped product.',
                                'subheadline' => 'Join 120 founders, designers, and engineers for hands-on sessions, live teardowns, and zero fluff.',
                                'primaryCtaLabel' => 'Reserve a seat',
                                'primaryCtaHref' => '#pricing',
                                'secondaryCtaLabel' => 'View agenda',
                                'secondaryCtaHref' => '#features',
                                'imageUrl' => '',
                                'imageAlt' => 'BuildDay workshop hall',
                            ],
                        ],
                        [
                            'id' => 'features-1',
                            'type' => 'features',
                            'variant' => 'grid-3',
                            'props' => [
                                'heading' => 'What happens during the day',
                                'subheading' => 'Practical blocks built around real shipping deadlines.',
                                'items' => [
                                    ['title' => 'Morning teardown', 'description' => 'Live landing-page and onboarding critiques from operators who ship weekly.'],
                                    ['title' => 'Build sprint', 'description' => 'Three uninterrupted hours to finish a draft with mentors circulating the room.'],
                                    ['title' => 'Demo hour', 'description' => 'Walk away with a live link, peer feedback, and concrete next steps.'],
                                ],
                            ],
                        ],
                        [
                            'id' => 'pricing-1',
                            'type' => 'pricing',
                            'variant' => 'simple',
                            'props' => [
                                'heading' => 'Tickets',
                                'subheading' => 'Includes lunch, coffee, and session recordings.',
                                'tiers' => [
                                    [
                                        'name' => 'Standard Pass',
                                        'price' => '$79',
                                        'description' => 'Full-day access and demos.',
                                        'features' => ['All workshops & critiques', 'Lunch & coffee', 'Recording access'],
                                        'ctaLabel' => 'Reserve seat',
                                        'ctaHref' => '#contact',
                                        'highlighted' => true,
                                    ],
                                    [
                                        'name' => 'Team Bundle (3 seats)',
                                        'price' => '$199',
                                        'description' => 'Bring your co-founders or squad.',
                                        'features' => ['3 full-day passes', 'Dedicated sprint table', 'Priority feedback slot'],
                                        'ctaLabel' => 'Book team table',
                                        'ctaHref' => '#contact',
                                        'highlighted' => false,
                                    ],
                                ],
                            ],
                        ],
                        [
                            'id' => 'faq-1',
                            'type' => 'faq',
                            'variant' => 'accordion',
                            'props' => [
                                'heading' => 'Event FAQ',
                                'items' => [
                                    ['question' => 'Should I bring a laptop?', 'answer' => 'Yes, the afternoon build sprint is hands-on.'],
                                    ['question' => 'Can I transfer my ticket?', 'answer' => 'Yes, reply to your confirmation email anytime before the event.'],
                                ],
                            ],
                        ],
                        [
                            'id' => 'contact-1',
                            'type' => 'contact',
                            'variant' => 'compact',
                            'props' => [
                                'heading' => 'Hold your spot',
                                'subheading' => 'Enter your email to receive registration details and venue info.',
                                'email' => 'team@buildday.local',
                                'location' => 'Oct 18, 2026 · Civic Loft',
                                'submitLabel' => 'Request invite',
                            ],
                        ],
                        [
                            'id' => 'footer-1',
                            'type' => 'footer',
                            'variant' => 'minimal',
                            'props' => [
                                'brand' => 'BuildDay 2026',
                                'tagline' => 'Ship something real in one day.',
                                'links' => [
                                    ['label' => 'Schedule', 'href' => '#features'],
                                    ['label' => 'Tickets', 'href' => '#pricing'],
                                ],
                                'copyright' => '© 2026 BuildDay.',
                            ],
                        ],
                    ],
                ]],
            ],
            default => [
                'version' => 1,
                'siteName' => 'RelayDesk',
                'category' => 'saas',
                'seo' => [
                    'title' => 'RelayDesk — Shared inbox for small support teams',
                    'description' => 'Answer customer email faster with clear ownership, saved replies, and zero clutter.',
                ],
                'theme' => ThemePresets::getTokens('nordic-slate'),
                'pages' => [[
                    'id' => 'home',
                    'path' => '/',
                    'title' => 'Home',
                    'sections' => [
                        [
                            'id' => 'nav-1',
                            'type' => 'navbar',
                            'variant' => 'simple',
                            'props' => [
                                'brand' => 'RelayDesk',
                                'links' => [
                                    ['label' => 'Features', 'href' => '#features'],
                                    ['label' => 'Pricing', 'href' => '#pricing'],
                                    ['label' => 'FAQ', 'href' => '#faq'],
                                ],
                                'ctaLabel' => 'Request access',
                                'ctaHref' => '#contact',
                            ],
                        ],
                        [
                            'id' => 'hero-1',
                            'type' => 'hero',
                            'variant' => 'split',
                            'props' => [
                                'headline' => 'Answer customer emails twice as fast without shared-inbox chaos.',
                                'subheadline' => 'Assign threads, draft replies together, and keep every customer conversation in one calm queue.',
                                'primaryCtaLabel' => 'Start free trial',
                                'primaryCtaHref' => '#contact',
                                'secondaryCtaLabel' => 'See how it works',
                                'secondaryCtaHref' => '#features',
                                'imageUrl' => '',
                                'imageAlt' => 'RelayDesk shared inbox workspace',
                            ],
                        ],
                        [
                            'id' => 'features-1',
                            'type' => 'features',
                            'variant' => 'grid-3',
                            'props' => [
                                'heading' => 'Built for teams who reply daily',
                                'subheading' => 'Everything you need to keep response times low and nothing buried.',
                                'items' => [
                                    ['title' => 'One owner per thread', 'description' => 'See who is handling each request so two teammates never send conflicting replies.'],
                                    ['title' => 'Reusable reply library', 'description' => 'Turn your best answers into one-click snippets for billing, onboarding, and fixes.'],
                                    ['title' => 'Plain weekly metrics', 'description' => 'Track median reply time and backlog size without building custom dashboards.'],
                                ],
                            ],
                        ],
                        [
                            'id' => 'testimonials-1',
                            'type' => 'testimonials',
                            'variant' => 'cards',
                            'props' => [
                                'heading' => 'Teams switched in an afternoon',
                                'items' => [
                                    ['quote' => 'Our average first reply dropped from 14 hours to 45 minutes the very first week.', 'author' => 'Priya Nair', 'role' => 'Support Lead, Cartly'],
                                    ['quote' => 'Finally a support tool that feels quick and does not require a weekend to configure.', 'author' => 'Samir Haddad', 'role' => 'Co-founder, Docknote'],
                                ],
                            ],
                        ],
                        [
                            'id' => 'pricing-1',
                            'type' => 'pricing',
                            'variant' => 'tiers-3',
                            'props' => [
                                'heading' => 'Straightforward pricing',
                                'subheading' => 'Every plan includes unlimited customer emails.',
                                'tiers' => [
                                    [
                                        'name' => 'Starter',
                                        'price' => '$24/mo',
                                        'description' => 'For solo founders and pairs.',
                                        'features' => ['Up to 3 seats', 'Shared inbox', 'Saved replies'],
                                        'ctaLabel' => 'Try Starter',
                                        'ctaHref' => '#contact',
                                        'highlighted' => false,
                                    ],
                                    [
                                        'name' => 'Team',
                                        'price' => '$59/mo',
                                        'description' => 'For growing support teams.',
                                        'features' => ['Up to 10 seats', 'Assignment rules', 'Weekly reports'],
                                        'ctaLabel' => 'Try Team',
                                        'ctaHref' => '#contact',
                                        'highlighted' => true,
                                    ],
                                    [
                                        'name' => 'Company',
                                        'price' => '$149/mo',
                                        'description' => 'For multi-brand operations.',
                                        'features' => ['Unlimited seats', 'Multiple mailboxes', 'Priority support'],
                                        'ctaLabel' => 'Contact sales',
                                        'ctaHref' => '#contact',
                                        'highlighted' => false,
                                    ],
                                ],
                            ],
                        ],
                        [
                            'id' => 'faq-1',
                            'type' => 'faq',
                            'variant' => 'accordion',
                            'props' => [
                                'heading' => 'Questions before you start',
                                'items' => [
                                    ['question' => 'Does it connect to our existing Gmail or Outlook?', 'answer' => 'Yes. Forward or connect your support address in under two minutes without changing DNS.'],
                                    ['question' => 'Can we cancel anytime?', 'answer' => 'Yes. Plans are month-to-month and you can export thread history anytime.'],
                                    ['question' => 'Is training required?', 'answer' => 'No. Most teams understand the workflow the first time they open the queue.'],
                                ],
                            ],
                        ],
                        [
                            'id' => 'contact-1',
                            'type' => 'contact',
                            'variant' => 'split-form',
                            'props' => [
                                'heading' => 'See it with your own inbox',
                                'subheading' => 'Leave your email and we will send an instant sandbox link.',
                                'email' => 'hello@relaydesk.app',
                                'location' => 'Available worldwide',
                                'submitLabel' => 'Send sandbox link',
                            ],
                        ],
                        [
                            'id' => 'footer-1',
                            'type' => 'footer',
                            'variant' => 'columns',
                            'props' => [
                                'brand' => 'RelayDesk',
                                'tagline' => 'Calm customer support for small teams.',
                                'links' => [
                                    ['label' => 'Features', 'href' => '#features'],
                                    ['label' => 'Pricing', 'href' => '#pricing'],
                                    ['label' => 'FAQ', 'href' => '#faq'],
                                    ['label' => 'Contact', 'href' => '#contact'],
                                ],
                                'copyright' => '© 2026 RelayDesk. All rights reserved.',
                            ],
                        ],
                    ],
                ]],
            ],
        };
    }
}

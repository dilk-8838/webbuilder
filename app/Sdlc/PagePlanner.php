<?php

declare(strict_types=1);

namespace App\Sdlc;

use App\Services\SiteValidator;

class PagePlanner
{
    public const MAX_PAGES = 25;

    /** @var array<string, list<array{slug: string, title: string, purpose: string}>> */
    private const CATALOG = [
        'saas' => [
            ['slug' => 'home', 'title' => 'Home', 'purpose' => 'Core value proposition, product overview, and primary CTA.'],
            ['slug' => 'features', 'title' => 'Features', 'purpose' => 'Detailed breakdown of core product capabilities.'],
            ['slug' => 'pricing', 'title' => 'Pricing', 'purpose' => 'Clear plans, comparison, and billing FAQs.'],
            ['slug' => 'solutions', 'title' => 'Solutions', 'purpose' => 'Use cases by team size and workflow.'],
            ['slug' => 'integrations', 'title' => 'Integrations', 'purpose' => 'Connected tools, APIs, and ecosystem compatibility.'],
            ['slug' => 'about', 'title' => 'About', 'purpose' => 'Mission, engineering principles, and team story.'],
            ['slug' => 'customers', 'title' => 'Customers', 'purpose' => 'How teams adopt the product (no fabricated quotes).'],
            ['slug' => 'case-studies', 'title' => 'Case Studies', 'purpose' => 'Structured project walkthrough templates.'],
            ['slug' => 'docs', 'title' => 'Documentation', 'purpose' => 'Quick-start setup and usage reference.'],
            ['slug' => 'api', 'title' => 'API Reference', 'purpose' => 'Endpoint structure, auth, and rate-limit guidance.'],
            ['slug' => 'security', 'title' => 'Security', 'purpose' => 'Data protection, encryption, and access controls.'],
            ['slug' => 'changelog', 'title' => 'Changelog', 'purpose' => 'Chronological product updates and releases.'],
            ['slug' => 'roadmap', 'title' => 'Roadmap', 'purpose' => 'Planned improvements and release milestones.'],
            ['slug' => 'blog', 'title' => 'Blog', 'purpose' => 'Guides, announcements, and engineering articles.'],
            ['slug' => 'resources', 'title' => 'Resources', 'purpose' => 'Checklists, templates, and learning material.'],
            ['slug' => 'faq', 'title' => 'FAQ', 'purpose' => 'Answers to common onboarding and billing questions.'],
            ['slug' => 'support', 'title' => 'Support', 'purpose' => 'Help channels and troubleshooting steps.'],
            ['slug' => 'status', 'title' => 'System Status', 'purpose' => 'Service health overview placeholder.'],
            ['slug' => 'careers', 'title' => 'Careers', 'purpose' => 'Working culture and open role placeholders.'],
            ['slug' => 'partners', 'title' => 'Partners', 'purpose' => 'Agency and integration partner overview.'],
            ['slug' => 'contact', 'title' => 'Contact', 'purpose' => 'Inquiry form and response expectations.'],
            ['slug' => 'demo', 'title' => 'Book a Demo', 'purpose' => 'Walkthrough scheduling page.'],
            ['slug' => 'privacy', 'title' => 'Privacy Policy', 'purpose' => 'Draft privacy notice (requires legal review).'],
            ['slug' => 'terms', 'title' => 'Terms of Service', 'purpose' => 'Draft usage terms (requires legal review).'],
            ['slug' => 'legal', 'title' => 'Legal & Compliance', 'purpose' => 'Policy hub and data handling summary.'],
        ],
        'default' => [
            ['slug' => 'home', 'title' => 'Home', 'purpose' => 'Primary landing page with clear headline and CTA.'],
            ['slug' => 'about', 'title' => 'About', 'purpose' => 'Background, mission, and core approach.'],
            ['slug' => 'services', 'title' => 'Services', 'purpose' => 'Overview of offerings and deliverables.'],
            ['slug' => 'work', 'title' => 'Work', 'purpose' => 'Featured projects and structured case summaries.'],
            ['slug' => 'process', 'title' => 'Process', 'purpose' => 'Step-by-step workflow from kickoff to delivery.'],
            ['slug' => 'pricing', 'title' => 'Pricing', 'purpose' => 'Packages, scopes, and engagement options.'],
            ['slug' => 'industries', 'title' => 'Industries', 'purpose' => 'Sectors and audience segments served.'],
            ['slug' => 'features', 'title' => 'Features', 'purpose' => 'Key differentiators and practical benefits.'],
            ['slug' => 'resources', 'title' => 'Resources', 'purpose' => 'Guides, downloads, and checklists.'],
            ['slug' => 'blog', 'title' => 'Journal', 'purpose' => 'Articles, insights, and project notes.'],
            ['slug' => 'faq', 'title' => 'FAQ', 'purpose' => 'Answers to common buyer and project questions.'],
            ['slug' => 'team', 'title' => 'Team', 'purpose' => 'Team structure and capability overview.'],
            ['slug' => 'gallery', 'title' => 'Gallery', 'purpose' => 'Visual showcase grid ready for custom photos.'],
            ['slug' => 'events', 'title' => 'Events', 'purpose' => 'Upcoming sessions, talks, or launches.'],
            ['slug' => 'partners', 'title' => 'Partners', 'purpose' => 'Collaborators and integration overview.'],
            ['slug' => 'careers', 'title' => 'Careers', 'purpose' => 'Role expectations and application path.'],
            ['slug' => 'press', 'title' => 'Press', 'purpose' => 'Brand assets and media kit overview.'],
            ['slug' => 'support', 'title' => 'Support', 'purpose' => 'Help resources and issue escalation guide.'],
            ['slug' => 'locations', 'title' => 'Locations', 'purpose' => 'Service coverage placeholder (no fake addresses).'],
            ['slug' => 'security', 'title' => 'Trust & Security', 'purpose' => 'Data safety and operational standards.'],
            ['slug' => 'changelog', 'title' => 'Updates', 'purpose' => 'Recent improvements and announcements.'],
            ['slug' => 'contact', 'title' => 'Contact', 'purpose' => 'Direct inquiry form and next steps.'],
            ['slug' => 'privacy', 'title' => 'Privacy Policy', 'purpose' => 'Draft privacy notice (requires legal review).'],
            ['slug' => 'terms', 'title' => 'Terms of Service', 'purpose' => 'Draft terms of service (requires legal review).'],
            ['slug' => 'sitemap', 'title' => 'HTML Sitemap', 'purpose' => 'Directory linking to every page on the site.'],
        ],
    ];

    /**
     * Builds a deterministic, deduplicated page plan (1..25 pages) respecting explicit
     * user count, prompt mentions (e.g. "22 page website"), and project type defaults.
     *
     * @return list<array{slug: string, path: string, file: string, title: string, purpose: string}>
     */
    public static function plan(string $prompt, string $projectType, string $stack = 'static-html', ?int $requestedCount = null): array
    {
        $count = self::resolvePageCount($prompt, $requestedCount);
        $catalog = self::CATALOG[$projectType === 'saas' ? 'saas' : 'default'];
        $selected = array_slice($catalog, 0, $count);

        // Always guarantee 'contact' is present for multi-page sites (>= 2 pages).
        if ($count >= 2 && ! in_array('contact', array_column($selected, 'slug'), true)) {
            $selected[$count - 1] = [
                'slug' => 'contact',
                'title' => 'Contact',
                'purpose' => 'Direct inquiry form and next steps.',
            ];
        }

        // Map any explicit custom page list in prompt like "pages: foo, bar, baz"
        if (preg_match('/pages?\s*:\s*([^\n.]+)/i', $prompt, $m) === 1) {
            $custom = array_filter(array_map('trim', explode(',', $m[1])));
            if (count($custom) >= 2) {
                $customPages = [];
                $used = [];
                foreach (array_slice($custom, 0, self::MAX_PAGES) as $label) {
                    $slug = SiteValidator::slugify($label, 'page');
                    if (isset($used[$slug])) {
                        continue;
                    }
                    $used[$slug] = true;
                    $customPages[] = [
                        'slug' => $slug,
                        'title' => ucwords(mb_substr(strip_tags($label), 0, 48)),
                        'purpose' => "Dedicated page for {$label}.",
                    ];
                }
                if (! isset($used['home'])) {
                    array_unshift($customPages, ['slug' => 'home', 'title' => 'Home', 'purpose' => 'Primary landing page and CTA.']);
                }
                $selected = array_slice($customPages, 0, self::MAX_PAGES);
            }
        }

        $pages = [];
        foreach ($selected as $idx => $entry) {
            $slug = $idx === 0 ? 'home' : $entry['slug'];
            $path = $slug === 'home' ? '/' : '/'.$slug;
            $file = match ($stack) {
                'laravel-sqlite' => $slug === 'home' ? 'resources/views/pages/home.blade.php' : "resources/views/pages/{$slug}.blade.php",
                'react-vite' => $slug === 'home' ? 'src/pages/HomePage.jsx' : 'src/pages/'.str_replace('-', '', ucwords($slug, '-')).'Page.jsx',
                default => $slug === 'home' ? 'public/index.html' : "public/{$slug}.html",
            };
            $pages[] = [
                'slug' => $slug,
                'path' => $path,
                'file' => $file,
                'title' => $entry['title'],
                'purpose' => $entry['purpose'],
            ];
        }

        return $pages;
    }

    public static function resolvePageCount(string $prompt, ?int $requestedCount = null): int
    {
        if ($requestedCount !== null && $requestedCount >= 1) {
            return min(self::MAX_PAGES, max(1, $requestedCount));
        }

        if (preg_match('/\b(\d{1,2})\s*(?:-|\s)?pages?\b/i', $prompt, $m) === 1) {
            $n = (int) $m[1];
            if ($n >= 1) {
                return min(self::MAX_PAGES, $n);
            }
        }

        if (preg_match('/\b(multi[\s-]?page|full\s+website|complete\s+site)\b/i', $prompt) === 1) {
            return 6;
        }

        return 1;
    }
}

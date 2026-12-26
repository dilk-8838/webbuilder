<?php

declare(strict_types=1);

namespace App\Sdlc;

class ComplexityClassifier
{
    /**
     * Dynamically classifies website type, complexity tier, stack, and relevant modules from the prompt.
     *
     * @return array{
     *   project_type: string,
     *   complexity: string,
     *   selected_stack: string,
     *   stack_reason: string,
     *   modules: list<string>,
     *   needs_database: bool,
     *   needs_auth: bool,
     *   needs_payments: bool,
     *   estimated_pages: int
     * }
     */
    public static function analyze(string $prompt, ?string $preferredStack = null): array
    {
        $lower = mb_strtolower($prompt);

        $projectType = match (true) {
            preg_match('/\b(marketplace|multi-vendor|social network|enterprise)\b/', $lower) === 1 => 'marketplace',
            preg_match('/\b(e-?commerce|store|shop|cart|checkout|razorpay|stripe|products)\b/', $lower) === 1 => 'ecommerce',
            preg_match('/\b(saas|dashboard|admin panel|crm|analytics|portal)\b/', $lower) === 1 => 'saas',
            preg_match('/\b(booking|appointment|reservation|clinic|salon)\b/', $lower) === 1 => 'booking',
            preg_match('/\b(lms|course|education|learning)\b/', $lower) === 1 => 'education',
            preg_match('/\b(blog|magazine|articles|cms|docs)\b/', $lower) === 1 => 'blog',
            preg_match('/\b(portfolio|resume|cv|personal site|developer|designer)\b/', $lower) === 1 => 'portfolio',
            preg_match('/\b(business|agency|restaurant|cafe|bakery|company)\b/', $lower) === 1 => 'business',
            default => 'landing',
        };

        $needsAuth = preg_match('/\b(login|auth|register|account|role|admin|dashboard|saas|marketplace|ecommerce|booking|education|portal)\b/', $lower) === 1;
        $needsDb = $needsAuth || preg_match('/\b(database|sqlite|postgres|mysql|crud|blog|store|form|booking|save|cms)\b/', $lower) === 1;
        $needsPayments = preg_match('/\b(payment|razorpay|stripe|paypal|checkout|billing|subscription|cart|buy|sell|pricing)\b/', $lower) === 1;

        $complexity = match (true) {
            $projectType === 'marketplace' || preg_match('/\b(enterprise|multi-tenant|distributed|microservices)\b/', $lower) === 1 => 'enterprise',
            in_array($projectType, ['ecommerce', 'saas', 'education'], true) || ($needsAuth && $needsPayments) => 'advanced',
            in_array($projectType, ['booking', 'blog', 'business'], true) || $needsDb => 'moderate',
            default => 'simple',
        };

        $stack = self::selectStack($preferredStack, $lower, $needsDb, $complexity);
        $stackReason = match ($stack) {
            'laravel-sqlite' => 'Full-stack PHP/Laravel with SQLite fits authentication, persistence, and server-side security cleanly with zero external DB setup.',
            'react-vite' => 'React + Vite + Tailwind fits rich interactive client views, SPA transitions, and modular component architecture.',
            default => 'Static HTML/CSS/JS keeps a simple marketing or portfolio site ultra-fast, portable, and deployable anywhere for free.',
        };

        $modules = ['core-layout', 'hero-landing'];
        if (in_array($projectType, ['portfolio'], true)) {
            $modules[] = 'projects-showcase';
            $modules[] = 'about-skills';
        } else {
            $modules[] = 'features-section';
        }
        if ($needsAuth) {
            $modules[] = 'authentication';
            $modules[] = 'user-dashboard';
        }
        if ($projectType === 'ecommerce' || $projectType === 'marketplace') {
            $modules[] = 'product-catalog';
            $modules[] = 'shopping-cart';
        }
        if ($needsPayments) {
            $modules[] = 'payment-integration';
        }
        if ($projectType === 'booking') {
            $modules[] = 'booking-workflow';
        }
        if ($projectType === 'blog') {
            $modules[] = 'content-management';
        }
        if (in_array($complexity, ['advanced', 'enterprise'], true)) {
            $modules[] = 'admin-panel';
            $modules[] = 'analytics-overview';
        }
        $modules[] = 'contact-form';
        $modules[] = 'seo-metadata';

        $estimatedPages = match ($complexity) {
            'enterprise' => 10,
            'advanced' => 7,
            'moderate' => 4,
            default => 1,
        };

        return [
            'project_type' => $projectType,
            'complexity' => $complexity,
            'selected_stack' => $stack,
            'stack_reason' => $stackReason,
            'modules' => array_values(array_unique($modules)),
            'needs_database' => $needsDb,
            'needs_auth' => $needsAuth,
            'needs_payments' => $needsPayments,
            'estimated_pages' => $estimatedPages,
        ];
    }

    private static function selectStack(?string $preferred, string $lower, bool $needsDb, string $complexity): string
    {
        if (in_array($preferred, ['static-html', 'laravel-sqlite', 'react-vite'], true)) {
            return $preferred;
        }
        if (preg_match('/\b(laravel|php|sqlite)\b/', $lower) === 1) {
            return 'laravel-sqlite';
        }
        if (preg_match('/\b(react|vite|spa)\b/', $lower) === 1) {
            return 'react-vite';
        }
        if ($needsDb || in_array($complexity, ['advanced', 'enterprise'], true)) {
            return 'laravel-sqlite';
        }

        return 'static-html';
    }
}

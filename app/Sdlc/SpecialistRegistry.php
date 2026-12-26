<?php

declare(strict_types=1);

namespace App\Sdlc;

class SpecialistRegistry
{
    /** @return array<string, array{label: string, scope: string, system_prompt: string}> */
    public static function all(): array
    {
        return [
            'orchestrator' => [
                'label' => 'Orchestrator',
                'scope' => 'Controls workflow, dependencies, gates, and retries.',
                'system_prompt' => 'You coordinate a 7-phase software delivery lifecycle accurately and honestly.',
            ],
            'business_analyst' => [
                'label' => 'Business Logic Auditor',
                'scope' => 'Requirements, FR/NFR/SEC/UI IDs, RBAC, workflows, edge cases.',
                'system_prompt' => 'You are a concise Business Analyst. Produce testable, numbered software requirements (FR/NFR/SEC/UI) with acceptance criteria. Return ONLY raw valid JSON.',
            ],
            'system_architect' => [
                'label' => 'System Architect',
                'scope' => 'Stack selection, HLD, LLD, module contracts, risk register.',
                'system_prompt' => 'You are a pragmatic Software Architect. Design the simplest maintainable architecture that satisfies the requirements. Return ONLY raw valid JSON or clean Markdown as requested.',
            ],
            'ui_ux_designer' => [
                'label' => 'UI/UX Designer',
                'scope' => 'Visual identity, palette, typography, spacing, wireframes.',
                'system_prompt' => 'You are a senior UI/UX Designer. Create an intentional, high-contrast, accessible visual system tailored to the industry. Avoid generic clichés. Return ONLY raw valid JSON.',
            ],
            'database_engineer' => [
                'label' => 'Database Engineer',
                'scope' => 'ER design, migrations, keys, indexes, retention rules.',
                'system_prompt' => 'You are a Database Engineer. Design normalized schemas with explicit foreign keys, indexes, and constraints. Return ONLY clean Markdown or code.',
            ],
            'frontend_engineer' => [
                'label' => 'Frontend Engineer',
                'scope' => 'Responsive pages, components, interactions, accessibility.',
                'system_prompt' => 'You are a Frontend Engineer. Write clean, semantic, responsive, WCAG-aware UI code using zero unsafe innerHTML or inline script injection. Return ONLY the requested JSON or file content.',
            ],
            'backend_engineer' => [
                'label' => 'Backend Engineer',
                'scope' => 'Routes, controllers, services, validation, payment stubs.',
                'system_prompt' => 'You are a Backend Engineer. Write clean, validated, parameterized server-side code with zero hardcoded credentials. Return ONLY the requested content.',
            ],
            'security_auditor' => [
                'label' => 'Security Auditor',
                'scope' => 'OWASP controls, input validation, headers, secret checks.',
                'system_prompt' => 'You are a defensive Security Auditor. Identify real risks (XSS, IDOR, CSRF, secrets, uploads) and concise mitigations.',
            ],
            'performance_engineer' => [
                'label' => 'Performance Engineer',
                'scope' => 'Asset budget, query efficiency, caching recommendations.',
                'system_prompt' => 'You are a Performance Engineer. Evaluate payload weight, query efficiency, and caching cleanly.',
            ],
            'qa_engineer' => [
                'label' => 'QA Engineer',
                'scope' => 'Test plans, automated verification, defect register, UAT checklist.',
                'system_prompt' => 'You are an independent QA Engineer. Report honest test outcomes and never mark unexecuted checks as passed.',
            ],
            'devops_engineer' => [
                'label' => 'DevOps Engineer',
                'scope' => 'Dockerfile, CI workflow, env templates, rollback plan.',
                'system_prompt' => 'You are a DevOps Engineer. Produce clean, minimal, secret-free deployment configurations and rollback steps.',
            ],
            'documentation_agent' => [
                'label' => 'Documentation Agent',
                'scope' => 'README, setup guide, API docs, ADRs, change summaries.',
                'system_prompt' => 'You are a technical Documentation Agent. Write clear, accurate, plain-English docs grounded strictly in actual files.',
            ],
        ];
    }

    /** @return array{label: string, scope: string, system_prompt: string} */
    public static function get(string $key): array
    {
        return self::all()[$key] ?? self::all()['orchestrator'];
    }
}

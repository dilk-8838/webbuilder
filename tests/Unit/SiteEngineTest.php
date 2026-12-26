<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CopyRewriter;
use App\Services\HtmlExporter;
use App\Services\SiteGenerator;
use App\Services\SiteValidator;
use App\Services\ThemePresets;
use PHPUnit\Framework\TestCase;

class SiteEngineTest extends TestCase
{
    public function test_sanitize_url_blocks_unsafe_protocols(): void
    {
        $this->assertSame('#', SiteValidator::sanitizeUrl('javascript:alert(1)'));
        $this->assertSame('#', SiteValidator::sanitizeUrl('data:text/html,<script>alert(1)</script>'));
        $this->assertSame('#', SiteValidator::sanitizeUrl('//evil.example.com'));
        $this->assertSame('https://example.com', SiteValidator::sanitizeUrl('https://example.com'));
        $this->assertSame('mailto:hi@example.com', SiteValidator::sanitizeUrl('mailto:hi@example.com'));
        $this->assertSame('#contact', SiteValidator::sanitizeUrl('#contact'));
    }

    public function test_slugify_and_contrast_helpers(): void
    {
        $this->assertSame('bramble-bakery-cafe', SiteValidator::slugify('Bramble Bakery & Café!'));
        $this->assertSame('my-site', SiteValidator::slugify('   '));
        $this->assertSame('#111111', ThemePresets::contrastTextForHex('#ffffff'));
        $this->assertSame('#ffffff', ThemePresets::contrastTextForHex('#1f513f'));
    }

    public function test_copy_rewriter_modes(): void
    {
        $short = CopyRewriter::rewrite('We really help you simply build a very clear landing page fast.', 'shorter');
        $this->assertLessThanOrEqual(10, count(explode(' ', $short)));
        $this->assertSame('We use tool to start.', CopyRewriter::rewrite('We leverage synergy to commence.', 'clearer'));
        $this->assertStringNotContainsString('really', CopyRewriter::rewrite('We really just ship faster', 'punchier'));
    }

    public function test_html_exporter_escapes_untrusted_text_and_unsafe_links(): void
    {
        $generator = new SiteGenerator;
        $doc = $generator->buildDeterministic([
            'category' => 'saas',
            'business_name' => '<script>alert(1)</script>',
            'description' => 'Fast product site.',
            'tone' => 'clear',
        ]);
        $doc['pages'][0]['sections'][1]['props']['primaryCtaHref'] = 'javascript:alert(1)';
        $normalized = SiteValidator::normalizeDocument($doc);

        $html = HtmlExporter::render($normalized);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('javascript:alert(1)', $html);
    }
}

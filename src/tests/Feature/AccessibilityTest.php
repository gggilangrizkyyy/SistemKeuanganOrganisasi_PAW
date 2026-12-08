<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AccessibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private User $ketua;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->bendahara()->create(['name' => 'Bendahara Aksesibilitas']);
        $this->ketua = User::factory()->ketua()->create(['name' => 'Ketua Aksesibilitas']);
    }

    public function test_login_page_has_labels_theme_toggle_and_anti_flicker_script(): void
    {
        $response = $this->get(route('login'))->assertOk();

        $response->assertSee('name="viewport" content="width=device-width, initial-scale=1"', false)
            ->assertSee('for="email"', false)
            ->assertSee('for="password"', false)
            ->assertSee('aria-label="Ubah tema tampilan"', false)
            ->assertSee('data-theme-value="light"', false)
            ->assertSee('data-theme-value="dark"', false)
            ->assertSee('data-theme-value="auto"', false)
            ->assertSee('bi-sun-fill', false)
            ->assertSee('bi-moon-stars-fill', false)
            ->assertSee('bi-circle-half', false)
            ->assertSee('localStorage.getItem(\'theme\')', false)
            ->assertSee('prefers-color-scheme: dark', false);

        // Skrip anti-FOUC harus dieksekusi sebelum stylesheet dimuat.
        $response->assertSeeInOrder([
            "localStorage.getItem('theme')",
            'css/app.css',
        ], false);
    }

    public function test_all_pages_have_labelled_controls_landmarks_and_icon_button_names(): void
    {
        $incomeCategory = Category::factory()->income()->create([
            'name' => 'Iuran Anggota',
            'created_by' => $this->bendahara->id,
        ]);

        $draft = Transaction::factory()->income()->create([
            'category_id' => $incomeCategory->id,
            'description' => 'Draft aksesibilitas',
            'created_by' => $this->bendahara->id,
        ]);

        $pending = Transaction::factory()->income()->pending()->create([
            'category_id' => $incomeCategory->id,
            'description' => 'Menunggu aksesibilitas',
            'created_by' => $this->bendahara->id,
        ]);

        $verified = Transaction::factory()->income()->verified($this->ketua)->create([
            'category_id' => $incomeCategory->id,
            'description' => 'Terverifikasi aksesibilitas',
            'created_by' => $this->bendahara->id,
        ]);

        $pages = [
            [$this->bendahara, route('dashboard')],
            [$this->bendahara, route('transactions.index')],
            [$this->bendahara, route('transactions.create', ['type' => Transaction::TYPE_PEMASUKAN])],
            [$this->bendahara, route('transactions.show', $draft)],
            [$this->bendahara, route('transactions.show', $verified)],
            [$this->bendahara, route('transactions.edit', $draft)],
            [$this->bendahara, route('categories.index')],
            [$this->bendahara, route('categories.create')],
            [$this->bendahara, route('categories.edit', $incomeCategory)],
            [$this->bendahara, route('reports.index')],
            [$this->ketua, route('dashboard')],
            [$this->ketua, route('transactions.index')],
            [$this->ketua, route('transactions.show', $pending)],
            [$this->ketua, route('categories.index')],
            [$this->ketua, route('reports.index')],
            [$this->ketua, route('verifications.index')],
            [$this->ketua, route('audit-logs.index')],
        ];

        foreach ($pages as [$user, $url]) {
            $html = $this->actingAs($user)->get($url)->assertOk()->getContent();

            $this->assertAccessibleMarkup($html, $url);
        }
    }

    public function test_light_and_dark_theme_tokens_meet_wcag_aa_contrast(): void
    {
        $light = $this->themeTokens('light');
        $dark = $this->themeTokens('dark');

        $this->assertGreaterThanOrEqual(4.5, $this->contrast($light['bs-body-color'], $light['bs-body-bg']));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($light['bs-secondary-color'], $light['bs-body-bg']));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($light['app-primary-text'], $light['bs-body-bg']));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($light['app-btn-primary-text'], $light['app-btn-primary-bg']));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($light['app-btn-success-text'], $light['app-btn-success-bg']));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($light['app-btn-warning-text'], $light['app-btn-warning-bg']));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast('#102008', $light['bs-info']));

        $this->assertGreaterThanOrEqual(4.5, $this->contrast(
            $light['app-success-text'],
            $this->blend($light['bs-success'], $light['app-surface-card'], 0.15),
        ));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast(
            $light['app-warning-text'],
            $this->blend($light['bs-warning'], $light['app-surface-card'], 0.15),
        ));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast(
            $light['app-danger-text'],
            $this->blend($light['bs-danger'], $light['app-surface-card'], 0.15),
        ));

        $this->assertGreaterThanOrEqual(4.5, $this->contrast($dark['bs-body-color'], $dark['bs-body-bg']));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($dark['bs-secondary-color'], $dark['bs-body-bg']));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($dark['app-primary-text'], $dark['bs-body-bg']));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($dark['app-success-text'], $dark['bs-body-bg']));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($dark['app-warning-text'], $dark['bs-body-bg']));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($dark['app-danger-text'], $dark['bs-body-bg']));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($dark['app-btn-primary-text'], $dark['app-btn-primary-bg']));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($dark['app-btn-success-text'], $dark['app-btn-success-bg']));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($dark['app-btn-warning-text'], $dark['app-btn-warning-bg']));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast('#102008', $dark['bs-info']));
    }

    public function test_css_provides_focus_rings_responsive_tables_and_mobile_touch_targets(): void
    {
        $css = File::get(public_path('css/app.css'));

        $this->assertStringContainsString(':focus-visible', $css);
        $this->assertStringContainsString('outline: 3px solid var(--app-focus-ring)', $css);
        $this->assertStringNotContainsString('outline: none', $css);
        $this->assertStringContainsString('@media (max-width: 575.98px)', $css);

        foreach (['.btn', '.nav-link', '.form-control', '.form-select', '.page-link', '.dropdown-item', '.navbar-toggler'] as $selector) {
            $this->assertMatchesRegularExpression(
                '/'.preg_quote($selector, '/').'[^{}]*\{[^}]*min-height:\s*44px/s',
                $css,
                "Kontrol {$selector} harus memiliki target sentuh minimal 44px di mobile.",
            );
        }

        $table = File::get(resource_path('views/components/table.blade.php'));
        $this->assertStringContainsString('table-responsive', $table);

        $dashboard = File::get(resource_path('views/dashboard.blade.php'));
        $this->assertStringContainsString('col-12 col-sm-6 col-xl-3', $dashboard);

        $reports = File::get(resource_path('views/reports/index.blade.php'));
        foreach (['col-12 col-md-4', 'col-lg-8', 'col-lg-4'] as $gridClass) {
            $this->assertStringContainsString($gridClass, $reports);
        }

        $show = File::get(resource_path('views/transactions/show.blade.php'));
        $this->assertStringContainsString('col-12 col-lg-5', $show);
        $this->assertStringContainsString('col-12 col-lg-7', $show);
    }

    public function test_navigation_uses_collapsible_bootstrap_navbar(): void
    {
        $html = $this->actingAs($this->bendahara)->get(route('dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('navbar-expand-lg', $html);
        $this->assertStringContainsString('data-bs-target="#mainNav"', $html);
        $this->assertStringContainsString('aria-controls="mainNav"', $html);
        $this->assertStringContainsString('aria-expanded="false"', $html);
        $this->assertStringContainsString('Lewati ke konten utama', $html);
    }

    private function assertAccessibleMarkup(string $html, string $url): void
    {
        $document = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);

        $document->loadHTML($html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($document);

        $this->assertSame('id', $document->documentElement->getAttribute('lang'), 'Dokumen harus memakai bahasa Indonesia.');
        $this->assertGreaterThan(0, $xpath->query('//main[@id="main-content"]')->length, "Landmark utama tidak ditemukan pada {$url}.");
        $this->assertGreaterThan(0, $xpath->query('//meta[@name="viewport"]')->length, "Meta viewport tidak ditemukan pada {$url}.");

        $controls = $xpath->query('//input[not(@type="hidden")] | //select | //textarea');

        foreach ($controls as $control) {
            $id = $control->getAttribute('id');
            $hasAriaName = $control->hasAttribute('aria-label')
                || $control->hasAttribute('aria-labelledby')
                || $control->hasAttribute('title');
            $hasLabel = $id !== ''
                && $xpath->query('//label[@for="'.htmlspecialchars($id, ENT_QUOTES).'"]')->length > 0;
            $insideLabel = $xpath->query('ancestor::label', $control)->length > 0;

            $this->assertTrue(
                $hasAriaName || $hasLabel || $insideLabel,
                "Kontrol {$control->nodeName} (name={$control->getAttribute('name')}) tanpa label pada {$url}.",
            );
        }

        foreach ($xpath->query('//button') as $button) {
            $hasText = trim($button->textContent) !== '';
            $hasName = $button->hasAttribute('aria-label')
                || $button->hasAttribute('aria-labelledby')
                || $button->hasAttribute('title');

            $this->assertTrue(
                $hasText || $hasName,
                "Tombol tanpa nama aksesibel pada {$url} (class={$button->getAttribute('class')}).",
            );
        }
    }

    /**
     * @return array<string, string>
     */
    private function themeTokens(string $theme): array
    {
        $css = File::get(public_path('css/app.css'));
        $marker = $theme === 'light' ? ':root,' : '[data-bs-theme="dark"]';
        $start = strpos($css, $marker);
        $this->assertNotFalse($start, "Blok token {$theme} tidak ditemukan.");

        $open = strpos($css, '{', $start);
        $close = strpos($css, '}', $open);
        $block = substr($css, $open + 1, $close - $open - 1);

        preg_match_all('/--([a-z0-9-]+):\s*(#[0-9a-f]{6})/i', $block, $matches, PREG_SET_ORDER);

        $tokens = [];

        foreach ($matches as $match) {
            $tokens[$match[1]] = strtolower($match[2]);
        }

        return $tokens;
    }

    private function contrast(string $foreground, string $background): float
    {
        $first = $this->luminance($foreground);
        $second = $this->luminance($background);
        $lighter = max($first, $second);
        $darker = min($first, $second);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    private function luminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        $channels = str_split($hex, 2);

        $linear = array_map(function (string $channel): float {
            $value = hexdec($channel) / 255;

            return $value <= 0.03928
                ? $value / 12.92
                : (($value + 0.055) / 1.055) ** 2.4;
        }, $channels);

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }

    private function blend(string $foreground, string $background, float $alpha): string
    {
        $front = str_split(ltrim($foreground, '#'), 2);
        $back = str_split(ltrim($background, '#'), 2);
        $mixed = [];

        foreach ($front as $index => $channel) {
            $mixed[] = (int) round(
                hexdec($channel) * $alpha + hexdec($back[$index]) * (1 - $alpha),
            );
        }

        return '#'.implode('', array_map(
            fn (int $channel): string => str_pad(dechex($channel), 2, '0', STR_PAD_LEFT),
            $mixed,
        ));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Helpers\Translator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class TranslatorDownloadTest extends TestCase
{
    private string $slug;

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();
        Http::preventStrayRequests();
        $this->slug = 'phpunit-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        foreach (glob(storage_path('app/wp-plugins-' . $this->slug . '-*')) as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function makeTranslator(): Translator
    {
        return new class('plugin', 'dev', $this->slug, null, 'es', 'default', 'es-ve', 'default', 65, null) extends Translator {
            public function download(): void
            {
                $this->downloadPoFiles();
            }
        };
    }

    private function download(Translator $translator): void
    {
        try {
            $translator->download();
        } catch (\Exception) {
            // The error is stored in $translator->error.
        }
    }

    public function testDownloadsEachFileOnceWithAUserAgent(): void
    {
        Http::fake(['translate.wordpress.org/*' => Http::response('msgid "a"', 200)]);

        $translator = $this->makeTranslator();
        $this->download($translator);

        $this->assertNull($translator->error);
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_contains($request->header('User-Agent')[0] ?? '', 'WP Polyglots Facilitator'));
        $this->assertFileExists(storage_path('app/wp-plugins-' . $this->slug . '-dev-es-default.po'));
        $this->assertFileExists(storage_path('app/wp-plugins-' . $this->slug . '-dev-es-ve-default-untranslated.po'));
    }

    public function testReusesRecentlyDownloadedFiles(): void
    {
        Http::fake(['translate.wordpress.org/*' => Http::response('msgid "a"', 200)]);

        $this->download($this->makeTranslator());
        $translator = $this->makeTranslator();
        $this->download($translator);

        $this->assertNull($translator->error);
        Http::assertSentCount(2);
    }

    public function testRetriesAndReportsTooManyRequests(): void
    {
        Http::fake(['translate.wordpress.org/*' => Http::response('', 429, ['Retry-After' => '300'])]);

        $translator = $this->makeTranslator();
        $this->download($translator);

        Http::assertSentCount(3);
        $this->assertStringContainsString('HTTP 429', $translator->error);
        $this->assertStringContainsString('in 5 minutes', $translator->error);
        $this->assertStringNotContainsString('Original file not found', $translator->error);
    }

    public function testRecoversWhenARetrySucceeds(): void
    {
        Http::fake(['translate.wordpress.org/*' => Http::sequence()
            ->push('', 429)
            ->push('msgid "a"', 200)
            ->push('msgid "b"', 200)]);

        $translator = $this->makeTranslator();
        $this->download($translator);

        $this->assertNull($translator->error);
        Http::assertSentCount(3);
    }

    public function testReportsAMissingDestinationFile(): void
    {
        Http::fake([
            'translate.wordpress.org/*/es/default/*' => Http::response('msgid "a"', 200),
            'translate.wordpress.org/*' => Http::response('', 404),
        ]);

        $translator = $this->makeTranslator();
        $this->download($translator);

        $this->assertStringContainsString('destination file was not found (HTTP 404)', $translator->error);
        Http::assertSentCount(2);
    }

    public function testReportsADestinationWithoutUntranslatedStrings(): void
    {
        $header = "# Translation\n# License\nmsgid \"\"\nmsgstr \"\"\n\"PO-Revision-Date: 2026-11-19\\n\"\n"
            . "\"MIME-Version: 1.0\\n\"\n\"Content-Type: text/plain; charset=UTF-8\\n\"\n"
            . "\"Content-Transfer-Encoding: 8bit\\n\"\n\"Plural-Forms: nplurals=2; plural=n != 1;\\n\"\n"
            . "\"X-Generator: GlotPress/4.1.0\\n\"\n\"Language: es_VE\\n\"\n\"Project-Id-Version: Test\\n\"\n";
        Http::fake([
            'translate.wordpress.org/*/es/default/*' => Http::response($header . "\nmsgid \"Hello\"\nmsgstr \"Hola\"\n", 200),
            'translate.wordpress.org/*' => Http::response($header, 200),
        ]);

        $translator = $this->makeTranslator();
        $translator->translate();

        $this->assertSame('There are no untranslated strings in the destination language for this project.', $translator->error);
    }

    public function testTheFormIsRateLimitedPerIp(): void
    {
        $form = ['translationType' => 'plugin'];
        for ($i = 0; $i < 5; $i++) {
            $this->from('/')->post('/', $form)->assertSessionMissing('errors.global-errors');
        }

        $this->from('/')->post('/', $form)
            ->assertRedirect('/')
            ->assertSessionHasErrors('global-errors');
    }
}

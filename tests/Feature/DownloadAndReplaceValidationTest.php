<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Requests\DownloadAndReplaceTranslation;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class DownloadAndReplaceValidationTest extends TestCase
{
    /** Rules that do not need the database (the locale "exists" rules are left out). */
    private function validate(array $input): \Illuminate\Contracts\Validation\Validator
    {
        $request = DownloadAndReplaceTranslation::create('/', 'POST', $input);
        $rules = array_diff_key($request->rules(), array_flip(['originalLanguage', 'destinationLanguage']));

        return Validator::make($input, $rules);
    }

    private function valid(array $overrides = []): array
    {
        return array_merge([
            'translationType' => 'plugin',
            'translationFrom' => 'dev',
            'slug' => 'akismet',
            'originalLanguage' => 'es',
            'originalLanguageVariation' => 'default',
            'destinationLanguage' => 'gl',
            'destinationLanguageVariation' => 'default',
            'numberOfStrings' => '25',
        ], $overrides);
    }

    public function test_accepts_a_normal_request(): void
    {
        $this->assertFalse($this->validate($this->valid(['readme' => 'on']))->fails());
    }

    public function test_rejects_slugs_that_are_paths_or_injections(): void
    {
        foreach (['../../etc/passwd', 'akismet/../x', "x' or '1'='1", '{"$ne":null}', 'a b', ''] as $slug) {
            $this->assertTrue($this->validate($this->valid(['slug' => $slug]))->errors()->has('slug'), $slug);
        }
    }

    public function test_rejects_values_the_form_does_not_offer(): void
    {
        $this->assertTrue($this->validate($this->valid(['translationType' => 'evil']))->errors()->has('translationType'));
        $this->assertTrue($this->validate($this->valid(['translationFrom' => 'dev/../x']))->errors()->has('translationFrom'));
        $this->assertTrue($this->validate($this->valid(['originalLanguageVariation' => '../default']))->errors()->has('originalLanguageVariation'));
        $this->assertTrue($this->validate($this->valid(['readme' => '-readme/../x']))->errors()->has('readme'));
    }
}

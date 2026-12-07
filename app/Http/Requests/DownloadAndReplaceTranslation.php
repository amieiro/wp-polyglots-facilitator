<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Locale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DownloadAndReplaceTranslation extends FormRequest
{
    public const TRANSLATION_TYPES = [
        'plugin', 'theme', 'pattern', 'wordpress-development', 'wordpress-continents-cities',
        'wordpress-administration', 'wordpress-network-admin', 'meta-wordcamp', 'meta-wordpress-org',
        'meta-wordpress-plugins-directory', 'meta-wordpress-theme-directory', 'meta-wp20',
        'meta-pattern-directory', 'meta-forums', 'meta-o2', 'meta-rosetta', 'meta-p2-breathe',
        'meta-browse-happy', 'meta-get-involved', 'meta-learn-wordpress', 'meta-openverse',
        'android', 'ios', 'wpcom',
    ];

    public const VARIATIONS = ['default', 'a090', 'formal', 'informal', 'valencia'];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Every value ends up in a translate.wordpress.org URL and in a file name under storage/,
        // so only accept the values the form offers.
        $rules = [
            'translationType' => ['required', Rule::in(self::TRANSLATION_TYPES)],
            'translationFrom' => ['required', Rule::in(['dev', 'stable'])],
            'originalLanguage' => ['required', 'string', 'max:20', Rule::exists(Locale::class, 'locale_code')],
            'originalLanguageVariation' => ['required', Rule::in(self::VARIATIONS)],
            'destinationLanguage' => ['required', 'string', 'max:20', Rule::exists(Locale::class, 'locale_code')],
            'destinationLanguageVariation' => ['required', Rule::in(self::VARIATIONS)],
            'readme' => ['nullable', Rule::in(['on'])],
            'translateStrings' => ['nullable', Rule::in(['on'])],
            'numberOfStrings' => 'required|integer|min:1|max:1000000'
        ];

        if (($this->input('translationType') === 'plugin') || ($this->input('translationType') === 'theme')) {
            // A plugin or theme slug: letters, digits, hyphens and underscores, never a path.
            $rules['slug'] = ['required', 'string', 'max:200', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/'];
        }
        return $rules;
    }
}

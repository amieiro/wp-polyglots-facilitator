<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\WordTranslation;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class importWordTranslationCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'wp-translation:import-word-translation';

    /**
     * The console command description.
     */
    protected $description = 'Truncate the "word_translations" table and import all translations between two languages from an ODS file';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $file = base_path('storage/app/vocabulary/wordTranslation/es_ES-gl_ES.ods');
        $rows = IOFactory::load($file)->getActiveSheet()->toArray(null, true, false, false);

        // The first row holds the headings (es_ES, gl_ES).
        $headings = array_map(fn ($heading) => Str::lower(trim((string) $heading)), array_shift($rows) ?? []);
        $sourceColumn = array_search('es_es', $headings, true);
        $destinationColumn = array_search('gl_es', $headings, true);
        if ($sourceColumn === false || $destinationColumn === false) {
            $this->error('The file must have the "es_ES" and "gl_ES" columns: ' . $file);

            return self::FAILURE;
        }

        $translations = [];
        foreach ($rows as $row) {
            $sourceWord = trim((string) ($row[$sourceColumn] ?? ''));
            $destinationWord = trim((string) ($row[$destinationColumn] ?? ''));
            if ($sourceWord === '' && $destinationWord === '') {
                continue;
            }
            $translations[] = [
                'source_locale_code' => 'es_ES',
                'destination_locale_code' => 'gl_ES',
                'source_word' => $sourceWord !== '' ? $sourceWord : null,
                'destination_word' => $destinationWord !== '' ? $destinationWord : null,
            ];
        }

        WordTranslation::query()->truncate();
        foreach ($translations as $translation) {
            WordTranslation::query()->create($translation);
        }

        $this->info('Imported ' . count($translations) . ' word translations.');

        return self::SUCCESS;
    }
}

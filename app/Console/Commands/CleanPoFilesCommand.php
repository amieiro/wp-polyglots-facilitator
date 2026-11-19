<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CleanPoFilesCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'wp-translation:clean-po-files
                            {--minutes=60 : Delete the files last modified more than this number of minutes ago}';

    /**
     * The console command description.
     */
    protected $description = 'Delete the old .po files downloaded from translate.wordpress.org or generated for the users';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $minutes = (int) $this->option('minutes');
        if ($minutes < 1) {
            $this->error('The --minutes option must be a positive integer.');

            return self::FAILURE;
        }

        $limit = time() - ($minutes * 60);
        $deleted = 0;
        $bytes = 0;
        // Only the top level of storage/app: the subfolders (vocabulary, public) hold data that must be kept.
        foreach (glob(storage_path('app/*.{po,tmp}'), GLOB_BRACE) ?: [] as $file) {
            clearstatcache(true, $file);
            if (!is_file($file) || filemtime($file) >= $limit) {
                continue;
            }
            $size = filesize($file);
            if (@unlink($file)) {
                $deleted++;
                $bytes += $size;
            }
        }

        $this->info(sprintf('Deleted %d files (%.1f MB) older than %d minutes.', $deleted, $bytes / 1048576, $minutes));

        return self::SUCCESS;
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class CleanPoFilesCommandTest extends TestCase
{
    private string $oldFile;
    private string $newFile;
    private string $subfolderFile;
    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        // Use an empty storage folder so the command never touches the real storage/app files.
        $this->storage = sys_get_temp_dir() . '/wppf-phpunit-' . bin2hex(random_bytes(4));
        mkdir($this->storage . '/app/public', 0755, true);
        $this->app->useStoragePath($this->storage);
        $id = bin2hex(random_bytes(4));
        $this->oldFile = storage_path('app/phpunit-old-' . $id . '.po');
        $this->newFile = storage_path('app/phpunit-new-' . $id . '.po');
        $this->subfolderFile = storage_path('app/public/phpunit-' . $id . '.po');
        foreach ([$this->oldFile, $this->newFile, $this->subfolderFile] as $file) {
            file_put_contents($file, 'msgid ""');
        }
        touch($this->oldFile, time() - 7200);
        touch($this->subfolderFile, time() - 7200);
    }

    protected function tearDown(): void
    {
        foreach ([$this->oldFile, $this->newFile, $this->subfolderFile] as $file) {
            @unlink($file);
        }
        @rmdir($this->storage . '/app/public');
        @rmdir($this->storage . '/app');
        @rmdir($this->storage);
        parent::tearDown();
    }

    public function testDeletesOnlyOldTopLevelPoFiles(): void
    {
        $this->artisan('wp-translation:clean-po-files', ['--minutes' => 60])->assertSuccessful();

        $this->assertFileDoesNotExist($this->oldFile);
        $this->assertFileExists($this->newFile);
        $this->assertFileExists($this->subfolderFile);
    }

    public function testIsScheduledHourly(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('wp-translation:clean-po-files')
            ->assertSuccessful();
    }
}

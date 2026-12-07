<?php

namespace Tests\Feature\Console;

use App\Models\School;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupDatabaseCommandTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = storage_path('framework/testing/backups-'.uniqid());
        File::ensureDirectoryExists($this->directory);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_command_writes_a_gzip_dump_with_schema_and_rows(): void
    {
        School::create(['name' => 'Sekolah Cadangan']);

        $this->artisan('school:backup', ['--path' => $this->directory, '--no-prune' => true])
            ->assertExitCode(0);

        $files = glob($this->directory.'/school-*.sql.gz');
        $this->assertCount(1, $files);

        $dump = implode("\n", gzfile($files[0]) ?: []);
        $this->assertStringContainsString('CREATE TABLE', $dump);
        $this->assertStringContainsString('INSERT INTO', $dump);
        $this->assertStringContainsString('Sekolah Cadangan', $dump);
    }

    public function test_command_prunes_old_backups_beyond_the_keep_limit(): void
    {
        foreach (range(1, 3) as $i) {
            $path = $this->directory.'/school-2026010'.$i.'_000000.sql.gz';
            file_put_contents($path, gzencode('-- lama'));
            touch($path, time() - 86400 * (10 - $i));
        }

        $this->artisan('school:backup', ['--path' => $this->directory, '--keep' => 2])
            ->assertExitCode(0);

        $this->assertCount(2, glob($this->directory.'/school-*.sql.gz'));
    }
}

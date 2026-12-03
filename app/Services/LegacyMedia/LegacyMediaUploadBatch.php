<?php

declare(strict_types=1);

namespace App\Services\LegacyMedia;

use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use Illuminate\Support\Facades\Log;

/**
 * Tracks a staged-file upload batch so a later failure can remove newly
 * created destinations and restore destinations that existed before upload.
 *
 * Backups are held on the local disk until the caller commits the full batch.
 */
final class LegacyMediaUploadBatch
{
    /** @var array<string, true> */
    private array $preparedPaths = [];

    /** @var array<string, true> */
    private array $writtenPaths = [];

    /** @var array<string, true> */
    private array $createdPaths = [];

    /** @var array<string, string> destination path => local backup path */
    private array $backups = [];

    public function __construct(
        private readonly FilesystemManager $filesystems
    ) {
    }

    /**
     * Protect a destination before writing a new upload to it.
     */
    public function prepareWrite(string $destinationPath): void
    {
        $destinationPath = ltrim($destinationPath, '/');

        if (isset($this->preparedPaths[$destinationPath])) {
            $this->writtenPaths[$destinationPath] = true;

            return;
        }

        $disk = $this->filesystems->disk();

        if ($disk->exists($destinationPath)) {
            $this->backups[$destinationPath] = $this->createBackup($destinationPath);
        } else {
            $this->createdPaths[$destinationPath] = true;
        }

        $this->preparedPaths[$destinationPath] = true;
        $this->writtenPaths[$destinationPath] = true;
    }

    /**
     * Protect an old destination before it is removed after upload success.
     */
    public function prepareRemoval(string $destinationPath): void
    {
        $destinationPath = ltrim($destinationPath, '/');

        if (isset($this->preparedPaths[$destinationPath]) || !$this->filesystems->disk()->exists($destinationPath)) {
            return;
        }

        $this->backups[$destinationPath] = $this->createBackup($destinationPath);
        $this->preparedPaths[$destinationPath] = true;
    }

    public function wasWritten(string $destinationPath): bool
    {
        return isset($this->writtenPaths[ltrim($destinationPath, '/')]);
    }

    /**
     * Discard rollback copies after all destination writes and removals succeed.
     */
    public function commit(): bool
    {
        if ($this->backups === []) {
            return true;
        }

        $localDisk = $this->filesystems->disk('local');
        $success = true;

        foreach ($this->backups as $destinationPath => $backupPath) {
            try {
                if ($localDisk->exists($backupPath) && !$localDisk->delete($backupPath)) {
                    $success = false;
                    Log::warning('Unable to remove a committed legacy media rollback copy.', [
                        'destination' => $destinationPath,
                        'backup' => $backupPath,
                    ]);
                }
            } catch (Throwable $exception) {
                $success = false;
                Log::warning('Unable to remove a committed legacy media rollback copy.', [
                    'destination' => $destinationPath,
                    'backup' => $backupPath,
                    'exception' => $exception::class,
                ]);
            }
        }

        return $success;
    }

    /**
     * Restore overwritten destinations and remove destinations created by
     * this batch. The caller retains the original staged inputs on failure.
     */
    public function rollback(): bool
    {
        $disk = $this->filesystems->disk();
        $success = true;

        foreach (array_reverse(array_keys($this->createdPaths)) as $destinationPath) {
            try {
                if ($disk->exists($destinationPath) && !$disk->delete($destinationPath)) {
                    $success = false;
                    Log::warning('Unable to remove a destination created by a failed legacy media batch.', [
                        'path' => $destinationPath,
                    ]);
                }
            } catch (Throwable $exception) {
                $success = false;
                Log::warning('Unable to remove a destination created by a failed legacy media batch.', [
                    'path' => $destinationPath,
                    'exception' => $exception::class,
                ]);
            }
        }

        foreach ($this->backups as $destinationPath => $backupPath) {
            $backupStream = null;

            try {
                $localDisk = $this->filesystems->disk('local');
                $backupStream = $localDisk->readStream($backupPath);
                if (!is_resource($backupStream)) {
                    throw new RuntimeException('Unable to read a legacy media rollback copy.');
                }

                $restored = $disk->writeStream($destinationPath, $backupStream, [
                    'visibility' => 'public',
                ]);

                if (!$restored) {
                    throw new RuntimeException('Unable to restore a legacy media destination.');
                }

                if ($localDisk->exists($backupPath) && !$localDisk->delete($backupPath)) {
                    $success = false;
                    Log::warning('Restored a legacy media destination but could not remove its rollback copy.', [
                        'path' => $destinationPath,
                        'backup' => $backupPath,
                    ]);
                }
            } catch (Throwable $exception) {
                $success = false;
                Log::warning('Unable to restore a legacy media destination after a failed batch.', [
                    'path' => $destinationPath,
                    'backup' => $backupPath,
                    'exception' => $exception::class,
                ]);
            } finally {
                if (is_resource($backupStream)) {
                    fclose($backupStream);
                }
            }
        }

        return $success;
    }

    private function createBackup(string $destinationPath): string
    {
        $sourceDisk = $this->filesystems->disk();
        $localDisk = $this->filesystems->disk('local');
        $backupPath = 'temp/m032-upload-rollback/'.Str::uuid();
        $sourceStream = $sourceDisk->readStream($destinationPath);

        if (!is_resource($sourceStream)) {
            throw new RuntimeException('Unable to read an existing legacy media destination before replacement.');
        }

        try {
            if (!$localDisk->writeStream($backupPath, $sourceStream)) {
                throw new RuntimeException('Unable to create a rollback copy of an existing legacy media destination.');
            }
        } catch (Throwable $exception) {
            try {
                if ($localDisk->exists($backupPath)) {
                    $localDisk->delete($backupPath);
                }
            } catch (Throwable $cleanupException) {
                Log::warning('Unable to clean an incomplete legacy media rollback copy.', [
                    'backup' => $backupPath,
                    'exception' => $cleanupException::class,
                ]);
            }

            throw $exception;
        } finally {
            fclose($sourceStream);
        }

        return $backupPath;
    }
}

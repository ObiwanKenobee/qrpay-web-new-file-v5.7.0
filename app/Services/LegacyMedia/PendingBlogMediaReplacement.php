<?php

declare(strict_types=1);

namespace App\Services\LegacyMedia;

use Closure;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Defers legacy blog image replacement cleanup until Blog persistence succeeds.
 */
final class PendingBlogMediaReplacement
{
    /** @var array<int, string> */
    private array $newPaths = [];

    /** @var array<int, string> */
    private array $oldPaths = [];

    /**
     * Track newly uploaded and previous blog media without deleting either.
     *
     * @param string|array<int, string> $newFiles
     * @param string|array<int, string>|null $oldFiles
     */
    public function __construct(
        private readonly FilesystemManager $filesystems
    ) {
    }

    public function stage(
        string $destinationPath,
        string|array $newFiles,
        string|array|null $oldFiles = null
    ): void {
        $destinationPath = trim($destinationPath, '/');

        foreach ((array) $newFiles as $file) {
            if (is_string($file) && $file !== '') {
                $this->newPaths[] = $destinationPath.'/'.$file;
            }
        }

        foreach ((array) $oldFiles as $file) {
            if (is_string($file) && $file !== '') {
                $this->oldPaths[] = $destinationPath.'/'.$file;
            }
        }
    }

    /**
     * Delete prior media only after the blog database write has succeeded.
     */
    public function commit(): bool
    {
        $success = $this->deletePaths(
            array_diff(array_unique($this->oldPaths), array_unique($this->newPaths)),
            'previous blog media'
        );
        $this->clear();

        return $success;
    }

    /**
     * Run the record mutation first, then remove prior media only if it succeeds.
     *
     * If the mutation throws, new media is rolled back and prior media is retained.
     */
    public function persistThenCommit(Closure $persist): bool
    {
        try {
            $persist();
        } catch (Throwable $exception) {
            $this->rollback();

            throw $exception;
        }

        return $this->commit();
    }

    /**
     * Remove new uploads after a failed database write, retaining old media.
     */
    public function rollback(): bool
    {
        $success = $this->deletePaths(
            array_unique($this->newPaths),
            'uncommitted blog media'
        );
        $this->clear();

        return $success;
    }

    /**
     * @param array<int, string> $paths
     */
    private function deletePaths(array $paths, string $context): bool
    {
        try {
            $disk = $this->filesystems->disk();
        } catch (Throwable $exception) {
            Log::warning("Unable to resolve storage for {$context}.", [
                'exception' => $exception::class,
            ]);

            return false;
        }

        $success = true;

        foreach ($paths as $path) {
            try {
                if ($disk->exists($path) && !$disk->delete($path)) {
                    $success = false;
                    Log::warning("Unable to delete {$context}.", ['path' => $path]);
                }
            } catch (Throwable $exception) {
                $success = false;
                Log::warning("Unable to delete {$context}.", [
                    'path' => $path,
                    'exception' => $exception::class,
                ]);
            }
        }

        return $success;
    }

    private function clear(): void
    {
        $this->newPaths = [];
        $this->oldPaths = [];
    }
}

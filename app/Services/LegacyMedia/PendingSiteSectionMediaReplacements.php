<?php

declare(strict_types=1);

namespace App\Services\LegacyMedia;

use Throwable;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\Log;

/**
 * Defers deletion of previous site-section media until its database payload
 * has been saved. Newly written assets can be removed when validation or
 * persistence fails.
 */
final class PendingSiteSectionMediaReplacements
{
    /** @var array<int, string> */
    private array $newPaths = [];

    /** @var array<int, string> */
    private array $oldPaths = [];

    public function __construct(
        private readonly FilesystemManager $filesystems
    ) {
    }

    /**
     * Track an uploaded replacement without deleting the current asset.
     *
     * @param string|array<int, string> $newFiles
     * @param string|array<int, string>|null $oldFiles
     */
    public function stage(string $destinationPath, string|array $newFiles, string|array|null $oldFiles): void
    {
        foreach ((array) $newFiles as $newFile) {
            if (is_string($newFile) && $newFile !== '') {
                $this->newPaths[] = trim($destinationPath, '/').'/'.$newFile;
            }
        }

        foreach ((array) $oldFiles as $oldFile) {
            if (is_string($oldFile) && $oldFile !== '') {
                $this->oldPaths[] = trim($destinationPath, '/').'/'.$oldFile;
            }
        }
    }

    /**
     * Complete the replacement after the database write has succeeded.
     * Cleanup failures are logged and do not invalidate the new record.
     */
    public function commit(): bool
    {
        $newPaths = array_unique($this->newPaths);
        $oldPaths = array_diff(array_unique($this->oldPaths), $newPaths);
        $success = $this->deletePaths($oldPaths, 'old site-section media');
        $this->clear();

        return $success;
    }

    /**
     * Remove new assets when validation or persistence fails.
     * Previous assets are deliberately retained.
     */
    public function rollback(): bool
    {
        $success = $this->deletePaths(
            array_unique($this->newPaths),
            'uncommitted site-section media'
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

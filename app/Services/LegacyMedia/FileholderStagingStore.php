<?php

declare(strict_types=1);

namespace App\Services\LegacyMedia;

use Exception;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Validation\ValidationException;

/**
 * Resolves and removes temporary Fileholder assets on the configured default
 * filesystem disk. Legacy global helper functions remain as adapters.
 */
final class FileholderStagingStore
{
    public function __construct(
        private readonly FilesystemManager $filesystems
    ) {
    }

    /**
     * Convert a Fileholder form's comma-separated names into verified disk
     * paths, preserving the legacy ValidationException messages.
     *
     * @return array<int, string>
     */
    public function resolve($request, $fileInputName): array
    {
        $stagingPath = 'fileholder/img';
        $filesLink = [];

        if ($request->hasFile($fileInputName)) {
            $inputName = 'fileholder-'.$fileInputName;
            $fileNames = explode(',', $request->{$inputName});
            $disk = $this->filesystems->disk();

            foreach ($fileNames as $item) {
                $fileLink = $stagingPath.'/'.$item;

                if ($disk->exists($fileLink)) {
                    $filesLink[] = $fileLink;
                } else {
                    throw ValidationException::withMessages([
                        $fileInputName => 'Uploaded file is not a proper file. Please upload valid file.',
                    ]);
                }
            }
        } else {
            throw ValidationException::withMessages([
                $fileInputName => $fileInputName.' is required.',
            ]);
        }

        return $filesLink;
    }

    /**
     * Remove staged files, retaining the legacy false-on-exception result.
     *
     * @param array<int, string> $filesLink
     */
    public function delete(array $filesLink): bool
    {
        $disk = $this->filesystems->disk();

        foreach ($filesLink as $item) {
            if ($disk->exists($item)) {
                try {
                    $disk->delete($item);
                } catch (Exception $exception) {
                    return false;
                }
            }
        }

        return true;
    }
}

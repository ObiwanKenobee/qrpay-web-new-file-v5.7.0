<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\LegacyMedia\PendingSiteSectionMediaReplacements;
use App\Services\LegacyMedia\PendingBlogMediaReplacement;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LegacySiteSectionMediaLifecycleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('m032-media');
        Storage::fake('local');
        Config::set('filesystems.default', 'm032-media');
        $this->withoutMiddleware();
    }

    public function test_site_section_replacement_keeps_the_old_file_until_commit(): void
    {
        Storage::put('frontend/images/site-section/new.webp', 'new image');
        Storage::put('frontend/images/site-section/old.webp', 'old image');

        $replacements = app(PendingSiteSectionMediaReplacements::class);
        $replacements->stage(
            'frontend/images/site-section',
            'new.webp',
            'old.webp'
        );

        Storage::assertExists('frontend/images/site-section/new.webp');
        Storage::assertExists('frontend/images/site-section/old.webp');

        $this->assertTrue($replacements->commit());

        Storage::assertExists('frontend/images/site-section/new.webp');
        Storage::assertMissing('frontend/images/site-section/old.webp');
    }

    public function test_site_section_rollback_removes_new_file_and_preserves_old_file(): void
    {
        Storage::put('frontend/images/site-section/new.webp', 'new image');
        Storage::put('frontend/images/site-section/old.webp', 'old image');

        $replacements = app(PendingSiteSectionMediaReplacements::class);
        $replacements->stage(
            'frontend/images/site-section',
            'new.webp',
            'old.webp'
        );

        $this->assertTrue($replacements->rollback());

        Storage::assertMissing('frontend/images/site-section/new.webp');
        Storage::assertExists('frontend/images/site-section/old.webp');
    }

    public function test_site_section_replacement_supports_multiple_new_and_old_assets(): void
    {
        Storage::put('frontend/images/site-section/new-one.webp', 'new one');
        Storage::put('frontend/images/site-section/new-two.webp', 'new two');
        Storage::put('frontend/images/site-section/old-one.webp', 'old one');
        Storage::put('frontend/images/site-section/old-two.webp', 'old two');

        $replacements = app(PendingSiteSectionMediaReplacements::class);
        $replacements->stage(
            'frontend/images/site-section',
            ['new-one.webp', 'new-two.webp'],
            ['old-one.webp', 'old-two.webp']
        );

        $this->assertTrue($replacements->commit());

        Storage::assertExists('frontend/images/site-section/new-one.webp');
        Storage::assertExists('frontend/images/site-section/new-two.webp');
        Storage::assertMissing('frontend/images/site-section/old-one.webp');
        Storage::assertMissing('frontend/images/site-section/old-two.webp');
    }

    public function test_fileholder_upload_stores_a_file_under_the_expected_staging_path(): void
    {
        $response = $this->postJson('/fileholder-upload', [
            'fileholder_files' => UploadedFile::fake()->create('draft.txt', 1, 'text/plain'),
            'mimes' => 'txt',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('path', 'fileholder/img')
            ->assertJsonPath('file_old_name', 'draft.txt');

        $fileName = $response->json('file_name');

        $this->assertIsString($fileName);
        $this->assertNotSame('', $fileName);
        Storage::assertExists('fileholder/img/'.$fileName);
    }

    public function test_fileholder_upload_rejects_an_extension_outside_the_server_allowlist(): void
    {
        $response = $this->postJson('/fileholder-upload', [
            'fileholder_files' => UploadedFile::fake()->create('payload.php', 1, 'application/x-php'),
            'mimes' => 'php',
        ]);

        $response->assertStatus(400)
            ->assertJsonPath('status', false);
    }

    public function test_fileholder_resolves_uploaded_names_to_existing_staging_paths(): void
    {
        Storage::put('fileholder/img/banner.txt', 'banner asset');

        $request = Request::create(
            '/media-test',
            'POST',
            ['fileholder-banner_image' => 'banner.txt'],
            [],
            ['banner_image' => UploadedFile::fake()->create('trigger.txt', 1, 'text/plain')]
        );

        $this->assertSame(
            ['fileholder/img/banner.txt'],
            get_files_from_fileholder($request, 'banner_image')
        );
    }

    public function test_fileholder_resolves_multiple_comma_separated_names(): void
    {
        Storage::put('fileholder/img/first.txt', 'first asset');
        Storage::put('fileholder/img/second.txt', 'second asset');

        $request = Request::create(
            '/media-test',
            'POST',
            ['fileholder-banner_image' => 'first.txt,second.txt'],
            [],
            ['banner_image' => UploadedFile::fake()->create('trigger.txt', 1, 'text/plain')]
        );

        $this->assertSame(
            [
                'fileholder/img/first.txt',
                'fileholder/img/second.txt',
            ],
            get_files_from_fileholder($request, 'banner_image')
        );
    }

    public function test_fileholder_rejects_a_name_that_does_not_exist_in_staging_storage(): void
    {
        $request = Request::create(
            '/media-test',
            'POST',
            ['fileholder-banner_image' => 'missing.txt'],
            [],
            ['banner_image' => UploadedFile::fake()->create('trigger.txt', 1, 'text/plain')]
        );

        $this->expectException(ValidationException::class);

        get_files_from_fileholder($request, 'banner_image');
    }

    public function test_fileholder_cleanup_removes_existing_staged_assets(): void
    {
        Storage::put('fileholder/img/temporary.txt', 'temporary upload');

        $this->assertTrue(
            delete_files_from_fileholder(['fileholder/img/temporary.txt'])
        );

        Storage::assertMissing('fileholder/img/temporary.txt');
    }

    public function test_single_file_replacement_removes_the_old_destination_file(): void
    {
        Storage::put('fileholder/img/new-banner.txt', 'new asset');
        Storage::put('frontend/images/site-section/old-banner.txt', 'old asset');

        $result = upload_files_from_path_dynamic(
            ['fileholder/img/new-banner.txt'],
            'site-section',
            'old-banner.txt'
        );

        $this->assertSame('new-banner.txt', $result);
        Storage::assertExists('frontend/images/site-section/new-banner.txt');
        Storage::assertMissing('frontend/images/site-section/old-banner.txt');
        Storage::assertMissing('fileholder/img/new-banner.txt');
    }

    public function test_multiple_file_replacement_deletes_old_files_using_the_destination_path(): void
    {
        Storage::put('fileholder/img/new-one.txt', 'new asset one');
        Storage::put('fileholder/img/new-two.txt', 'new asset two');
        Storage::put('frontend/images/site-section/old-one.txt', 'old asset one');
        Storage::put('frontend/images/site-section/old-two.txt', 'old asset two');

        $result = upload_files_from_path_dynamic(
            [
                'fileholder/img/new-one.txt',
                'fileholder/img/new-two.txt',
            ],
            'site-section',
            [
                'old-one.txt',
                'old-two.txt',
            ]
        );

        $this->assertSame(['new-one.txt', 'new-two.txt'], $result);
        Storage::assertExists('frontend/images/site-section/new-one.txt');
        Storage::assertExists('frontend/images/site-section/new-two.txt');
        Storage::assertMissing('frontend/images/site-section/old-one.txt');
        Storage::assertMissing('frontend/images/site-section/old-two.txt');
        Storage::assertMissing('fileholder/img/new-one.txt');
        Storage::assertMissing('fileholder/img/new-two.txt');
    }

    public function test_fileholder_remove_accepts_only_server_staging_paths(): void
    {
        Storage::put('private/important.txt', 'must not be deleted');

        $response = $this->postJson('/fileholder-remove', [
            'file_info' => json_encode([
                'path' => 'private',
                'file_name' => 'important.txt',
            ], JSON_THROW_ON_ERROR),
        ]);

        $response->assertStatus(400)
            ->assertJsonPath('status', false)
            ->assertJsonPath('error', 'Invalid file information.');

        Storage::assertExists('private/important.txt');
    }

    public function test_fileholder_remove_rejects_path_traversal_in_the_file_name(): void
    {
        Storage::put('private/important.txt', 'must not be deleted');

        $response = $this->postJson('/fileholder-remove', [
            'file_info' => json_encode([
                'path' => 'fileholder/img',
                'file_name' => '../private/important.txt',
            ], JSON_THROW_ON_ERROR),
        ]);

        $response->assertStatus(400)
            ->assertJsonPath('status', false)
            ->assertJsonPath('error', 'Invalid file information.');

        Storage::assertExists('private/important.txt');
    }

    public function test_fileholder_remove_deletes_a_valid_staged_file(): void
    {
        Storage::put('fileholder/img/upload.txt', 'staged asset');

        $response = $this->postJson('/fileholder-remove', [
            'file_info' => json_encode([
                'path' => 'fileholder/img',
                'file_name' => 'upload.txt',
            ], JSON_THROW_ON_ERROR),
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'File Deleted Successfully!');

        Storage::assertMissing('fileholder/img/upload.txt');
    }

    public function test_image_upload_uses_unique_temporary_files_and_cleans_them_after_success(): void
    {
        $image = UploadedFile::fake()->image('same-name.png', 48, 32);
        $contents = file_get_contents($image->getRealPath());
        $temporaryPaths = [];

        \Buglinjo\LaravelWebp\Facades\Webp::shouldReceive('make')
            ->twice()
            ->andReturnUsing(function ($file) use (&$temporaryPaths) {
                $temporaryPaths[] = $file->getPathname();

                return new class {
                    public function save(string $path): bool
                    {
                        return file_put_contents($path, 'webp-content') !== false;
                    }
                };
            });

        foreach ([1, 2] as $iteration) {
            Storage::put('fileholder/img/same-name.png', $contents);

            $result = upload_files_from_path_dynamic(
                ['fileholder/img/same-name.png'],
                'site-section'
            );

            $this->assertSame('same-name.webp', $result);
            Storage::assertExists('frontend/images/site-section/same-name.webp');
        }

        $this->assertCount(2, $temporaryPaths);
        $this->assertNotSame($temporaryPaths[0], $temporaryPaths[1]);
        $this->assertSame([], Storage::disk('local')->allFiles('temp'));
    }

    public function test_image_upload_cleans_temporary_files_when_webp_conversion_fails(): void
    {
        $image = UploadedFile::fake()->image('failed-upload.png', 48, 32);
        Storage::put('fileholder/img/failed-upload.png', file_get_contents($image->getRealPath()));

        \Buglinjo\LaravelWebp\Facades\Webp::shouldReceive('make')
            ->once()
            ->andThrow(new \RuntimeException('conversion failed'));

        try {
            upload_files_from_path_dynamic(
                ['fileholder/img/failed-upload.png'],
                'site-section'
            );

            $this->fail('The failed conversion should be reported.');
        } catch (\Exception $exception) {
            $this->assertSame('An error occurred. Failed to upload file.', $exception->getMessage());
        }

        $this->assertSame([], Storage::disk('local')->allFiles('temp'));
        Storage::assertExists('fileholder/img/failed-upload.png');
    }


    public function test_failed_multi_file_batch_restores_existing_destinations_and_retains_staged_and_old_files(): void
    {
        Storage::put('fileholder/img/existing.txt', 'replacement content');
        Storage::put('fileholder/img/new.txt', 'new destination content');

        $image = UploadedFile::fake()->image('conversion-failure.png', 48, 32);
        $stagedImage = file_get_contents($image->getRealPath());
        Storage::put('fileholder/img/conversion-failure.png', $stagedImage);

        Storage::put('frontend/images/site-section/existing.txt', 'previous destination content');
        Storage::put('frontend/images/site-section/old-one.txt', 'previous old asset one');
        Storage::put('frontend/images/site-section/old-two.txt', 'previous old asset two');

        \Buglinjo\LaravelWebp\Facades\Webp::shouldReceive('make')
            ->once()
            ->andThrow(new \RuntimeException('forced conversion failure'));

        try {
            upload_files_from_path_dynamic(
                [
                    'fileholder/img/existing.txt',
                    'fileholder/img/new.txt',
                    'fileholder/img/conversion-failure.png',
                ],
                'site-section',
                ['old-one.txt', 'old-two.txt']
            );

            $this->fail('The image conversion failure should abort the entire upload batch.');
        } catch (\Exception $exception) {
            $this->assertSame('An error occurred. Failed to upload file.', $exception->getMessage());
        }

        // The overwritten destination is restored and the new destination is removed.
        $this->assertSame(
            'previous destination content',
            Storage::get('frontend/images/site-section/existing.txt')
        );
        Storage::assertMissing('frontend/images/site-section/new.txt');

        // All original staging inputs remain unchanged and available for retry.
        $this->assertSame('replacement content', Storage::get('fileholder/img/existing.txt'));
        $this->assertSame('new destination content', Storage::get('fileholder/img/new.txt'));
        $this->assertSame($stagedImage, Storage::get('fileholder/img/conversion-failure.png'));

        // Old destination assets are not deleted until the complete batch succeeds.
        $this->assertSame('previous old asset one', Storage::get('frontend/images/site-section/old-one.txt'));
        $this->assertSame('previous old asset two', Storage::get('frontend/images/site-section/old-two.txt'));

        $this->assertSame([], Storage::disk('local')->allFiles('temp'));
    }


    public function test_blog_image_upload_can_roll_back_without_consuming_staged_or_previous_media(): void
    {
        $stagedPath = 'fileholder/img/new-blog-image.txt';
        $destination = get_files_path('blog');
        $oldPath = $destination.'/old-blog-image.txt';

        Storage::put($stagedPath, 'new blog image bytes');
        Storage::put($oldPath, 'previous blog image bytes');

        $newFile = upload_files_from_path_dynamic(
            [$stagedPath],
            'blog',
            null,
            false
        );

        Storage::assertExists($stagedPath);
        Storage::assertExists($oldPath);
        Storage::assertExists($destination.'/'.$newFile);

        $replacement = app(PendingBlogMediaReplacement::class);
        $replacement->stage($destination, $newFile, 'old-blog-image.txt');

        $this->assertTrue($replacement->rollback());

        Storage::assertExists($stagedPath);
        Storage::assertExists($oldPath);
        Storage::assertMissing($destination.'/'.$newFile);
    }

    public function test_blog_image_upload_deletes_previous_media_only_after_commit_and_then_cleans_staging(): void
    {
        $stagedPath = 'fileholder/img/new-blog-image.txt';
        $destination = get_files_path('blog');
        $oldPath = $destination.'/old-blog-image.txt';

        Storage::put($stagedPath, 'new blog image bytes');
        Storage::put($oldPath, 'previous blog image bytes');

        $newFile = upload_files_from_path_dynamic(
            [$stagedPath],
            'blog',
            null,
            false
        );

        Storage::assertExists($stagedPath);
        Storage::assertExists($oldPath);

        $replacement = app(PendingBlogMediaReplacement::class);
        $replacement->stage($destination, $newFile, 'old-blog-image.txt');

        $this->assertTrue($replacement->commit());

        Storage::assertExists($destination.'/'.$newFile);
        Storage::assertMissing($oldPath);
        $this->assertTrue(delete_files_from_fileholder([$stagedPath]));
        Storage::assertMissing($stagedPath);
    }

    public function test_blog_deletion_removes_old_media_only_after_record_deletion_succeeds(): void
    {
        $destination = get_files_path('blog');
        $oldImagePath = $destination.'/blog-to-delete.webp';

        Storage::put($oldImagePath, 'previous blog image bytes');

        $replacement = app(PendingBlogMediaReplacement::class);
        $replacement->stage($destination, [], 'blog-to-delete.webp');

        $recordDeleted = false;

        $this->assertTrue($replacement->persistThenCommit(function () use (&$recordDeleted, $oldImagePath): void {
            // The old image must remain available until the database mutation succeeds.
            Storage::assertExists($oldImagePath);
            $recordDeleted = true;
        }));

        $this->assertTrue($recordDeleted);
        Storage::assertMissing($oldImagePath);
    }

    public function test_failed_blog_deletion_retains_the_previous_image(): void
    {
        $destination = get_files_path('blog');
        $oldImagePath = $destination.'/blog-delete-failure.webp';

        Storage::put($oldImagePath, 'previous blog image bytes');

        $replacement = app(PendingBlogMediaReplacement::class);
        $replacement->stage($destination, [], 'blog-delete-failure.webp');

        try {
            $replacement->persistThenCommit(function (): void {
                throw new \RuntimeException('database deletion failed');
            });

            $this->fail('A failed blog deletion must propagate its exception.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('database deletion failed', $exception->getMessage());
        }

        Storage::assertExists($oldImagePath);
    }

}

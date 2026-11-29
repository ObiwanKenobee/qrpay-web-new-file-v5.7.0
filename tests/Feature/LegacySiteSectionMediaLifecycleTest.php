<?php

declare(strict_types=1);

namespace Tests\Feature;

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
        Config::set('filesystems.default', 'm032-media');
        $this->withoutMiddleware();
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
}

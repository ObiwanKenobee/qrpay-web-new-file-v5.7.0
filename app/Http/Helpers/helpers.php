<?php

use App\Lib\SendSms;
use App\Models\UserWallet;
use App\Models\Admin\Admin;
use App\Models\AgentWallet;
use App\Models\VirtualCard;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Jenssegers\Agent\Agent;
use App\Constants\GlobalConst;
use App\Models\Admin\Language;
use App\Models\VirtualCardApi;
use Illuminate\Support\Carbon;
use App\Imports\LanguageImport;
use App\Models\Admin\SetupPage;
use App\Models\SudoVirtualCard;
use App\Constants\LanguageConst;
use App\Models\Admin\GatewayAPi;
use App\Models\UserNotification;
use App\Constants\AdminRoleConst;
use App\Constants\ExtensionConst;
use App\Http\Helpers\Api\Helpers;
use App\Models\Admin\SmsTemplate;
use App\Models\AgentNotification;
use App\Models\StripeVirtualCard;
use App\Models\TransactionCharge;
use App\Models\UserAuthorization;
use App\Models\UserSupportTicket;
use Illuminate\Http\UploadedFile;
use App\Models\Admin\AdminHasRole;
use App\Models\Admin\ExchangeRate;
use App\Models\AgentAuthorization;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Models\Admin\ModuleSetting;
use App\Models\CardyfieVirtualCard;
use Illuminate\Support\Facades\App;
use App\Constants\NotificationConst;
use App\Models\Admin\PaymentGateway;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Maatwebsite\Excel\Facades\Excel;
use App\Constants\SupportTicketConst;
use App\Models\Admin\ReferralSetting;
use App\Models\StrowalletVirtualCard;
use Illuminate\Support\Facades\Route;
use Intervention\Image\Facades\Image;
use App\Constants\PaymentGatewayConst;
use Buglinjo\LaravelWebp\Facades\Webp;
use App\Models\Admin\AdminNotification;
use Illuminate\Support\Facades\Storage;
use App\Models\Admin\CountryRestriction;
use App\Models\Merchants\MerchantWallet;
use App\Providers\Admin\CurrencyProvider;
use Maatwebsite\Excel\Concerns\FromArray;
use App\Models\LiveExchangeRateApiSetting;
use App\Models\Admin\PaymentGatewayCurrency;
use App\Models\Merchants\MerchantNotification;
use App\Providers\Admin\BasicSettingsProvider;
use Illuminate\Validation\ValidationException;
use App\Models\Merchants\MerchantAuthorization;
use Pusher\PushNotifications\PushNotifications;
use App\Notifications\User\Auth\SendAuthorizationCode;
use App\Notifications\Merchant\Auth\SendAuthorizationCode as AuthSendAuthorizationCode;
use App\Notifications\Agent\Auth\SendAuthorizationCode as AgentAuthSendAuthorizationCode;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

function setRoute($route_name, $param = null)
{
    if (Route::has($route_name)) {
        if ($param) {
            return route($route_name, $param);
        } else {
            return route($route_name);
        }
    } else {
        if (config('app.env') != 'production') {
            if ($param) {
                return route($route_name, $param);
            } else {
                return route($route_name);
            }
        }
        return "javascript:void(0)";
    }
}

function get_all_countries($item = [])
{
    $countries = json_decode(file_get_contents(resource_path('world/countries.json')), true);

    $countries = array_map(function ($array) {
        return [
            'id'                    => $array['id'],
            'name'                  => $array['name'],
            'mobile_code'           => $array['phone_code'],
            'currency_name'         => $array['currency_name'],
            'currency_code'         => $array['currency'],
            'currency_symbol'       => $array['currency_symbol'],
            'iso2'                  => $array['iso2'],
            'iso3'                  => $array['iso3'],
        ];
    }, $countries);

    return json_decode(json_encode($countries));
}
function all_countries($item = [])
{
    $countries = json_decode(file_get_contents(resource_path('world/countries_modify.json')), true);

    $countries = array_map(function ($array) {
        return [
            'id'                    => $array['id'],
            'name'                  => $array['name'],
            'mobile_code'           => $array['phone_code'],
            'currency_name'         => $array['currency_name'],
            'currency_code'         => $array['currency'],
            'currency_symbol'       => $array['currency_symbol'],
        ];
    }, $countries);

    return json_decode(json_encode($countries));
}

function get_country_phone_code($country) {
    $countries = json_decode(file_get_contents(resource_path('world/countries.json')), true);
    $phone_code = "";
    foreach($countries as $item) {
        if($item['name'] == $country) {
            $phone_code = $item['phone_code'];
        }
    }
    if($phone_code == "") {
        throw new Exception("Sorry, country (" . $country . ") is not available in our list");
    }
    $phone_code = str_replace("+","",$phone_code);
    return $phone_code;
}

function get_all_timezones()
{
    $countries = json_decode(file_get_contents(resource_path('world/countries.json')), true);

    $timezones = array_map(function ($array) {
        return [
            'name'  => $array['timezones'][0]['zoneName'],
        ];
    }, $countries);

    return json_decode(json_encode($timezones));
}

function get_country_states($country_id)
{

    $all_states = json_decode(file_get_contents(resource_path('world/states.json')), true);
    $states = [];

    foreach ($all_states as $item_array) {
        if (array_key_exists($item_array['country_id'], $all_states)) {
            if ($item_array['country_id'] == $country_id) {
                $states[] = [
                    'country_id'    => $item_array['country_id'],
                    'name'          => $item_array['name'],
                    'id'            => $item_array['id'],
                    'state_code'    => $item_array['state_code'],
                ];
            }
        }
    }

    return $states;
}

function get_state_cities($state_id)
{
    $all_cities = json_decode(file_get_contents(resource_path('world/cities.json')), true);

    $cities = [];

    foreach ($all_cities as $item_array) {
        if (array_key_exists($item_array['state_id'], $all_cities)) {
            if ($item_array['state_id'] == $state_id) {
                $cities[] = [
                    'name'          => $item_array['name'],
                    'id'            => $item_array['id'],
                    'state_code'    => $item_array['state_code'],
                    'state_name'    => $item_array['state_name'],
                ];
            }
        }
    }

    return $cities;
}

function get_files_from_fileholder($request, $file_input_name)
{
    return app(\App\Services\LegacyMedia\FileholderStagingStore::class)
        ->resolve($request, $file_input_name);
}

function delete_files_from_fileholder(array $files_link)
{
    return app(\App\Services\LegacyMedia\FileholderStagingStore::class)
        ->delete($files_link);
}

function upload_files_from_path_dynamic($files_path, $destination_path, $old_files = null, $delete_staged_files = true)
{
    $output_files_name = [];
    $save_path = get_files_path($destination_path);
    $disk = Storage::disk(Storage::getDefaultDriver());
    $batch = app(\App\Services\LegacyMedia\LegacyMediaUploadBatch::class);

    try {
        foreach ($files_path as $path) {
            // Prevent an earlier image's encoded bytes being reused for a later file.
            unset($image_encode);

            $file_name = File::name($path);
            $file_extension = File::extension($path);
            $file_base_name = $file_name.'.'.$file_extension;

            $file_mime_type = $disk->mimeType($path);
            $file_size = $disk->size($path);
            $get_file = $disk->get($path);

            $file_mime_type_array = explode('/', $file_mime_type);
            if (array_shift($file_mime_type_array) == 'image' && $file_extension != 'svg') { // If Image

                $file = Image::make($get_file)->orientate();

                $width = $file->width();
                $height = $file->height();

                $resulation_break_point = [2048, 2340, 2730, 3276, 4096, 5460, 8192];
                $reduce_percentage = [12.5, 25, 37.5, 50, 62.5, 75];

                // Dynamically Image Resizing & Move to Targeted folder
                if ($width > 0 && $width < 2048) {
                    $new_width = $width;
                    try {
                        $image_encode = $file->resize($new_width, null, function ($constraint) {
                            $constraint->aspectRatio();
                        })->encode($file_extension, 70);
                    } catch (Exception $e) {
                        throw new Exception('Image upload failed. Please try again', 0, $e);
                    }
                }

                if ($width > 5460 && $width <= 6140) {
                    $new_width = 2048;
                    try {
                        $image_encode = $file->resize($new_width, null, function ($constraint) {
                            $constraint->aspectRatio();
                        })->encode($file_extension, 70);
                    } catch (Exception $e) {
                        throw new Exception('Image upload failed. Please try again', 0, $e);
                    }
                } else {
                    for ($i = 0; $i < count($resulation_break_point); $i++) {
                        if ($i != count($resulation_break_point) - 1) {
                            if ($width >= $resulation_break_point[$i] && $width <= $resulation_break_point[$i + 1]) {
                                $new_width = ceil($width - (($width * $reduce_percentage[$i]) / 100));
                                try {
                                    $image_encode = $file->resize($new_width, null, function ($constraint) {
                                        $constraint->aspectRatio();
                                    })->encode($file_extension, 70);
                                } catch (Exception $e) {
                                    throw new Exception('Image upload failed. Please try again', 0, $e);
                                }
                            }
                        }
                    }
                    if ($width > 8192) {
                        $new_width = 2048;
                        try {
                            $image_encode = $file->resize($new_width, null, function ($constraint) {
                                $constraint->aspectRatio();
                            })->encode($file_extension, 70);
                        } catch (Exception $e) {
                            throw new Exception('Image upload failed. Please try again', 0, $e);
                        }
                    }
                }

                // Transform in memory rather than rewriting the staged source.
                $get_ultimate_file = isset($image_encode) ? $image_encode : $get_file;
                $localDisk = Storage::disk('local');
                $temporaryFileId = (string) Str::uuid();
                $instance_temp_path = 'temp/'.$temporaryFileId.'_'.$file_base_name;
                $webp_temp_path = null;

                try {
                    if (!$localDisk->put($instance_temp_path, $get_ultimate_file)) {
                        throw new Exception('Unable to create a temporary image file.');
                    }

                    $instance_temp_full_path = $localDisk->path($instance_temp_path);
                    $file_instance = new UploadedFile(
                        $instance_temp_full_path,
                        $file_base_name,
                        $file_mime_type,
                        $file_size,
                    );

                    $store_file_name = $file_name.'.webp';
                    $destinationPath = rtrim($save_path, '/').'/'.$store_file_name;
                    $batch->prepareWrite($destinationPath);

                    if ($file_extension != 'webp') {
                        // Keep conversion files isolated across simultaneous uploads.
                        $webp_temp_path = 'temp/'.$temporaryFileId.'_'.$store_file_name;
                        $temp_path = $localDisk->path($webp_temp_path);

                        // Convert to WebP and save locally.
                        $webp = Webp::make($file_instance)->save($temp_path);

                        $storedPath = $disk->putFileAs($save_path, new \Illuminate\Http\File($temp_path), $store_file_name, [
                            'visibility' => 'public',
                        ]);
                    } else {
                        $storedPath = $disk->putFileAs($save_path, $file_instance, $file_base_name, [
                            'visibility' => 'public',
                        ]);
                    }

                    if ($storedPath === false || $storedPath === null) {
                        throw new Exception('An error occurred. Failed to upload file.');
                    }

                    array_push($output_files_name, $store_file_name);
                } catch (Exception $e) {
                    throw new Exception('An error occurred. Failed to upload file.', 0, $e);
                } finally {
                    // Cleanup runs for successful uploads and all exceptional exits.
                    foreach ([$instance_temp_path, $webp_temp_path] as $temporaryPath) {
                        if ($temporaryPath === null) {
                            continue;
                        }

                        try {
                            if ($localDisk->exists($temporaryPath)) {
                                $localDisk->delete($temporaryPath);
                            }
                        } catch (Throwable $cleanupException) {
                            // Temporary-file cleanup must not mask the upload result.
                        }
                    }
                }
            } else { // IF Other Files
                $destinationPath = rtrim($save_path, '/').'/'.$file_base_name;
                $batch->prepareWrite($destinationPath);

                // Copy until the whole batch succeeds; staged inputs are deleted afterwards.
                if (!$disk->copy($path, $destinationPath)) {
                    throw new Exception('An error occurred. Failed to upload file.');
                }

                array_push($output_files_name, $file_base_name);
            }
        }

        // Delete old files only after every new destination has been written.
        try {
            $oldFiles = [];
            if (is_array($old_files)) {
                $oldFiles = $old_files;
            } elseif (is_string($old_files) && $old_files !== '') {
                $oldFiles = [$old_files];
            }

            foreach ($oldFiles as $oldFile) {
                if (!is_string($oldFile) || $oldFile === '') {
                    continue;
                }

                $oldPath = rtrim($save_path, '/').'/'.$oldFile;
                if ($batch->wasWritten($oldPath)) {
                    continue;
                }

                $batch->prepareRemoval($oldPath);
                if ($disk->exists($oldPath) && !$disk->delete($oldPath)) {
                    throw new Exception('Unable to delete a previous media file.');
                }
            }
        } catch (Exception $e) {
            throw new Exception('An error occurred. Failed to delete old file.', 0, $e);
        }

        $batch->commit();
    } catch (Throwable $exception) {
        $batch->rollback();
        throw $exception;
    }

    // Callers that persist a related database record may defer staging cleanup
    // until that write succeeds. Existing callers retain immediate cleanup.
    if ($delete_staged_files) {
        try {
            if (!delete_files_from_fileholder($files_path)) {
                \Illuminate\Support\Facades\Log::warning('Unable to remove one or more staged Fileholder assets after a successful upload batch.', [
                    'files' => $files_path,
                ]);
            }
        } catch (Throwable $cleanupException) {
            \Illuminate\Support\Facades\Log::warning('Unable to remove staged Fileholder assets after a successful upload batch.', [
                'exception' => $cleanupException::class,
            ]);
        }
    }

    if (count($output_files_name) == 1) {
        return $output_files_name[0];
    }

    return $output_files_name;
}

function get_files_path($slug)
{
    $data = files_path($slug);
    $path = $data->path;

    return $path;
}

function create_asset_dir($path)
{
    $path = "public/" . $path;
    if (file_exists($path)) return true;
    return mkdir($path, 0755, true);
}

function get_image($image_name, $path_type = null, $image_type = null, $size = null)
{
    if ($image_type == 'profile') {
        $image = Storage::disk(Storage::getDefaultDriver())->url(files_path('profile-default')->path);
    } else {
        $image = Storage::disk(Storage::getDefaultDriver())->url(files_path('profile-default')->path);
    }
    if ($image_name != null) {
        if ($path_type != null) {
            $image_path = files_path($path_type)->path;
            $image_link = $image_path.'/'.$image_name;
            $image = Storage::disk(Storage::getDefaultDriver())->url($image_link);
        } else {

            $image = Storage::disk(Storage::getDefaultDriver())->url($image_name);
        }
    }

    return $image;
}

function get_storage_image($image_name, $path_type = null, $image_type = null, $size = null)
{

    if ($image_type == 'profile') {
        $image =  asset(files_path('profile-default')->path);
    } else {
        $image =  asset(files_path('default')->path);
    }
    if ($image_name != null) {
        if ($path_type != null) {
            $image_path = files_path($path_type)->path;
            $image_link = $image_path . "/" . $image_name;

            if (file_exists(storage_path($image_link))) {
                // if(file_exists(public_path($image_link))) {
                $image = asset($image_link);
            }
        }
    }

    return $image;
}

function files_path($slug)
{
    $data = [
        'admin-profile'         => [
            'path'              => 'backend/images/admin/profile',
            'width'             => 800,
            'height'            => 800,
        ],
        'default'               => [
            'path'              => 'backend/images/default/default.webp',
            'width'             => 800,
            'height'            => 800,
        ],
        'default-card'               => [
            'path'              => 'backend/images/default/card-default.webp',
            'width'             => 800,
            'height'            => 800,
        ],
        'profile-default'       => [
            'path'              => 'backend/images/default/profile-default.webp',
            'width'             => 800,
            'height'            => 800,
        ],
        'currency-flag'         => [
            'path'              => 'backend/images/currency-flag',
            'width'             => 400,
            'height'            => 400,
        ],
        'country-flag'         => [
            'path'              => 'backend/images/country-flag',
            'width'             => 400,
            'height'            => 400,
        ],
        'image-assets'          => [
            'path'              => 'backend/images/web-settings/image-assets',
        ],
        'seo'                   => [
            'path'              => 'backend/images/seo',
        ],
        'app-images'            => [
            'path'              => 'backend/images/app',
            'width'             => 414,
            'height'            => 896,
        ],
        'splash-images'            => [
            'path'              => 'backend/images/app',
            'width'             => 414,
            'height'            => 896,
        ],
        'payment-gateways'      => [
            'path'              => 'backend/images/payment-gateways',
        ],
        'extensions'      => [
            'path'              => 'backend/images/extensions',
        ],
        'user-profile'      => [
            'path'              => 'frontend/user',
        ],
        'card-kyc-images'      => [
            'path'              => 'frontend/user/card-kyc-images',
        ],
        'sudo-kyc-images'      => [
            'path'              => 'frontend/user/card-kyc/sudo',
        ],
        'merchant-profile'      => [
            'path'              => 'frontend/merchant',
        ],
        'agent-profile'      => [
            'path'              => 'frontend/agent',
        ],
        'language-file'     => [
            'path'          => 'backend/files/language',
        ],
        'site-section'         => [
            'path'          => 'frontend/images/site-section',
        ],
        'header-section'         => [
            'path'          => 'frontend/images/site-section/header-image',
        ],
        'support-attachment'    => [
            'path'          => 'frontend/images/support-ticket/attachment',
        ],
        'kyc-files'         => [
            'path'          => 'backend/files/kyc-files'
        ],
        'blog'         => [
            'path'          => 'backend/files/blog'
        ],
        'junk-files'        => [
            'path'      => 'backend/files/junk-files',
        ],
        'merchant-config'   => [
            'path'      => 'backend/images/merchant-config',
        ],
        'error-images'   => [
            'path'      => 'error-images',
        ],
        'card-api'   => [
            'path'      => 'backend/images/card-settings',
        ],
        'payment-link-image'         => [
            'path'              => 'backend/images/payment-link-image',
            'width'             => 400,
            'height'            => 400,
        ],
    ];

    return (object) $data[$slug];
}

function files_asset_path($slug)
{
    $files_path = files_path($slug)->path;

    return Storage::disk(Storage::getDefaultDriver())->url($files_path);
}


function get_amount($amount, $currency = null, $precision = null)
{
    if (!is_numeric($amount)) return __("Not Number");
    if($precision == "double") {
        $amount = (double) $amount;
    }else {
        $amount = ($precision) ? number_format($amount, $precision, ".", "") : number_format($amount, 2, ".", "");
    }
    if (!$currency) return $amount;
    $amount = $amount . " " . $currency;
    return $amount;
}

function get_logo($basic_settings, $type = null)
{
    $logo = "";
    if ($type == 'white') {
        if (!$basic_settings->site_logo) {
            $logo = files_asset_path('default');
        } else {
            $logo = files_asset_path('image-assets') . "/" . $basic_settings->site_logo;
        }
    }

    if ($type == 'dark') {
        if (!$basic_settings->site_logo_dark) {
            $logo = files_asset_path('default');
        } else {
            $logo = files_asset_path('image-assets') . "/" . $basic_settings->site_logo_dark;
        }
    }

    if ($type == null) {
        if (!$basic_settings->site_logo) {
            if (!$basic_settings->site_logo_dark) {
                $logo = files_asset_path('default');
            } else {
                $logo = files_asset_path('image-assets') . "/" . $basic_settings->site_logo_dark;
            }
        } else {
            $logo = files_asset_path('image-assets') . "/" . $basic_settings->site_logo;
        }
    }

    return $logo;
}
function get_logo_merchant($basic_settings, $type = null)
{
    $logo = "";
    if ($type == 'white') {
        if (!$basic_settings->site_logo) {
            $logo = files_asset_path('default');
        } else {
            $logo = files_asset_path('image-assets') . "/" . $basic_settings->merchant_site_logo;
        }
    }

    if ($type == 'dark') {
        if (!$basic_settings->site_logo_dark) {
            $logo = files_asset_path('default');
        } else {
            $logo = files_asset_path('image-assets') . "/" . $basic_settings->merchant_site_logo_dark;
        }
    }

    if ($type == null) {
        if (!$basic_settings->merchant_site_logo) {
            if (!$basic_settings->merchant_site_logo_dark) {
                $logo = files_asset_path('default');
            } else {
                $logo = files_asset_path('image-assets') . "/" . $basic_settings->merchant_site_logo_dark;
            }
        } else {
            $logo = files_asset_path('image-assets') . "/" . $basic_settings->merchant_site_logo;
        }
    }

    return $logo;
}
function get_logo_agent($basic_settings, $type = null)
{
    $logo = "";
    if ($type == 'white') {
        if (!$basic_settings->site_logo) {
            $logo = files_asset_path('default');
        } else {
            $logo = files_asset_path('image-assets') . "/" . $basic_settings->agent_site_logo;
        }
    }

    if ($type == 'dark') {
        if (!$basic_settings->site_logo_dark) {
            $logo = files_asset_path('default');
        } else {
            $logo = files_asset_path('image-assets') . "/" . $basic_settings->agent_site_logo_dark;
        }
    }

    if ($type == null) {
        if (!$basic_settings->agent_site_logo) {
            if (!$basic_settings->agent_site_logo_dark) {
                $logo = files_asset_path('default');
            } else {
                $logo = files_asset_path('image-assets') . "/" . $basic_settings->agent_site_logo_dark;
            }
        } else {
            $logo = files_asset_path('image-assets') . "/" . $basic_settings->agent_site_logo;
        }
    }

    return $logo;
}

function get_logo_public_path($basic_settings, $type = null)
{
    $logo = "";
    if ($type == 'white') {
        if (!$basic_settings->site_logo) {
            $logo = get_files_path('default');
        } else {
            $logo = get_files_path('image-assets') . "/" . $basic_settings->site_logo;
        }
    }

    if ($type == 'dark') {
        if (!$basic_settings->site_logo_dark) {
            $logo = get_files_path('default');
        } else {
            $logo = get_files_path('image-assets') . "/" . $basic_settings->site_logo_dark;
        }
    }

    if ($type == null) {
        if (!$basic_settings->site_logo) {
            if (!$basic_settings->site_logo_dark) {
                $logo = get_files_path('default');
            } else {
                $logo = get_files_path('image-assets') . "/" . $basic_settings->site_logo_dark;
            }
        } else {
            $logo = get_files_path('image-assets') . "/" . $basic_settings->site_logo;
        }
    }

    return $logo;
}

function get_fav($basic_settings = null, $type = null)
{
    if($basic_settings == null) $basic_settings = BasicSettingsProvider::get();
    $fav = "";
    if ($type == 'white') {
        if (!$basic_settings->site_fav) {
            $fav = files_asset_path('default');
        } else {
            $fav = files_asset_path('image-assets') . "/" . $basic_settings->site_fav;
        }
    }

    if ($type == 'dark') {
        if (!$basic_settings->site_fav_dark) {
            $fav = files_asset_path('default');
        } else {
            $fav = files_asset_path('image-assets') . "/" . $basic_settings->site_fav_dark;
        }
    }

    if ($type == null) {
        if (!$basic_settings->site_fav) {
            if (!$basic_settings->site_fav_dark) {
                $fav = files_asset_path('default');
            } else {
                $fav = files_asset_path('image-assets') . "/" . $basic_settings->site_fav_dark;
            }
        } else {
            $fav = files_asset_path('image-assets') . "/" . $basic_settings->site_fav;
        }
    }

    return $fav;
}
function get_fav_merchant($basic_settings = null, $type = null)
{
    if($basic_settings == null) $basic_settings = BasicSettingsProvider::get();
    $fav = "";
    if ($type == 'white') {
        if (!$basic_settings->merchant_site_fav) {
            $fav = files_asset_path('default');
        } else {
            $fav = files_asset_path('image-assets') . "/" . $basic_settings->merchant_site_fav;
        }
    }

    if ($type == 'dark') {
        if (!$basic_settings->merchant_site_fav_dark) {
            $fav = files_asset_path('default');
        } else {
            $fav = files_asset_path('image-assets') . "/" . $basic_settings->merchant_site_fav_dark;
        }
    }

    if ($type == null) {
        if (!$basic_settings->merchant_site_fav) {
            if (!$basic_settings->merchant_site_fav_dark) {
                $fav = files_asset_path('default');
            } else {
                $fav = files_asset_path('image-assets') . "/" . $basic_settings->merchant_site_fav_dark;
            }
        } else {
            $fav = files_asset_path('image-assets') . "/" . $basic_settings->merchant_site_fav;
        }
    }

    return $fav;
}
function get_fav_agent($basic_settings = null, $type = null)
{
    if($basic_settings == null) $basic_settings = BasicSettingsProvider::get();
    $fav = "";
    if ($type == 'white') {
        if (!$basic_settings->agent_site_fav) {
            $fav = files_asset_path('default');
        } else {
            $fav = files_asset_path('image-assets') . "/" . $basic_settings->agent_site_fav;
        }
    }

    if ($type == 'dark') {
        if (!$basic_settings->agent_site_fav_dark) {
            $fav = files_asset_path('default');
        } else {
            $fav = files_asset_path('image-assets') . "/" . $basic_settings->agent_site_fav_dark;
        }
    }

    if ($type == null) {
        if (!$basic_settings->agent_site_fav) {
            if (!$basic_settings->agent_site_fav_dark) {
                $fav = files_asset_path('default');
            } else {
                $fav = files_asset_path('image-assets') . "/" . $basic_settings->agent_site_fav_dark;
            }
        } else {
            $fav = files_asset_path('image-assets') . "/" . $basic_settings->agent_site_fav;
        }
    }

    return $fav;
}

function upload_files_from_path_static($files_path, $destination_path, $old_files = null, $crop = true, $compress = false, $crop_position = 'center')
{
    $output_files_name = [];
    foreach ($files_path as $path) {
        $file_name = File::name($path);
        $file_extension = File::extension($path);
        $file_base_name = $file_name.'.'.$file_extension;

        $file_mime_type = Storage::disk(Storage::getDefaultDriver())->mimeType($path);
        $file_size = Storage::disk(Storage::getDefaultDriver())->size($path);

        $get_file = Storage::disk(Storage::getDefaultDriver())->get($path);

        $save_path = get_files_path($destination_path);

        $file_mime_type_array = explode('/', $file_mime_type);
        if (array_shift($file_mime_type_array) == 'image' && $file_extension != 'svg') { // If Image

            $file = Image::make($get_file)->orientate();

            $width = $file->width();
            $height = $file->height();

            $resulation_break_point = [2048, 2340, 2730, 3276, 4096, 5460, 8192];
            $reduce_percentage = [12.5, 25, 37.5, 50, 62.5, 75];

            // Dynamically Image Resizing
            if ($compress === true) {
                if ($width > 0 && $width < 2048) {
                    $new_width = $width;
                    try {
                        $file->resize($new_width, null, function ($constraint) {
                            $constraint->aspectRatio();
                        });
                    } catch (Exception $e) {
                        throw new Exception('Image upload failed. Please try again');
                    }
                }
                if ($width > 5460 && $width <= 6140) {
                    $new_width = 2048;
                    try {
                        $file->resize($new_width, null, function ($constraint) {
                            $constraint->aspectRatio();
                        });
                    } catch (Exception $e) {
                        throw new Exception('Image upload failed. Please try again');
                    }
                } else {
                    for ($i = 0; $i < count($resulation_break_point); $i++) {
                        if ($i != count($resulation_break_point) - 1) {
                            if ($width >= $resulation_break_point[$i] && $width <= $resulation_break_point[$i + 1]) {
                                $new_width = ceil($width - (($width * $reduce_percentage[$i]) / 100));
                                try {
                                    $file->resize($new_width, null, function ($constraint) {
                                        $constraint->aspectRatio();
                                    });
                                } catch (Exception $e) {
                                    throw new Exception('Image upload failed. Please try again');
                                }
                            }
                        }
                    }
                    if ($width > 8192) {
                        $new_width = 2048;
                        try {
                            $file->resize($new_width, null, function ($constraint) {
                                $constraint->aspectRatio();
                            });
                        } catch (\Exception $e) {
                            throw new Exception('Image upload failed. Please try again');
                        }
                    }
                }
            }

            // Crop Image
            if ($crop === true) {
                $image_settings = files_path('app-images');
                $crop_width = $image_settings->width ?? false;
                $crop_height = $image_settings->height ?? false;

                if ($crop_width != false && $crop_height != false) {
                    $file->fit($crop_width, $crop_height, null, $crop_position);
                }

                if ($crop_width != false && $crop_height == false) {
                    $file->resize($crop_width, null, function ($constraint) {
                        $constraint->aspectRatio();
                    });
                }
            }

            // Save File
            try {
                $image_encode = $file->encode($file_extension, 70);
            } catch (Exception $e) {

                throw new Exception('An error occurred. Failed to save file.');
            }

            if (isset($image_encode)) {
                Storage::disk(Storage::getDefaultDriver())->put($path, $image_encode, [
                    'visibility' => 'public',
                ]);
            }

            $get_ultimate_file = Storage::disk(Storage::getDefaultDriver())->get($path);
            $instance_temp_path = 'temp/temp_'.$file_base_name;
            Storage::disk('local')->put($instance_temp_path, $get_ultimate_file, [
                'visibility' => 'public',
            ]);

            $instance_temp_full_path = storage_path().'/app/'.$instance_temp_path;
            $file_instance = new UploadedFile(
                $instance_temp_full_path,
                $file_base_name,
                $file_mime_type,
                $file_size,
            );

            $store_file_name = $file_name.'.webp';
            try {
                if ($file_extension != 'webp') {
                    // Create a temporary local path for WebP
                    $temp_path = storage_path('app/temp_'.$store_file_name);

                    // Convert to WebP and save locally
                    $webp = Webp::make($file_instance)->save($temp_path);

                    // Upload to S3
                    Storage::disk(Storage::getDefaultDriver())->putFileAs($save_path, new \Illuminate\Http\File($temp_path), $store_file_name, [
                        'visibility' => 'public',
                    ]);

                    // Delete local temp file
                    File::delete($temp_path);

                    array_push($output_files_name, $store_file_name);
                } else {
                    Storage::disk(Storage::getDefaultDriver())->putFileAs($save_path, $file_instance, $file_base_name, [
                        'visibility' => 'public',
                    ]);
                    array_push($output_files_name, $file_base_name);
                }
            } catch (Exception $e) {
                throw new Exception('An error occurred. Failed to upload file.');
            }

            try {
                // delete instance temp file
                File::delete($instance_temp_full_path);
            } catch (Exception $e) {
                //
            }

        } else { // IF Other Files
            try {
                Storage::disk(Storage::getDefaultDriver())->move($path, rtrim($save_path, '/').'/'.$file_base_name);
                array_push($output_files_name, $file_base_name);
            } catch (Exception $e) {
                throw new Exception('An error occurred. Failed to upload file.');
            }
        }

        // Delete Old Files if exists
        try {
            if ($old_files) {
                if (is_array($old_files)) {
                    // Delete Multiple File
                    foreach ($old_files as $item) {
                        $file_link = $save_path.'/'.$item;
                        delete_file($item);
                    }
                } elseif (is_string($old_files)) {
                    // Delete Single File
                    $file_link = $save_path.'/'.$old_files;
                    delete_file($file_link);
                }
            }
        } catch (Exception $e) {
            throw new Exception('An error occurred. Failed to delete old file.');
        }
    }

    delete_files_from_fileholder($files_path);

    if (count($output_files_name) == 1) {
        return $output_files_name[0];
    }

    return $output_files_name;
}

function delete_file($file_link)
{
    if (Storage::disk(Storage::getDefaultDriver())->exists($file_link)) {
        return Storage::disk(Storage::getDefaultDriver())->delete($file_link);
    }

    return false;
}

function get_default_currency_code($default_currency = null)
{
    if($default_currency == null) $default_currency = CurrencyProvider::default();
    if ($default_currency != false) {
        return $default_currency->code;
    }
    return "";
}
function get_default_currency($default_currency = null)
{
    if($default_currency == null) $default_currency = CurrencyProvider::default();
    if ($default_currency != false) {
        return $default_currency;
    }
    return "";
}
function get_default_currency_rate($default_currency_rate = null)
{
    if($default_currency_rate == null) $default_currency_rate = CurrencyProvider::default();
    if ($default_currency_rate != false) {
        return $default_currency_rate->rate;
    }
    return 0.00;
}
function get_default_currency_name($default_currency_name = null)
{
    if($default_currency_name == null) $default_currency_name = CurrencyProvider::default();
    if ($default_currency_name != false) {
        return $default_currency_name->country;
    }
    return '';
}

function card_currency_name($code)
{
    $currency = ExchangeRate::where('currency_code',$code)->first();
    return  $currency->name ?? get_default_currency_name();
}

function replace_array_key($array, $remove_keyword, $replace_keyword = "")
{
    $filter = [];
    foreach ($array as $key => $value) {
        $update_key = preg_replace('/' . $remove_keyword . '/i', $replace_keyword, $key);
        $filter[$update_key] = $value;
    }
    return $filter;
}


function get_paginate($data)
{
    try {
        return $data->onEachSide(2)->links();
    } catch (Exception $e) {
        return "";
    }
}


function set_payment_gateway_code($last_record_of_code)
{
    return intval($last_record_of_code + 5);
}

function make_input_name($string)
{
    $string         = preg_replace('/[^A-Za-z0-9]/', ' ', $string);
    $string         = preg_replace("/ /i", "_", $string);
    $string         = Str::lower($string);
    return $string;
}

/**
 * Function for Making Input field array with all information that comes from Frontend Form
 * @param array $validated
 * @return array $input_fields
 */
function decorate_input_fields($validated)
{

    $input_fields = [];

    $field_necessity_list = [
        '1'             => true,
        '0'             => false,
    ];
    $file_array_key = 0;
    $select_array_key = 0;
    $global_array_key = 0;
    foreach ($validated['input_type'] ?? [] as $key => $item) {
        $field_necessity = $validated['field_necessity'][$key] ?? "";

        $validation_rules = ['min' => 0, 'mimes' => []];

        if ($item == "file") {
            $extensions = $validated['file_extensions'][$file_array_key] ?? "";
            $extensions = explode(",", $extensions);

            $validation_rules = [
                'max'       => $validated['file_max_size'][$file_array_key] ?? 0,
                'mimes'     => $extensions,
                'min'       => 0,
                'options'  => [],
            ];

            $file_array_key++;
        } else if ($item == "select") {
            $options = $validated['select_options'][$select_array_key] ?? "";
            $options = explode(",", $options);

            $validation_rules = [
                'max'       => 0,
                'min'       => 0,
                'mimes'     => [],
                'options'   => $options,
            ];

            $select_array_key++;
        } else {
            $validation_rules = [
                'max'      => $validated['max_char'][$global_array_key] ?? 0,
                'mimes'    => [],
                'min'      => $validated['min_char'][$global_array_key] ?? 0,
                'options'  => [],
            ];
            $global_array_key++;
        }

        $validation_rules['required'] = $field_necessity_list[$field_necessity] ?? false;

        $input_fields[]     = [
            'type'          => $item,
            'label'         => $validated['label'][$key] ?? "",
            'name'          => make_input_name($validated['label'][$key] ?? ""),
            'required'      => $field_necessity_list[$field_necessity] ?? false,
            'validation'    => $validation_rules,
        ];
    }

    return $input_fields;
}


// Role Permission START

function permission_skip()
{
     return [
        'admin.logout',
        'admin.languages.switch',
        'admin.currency.search',
        'admin.notifications.clear',
        'admin.users.search',
        'admin.admins.search',
        'admin.users.sms.unverified',
        'admin.dashboard',
    ];
}

function get_role_permission_routes()
{
    $routes_info = Route::getRoutes()->get();
    $routes_name = [];
    foreach ($routes_info as $key => $item) {
        if (isset($item->action['as'])) {
            if (Str::is("admin.*", $item->action['as'])) {
                if (Str::is("admin.login*", $item->action['as'])) {
                    continue;
                } else if (Str::is("admin.profile*", $item->action['as'])) {
                    continue;
                } else if (Str::is("admin.password*", $item->action['as'])) {
                    continue;
                } else if (in_array($item->action['as'], permission_skip())) {
                    continue;
                }
                $routes_name[] = $item->action['as'];
            }
        }
    }

    $readable_route_text = [];
    foreach ($routes_name as $item) {
        $make_title = str_replace('admin.', "", $item);
        $make_title = str_replace('.', " ", $make_title);
        $make_title = ucwords($make_title);
        $readable_route_text[] = [
            'route'     => $item,
            'text'      => $make_title,
        ];
    }

    return $readable_route_text;
}

function get_route_info($route_name)
{
    $route_info = Route::getRoutes()->getByName($route_name);
    return $route_info;
}

function system_super_admin()
{
    if (AdminHasRole::whereHas('role', function ($query) {
        $query->where("name", AdminRoleConst::SUPER_ADMIN);
    })->exists()) return true;
    return false;
}

function admin_role_const()
{
    return AdminRoleConst::class;
}

function auth_admin_roles()
{
    return auth()->guard("admin")->user()->getRolesCollection();
}

function auth_admin_permissions()
{
    $auth_admin_roles = Auth::user()->roles;
    $permissions = [];
    foreach ($auth_admin_roles as $item) {
        if ($item->permission != null && $item->permission->hasPermissions != null) {
            foreach ($item->permission->hasPermissions as $innerItem) {
                array_push($permissions, $innerItem->route);
            }
        }
    }
    return array_unique($permissions);
}

function auth_is_super_admin()
{
    $auth_admin_roles = auth_admin_roles();
    if (in_array(AdminRoleConst::SUPER_ADMIN, $auth_admin_roles)) return true;
    return false;
}

function permission_protected()
{
    $permissions = get_role_permission_routes();
    $permissions = Arr::pluck($permissions, ["route"]);
    return $permissions;
}

function auth_admin_incomming_permission()
{
    $incomming_access = Route::currentRouteName();
    $auth_admin_permissions = auth_admin_permissions();
    if (auth_is_super_admin() == true) return true;
    if (!in_array($incomming_access, permission_protected())) return true;
    if (in_array($incomming_access, $auth_admin_permissions)) return true;
    return false;
}

function admin_permission_by_name($name)
{
    if (auth_is_super_admin()) return true;
    // routes every admin can open (RoleGuard skips them), e.g. dashboard
    if (in_array($name, permission_skip())) return true;
    if (in_array($name, auth_admin_permissions())) return true;
    return false;
}

function auth_has_no_role()
{
    if (count(auth_admin_roles()) == 0) {
        return true;
    }
    return false;
}

function auth_has_role()
{
    if (count(auth_admin_roles()) > 0) {
        return true;
    }
    return false;
}


function admin_permission_by_name_array($names)
{
    $auth_admin_permissions = auth_admin_permissions();
    if (auth_is_super_admin()) return true;
    $match = array_intersect($auth_admin_permissions, $names);
    if (count($match) > 0) {
        return true;
    }
    return false;
}

// Role Permission END
function remove_spaces($string)
{
    return \App\Support\LegacyTextFormatter::removeSpaces($string);
}

function get_admin_notifications()
{
    $notifications = AdminNotification::auth()->whereNot('type',NotificationConst::SIDE_NAV)->latest()->paginate(10);
    return $notifications;
}

function language_const()
{
    return LanguageConst::class;
}

function addMoneyChargeCalc($amount, $charges)
{
    $rate = $charges->rate ?? 0;
    if ($charges != null) {
        $fixed_charges = $charges->fixed_charge;
        $percent_charges = $charges->percent_charge;
    } else {
        $fixed_charges = 0;
        $percent_charges = 0;
    }
    $fixed_charge_calc = ($rate * $fixed_charges);
    $percent_charge_calc = ($amount / 100) * $percent_charges;
    $total_charge = $fixed_charge_calc + $percent_charge_calc;
    $total_amount = $amount + $total_charge;
    $data = [
        'requested_amount'  => $amount,
        'total_amount'      => $total_amount,
        'total_charges'     => $total_charge,
        'fixed_charge'      => $fixed_charge_calc,
        'percent_charges'   => $percent_charge_calc,
    ];
    return (object) $data;
}

function create_file($path, $mode = "w")
{
    return fopen($path, $mode);
}


function get_first_file_from_dir($dir)
{
    $files = Storage::disk(Storage::getDefaultDriver())->files($dir);

    if (is_array($files) && count($files) >= 1) {
        return $files[0];
    }

    return false;
}

function language_file_exists()
{
    $file_path = get_files_path('language-file');
    $files = Storage::disk(Storage::getDefaultDriver())->files($file_path);

    if (is_array($files) && count($files) >= 1) {
        return true;
    }

    return false;
}

function get_default_language_code() {
    return App::currentLocale();
}

function get_admin($username) {
    $admin = Admin::where("username",$username)->first();
    return $admin;
}

function setPageTitle(string $title) {
    $basic_settings = BasicSettingsProvider::get();
    return $basic_settings->site_name . " | " . $title;
}


function make_username($first_name, $last_name, $table = "users") {
    // Normalize the names to NFC form
    $first_name = normalizer_normalize($first_name, Normalizer::FORM_C);
    $last_name = normalizer_normalize($last_name, Normalizer::FORM_C);

    // Remove unwanted characters (only allowing letters and digits)
    $first_name = preg_replace('/[^\p{L}\p{N}]/u', '', $first_name);
    $last_name = preg_replace('/[^\p{L}\p{N}]/u', '', $last_name);

    $generate_name_with_count = "";
    do {
        // Generate username
        $firstName = $first_name;
        $lastName = $last_name;

        if ($generate_name_with_count == "") {
            if (mb_strlen($firstName) >= 6) {
                $generate_name = filter_string_lower($firstName);
            } else {
                $modfy_last_name = explode(' ', $lastName);
                $lastName = filter_string_lower($modfy_last_name[0]);
                $firstName = filter_string_lower($firstName);
                $generate_name = $firstName . $lastName;
                if (mb_strlen($generate_name) < 6) {
                    $firstName = filter_string_lower($firstName);
                    $lastName = filter_string_lower($lastName);
                    $generate_name = $firstName . $lastName;

                    if (mb_strlen($generate_name) < 6) {
                        $getCurrentLen = mb_strlen($generate_name);
                        $dueChar = 6 - $getCurrentLen;
                        $generate_due_char = strtolower(generate_random_string($dueChar));
                        $generate_name = $generate_name . $generate_due_char;
                    }
                }
            }
        } else {
            $generate_name = $generate_name_with_count;
        }

        // Find if the user already exists
        $chekUser = DB::table($table)->where('username', $generate_name)->first();

        if ($chekUser == null) {
            $loop = false;
        } else {
            $generate_name_with_count = $generate_name;

            $split_string = array_reverse(preg_split('//u', $generate_name_with_count, -1, PREG_SPLIT_NO_EMPTY));
            $username_string_part = "";
            $last_numeric_values = "";
            $numeric_close = false;

            foreach ($split_string as $character) {
                if ($numeric_close == false) {
                    if (is_numeric($character)) {
                        $last_numeric_values .= $character;
                    } else {
                        $numeric_close = true;
                    }
                }
                if ($numeric_close == true) {
                    $username_string_part .= $character;
                }
            }

            if ($last_numeric_values == "") { // If has no number in username string;
                $last_numeric_values = 1;
            }

            $username_string_part = implode('', array_reverse(preg_split('//u', $username_string_part, -1, PREG_SPLIT_NO_EMPTY))); // username back to original order;
            $last_numeric_values = strrev($last_numeric_values); // last number back to original order;
            $generate_name_with_count = $username_string_part . ($last_numeric_values + 1);
            $loop = true;
        }
    } while ($loop);
    return $generate_name;
}

function filter_string_lower($string) {
    // Convert to lowercase, considering multibyte characters
    return mb_strtolower($string, 'UTF-8');
}

function generate_random_string($length) {
    // Generate a random string with the specified length
    $characters = 'abcdefghijklmnopqrstuvwxyz';
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= mb_substr($characters, rand(0, mb_strlen($characters) - 1), 1);
    }
    return $randomString;
}


function generate_random_string_number($length = 12)
{
    $characters = 'ABCDEFGHJKMNOPQRSTUVWXYZ123456789abcdefghijklmnopqrstuvwxyz';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

function generate_unique_string($table,$column,$length = 10) {
    do{
       $generate_rand_string = generate_random_string_number($length);
       $unique = DB::table($table)->where($column,$generate_rand_string)->exists();
       $loop = false;
       if($unique) {
        $loop = true;
       }
       $unique_string = $generate_rand_string;
    }while($loop);

    return $unique_string;
}

function upload_file($file, $destination_path, $old_file = null)
{
    if (File::isFile($file)) {
        $save_path = get_files_path($destination_path);
        $file_extension = $file->getClientOriginalExtension();
        $file_type = File::mimeType($file);
        $file_size = File::size($file);
        $file_original_name = $file->getClientOriginalName();

        $file_base_name = explode('.', $file_original_name);
        array_pop($file_base_name);
        $file_base_name = implode('-', $file_base_name);

        $file_name = Str::uuid().'.'.$file_extension;

        $file_public_link = $save_path.'/'.$file_name;
        $file_asset_link = files_asset_path($destination_path).'/'.$file_name;

        $file_info = [
            'name' => $file_name,
            'type' => $file_type,
            'extension' => $file_extension,
            'size' => $file_size,
            'file_link' => $file_asset_link,
            'dev_path' => $file_public_link,
            'original_name' => $file_original_name,
            'original_base_name' => $file_base_name,
        ];

        try {
            if ($old_file) {
                $old_file_link = Storage::disk(Storage::getDefaultDriver())->path($save_path.'/'.$old_file);
                delete_file($old_file_link);
            }

            Storage::disk(Storage::getDefaultDriver())->putFileAs($save_path, $file, $file_name, [
                'visibility' => 'public',
            ]);
        } catch (Exception $e) {
            return false;
        }

        return $file_info;
    }

    return false;
}

function delete_files($files_link)
{
    if(is_array($files_link)) {
        foreach($files_link as $item) {
            if (File::exists($item)) {
                try {
                    File::delete($item);
                } catch (Exception $e) {
                    // return false;
                }
            }
        }
    }
}

function support_ticket_const() {
    return SupportTicketConst::class;
}

function get_percentage_from_two_number($total,$available,$result_type = "int") {
    if(is_numeric($total) && is_numeric($available)) {
        $one_percent = $total / 100;
        $result = 0;
        if($one_percent > 0) $result = $available / $one_percent;
        if($result_type == "int") return (int) ceil($result);
        return number_format($result, 2, ".", ",");
    }
}

function remove_speacial_char($string) {
    return preg_replace("/[^A-Za-z0-9]/","",$string);
}

function check_email($string) {
    if(filter_var($string,FILTER_VALIDATE_EMAIL)) {
        return true;
    }
    return false;
}

function generate_random_code($length = 6) {
    $numbers = '123456789';
    $numbersLength = strlen($numbers);
    $randNumber = '';
    for ($i = 0; $i < $length; $i++) {
        $randNumber .= $numbers[rand(0, $numbersLength - 1)];
    }
    return $randNumber;
}

function mailVerificationTemplate($user){
    $basic_settings = BasicSettingsProvider::get();
    $data = [
        'user_id'       => $user->id,
        'code'          => generate_random_code(),
        'token'         => generate_unique_string("user_authorizations","token",200),
        'created_at'    => now(),
    ];
    DB::beginTransaction();
    try{
        if($basic_settings->email_notification == true){
           try{
            $user->notify(new SendAuthorizationCode((object) $data));
           }catch(Exception $e){}
        }
        UserAuthorization::where("user_id",$user->id)->delete();
        DB::table("user_authorizations")->insert($data);
        DB::commit();
    }catch(Exception $e) {
        DB::rollBack();
        return back()->with(['error' => [__("Something went wrong! Please try again.")]]);

    }
    return redirect()->route('user.authorize.mail',$data['token'])->with(['warning' => [__("Please verify your mail address. Check your mail inbox to get verification code")]]);
}
function mailVerificationTemplateMerchant($merchant) {
    $basic_settings = BasicSettingsProvider::get();
    $data = [
        'merchant_id'       => $merchant->id,
        'code'          => generate_random_code(),
        'token'         => generate_unique_string("merchant_authorizations","token",200),
        'created_at'    => now(),
    ];

    DB::beginTransaction();
    try{
        if( $basic_settings->merchant_email_verification == true){
            try{
                $merchant->notify(new AuthSendAuthorizationCode((object) $data));
            }catch(Exception $e) {}

        }
        MerchantAuthorization::where("merchant_id",$merchant->id)->delete();
        DB::table("merchant_authorizations")->insert($data);

        DB::commit();
    }catch(Exception $e) {
        DB::rollBack();
        return back()->with(['error' => [__("Something went wrong! Please try again.")]]);
    }

    return redirect()->route('merchant.authorize.mail',$data['token'])->with(['warning' => [__("Please verify your mail address. Check your mail inbox to get verification code")]]);
}
function mailVerificationTemplateAgent($agent) {

    $basic_settings = BasicSettingsProvider::get();
    $data = [
        'agent_id'       => $agent->id,
        'code'          => generate_random_code(),
        'token'         => generate_unique_string("agent_authorizations","token",200),
        'created_at'    => now(),
    ];

    DB::beginTransaction();
    try{
        if( $basic_settings->agent_email_verification == true){
            try{
                $agent->notify(new AgentAuthSendAuthorizationCode((object) $data));
            }catch(Exception $e) { }

        }
        AgentAuthorization::where("agent_id",$agent->id)->delete();
        DB::table("agent_authorizations")->insert($data);

        DB::commit();
    }catch(Exception $e) {
        DB::rollBack();
        return back()->with(['error' => [__("Something went wrong! Please try again.")]]);
    }

    return redirect()->route('agent.authorize.mail',$data['token'])->with(['warning' => [__("Please verify your mail address. Check your mail inbox to get verification code")]]);
}
function mailVerificationTemplateApi($user) {
    $basic_settings = BasicSettingsProvider::get();

    $data = [
        'user_id'       => $user->id,
        'code'          => generate_random_code(),
        'token'         => generate_unique_string("user_authorizations","token",200),
        'created_at'    => now(),
    ];

    DB::beginTransaction();
    try{
        if( $basic_settings->email_notification == true){
            try{
                $user->notify(new SendAuthorizationCode((object) $data));
            }catch(Exception $e) {}
        }
        UserAuthorization::where("user_id",$user->id)->delete();
        DB::table("user_authorizations")->insert($data);
        DB::commit();
    }catch(Exception $e) {
        DB::rollBack();
        $error = ['error'=>[__("Something went wrong! Please try again.")]];
        return Helpers::error($error);
    }
      $error = ['errors'=>[__("Email verification is required")]];
      return Helpers::error($error);

}
function merchantMailVerificationTemplateApi($user) {
    $basic_settings = BasicSettingsProvider::get();

    $data = [
        'merchant_id'       => $user->id,
        'code'          => generate_random_code(),
        'token'         => generate_unique_string("merchant_authorizations","token",200),
        'created_at'    => now(),
    ];

    DB::beginTransaction();
    try{
        if( $basic_settings->merchant_email_verification == true){
            try{
                $user->notify(new AuthSendAuthorizationCode((object) $data));
            }catch(Exception $e) {}
        }
        MerchantAuthorization::where("merchant_id",$user->id)->delete();
        DB::table("merchant_authorizations")->insert($data);
        DB::commit();
    }catch(Exception $e) {
        DB::rollBack();
        $error = ['error'=>[__("Something went wrong! Please try again.")]];
        return Helpers::error($error);
    }
      $error = ['errors'=>[__("Email verification is required")]];
      return Helpers::error($error);

}
function agentMailVerificationTemplateApi($user) {
    $basic_settings = BasicSettingsProvider::get();
    $data = [
        'agent_id'       => $user->id,
        'code'          => generate_random_code(),
        'token'         => generate_unique_string("agent_authorizations","token",200),
        'created_at'    => now(),
    ];

    DB::beginTransaction();
    try{
        if( $basic_settings->agent_email_verification == true){
            try{
                $user->notify(new AgentAuthSendAuthorizationCode((object) $data));
            }catch(Exception $e) {}
        }
        AgentAuthorization::where("agent_id",$user->id)->delete();
        DB::table("agent_authorizations")->insert($data);
        DB::commit();
    }catch(Exception $e) {
        DB::rollBack();
        $error = ['error'=>[__("Something went wrong! Please try again.")]];
        return Helpers::error($error);
    }
      $error = ['errors'=>[__("Email verification is required")]];
      return Helpers::error($error);

}

function extension_const() {
    return ExtensionConst::class;
}

function global_const() {
    return GlobalConst::class;
}

function imageExtenstions() {
    return ['png','jpg','jpeg','svg','webp','gif'];
}

function its_image(string $string) {
    if(!is_string($string)) return false;
    $extension = explode(".",$string);
    $extension = strtolower(end($extension));
    if(in_array($extension,imageExtenstions())) return true;
    return false;
}

function get_file_link($path_source, $name = null)
{
    if ($name == null) {
        return false;
    }

    $path = files_asset_path($path_source);

    $link = $path.'/'.$name;

    return $link;
}

function get_file_basename_ext_from_link(string $link) {
    $link = $link;
    $file_name = explode("/",$link);
    $file_name = end($file_name);
    $file_base = explode(".",$file_name);
    $extension = end($file_base);
    array_pop($file_base);
    $file_base = implode(".",$file_base);
    return (object) ['base_name' => $file_base, 'extension' => $extension];
}
function makeActive($routeName, $type = null)
{
    $class = 'active';

    if (is_array($routeName)) {
        foreach ($routeName as $key => $value) {
            if (request()->routeIs($value)) {
                return $class;
            }
        }
    } elseif (request()->routeIs($routeName)) {
        return $class;
    }
}
function makeActiveRouteSlugOnly($routeName, $slug = null)
{
    $class = 'active';

    if (!request()->routeIs($routeName)) {
        return '';
    }

    $currentSlug = request()->route('slug');

    if ($slug === null && $currentSlug === null) {
        return $class;
    }

    if ($slug !== null && $slug === $currentSlug) {
        return $class;
    }

    return '';
}
function slug($string)
{
    return Illuminate\Support\Str::slug($string);
}

//moveable
function getDialCode()
{
    $client_ip = request()->ip() ?? false;
    $location = geoip()->getLocation($client_ip);
    $agent = new Agent();
    $mac = "";
    $data = [
        // 'user_id'       => $user->id,
        'ip'            => $client_ip,
        'mac'           => $mac,
        'city'          => $location['city'] ?? "",
        'country'       => $location['country'] ?? "",
        'longitude'     => $location['lon'] ?? "",
        'latitude'      => $location['lat'] ?? "",
        'timezone'      => $location['timezone'] ?? "",
        'browser'       => $agent->browser() ?? "",
        'os'            => $agent->platform() ?? "",
    ];
    $dial_code = get_country_phone_code($data['country']);
    return $dial_code;
}
function location_info()
{
    $client_ip = request()->ip() ?? false;
    $location = geoip()->getLocation($client_ip);
    $agent = new Agent();
    $mac = "";
    $data = [
        // 'user_id'       => $user->id,
        'ip'            => $client_ip,
        'mac'           => $mac,
        'city'          => $location['city'] ?? "",
        'country'       => $location['country'] ?? "",
        'longitude'     => $location['lon'] ?? "",
        'latitude'      => $location['lat'] ?? "",
        'timezone'      => $location['timezone'] ?? "",
        'browser'       => $agent->browser() ?? "",
        'os'            => $agent->platform() ?? "",
    ];

    $data['country'] = preg_replace('/^The\s+/i', '', $data['country'] ?? "");
    $dial_code = get_country_phone_code($data['country']);
    $info = [
        'dial_code' => $dial_code,
        'info' => [
            'country' => $data['country']
        ],
    ];
    return $info??[];

}
function payment_gateway_const() {
    return PaymentGatewayConst::class;
}
function get_user_notifications()
{
    if(auth()->guard('web')->check()){
        $notifications = UserNotification::auth()->latest()->take(5)->get();
    } else if(auth()->guard('merchant')->check()){
        $notifications = MerchantNotification::auth()->latest()->take(5)->get();
    }else if(auth()->guard('agent')->check()){
        $notifications = AgentNotification::auth()->latest()->take(5)->get();
    }
    return $notifications;

}
function selectedLang(){
    $default_language = Language::where('status',GlobalConst::ACTIVE)->first();
    $default_language_code = $default_language->code ?? LanguageConst::NOT_REMOVABLE;
    return session()->get('local')?? $default_language_code;
}
/**
 * Active (default) language row, loaded once per request.
 */
function default_language()
{
    return once(fn() => \App\Models\Admin\Language::where('status', GlobalConst::ACTIVE)->first());
}
function selectedLangDir(){
    if(session()->get('local')){
    $default_language = Language::where('code',session()->get('local'))->first();
    $default_language_dir = $default_language->dir ?? LanguageConst::NOT_REMOVABLE;
    }else{
        $default_language = default_language();
        $default_language_dir = $default_language->dir ?? LanguageConst::NOT_REMOVABLE;
    }
    return $default_language_dir;
}
function textLength($string, $length = 120)
{
    return \App\Support\LegacyTextFormatter::limit($string, $length);
}
function showDate($date, $format = 'd-m-Y')
{
    $lang = session()->get('lang');
    Carbon::setlocale((int)$lang);
    return Carbon::parse($date)->translatedFormat($format);
}
function authWalletBalance(){
    if(auth()->guard('web')->check()){
        $wallet = UserWallet::where('user_id',auth()->user()->id)->first();
        return get_amount($wallet->balance,null,get_wallet_precision());
    }else if(auth()->guard('merchant')->check()){
        $wallet = MerchantWallet::where('merchant_id',auth()->user()->id)->first();
        return get_amount($wallet->balance,null,get_wallet_precision());
    }else if(auth()->guard('agent')->check()){
        $wallet = AgentWallet::where('agent_id',auth()->user()->id)->first();
        return get_amount($wallet->balance,null,get_wallet_precision());
    }



}
function getAmount($amount, $length = 8)
{
    $amount = round($amount, $length);
    return $amount + 0;
}
function get_gateway_image($gateway_id){
    if($gateway_id != null){
        $gateway = PaymentGateway::where('id',$gateway_id)->first();
        $image = get_image($gateway->image,"payment-gateways");
    }else{
        $image = files_asset_path('profile-default');
    }

    return $image;

}
function get_gateway_name($gateway_id){
    $gateway = PaymentGateway::where('id',$gateway_id)->first();
    return $gateway->name;

}
function generateQr($val)
{

    // return "https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=$val&choe=UTF-8&chf=bg,s,FFFFFF00";
    return 'https://qrcode.tec-it.com/API/QRCode?data='.$val;
}
function userGuard() {
    if(auth()->guard('web')->check()){
        $user = auth()->guard('web')->user();
        $userType = 'USER';
        $guard = "web";
    } else if(auth()->guard('api')->check()){
        $user = auth()->guard('api')->user();
        $userType = 'USER';
        $guard = "api";
    }else if(auth()->guard('merchant')->check()){
        $user = auth()->guard('merchant')->user();
        $userType = 'MERCHANT';
        $guard = "merchant";
    }else if(auth()->guard('merchant_api')->check()){
        $user = auth()->guard('merchant_api')->user();
        $userType = 'MERCHANT';
        $guard = "merchant_api";
    }else if(auth()->guard('agent')->check()){
        $user = auth()->guard('agent')->user();
        $userType = 'AGENT';
        $guard = "agent";
    }else if(auth()->guard('agent_api')->check()){
        $user = auth()->guard('agent_api')->user();
        $userType = 'AGENT';
        $guard = "agent_api";
    }else if(auth()->guard('admin')->check()){
        $user = auth()->guard('admin')->user();
        $userType = 'ADMIN';
        $guard = "admin";
    }

    return [
        'user'=>$user,
        'type'=> $userType,
        'guard'=>$guard
    ];
}
function generate_google_2fa_auth_qr() {
    $google2FA = new \PragmaRX\Google2FA\Google2FA();
    $secret_key = $google2FA->generateSecretKey();
    $user = auth()->user();
    $site_url = App::make('url')->to('/');
    if($user->two_factor_secret) {
        $generate_text = $google2FA->getQRCodeUrl($site_url,$user->username,$user->two_factor_secret);
    }else {
        $generate_text = $google2FA->getQRCodeUrl($site_url,$user->username,$secret_key);
        $user->update([
            'two_factor_secret' => $secret_key,
        ]);
    }
    // $qr_image = 'https://chart.googleapis.com/chart?cht=qr&chs=350x350&chl='.$generate_text;
    // $qr_image = 'https://qrcode.tec-it.com/API/QRCode?data='.$generate_text;
    $qr_image = QrCode::format("svg")->generate($generate_text);
    return $qr_image;
}

function generate_google_2fa_user_qr_text(mixed $user): string
{
    $google2FA = new \PragmaRX\Google2FA\Google2FA();
    $secret_key = $google2FA->generateSecretKey();

    $site_name = BasicSettingsProvider::get()->site_name;
    if ($user->two_factor_secret) {
        $generate_text = $google2FA->getQRCodeUrl($site_name, $user->username, $user->two_factor_secret);
    } else {
        $generate_text = $google2FA->getQRCodeUrl($site_name, $user->username, $secret_key);
        $user->update([
            'two_factor_secret' => $secret_key,
        ]);
    }
    return $generate_text;
}

function googleTwoFactorVerificationTemplate($user) {
    return redirect()->route('user.authorize.google.2fa')->with(['error' => [__("Please verify two factor authentication")]]);
}
function merchantGoogleTwoFactorVerificationTemplate($user) {
    return redirect()->route('merchant.authorize.google.2fa')->with(['error' => [__("Please verify two factor authentication")]]);
}
function agentGoogleTwoFactorVerificationTemplate($user) {
    return redirect()->route('agent.authorize.google.2fa')->with(['error' => [__("Please verify two factor authentication")]]);
}


function google_2fa_verify($secret_key,$code) {
    $google2FA = new \PragmaRX\Google2FA\Google2FA();
    if($google2FA->verifyKey($secret_key, $code,0) == false) {
        throw ValidationException::withMessages([
            'code'       => "Invalid authentication code",
        ]);
        return false;
    }
    return true;
}
function google_2fa_verify_api($secret_key,$code) {
    $google2FA = new \PragmaRX\Google2FA\Google2FA();
    if($google2FA->verifyKey($secret_key, $code,0) == false) {
        // throw ValidationException::withMessages([
        //     'code'       => "Invalid authentication code",
        // ]);
        return false;
    }
    return true;
}

function getTrxNum($length = 8)
{
    $characters = '123456789';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}
function get_auth_guard() {
    if(auth()->guard("web")->check()) {
        return "web";
    }else if(auth()->guard("admin")->check()) {
        return "admin";
    }else if(auth()->guard("api")->check()) {
        return "api";
    }else if(auth()->guard("merchant")->check()) {
        return "merchant";
    }else if(auth()->guard("merchant_api")->check()) {
        return "merchant_api";
    }else if(auth()->guard("agent")->check()) {
        return "agent";
    }else if(auth()->guard("agent_api")->check()) {
        return "agent_api";
    }
    return "";
}
function ticketType(){
    $active = UserSupportTicket::active()->count();
    $pending = UserSupportTicket::pending()->count();
    $solved = UserSupportTicket::solved()->count();
    $all = UserSupportTicket::count();
    return [
        'active' => $active,
        'pending' => $pending,
        'solved' => $solved,
        'all' => $all,
    ];
}
function get_default_currency_symbol($default_currency = null)
{
    if($default_currency == null) $default_currency = CurrencyProvider::default();
    if ($default_currency != false) {
        return $default_currency->symbol;
    }
    return "";
}
if (!function_exists('formatNumberInKNotation')) {
    function formatNumberInKNotation (Int $number, Int $decimals = 1) : String {
        $unitSize = 1000;
        $units = ["", "K", "M", "B", "T"];
        $unitsCount = ($number === 0) ? 0 : floor(log(abs($number), $unitSize));
        $unit = $units[min($unitsCount, count($units) - 1)];
        $value = round($number / pow($unitSize, $unitsCount), $decimals);
        return $value . $unit;
    }
}

if(!function_exists('dateFormat')){
    function dateFormat($format, $date){
        return date($format, strtotime($date));
    }
}
function generateTransactionReference()
{
    return 'TXREF_' . time();
}
function generateTrxString($table,$column,$prefix = '',$length = 8) {
    do{
       $generate_number = getTrxNum($length);
       $generate_number = $prefix.''.$generate_number;
       $unique = DB::table($table)->where($column,$generate_number)->exists();
       $loop = false;
       if($unique) {
        $loop = true;
       }
       $unique_number = $generate_number;
    }while($loop);

    return $unique_number;
}

function module_access($key,$module = null)
{
    if (!$module) {
        $module = ModuleSetting::query();
    }
    return $module->where('slug',$key)->first();
}
function module_access_api($key)
{
    $module = ModuleSetting::where('slug',$key)->first();
    return  $module->status;
}
function module_access_merchant_api($key)
{
    $module = ModuleSetting::where('slug',$key)->first();
    return  $module->status;
}
//flutterwave automatic withdrawal helper functions
function getFlutterwaveBanks($iso2){
    $cardApi = PaymentGateway::where('type',"AUTOMATIC")->where('alias','flutterwave-money-out')->first();
    $secretKey = getPaymentCredentials($cardApi->credentials,'Secret key');
    $base_url =getPaymentCredentials($cardApi->credentials,'Base Url');
    $curl = curl_init();
    curl_setopt_array($curl, array(
      CURLOPT_URL =>  $base_url.'/banks'.'/'.$iso2,
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_ENCODING => "",
      CURLOPT_MAXREDIRS => 10,
      CURLOPT_TIMEOUT => 30,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
      CURLOPT_CUSTOMREQUEST => "GET",
      CURLOPT_HTTPHEADER => array(
        "Authorization: Bearer ". $secretKey
      ),
    ));

    $response = curl_exec($curl);
    curl_close($curl);
    $banks = json_decode($response,true);

    return filterBanks($banks['data']??[]);
}

function filterBanks($banks)
{
    $search_keyword = [
        'Mobile Money', 'mobile', 'mobile-money', 'MOBILE MONEY',
        'mobile money', 'mobile transfer', 'airtel', 'AIRTEL',
        'MOBILE TRANSFER', 'Mobile Transfer',"MTN","mtn","Mtn"
    ];

    // Filter the banks that do not match any keyword in $search_keyword
    $filtered_banks = array_filter($banks, function ($bank) use ($search_keyword) {
        // Ensure $bank is an array and contains the 'name' key
        if (is_array($bank) && isset($bank['name'])) {
            foreach ($search_keyword as $keyword) {
                if (stripos($bank['name'], $keyword) !== false) {
                    return false; // Return false to filter out this bank
                }
            }
            return true; // Keep this bank
        }
        return false; // Filter out invalid entries
    });
    return $filtered_banks;
}
function checkBankAccount($account_number,$bank_code){

    $cardApi = PaymentGateway::where('type',"AUTOMATIC")->where('alias','flutterwave-money-out')->first();
    $secretKey = getPaymentCredentials($cardApi->credentials,'Secret key');
    $base_url =getPaymentCredentials($cardApi->credentials,'Base Url');
    $ch = curl_init();
    $url =   $base_url.'/accounts/resolve';
    $data = [
        "account_number" => $account_number,
        "account_bank" => $bank_code
    ];

    $headers = [
        "Authorization: Bearer ". $secretKey,
        'Content-Type: application/json'
    ];

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        return curl_errno($ch);
    } else {
        $data = json_decode($response,true);
        return $data;
    }

    curl_close($ch);
}
function getPaymentCredentials($credentials,$label){
    $data = null;
    foreach ($credentials as $object) {
        $object = (object)$object;
        if ($object->label === $label) {
            $data = $object;
            break;
        }
    }
    return $data->value;
}
function flutterwaveBalance($secret_key = null){

    $cardApi = VirtualCardApi::first();
    $secretKey = $secret_key??$cardApi->config->flutterwave_secret_key;
    $base_url = $cardApi->config->flutterwave_url;
    $curl = curl_init();
    curl_setopt_array($curl, array(

        CURLOPT_URL => $base_url.'/balances',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => "",
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => "GET",
        CURLOPT_HTTPHEADER => array(

            "Content-Type: application/json",
            "Authorization: Bearer ". $secretKey
        ),
    ));

    $response = curl_exec($curl);

    curl_close($curl);
    $result = json_decode($response);
    $currency =  get_default_currency_code();
    if ($result->status == 'success'){

        $key = array_search( $currency, array_column($result->data, 'currency'));
        $balance =  (array) $result;
        $base_curr =  $balance['data'][$key];
        $balance = $base_curr->available_balance;
       $data =[
        'status' => true,
        'message' => __("SuccessFully Fetch Account Balance"),
        'balance' => $balance,
       ];

    }else{
        $data =[
            'status' => false,
            'message' => __("Something went wrong! Please try again."),
            'balance' => 0.0,
           ];

    }
    return $data;
}
function menuActive($routeName)
{
    $class = "active";
    if (is_array($routeName)) {
        foreach ($routeName as $key => $value) {
            if (request()->routeIs($value)) {
                return $class;
            }
        }
    } elseif (request()->routeIs($routeName)) {
        return $class;
    }
}
function get_api_languages(){

    $lang = Language::get()->map(function($data,$index){

        if(file_exists(base_path('lang/') . $data->code . '.json') == false) return false;

        $json = json_decode(file_get_contents(base_path('lang/') . $data->code . '.json'),true);
        $lan_key_values = [];
        if($json != null) {
            foreach($json as $lan_key=>$item) {
                $lan_key_original = $lan_key;
                $lan_key = preg_replace('/[^A-Za-z0-9]/i',' ',strtolower($lan_key));
                if(strlen($lan_key) > 40) {
                    // $lan_key = substr($lan_key,0,20);
                    $word_array = explode(" ",$lan_key);
                    $count_char = 0;
                    foreach($word_array as $word_key => $word) {
                        $count_char += strlen($word);
                        if($count_char > 40) {
                            $get_limit_val = array_splice($word_array,0,$word_key);
                            $lan_key = implode(" ",$get_limit_val);
                            $count_char = 0;
                            break;
                        }
                    }
                }

                // Make Key Readable
                $var_array = explode(" ",$lan_key);
                foreach($var_array as $key=>$var) {
                    if($key > 0) {
                        $var_array[$key] = ucwords($var);
                    }
                }

                $lan_key = implode("",$var_array);

                if(array_key_exists($lan_key,$lan_key_values) && $lan_key_values[$lan_key] != $item) {
                    throw new Exception("Duplicate Key Found! Please check/update this key [$lan_key_original]");
                }

                ($lan_key != "") ? $lan_key_values[$lan_key] = $item : "";
            }
        }

        return [
            'name'                  => $data->name,
            'code'                  => $data->code,
            'status'                => $data->status,
            'dir'                   => $data->dir,
            'translate_key_values'  =>$lan_key_values,
        ];
    })->reject(function($value) {
        return $value == false;
    });

    return $lang;
}
function send_push_notification(array $users,array $data) {
    $basic_settings = BasicSettingsProvider::get();
    if(!$basic_settings) {
        return false;
    }
    $notification_config = $basic_settings->push_notification_config;
    if(!$notification_config) {
        return false;
    }
    $instance_id    = $notification_config->instance_id ?? null;
    $primary_key    = $notification_config->primary_key ?? null;
    if($instance_id == null || $primary_key == null) {
        return false;
    }
    $notification = new PushNotifications(
        array(
            "instanceId" => $notification_config->instance_id,
            "secretKey" => $notification_config->primary_key,
        )
    );

    $notification_data = $data;

    $response = $notification->publishToUsers(
        $users,
        [
            "web"   => [
                "notification"      => $notification_data,
            ],
        ],
    );

    return $response;
}

function totalAdminProfits(){

    $total_profits = agentOnBaseCurrency(TransactionCharge::with('transactions')
    ->whereHas('transactions', function ($query) {
        $query->where('status',1);
    })->get());
    return  $total_profits??0;

}
function agentOnBaseCurrency($profits){
    $totalAmount = 0;
    foreach ($profits as $profit) {
        $requestAmount = $profit->total_charge;
        if ($profit->transactions->type == PaymentGatewayConst::TYPEADDMONEY) {
            $exchange_rate = $profit->transactions->currency->rate ?? get_default_currency_rate();
        } else {
            $exchange_rate =$profit->transactions->creator_wallet->currency->rate ?? get_default_currency_rate();
        }
        // Validate $exchange_rate to avoid division by zero
        if (!$exchange_rate || $exchange_rate == 0) {
            // Handle the error case, log or assign a default value
            $exchange_rate = 1; // Default fallback value (modify as per your requirements)
        }
        $result = $requestAmount / $exchange_rate;
        $totalAmount += $result;
    }
    return $totalAmount ?? 0;
}
/**
 * Active virtual card API settings, loaded once per request.
 */
function virtual_card_api()
{
    return once(fn() => VirtualCardApi::first());
}

function virtual_card_system($name)
{
    $method = virtual_card_api();
    if( $method->config->name == $name){
        return  $method->config->name;
    }else{
        return false;
    }
}
 function activeCardSystem(){
    if(virtual_card_system('flutterwave') == "flutterwave"){
        $active_virtual_system = "flutterwave";
    }elseif(virtual_card_system('sudo') == "sudo"){
        $active_virtual_system = "sudo";
    }elseif(virtual_card_system('stripe') == "stripe"){
        $active_virtual_system = "stripe";
    }elseif(virtual_card_system('strowallet') == "strowallet"){
        $active_virtual_system = "strowallet";
    }elseif(virtual_card_system('cardyfie') == "cardyfie"){
        $active_virtual_system = "cardyfie";
    }

    return  $active_virtual_system ?? "";
 }
 function activeCardData(){
    // one memoized card API row + ONE count query (total / active / inactive) for the active card system
    $cardApi = virtual_card_api();
    $system  = activeCardSystem();
    $api_mode = match($system) {
        'cardyfie'              => $cardApi->config->cardyfie_mode ?? null,
        'stripe', 'strowallet'  => $cardApi->config->strowallet_mode ?? null,
        'sudo'                  => $cardApi->config->sudo_mode ?? null,
        default                 => null,
    };
    $card_mode = GlobalConst::SANDBOX;
    if($api_mode == GlobalConst::LIVE){
        $card_mode = $system == 'cardyfie' ? GlobalConst::ENV_PRODUCTION : GlobalConst::LIVE;
    }

    // system => [model, active condition, inactive condition, mode column]
    $map = [
        'flutterwave'   => [VirtualCard::class,           'is_active = 1',        'is_active = 0',                        null],
        'sudo'          => [SudoVirtualCard::class,       'status = 1',           'status = 0',                           null],
        'stripe'        => [StripeVirtualCard::class,     'status = 1',           'status = 0',                           'mode'],
        'strowallet'    => [StrowalletVirtualCard::class, 'is_active = 1',        'is_active = 0',                        null],
        'cardyfie'      => [CardyfieVirtualCard::class,   "status = 'ENABLED'",   "status IN ('PENDING', 'FREEZE')",      'env'],
    ];
    $row = null;
    if(isset($map[$system])){
        [$model, $active, $inactive, $mode_column] = $map[$system];
        $row = $model::toBase()
                ->when($mode_column, fn($query) => $query->where($mode_column, $card_mode))
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN {$active} THEN 1 ELSE 0 END) as active, SUM(CASE WHEN {$inactive} THEN 1 ELSE 0 END) as inactive")
                ->first();
    }

    return [
        'virtual_cards'     => (int) ($row->total ?? 0),
        'active_cards'      => (int) ($row->active ?? 0),
        'inactive_cards'    => (int) ($row->inactive ?? 0),
    ];
 }

 function userActiveCardData(){
    $user = auth()->user();
    $cardApi = virtual_card_api();

    $api_mode = null;
    if(activeCardSystem() == 'cardyfie'){
         $api_mode = $cardApi->config->cardyfie_mode ?? null;
    }elseif(activeCardSystem() == 'stripe'){
        $api_mode = $cardApi->config->strowallet_mode ?? null;
    }elseif(activeCardSystem() == 'sudo'){
        $api_mode = $cardApi->config->sudo_mode ?? null;
    }elseif(activeCardSystem() == 'strowallet'){
        $api_mode = $cardApi->config->strowallet_mode ?? null;
    }

    $card_mode = GlobalConst::SANDBOX;
    if(isset($api_mode) ){
        if($api_mode == GlobalConst::SANDBOX){
            $card_mode = GlobalConst::SANDBOX;
        }else if($api_mode == GlobalConst::LIVE){
            $card_mode = activeCardSystem() == 'cardyfie' ? GlobalConst::ENV_PRODUCTION : GlobalConst::LIVE;
        }else{
            $card_mode = GlobalConst::SANDBOX;
        }
    }

    if(virtual_card_system('flutterwave') == "flutterwave"){
        // one query, counts and balance are taken from the loaded cards
        $all_cards      = VirtualCard::where('user_id',$user->id)->get();
        $virtual_cards  = $all_cards->count();
        $active_cards   = $all_cards->where('is_active',1)->count();
        $inactive_cards = $all_cards->whereIn('is_active',[0])->count();
        $total_balance  = $all_cards->where('is_active',1)->sum('amount');
        $total_cards    = $all_cards->where('is_active',1)->values();
    }elseif(virtual_card_system('sudo') == "sudo"){
        // one query, counts and balance are taken from the loaded cards
        $all_cards      = SudoVirtualCard::where('user_id',$user->id)->get();
        $virtual_cards  = $all_cards->count();
        $active_cards   = $all_cards->where('status',1)->count();
        $inactive_cards = $all_cards->whereIn('status',[0])->count();
        $total_balance  = $all_cards->where('status',1)->sum('amount');
        $total_cards    = $all_cards->where('status',1)->values();
    }elseif(virtual_card_system('stripe') == "stripe"){
        // one query, counts and balance are taken from the loaded cards
        $all_cards      = StripeVirtualCard::where('user_id',$user->id)->where('mode',$card_mode)->get();
        $virtual_cards  = $all_cards->count();
        $active_cards   = $all_cards->where('status',1)->count();
        $inactive_cards = $all_cards->whereIn('status',[0])->count();
        $total_balance  = $all_cards->where('status',1)->sum('amount');
        $total_cards    = $all_cards->where('status',1)->values();
    }elseif(virtual_card_system('strowallet') == "strowallet"){
        // one query, counts and balance are taken from the loaded cards
        $all_cards      = StrowalletVirtualCard::where('user_id',$user->id)->get();
        $virtual_cards  = $all_cards->count();
        $active_cards   = $all_cards->where('is_active',1)->count();
        $inactive_cards = $all_cards->whereIn('is_active',[0])->count();
        $total_balance  = $all_cards->where('is_active',1)->sum('balance');
        $total_cards    = $all_cards->where('is_active',1)->values();
    }elseif(virtual_card_system('cardyfie') == "cardyfie"){
        // one query, counts and balance are taken from the loaded cards
        $all_cards      = CardyfieVirtualCard::where('user_id',$user->id)->where('env',$card_mode)->get();
        $virtual_cards  = $all_cards->count();
        $active_cards   = $all_cards->where('status','"ENABLED"')->count();
        $inactive_cards = $all_cards->whereIn('status', ['PENDING', 'FREEZE'])->count();
        $total_balance  = $all_cards->sum('amount');
        $total_cards    = $all_cards->where('status',"ENABLED")->values();
    }
    $virtual_card_info =[
        'virtual_cards'     =>  $virtual_cards ?? 0,
        'active_cards'      =>  $active_cards ?? 0,
        'inactive_cards'    =>  $inactive_cards ?? 0,
        'total_balance'     =>  $total_balance ?? 0,
        'total_cards'       =>  $total_cards ?? [],
    ];

    return  $virtual_card_info??[];
 }
 function get_transaction_numeric_attribute(string $attribute) {
    if($attribute == PaymentGatewayConst::SEND) {
        return "-";
    }else if($attribute == PaymentGatewayConst::RECEIVED) {
        return "+";
    }
    return "";
}
function get_transaction_numeric_attribute_request_money(string $attribute) {
    if($attribute == PaymentGatewayConst::SEND) {
        return "+";
    }else if($attribute == PaymentGatewayConst::RECEIVED) {
        return "-";
    }
    return "";
}
function remove_special_char($string,$replace_string = "") {
    return preg_replace("/[^A-Za-z0-9]/",$replace_string,$string);
}

function getCurrencyList(){

    $credentials  = GatewayAPi::first();
    $response = Http::withToken($credentials->secret_key)->get('https://api.stripe.com/v1/country_specs',[
        'limit' => 41,
    ]);

    $statusCode = $response->getStatusCode();

    if($statusCode == 200){
        $content    = json_decode($response->getBody()->getContents());

        $uniq_currencies = [];

        foreach ($content->data as $key => $item) {
            $uniq_currencies = array_merge($uniq_currencies, array_unique($item->supported_payment_currencies));
        }

        $uniq_currencies = array_values(array_unique($uniq_currencies));

        $currencies = [];

        foreach ($uniq_currencies as  $value) {
            $currency = get_currency_code(strtoupper($value),get_default_currency_name());
            $currencies[] =  (object) $currency;
        }
        foreach ($currencies as $currency) {
            // Check if the object has the 'currency_code' and 'country' properties
            if (
                property_exists($currency, 'currency_code') &&
                property_exists($currency, 'country') &&
                $currency->currency_code === get_default_currency_code() &&
                $currency->country === get_default_currency_name()
            ) {
                $filteredArray[] = $currency;
            }
        }
        return $filteredArray;
    }else{
        return back()->with(['error' => ['Unable to connect with API, Please Contact Support!']]);
    }

}
function get_currency_code($currency,$country_name) {
    $countries = json_decode(file_get_contents(resource_path('world/countries.json')), true);
    $currency_data = [];

    foreach($countries as $item) {

        if($item['currency'] == $currency && $item['name'] == $country_name) {
            $currency_data = [
                'currency_name' => $item['currency_name'],
                'currency_code' => $item['currency'],
                'country' => $item['name'],
                'currency_symbol' => $item['currency_symbol'],
            ];
        }
    }
    return $currency_data;
}
function conversionAmountCalculation($amount, $from_currency_rate, $to_currency_rate){
    return ($amount / $from_currency_rate) * $to_currency_rate;
}
function get_files_public_path($slug)
{
    $files_path = files_path($slug)->path ?? "";
    return $files_path;
}
function generate_random_number($length = 12)
{
    $characters = '0123456789';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}
function authGuardApi(){
    if (Auth::check()) {
        $guardName = Auth::getDefaultDriver();
        if( $guardName == 'web'){
            $userType = 'USER';
        } else if( $guardName == 'api'){
            $userType = 'USER';
        } else if( $guardName == 'agent'){
            $userType = 'AGENT';
        } else if($guardName == 'agent_api'){
            $userType = 'AGENT';
        } else if($guardName == 'merchant'){
            $userType = 'MERCHANT';
        } else if($guardName == 'merchant_api'){
            $userType = 'MERCHANT';
        }
        if(auth()->guard($guardName)->check()){
            $user = auth()->user();
            $userType = $userType;
            $guard = $guardName;
        }
        return [
            'user'=>$user,
            'type'=> $userType,
            'guard'=>$guard
        ];
    }
}
function files_asset_path_basename($slug)
{
    return files_path($slug)->path;
}


function checkSeederValue($value){
    $input_value = explode('/',$value);
    if(isset($input_value) && isset($input_value[0]) && $input_value[0] ==  'seeder'){
        $oldImage = null;
    }else{
        $oldImage = $value;
    }
    return $oldImage;

}
function make_user_id_for_pusher($user_type, $user_id){
    return remove_special_char(get_full_url_host(), "-") . '-' . $user_type . '-' . $user_id;
}
/**
 * Get Full URL Path
 */
function get_full_url_host(){
    $base_url = url('/');
    $parse_base_url = parse_url($base_url);
    $path = $parse_base_url['path'] ?? "";
    $full_url_host = $parse_base_url['host'] . '' . $path;
    return $full_url_host;
}
// function get_full_url_host(){
//     $base_url = url('/');
//     $parse_base_url = parse_url($base_url);
//     $host = $parse_base_url['host'] ?? "";
//     $path = $parse_base_url['path'] ?? "";
//     $full_url_host = $host . '' . $path;
//     return $full_url_host;
// }
function getFirstChar($sentence){
    return \App\Support\LegacyTextFormatter::initials($sentence);
}
function scheduleBillPayApiCall($payBill){
    $submittedAt = $payBill['submittedAt'];
    $finalStatusAvailabilityAt = $payBill['finalStatusAvailabilityAt'];
    $delayInSeconds = strtotime($finalStatusAvailabilityAt) - strtotime($submittedAt);
    return  $delayInSeconds;
}
function billPayCurrency($transaction){
    $transaction_details = $transaction->details;
    if(isset($transaction_details->bill_type)){
        $sender_currency =  $transaction_details->charges->sender_currency;
        $wallet_currency = $transaction_details->charges->wallet_currency;
    }else{
        $sender_currency = get_default_currency_code();
        $wallet_currency = get_default_currency_code();
    }
      $currency = [
        'sender_currency' => $sender_currency,
        'wallet_currency' => $wallet_currency,
    ];
    return $currency;

}
function billPayExchangeRate($transaction){
    $transaction_details = $transaction->details;
    if(isset($transaction_details->bill_type)){
        $exchange_info =  get_amount(1,$transaction_details->charges->sender_currency)." = ".get_amount($transaction_details->charges->exchange_rate,$transaction_details->charges->wallet_currency,4);
    }else{
        $exchange_info = get_amount(1,get_default_currency_code())." = ".get_amount(1,get_default_currency_code());
    }
      $rate = [
        'exchange_info' => $exchange_info,
    ];
    return $rate;

}
function amountOnBaseCurrency($transactions){
    $totalAmount = 0;
    foreach ($transactions as $transaction) {
        $requestAmount = $transaction->request_amount;
        $exchange_rate = $transaction->details->charges->exchange_rate;
        $result = $requestAmount * $exchange_rate;
        $totalAmount += $result;
    }
    return $totalAmount??0 ;
}
function virtualCardAmountOnBaseCurrency($cards){
    $totalAmount = 0;
    foreach ($cards as $card) {
        $requestAmount = $card->amount??$card->balance??0;
        $exchange_rate = ExchangeRate::where('currency_code',$card->currency)->first()->rate??1;
        $result = $requestAmount / $exchange_rate;
        $totalAmount += $result;
    }
    return $totalAmount??0 ;
}

function topUpCurrency($transaction){
    $transaction_details = $transaction->details;
    if(isset($transaction_details->topup_type)){
        $destination_currency =  $transaction_details->charges->destination_currency;
        $wallet_currency = $transaction_details->charges->sender_currency;
    }else{
        $destination_currency = get_default_currency_code();
        $wallet_currency = get_default_currency_code();
    }
      $currency = [
        'destination_currency' => $destination_currency,
        'wallet_currency' => $wallet_currency,
    ];
    return $currency;

}
function topUpExchangeRate($transaction){
    $transaction_details = $transaction->details;
    if(isset($transaction_details->topup_type)){
        $exchange_info =  get_amount(1,$transaction_details->charges->destination_currency)." = ".get_amount($transaction_details->charges->exchange_rate,$transaction_details->charges->sender_currency,4);
    }else{
        $exchange_info = get_amount(1,get_default_currency_code())." = ".get_amount(1,get_default_currency_code());
    }
      $rate = [
        'exchange_info' => $exchange_info,
    ];
    return $rate;

}
function receiver_currency($code){
    $receiver_currency = ExchangeRate::where(['currency_code' => $code])->first();
    return [
        'rate' =>  $receiver_currency->rate??1,
        'currency' =>  $receiver_currency->currency_code,
    ];
}
function freedom_countries($type){
    $country_restriction = CountryRestriction::where('slug',$type)->first();
    $rejectedCountries = $country_restriction->data;
    $allCountries = get_all_countries();
    $freedomCountries = array_filter($allCountries, function($country) use ($rejectedCountries) {
        return !in_array($country->name, $rejectedCountries);
    });
    $freedomCountries = array_values($freedomCountries);
    return $freedomCountries;
}
//for sms gateway
function smsShortCodeReplacer($shortCode, $replace_with, $template_string)
{
    return str_replace($shortCode, $replace_with, $template_string);
}

function sendSms($user, $type, $shortCodes = [])
{

    try {
        $basic_settings = BasicSettingsProvider::get();
        // template of the receiver's account type (user/agent/merchant), null when disabled
        $smsTemplate = SmsTemplate::forReceiver($type, $user);
        $platform = $basic_settings->sms_config->name;

        $sendSms = new SendSms;
        if ($smsTemplate) {
            $template = $smsTemplate->render($shortCodes);
            $message = smsShortCodeReplacer("{{message}}", $template, $basic_settings->sms_api);
            $message = smsShortCodeReplacer("{{name}}", $user->username, $message);
            $sendSms->$platform($user->full_mobile, $basic_settings->site_name, $message, $basic_settings->sms_config);
        }
    } catch (Exception $e) {
    }
}
function sendSmsNotAuthUser($mobile, $type, $shortCodes = [])
{
    try {
        $basic_settings = BasicSettingsProvider::get();
        // mobile only receiver (e.g. register code): account type comes from the current panel
        $smsTemplate = SmsTemplate::forReceiver($type);
        $platform = $basic_settings->sms_config->name;

        $sendSms = new SendSms;
        if ($smsTemplate) {
            $template = $smsTemplate->render($shortCodes);
            $message = smsShortCodeReplacer("{{message}}", $template, $basic_settings->sms_api);
            $message = smsShortCodeReplacer("{{name}}", "User", $message);
            $sendSms->$platform($mobile, $basic_settings->site_name, $message, $basic_settings->sms_config);
        }
    } catch (Exception $e) {
    }
}

function smsVerificationTemplate($user) {
    $basic_settings = BasicSettingsProvider::get();
    $code               = generate_random_code();
    $data = [
        'user_id'       => $user->id,
        'code'          => $code,
        'token'         => generate_unique_string("user_authorizations","token",200),
        'created_at'    => now(),
    ];

    DB::beginTransaction();
    try{

        if( $basic_settings->sms_notification == true){
            try{
                sendSms($user,'SVER_CODE', [
                    'code' => $code
                ]);
            }catch(Exception $e) {}
        }
        UserAuthorization::where("user_id",$user->id)->delete();
        DB::table("user_authorizations")->insert($data);
        DB::commit();
    }catch(Exception $e) {
        DB::rollBack();
        return back()->with(['error' => [__("Something went wrong! Please try again.")]]);
    }
    return redirect()->route('user.authorize.sms',$data['token'])->with(['warning' => [__("Please verify your phone number. Check your inbox to get verification code")]]);
}
function smsVerificationTemplateApi($user) {

    $basic_settings = BasicSettingsProvider::get();
    $code               = generate_random_code();
    $data = [
        'user_id'       => $user->id,
        'code'          => $code,
        'token'         => generate_unique_string("user_authorizations","token",200),
        'created_at'    => now(),
    ];

    DB::beginTransaction();
    try{

        if( $basic_settings->sms_notification == true){
            try{
                sendSms($user,'SVER_CODE', [
                    'code' => $code
                ]);
            }catch(Exception $e) {}
        }
        UserAuthorization::where("user_id",$user->id)->delete();
        DB::table("user_authorizations")->insert($data);
        DB::commit();
    }catch(Exception $e) {
        DB::rollBack();
        $error = ['error'=>[__("Something went wrong! Please try again.")]];
        return Helpers::error($error);
    }
    $error = ['errors'=>[__("Sms verification is required")]];
    return Helpers::error($error);
}
function agentSmsVerificationTemplate($user) {
    $basic_settings = BasicSettingsProvider::get();
    $code               = generate_random_code();
    $data = [
        'agent_id'       => $user->id,
        'code'          => $code,
        'token'         => generate_unique_string("agent_authorizations","token",200),
        'created_at'    => now(),
    ];

    DB::beginTransaction();
    try{

        if( $basic_settings->agent_sms_notification == true){
            try{
                 sendSms($user,'SVER_CODE', [
                    'code' => $code
                ]);
            }catch(Exception $e) {}
        }
        AgentAuthorization::where("agent_id",$user->id)->delete();
        DB::table("agent_authorizations")->insert($data);
        DB::commit();
    }catch(Exception $e) {
        DB::rollBack();
        return back()->with(['error' => [__("Something went wrong! Please try again.")]]);
    }
    return redirect()->route('agent.authorize.sms',$data['token'])->with(['warning' => [__("Please verify your phone number. Check your inbox to get verification code")]]);
}
function agentSmsVerificationTemplateApi($user) {
    $basic_settings = BasicSettingsProvider::get();
    $code               = generate_random_code();
    $data = [
        'agent_id'       => $user->id,
        'code'          => $code,
        'token'         => generate_unique_string("agent_authorizations","token",200),
        'created_at'    => now(),
    ];

    DB::beginTransaction();
    try{

        if( $basic_settings->agent_sms_notification == true){
            try{
                 sendSms($user,'SVER_CODE', [
                    'code' => $code
                ]);
            }catch(Exception $e) {}
        }
        AgentAuthorization::where("agent_id",$user->id)->delete();
        DB::table("agent_authorizations")->insert($data);
        DB::commit();
    }catch(Exception $e) {
        DB::rollBack();
        $error = ['error'=>[__("Something went wrong! Please try again.")]];
        return Helpers::error($error);
    }
    $error = ['errors'=>[__("Sms verification is required")]];
    return Helpers::error($error);
}
function merchantSmsVerificationTemplate($user) {
    $basic_settings     = BasicSettingsProvider::get();
    $code               = generate_random_code();
    $data = [
        'merchant_id'   => $user->id,
        'code'          => $code,
        'token'         => generate_unique_string("merchant_authorizations","token",200),
        'created_at'    => now(),
    ];

    DB::beginTransaction();
    try{

        if( $basic_settings->merchant_sms_notification == true){
            try{
                 sendSms($user,'SVER_CODE', [
                    'code' => $code
                ]);
            }catch(Exception $e) {}
        }
        MerchantAuthorization::where("merchant_id",$user->id)->delete();
        DB::table("merchant_authorizations")->insert($data);
        DB::commit();
    }catch(Exception $e) {
        DB::rollBack();
        return back()->with(['error' => [__("Something went wrong! Please try again.")]]);
    }
    return redirect()->route('merchant.authorize.sms',$data['token'])->with(['warning' => [__("Please verify your phone number. Check your inbox to get verification code")]]);
}
function merchantSmsVerificationTemplateApi($user) {
    $basic_settings     = BasicSettingsProvider::get();
    $code               = generate_random_code();
    $data = [
        'merchant_id'   => $user->id,
        'code'          => $code,
        'token'         => generate_unique_string("merchant_authorizations","token",200),
        'created_at'    => now(),
    ];

    DB::beginTransaction();
    try{

        if( $basic_settings->merchant_sms_notification == true){
            try{
                 sendSms($user,'SVER_CODE', [
                    'code' => $code
                ]);
            }catch(Exception $e) {}
        }
        MerchantAuthorization::where("merchant_id",$user->id)->delete();
        DB::table("merchant_authorizations")->insert($data);
        DB::commit();
    }catch(Exception $e) {
        DB::rollBack();
        $error = ['error'=>[__("Something went wrong! Please try again.")]];
        return Helpers::error($error);
    }
    $error = ['errors'=>[__("Sms verification is required")]];
    return Helpers::error($error);
}
function get_mobile_number($mobile_code,$mobile){
    $mobile =  $mobile_code == '880' ? (int)$mobile : $mobile;
    return $mobile??null;
}

function select_country($country_name){
    $countries = get_all_countries();
    $country = Collection::make($countries)->first(function ($item) use ($country_name) {
        return $item->name == $country_name;
    });
    return $country;
}
function branch_required_countries($iso2,$bank_id){
    $branch_required_countries =["TZ","GH","UG","BJ","CM","TD","CI","CD","GA","MW","RW","SN","SL"];
     // Check if the provided iso2 is in the branch_required_countries array
     if (in_array($iso2, $branch_required_countries)) {
        $flutterWaveGateway = PaymentGateway::where('type',"AUTOMATIC")->where('alias','flutterwave-money-out')->first();
        $secretKey = getPaymentCredentials($flutterWaveGateway->credentials,'Secret key');
        $base_url =getPaymentCredentials($flutterWaveGateway->credentials,'Base Url');
        //find out all branches
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL =>  $base_url.'/banks'.'/'.$bank_id."/branches",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_HTTPHEADER => array(
                "Authorization: Bearer ". $secretKey
            ),
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        $result = json_decode($response,true);
        if(isset($result) && $result['status'] == 'success'){
            return [
                'status' => true,
                'branches' => $result['data'],
                'message' => "Bank branches fetched successfully",
            ];
        }else{
           return [
                'status' => false,
                'branches' => [],
                'message' => "Bank branches fetched failed",
            ];
        }

    } else {
        return [
            'status' => false,
            'branches' => [],
            'message' => "No Need to Fetch Bank branches",
        ];
    }

}
function branch_required_permission($iso2){
    $branch_required_countries =["TZ","GH","UG","BJ","CM","TD","CI","CD","GA","MW","RW","SN","SL"];
    if (in_array($iso2, $branch_required_countries)) {
        return true;
    }else{
        return false;
    }
}
function getewayIso2($currency){
    $countries = get_all_countries();
    $country = Collection::make($countries)->first(function ($item) use ($currency) {
        return $item->currency_code === $currency;
    });
    return $country->iso2??"";
}
function get_precision($gateway){
    return $gateway->crypto == 1 ? 8 : 2;
}
function isCrypto($amount,$currency,$type){
    if($type == 1){
        return get_amount($amount,$currency,8);
    }else{
        return  get_amount($amount,$currency,2);
    }
}
function get_super_admin()
{
    $super_admin_const = AdminRoleConst::SUPER_ADMIN;
    $super_admin = Admin::whereHas('roles', function ($query) use ($super_admin_const) {
        $query->whereHas('role', function ($query_role) use ($super_admin_const) {
            $query_role->where('name', $super_admin_const);
        });
    })->first();
    return $super_admin;
}

function refer_access()
{
    $refer = ReferralSetting::first();
    return  $refer->status ?? false;
}

/**
 * update project localization data
 */
function update_project_localization_data()
{
    $update_keys_path = base_path('update_lang/keys.json');
    $update_lang_file_path = base_path('update_lang/file.xlsx');
    $predefined_keys_path = base_path('lang/predefined_keys.json');

    $existing_lang_file_dir = get_files_path('language-file');
    $directory_files = Storage::disk(Storage::getDefaultDriver())->files($existing_lang_file_dir);

    // Sort files by last modified date in descending order
    // usort($directory_files, function ($a, $b) {
    //     return $b->getMTime() <=> $a->getMTime();
    // });

    $existing_lang_file = $directory_files[0] ?? null;

    if (! file_exists($update_keys_path) || ! file_exists($update_lang_file_path) || ! $existing_lang_file) {
        return false;
    }

    $update_keys_array = json_decode(file_get_contents($update_keys_path));
    $update_lang_file_array = (new LanguageImport)->toArray($update_lang_file_path)->columnData()->getArray();
    $existing_lang_file_array = (new LanguageImport)->toArray($existing_lang_file)->columnData()->getArray();

    sleep(2);

    $languages = Language::get();

    // update predefined keys
    $predefined_keys_array = json_decode(file_get_contents($predefined_keys_path));
    $new_unique_keys = array_diff($update_keys_array, $predefined_keys_array);
    // $new_unique_keys        = $update_keys_array;

    $predefined_keys_array = array_merge($predefined_keys_array, $new_unique_keys); // added new keys
    // update predefined keys file
    file_put_contents($predefined_keys_path, json_encode($predefined_keys_array));

    // add new language into existing languages
    foreach ($languages as $lang) {
        $lang_file = base_path('lang/'.strtolower($lang->code).'.json');

        if (file_exists($lang_file)) {
            // update new keys and values
            $lang_contents_array = json_decode(file_get_contents($lang_file), true);

            // looping new language keys
            foreach ($new_unique_keys as $new_key) {
                $update_lang_keys_array = $update_lang_file_array['Key'] ?? $update_lang_file_array['key'];
                $get_value_key_no = array_search($new_key, $update_lang_keys_array);

                $get_update_value = $update_lang_file_array[$lang->code][$get_value_key_no] ??
                                            $update_lang_file_array['en'][$get_value_key_no] ??
                                            $new_key;

                $lang_contents_array[$new_key] = $get_update_value;
            }

            // write new file with updated values
            file_put_contents($lang_file, json_encode($lang_contents_array));
        } else {
            // add new language file
            $update_lang_keys_array = $update_lang_file_array['Key'] ?? $update_lang_file_array['key'];
            $update_lang_array = $update_lang_file_array[strtolower($lang->code)];

            $file_content = array_combine($update_lang_keys_array, $update_lang_array);

            create_file($lang_file);

            // write new file with updated values
            file_put_contents($lang_file, json_encode($file_content));
        }
    }

    sleep(2);

    // new lang file logic
    $file_unique_keys = array_diff($update_lang_file_array['Key'], $existing_lang_file_array['Key']);

    foreach ($file_unique_keys as $key_no => $key) {
        foreach ($update_lang_file_array as $lang_code => $values) {
            if (array_key_exists($lang_code, $existing_lang_file_array)) {
                if ($lang_code == 'Key' || $lang_code == 'key') {
                    $existing_lang_file_array['Key'][] = $key;
                } else {
                    // get values
                    $value = $update_lang_file_array[$lang_code][$key_no] ?? '';

                    $existing_lang_file_array[$lang_code][] = $value;
                }
            }
        }
    }

    // add new language with new translated value
    foreach ($update_lang_file_array as $lang_key => $lang_values) {
        if (! array_key_exists($lang_key, $existing_lang_file_array)) {
            $existing_lang_keys = $existing_lang_file_array['Key'];
            foreach ($existing_lang_keys as $existing_key) {
                $update_key_no = array_search($existing_key, $update_lang_file_array['Key']);
                $update_key_value = $update_lang_file_array[$lang_key][$update_key_no] ?? '';

                $existing_lang_file_array[$lang_key][] = $update_key_value;
            }
        }

    }

    $excel_file_array = [
        array_merge(['Key'], $languages->pluck('code')->toArray()),
    ];
    $excel_keys = $existing_lang_file_array['Key'];

    foreach ($excel_keys as $key => $value) {
        $key_mod = (int) $key + count($excel_file_array);

        foreach ($existing_lang_file_array as $item) {
            $excel_file_array[$key_mod][] = $item[$key];
        }
    }

    sleep(2);

    // update language excel file
    $update_lang_file_name = 'language-'.date('Y-m-d').'-'.Str::uuid().'.xlsx';
    $file_store_path = rtrim(files_path('language-file')->path, '/').'/'.$update_lang_file_name;

    Excel::store(new class(array_values($excel_file_array)) implements FromArray
    {
        protected $data;

        public function __construct(array $data)
        {
            $this->data = $data;
        }

        public function array(): array
        {
            return $this->data;
        }
    }, $file_store_path, Storage::getDefaultDriver());

    sleep(2);

    Storage::disk(Storage::getDefaultDriver())->delete($existing_lang_file);

    // delete update_lang dir
    File::deleteDirectory(base_path('update_lang'));

    return true;
}
function removeLangJson(){
    $languages      = Language::get()->pluck("code")->toArray();
        if(count($languages) > 0) {
            $files          = File::files(base_path('lang'));
            $json_files      = array_filter($files, function ($file) {
                return $file->getExtension() === 'json' && $file->getBasename() != "predefined_keys.json";
            });
            $file_names      = array_map(function ($file) {
                return pathinfo($file->getFilename(), PATHINFO_FILENAME);
            }, $json_files);
            $diff_items = array_diff($file_names, $languages);
            foreach($diff_items as $item){
                $file_link = base_path('lang/' . $item . ".json");
                if(file_exists($file_link)) {
                    File::delete($file_link);
                }
            }
        }

}

//live exchange rate code
function currenciesCode(){
    $currencies = ExchangeRate::active()->get();
    $currencyCodes = $currencies->pluck('currency_code')->unique()->implode(',');
    return $currencyCodes;
}
function gatewayCurrenciesCode(){
    $currencies =   PaymentGatewayCurrency::whereHas('gateway', function ($gateway) {
        $gateway->where('status', 1);
    })->get();
    $currencyCodes = $currencies->pluck('currency_code')->unique()->implode(',');
    return $currencyCodes;
}
function systemCurrenciesCode(){
    $setup_currency_code = currenciesCode();
    $payment_gateway_code = gatewayCurrenciesCode();

   $setup_currency_array = explode(',', $setup_currency_code);
   $payment_gateway_array = explode(',', $payment_gateway_code);

   $merged_array = array_merge($setup_currency_array, $payment_gateway_array);
   $unique_currency_codes = array_unique($merged_array);
   $result = implode(',', $unique_currency_codes);

  return $result??[];

}
function systemCurrenciesCodeArray(){
    $setup_currency_code = currenciesCode();
    $payment_gateway_code = gatewayCurrenciesCode();

    $setup_currency_array = explode(',', $setup_currency_code);
    $payment_gateway_array = explode(',', $payment_gateway_code);

    $merged_array = array_merge($setup_currency_array, $payment_gateway_array);
    $unique_currency_codes = array_unique($merged_array);

    return $unique_currency_codes??[];
}
function updateAbleCurrency(){
    $live_exchange_api = LiveExchangeRateApiSetting::where('slug',GlobalConst::CURRENCY_LAYER)->first();

    $api_currency_list = $live_exchange_api->value?->supported_currencies ?? [];

    $system_currency_list = systemCurrenciesCodeArray()??[];

     // Find out which system currencies are missing in the API list
     $missing_currencies = array_diff($system_currency_list, $api_currency_list);
     // Output the missing currencies for update rate
     $missing_currencies;

     // Find out which system currencies are present in the API list
    $matching_currencies = array_intersect($system_currency_list, $api_currency_list);
    // Output the matching currencies for update rate
    $matching_currencies;

    $data =[
        'missing_currencies' => $missing_currencies??[],
        'matching_currencies' => $matching_currencies??[],
    ];

    return  $data??[];

}
function filterValidCurrencies($currencies) {
    $currency_array = explode(',', $currencies);
    $filtered_array = array_filter($currency_array, function($code) {
        return preg_match('/^[A-Za-z]{3}$/', $code);
    });
    return implode(',', $filtered_array);
}
//live exchange rate code end

function page_access($slug)
{
    $page = SetupPage::where('slug',$slug)->first();
    return  $page->status ?? false;
}
function get_wallet_precision($default_currency = null){
    if($default_currency == null) $default_currency = CurrencyProvider::default();
    if ($default_currency != false) {
        return $default_currency->type == "CRYPTO" ? get_precision_from_admin()['crypto_precision_value'] : get_precision_from_admin()['fiat_precision_value'];
    }
    return 2;
}
function get_precision_from_admin(){
    $data =[
        'fiat_precision_value'      => 2,
        'crypto_precision_value'    => 8

    ];
    return $data;
}
function support_currencies(array $supported_currency,$supported_country) {

    $all_currency = ExchangeRate::get();

    $filtered_currency = $all_currency->filter(function ($currency) use ($supported_currency,$supported_country) {
        return in_array($currency->currency_code, $supported_currency) && in_array($currency->name, $supported_country);
    });
    $filtered_currency->makeHidden(['updated_at','admin_id','editData','sender','both','receiver','senderCurrency','receiverCurrency','created_at']);
    return $filtered_currency->values()??[];


}
function user_wallets($guard, $column, $limit = null) {
    $guard_name = $guard['guard'];
    $user = $guard['user'];
    $walletModel = null;

    // Determine the wallet model based on the guard name
    switch ($guard_name) {
        case 'api':
            $walletModel = UserWallet::query();
            break;
        case 'merchant_api':
            $walletModel = MerchantWallet::query();
            break;
        case 'agent_api':
            $walletModel = AgentWallet::query();
            break;
        default:
            return [];
    }

    // Build the query dynamically
    $walletModel->where($column, $user->id)
        ->active() // Ensures the wallet itself is active
        ->whereHas('currency', function ($q) {
            $q->where('status', GlobalConst::ACTIVE); // Ensures the currency is active
        })
        ->with("currency:id,code,rate,flag,symbol,type,default,country,name");


    // Apply the limit if provided
    if (!is_null($limit)) {
        $walletModel->limit($limit);
    }

    // Get the wallets and hide unnecessary fields
    $user_wallets = $walletModel->get();
    $user_wallets->makeHidden([
        'id', 'user_id', 'currency_id', 'created_at',
        'updated_at', 'merchant_id', 'agent_id'
    ]);

    return $user_wallets ?? [];
}
function get_flutter_wave_api_data($request_data,$moneyOutData,$callback_url,$reference){

    $countries = get_all_countries();
    $currency =  $moneyOutData->gateway_currency;

    $country = Collection::make($countries)->first(function ($item) use ($currency) {
        if($currency == "GBP"){
            return $item->currency_code === $currency && $item->name === "United Kingdom";
        }else{
            return $item->currency_code === $currency;
        }
    });

    if($country->currency_code == "USD"){
        $validate_data = [
            'bank_name'             => 'required',
            'account_number'        => 'required',
            'routing_number'        => 'required|numeric',
            'swift_code'            => 'required|string',
            'beneficiary_name'      => 'required|string',
            'beneficiary_address'   => 'required|string',
            'beneficiary_country'   => 'required|string',
        ];
        $api_send_data =[
            "amount"                    => $moneyOutData->will_get ?? $moneyOutData->charges->will_get,
            "narration"                 => "Withdraw from wallet",
            "currency"                  => $moneyOutData->gateway_currency,
            "reference"                 => $reference,
            "callback_url"              => $callback_url,
            "beneficiary_name"          => $request_data['beneficiary_name'] ?? "",
            "meta"                      =>  [
                                               (object)[
                                                        'account_number'        =>  $request_data['account_number'] ?? null,
                                                        'routing_number'        =>  $request_data['routing_number'] ?? null,
                                                        'swift_code'            =>  $request_data['swift_code'] ?? null,
                                                        'bank_name'             =>  $request_data['bank_name'] ?? null,
                                                        'beneficiary_name'      =>  $request_data['beneficiary_name'] ?? null,
                                                        'beneficiary_address'   =>  $request_data['beneficiary_address'] ?? null,
                                                        'beneficiary_country'   =>  $request_data['beneficiary_country'] ?? null,
                                                    ]

                                            ]

        ];
    }elseif ($country->currency_code == "EUR" || $country->currency_code == "GBP"){
        $validate_data = [
            'bank_name'             => 'required',
            'account_number'        => 'required',
            'routing_number'        => 'required|numeric',
            'swift_code'            => 'required|string',
            'beneficiary_name'      => 'required|string',
            'beneficiary_country'   => 'required|string',
            'city'                  => 'required|string',
            'postal_code'           => 'required|string',
            'street_number'         => 'required|string',
            'street_name'           => 'required|string',
        ];
        $api_send_data =[
            "amount"                    => $moneyOutData->will_get ?? $moneyOutData->charges->will_get,
            "narration"                 => "Withdraw from wallet",
            "currency"                  => $moneyOutData->gateway_currency,
            "reference"                 => $reference,
            "callback_url"              => $callback_url,
            "beneficiary_name"          => $request_data['beneficiary_name'] ?? "",
            "meta"                      =>  [
                                               (object)[
                                                        'account_number'        =>  $request_data['account_number'] ?? null,
                                                        'routing_number'        =>  $request_data['routing_number'] ?? null,
                                                        'swift_code'            =>  $request_data['swift_code'] ?? null,
                                                        'bank_name'             =>  $request_data['bank_name'] ?? null,
                                                        'beneficiary_name'      =>  $request_data['beneficiary_name'] ?? null,
                                                        'beneficiary_country'   =>  $request_data['beneficiary_country'] ?? null,
                                                        'postal_code'           =>  $request_data['postal_code'] ?? null,
                                                        'street_number'         =>  $request_data['street_number'] ?? null,
                                                        'street_name'           =>  $request_data['street_name'] ?? null,
                                                        'city'                  =>  $request_data['city'] ?? null,
                                                    ]

                                            ]

        ];
    }elseif ($country->currency_code == "NGN" ){
        $validate_data = [
            'bank_name'         => 'required',
            'account_number'    => 'required'
        ];

        $api_send_data =[
            "account_bank"      => $request_data['bank_name'] ?? null,
            "account_number"    => $request_data['account_number'] ?? null,
            "amount"            => $moneyOutData->will_get ?? $moneyOutData->charges->will_get,
            "narration"         => "Withdraw from wallet",
            "currency"          => $moneyOutData->gateway_currency,
            "reference"         => $reference,
            "callback_url"      => $callback_url,
            "debit_currency"    => $moneyOutData->gateway_currency
        ];


    }elseif ($country->currency_code == "GHS" || $country->currency_code == "UGX"){
        $validate_data = [
            'bank_name'         => 'required',
            'account_number'    => 'required',
            'beneficiary_name'  => 'required',
            'branch_code'       => 'required',
        ];

        $api_send_data =[
            "account_bank"              => $request_data['bank_name'] ?? null,
            "account_number"            => $request_data['account_number'] ?? null,
            "amount"                    => $moneyOutData->will_get ?? $moneyOutData->charges->will_get,
            "narration"                 => "Withdraw from wallet",
            "currency"                  => $moneyOutData->gateway_currency,
            "reference"                 => $reference,
            "callback_url"              => $callback_url,
            "destination_branch_code"   => $request_data['branch_code'] ?? null,
            "beneficiary_name"          => $request_data['beneficiary_name'] ?? null,
        ];

    }elseif ($country->currency_code == "MWK" || $country->currency_code == "SLL" || $country->currency_code == "XAF" || $country->currency_code == "XOF"){
        $validate_data = [
            'bank_name'         => 'required',
            'account_number'    => 'required',
            'beneficiary_name'  => 'required',
            'branch_code'       => 'required',
        ];

        $api_send_data =[
            "account_bank"              => $request_data['bank_name'] ?? null,
            "account_number"            => $request_data['account_number'] ?? null,
            "amount"                    => $moneyOutData->will_get ?? $moneyOutData->charges->will_get,
            "narration"                 => "Withdraw from wallet",
            "currency"                  => $moneyOutData->gateway_currency,
            "debit_currency"            => $moneyOutData->gateway_currency,
            "beneficiary_name"          => $request_data['beneficiary_name'] ?? null,
            "reference"                 => $reference,
            "callback_url"              => $callback_url,
            "destination_branch_code"   => $request_data['branch_code'] ?? null,
        ];

    }elseif ($country->currency_code == "ZAR"){
        $validate_data = [
            'bank_name'         => 'required|string',
            'account_number'    => 'required',
            'first_name'        => 'required|string',
            'last_name'         => 'required|string',
            'email'             => 'required|email',
            'mobile_number'     => 'required',
            'recipient_address' => 'required|string',
        ];

        $api_send_data =[
            "account_bank"              => $request_data['bank_name'] ?? null,
            "account_number"            => $request_data['account_number'] ?? null,
            "amount"                    => $moneyOutData->will_get ?? $moneyOutData->charges->will_get,
            "narration"                 => "Withdraw from wallet",
            "currency"                  => $moneyOutData->gateway_currency,
            "reference"                 => $reference,
            "callback_url"              => $callback_url,
            "meta"                      =>  (object)[
                                                'first_name'        =>  $request_data['first_name'] ?? null,
                                                'last_name'         =>  $request_data['last_name'] ?? null,
                                                'email'             =>  $request_data['email'] ?? null,
                                                'mobile_number'     =>  $request_data['mobile_number'] ?? null,
                                                'recipient_address' =>  $request_data['recipient_address'] ?? null,

                                            ]

        ];

    }elseif ($country->currency_code == "TZS"){
        $validate_data = [
            'bank_name'         => 'required|string',
            'account_number'    => 'required',
            'beneficiary_name'  => 'required|string',
            'sender'            => 'required|string',
            'sender_country'    => 'required|string',
            'sender_address'     => 'required|string',
        ];

        $api_send_data =[
            "account_number"            => $request_data['account_number'] ?? null,
            "account_bank"              => $request_data['bank_name'] ?? null,
            "amount"                    => $moneyOutData->will_get ?? $moneyOutData->charges->will_get,
            "narration"                 => "Withdraw from wallet",
            "currency"                  => $moneyOutData->gateway_currency,
            "debit_currency"            => $moneyOutData->gateway_currency,
            "beneficiary_name"          => $request_data['beneficiary_name'] ?? null,
            "reference"                 => $reference,
            "callback_url"              => $callback_url,
            "meta"                      =>  [
                                               (object)[
                                                        'Sender'            =>  $request_data['sender'] ?? null,
                                                        'SenderCountry'     =>  $request_data['sender_country'] ?? null,
                                                        'SenderAddress'     =>  $request_data['sender_address'] ?? null
                                                    ]

                                            ]

        ];

    }elseif ($country->currency_code == "KES"){
        $validate_data = [
            'bank_name'         => 'required|string',
            'account_number'    => 'required',
            'beneficiary_name'  => 'required|string',
            'sender'            => 'required|string',
            'sender_country'    => 'required|string',
            'mobile_number'     => 'required',
        ];

        $api_send_data =[
            "account_bank"              => $request_data['bank_name'] ?? null,
            "account_number"            => $request_data['account_number'] ?? null,
            "amount"                    => $moneyOutData->will_get ?? $moneyOutData->charges->will_get,
            "narration"                 => "Withdraw from wallet",
            "currency"                  => $moneyOutData->gateway_currency,
            "beneficiary_name"          => $request_data['beneficiary_name'] ?? null,
            "reference"                 => $reference,
            "callback_url"              => $callback_url,
            "meta"                      =>  (object)[
                                                    'sender'            =>  $request_data['sender'] ?? null,
                                                    'sender_country'    =>  $request_data['sender_country'] ?? null,
                                                    'mobile_number'     =>  $request_data['mobile_number'] ?? null
                                                ]



        ];

    }
    $data = [
        'validate_data' =>  $validate_data  ?? [],
        'api_send_data' =>  $api_send_data  ?? [],
    ];
    return $data;
}
function get_flutter_wave_dynamic_fields($moneyOutData){
    $moneyOutData = (object) $moneyOutData;
    $countries = get_all_countries();
    $currency =  $moneyOutData->gateway_currency;

    $country = Collection::make($countries)->first(function ($item) use ($currency) {
        if($currency == "GBP"){
            return $item->currency_code === $currency && $item->name === "United Kingdom";
        }else{
            return $item->currency_code === $currency;
        }
    });

    $allBanks = getFlutterwaveBanks($country->iso2);

    $allBanks = array_values($allBanks) ?? [];
    $input_fields = [];

    if($country->currency_code == "NGN" ){
       $input_fields = [
            (object)[
                'type'          => 'select',
                'name'          => 'bank_name',
                'label'         => __('select Bank'),
                'required'      => true,
                'place_holder'  => __("select Bank"),
                'options'       => $allBanks,

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'account_number',
                'label'         => __("account Number") ,
                'required'      => true,
                'place_holder'  => __("enter Account Number"),
                'options'       => [],

            ]

        ];

    }elseif($country->currency_code == "USD"){
        $input_fields = [
            (object)[
                'type'          => 'select',
                'name'          => 'bank_name',
                'label'         => __('select Bank'),
                'required'      => true,
                'place_holder'  => __("select Bank"),
                'options'       => $allBanks,

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'account_number',
                'label'         => __("account Number") ,
                'required'      => true,
                'place_holder'  => __("enter Account Number"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'number',
                'name'          => 'routing_number',
                'label'         => __("Routing Number") ,
                'required'      => true,
                'place_holder'  => __("Enter Routing Number"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'swift_code',
                'label'         => __("Swift Code") ,
                'required'      => true,
                'place_holder'  => __("Enter Swift Code"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'beneficiary_name',
                'label'         => __("Beneficiary Name") ,
                'required'      => true,
                'place_holder'  => __("Beneficiary Name"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'select',
                'name'          => 'beneficiary_country',
                'label'         => __("Beneficiary Country") ,
                'required'      => true,
                'place_holder'  => __("Select Beneficiary Country"),
                'options'       => $countries,

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'beneficiary_address',
                'label'         => __("Beneficiary Address") ,
                'place_holder'  => __("Enter Beneficiary Address"),
                'required'      => true,
                'options'       => [],

            ]

        ];

    }elseif($country->currency_code == "EUR" || $country->currency_code == "GBP"){
        $input_fields = [
            (object)[
                'type'          => 'select',
                'name'          => 'bank_name',
                'label'         => __('select Bank'),
                'required'      => true,
                'place_holder'  => __("select Bank"),
                'options'       => $allBanks,

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'account_number',
                'label'         => __("account Number") ,
                'required'      => true,
                'place_holder'  => __("enter Account Number"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'number',
                'name'          => 'routing_number',
                'label'         => __("Routing Number") ,
                'required'      => true,
                'place_holder'  => __("Enter Routing Number"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'swift_code',
                'label'         => __("Swift Code") ,
                'required'      => true,
                'place_holder'  => __("Enter Swift Code"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'beneficiary_name',
                'label'         => __("Beneficiary Name") ,
                'required'      => true,
                'place_holder'  => __("Beneficiary Name"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'select',
                'name'          => 'beneficiary_country',
                'label'         => __("Beneficiary Country") ,
                'required'      => true,
                'place_holder'  => __("Select Beneficiary Country"),
                'options'       => $countries,

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'city',
                'label'         => __("city") ,
                'required'      => true,
                'place_holder'  => __("enter City"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'postal_code',
                'label'         => __("Postal Code") ,
                'required'      => true,
                'place_holder'  => __("Enter Postal Code"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'street_number',
                'label'         => __("Street Number") ,
                'required'      => true,
                'place_holder'  => __("Enter Street Number"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'street_name',
                'label'         => __("Street Name") ,
                'required'      => true,
                'place_holder'  => __("Enter Street Name"),
                'options'       => [],

            ],

        ];

    }elseif ($country->currency_code == "GHS" || $country->currency_code == "UGX" || $country->currency_code == "MWK" || $country->currency_code == "SLL" || $country->currency_code == "XAF" || $country->currency_code == "XOF" ){
        $input_fields = [
            (object)[
                'type'          => 'select',
                'name'          => 'bank_name',
                'label'         => __('select Bank'),
                'required'      => true,
                'place_holder'  => __("select Bank"),
                'options'       => $allBanks,

            ],
            (object)[
                'type'          => 'select',
                'name'          => 'branch_code',
                'label'         => __("Bank Branch") ,
                'required'      => true,
                'place_holder'  => __("Select Bank Branch"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'account_number',
                'label'         => __("account Number") ,
                'required'      => true,
                'place_holder'  => __("enter Account Number"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'beneficiary_name',
                'label'         => __("Beneficiary Name") ,
                'required'      => true,
                'place_holder'  => __("Beneficiary Name"),
                'options'       => [],

            ]


        ];

    }elseif ($country->currency_code == "ZAR"){
        $input_fields = [
            (object)[
                'type'          => 'select',
                'name'          => 'bank_name',
                'label'         => __('select Bank'),
                'required'      => true,
                'place_holder'  => __("select Bank"),
                'options'       => $allBanks,

            ],

            (object)[
                'type'          => 'text',
                'name'          => 'account_number',
                'label'         => __("account Number") ,
                'required'      => true,
                'place_holder'  => __("enter Account Number"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'first_name',
                'label'         => __("first Name") ,
                'required'      => true,
                'place_holder'  => __("enter First Name"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'last_name',
                'label'         => __("last Name") ,
                'required'      => true,
                'place_holder'  => __("enter Last Name"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'email',
                'name'          => 'email',
                'label'         => __("Email") ,
                'required'      => true,
                'place_holder'  => __("enter Email Address"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'number',
                'name'          => 'mobile_number',
                'label'         => __("Mobile Number") ,
                'required'      => true,
                'place_holder'  => __("enter Mobile Number"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'recipient_address',
                'label'         => __("Recipient Address") ,
                'required'      => true,
                'place_holder'  => __("Enter Recipient Address"),
                'options'       => [],

            ],


        ];

    }elseif ($country->currency_code == "TZS"){
        $input_fields = [
            (object)[
                'type'          => 'select',
                'name'          => 'bank_name',
                'label'         => __('select Bank'),
                'required'      => true,
                'place_holder'  => __("select Bank"),
                'options'       => $allBanks,

            ],

            (object)[
                'type'          => 'text',
                'name'          => 'account_number',
                'label'         => __("account Number") ,
                'required'      => true,
                'place_holder'  => __("enter Account Number"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'beneficiary_name',
                'label'         => __("Beneficiary Name") ,
                'required'      => true,
                'place_holder'  => __("Beneficiary Name"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'sender',
                'label'         => __("sender") ,
                'required'      => true,
                'place_holder'  => __("Enter Sender Name"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'select',
                'name'          => 'sender_country',
                'label'         => __("Sender Country") ,
                'required'      => true,
                'place_holder'  => __("Select Sender Country"),
                'options'       => $countries,

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'sender_address',
                'label'         => __("Sender Address") ,
                'required'      => true,
                'place_holder'  => __("Enter Sender Address"),
                'options'       => [],

            ]

        ];
    }elseif ($country->currency_code == "KES"){
        $input_fields = [
            (object)[
                'type'          => 'select',
                'name'          => 'bank_name',
                'label'         => __('select Bank'),
                'required'      => true,
                'place_holder'  => __("select Bank"),
                'options'       => $allBanks,

            ],

            (object)[
                'type'          => 'text',
                'name'          => 'account_number',
                'label'         => __("account Number") ,
                'required'      => true,
                'place_holder'  => __("enter Account Number"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'beneficiary_name',
                'label'         => __("Beneficiary Name") ,
                'required'      => true,
                'place_holder'  => __("Beneficiary Name"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'text',
                'name'          => 'sender',
                'label'         => __("sender") ,
                'required'      => true,
                'place_holder'  => __("Enter Sender Name"),
                'options'       => [],

            ],
            (object)[
                'type'          => 'select',
                'name'          => 'sender_country',
                'label'         => __("Sender Country") ,
                'required'      => true,
                'place_holder'  => __("Select Sender Country"),
                'options'       => $countries,

            ],
            (object)[
                'type'          => 'number',
                'name'          => 'mobile_number',
                'label'         => __("Mobile Number") ,
                'required'      => true,
                'place_holder'  => __("enter Mobile Number"),
                'options'       => [],

            ]

        ];
    }

    return $input_fields ?? [];
}
function pin_verification($user,$pin){
    if($user->pin_status == true && $user->pin_code == $pin){
        $data =[
            'status'    => true,
            'message'   => __("PIN matched successfully."),
        ];
    }else{
        $data =[
            'status'    => false,
            'message'   => __("The entered PIN does not match."),
        ];
    }
    return $data ?? [];

}
function get_system_role_permissions(){
    $permissions = config('system-role-permissions');
    return $permissions;
}
function saveImageAndGetUrl($file, $slug = 'card-kyc-images')
{
    $file_info = upload_file($file, $slug);

    return [
        'url' => $file_info['file_link'],
        'path' => $file_info['dev_path'],
    ];
}


function cardyFieCardMode($api_mode){
     $card_mode = GlobalConst::SANDBOX;
    if(isset($api_mode) ){
        if($api_mode == GlobalConst::SANDBOX){
            $card_mode = GlobalConst::SANDBOX;
        }else if($api_mode == GlobalConst::LIVE){
            $card_mode = activeCardSystem() == 'cardyfie' ? GlobalConst::ENV_PRODUCTION : GlobalConst::LIVE;
        }else{
            $card_mode = GlobalConst::SANDBOX;
        }
    }

    return $card_mode;

}
function get_asset_url()
{
    return Storage::disk(Storage::getDefaultDriver())->url('');
}

if (!function_exists('wallet_balance_apply')) {
    /**
     * Set a wallet to the balance the flow calculated, but as an atomic change (balance = balance + delta)
     * so concurrent requests can never overwrite each other's update with a stale absolute value.
     * A debit that would make the balance negative is refused.
     *
     * @param \Illuminate\Database\Eloquent\Model $wallet wallet loaded by the flow (UserWallet/AgentWallet/MerchantWallet)
     * @param float|string $new_balance balance calculated from the loaded wallet
     * @return void
     * @throws \Exception when a debit is larger than the current balance
     */
    function wallet_balance_apply($wallet, $new_balance)
    {
        $delta = round((float) $new_balance - (float) $wallet->balance, 8);
        if ($delta == 0.0) return;

        $query = $wallet->newQuery()->where($wallet->getKeyName(), $wallet->getKey());
        if ($delta < 0) {
            // never below zero, checked in the same UPDATE statement
            $query->where('balance', '>=', abs($delta));
        }
        $affected = $query->update(['balance' => DB::raw('balance + ('.number_format($delta, 8, '.', '').')')]);
        if (!$affected) {
            throw new \Exception(__("Your Wallet Balance Is Insufficient"));
        }
        $wallet->setAttribute('balance', $new_balance);
        $wallet->syncOriginalAttribute('balance');
    }
}

/**
 * Validate an env key. Only A-Z, 0-9, _ allowed. ASSET_URL is locked.
 */
function env_validate_key($key)
{
    $key = strtoupper(trim((string) $key));

    if (!preg_match('/^[A-Z][A-Z0-9_]{0,99}$/', $key)) {
        throw new InvalidArgumentException('Invalid env key name.');
    }
    if (in_array($key, ['ASSET_URL'], true)) {
        throw new InvalidArgumentException("Env key [{$key}] cannot be modified.");
    }

    return $key;
}

/**
 * Validate an env value. Throws on anything suspicious.
 */
function env_validate_value($key, $value)
{
    if (is_bool($value)) {
        $value = $value ? 'true' : 'false';
    }
    if ($value === null) {
        $value = '';
    }
    if (!is_scalar($value)) {
        throw new InvalidArgumentException("Invalid value for [{$key}].");
    }

    $value = trim((string) $value);

    if (strlen($value) > 1024) {
        throw new InvalidArgumentException("Value for [{$key}] is too long.");
    }
    // Newline, carriage return, NULL byte and other control characters.
    if (preg_match('/[\x00-\x1F\x7F]/', $value)) {
        throw new InvalidArgumentException("Value for [{$key}] contains line breaks or control characters.");
    }
    // Characters that can break out of "..." or interpolate ${VAR}.
    if (preg_match('/["\\\\$`]/', $value)) {
        throw new InvalidArgumentException("Value for [{$key}] contains forbidden characters.");
    }
    // Code / dangerous schemes.
    if (preg_match('/<\?|<\s*script|javascript\s*:|php:\/\/|phar:\/\/|file:\/\//i', $value)) {
        throw new InvalidArgumentException("Value for [{$key}] contains suspicious content.");
    }

    if ($key === 'APP_KEY') {
        if ($value !== '' && !preg_match('/^base64:[A-Za-z0-9+\/]{20,}={0,2}$/', $value)) {
            throw new InvalidArgumentException('Invalid APP_KEY format.');
        }
        return $value;
    }

    // Must not look like KEY=VALUE (URL query string "?a=b" is allowed,
    // base64 padding "abc==" at the end is allowed).
    $check = preg_replace('/[?#].*$/', '', $value);
    if (preg_match('/[A-Za-z_][A-Za-z0-9_.\-]*\s*=(?![=\s]*$)/', $check)) {
        throw new InvalidArgumentException("Value for [{$key}] must not contain KEY=VALUE text.");
    }

    return $value;
}

/**
 * Format a validated value for the .env file.
 */
function env_format_value($key, $value)
{
    return ($key === 'APP_KEY' || $value === '') ? $value : '"' . $value . '"';
}

/**
 * Validate and update keys in the .env file.
 *
 * @param  array $replace_array  ['MAIL_HOST' => 'smtp.example.com', ...]
 * @return bool
 * @throws InvalidArgumentException|RuntimeException
 */
function modifyEnv($replace_array = [])
{
    if (!is_array($replace_array) || empty($replace_array)) {
        return false;
    }

    // 1) Validate all keys and values first.
    $updates = [];
    foreach ($replace_array as $key => $value) {
        $key           = env_validate_key($key);
        $updates[$key] = env_validate_value($key, $value);
    }

    $path = App::environmentFilePath();
    if (!is_file($path) || !is_writable($path)) {
        throw new RuntimeException('.env file is missing or not writable.');
    }

    $handle = @fopen($path, 'c+b');
    if ($handle === false) {
        throw new RuntimeException('Unable to open .env file.');
    }

    try {
        // 2) Lock, so read + write happen as one step (no mixed content
        //    when two requests save at the same time).
        @flock($handle, LOCK_EX);

        $original = env_read_handle($handle);
        if (trim($original) === '') {
            throw new RuntimeException('.env is empty; refusing to modify it.');
        }

        // 3) Replace only matching lines; keep comments, order, other keys
        //    and each line's own line ending (file may mix \r\n and \n).
        $eol   = strpos($original, "\r\n") !== false ? "\r\n" : "\n";
        $parts = preg_split('/(\r\n|\n|\r)/', $original, -1, PREG_SPLIT_DELIM_CAPTURE);
        $lines = [];
        $eols  = [];
        for ($i = 0; $i < count($parts); $i += 2) {
            $lines[] = $parts[$i];
            $eols[]  = $parts[$i + 1] ?? '';
        }
        if (end($lines) === '' && end($eols) === '') {
            array_pop($lines); // empty piece after the final line break
            array_pop($eols);
        }
        $old_count = count($lines);
        $found     = [];
        $max_size  = strlen($original);

        foreach ($lines as $i => $line) {
            if (preg_match('/^\s*(?:export\s+)?([A-Za-z0-9_]+)\s*=/', $line, $m) && isset($updates[$m[1]])) {
                $lines[$i]    = $m[1] . '=' . env_format_value($m[1], $updates[$m[1]]);
                $found[$m[1]] = true;
                $max_size    += strlen($m[1]) + strlen($updates[$m[1]]) + 8;
            }
        }
        foreach ($updates as $key => $value) {
            if (!isset($found[$key])) {
                if ($lines && end($eols) === '') {
                    $eols[count($eols) - 1] = $eol;
                }
                $lines[]   = $key . '=' . env_format_value($key, $value);
                $eols[]    = $eol;
                $max_size += strlen($key) + strlen($value) + 8;
            }
        }

        $new_content = '';
        foreach ($lines as $i => $line) {
            $new_content .= $line . $eols[$i];
        }

        if ($new_content === $original) {
            return true; // nothing changed
        }

        // 4) Verify before writing: size and line count must fit the change.
        if (count($lines) > $old_count + count($updates) || strlen($new_content) > $max_size) {
            throw new RuntimeException('Unexpected .env content. Nothing was written.');
        }

        // 5) Write, read back and verify. Restore original on mismatch.
        env_write_handle($handle, $new_content);

        if (env_read_handle($handle) !== $new_content) {
            env_write_handle($handle, $original);
            throw new RuntimeException('.env verification failed. Original content restored.');
        }
    } finally {
        @flock($handle, LOCK_UN);
        fclose($handle);
    }

    return true;
}

/**
 * Read the whole file from an open handle.
 */
function env_read_handle($handle)
{
    rewind($handle);
    $content = stream_get_contents($handle);
    if ($content === false) {
        throw new RuntimeException('Unable to read .env file.');
    }
    return $content;
}

/**
 * Replace the file content through an open handle; every byte is written.
 */
function env_write_handle($handle, $content)
{
    rewind($handle);
    if (!ftruncate($handle, 0)) {
        throw new RuntimeException('Unable to write .env file.');
    }

    $written = 0;
    $total   = strlen($content);
    while ($written < $total) {
        $bytes = fwrite($handle, substr($content, $written));
        if (!$bytes) {
            throw new RuntimeException('Unable to write .env file (disk full?).');
        }
        $written += $bytes;
    }
    fflush($handle);
}
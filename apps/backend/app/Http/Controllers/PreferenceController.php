<?php

namespace App\Http\Controllers;

use App\Models\Preference;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class PreferenceController extends Controller
{
    public function add(Request $request)
    {
        if ($this->hasInvalidUpload($request)) {
            return response()->json(
                ["message" => "The value failed to upload."],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $type = $request->input("type", "text");
        $key = (string) $request->input("key", "");

        if ($key === "role_permissions" && !$this->isSuperadmin($request)) {
            return response()->json(
                ["message" => "Forbidden: Hanya Superadmin yang dapat mengubah matriks hak akses."],
                Response::HTTP_FORBIDDEN,
            );
        }

        $hasFile = $request->hasFile("value") || $request->hasFile("file");

        $rules = [
            "key" => ["required", "string", "max:255"],
            "type" => ["sometimes", "in:text,image"],
        ];

        if ($type === "image" || $hasFile) {
            $type = "image";
            $fileInputKey = $request->hasFile("file") ? "file" : "value";
            $rules[$fileInputKey] = array_merge(
                ["required", "file"],
                $this->imageRules($key),
            );
        } else {
            $rules["value"] = ["required", "string"];
        }

        $validation = $request->validate($rules);
        $validation["type"] = $type;

        $existing = Preference::where("key", $validation["key"])->first();

        $value = $validation["value"] ?? "";

        if ($type === "image") {
            $file = $request->file("value") ?? $request->file("file");
            try {
                $value = $this->storeImage(
                    $file,
                    $validation["key"],
                );
            } catch (RuntimeException $e) {
                return response()->json(
                    ["message" => "Image could not be processed."],
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                );
            }
        } else {
            $value = $this->processBase64Images($value, $validation["key"]);
        }

        try {
            if ($existing) {
                $existing->update([
                    "value" => $value,
                    "type" => $type,
                ]);
                $preference = $existing->fresh();
            } else {
                $preference = Preference::create([
                    "key" => $validation["key"],
                    "value" => $value,
                    "type" => $type,
                ]);
            }

            $this->syncRelatedPreferences($preference->key, $preference->value);
        } catch (\Throwable $e) {
            if ($type === "image") {
                $this->deleteStoredImage($value);
            }

            throw $e;
        }

        try {
            $logName = $preference->key === "role_permissions" ? "hak akses" : "preferensi";
            $loggedVal = $preference->type === "image"
                ? "[image]"
                : (json_decode((string) $preference->value, true) ?? $preference->value);
            activity($logName)
                ->causedBy($request->user())
                ->performedOn($preference)
                ->event($existing ? "updated" : "created")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "key" => $preference->key,
                    "type" => $preference->type,
                    "attributes" => [
                        "key" => $preference->key,
                        "type" => $preference->type,
                        "value" => $loggedVal,
                    ],
                ])
                ->log(($existing ? "Memperbarui" : "Menambahkan") . " pengaturan preferensi: " . $preference->key);
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json(
            [
                "message" => "Preference " . ($existing ? "updated" : "added") . " successfully.",
                "data" => $preference,
            ],
            Response::HTTP_OK,
        );
    }

    public function update(Request $request)
    {
        $idInput = $request->input("id");
        $preference = null;
        if ($idInput !== null && $idInput !== "") {
            $preference = is_numeric($idInput)
                ? Preference::find((int) $idInput)
                : Preference::where("key", $idInput)->first();
        }

        if (!$preference && $request->has("key")) {
            $preference = Preference::where("key", $request->input("key"))->first();
        }

        if (!$preference) {
            $fallbackKey = (string) ($request->input("key") ?: ($idInput ?: "pref_" . Str::random(6)));
            if (($fallbackKey === "role_permissions" || $request->input("key") === "role_permissions") && !$this->isSuperadmin($request)) {
                return response()->json(
                    ["message" => "Forbidden: Hanya Superadmin yang dapat mengubah matriks hak akses."],
                    Response::HTTP_FORBIDDEN,
                );
            }
            $preference = Preference::create([
                "key" => $fallbackKey,
                "value" => "",
                "type" => "text",
            ]);
        }

        if ($this->hasInvalidUpload($request)) {
            return response()->json(
                ["message" => "The value failed to upload."],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $validation = $request->validate([
            "id" => ["sometimes"],
            "key" => [
                "sometimes",
                "string",
                "max:255",
                Rule::unique("preferences", "key")->ignore($preference->id),
            ],
            "type" => [
                "sometimes",
                "in:text,image",
            ],
        ]);

        $newType = $validation["type"] ?? $preference->type ?? "text";
        $newKey = $validation["key"] ?? $preference->key;
        if (($newKey === "role_permissions" || $preference->key === "role_permissions") && !$this->isSuperadmin($request)) {
            return response()->json(
                ["message" => "Forbidden: Hanya Superadmin yang dapat mengubah matriks hak akses."],
                Response::HTTP_FORBIDDEN,
            );
        }
        $newValue = null;
        $oldValue = null;

        $hasFile = $request->hasFile("value") || $request->hasFile("file");

        if ($hasFile) {
            $newType = "image";
            $fileInputKey = $request->hasFile("file") ? "file" : "value";
            $request->validate([
                $fileInputKey => array_merge(
                    ["file"],
                    $this->imageRules($newKey),
                ),
            ]);

            try {
                $file = $request->file("value") ?? $request->file("file");
                $newValue = $this->storeImage(
                    $file,
                    $newKey,
                );
            } catch (RuntimeException $e) {
                return response()->json(
                    ["message" => "Image could not be processed."],
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                );
            }

            $oldValue =
                $preference->type === "image" ? $preference->value : null;
        } elseif ($request->has("value")) {
            $request->validate([
                "value" => ["string"],
            ]);

            $newValue = $this->processBase64Images($request->input("value"), $newKey);
            $oldValue =
                $preference->type === "image" ? $preference->value : null;
        }

        $oldAttributes = [
            "key" => $preference->key,
            "type" => $preference->type,
            "value" => $preference->type === "image" ? "[image]" : $preference->value,
        ];

        try {
            $preference->update(
                array_filter(
                    [
                        "key" => $validation["key"] ?? null,
                        "type" => $newType,
                        "value" => $newValue,
                    ],
                    fn($value) => $value !== null,
                ),
            );

            $this->syncRelatedPreferences($preference->key, $preference->value);
        } catch (\Throwable $e) {
            if ($hasFile && $newValue !== null) {
                $this->deleteStoredImage($newValue);
            }

            throw $e;
        }

        if ($oldValue !== null && $oldValue !== $newValue) {
            $this->deleteStoredImage($oldValue);
        }

        try {
            $logName = $preference->key === "role_permissions" ? "hak akses" : "preferensi";
            $loggedNewVal = $preference->type === "image"
                ? "[image]"
                : (json_decode((string) $preference->value, true) ?? $preference->value);
            $loggedOldVal = $oldAttributes["value"] === "[image]"
                ? "[image]"
                : (json_decode((string) $oldAttributes["value"], true) ?? $oldAttributes["value"]);
            activity($logName)
                ->causedBy($request->user())
                ->performedOn($preference)
                ->event("updated")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "old" => [
                        "key" => $oldAttributes["key"],
                        "type" => $oldAttributes["type"],
                        "value" => $loggedOldVal,
                    ],
                    "attributes" => [
                        "key" => $preference->key,
                        "type" => $preference->type,
                        "value" => $loggedNewVal,
                    ],
                ])
                ->log("Memperbarui preferensi web: " . $preference->key);
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json([
            "message" => "Preference updated successfully.",
            "data" => $preference->fresh(),
        ]);
    }

    public function upload(Request $request)
    {
        $key = (string) $request->input("key", "upload");

        // 1. Direct base64 upload support (avoids PHP multipart temp file errors on Windows/Herd)
        $base64Input = $request->input("base64") ?? $request->input("file_base64");
        if ($base64Input && is_string($base64Input)) {
            try {
                Storage::disk("public")->makeDirectory("preferences");
                if (preg_match('/^data:image\/([a-zA-Z0-9\+\-\.]+);base64,(.+)$/s', $base64Input, $matches)) {
                    $url = $this->saveBase64ToStorage($matches[1], $matches[2], $key);
                    $path = Str::replaceFirst('/storage/', '', $url);

                    try {
                        activity("preferensi")
                            ->causedBy($request->user())
                            ->event("uploaded")
                            ->withProperties([
                                "ip" => $request->ip(),
                                "device" => $request->userAgent() ?? "Web Browser",
                                "key" => $key,
                                "url" => $url,
                            ])
                            ->log("Mengunggah aset gambar preferensi: " . $key);
                    } catch (\Throwable $e) {
                        // activity logging fallback
                    }

                    return response()->json([
                        "message" => "Image uploaded successfully.",
                        "path" => $path,
                        "url" => $url,
                    ], Response::HTTP_OK);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    "message" => "Failed to upload image: " . $e->getMessage(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        // 2. Standard multipart upload
        $request->validate([
            "file" => ["required", "file", "max:10240"],
            "key" => ["sometimes", "string"],
        ]);

        $file = $request->file("file");

        try {
            Storage::disk("public")->makeDirectory("preferences");
            $path = $this->storeImage($file, $key);
            $url = "/storage/{$path}";

            try {
                activity("preferensi")
                    ->causedBy($request->user())
                    ->event("uploaded")
                    ->withProperties([
                        "ip" => $request->ip(),
                        "device" => $request->userAgent() ?? "Web Browser",
                        "key" => $key,
                        "url" => $url,
                    ])
                    ->log("Mengunggah aset gambar preferensi: " . $key);
            } catch (\Throwable $e) {
                // activity logging fallback
            }

            return response()->json([
                "message" => "Image uploaded successfully.",
                "path" => $path,
                "url" => $url,
            ], Response::HTTP_OK);
        } catch (\Throwable $e) {
            return response()->json([
                "message" => "Failed to upload image: " . $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function delete(Request $request)
    {
        $validation = $request->validate([
            "id" => ["required"],
        ]);

        $preference = is_numeric($validation["id"])
            ? Preference::find((int) $validation["id"])
            : Preference::where("key", $validation["id"])->first();

        if (!$preference) {
            return response()->json(
                ["message" => "Preference does not exist."],
                Response::HTTP_NOT_FOUND,
            );
        }

        if ($preference->key === "role_permissions" && !$this->isSuperadmin($request)) {
            return response()->json(
                ["message" => "Forbidden: Hanya Superadmin yang dapat menghapus matriks hak akses."],
                Response::HTTP_FORBIDDEN,
            );
        }

        $oldValue = $preference->type === "image" ? $preference->value : null;
        $key = $preference->key;

        $preference->delete();

        if ($oldValue !== null) {
            $this->deleteStoredImage($oldValue);
        }

        try {
            activity("preferensi")
                ->causedBy($request->user())
                ->event("deleted")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "key" => $key,
                ])
                ->log("Menghapus pengaturan preferensi: " . $key);
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json(
            ["message" => "Preference deleted successfully."],
            Response::HTTP_OK,
        );
    }

    public function show(Request $request, ?string $id = null)
    {
        $isSuperadmin = $this->isSuperadmin($request);

        if ($id != null) {
            $preference = is_numeric($id)
                ? Preference::find((int) $id)
                : Preference::where("key", $id)->first();

            if (!$preference) {
                return response()->json(
                    ["message" => "Preference does not exist."],
                    Response::HTTP_NOT_FOUND,
                );
            }

            if ($preference->key === "role_permissions" && !$isSuperadmin) {
                return response()->json(
                    ["message" => "Forbidden: Hanya Superadmin yang dapat mengakses matriks hak akses."],
                    Response::HTTP_FORBIDDEN,
                );
            }

            return response()->json(
                ["data" => $preference],
                Response::HTTP_OK,
            );
        }

        $preferences = Preference::all();
        if (!$isSuperadmin) {
            $preferences = $preferences->reject(fn ($p) => $p->key === "role_permissions")->values();
        }

        return response()->json(
            ["data" => $preferences],
            Response::HTTP_OK,
        );
    }

    private function isSuperadmin(Request $request): bool
    {
        $user = $request->user("sanctum") ?? $request->user();
        if (!$user) {
            return false;
        }
        return $user->roles()->where("name", "superadmin")->exists();
    }

    /**
     * Automatically extracts and saves any base64 images into storage,
     * returning the updated value with public /storage/ URL paths.
     */
    private function processBase64Images(mixed $value, string $keyPrefix): mixed
    {
        if (is_string($value)) {
            if (preg_match('/^data:image\/([a-zA-Z0-9\+\-\.]+);base64,(.+)$/s', $value, $matches)) {
                return $this->saveBase64ToStorage($matches[1], $matches[2], $keyPrefix);
            }

            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $modified = false;
                $decoded = $this->walkAndReplaceBase64($decoded, $keyPrefix, $modified);
                if ($modified) {
                    return json_encode($decoded);
                }
            }
        } elseif (is_array($value)) {
            $modified = false;
            return $this->walkAndReplaceBase64($value, $keyPrefix, $modified);
        }

        return $value;
    }

    private function walkAndReplaceBase64(array $arr, string $keyPrefix, bool &$modified): array
    {
        foreach ($arr as $k => $v) {
            if (is_string($v) && preg_match('/^data:image\/([a-zA-Z0-9\+\-\.]+);base64,(.+)$/s', $v, $matches)) {
                $fieldKey = is_string($k) ? "{$keyPrefix}_{$k}" : $keyPrefix;
                $arr[$k] = $this->saveBase64ToStorage($matches[1], $matches[2], $fieldKey);
                $modified = true;
            } elseif (is_array($v)) {
                $arr[$k] = $this->walkAndReplaceBase64($v, "{$keyPrefix}_{$k}", $modified);
            }
        }
        return $arr;
    }

    private function saveBase64ToStorage(string $mimeSubtype, string $base64Data, string $key): string
    {
        $binary = base64_decode(preg_replace('/\s+/', '', $base64Data), true);
        if ($binary === false) {
            return "data:image/{$mimeSubtype};base64,{$base64Data}";
        }

        $extension = match (strtolower($mimeSubtype)) {
            'x-icon', 'vnd.microsoft.icon', 'ico' => 'ico',
            'png' => 'png',
            'jpeg', 'jpg' => 'jpg',
            'webp' => 'webp',
            'svg', 'svg+xml' => 'svg',
            default => 'png',
        };

        $name = (Str::slug($key) ?: 'image') . '-' . Str::lower(Str::random(12));

        if ($this->shouldConvertToWebp($key, $extension, $mimeSubtype) && $extension !== 'ico' && $extension !== 'svg') {
            $webp = $this->convertBytesToWebp($binary);
            if ($webp !== null) {
                $path = "preferences/{$name}.webp";
                Storage::disk('public')->put($path, $webp);
                return "/storage/{$path}";
            }
        }

        $path = "preferences/{$name}.{$extension}";

        Storage::disk('public')->put($path, $binary);

        return "/storage/{$path}";
    }

    /**
     * Synchronizes grouped preference sections with individual flat keys
     * so queries by both formats stay consistent.
     */
    private function syncRelatedPreferences(string $key, mixed $value): void
    {
        try {
            if ($key === 'warna') {
                $data = is_array($value) ? $value : json_decode((string) $value, true);
                if (is_array($data)) {
                    if (isset($data['primary'])) {
                        Preference::updateOrCreate(['key' => 'warna_primary'], ['value' => $data['primary'], 'type' => 'text']);
                    }
                    if (isset($data['secondary'])) {
                        Preference::updateOrCreate(['key' => 'warna_secondary'], ['value' => $data['secondary'], 'type' => 'text']);
                    }
                    if (isset($data['textColor'])) {
                        Preference::updateOrCreate(['key' => 'warna_textColor'], ['value' => $data['textColor'], 'type' => 'text']);
                    }
                    if (isset($data['bgColor'])) {
                        Preference::updateOrCreate(['key' => 'warna_bgColor'], ['value' => $data['bgColor'], 'type' => 'text']);
                    }
                }
            } elseif ($key === 'identitas') {
                $data = is_array($value) ? $value : json_decode((string) $value, true);
                if (is_array($data)) {
                    if (isset($data['appName'])) {
                        Preference::updateOrCreate(['key' => 'identitas_appName'], ['value' => $data['appName'], 'type' => 'text']);
                    }
                    if (array_key_exists('institutionName', $data)) {
                        Preference::updateOrCreate(['key' => 'identitas_institutionName'], ['value' => $data['institutionName'] ?? '', 'type' => 'text']);
                    }
                    if (isset($data['logoUrl'])) {
                        Preference::updateOrCreate(['key' => 'identitas_logoUrl'], ['value' => $data['logoUrl'], 'type' => 'text']);
                    }
                    if (isset($data['faviconUrl'])) {
                        Preference::updateOrCreate(['key' => 'identitas_faviconUrl'], ['value' => $data['faviconUrl'], 'type' => 'text']);
                    }
                }
            } elseif ($key === 'banner') {
                $data = is_array($value) ? $value : json_decode((string) $value, true);
                if (is_array($data)) {
                    if (isset($data['title'])) {
                        Preference::updateOrCreate(['key' => 'banner_title'], ['value' => $data['title'], 'type' => 'text']);
                    }
                    if (isset($data['description'])) {
                        Preference::updateOrCreate(['key' => 'banner_description'], ['value' => $data['description'], 'type' => 'text']);
                    }
                    if (isset($data['ctaText'])) {
                        Preference::updateOrCreate(['key' => 'banner_ctaText'], ['value' => $data['ctaText'], 'type' => 'text']);
                    }
                    if (isset($data['ctaLink'])) {
                        Preference::updateOrCreate(['key' => 'banner_ctaLink'], ['value' => $data['ctaLink'], 'type' => 'text']);
                    }
                    if (isset($data['imageUrl'])) {
                        Preference::updateOrCreate(['key' => 'banner_imageUrl'], ['value' => $data['imageUrl'], 'type' => 'text']);
                    }
                    if (isset($data['isEnabled'])) {
                        Preference::updateOrCreate(['key' => 'banner_isEnabled'], ['value' => $data['isEnabled'] ? '1' : '0', 'type' => 'text']);
                    }
                }
            } elseif ($key === 'footer') {
                $data = is_array($value) ? $value : json_decode((string) $value, true);
                if (is_array($data)) {
                    foreach (['title', 'description', 'address', 'phone', 'email', 'copyright', 'instagram', 'youtube'] as $f) {
                        if (array_key_exists($f, $data)) {
                            Preference::updateOrCreate(['key' => "footer_{$f}"], ['value' => $data[$f] ?? '', 'type' => 'text']);
                        }
                    }
                }
            } elseif ($key === 'metadata') {
                $data = is_array($value) ? $value : json_decode((string) $value, true);
                if (is_array($data)) {
                    if (isset($data['title'])) {
                        Preference::updateOrCreate(['key' => 'metadata_metaTitle'], ['value' => $data['title'], 'type' => 'text']);
                    }
                    if (isset($data['description'])) {
                        Preference::updateOrCreate(['key' => 'metadata_metaDescription'], ['value' => $data['description'], 'type' => 'text']);
                    }
                    if (isset($data['keywords'])) {
                        Preference::updateOrCreate(['key' => 'metadata_keywords'], ['value' => $data['keywords'], 'type' => 'text']);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Keep going even if sync fails
        }
    }

    /**
     * @return array<int, string>
     */
    private function imageRules(string $key): array
    {
        $key = strtolower($key);

        if (str_contains($key, "favicon")) {
            return ["mimes:ico,png,svg", "max:1024"];
        }

        if (str_contains($key, "logo")) {
            return ["mimes:png,jpg,jpeg,svg,webp", "max:5120"];
        }

        if (
            str_contains($key, "home") ||
            str_contains($key, "banner") ||
            str_contains($key, "photo") ||
            str_contains($key, "foto")
        ) {
            return ["mimes:jpg,jpeg,png,webp", "max:10240"];
        }

        return ["mimes:png,jpg,jpeg,webp,svg,ico", "max:10240"];
    }

    private function shouldConvertToWebp(string $key, ?string $extension = null, ?string $mime = null): bool
    {
        $k = strtolower($key);
        if (str_contains($k, "favicon") || str_contains($k, "svg")) {
            return false;
        }
        if ($extension !== null && in_array(strtolower($extension), ['svg', 'ico'], true)) {
            return false;
        }
        if ($mime !== null && (str_contains(strtolower($mime), 'svg') || str_contains(strtolower($mime), 'icon'))) {
            return false;
        }
        return true;
    }

    /**
     * Converts image bytes (JPEG, PNG, GIF, BMP, etc.) directly to WebP using native PHP GD.
     * Preserves palette colors and alpha transparency.
     */
    private function convertBytesToWebp(string $bytes): ?string
    {
        if (!function_exists('imagewebp') || !function_exists('imagecreatefromstring') || empty($bytes)) {
            return null;
        }

        try {
            $img = @imagecreatefromstring($bytes);
            if (!$img) {
                return null;
            }

            imagepalettetotruecolor($img);
            imagealphablending($img, true);
            imagesavealpha($img, true);

            ob_start();
            $success = @imagewebp($img, null, 80);
            $webpBytes = ob_get_clean();
            imagedestroy($img);

            if ($success && $webpBytes && strlen($webpBytes) > 0) {
                return $webpBytes;
            }
        } catch (\Throwable $e) {
            // GD conversion error handled gracefully
        }

        return null;
    }

    private function storeImage(UploadedFile $file, string $key): string
    {
        $disk = Storage::disk("public");
        $name =
            (Str::slug($key) ?: "image") .
            "-" .
            Str::lower(Str::random(12));

        $extension = $file->getClientOriginalExtension() ?: ($file->extension() ?: "bin");
        $mime = $file->getMimeType() ?: '';

        if (!$this->shouldConvertToWebp($key, $extension, $mime)) {
            $path = "preferences/{$name}.{$extension}";

            $disk->put($path, $file->getContent());

            return $path;
        }

        // 1. Native PHP GD WebP conversion (fast, reliable, cross-platform)
        $webpData = $this->convertBytesToWebp($file->getContent());
        if ($webpData !== null) {
            $path = "preferences/{$name}.webp";
            $disk->put($path, $webpData);
            return $path;
        }

        // 2. Try WebP conversion via ImageMagick CLI if available
        $temporary = tempnam(sys_get_temp_dir(), "preference_");
        $output = $temporary . ".webp";

        try {
            $result = Process::timeout(10)->run([
                "magick",
                $file->getRealPath(),
                "-auto-orient",
                "-strip",
                "-background",
                "none",
                "-quality",
                "80",
                $output,
            ]);

            if ($result->successful() && file_exists($output) && filesize($output) > 0) {
                $path = "preferences/{$name}.webp";
                $disk->put($path, file_get_contents($output));
                return $path;
            }
        } catch (\Throwable $e) {
            // Fallback if ImageMagick is not installed
        } finally {
            @unlink($temporary);
            @unlink($output);
        }

        // 3. Graceful fallback to original file format
        $extension = $file->getClientOriginalExtension() ?: ($file->extension() ?: "png");
        $path = "preferences/{$name}.{$extension}";
        $disk->put($path, $file->getContent());

        return $path;
    }

    private function deleteStoredImage(?string $value): void
    {
        if (!$value) {
            return;
        }

        if (Str::startsWith($value, ["http://", "https://"])) {
            return;
        }

        $cleanPath = Str::startsWith($value, "/storage/") ? Str::replaceFirst("/storage/", "", $value) : $value;
        Storage::disk("public")->delete($cleanPath);
    }

    private function hasInvalidUpload(Request $request): bool
    {
        $file = $request->file("value") ?? $request->file("file");

        return $file instanceof UploadedFile && !$file->isValid();
    }
}

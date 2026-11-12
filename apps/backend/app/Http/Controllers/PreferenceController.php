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

        $rules = [
            "key" => ["required", "string", "max:255"],
            "type" => ["sometimes", "in:text,image"],
        ];

        if ($type === "image" || $request->hasFile("value")) {
            $type = "image";
            $rules["value"] = array_merge(
                ["required", "file"],
                $this->imageRules($key),
            );
        } else {
            $rules["value"] = ["required", "string"];
        }

        $validation = $request->validate($rules);
        $validation["type"] = $type;

        $existing = Preference::where("key", $validation["key"])->first();

        if ($existing) {
            return response()->json(
                ["message" => "Preference already exist."],
                Response::HTTP_CONFLICT,
            );
        }

        $value = $validation["value"];

        if ($type === "image") {
            try {
                $value = $this->storeImage(
                    $request->file("value"),
                    $validation["key"],
                );
            } catch (RuntimeException $e) {
                return response()->json(
                    ["message" => "Image could not be processed."],
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                );
            }
        }

        try {
            $preference = Preference::create([
                "key" => $validation["key"],
                "value" => $value,
                "type" => $type,
            ]);
        } catch (\Throwable $e) {
            if ($type === "image") {
                $this->deleteStoredImage($value);
            }

            throw $e;
        }

        try {
            activity("preferensi")
                ->causedBy($request->user())
                ->performedOn($preference)
                ->event("created")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "key" => $preference->key,
                    "type" => $preference->type,
                ])
                ->log("Menambahkan pengaturan preferensi: " . $preference->key);
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json(
            [
                "message" => "Preference added successfully.",
                "data" => $preference,
            ],
            Response::HTTP_OK,
        );
    }

    public function update(Request $request)
    {
        $idInput = $request->input("id");
        $preference = is_numeric($idInput)
            ? Preference::find((int) $idInput)
            : Preference::where("key", $idInput)->first();

        if (!$preference && $request->has("key")) {
            $preference = Preference::where("key", $request->input("key"))->first();
        }

        if (!$preference) {
            return response()->json(
                ["message" => "Preference does not exist."],
                Response::HTTP_NOT_FOUND,
            );
        }

        if ($this->hasInvalidUpload($request)) {
            return response()->json(
                ["message" => "The value failed to upload."],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $validation = $request->validate([
            "id" => ["required"],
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
        $newValue = null;
        $oldValue = null;

        if ($request->hasFile("value")) {
            $newType = "image";
            $request->validate([
                "value" => array_merge(
                    ["file"],
                    $this->imageRules($newKey),
                ),
            ]);

            try {
                $newValue = $this->storeImage(
                    $request->file("value"),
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

            $newValue = $request->input("value");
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
        } catch (\Throwable $e) {
            if ($request->hasFile("value") && $newValue !== null) {
                $this->deleteStoredImage($newValue);
            }

            throw $e;
        }

        if ($oldValue !== null && $oldValue !== $newValue) {
            $this->deleteStoredImage($oldValue);
        }

        try {
            activity("preferensi")
                ->causedBy($request->user())
                ->performedOn($preference)
                ->event("updated")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "old" => $oldAttributes,
                    "attributes" => [
                        "key" => $preference->key,
                        "type" => $preference->type,
                        "value" => $preference->type === "image" ? "[image]" : $preference->value,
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

            return response()->json(
                ["data" => $preference],
                Response::HTTP_OK,
            );
        }

        return response()->json(
            ["data" => Preference::all()],
            Response::HTTP_OK,
        );
    }

    /**
     * @return array<int, string>
     */
    private function imageRules(string $key): array
    {
        $key = strtolower($key);

        if (str_contains($key, "favicon")) {
            return ["mimes:ico,png", "max:512"];
        }

        if (str_contains($key, "logo")) {
            return ["mimes:png,jpg,jpeg", "max:2048"];
        }

        if (
            str_contains($key, "home") ||
            str_contains($key, "photo") ||
            str_contains($key, "foto")
        ) {
            return ["mimes:jpg,jpeg,png", "max:5120"];
        }

        return ["mimes:png,jpg,jpeg,webp", "max:5120"];
    }

    private function shouldConvertToWebp(string $key): bool
    {
        return !str_contains(strtolower($key), "favicon");
    }

    private function storeImage(UploadedFile $file, string $key): string
    {
        $disk = Storage::disk("public");
        $name =
            (Str::slug($key) ?: "image") .
            "-" .
            Str::lower(Str::random(12));

        if (!$this->shouldConvertToWebp($key)) {
            $extension = $file->extension() ?: "bin";
            $path = "preferences/{$name}.{$extension}";

            $disk->put($path, $file->getContent());

            return $path;
        }

        // Try WebP conversion via ImageMagick if available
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

        // Graceful fallback to original file format
        $extension = $file->extension() ?: "bin";
        $path = "preferences/{$name}.{$extension}";
        $disk->put($path, $file->getContent());

        return $path;
    }

    private function deleteStoredImage(?string $value): void
    {
        if (!$value) {
            return;
        }

        if (Str::startsWith($value, ["http://", "https://", "/"])) {
            return;
        }

        Storage::disk("public")->delete($value);
    }

    private function hasInvalidUpload(Request $request): bool
    {
        $file = $request->file("value");

        return $file instanceof UploadedFile && !$file->isValid();
    }
}

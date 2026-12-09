<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\MediaFolder;
use App\Services\WorkspaceService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class MediaUploadController extends Controller
{
    public function store(Request $request, WorkspaceService $workspaceService)
    {
        Gate::authorize('media.create');

        $companyId = $workspaceService->companyId();

        if (! $companyId) {
            return response()->json([
                'message' => __('Please select a workspace before uploading media.'),
            ], 422);
        }

        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:100'],

            'files.*' => [
                'required',
                'file',
                'max:204800',
                'mimes:jpg,jpeg,png,webp,gif,bmp,mp4,mov,avi,mpeg,mpg,wmv,m4v,pdf',
            ],

            'media_folder_id' => [
                'nullable',
                'integer',
            ],
        ]);

        $folderId = $validated['media_folder_id'] ?? null;

        if ($folderId) {
            $folder = MediaFolder::query()
                ->forCompany($companyId)
                ->where('is_active', true)
                ->find($folderId);

            if (! $folder) {
                return response()->json([
                    'message' => __('Selected media folder is invalid.'),
                ], 422);
            }
        }

        $files = [];
        $totalSize = 0;

        foreach ($validated['files'] as $file) {
            $extension = strtolower($file->getClientOriginalExtension());
            $mimeType = $file->getMimeType();
            $type = $this->detectType($mimeType, $extension);

            if (! in_array($type, ['image', 'video', 'pdf'], true)) {
                continue;
            }

            $size = $file->getSize();
            $totalSize += $size;
            $files[] = compact('file', 'extension', 'mimeType', 'type', 'size');
        }

        $writtenPaths = [];

        try {
            $uploaded = DB::transaction(function () use ($companyId, $folderId, $files, $totalSize, &$writtenPaths) {
                // Serialize usage checks with uploads and quota changes for this company.
                $company = Company::query()->lockForUpdate()->findOrFail($companyId);
                $usedBytes = (int) $company->mediaAssets()->sum('size');

                if ($totalSize > max(0, $company->storage_limit_bytes - $usedBytes)) {
                    $message = __('Kuota penyimpanan perusahaan tidak cukup untuk seluruh unggahan. Kosongkan penyimpanan atau hubungi super-admin.');

                    throw new HttpResponseException(response()->json([
                        'message' => $message,
                        'errors' => ['files' => [$message]],
                    ], 422));
                }

                $uploaded = [];
                $directory = 'companies/'.$company->id.'/media/'.now()->format('Y/m');

                foreach ($files as ['file' => $file, 'extension' => $extension, 'mimeType' => $mimeType, 'type' => $type, 'size' => $size]) {
                    $fileName = now()->format('YmdHis').'_'.Str::random(12).'.'.$extension;
                    $writtenPaths[] = $directory.'/'.$fileName;

                    $path = $file->storeAs($directory, $fileName, 'local');
                    abort_unless(is_string($path) && $path !== '', 500, 'Media storage failed.');

                    $originalName = $file->getClientOriginalName();
                    $media = $company->mediaAssets()->create([
                        'media_folder_id' => $folderId,
                        'uploaded_by' => Auth::id(),
                        'title' => pathinfo($originalName, PATHINFO_FILENAME),
                        'original_name' => $originalName,
                        'file_name' => $fileName,
                        'disk' => 'local',
                        'path' => $path,
                        'mime_type' => $mimeType,
                        'extension' => $extension,
                        'type' => $type,
                        'size' => $size,
                        'metadata' => ['uploaded_from' => 'direct_xhr_upload'],
                        'is_active' => true,
                    ]);

                    $uploaded[] = [
                        'id' => $media->id,
                        'title' => $media->title,
                        'type' => $media->type,
                    ];
                }

                return $uploaded;
            });
        } catch (Throwable $exception) {
            if ($writtenPaths !== []) {
                try {
                    Storage::disk('local')->delete($writtenPaths);
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $exception;
        }

        return response()->json([
            'message' => __('Media uploaded successfully.'),
            'uploaded' => $uploaded,
        ]);
    }

    private function detectType(
        ?string $mimeType,
        ?string $extension
    ): string {
        if (
            $mimeType
            && str_starts_with($mimeType, 'image/')
        ) {
            return 'image';
        }

        if (
            $mimeType
            && str_starts_with($mimeType, 'video/')
        ) {
            return 'video';
        }

        if ($extension === 'pdf') {
            return 'pdf';
        }

        return 'other';
    }
}

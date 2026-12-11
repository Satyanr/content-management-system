<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\MediaFolder;
use App\Services\WorkspaceService;
use App\Services\MediaFormats;
use App\Services\MediaIntegrity;
use Illuminate\Validation\ValidationException;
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
    public function store(Request $request, WorkspaceService $workspaceService, MediaIntegrity $integrity)
    {
        Gate::authorize('media.create');

        $companyId = $workspaceService->companyId();

        if (! $companyId) {
            return response()->json([
                'message' => __('Please select a workspace before uploading media.'),
            ], 422);
        }

        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:'.config('cms.media_max_files')],

            'files.*' => [
                'required',
                'file',
                'max:'.config('cms.media_max_file_kib'),
                'mimes:jpg,jpeg,png,webp,gif,bmp,mp4,mov,avi,mpeg,mpg,wmv,m4v,pdf',
                'extensions:jpg,jpeg,png,webp,gif,bmp,mp4,mov,avi,mpeg,mpg,wmv,m4v,pdf',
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

        foreach ($validated['files'] as $index => $file) {
            $extension = strtolower($file->getClientOriginalExtension());
            $mimeType = $file->getMimeType();
            $type = MediaFormats::type($extension, $mimeType);
            if ($type === null) {
                throw ValidationException::withMessages(['files.'.$index => __('The file extension does not match the detected media format.')]);
            }

            $size = $file->getSize();
            $totalSize += $size;
            $files[] = compact('file', 'extension', 'mimeType', 'type', 'size');
        }

        if ($totalSize > (int) config('cms.media_max_batch_kib') * 1024) {
            throw ValidationException::withMessages(['files' => __('The total upload size is too large.')]);
        }

        $writtenPaths = [];

        try {
            $uploaded = DB::transaction(function () use ($companyId, $folderId, $files, $totalSize, $integrity, &$writtenPaths) {
                // Serialize usage checks with uploads and quota changes for this company.
                $company = Company::query()->lockForUpdate()->findOrFail($companyId);
                abort_unless($company->is_active, 403);
                if ($folderId) {
                    MediaFolder::query()->forCompany($companyId)->where('is_active', true)->lockForUpdate()->findOrFail($folderId);
                }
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
                    $verified = $integrity->open($media);
                    abort_unless($verified !== null, 500, 'Media integrity check failed.');
                    fclose($verified['handle']);
                    abort_unless($integrity->record($media, $verified), 500, 'Media integrity check failed.');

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
}

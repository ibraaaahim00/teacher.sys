<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TeacherUploadController extends Controller
{
    /**
     * POST /teacher/uploads/presign
     * body: { filename: "lecture.mp4", content_type: "video/mp4" }
     *
     * لو S3 مفعّل → يرجع presigned URL حقيقي.
     * لو local storage → يرجع upload endpoint بديل مع مسار مؤقت.
     */
    public function presign(Request $request): JsonResponse
    {
        $data = $request->validate([
            'filename'     => ['required', 'string', 'max:255'],
            'content_type' => ['required', 'string'],
        ]);

        $disk = config('filesystems.default');

        if ($disk === 's3') {
            return $this->s3Presign($data['filename'], $data['content_type']);
        }

        // Fallback: Local — نعمل path مؤقت وبيرجع الـ upload URL للـ endpoint العادي
        $ext      = pathinfo($data['filename'], PATHINFO_EXTENSION);
        $safeName = Teacheruploadcontroller . phpStr::uuid() . ($ext ? '.' . $ext : '');
        $filePath = 'videos/' . $safeName;

        return response()->json([
            'upload_url' => url('/api/teacher/uploads/local?path=' . urlencode($filePath)),
            'file_url'   => $filePath,   // الفرونت هيبعته في lesson create
        ]);
    }

    // -----------------------------------------------

    private function s3Presign(string $filename, string $contentType): JsonResponse
    {
        $ext      = pathinfo($filename, PATHINFO_EXTENSION);
        $key      = 'videos/' . Str::uuid() . ($ext ? '.' . $ext : '');

        /** @var \Illuminate\Filesystem\FilesystemAdapter $s3 */
        $s3Client = Storage::disk('s3')->getClient();

        $cmd = $s3Client->getCommand('PutObject', [
            'Bucket'      => config('filesystems.disks.s3.bucket'),
            'Key'         => $key,
            'ContentType' => $contentType,
        ]);

        $presignedRequest = $s3Client->createPresignedRequest($cmd, '+60 minutes');

        return response()->json([
            'upload_url' => (string) $presignedRequest->getUri(),
            'file_url'   => 'https://' . config('filesystems.disks.s3.bucket')
                . '.s3.' . config('filesystems.disks.s3.region')
                . '.amazonaws.com/' . $key,
        ]);
    }
}

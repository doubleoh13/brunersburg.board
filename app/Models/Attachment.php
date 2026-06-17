<?php

namespace App\Models;

use Database\Factories\AttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

#[Fillable(['post_id', 'disk', 'path', 'original_name', 'mime_type', 'size'])]
class Attachment extends Model
{
    /** @use HasFactory<AttachmentFactory> */
    use HasFactory;

    /**
     * The disk uploaded attachments live on.
     */
    public const DISK = 'local';

    /**
     * The file extensions members may upload.
     *
     * @var list<string>
     */
    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];

    /**
     * The maximum upload size, in kilobytes.
     */
    public const MAX_UPLOAD_KB = 10240;

    /**
     * The maximum number of files attachable to a single post.
     */
    public const MAX_FILES = 10;

    /**
     * Validation rules for an attachment upload field.
     *
     * @return array<string, list<string>>
     */
    public static function uploadRules(): array
    {
        return [
            'attachments' => ['nullable', 'array', 'max:'.self::MAX_FILES],
            'attachments.*' => ['file', 'mimes:'.implode(',', self::ALLOWED_EXTENSIONS), 'max:'.self::MAX_UPLOAD_KB],
        ];
    }

    /**
     * The value for an `<input type="file" accept="…">` attribute.
     */
    public static function acceptAttribute(): string
    {
        return '.'.implode(',.', self::ALLOWED_EXTENSIONS);
    }

    /**
     * A human-friendly description of what may be uploaded.
     */
    public static function uploadHint(): string
    {
        return 'Images (JPG, PNG, GIF, WebP) or PDF, up to '.(self::MAX_UPLOAD_KB / 1024).' MB each.';
    }

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    /**
     * Remove the underlying file whenever the record is deleted.
     */
    protected static function booted(): void
    {
        static::deleting(function (Attachment $attachment): void {
            Storage::disk($attachment->disk)->delete($attachment->path);
        });
    }

    /**
     * The post this attachment belongs to.
     *
     * @return BelongsTo<Post, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * Store uploaded files against a post.
     *
     * @param  iterable<UploadedFile>  $files
     */
    public static function storeUploads(Post $post, iterable $files): void
    {
        foreach ($files as $file) {
            $path = $file->store('attachments', self::DISK);

            $post->attachments()->create([
                'disk' => self::DISK,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        }
    }

    /**
     * Whether the attachment is a renderable image.
     */
    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }

    /**
     * A human-friendly file size, e.g. "1.4 MB".
     */
    public function humanSize(): string
    {
        $bytes = (int) $this->size;
        $units = ['B', 'KB', 'MB', 'GB'];
        $power = $bytes > 0 ? (int) floor(log($bytes, 1024)) : 0;
        $power = min($power, count($units) - 1);

        return round($bytes / (1024 ** $power), $power > 1 ? 1 : 0).' '.$units[$power];
    }
}

<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * An uploaded PDF, checked for what can be checked — and no more than that.
 *
 * `SafeImage` can promise that whatever rode along inside an upload does not
 * survive, because an image is rebuilt from its pixels. **A PDF is not
 * re-encoded and this rule is not sanitisation.** Saying so plainly is the
 * point of this docblock: a reader of the call site should not infer from the
 * name that a hostile PDF has been defused.
 *
 * What it does check:
 *
 * - The first bytes are `%PDF-`. The extension and the browser's claimed type
 *   are not trusted, so an HTML file renamed report.pdf is refused.
 * - The file ends with an end-of-file marker, so a truncated upload — the
 *   usual cause of a download that opens to a broken page — is caught here
 *   rather than by a reader.
 * - Size is bounded (config masar.media.max_document_kb).
 * - It carries no `/JavaScript`, `/JS`, `/Launch` or `/EmbeddedFile`. These
 *   are the constructs a PDF needs to do anything beyond being read, and a
 *   report we publish has no business using one. It is a blunt check on the
 *   raw bytes and compression can hide them from it, which is exactly why it
 *   is a refusal to carry known-active content and not a clean bill of health.
 *
 * What protects a reader is the serving side: the file only ever leaves as an
 * attachment, with `nosniff`, from a route that does not render it
 * (ReportDownloadController).
 */
final class SafeDocument implements ValidationRule
{
    /** Constructs a published report never needs. */
    private const ACTIVE = ['/JavaScript', '/JS', '/Launch', '/EmbeddedFile', '/OpenAction'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! is_file((string) $value->getRealPath())) {
            return; // An already-stored file (an unchanged field) is not re-checked.
        }

        $path = (string) $value->getRealPath();
        $max = (int) config('masar.media.max_document_kb');

        if ($value->getSize() > $max * 1024) {
            $fail(__('admin.upload.document_too_large', ['kb' => $max]));

            return;
        }

        $contents = (string) file_get_contents($path);

        if (! str_starts_with($contents, '%PDF-')) {
            $fail(__('admin.upload.not_a_pdf'));

            return;
        }

        if (! str_contains(substr($contents, -2048), '%%EOF')) {
            $fail(__('admin.upload.pdf_truncated'));

            return;
        }

        foreach (self::ACTIVE as $marker) {
            if (str_contains($contents, $marker)) {
                $fail(__('admin.upload.pdf_active_content'));

                return;
            }
        }
    }
}

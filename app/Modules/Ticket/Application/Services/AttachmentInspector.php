<?php

namespace App\Modules\Ticket\Application\Services;

use Illuminate\Http\UploadedFile;

class AttachmentInspector
{
    /**
     * @return array{extension: string, mime: string}|null
     */
    public function detect(UploadedFile $file): ?array
    {
        $header = $this->header($file);

        if ($this->looksLikePdf($header) || $this->mimeOrExtensionMatches($file, ['application/pdf', 'application/x-pdf', 'application/acrobat', 'application/nappdf', 'image/pdf'], ['pdf'])) {
            return ['extension' => 'pdf', 'mime' => 'application/pdf'];
        }

        if ($this->looksLikeJpeg($header) || $this->mimeOrExtensionMatches($file, ['image/jpeg', 'image/jpg', 'image/pjpeg'], ['jpg', 'jpeg'])) {
            return ['extension' => 'jpg', 'mime' => 'image/jpeg'];
        }

        if ($this->looksLikePng($header) || $this->mimeOrExtensionMatches($file, ['image/png', 'image/x-png'], ['png'])) {
            return ['extension' => 'png', 'mime' => 'image/png'];
        }

        if ($this->looksLikeWebp($header) || $this->mimeOrExtensionMatches($file, ['image/webp'], ['webp'])) {
            return ['extension' => 'webp', 'mime' => 'image/webp'];
        }

        return null;
    }

    private function header(UploadedFile $file): string
    {
        $path = $file->getRealPath();

        if ($path === false || ! is_readable($path)) {
            return '';
        }

        $contents = file_get_contents($path, false, null, 0, 1024);

        return $contents === false ? '' : $contents;
    }

    private function looksLikePdf(string $header): bool
    {
        $normalized = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;

        return str_contains(substr($normalized, 0, 1024), '%PDF-');
    }

    private function looksLikeJpeg(string $header): bool
    {
        return str_starts_with($header, "\xFF\xD8\xFF");
    }

    private function looksLikePng(string $header): bool
    {
        return str_starts_with($header, "\x89PNG\r\n\x1A\n");
    }

    private function looksLikeWebp(string $header): bool
    {
        return str_starts_with($header, 'RIFF') && substr($header, 8, 4) === 'WEBP';
    }

    /**
     * @param  list<string>  $mimes
     * @param  list<string>  $extensions
     */
    private function mimeOrExtensionMatches(UploadedFile $file, array $mimes, array $extensions): bool
    {
        $mime = strtolower((string) $file->getMimeType());
        $guessed = strtolower((string) $file->guessExtension());

        return in_array($mime, $mimes, true) || in_array($guessed, $extensions, true);
    }
}

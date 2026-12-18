<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Turns an uploaded .txt or .md file into editor-ready (sanitised) HTML.
 */
class DocumentImporter
{
    public const SUPPORTED_EXTENSIONS = ['txt', 'md'];

    /** @return array{title: string, content: string} */
    public static function fromUpload(UploadedFile $file): array
    {
        $raw = (string) file_get_contents($file->getRealPath());
        // Normalise encoding/line endings so imports from Windows editors behave.
        $raw = mb_convert_encoding($raw, 'UTF-8', 'UTF-8, ISO-8859-1');
        $raw = str_replace(["\r\n", "\r"], "\n", $raw);

        $extension = strtolower($file->getClientOriginalExtension());

        $html = $extension === 'md'
            ? Str::markdown($raw, ['html_input' => 'strip', 'allow_unsafe_links' => false])
            : self::plainTextToHtml($raw);

        $title = Str::of(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
            ->replace(['_', '-'], ' ')
            ->squish()
            ->limit(200, '')
            ->toString();

        return [
            'title' => $title !== '' ? $title : 'Imported document',
            'content' => HtmlSanitizer::clean($html),
        ];
    }

    private static function plainTextToHtml(string $text): string
    {
        $paragraphs = preg_split("/\n{2,}/", trim($text)) ?: [];

        return collect($paragraphs)
            ->map(fn ($p) => '<p>'.nl2br(e($p), false).'</p>')
            ->implode('');
    }
}

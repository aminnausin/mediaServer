<?php

namespace App\Services\FFmpeg;

use App\Models\Metadata;

final class VideoStreamInfo {
    public function __construct(
        public readonly string $codec,
        public readonly int $bitDepth,
        public readonly bool $chroma420,
    ) {}

    public static function fromMetadata(Metadata $metadata): self {
        $stream = null;

        foreach ($metadata->raw_metadata['streams'] ?? [] as $candidate) {
            if (($candidate['codec_type'] ?? null) === 'video' && empty($candidate['disposition']['attached_pic'])) {
                $stream = $candidate;
                break;
            }
        }

        if (! $stream) {
            return new self(strtolower((string) $metadata->codec), 8, true);
        }

        $pixFmt = strtolower($stream['pix_fmt'] ?? '');

        return new self(
            codec: strtolower($stream['codec_name'] ?? (string) $metadata->codec),
            bitDepth: self::detectBitDepth($stream, $pixFmt),
            chroma420: $pixFmt === '' || preg_match('/420|^nv(12|21)$|^p0\d{2}/', $pixFmt) === 1,
        );
    }

    private static function detectBitDepth(array $stream, string $pixFmt): int {
        $raw = (int) ($stream['bits_per_raw_sample'] ?? 0);

        // yuv420p10le -> 10, p010le -> 10, yuv444p12le -> 12
        $fromPixFmt = preg_match('/(\d{2})(?:le|be)$/', $pixFmt, $m) ? (int) $m[1] : 0;

        return max(8, $raw <= 16 ? $raw : 0, $fromPixFmt <= 16 ? $fromPixFmt : 0);
    }
}

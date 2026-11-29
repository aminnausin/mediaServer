<?php

namespace App\Services\Hardware;

use App\Enums\HardwareType;
use App\Services\FFmpeg\VideoStreamInfo;
use Illuminate\Support\Facades\Cache;

class HardwareDecodeSupport {
    // region hardcoded implementation
    private const QSV = [
        'h264' => 8,
        'hevc' => 10,
        'vp9' => 10,
        'av1' => 10,
        'mpeg2video' => 8,
        'vc1' => 8,
    ];

    private const CUDA = [
        'h264' => 8,
        'hevc' => 12,
        'vp9' => 12,
        'av1' => 10,
        'mpeg2video' => 8,
        'mpeg4' => 8,
        'vc1' => 8,
    ];

    public static function supportsBitDepth(HardwareType $hw, VideoStreamInfo $stream): bool {
        if ($hw === HardwareType::CPU) {
            return true;
        }

        // 4:2:2 / 4:4:4 isn't hardware decodable on either
        if (! $stream->chroma420) {
            return false;
        }

        $maxDepth = match ($hw) {
            HardwareType::QSV => self::QSV[$stream->codec] ?? null,
            HardwareType::CUDA => self::CUDA[$stream->codec] ?? null,
            default => null,
        };

        return $maxDepth !== null && $stream->bitDepth <= $maxDepth;
    }

    // endregion

    // region attempt based implementation

    private const TTL = 86400;

    public static function isKnownUnsupported(HardwareType $hw, VideoStreamInfo $stream): bool {
        return Cache::has(self::key($hw, $stream));
    }

    public static function markUnsupported(HardwareType $hw, VideoStreamInfo $stream): void {
        Cache::put(self::key($hw, $stream), true, self::TTL);
    }

    private static function key(HardwareType $hw, VideoStreamInfo $stream): string {
        return sprintf(
            'hw_decode_unsupported_v%d:%s:%s:%d:%d',
            HardwareProfile::PROFILE_VERSION,
            $hw->label(),
            $stream->codec,
            $stream->bitDepth,
            (int) $stream->chroma420,
        );
    }

    public static function supports(HardwareType $hw, VideoStreamInfo $stream): bool {
        return $hw === HardwareType::CPU || ! HardwareDecodeSupport::isKnownUnsupported($hw, $stream);
    }

    // endregion
}

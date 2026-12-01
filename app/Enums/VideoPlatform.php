<?php

namespace App\Enums;

enum VideoPlatform: string
{
    case YouTube = 'youtube';
    case Drive = 'drive';
    case Instagram = 'instagram';
    case TikTok = 'tiktok';
    case Facebook = 'facebook';
    case Other = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::YouTube => 'YouTube',
            self::Drive => 'Google Drive',
            self::Instagram => 'Instagram',
            self::TikTok => 'TikTok',
            self::Facebook => 'Facebook',
            self::Other => 'Lainnya',
        };
    }

    /**
     * Domain yang diizinkan untuk platform ini.
     * Platform "lainnya" tidak membatasi domain.
     *
     * @return array<int, string>
     */
    public function hosts(): array
    {
        return match ($this) {
            self::YouTube => ['youtube.com', 'youtu.be'],
            self::Drive => ['drive.google.com'],
            self::Instagram => ['instagram.com'],
            self::TikTok => ['tiktok.com'],
            self::Facebook => ['facebook.com', 'fb.watch'],
            self::Other => [],
        };
    }

    /**
     * Apakah link ini diawali https dan domainnya cocok dengan platform.
     */
    public function matches(string $url): bool
    {
        if (! str_starts_with(strtolower($url), 'https://')) {
            return false;
        }

        if ($this === self::Other) {
            return true;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host);

        foreach ($this->hosts() as $allowed) {
            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                return true;
            }
        }

        return false;
    }
}
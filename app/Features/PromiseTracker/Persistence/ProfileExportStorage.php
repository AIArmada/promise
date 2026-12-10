<?php

declare(strict_types=1);

namespace App\Features\PromiseTracker\Persistence;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class ProfileExportStorage
{
    public static function path(string $profileId, string $exportId, string $format): string
    {
        return "exports/{$profileId}/{$exportId}.{$format}";
    }

    public static function recordIdsPath(string $profileId, string $exportId): string
    {
        return "exports/{$profileId}/{$exportId}.records.json";
    }

    /** @param resource $contents */
    public function put(string $profileId, string $exportId, string $format, $contents, string $recordIds): void
    {
        $path = self::path($profileId, $exportId, $format);
        $manifest = self::recordIdsPath($profileId, $exportId);
        if (Storage::disk('private')->exists($manifest) && ! Storage::disk('private')->delete($manifest)) {
            throw new RuntimeException('The previous export manifest could not be retired.');
        }

        if (! Storage::disk('private')->put($path, $contents)) {
            throw new RuntimeException('The export could not be stored.');
        }
        if (! Storage::disk('private')->put($manifest, $recordIds)) {
            Storage::disk('private')->delete($path);
            throw new RuntimeException('The export manifest could not be stored.');
        }
    }
}

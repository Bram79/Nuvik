<?php

namespace App\Wikidata;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Finds the picture of a car on Wikimedia Commons, through the Wikidata item of the model. Only pictures we may use:
 * public domain, CC0, CC BY and CC BY-SA, and only when we can name the maker where the licence asks for it.
 * Like WikidataClient it fails soft: when something is missing we simply have no picture.
 */
class CommonsClient
{
    /**
     * @return array{url: string, extension: string, width: int, height: int, author: string|null, license: string, license_url: string|null, source_url: string}|null
     */
    public function photoFor(string $itemId): ?array
    {
        try {
            $file = $this->request()->get('https://www.wikidata.org/w/api.php', [
                'action' => 'wbgetclaims', 'entity' => $itemId, 'property' => 'P18', 'format' => 'json',
            ])->throw()->json('claims.P18.0.mainsnak.datavalue.value');

            if (! is_string($file) || $file === '') {
                return null;
            }

            $info = $this->request()->get('https://commons.wikimedia.org/w/api.php', [
                'action' => 'query', 'titles' => "File:{$file}", 'prop' => 'imageinfo', 'iiprop' => 'url|mime|extmetadata',
                'iiurlwidth' => config('site.photos.width'), 'format' => 'json', 'formatversion' => 2,
            ])->throw()->json('query.pages.0.imageinfo.0');
        } catch (Throwable $e) {
            Log::warning('Wikimedia lookup failed: '.$e->getMessage());

            return null;
        }

        $url = strtok((string) ($info['thumburl'] ?? ''), '?') ?: '';   // without the tracking parameters Commons adds
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
        $license = $this->plain($info['extmetadata']['LicenseShortName']['value'] ?? '');
        $author = $this->plain($info['extmetadata']['Artist']['value'] ?? '');
        $needsAuthor = ! preg_match('/^(cc0|public domain)/i', $license);
        $licenseUrl = $info['extmetadata']['LicenseUrl']['value'] ?? '';

        if ($extension === null || ! preg_match('#^https://(upload|thumb)\.wikimedia\.org/#', $url) || ! self::isFree($license) || ($needsAuthor && $author === '')) {
            return null;
        }

        return [
            'url' => $url,
            'extension' => $extension,
            'width' => (int) ($info['thumbwidth'] ?? 0),
            'height' => (int) ($info['thumbheight'] ?? 0),
            'author' => $author === '' ? null : mb_strimwidth($author, 0, 200, '…'),
            'license' => mb_substr($license, 0, 60),
            'license_url' => str_starts_with($licenseUrl, 'http') ? $licenseUrl : null,
            'source_url' => (string) ($info['descriptionurl'] ?? ''),
        ];
    }

    /** The bytes of the (scaled down) picture, or null when it cannot be fetched or is larger than we accept. */
    public function download(string $url): ?string
    {
        try {
            $response = $this->request()->get($url)->throw();
        } catch (Throwable $e) {
            Log::warning('Wikimedia download failed: '.$e->getMessage());

            return null;
        }

        $body = $response->body();

        return str_starts_with((string) $response->header('Content-Type'), 'image/') && strlen($body) <= config('site.photos.max_bytes') ? $body : null;
    }

    /** "CC BY-SA 4.0" and "Public domain" yes; anything with NC (not commercial) or ND (no changes) and all the rest no. */
    public static function isFree(string $license): bool
    {
        return (bool) preg_match('/^(cc0( 1\.0)?|public domain|cc by(-sa)? \d(\.\d)?)( [a-z]{2})?$/i', $license);
    }

    /** The metadata of Commons is HTML: we keep only the text. */
    private function plain(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)));
    }

    private function request(): PendingRequest
    {
        return Http::withHeaders(['User-Agent' => config('site.name').'/1.0 (https://github.com/Bram79/Nuvik)'])
            ->timeout(30)->retry(2, 1000, throw: false);
    }
}

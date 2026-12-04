<?php
/**
 * Shared Image Storage Helper (Sprints 2 & 4)
 *
 * Validates uploaded images (JPG, PNG, WebP up to 5 MB) and stores them
 * as base64 data URLs in PostgreSQL by default so all connected clients
 * share media without local disk storage. Optionally supports Cloudinary
 * or Supabase Storage if configured via config/storage.php or env vars.
 */

const CAMPUSONE_MAX_IMAGE_BYTES = 5 * 1024 * 1024; // 5 MB
const CAMPUSONE_ALLOWED_IMAGE_MIMES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

/**
 * Normalize PHP $_FILES[$field] whether uploaded as single file or array (images / images[]).
 *
 * @return array<int, array<string, mixed>>
 */
function normalizeUploadedFiles(?array $fileEntry): array {
    if (empty($fileEntry) || !isset($fileEntry['name'])) {
        return [];
    }

    if (!is_array($fileEntry['name'])) {
        if (($fileEntry['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [];
        }
        return [$fileEntry];
    }

    $files = [];
    $count = count($fileEntry['name']);
    for ($i = 0; $i < $count; $i++) {
        $error = $fileEntry['error'][$i] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $files[] = [
            'name'     => $fileEntry['name'][$i] ?? '',
            'type'     => $fileEntry['type'][$i] ?? '',
            'tmp_name' => $fileEntry['tmp_name'][$i] ?? '',
            'error'    => $error,
            'size'     => $fileEntry['size'][$i] ?? 0,
        ];
    }
    return $files;
}

/**
 * Validate a single uploaded image file using size, finfo MIME type, and getimagesize.
 *
 * @throws InvalidArgumentException on invalid file
 * @return array{tmp: string, mime: string, ext: string, name: string}
 */
function validateUploadedImage(array $file, int $maxBytes = CAMPUSONE_MAX_IMAGE_BYTES): array {
    $errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    $name    = (string) ($file['name'] ?? 'image');

    if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
        throw new InvalidArgumentException("Image \"{$name}\" exceeds the 5 MB limit.");
    }
    if ($errCode !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException("Failed to upload \"{$name}\". Please try again.");
    }

    $tmp  = (string) ($file['tmp_name'] ?? '');
    $size = (int) ($file['size'] ?? 0);
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new InvalidArgumentException("Invalid upload for \"{$name}\".");
    }
    if ($size <= 0 || $size > $maxBytes) {
        throw new InvalidArgumentException("Image \"{$name}\" must be smaller than 5 MB.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($tmp);
    if (!isset(CAMPUSONE_ALLOWED_IMAGE_MIMES[$mime]) || @getimagesize($tmp) === false) {
        throw new InvalidArgumentException('Only JPG, PNG, and WebP images are allowed.');
    }

    return [
        'tmp'  => $tmp,
        'mime' => $mime,
        'ext'  => CAMPUSONE_ALLOWED_IMAGE_MIMES[$mime],
        'name' => $name,
    ];
}

/**
 * Load optional cloud storage config from config/storage.php or environment variables.
 */
function getStorageConfig(): array {
    $configFile = __DIR__ . '/../config/storage.php';
    if (is_file($configFile)) {
        $cfg = require $configFile;
        if (is_array($cfg) && !empty($cfg['driver'])) {
            return $cfg;
        }
    }

    $cloudName = getenv('CLOUDINARY_CLOUD_NAME') ?: '';
    $preset    = getenv('CLOUDINARY_UPLOAD_PRESET') ?: '';
    if ($cloudName !== '' && $preset !== '') {
        return [
            'driver'        => 'cloudinary',
            'cloud_name'    => $cloudName,
            'upload_preset' => $preset,
        ];
    }

    $supaUrl    = getenv('SUPABASE_URL') ?: '';
    $supaKey    = getenv('SUPABASE_SERVICE_KEY') ?: '';
    $supaBucket = getenv('SUPABASE_BUCKET') ?: 'campusone-uploads';
    if ($supaUrl !== '' && $supaKey !== '') {
        return [
            'driver'      => 'supabase',
            'url'         => rtrim($supaUrl, '/'),
            'service_key' => $supaKey,
            'bucket'      => $supaBucket,
        ];
    }

    return ['driver' => 'database'];
}

/**
 * Upload a validated image to Cloudinary (unsigned preset).
 */
function uploadToCloudinary(array $validated, string $folder, array $cfg): string {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('cURL extension is required for Cloudinary uploads.');
    }

    $endpoint = sprintf('https://api.cloudinary.com/v1_1/%s/image/upload', rawurlencode($cfg['cloud_name']));
    $cfile    = new CURLFile($validated['tmp'], $validated['mime'], $validated['name']);
    $post     = [
        'file'          => $cfile,
        'upload_preset' => $cfg['upload_preset'],
        'folder'        => 'campusone/' . trim($folder, '/'),
    ];

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $post,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
    ]);
    $raw  = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($raw === false || $code < 200 || $code >= 300) {
        throw new RuntimeException('Cloud image upload failed' . ($err ? ": $err" : '.'));
    }

    $json = json_decode($raw, true);
    if (empty($json['secure_url'])) {
        throw new RuntimeException('Cloud storage did not return a valid image URL.');
    }
    return $json['secure_url'];
}

/**
 * Upload a validated image to Supabase Storage bucket.
 */
function uploadToSupabase(array $validated, string $folder, array $cfg): string {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('cURL extension is required for Supabase uploads.');
    }

    $objectPath = trim($folder, '/') . '/' . bin2hex(random_bytes(16)) . '.' . $validated['ext'];
    $endpoint   = sprintf('%s/storage/v1/object/%s/%s', $cfg['url'], rawurlencode($cfg['bucket']), $objectPath);
    $bytes      = file_get_contents($validated['tmp']);
    if ($bytes === false) {
        throw new RuntimeException('Could not read uploaded image.');
    }

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $bytes,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $cfg['service_key'],
            'apikey: ' . $cfg['service_key'],
            'Content-Type: ' . $validated['mime'],
            'x-upsert: false',
        ],
    ]);
    $raw  = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($raw === false || $code < 200 || $code >= 300) {
        throw new RuntimeException('Supabase image upload failed' . ($err ? ": $err" : '.'));
    }

    return sprintf('%s/storage/v1/object/public/%s/%s', $cfg['url'], rawurlencode($cfg['bucket']), $objectPath);
}

/**
 * Encode a validated uploaded image as a base64 data URL for database storage.
 */
function encodeImageAsDataUrl(array $validated): string {
    $bytes = file_get_contents($validated['tmp']);
    if ($bytes === false) {
        throw new RuntimeException('Could not read uploaded image.');
    }
    return 'data:' . $validated['mime'] . ';base64,' . base64_encode($bytes);
}

/**
 * Validate and store up to $maxCount uploaded images, returning their URLs / data URLs.
 *
 * @param array<int, array<string, mixed>> $files
 * @return string[]
 */
function storeUploadedImages(array $files, string $folder = 'reports', int $maxCount = 3, int $maxBytes = CAMPUSONE_MAX_IMAGE_BYTES): array {
    if (count($files) > $maxCount) {
        throw new InvalidArgumentException("You can attach at most {$maxCount} images.");
    }
    if (empty($files)) {
        return [];
    }

    $validated = [];
    foreach ($files as $file) {
        $validated[] = validateUploadedImage($file, $maxBytes);
    }

    $cfg    = getStorageConfig();
    $driver = $cfg['driver'] ?? 'database';
    $urls   = [];

    foreach ($validated as $item) {
        if ($driver === 'cloudinary') {
            $urls[] = uploadToCloudinary($item, $folder, $cfg);
        } elseif ($driver === 'supabase') {
            $urls[] = uploadToSupabase($item, $folder, $cfg);
        } else {
            $urls[] = encodeImageAsDataUrl($item);
        }
    }

    return $urls;
}

/**
 * Cleanup hook for external storage URLs (no-op for database-stored data URLs).
 *
 * @param string[] $urls
 */
function deleteStoredImages(array $urls): void {
    // Database-stored data URLs are deleted via ON DELETE CASCADE on report_photos.
}

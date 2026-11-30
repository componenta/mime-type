<?php

declare(strict_types=1);

use Componenta\Detector\MimeType;

test('normalization has the same grammar as construction', function (): void {
    foreach (['Text/HTML; charset=UTF-8', 'image/png', 'text/plain; x=""', 'text/plain; x=', 'image/*', "image/png\r\n"] as $value) {
        expect(MimeType::tryNormalize($value))->toBe(MimeType::tryCreate($value)?->value);
    }
});

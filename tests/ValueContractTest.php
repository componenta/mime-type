<?php

declare(strict_types=1);

use Componenta\Mime\MimeType;
use Componenta\Mime\MimeTypes\{Application, Audio, Font, Image, Message, Model, Multipart, Text, Video};
use Componenta\Mime\Exception\InvalidMimeTypeException;

test('each category is independent of the catalog and maps known values to their correct enum', function (string $type, string $category, string $enum, string $member): void {
    $mime = new MimeType(strtoupper($type) . '; name="Mixed Case"');
    $categories = ['Application', 'Audio', 'Font', 'Image', 'Message', 'Model', 'Multipart', 'Text', 'Video'];
    foreach ($categories as $candidate) {
        $expected = $candidate === $category;
        expect($mime->{'is' . $candidate}())->toBe($expected);
        expect($mime->{'to' . $candidate . 'Enum'}())->toBe($expected ? constant($enum . '::' . $member) : null);
    }
    expect($mime->isMedia())->toBe(in_array($category, ['Image', 'Video', 'Audio'], true))
        ->and($mime->equals(new MimeType($type)))->toBeTrue()
        ->and($mime->equals())->toBeFalse()
        ->and($mime->matches())->toBeFalse()
        ->and($mime->matches(" \t" . strtoupper($type) . "\t "))->toBeTrue();
})->with([
    ['application/json', 'Application', Application::class, 'Json'],
    ['audio/flac', 'Audio', Audio::class, 'Flac'],
    ['font/woff2', 'Font', Font::class, 'Woff2'],
    ['image/png', 'Image', Image::class, 'Png'],
    ['message/rfc822', 'Message', Message::class, 'Rfc822'],
    ['model/gltf+json', 'Model', Model::class, 'Gltf'],
    ['multipart/form-data', 'Multipart', Multipart::class, 'FormData'],
    ['text/html', 'Text', Text::class, 'Html'],
    ['video/mp4', 'Video', Video::class, 'Mp4'],
]);

test('legacy font labels classify as both application and font, while novel concrete types are not enum cases', function (): void {
    $legacy = new MimeType('application/vnd.ms-opentype');
    expect($legacy->isFont())->toBeTrue()->and($legacy->isApplication())->toBeTrue()
        ->and($legacy->toFontEnum())->toBe(Font::VndMsOpentype);
    $novel = new MimeType('image/vnd.example.new-raster-format');
    expect($novel->isImage())->toBeTrue()->and($novel->toImageEnum())->toBeNull()
        ->and(Image::isImage($novel->value))->toBeTrue();
    expect((new MimeType('font/vnd.example.new-font'))->isFont())->toBeTrue();
});

test('enum values preserve declared order and classification accepts valid novel types but rejects malformed names', function (string $enum, string $category): void {
    $expected = array_map(static fn (BackedEnum $case): string => $case->value, $enum::cases());
    expect($enum::values())->toBe($expected);
    $classifier = 'is' . $category;
    $converter = 'to' . $category . 'Enum';
    $type = strtolower($category);
    $novel = new MimeType($type . '/vnd.example.new');
    expect($enum::$classifier(strtoupper($type) . '/vnd.example.new; x="y"'))->toBeTrue()
        ->and($novel->$classifier())->toBeTrue()
        ->and($novel->$converter())->toBeNull()
        ->and($enum::$classifier($type . '/*'))->toBeFalse()
        ->and($enum::$classifier($type . '/plain; x='))->toBeFalse()
        ->and($enum::$classifier('x-unrelated/plain'))->toBeFalse();
})->with([
    [Application::class, 'Application'], [Audio::class, 'Audio'], [Font::class, 'Font'],
    [Image::class, 'Image'], [Message::class, 'Message'], [Model::class, 'Model'],
    [Multipart::class, 'Multipart'], [Text::class, 'Text'], [Video::class, 'Video'],
]);

test('curated enum groups return their documented categories in stable order', function (string $enum, string $method, array $expectedNames): void {
    $expected = array_map(static fn (string $name): BackedEnum => constant($enum . '::' . $name), $expectedNames);
    $actual = $enum::$method();
    expect($actual)->toBe($expected);
    expect(array_unique(array_map(static fn (BackedEnum $case): string => $case->value, $actual)))->toBe(array_map(static fn (BackedEnum $case): string => $case->value, $actual));
})->with([
    [Application::class, 'archives', ['Zip','Gzip','Bzip2','Tar','Rar','X7zCompressed','Xz']],
    [Application::class, 'documents', ['Pdf','Msword','MswordX','MsExcel','MsExcelX','MsPowerpoint','MsPowerpointX','OdtText','OdsSpreadsheet','OdpPresentation']],
    [Application::class, 'data', ['Json','Xml','Yaml','Toml','Cbor','Msgpack']],
    [Audio::class, 'common', ['Mp3','Aac','Wav','Ogg','Flac','M4a','Weba','Opus']],
    [Audio::class, 'lossless', ['Flac','Wav','Aiff','Ape','Dsf','Dff','XTta','XWavpack']],
    [Audio::class, 'commonWebFormats', ['Mp3','Aac','Ogg','Weba','Opus','Wav']],
    [Font::class, 'commonWebFormats', ['Woff','Woff2','Ttf','Otf','Eot']],
    [Font::class, 'modern', ['Woff2','Woff']],
    [Image::class, 'common', ['Jpeg','Png','Gif','Webp','SvgXml','Bmp','Tiff','VndMicrosoftIcon','Avif','Heic','Heif']],
    [Image::class, 'commonWebFormats', ['Jpeg','Png','Gif','Webp','SvgXml','Avif']],
    [Message::class, 'email', ['Rfc822','Partial','DeliveryStatus','DispositionNotification']],
    [Model::class, 'common', ['Gltf','GltfBinary','Obj','Stl','Step','Usdz']],
    [Model::class, 'commonWebFormats', ['Gltf','GltfBinary','Usdz']],
    [Model::class, 'printing3d', ['Stl','ThreeMf','Obj','Step']],
    [Multipart::class, 'common', ['FormData','Mixed','Alternative','Related']],
    [Text::class, 'programming', ['Php','Python','Ruby','Java','CSource','CppSource','CSharp','Go','Rust','Swift','Kotlin','TypeScript','Javascript']],
    [Text::class, 'web', ['Html','Css','Javascript','TypeScript','Jsx','Tsx']],
    [Text::class, 'data', ['Csv','Tsv','Xml','XYaml','XToml','XSql']],
    [Text::class, 'markup', ['Markdown','Html','Asciidoc','Rst','Textile','Org']],
    [Video::class, 'common', ['Mp4','Webm','Mpeg','Quicktime','Avi','XMatroska','Wmv','XFlv','ThreeGpp']],
    [Video::class, 'commonWebFormats', ['Mp4','Webm','Ogg']],
    [Video::class, 'streaming', ['VndAppleMpegurl','Mp2t','VndMsPlayready']],
    [Video::class, 'highQuality', ['H265','Hevc','Av1','Vp9','XMatroska']],
]);

test('media-type grammar rejects trailing junk and malformed parameter quoting', function (string $value): void {
    expect(MimeType::tryCreate($value))->toBeNull()->and(MimeType::tryNormalize($value))->toBeNull();
    expect(fn () => new MimeType($value))->toThrow(InvalidMimeTypeException::class);
})->with([
    'text/plain junk', 'text/plain; x="a"junk', 'text/plain; x="abc\\',
    'text/plain; x=/bad', "text/plain; x=\x7f", 'text/plain; x = y',
    str_repeat('a', 128) . '/plain', 'text/' . str_repeat('a', 128),
]);

test('grammar accepts exactly 127 characters per name and preserves decoded quoted values', function (): void {
    $name = str_repeat('a', 127);
    $mime = new MimeType($name . '/' . $name . '; empty=""; x="a;b"; 01=a; 1=b');
    expect($mime->value)->toBe($name . '/' . $name)
        ->and($mime->parameters->get('empty'))->toBe('')
        ->and($mime->parameters->get('01'))->toBe('a')
        ->and($mime->parameters->get('1'))->toBe('b');
});

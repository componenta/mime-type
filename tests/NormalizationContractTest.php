<?php

declare(strict_types=1);

use Componenta\Mime\MimeType;
use PHPUnit\Framework\Assert;

test('bare MIME type normalization agrees with construction for every possible inserted byte', function (): void {
    // Constructor parsing remains the reference path. These positions exercise
    // both restricted names, first-character rules and HTTP outer whitespace.
    for ($i = 0; $i < 256; ++$i) {
        $byte = chr($i);
        foreach ([
            $byte . 'text/plain',
            'te' . $byte . 'xt/plain',
            'text/' . $byte . 'plain',
            'text/pl' . $byte . 'ain',
            'text/plain' . $byte,
            'text/plain; name="a' . $byte . 'b"',
        ] as $value) {
            $constructed = MimeType::tryCreate($value);
            Assert::assertSame($constructed?->value, MimeType::tryNormalize($value), bin2hex($value));
            Assert::assertSame($constructed !== null, MimeType::isValid($value), bin2hex($value));
        }
    }
});

test('normalization preserves concrete name length boundaries and rejects ranges and controls', function (string $input, ?string $expected): void {
    Assert::assertSame($expected, MimeType::tryNormalize($input));
    Assert::assertSame($expected !== null, MimeType::isValid($input));
    Assert::assertSame($expected, MimeType::tryCreate($input)?->value);
})->with([
    [" \tIMAGE/PNG\t ", 'image/png'],
    ['application/vnd.example+json', 'application/vnd.example+json'],
    [str_repeat('A', 127) . '/' . str_repeat('B', 127), str_repeat('a', 127) . '/' . str_repeat('b', 127)],
    [str_repeat('a', 128) . '/plain', null],
    ['text/' . str_repeat('a', 128), null],
    ['image/*', null],
    ['*/*', null],
    ['text/ plain', null],
    ["text/plain\r", null],
    ["text/plain\n", null],
    ["text/plain\0", null],
    ["text/plain; \t", 'text/plain'],
    ['text/plain; name=""; ;', 'text/plain'],
    ['text/plain; name="a;b"; charset=UTF-8', 'text/plain'],
    ['text/plain; name=first; NAME=second', null],
    ['text/plain; name="unterminated', null],
    ['text/plain; name=', null],
    ['text/plain; name=ok trailing', null],
]);

test('exact canonical matching still ignores valid parameters but never accepts malformed values or ranges', function (): void {
    $type = new MimeType('Image/PNG; charset=UTF-8; name="Some;Name"');
    Assert::assertTrue($type->equals('image/png'));
    Assert::assertTrue($type->equals('text/plain', 'IMAGE/PNG; name=other'));
    Assert::assertTrue($type->equals(new MimeType('image/png')));
    Assert::assertFalse($type->equals('image/*', '*/*', 'image/png; name='));
    Assert::assertFalse($type->equals());
    Assert::assertSame('Image/PNG; charset=UTF-8; name="Some;Name"', $type->raw);
    Assert::assertSame('utf-8', $type->charset);
    Assert::assertSame('Some;Name', $type->parameters->get('name'));
});

test('normalization and range matching trim only HTTP whitespace outside quoted parameters', function (): void {
    $value = " \tMultipart/Mixed\t; boundary=\" Part;A \" \t";
    $mime = new MimeType($value);

    Assert::assertSame('multipart/mixed', MimeType::tryNormalize($value));
    Assert::assertSame(' Part;A ', $mime->parameters->get('BOUNDARY'));
    Assert::assertTrue($mime->matches('text/plain', "\tMULTIPART/* "));
    Assert::assertFalse($mime->matches("multipart/*\r", "multipart/mixed\n"));
    Assert::assertNull(MimeType::tryNormalize($value . "\r"));
});

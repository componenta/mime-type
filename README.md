# Componenta MIME Type

[Русский](README.ru.md)

Immutable concrete MIME types, parameters and curated MIME type enumerations. PHP 8.4+. No runtime dependencies other than PHP. Does not detect content or resolve file extensions.

## Installation

`composer require componenta/mime-type:^1.0`

The original `Componenta\Detector` namespace is retained intentionally for compatibility. Do not install alongside MIME Type Detector versions below 3.1, which bundle the same classes.

## [`MimeType`](src/MimeType.php)

```php
use Componenta\Detector\MimeType;

$mime = new MimeType('Text/HTML; charset=UTF-8; name="a;b.html"');
echo $mime->value; // text/html
$mime->equals('text/html'); // true
$mime->matches('text/*');   // true
```

Immutable concrete MIME type value using RFC 6838 names and RFC 9110 parameter syntax.

| Property | Description |
| --- | --- |
| `value: string` | Normalized type/subtype without parameters. |
| `type: string` | Top-level type. |
| `subtype: string` | Subtype. |
| `parameters: MimeParameters` | Immutable collection of MIME parameters. |
| `raw: string` | Original input. |
| `charset: ?string` | Charset or null. |
| `boundary: ?string` | Multipart boundary or null. |

#### `__construct()`

`__construct(string $value)`

Validates and normalizes a concrete MIME type. Supports quoted parameters and escapes; rejects duplicates, wildcards and prohibited control characters.

| Argument | Description |
| --- | --- |
| `$value` | Media type string with optional parameters. |

**Exceptions:** `InvalidMimeTypeException`.


#### `tryCreate()`

`tryCreate(string $value): ?self`

Static method for non-throwing construction.

| Argument | Description |
| --- | --- |
| `$value` | Candidate string. |

**Returns:** The object, or `null` for invalid input.


#### `isValid()`

`isValid(string $value): bool`

Static method validating the same grammar as the constructor.

| Argument | Description |
| --- | --- |
| `$value` | Candidate string. |

**Returns:** `true` if valid.


#### `equals()`

`equals(self|string ...$types): bool`

Compares normalized type/subtype, ignoring parameters. Wildcards are not exact types.

| Argument | Description |
| --- | --- |
| `$types` | Zero or more candidate types. |

**Returns:** `true` if any matches; otherwise `false`.


#### `matches()`

`matches(string ...$ranges): bool`

Matches bare exact types, `image/*` or `*/*`. Does not parse Accept headers or quality weights.

| Argument | Description |
| --- | --- |
| `$ranges` | Candidate types and wildcards. |

**Returns:** `true` if any matches.


#### Classification and enums

Classification methods inspect the MIME type name, not content. All methods below take no arguments.

| Signature | Result |
| --- | --- |
| `__toString(): string` | Type/subtype without parameters. |
| `isImage(): bool` | Top-level type is `image`. |
| `isAudio(): bool` | Top-level type is `audio`. |
| `isVideo(): bool` | Top-level type is `video`. |
| `isText(): bool` | Top-level type is `text`. |
| `isApplication(): bool` | Top-level type is `application`. |
| `isModel(): bool` | Top-level type is `model`. |
| `isMessage(): bool` | Top-level type is `message`. |
| `isMultipart(): bool` | Top-level type is `multipart`. |
| `isFont(): bool` | Font, including known legacy application/font labels. |
| `isMedia(): bool` | Image, video or audio. |
| `toImageEnum(): ?Image` | Matching `Image` enum case or null. |
| `toAudioEnum(): ?Audio` | Matching `Audio` enum case or null. |
| `toVideoEnum(): ?Video` | Matching `Video` enum case or null. |
| `toTextEnum(): ?Text` | Matching `Text` enum case or null. |
| `toApplicationEnum(): ?Application` | Matching `Application` enum case or null. |
| `toFontEnum(): ?Font` | Matching `Font` enum case or null. |
| `toModelEnum(): ?Model` | Matching `Model` enum case or null. |
| `toMessageEnum(): ?Message` | Matching `Message` enum case or null. |
| `toMultipartEnum(): ?Multipart` | Matching `Multipart` enum case or null. |

## [`MimeParameters`](src/MimeParameters.php)

An immutable collection of decoded MIME parameters. Names are case insensitive and normalized to lowercase; values preserve their case except `charset`. An absent parameter returns `null`, whereas an explicitly empty value returns `''`. Implements `ArrayAccess`, `IteratorAggregate` and `Countable`.

```php
use Componenta\Detector\MimeType;

$parameters = (new MimeType('text/plain; charset=UTF-8; name="Example"'))->parameters;
$parameters->has('CHARSET'); // true
$parameters->get('charset'); // utf-8
$parameters['name']; // Example
isset($parameters['NAME']); // true
count($parameters); // 2
foreach ($parameters as $name => $value) {
    echo $name . ': ' . $value . PHP_EOL;
}
```

#### `__construct()`

`__construct(array $parameters = [])`

Creates a validated collection from decoded parameter names and string values, not raw quoted header syntax.

| Argument | Description |
| --- | --- |
| `$parameters` | Name-to-value map (`array<array-key, string>`). Defaults to an empty collection. Numeric keys represent numeric parameter names. |

**Exceptions:** `InvalidMimeTypeException` for malformed names, non-string values, prohibited control characters or duplicate names after normalization.

#### `has()`

`has(string $name): bool`

Checks whether the named parameter exists, including empty values.

| Argument | Description |
| --- | --- |
| `$name` | Parameter name; case insensitive. |

**Returns:** `true` if present.

#### `get()`

`get(string $name): ?string`

Looks up a parameter.

| Argument | Description |
| --- | --- |
| `$name` | Parameter name; case insensitive. |

**Returns:** Decoded value or `null` when absent.

#### `isEmpty()`

`isEmpty(): bool`

Returns `true` if the collection contains no parameters.

#### `count()`

`count(): int`

Returns the number of parameters. Also available as `count($parameters)`.

#### `offsetExists()`

`offsetExists(mixed $offset): bool`

Implements `isset($parameters[$offset])`. A string or integer is interpreted as a parameter name; other types return `false`.

#### `offsetGet()`

`offsetGet(mixed $offset): ?string`

Implements array-style reads. A string or integer is interpreted as a parameter name; absent names and other offset types return `null`.

#### `offsetSet()`

`offsetSet(mixed $offset, mixed $value): never`

Always throws `LogicException`: neither replacing nor appending a value is supported.

#### `offsetUnset()`

`offsetUnset(mixed $offset): never`

Always throws `LogicException`: parameters cannot be removed.

#### `getIterator()`

`getIterator(): Traversable`

Returns a fresh iterator over normalized string names and decoded string values in insertion order. Use `foreach` or `iterator_to_array()` to read a snapshot; PHP converts numeric string keys to integers when materializing an array.


## MIME type enumerations

The enums in `Componenta\Detector\MimeTypes` contain canonical lowercase types and a `values()` method. Curated subsets, e.g. `Image::commonWebFormats()`, are not security checks or guarantees of browser support. The catalog is local, not an exhaustive IANA registry.


### Common enum methods

All nine enums expose the following methods.

#### `values()`

`values(): array`

Returns the string values of canonical cases in declaration order, without duplicates or aliases (`list<string>`). No arguments.

#### `from()`

`from(int|string $value): static`

Native PHP backed-enum method. Returns the case with the exact backed value. `$value` is a canonical lowercase MIME type without parameters. Throws `ValueError` when the case does not exist; strict PHP callers must pass a string or a `TypeError` is raised.

#### `tryFrom()`

`tryFrom(int|string $value): ?static`

Accepts the same values as `from()` but returns `null` when no case exists; strict callers must still pass a string.

#### `cases()`

`cases(): array`

Returns canonical enum cases in declaration order (`list<self>`). No arguments.

### Category classification

Each method below is static. The `$mimeType` argument is a concrete MIME type string with optional parameters. Type names are case insensitive. Invalid types, wildcards and unrelated categories return `false`; membership in the category does not require a corresponding enum case.

| Enum | Signature | Condition for `true` |
| --- | --- | --- |
| [Application](src/MimeTypes/Application.php) | `isApplication(string $mimeType): bool` | A type in the `application` category. |
| [Audio](src/MimeTypes/Audio.php) | `isAudio(string $mimeType): bool` | A type in the `audio` category. |
| [Font](src/MimeTypes/Font.php) | `isFont(string $mimeType): bool` | A `font/*` type or a known legacy font type. |
| [Image](src/MimeTypes/Image.php) | `isImage(string $mimeType): bool` | A type in the `image` category. |
| [Message](src/MimeTypes/Message.php) | `isMessage(string $mimeType): bool` | A type in the `message` category. |
| [Model](src/MimeTypes/Model.php) | `isModel(string $mimeType): bool` | A type in the `model` category. |
| [Multipart](src/MimeTypes/Multipart.php) | `isMultipart(string $mimeType): bool` | A type in the `multipart` category. |
| [Text](src/MimeTypes/Text.php) | `isText(string $mimeType): bool` | A type in the `text` category. |
| [Video](src/MimeTypes/Video.php) | `isVideo(string $mimeType): bool` | A type in the `video` category. |

### Curated subsets

All methods below are static, take no arguments, and return an ordered list of cases of the respective enum (`list<self>`). These curated lists are not exhaustive and do not establish security, quality, or format compatibility.

#### [`Application`](src/MimeTypes/Application.php)

| Signature | Purpose |
| --- | --- |
| `archives(): array` | Common archive types. |
| `documents(): array` | Common document, spreadsheet and presentation types. |
| `data(): array` | Selected data serialization and interchange types. |

#### [`Audio`](src/MimeTypes/Audio.php)

| Signature | Purpose |
| --- | --- |
| `common(): array` | Common audio types. |
| `lossless(): array` | Types associated with formats commonly used for lossless audio; the MIME type alone does not guarantee lossless encoding. |
| `commonWebFormats(): array` | Common web-oriented audio formats. |

#### [`Font`](src/MimeTypes/Font.php)

| Signature | Purpose |
| --- | --- |
| `commonWebFormats(): array` | Common web-oriented font formats. |
| `modern(): array` | WOFF2 and WOFF, in that order. |

#### [`Image`](src/MimeTypes/Image.php)

| Signature | Purpose |
| --- | --- |
| `common(): array` | Common image types. |
| `commonWebFormats(): array` | Common web-oriented image formats. |

#### [`Message`](src/MimeTypes/Message.php)

| Signature | Purpose |
| --- | --- |
| `email(): array` | Selected email and email notification types. |

#### [`Model`](src/MimeTypes/Model.php)

| Signature | Purpose |
| --- | --- |
| `common(): array` | Common 3D model formats. |
| `commonWebFormats(): array` | Selected formats for web-oriented 3D applications. |
| `printing3d(): array` | Selected types used in 3D printing workflows. |

#### [`Multipart`](src/MimeTypes/Multipart.php)

| Signature | Purpose |
| --- | --- |
| `common(): array` | Common multipart message types. |

#### [`Text`](src/MimeTypes/Text.php)

| Signature | Purpose |
| --- | --- |
| `programming(): array` | Selected programming-language source types. |
| `web(): array` | Selected web-related text types. |
| `data(): array` | Selected textual data formats. |
| `markup(): array` | Selected markup types. |

#### [`Video`](src/MimeTypes/Video.php)

| Signature | Purpose |
| --- | --- |
| `common(): array` | Common video types. |
| `commonWebFormats(): array` | Common web-oriented video formats. |
| `streaming(): array` | Selected streaming-related types. |
| `highQuality(): array` | Selected types associated with higher-quality video; the label does not establish actual quality. |


## Normalization without creating a value object

`MimeType::tryNormalize(string $value): ?string` returns a normalized concrete type/subtype, or null for invalid input. It validates parameters with the same grammar as the constructor, then discards them.

## Development

`composer check` verifies catalog generation, Pest tests and PHPStan. The enum-only catalog is maintained in `resources/mime-catalog.json`.

<?php

declare(strict_types=1);

namespace Componenta\Mime\Benchmarks;

use Componenta\Mime\MimeType;
use PhpBench\Attributes\{BeforeMethods, Iterations, ParamProviders, Revs};
use RuntimeException;

#[Revs(5000), Iterations(5)]
final class MimeTypeBench
{
    private string $candidate;
    private MimeType $value;

    /** @return iterable<string, array{candidate: string, normalized: ?string}> */
    public function provideCandidates(): iterable
    {
        yield 'canonical' => ['candidate' => 'image/png', 'normalized' => 'image/png'];
        yield 'outer whitespace' => ['candidate' => " \tIMAGE/PNG\t ", 'normalized' => 'image/png'];
        yield 'parameterized' => ['candidate' => 'image/png; charset=UTF-8; name="a;b"', 'normalized' => 'image/png'];
        yield 'valid different type' => ['candidate' => 'text/plain', 'normalized' => 'text/plain'];
        yield 'invalid bare' => ['candidate' => 'image/*', 'normalized' => null];
        yield 'invalid parameter' => ['candidate' => 'image/png; name=', 'normalized' => null];
    }

    /** @param array{candidate: string, normalized: ?string} $params */
    public function setUp(array $params): void
    {
        $this->candidate = $params['candidate'];
        $this->value = new MimeType('image/png');
        if (MimeType::tryNormalize($this->candidate) !== $params['normalized']
            || MimeType::tryCreate($this->candidate)?->value !== $params['normalized']
            || MimeType::isValid($this->candidate) !== ($params['normalized'] !== null)
            || $this->value->equals($this->candidate) !== ($params['normalized'] === 'image/png')) {
            throw new RuntimeException('Benchmark input does not match expected grammar.');
        }
    }

    #[ParamProviders('provideCandidates'), BeforeMethods('setUp')]
    public function benchNormalize(): void
    {
        MimeType::tryNormalize($this->candidate);
    }

    #[ParamProviders('provideCandidates'), BeforeMethods('setUp')]
    public function benchValidate(): void
    {
        MimeType::isValid($this->candidate);
    }

    /** Reference: validation before the allocation-free fast path. */
    #[ParamProviders('provideCandidates'), BeforeMethods('setUp')]
    public function benchValidateViaConstruction(): void
    {
        MimeType::tryCreate($this->candidate) !== null;
    }

    #[ParamProviders('provideCandidates'), BeforeMethods('setUp')]
    public function benchEquals(): void
    {
        $this->value->equals($this->candidate);
    }
}

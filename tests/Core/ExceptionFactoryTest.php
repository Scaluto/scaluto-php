<?php

declare(strict_types=1);

namespace Scaluto\Tests\Core;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Scaluto\Exception\ApiException;
use Scaluto\Exception\AuthenticationException;
use Scaluto\Exception\ConflictException;
use Scaluto\Exception\ErrorCode;
use Scaluto\Exception\ExceptionFactory;
use Scaluto\Exception\InsufficientCreditsException;
use Scaluto\Exception\InvalidRequestException;
use Scaluto\Exception\NotFoundException;
use Scaluto\Exception\PayloadTooLargeException;
use Scaluto\Exception\PermissionException;
use Scaluto\Exception\RateLimitException;
use Scaluto\Exception\ServerException;

final class ExceptionFactoryTest extends TestCase
{
    /** @return array<string, array{int, string, class-string<ApiException>}> */
    public static function statusCodeTable(): array
    {
        return [
            '400 invalid_request' => [400, 'invalid_request', InvalidRequestException::class],
            '401 unauthorized' => [401, 'unauthorized', AuthenticationException::class],
            '402 insufficient_credits' => [402, 'insufficient_credits', InsufficientCreditsException::class],
            '403 forbidden' => [403, 'forbidden', PermissionException::class],
            '404 not_found' => [404, 'not_found', NotFoundException::class],
            '409 conflict' => [409, 'conflict', ConflictException::class],
            '413 payload_too_large' => [413, 'payload_too_large', PayloadTooLargeException::class],
            '429 rate_limited' => [429, 'rate_limited', RateLimitException::class],
            '500 internal_error' => [500, 'internal_error', ServerException::class],
            '500 render_failed' => [500, 'render_failed', ServerException::class],
            '503 render_failed' => [503, 'render_failed', ServerException::class],
            '504 render_failed' => [504, 'render_failed', ServerException::class],
        ];
    }

    #[DataProvider('statusCodeTable')]
    public function testEveryDocumentedErrorCodeMapsToTheRightExceptionClass(int $status, string $code, string $expectedClass): void
    {
        $exception = ExceptionFactory::fromResponse($status, ['code' => $code, 'message' => 'x'], []);

        self::assertInstanceOf($expectedClass, $exception);
        self::assertSame($status, $exception->getStatus());
        self::assertSame($code, $exception->getScalutoCode());
    }

    public function testAnUnknownCodeStillMapsByHttpStatusPerTheCompatibilityPromise(): void
    {
        $exception = ExceptionFactory::fromResponse(404, ['code' => 'brand_new_code_from_the_future', 'message' => 'x'], []);

        self::assertInstanceOf(NotFoundException::class, $exception);
        self::assertSame('brand_new_code_from_the_future', $exception->getScalutoCode());
        self::assertNull($exception->getErrorCode(), 'An unrecognized code has no matching ErrorCode case.');
    }

    public function testAKnownCodeResolvesToItsErrorCodeCase(): void
    {
        $exception = ExceptionFactory::fromResponse(404, ['code' => 'not_found', 'message' => 'x'], []);

        self::assertSame(ErrorCode::NotFound, $exception->getErrorCode());
    }

    public function testAnUnknownStatusAboveFiveHundredStillMapsToServerException(): void
    {
        $exception = ExceptionFactory::fromResponse(599, ['code' => 'whatever', 'message' => 'x'], []);

        self::assertInstanceOf(ServerException::class, $exception);
    }

    public function testAnUnknownStatusOutsideAnyKnownRangeStillProducesAnApiException(): void
    {
        $exception = ExceptionFactory::fromResponse(418, ['code' => 'teapot', 'message' => 'x'], []);

        self::assertInstanceOf(ApiException::class, $exception);
        self::assertSame(418, $exception->getStatus());
    }

    public function testMissingErrorBodyFallsBackToAGenericMessage(): void
    {
        $exception = ExceptionFactory::fromResponse(500, null, []);

        self::assertSame('Request failed with status 500', $exception->getMessage());
        self::assertNull($exception->getScalutoCode());
    }

    public function testParamAndRequestIdArePreserved(): void
    {
        $exception = ExceptionFactory::fromResponse(400, [
            'code' => 'invalid_request',
            'message' => 'Bad font_size.',
            'param' => 'modifications.title.font_size',
            'request_id' => 'req_abc',
        ], []);

        self::assertSame('modifications.title.font_size', $exception->getParam());
        self::assertSame('req_abc', $exception->getRequestId());
    }
}

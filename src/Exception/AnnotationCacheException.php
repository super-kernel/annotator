<?php

declare(strict_types=1);

namespace SuperKernel\Annotator\Exception;

use RuntimeException;

/**
 * Raised when annotation records cannot be published, or are missing, invalid, or stale when restored; run
 * `skernel build` again.
 */
final class AnnotationCacheException extends RuntimeException implements AnnotationCollectorExceptionInterface
{
}

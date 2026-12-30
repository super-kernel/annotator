<?php

declare(strict_types=1);

namespace SuperKernel\Annotator\Cache;

use SuperKernel\Annotator\AnnotationCollector;
use SuperKernel\Annotator\Cache\Storage\CachePath;
use SuperKernel\Annotator\Cache\Storage\CacheStorage;
use SuperKernel\Annotator\Cache\Storage\PackageRecordPath;
use SuperKernel\Annotator\Cache\Validation\DiagnosticSequenceValidator;
use SuperKernel\Annotator\Constants\CacheLayout;
use SuperKernel\Annotator\Exception\AnnotationCacheException;
use SuperKernel\Contract\AnnotationCollectorInterface;
use SuperKernel\Contract\PackageManagerInterface;
use SuperKernel\Contract\VendorDirInterface;

use function sprintf;

/**
 * Restores the annotation records that `skernel build` published, for the container's bootstrap.
 */
final readonly class AnnotationCache
{
    private CacheStorage $storage;

    public function __construct(VendorDirInterface $vendorDir)
    {
        $this->storage = new CacheStorage(new CachePath($vendorDir));
    }

    /**
     * Restores the published records without scanning sources or loading the annotated classes.
     *
     * @throws AnnotationCacheException When the records are missing, invalid, or do not match the package manager
     */
    public function read(PackageManagerInterface $packageManager): AnnotationCollectorInterface
    {
        if (!$this->storage->isFile(CacheLayout::IndexPath->value)) {
            throw new AnnotationCacheException('The annotation package-reference stub is unavailable.');
        }

        $index = CacheRecordDecoder::decodeReferences($this->storage->read(CacheLayout::IndexPath->value));
        $references = PackageReferenceSnapshot::capture($packageManager);

        if ($references !== $index->references()) {
            throw new AnnotationCacheException(
                'The annotation package-reference stub does not match current Composer metadata.',
            );
        }

        $packages = [];

        foreach ($references as $packageName => $reference) {
            $path = PackageRecordPath::fromPackageName($packageName);

            if (!$this->storage->isFile($path)) {
                throw new AnnotationCacheException(sprintf(
                    'The annotation cache for package %s is unavailable.',
                    $packageName,
                ));
            }

            $packages[] = CacheRecordDecoder::decodePackage($this->storage->read($path), $packageName, $reference)
                ->annotations();
        }

        DiagnosticSequenceValidator::validate($packages);

        return new AnnotationCollector($packages);
    }
}

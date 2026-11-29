<?php

declare(strict_types=1);

namespace Spline\Tus\Tests\Unit\Tus;

use Spline\Tus\Event\UploadCompleted;
use Spline\Tus\Event\UploadCreated;
use Spline\Tus\Event\UploadProgressed;
use Spline\Tus\Event\UploadTerminated;

/**
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
final class TusServerEventsTest extends TusTestCase
{
    private RecordingDispatcher $events;

    protected function setUp(): void
    {
        parent::setUp();
        $this->events = new RecordingDispatcher();
        $this->server->setEventDispatcher($this->events);
    }

    private function post(string $name, int $length): void
    {
        $response = $this->server->handleRequest($this->makeRequest('POST', '/tus/' . $name, [
            'Upload-Length' => (string)$length,
            'Upload-Metadata' => $this->makeMetadataHeader(['filename' => $name]),
        ]));
        $this->assertSame(201, $response->getStatusCode());
    }

    public function testCreatedCarriesMetadataAndPathBeforeAnythingIsWritten(): void
    {
        $seenFile = null;
        $this->events->on(UploadCreated::class, function (UploadCreated $e) use (&$seenFile) {
            $seenFile = file_exists($e->path) || $this->server->getStorageBackend()->containerExists($e->fileName);
        });

        $this->post('created.txt', 10);

        $created = $this->events->of(UploadCreated::class);
        $this->assertCount(1, $created);
        $this->assertSame('created.txt', $created[0]->fileName);
        $this->assertSame($this->tmpDir . '/created.txt', $created[0]->path);
        $this->assertSame(10, $created[0]->cache->length);
        $this->assertSame('created.txt', $created[0]->cache->metadata['filename']);
        $this->assertSame('POST', $created[0]->request->getMethod());
        $this->assertFalse($seenFile, 'listener must run before the container or file exists');
    }

    public function testRejectedCreationAnswers403AndWritesNothing(): void
    {
        $this->events->on(UploadCreated::class, fn(UploadCreated $e) => $e->reject('Only images allowed'));

        $response = $this->server->handleRequest($this->makeRequest('POST', '/tus/nope.txt', [
            'Upload-Length' => '10',
            'Upload-Metadata' => $this->makeMetadataHeader(['filename' => 'nope.txt']),
        ]));

        $this->assertSame(403, $response->getStatusCode());
        $this->assertStringContainsString('Only images allowed', (string)$response->getBody());
        $this->assertFalse($this->server->getStorageBackend()->exists('nope.txt'));
        $this->assertFalse($this->server->getStorageBackend()->containerExists('nope.txt'));
        $this->assertCount(0, $this->events->of(UploadProgressed::class));
        $this->assertCount(0, $this->events->of(UploadCompleted::class));
    }

    public function testProgressedReportsNewOffsetAfterEachPatch(): void
    {
        $this->post('progress.txt', 100);
        $this->server->handleRequest($this->makeRequest('PATCH', '/tus/progress.txt', ['Upload-Offset' => '0'], $this->generateContent(40)));
        $this->server->handleRequest($this->makeRequest('PATCH', '/tus/progress.txt', ['Upload-Offset' => '40'], $this->generateContent(30)));

        $offsets = array_map(fn(UploadProgressed $e) => $e->offset, $this->events->of(UploadProgressed::class));
        $this->assertSame([40, 70], $offsets);
        $this->assertCount(0, $this->events->of(UploadCompleted::class));
    }

    public function testCompletedFiresOnceOnFinalPatchWithContainerGone(): void
    {
        $containerGone = null;
        $this->events->on(UploadCompleted::class, function (UploadCompleted $e) use (&$containerGone) {
            $containerGone = !$this->server->getStorageBackend()->containerExists($e->fileName) && file_exists($e->path);
        });

        $this->post('done.txt', 100);
        $this->server->handleRequest($this->makeRequest('PATCH', '/tus/done.txt', ['Upload-Offset' => '0'], $this->generateContent(60)));
        $this->server->handleRequest($this->makeRequest('PATCH', '/tus/done.txt', ['Upload-Offset' => '60'], $this->generateContent(40)));

        $completed = $this->events->of(UploadCompleted::class);
        $this->assertCount(1, $completed);
        $this->assertSame('done.txt', $completed[0]->fileName);
        $this->assertSame($this->tmpDir . '/done.txt', $completed[0]->path);
        $this->assertSame(100, $completed[0]->cache->length);
        $this->assertTrue($containerGone, 'file must be final and container removed when listeners run');
        $this->assertSame(100, filesize($completed[0]->path));
    }

    public function testCompletedCarriesTheSniffedMimeType(): void
    {
        $this->post('typed.txt', 30);
        $this->server->handleRequest($this->makeRequest('PATCH', '/tus/typed.txt', ['Upload-Offset' => '0'], $this->generateContent(30)));

        $completed = $this->events->of(UploadCompleted::class);
        $this->assertCount(1, $completed);
        $this->assertSame('text/plain', $completed[0]->mimeType);
    }

    public function testValidatedUploadWithoutExtensionKeepsItsNameAndPath(): void
    {
        // A 1x1 PNG: a type the server used to add an extension for.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        $this->server->setAllowedMimeTypes(['image/png']);

        $this->post('noext', \strlen($png));
        $this->server->handleRequest($this->makeRequest('PATCH', '/tus/noext', ['Upload-Offset' => '0'], $png));

        $completed = $this->events->of(UploadCompleted::class);
        $this->assertCount(1, $completed);
        $this->assertSame('image/png', $completed[0]->mimeType);
        $this->assertSame($this->tmpDir . '/noext', $completed[0]->path);
        $this->assertFileExists($completed[0]->path, 'the server must not rename the finished file');
        $this->assertFileDoesNotExist($this->tmpDir . '/noext.png');
    }

    public function testCompletedFiresForCreationWithUpload(): void
    {
        $response = $this->server->handleRequest($this->makeRequest('POST', '/tus/oneshot.txt', [
            'Upload-Length' => '50',
            'Upload-Metadata' => $this->makeMetadataHeader(['filename' => 'oneshot.txt']),
        ], $this->generateContent(50)));

        $this->assertSame(201, $response->getStatusCode());
        $this->assertCount(1, $this->events->of(UploadProgressed::class));
        $this->assertCount(1, $this->events->of(UploadCompleted::class));
        $this->assertFalse($this->server->getStorageBackend()->containerExists('oneshot.txt'));
        $this->assertTrue($this->server->getStorageBackend()->exists('oneshot.txt'));
    }

    public function testPartialCreationWithUploadDoesNotComplete(): void
    {
        $this->server->handleRequest($this->makeRequest('POST', '/tus/part.txt', [
            'Upload-Length' => '20',
            'Upload-Concat' => 'partial',
            'Upload-Metadata' => $this->makeMetadataHeader(['filename' => 'part.txt']),
        ], $this->generateContent(20)));

        $this->assertCount(0, $this->events->of(UploadCompleted::class));
        $this->assertTrue($this->server->getStorageBackend()->containerExists('part.txt'));
    }

    public function testTerminatedCarriesCacheOfRemovedUpload(): void
    {
        $this->post('bye.txt', 100);
        $this->server->handleRequest($this->makeRequest('PATCH', '/tus/bye.txt', ['Upload-Offset' => '0'], $this->generateContent(10)));

        $response = $this->server->handleRequest($this->makeRequest('DELETE', '/tus/bye.txt'));

        $this->assertSame(204, $response->getStatusCode());
        $terminated = $this->events->of(UploadTerminated::class);
        $this->assertCount(1, $terminated);
        $this->assertSame('bye.txt', $terminated[0]->fileName);
        $this->assertNotNull($terminated[0]->cache);
        $this->assertSame(100, $terminated[0]->cache->length);
        $this->assertFileDoesNotExist($terminated[0]->path);
    }

    public function testNothingIsDispatchedForUnknownUploads(): void
    {
        $this->server->handleRequest($this->makeRequest('PATCH', '/tus/ghost.txt', ['Upload-Offset' => '0'], 'x'));
        $this->server->handleRequest($this->makeRequest('DELETE', '/tus/ghost.txt'));

        $this->assertSame([], $this->events->events);
    }
}

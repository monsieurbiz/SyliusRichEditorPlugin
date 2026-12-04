<?php

/*
 * This file is part of Monsieur Biz' Rich Editor plugin for Sylius.
 *
 * (c) Monsieur Biz <sylius@monsieurbiz.com>
 *
 * For the full copyright and license information, please view the LICENSE.txt
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MonsieurBiz\SyliusRichEditorPlugin\Tests\Unit\Uploader;

use MonsieurBiz\SyliusRichEditorPlugin\Uploader\FileUploader;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class FileUploaderTest extends TestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private string $publicDirectory;

    protected function setUp(): void
    {
        $this->publicDirectory = sys_get_temp_dir() . '/monsieurbiz-rich-editor-' . bin2hex(random_bytes(6));
        mkdir($this->publicDirectory);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->publicDirectory);
    }

    public function testItStoresImagesInTwoLevelsOfSubDirectories(): void
    {
        $uploader = new FileUploader('/media/rich-editor', '/media/image', $this->publicDirectory);

        $path = $uploader->upload($this->createUploadedFile('My Photo.png'), FileUploader::FILE_TYPE_IMAGE);

        self::assertMatchesRegularExpression('`^([0-9a-f]{2})/([0-9a-f]{2})/myphoto-\1\2[0-9a-f]{9}\.png$`', $path);
        self::assertFileExists($this->publicDirectory . '/media/image/' . $path);
    }

    public function testItStoresDocumentsInTwoLevelsOfSubDirectories(): void
    {
        $uploader = new FileUploader('/media/rich-editor', '/media/image', $this->publicDirectory);

        $path = $uploader->upload($this->createUploadedFile('Report.png'), FileUploader::FILE_TYPE_DOCUMENT);

        self::assertMatchesRegularExpression('`^/media/rich-editor/([0-9a-f]{2})/([0-9a-f]{2})/report-\1\2[0-9a-f]{9}\.png$`', $path);
        self::assertFileExists($this->publicDirectory . $path);
    }

    public function testItUsesTheDocumentDirectoryWhenNoTypeIsGiven(): void
    {
        $uploader = new FileUploader('/media/rich-editor', '/media/image', $this->publicDirectory);

        $path = $uploader->upload($this->createUploadedFile('Report.png'));

        self::assertMatchesRegularExpression('`^/media/rich-editor/[0-9a-f]{2}/[0-9a-f]{2}/report-[0-9a-f]{13}\.png$`', $path);
        self::assertFileExists($this->publicDirectory . $path);
    }

    public function testItDoesNotDoubleTheSlashWhenTheDirectoryEndsWithOne(): void
    {
        $uploader = new FileUploader('/media/rich-editor/', '/media/image/', $this->publicDirectory);

        $documentPath = $uploader->upload($this->createUploadedFile('Report.png'), FileUploader::FILE_TYPE_DOCUMENT);
        $imagePath = $uploader->upload($this->createUploadedFile('Photo.png'), FileUploader::FILE_TYPE_IMAGE);

        self::assertStringNotContainsString('//', $documentPath);
        self::assertFileExists($this->publicDirectory . $documentPath);
        self::assertStringNotContainsString('//', $imagePath);
        self::assertFileExists($this->publicDirectory . '/media/image/' . $imagePath);
    }

    public function testItReturnsAnEmptyPathWhenTheFileCannotBeMoved(): void
    {
        $notADirectory = $this->publicDirectory . '/file';
        touch($notADirectory);
        $uploader = new FileUploader('/media/rich-editor', '/media/image', $notADirectory);

        self::assertSame('', $uploader->upload($this->createUploadedFile('Photo.png'), FileUploader::FILE_TYPE_IMAGE));
    }

    private function createUploadedFile(string $originalName): UploadedFile
    {
        $path = $this->publicDirectory . '/' . bin2hex(random_bytes(6));
        file_put_contents($path, base64_decode(self::PNG, true));

        return new UploadedFile($path, $originalName, null, null, true);
    }
}

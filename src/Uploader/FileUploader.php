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

namespace MonsieurBiz\SyliusRichEditorPlugin\Uploader;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class FileUploader implements FileUploaderInterface
{
    public const FILE_TYPE_DOCUMENT = 'document';

    public const FILE_TYPE_IMAGE = 'image';

    public const FILE_TYPE_VIDEO = 'video';

    private string $fileTargetPath;

    private string $imageTargetPath;

    private string $publicDirectory;

    public function __construct(string $fileTargetPath, string $imageTargetPath, string $publicDirectory)
    {
        $this->fileTargetPath = $fileTargetPath;
        $this->imageTargetPath = $imageTargetPath;
        $this->publicDirectory = $publicDirectory;
    }

    /**
     * Upload a file and return the path to it.
     */
    public function upload(UploadedFile $file, ?string $type = null): string
    {
        $type = $type ?? self::FILE_TYPE_DOCUMENT;

        // See @https://symfony.com/doc/4.4/controller/upload_file.html
        $originalFilename = pathinfo($file->getClientOriginalName(), \PATHINFO_FILENAME);
        $safeFilename = transliterator_transliterate('Any-Latin; Latin-ASCII; [^A-Za-z0-9_] remove; Lower()', $originalFilename);
        $uniqueId = uniqid();
        $fileName = $safeFilename . '-' . $uniqueId . '.' . $file->guessExtension();
        $subDirectory = $this->getSubDirectory($uniqueId);

        try {
            $file = $file->move(rtrim($this->getTargetDirectory($type), '/') . '/' . $subDirectory, $fileName);
        } catch (FileException $e) {
            return '';
        }

        // Generate path from public folder
        return $this->getFinalPath($file, $type, $subDirectory);
    }

    // Two levels of sub-directories (e.g. `5f/ba/`) keep a directory from reaching the
    // maximum number of files, the same layout Sylius uses for its own images.
    private function getSubDirectory(string $uniqueId): string
    {
        return substr($uniqueId, 0, 2) . '/' . substr($uniqueId, 2, 2);
    }

    /**
     * The directory to write the file.
     */
    private function getTargetDirectory(string $type): string
    {
        switch ($type) {
            case self::FILE_TYPE_IMAGE:
                return $this->publicDirectory . $this->imageTargetPath;
            default:
                return $this->publicDirectory . $this->fileTargetPath;
        }
    }

    private function getFinalPath(File $file, string $type, string $subDirectory): string
    {
        switch ($type) {
            case self::FILE_TYPE_IMAGE:
                return $subDirectory . '/' . $file->getBasename();
            default:
                return str_replace($this->publicDirectory, '', $file->getPathname());
        }
    }
}

<?php

namespace App\Session;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use RuntimeException;
use SessionHandlerInterface;
use Symfony\Component\Finder\Finder;

/**
 * Файл дээр суурилсан session handler.
 *
 * Laravel 9-ийн хувилбар нь PHP 9.0-д заавал болох create_sid() болон
 * validateId() аргуудыг агуулаагүй тул PHP 8.6 дээр warning өгдөг.
 * Энэ класс тэр хоёр аргыг нэмсэн.
 */
class FileSessionHandler implements SessionHandlerInterface
{
    /** @var \Illuminate\Filesystem\Filesystem */
    protected $files;

    /** @var string */
    protected $path;

    /** @var int */
    protected $minutes;

    /**
     * @param  \Illuminate\Filesystem\Filesystem  $files
     * @param  string  $path
     * @param  int  $minutes
     * @return void
     */
    public function __construct(Filesystem $files, $path, $minutes)
    {
        $this->path = $path;
        $this->files = $files;
        $this->minutes = $minutes;
    }

    /**
     * {@inheritdoc}
     *
     * @return bool
     */
    public function open($savePath, $sessionName): bool
    {
        return true;
    }

    /**
     * {@inheritdoc}
     *
     * @return bool
     */
    public function close(): bool
    {
        return true;
    }

    /**
     * Шинэ session ID үүсгэнэ.
     *
     * @return string
     */
    public function create_sid(): string
    {
        return session_create_id() ?: throw new RuntimeException('Session ID үүсгэх боломжгүй.');
    }

    /**
     * Session ID хүчинтэй эсэхийг шалгана (strict mode).
     *
     * @param  string  $id
     * @return bool
     */
    public function validateId($id): bool
    {
        return $this->files->isFile($this->path.'/'.$id);
    }

    /**
     * {@inheritdoc}
     *
     * @return string|false
     */
    public function read($sessionId): string|false
    {
        if ($this->files->isFile($path = $this->path.'/'.$sessionId) &&
            $this->files->lastModified($path) >= Carbon::now()->subMinutes($this->minutes)->getTimestamp()) {
            return $this->files->sharedGet($path);
        }

        return '';
    }

    /**
     * {@inheritdoc}
     *
     * @return bool
     */
    public function write($sessionId, $data): bool
    {
        $this->files->put($this->path.'/'.$sessionId, $data, true);

        return true;
    }

    /**
     * {@inheritdoc}
     *
     * @return bool
     */
    public function destroy($sessionId): bool
    {
        $this->files->delete($this->path.'/'.$sessionId);

        return true;
    }

    /**
     * {@inheritdoc}
     *
     * @return int
     */
    public function gc($lifetime): int
    {
        $files = Finder::create()
                    ->in($this->path)
                    ->files()
                    ->ignoreDotFiles(true)
                    ->date('<= now - '.$lifetime.' seconds');

        $deletedSessions = 0;

        foreach ($files as $file) {
            $this->files->delete($file->getRealPath());
            $deletedSessions++;
        }

        return $deletedSessions;
    }
}

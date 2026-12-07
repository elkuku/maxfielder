<?php

declare(strict_types=1);

namespace App\Type;

use App\Entity\Maxfield;
use App\Service\MaxFieldHelper;
use Symfony\Component\Filesystem\Exception\FileNotFoundException;

class MaxfieldStatus
{
    public const string DIED_MESSAGE = 'maxfield stopped before it finished: the process is gone, '
        .'or nothing happened for over an hour. It was probably killed, for example because the '
        .'server ran out of memory. Try again with "Skip step plots" or fewer portals.';

    private int $id;

    private string $name;

    private string $path;

    private string $status;

    private bool $filesFinished;

    private string $framesDirCount;

    private string $movieSize;

    private string $log;

    private string $step = '';

    private ?int $progressDone = null;

    private ?int $progressTotal = null;

    private ?int $elapsedSeconds = null;

    public function __construct(private readonly MaxFieldHelper $maxFieldHelper)
    {
    }

    public function fromMaxfield(Maxfield $maxfield): self
    {
        $this->id = (int) $maxfield->getId();
        $this->name = (string) $maxfield->getName();
        $this->path = (string) $maxfield->getPath();

        try {
            $this->log = $this->maxFieldHelper->getLog($this->path);
            if (str_contains($this->log, 'Total maxfield runtime')) {
                $this->status = 'finished';
            } elseif (str_contains(
                $this->log,
                'Traceback (most recent call last):'
            )
            ) {
                $this->status = 'error';
            } elseif (false === $this->maxFieldHelper->isRunAlive($this->path)) {
                $this->status = 'error';
                $this->log .= "\n\n".self::DIED_MESSAGE;
            } else {
                $this->status = 'running';
            }
        } catch (FileNotFoundException) {
            $this->status = 'X';
        }

        if ('running' === $this->status) {
            $framesDir = $this->maxFieldHelper->framesDirCount($this->path);
            $progress = MaxfieldProgress::fromLog(
                $this->log,
                'n/a' === $framesDir ? 0 : (int) $framesDir,
                $this->maxFieldHelper->countGifFrames($this->path),
            );
            $this->step = $progress->step;
            $this->progressDone = $progress->done;
            $this->progressTotal = $progress->total;
            $this->elapsedSeconds = $this->maxFieldHelper->getElapsedSeconds($this->path);
        }

        $this->filesFinished = $this->maxFieldHelper
            ->filesFinished($this->path);

        $this->framesDirCount = $this->maxFieldHelper
            ->framesDirCount($this->path);

        $this->movieSize = $this->maxFieldHelper
            ->getMovieSize($this->path);

        return $this;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getLog(): string
    {
        return $this->log;
    }

    public function isFilesFinished(): bool
    {
        return $this->filesFinished;
    }

    public function getFramesDirCount(): string
    {
        return $this->framesDirCount;
    }

    public function getStep(): string
    {
        return $this->step;
    }

    public function getProgressDone(): ?int
    {
        return $this->progressDone;
    }

    public function getProgressTotal(): ?int
    {
        return $this->progressTotal;
    }

    public function getElapsedSeconds(): ?int
    {
        return $this->elapsedSeconds;
    }

    public function getMovieSize(): string
    {
        return $this->movieSize;
    }
}

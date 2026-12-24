<?php

declare(strict_types=1);

namespace App\Poster\Wall;

use JsonException;
use Psr\Log\LoggerInterface;

/**
 * Keeps the titles hidden from the Poster Wall, in a file of their own.
 *
 * Not in the SQLite database, which is specified as a cache of Plex data that is
 * safe to delete: Plex does not know what was hidden, so a reset would quietly
 * put it all back on someone's TV. Not in the settings store either, because this
 * is data rather than a setting, and changes from the gallery.
 *
 * It follows {@see \App\Settings\SettingsStore} (owner-only, written to a
 * temporary file and renamed so a reader never sees half a file) and departs from
 * it twice. A change holds a lock from reading to writing, because hiding several
 * posters quickly sends overlapping requests and each would otherwise write back
 * a list missing the others. And a failed write is thrown rather than ignored,
 * because the user would be told a poster is hidden while the wall still shows it.
 *
 * A missing file means nothing is hidden. So does a damaged one, which is logged,
 * and moved aside rather than overwritten by the next change.
 */
final class HiddenTitleStore
{
    private const FILENAME = 'wall-hidden.json';
    private const LOCK_FILENAME = 'wall-hidden.lock';
    private const KEY_HIDDEN = 'hidden';

    private ?HiddenTitles $titles = null;

    /** Whether the last read found contents it could not use in full. */
    private bool $damaged = false;

    public function __construct(
        private readonly string $dataDir,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function titles(): HiddenTitles
    {
        return $this->titles ??= $this->read();
    }

    /**
     * @param list<HiddenTitle> $titles
     *
     * @throws HiddenTitlesNotStored
     */
    public function add(array $titles): void
    {
        $this->change(static fn (HiddenTitles $current): HiddenTitles => $current->with($titles));
    }

    /**
     * @param list<HiddenTitle> $titles
     *
     * @throws HiddenTitlesNotStored
     */
    public function remove(array $titles): void
    {
        $this->change(static fn (HiddenTitles $current): HiddenTitles => $current->without($titles));
    }

    /**
     * Read, change and write as one step no other request can interleave with.
     *
     * The lock is on a file beside the list, not the list itself: every write
     * replaces the list with a new file, and a lock on the old one would no
     * longer hold anybody back.
     *
     * @param callable(HiddenTitles): HiddenTitles $change
     */
    private function change(callable $change): void
    {
        if (!is_dir($this->dataDir)) {
            @mkdir($this->dataDir, 0o775, true);
        }

        $lock = @fopen($this->dataDir . '/' . self::LOCK_FILENAME, 'c');
        if ($lock === false || !flock($lock, LOCK_EX)) {
            throw $this->failure('the data directory is not writable');
        }

        try {
            $current = $this->read();
            $changed = $change($current);
            if ($changed->all() != $current->all()) {
                $this->write($changed);
            }
            $this->titles = $changed;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function read(): HiddenTitles
    {
        $this->damaged = false;

        $path = $this->path();
        if (!file_exists($path)) {
            return new HiddenTitles();
        }

        $contents = @file_get_contents($path);
        $decoded = null;
        if ($contents !== false) {
            try {
                $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $decoded = null;
            }
        }

        $entries = is_array($decoded) ? ($decoded[self::KEY_HIDDEN] ?? null) : null;
        if (!is_array($entries)) {
            $this->damaged = true;
            $this->logger->warning('The hidden Poster Wall titles could not be read, so nothing is hidden.', [
                'file' => $path,
            ]);

            return new HiddenTitles();
        }

        $titles = [];
        foreach ($entries as $entry) {
            $title = HiddenTitle::fromStored($entry);
            if ($title === null) {
                $this->damaged = true;

                continue;
            }
            $titles[] = $title;
        }

        if ($this->damaged) {
            $this->logger->warning('Some hidden Poster Wall titles could not be read and are not hidden.', [
                'file' => $path,
            ]);
        }

        return new HiddenTitles($titles);
    }

    private function write(HiddenTitles $titles): void
    {
        $temp = @tempnam($this->dataDir, '.wall-hidden');
        if ($temp === false) {
            throw $this->failure('no temporary file could be created');
        }

        try {
            @chmod($temp, 0o600);
            $encoded = json_encode(
                [self::KEY_HIDDEN => array_map(
                    static fn (HiddenTitle $title): array => $title->toArray(),
                    $titles->all(),
                )],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR,
            ) . "\n";

            // Compared by length: a full disk writes part of the file and
            // reports how much, rather than reporting failure.
            if (@file_put_contents($temp, $encoded) !== strlen($encoded)) {
                throw $this->failure('the file could not be written');
            }

            $this->moveIntoPlace($temp);
        } catch (JsonException) {
            throw $this->failure('the list could not be encoded');
        } finally {
            if (is_file($temp)) {
                @unlink($temp);
            }
        }
    }

    /**
     * The damaged file is moved only once its replacement is ready, and moved
     * back if that then fails, so a failed change leaves things as they were.
     */
    private function moveIntoPlace(string $temp): void
    {
        $path = $this->path();
        $aside = null;

        if ($this->damaged) {
            $aside = sprintf('%s.damaged-%s-%s', $path, gmdate('Ymd-His'), bin2hex(random_bytes(3)));
            if (!@rename($path, $aside)) {
                throw $this->failure('the damaged file could not be moved aside');
            }
            $this->logger->warning('The damaged hidden titles file was kept under another name.', ['file' => $aside]);
        }

        if (!@rename($temp, $path)) {
            if ($aside !== null) {
                @rename($aside, $path);
            }

            throw $this->failure('the file could not be replaced');
        }
    }

    private function failure(string $reason): HiddenTitlesNotStored
    {
        $this->logger->error('The hidden Poster Wall titles could not be saved: ' . $reason . '.', [
            'file' => $this->path(),
        ]);

        return new HiddenTitlesNotStored($reason);
    }

    private function path(): string
    {
        return $this->dataDir . '/' . self::FILENAME;
    }
}

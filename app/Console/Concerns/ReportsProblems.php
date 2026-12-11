<?php

declare(strict_types=1);

namespace App\Console\Concerns;

use Illuminate\Support\Str;
use Symfony\Component\Console\Formatter\OutputFormatter;

/**
 * Prints labelled output and collects problems, choosing the exit code from them.
 *
 * @mixin \Illuminate\Console\Command
 */
trait ReportsProblems
{
    /**
     * Problems found so far.
     *
     * @var list<string>
     */
    private array $warnings = [];

    /**
     * Print a section heading with the URL being fetched.
     */
    protected function heading(string $title, string $url): void
    {
        $this->newLine();
        $this->line("<options=bold>{$title}</> " . OutputFormatter::escape($url));
    }

    /**
     * Print a labelled value, escaping any markup it contains.
     */
    protected function detail(string $label, string $value): void
    {
        $this->line(sprintf('  <fg=gray>%-10s</> %s', $label, OutputFormatter::escape($value)));
    }

    /**
     * Record and print a problem.
     */
    protected function warning(string $message): void
    {
        $this->warnings[] = $message;
        $this->line('  <fg=yellow>! ' . OutputFormatter::escape($message) . '</>');
    }

    /**
     * Summarise the warnings and choose the exit code.
     */
    protected function finish(): int
    {
        $this->newLine();

        if ($this->warnings === []) {
            $this->components->success('No problems found.');

            return self::SUCCESS;
        }

        $this->components->warn(count($this->warnings) . ' ' . Str::plural('problem', count($this->warnings)) . ' found.');

        return self::FAILURE;
    }
}

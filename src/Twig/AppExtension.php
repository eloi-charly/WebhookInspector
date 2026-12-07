<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class AppExtension extends AbstractExtension
{
    /**
     * @return list<TwigFilter>
     */
    public function getFilters(): array
    {
        return [
            new TwigFilter('format_bytes', $this->formatBytes(...)),
            new TwigFilter('time_ago', $this->timeAgo(...)),
        ];
    }

    public function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return sprintf('%d o', $bytes);
        }

        if ($bytes < 1_048_576) {
            return sprintf('%s Ko', number_format($bytes / 1024, 1, ',', ' '));
        }

        return sprintf('%s Mo', number_format($bytes / 1_048_576, 1, ',', ' '));
    }

    public function timeAgo(?\DateTimeInterface $date): string
    {
        if (null === $date) {
            return '—';
        }

        $now = new \DateTimeImmutable();
        $difference = $now->getTimestamp() - $date->getTimestamp();

        if ($difference < 0) {
            return $date->format('d/m/Y H:i');
        }

        if ($difference < 60) {
            return 'à l’instant';
        }

        if ($difference < 3600) {
            return sprintf('il y a %d min', intdiv($difference, 60));
        }

        if ($difference < 86400) {
            return sprintf('il y a %d h', intdiv($difference, 3600));
        }

        if ($difference < 604800) {
            return sprintf('il y a %d j', intdiv($difference, 86400));
        }

        return $date->format('d/m/Y');
    }
}

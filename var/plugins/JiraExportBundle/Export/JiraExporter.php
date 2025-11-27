<?php

/*
 * This file is part of the JiraExportBundle for Kimai.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\JiraExportBundle\Export;

use App\Entity\ExportableItem;
use App\Export\TimesheetExportInterface;
use App\Repository\Query\TimesheetQuery;
use Symfony\Component\HttpFoundation\Response;

final class JiraExporter implements TimesheetExportInterface
{
    public function getId(): string
    {
        return 'jira';
    }

    public function getTitle(): string
    {
        return 'Jira';
    }

    public function getType(): string
    {
        return 'jira';
    }

    public function isInternal(): bool
    {
        return false;
    }

    /**
     * @param ExportableItem[] $exportItems
     */
    public function render(array $exportItems, TimesheetQuery $query): Response
    {
        $content = $this->buildCsvContent($exportItems);

        $response = new Response($content);
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="kimai-jira-export.csv"');

        return $response;
    }

    /**
     * @param ExportableItem[] $exportItems
     */
    private function buildCsvContent(array $exportItems): string
    {
        $output = fopen('php://temp', 'r+');

        // Add BOM for UTF-8 Excel compatibility
        fwrite($output, "\xEF\xBB\xBF");

        // Write CSV header - Jira Tempo worklog compatible format
        fputcsv($output, [
            'Issue Key',
            'Date Started',
            'Time Spent (hours)',
            'Time Spent (Jira format)',
            'Description',
            'User',
            'Project',
            'Activity',
            'Tags',
            'Billable',
        ], ';');

        foreach ($exportItems as $item) {
            $duration = $item->getDuration() ?? 0;
            $hours = round($duration / 3600, 2);
            $jiraTimeFormat = $this->formatDurationForJira($duration);

            // Try to extract Jira issue key from description or activity name
            $issueKey = $this->extractJiraIssueKey($item);

            $description = $item->getDescription() ?? '';
            $user = $item->getUser() ? $item->getUser()->getDisplayName() : '';
            $project = $item->getProject() ? $item->getProject()->getName() : '';
            $activity = $item->getActivity() ? $item->getActivity()->getName() : '';
            $tags = implode(', ', $item->getTagsAsArray());
            $billable = $item->isBillable() ? 'Yes' : 'No';

            $dateStarted = '';
            if ($item->getBegin() !== null) {
                $dateStarted = $item->getBegin()->format('Y-m-d H:i:s');
            }

            fputcsv($output, [
                $issueKey,
                $dateStarted,
                $hours,
                $jiraTimeFormat,
                $description,
                $user,
                $project,
                $activity,
                $tags,
                $billable,
            ], ';');
        }

        rewind($output);
        $content = stream_get_contents($output);
        fclose($output);

        return $content;
    }

    /**
     * Format duration in seconds to Jira time format (e.g., "1h 30m")
     */
    private function formatDurationForJira(int $seconds): string
    {
        if ($seconds <= 0) {
            return '0m';
        }

        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);

        $parts = [];
        if ($hours > 0) {
            $parts[] = $hours . 'h';
        }
        if ($minutes > 0) {
            $parts[] = $minutes . 'm';
        }

        return empty($parts) ? '0m' : implode(' ', $parts);
    }

    /**
     * Try to extract a Jira issue key from the item's description, activity, or tags.
     * Jira issue keys follow the pattern: PROJECT-123
     */
    private function extractJiraIssueKey(ExportableItem $item): string
    {
        // Pattern for Jira issue keys: 2-10 uppercase letters, dash, 1-6 digits
        $pattern = '/\b([A-Z]{2,10}-\d{1,6})\b/';

        // Check description first
        $description = $item->getDescription() ?? '';
        if (preg_match($pattern, $description, $matches)) {
            return $matches[1];
        }

        // Check activity name
        $activity = $item->getActivity();
        if ($activity !== null) {
            $activityName = $activity->getName();
            if (preg_match($pattern, $activityName, $matches)) {
                return $matches[1];
            }
        }

        // Check tags
        foreach ($item->getTagsAsArray() as $tag) {
            if (preg_match($pattern, $tag, $matches)) {
                return $matches[1];
            }
        }

        // Check project name as fallback
        $project = $item->getProject();
        if ($project !== null) {
            $projectName = $project->getName();
            if (preg_match($pattern, $projectName, $matches)) {
                return $matches[1];
            }
        }

        return '';
    }
}

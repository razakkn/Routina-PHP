<?php

declare(strict_types=1);

namespace Routina\Domain\Reports;

use Routina\Core\Database;

final class ReportingService
{
    public function daily(string $householdId, ?string $date = null): array
    {
        $date ??= gmdate('Y-m-d');
        return [
            'period' => 'daily',
            'date' => $date,
            'household_id' => $householdId,
            'tasks' => $this->taskSummary($householdId, $date, $date),
        ];
    }

    public function weekly(string $householdId, ?string $weekStart = null): array
    {
        $start = $weekStart ?? gmdate('Y-m-d', strtotime('monday this week'));
        $end = gmdate('Y-m-d', strtotime($start . ' +6 days'));
        return [
            'period' => 'weekly',
            'week_start' => $start,
            'week_end' => $end,
            'household_id' => $householdId,
            'tasks' => $this->taskSummary($householdId, $start, $end),
        ];
    }

    private function taskSummary(string $householdId, string $startDate, string $endDate): array
    {
        $db = Database::connection();

        $open = $db->prepare('SELECT COUNT(*) FROM tasks WHERE household_id = :household_id AND completed_at IS NULL');
        $open->execute(['household_id' => $householdId]);

        $completed = $db->prepare(
            'SELECT COUNT(*) FROM tasks WHERE household_id = :household_id AND completed_at IS NOT NULL AND substr(completed_at, 1, 10) BETWEEN :start_date AND :end_date'
        );
        $completed->execute([
            'household_id' => $householdId,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        $due = $db->prepare(
            'SELECT COUNT(*) FROM tasks WHERE household_id = :household_id AND due_at IS NOT NULL AND substr(due_at, 1, 10) BETWEEN :start_date AND :end_date'
        );
        $due->execute([
            'household_id' => $householdId,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        return [
            'open_tasks' => (int) $open->fetchColumn(),
            'completed_tasks' => (int) $completed->fetchColumn(),
            'due_tasks' => (int) $due->fetchColumn(),
        ];
    }
}

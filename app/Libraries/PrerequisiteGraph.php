<?php

namespace App\Libraries;

/** Guards against circular prerequisites, which would make subjects impossible to take. */
final class PrerequisiteGraph
{
    /**
     * @param array<int, list<int>> $graph        subject id => its prerequisite ids
     * @param list<int>             $prerequisites proposed prerequisites for $subjectId
     */
    public function createsCycle(array $graph, int $subjectId, array $prerequisites): bool
    {
        $stack = $prerequisites;
        $seen  = [];

        while ($stack !== []) {
            $current = array_pop($stack);
            if ($current === $subjectId) {
                return true;
            }
            if (! isset($seen[$current])) {
                $seen[$current] = true;
                array_push($stack, ...($graph[$current] ?? []));
            }
        }

        return false;
    }
}

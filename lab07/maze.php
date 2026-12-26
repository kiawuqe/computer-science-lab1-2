<?php
declare(strict_types=1);
// Reference implementation for the teacher. Coordinates: [row, column].
const DIRS = [[-1, 0], [0, 1], [1, 0], [0, -1]]; // N E S W
function parseMaze(array $lines): array {
    if (!$lines || !is_string($lines[0]) || strlen($lines[0]) === 0) {
        throw new InvalidArgumentException('Empty map');
    }
    $width = strlen($lines[0]); $grid = []; $starts = []; $goals = [];
    foreach ($lines as $r => $line) {
        if (!is_string($line) || strlen($line) !== $width || preg_match('/[^#.SG]/', $line)) {
            throw new InvalidArgumentException('Map must be rectangular ASCII: # . S G');
        }
        $grid[] = str_split($line);
        for ($c = 0; $c < $width; $c++) {
            if ($line[$c] === 'S') $starts[] = [$r, $c];
            if ($line[$c] === 'G') $goals[] = [$r, $c];
        }
    }
    if (count($starts) !== 1 || count($goals) !== 1) {
        throw new InvalidArgumentException('Exactly one S and one G are required');
    }
    return ['grid' => $grid, 'start' => $starts[0], 'goal' => $goals[0]];
}
function keyOf(array $p): string { return $p[0] . ',' . $p[1]; }
function canMove(array $grid, array $p): bool {
    return isset($grid[$p[0]][$p[1]]) && $grid[$p[0]][$p[1]] !== '#';
}
function turn(int $direction, int $quarterTurns): int {
    return (($direction + $quarterTurns) % 4 + 4) % 4;
}
function forward(array $p, int $direction): array {
    return [$p[0] + DIRS[$direction][0], $p[1] + DIRS[$direction][1]];
}
function isGoal(array $position, array $goal): bool { return $position === $goal; }
function bfs(array $maze): array {
    $grid = $maze['grid']; $start = $maze['start']; $goal = $maze['goal'];
    $queue = new SplQueue(); $queue->enqueue($start);
    $parents = [keyOf($start) => null]; $processed = 0; $checks = 0;
    while (!$queue->isEmpty()) {
        $current = $queue->dequeue(); $processed++;
        if (isGoal($current, $goal)) {
            $path = []; $p = $current;
            while ($p !== null) { $path[] = $p; $p = $parents[keyOf($p)]; }
            $path = array_reverse($path);
            return ['status'=>'found', 'path'=>$path, 'moves'=>count($path)-1,
                    'processed'=>$processed, 'checks'=>$checks];
        }
        for ($d = 0; $d < 4; $d++) {
            $next = forward($current, $d); $checks++; $key = keyOf($next);
            // array_key_exists is intentional: the start has a null parent.
            if (canMove($grid, $next) && !array_key_exists($key, $parents)) {
                $parents[$key] = $current; // Mark BEFORE enqueueing.
                $queue->enqueue($next);
            }
        }
    }
    return ['status'=>'no_path', 'path'=>[], 'moves'=>null,
            'processed'=>$processed, 'checks'=>$checks];
}
function rightHand(array $maze, int $direction = 1): array {
    if ($direction < 0 || $direction > 3) throw new InvalidArgumentException('Direction 0..3');
    $grid = $maze['grid']; $goal = $maze['goal']; $p = $maze['start'];
    $path = [$p]; $states = []; $checks = 0;
    while (true) {
        if (isGoal($p, $goal)) return ['status'=>'found', 'path'=>$path,
            'moves'=>count($path)-1, 'processed'=>count($states), 'checks'=>$checks];
        $state = keyOf($p) . ',' . $direction;
        if (isset($states[$state])) return ['status'=>'cycle', 'path'=>$path,
            'moves'=>count($path)-1, 'processed'=>count($states), 'checks'=>$checks];
        $states[$state] = true; $moved = false;
        foreach ([1, 0, -1, 2] as $rotation) { // right, forward, left, back
            $nextDirection = turn($direction, $rotation);
            $next = forward($p, $nextDirection); $checks++;
            if (canMove($grid, $next)) {
                $direction = $nextDirection; $p = $next; $path[] = $p;
                $moved = true; break;
            }
        }
        if (!$moved) return ['status'=>'trapped', 'path'=>$path, 'moves'=>count($path)-1,
            'processed'=>count($states), 'checks'=>$checks];
    }
}
function examples(): array {
    return [
        'corridor' => ['#######', '#S...G#', '#######'],
        'dead_end' => ['#######', '#S#..G#', '#.#.#.#', '#...#.#', '#######'],
        'no_path' => ['#####', '#S#G#', '#####'],
        'open_room' => ['#######', '#S....#', '#.....#', '#..G..#', '#.....#', '#.....#', '#######'],
        'boundary' => ['S.G'],
    ];
}
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    foreach (examples() as $name => $lines) {
        $maze = parseMaze($lines);
        echo json_encode(['case'=>$name, 'bfs'=>bfs($maze), 'right_hand'=>rightHand($maze)],
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
    }
}

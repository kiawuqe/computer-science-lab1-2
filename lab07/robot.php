<?php
declare(strict_types=1);

require __DIR__ . '/maze.php';

function turnRobot(int $direction, int $quarterTurns): int
{
    return ($direction + $quarterTurns % 4 + 4) % 4;
}

function canStep(array $map, int $row, int $col): bool
{
    return $row >= 0 && $row < count($map)
        && $col >= 0 && $col < count($map[$row])
        && $map[$row][$col] !== '#';
}

function atGoal(array $position, array $goal): bool
{
    return $position === $goal;
}

function walkRobot(array $lines): array
{
    $maze = parseMaze($lines);
    $position = $maze['start'];
    $direction = 1; // 0 — север, 1 — восток, 2 — юг, 3 — запад
    $path = [$position];
    $seen = [];
    $checks = 0;

    while (true) {
        if (atGoal($position, $maze['goal'])) {
            $status = 'found';
            break;
        }
        [$row, $col] = $position;
        if (isset($seen[$row][$col][$direction])) {
            $status = 'cycle';
            break;
        }
        $seen[$row][$col][$direction] = true;

        // Сначала пробуем повернуть направо. Разворот — последний шанс.
        foreach ([1, 0, -1, 2] as $turn) {
            $next = turnRobot($direction, $turn);
            [$dr, $dc] = DIRS[$next];
            $checks++;
            if (canStep($maze['grid'], $row + $dr, $col + $dc)) {
                $direction = $next;
                $position = [$row + $dr, $col + $dc];
                $path[] = $position;
                continue 2;
            }
        }
        $status = 'trapped';
        break;
    }
    return ['status' => $status, 'path' => $path, 'moves' => count($path) - 1, 'checks' => $checks];
}

function checkPath(array $lines, array $result): void
{
    $maze = parseMaze($lines);
    $path = $result['path'];
    if (!$path) {
        if ($result['status'] !== 'no_path') {
            throw new LogicException('Empty path');
        }
        return;
    }
    if ($path[0] !== $maze['start'] || count($path) - 1 !== $result['moves']
        || atGoal(end($path), $maze['goal']) !== ($result['status'] === 'found')) {
        throw new LogicException('Invalid route endpoints or length');
    }
    foreach ($path as $i => [$r, $c]) {
        if (!canStep($maze['grid'], $r, $c)
            || ($i > 0 && abs($path[$i-1][0] - $r) + abs($path[$i-1][1] - $c) !== 1)) {
            throw new LogicException("Invalid step $i");
        }
    }
}

$maps = array_combine(['A','B','C','D','E'], array_values(examples()));
$maps['V3'] = ['########', '#S..#G.#', '#...#..#', '#...#..#', '########'];
$maps['fork'] = ['#####', '#S.G#', '#.###', '#####'];
$maps += ['F1' => [], 'F2' => ['S.', 'G'], 'F3' => ['S.'], 'F4' => ['SSG'], 'F5' => ['S?G']];

foreach ($maps as $name => $lines) {
    try {
        $robot = walkRobot($lines);
        checkPath($lines, $robot);
        echo "$name robot ", json_encode($robot), PHP_EOL;
        if (in_array($name, ['B','D','V3','fork'], true)) {
            $result = bfs(parseMaze($lines));
            checkPath($lines, $result);
            echo "$name BFS ", json_encode($result), PHP_EOL;
        }
    } catch (InvalidArgumentException $error) {
        echo "$name input_error ", $error->getMessage(), PHP_EOL;
    }
}

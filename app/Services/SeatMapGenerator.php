<?php

namespace App\Services;

class SeatMapGenerator
{
    public function generate(string $layoutType, int $rowCount, bool $lastRowFive = false): array
    {
        [$leftCols, $rightCols] = match ($layoutType) {
            '2x1' => [2, 1],
            '1x2' => [1, 2],
            default => [2, 2],
        };

        $rows = [];
        $totalSeats = 0;

        for ($r = 0; $r < $rowCount; $r++) {
            $letter = chr(65 + $r);
            $isLast = $r === $rowCount - 1;
            $seats = [];

            if ($isLast && $lastRowFive && $layoutType === '2x2') {
                for ($c = 1; $c <= 5; $c++) {
                    $seats[] = "{$letter}{$c}";
                    $totalSeats++;
                }
            } else {
                $colNum = 1;
                for ($l = 0; $l < $leftCols; $l++) {
                    $seats[] = "{$letter}{$colNum}";
                    $colNum++;
                    $totalSeats++;
                }
                $seats[] = null;
                for ($ri = 0; $ri < $rightCols; $ri++) {
                    $seats[] = "{$letter}{$colNum}";
                    $colNum++;
                    $totalSeats++;
                }
            }

            $rows[] = [
                'row' => $letter,
                'seats' => $seats,
            ];
        }

        return [
            'total_seats' => $totalSeats,
            'seat_map' => [
                'layout' => $layoutType,
                'left_cols' => $leftCols,
                'right_cols' => $rightCols,
                'last_row_five' => $lastRowFive && $layoutType === '2x2',
                'rows' => $rows,
            ],
        ];
    }
}

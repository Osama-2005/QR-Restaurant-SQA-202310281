<?php
/*
 * BillCalculator.php
 * Calculates the bill of an order: subtotal, service charge, total, and the share of each
 * person when the group splits the bill equally (Smart Group Bill). Risk R-03: wrong bill.
 * Pure logic: no database and no session, so it can be unit tested.
 * All amounts are in JOD with 2 decimals.
 */
class BillCalculator
{
    // Service charge added to every bill, in percent
    public const SERVICE_PERCENT = 10;

    // Sum of quantity x unit price of every line: [['quantity' => 2, 'unit_price' => '1.50'], ...]
    public static function subtotal(array $lines): float
    {
        $subtotal = 0.0;
        foreach ($lines as $line) {
            $subtotal += (int) $line['quantity'] * (float) $line['unit_price'];
        }
        return round($subtotal, 2);
    }

    public static function serviceCharge(float $subtotal): float
    {
        return round($subtotal * self::SERVICE_PERCENT / 100, 2);
    }

    public static function total(array $lines): float
    {
        $subtotal = self::subtotal($lines);
        return round($subtotal + self::serviceCharge($subtotal), 2);
    }

    // Splits the total between $people. The shares are rounded to 2 decimals and the first
    // person pays the few fils left over, so the shares always add up to the exact total.
    public static function splitEqually(float $total, int $people): array
    {
        if ($people <= 0) {
            throw new InvalidArgumentException('The number of people must be at least 1.');
        }

        $totalFils = (int) round($total * 1000);
        $shareFils = intdiv($totalFils, $people);
        $leftOver = $totalFils - $shareFils * $people;

        $shares = array_fill(0, $people, round($shareFils / 1000, 3));
        $shares[0] = round(($shareFils + $leftOver) / 1000, 3);

        return $shares;
    }
}

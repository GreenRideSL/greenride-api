# Green Points and Green Index

Policy `carbon-daily-v1` is configured in `config/greenride.php`.

- Carbon points: 10 points per kg of estimated CO2 avoided.
- Consistency bonus: 5 points once per local day after 1,000 m of qualifying replacement travel.
- Qualifying rides require accepted GPS quality, a stored route and a supported positive transport-emission factor. Currently the configured factor is for a car. Motor-trip replacement is declared by the rider; carbon savings are estimates.
- Calendar days and Monday–Sunday weeks use `Asia/Colombo`. A ride belongs to its local start date.
- Whole carbon points are rounded down from the cumulative daily CO2 total. Each ride receives the increment; the threshold-crossing ride receives the daily bonus. Late uploads recalculate the day in recording order.
- `rides.green_points` includes that ride's allocated carbon points and any daily bonus. Lifetime totals sum those values. The unique user/date reward record audits the single bonus.

For weekly points `P`, the Green Index is `100 * P / (P + 20)`. It is zero with no points and approaches 100 as points increase. Rates, scale and labels are product policy rather than a scientific environmental standard.

The dashboard returns the calculated value, label, weekly points, period and policy version. It does not invent a rank or percentile. A future leaderboard can aggregate weekly points under the same policy and rank the unrounded scores; equal point totals share a rank.

Ride submission locks the rider row, rejects overlapping rewarded recordings and keeps retry IDs idempotent. Rebuilds use source rides rather than incrementing a running score. The migration recalculates existing rewards and can be safely retried. There are currently no individual ride-edit/delete API endpoints; any future ones must rebuild the affected reward days in the same transaction.

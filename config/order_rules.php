<?php
// Hand-off to Pair 3 and Pair 4: the ONE place that defines order statuses and allowed moves.
const ORDER_STATUSES = ['Pending Payment', 'Confirmed', 'Processing', 'Completed', 'Cancelled', 'Failed'];
const ORDER_TRANSITIONS = [
    'Pending Payment' => ['Confirmed', 'Cancelled', 'Failed'],
    'Confirmed'       => ['Processing', 'Cancelled'],
    'Processing'      => ['Completed', 'Cancelled'],
    'Completed'       => [],
    'Cancelled'       => [],
    'Failed'          => [],
];
function can_transition(string $from, string $to): bool {
    return in_array($to, ORDER_TRANSITIONS[$from] ?? [], true);
}

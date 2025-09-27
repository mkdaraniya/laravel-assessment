<?php

return [

    /*
     * Order in which multiple discounts are applied.
     */
    'stacking_order' => [
        'fixed',
        'percentage'
    ],

    'max_percentage_cap' => 50, // percent

    /*
     * Rounding:
     * - 'round' (PHP round),
     * - 'precision' number of decimal places
     */
    'rounding' => [
        'mode' => 'round',
        'precision' => 2,
    ],
];

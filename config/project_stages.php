<?php

return [
    'stages' => [
        1 => [
            'name' => '15% Advance Payment',
            'requires_payment' => true,
            'requires_receiver' => true,
            'description' => 'Initial advance payment received'   
        ],
        2 => [
            'name' => 'Order Booked',
            'requires_quotation' => true,
            'description' => 'Quotation provided and order confirmed'
        ],
        3 => [
            'name' => 'Registration',
            'requires_utility_selection' => true,
            'description' => 'Utility provider registration'
        ],
        4 => [
            'name' => 'Site Survey',
            'requires_employee_assignment' => true,
            'description' => 'Site survey conducted'
        ],
        5 => [
            'name' => '80% Payment',
            'requires_payment' => true,
            'requires_receiver' => true,
            'description' => 'Main payment received'
        ],
        6 => [
            'name' => 'Material Delivered',
            'requires_delivery_date' => true,
            'requires_delivery_employee' => true,
            'description' => 'Materials delivered to site'
        ],
        7 => [
            'name' => 'Installation',
            'requires_installation_dates' => true,
            'description' => 'System installation completed'
        ],
        8 => [
            'name' => 'Inspection',
            'requires_inspection_date' => true,
            'requires_inspection_by' => true,
            'description' => 'Utility inspection completed'
        ],
        9 => [
            'name' => 'Commissioning & 5% Payment',
            'requires_payment' => true,
            'requires_receiver' => true,
            'description' => 'Final payment and project commissioning'
        ]
    ]
];